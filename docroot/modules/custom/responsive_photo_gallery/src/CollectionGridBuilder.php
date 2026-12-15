<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\meck_dam_collections\CollectionListing;
use Drupal\staff_directory\StaffDirectoryMedia;

/**
 * Builds the Photo collection grid (1.7.0).
 *
 * Every collection comes from the site's own copy of it (meck_dam_collections
 * CollectionListing), never from Acquia DAM while a page is shown; reading a
 * collection also marks it as used, so cron and the DAM webhooks keep it
 * fresh. The photos are built with GalleryBuilder::collectionItem(), the same
 * as a Responsive photo gallery that follows a collection.
 */
final class CollectionGridBuilder {

  use StringTranslationTrait;

  /**
   * Most collections in one grid.
   */
  public const MAX_ITEMS = 30;

  /**
   * Most photos of one collection in the overlay.
   */
  public const MAX_PHOTOS = 500;

  public function __construct(protected GalleryBuilder $galleryBuilder) {}

  /**
   * A stable key for an item: the address hash is #<grid>-<key>.
   */
  public static function key(string $collection, int $delta): string {
    return 'c' . substr(hash('sha256', $collection . '|' . $delta), 0, 8);
  }

  /**
   * Clean item settings, at most MAX_ITEMS, with a collection each.
   *
   * @param mixed $items
   *   Saved or submitted items.
   *
   * @return array<int, array{collection: string, title: string, cover: string, section: string}>
   *   The items.
   */
  public static function cleanItems(mixed $items): array {
    $out = [];
    foreach (is_array($items) ? $items : [] as $item) {
      if (!is_array($item)) {
        continue;
      }
      $collection = trim((string) ($item['collection'] ?? ''));
      if ($collection === '' || !preg_match('/^[0-9a-f-]{8,}$/i', $collection)) {
        continue;
      }
      $line = static fn(string $key, int $max): string => mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) ($item[$key] ?? ''))), 0, $max);
      $cover = trim((string) ($item['cover'] ?? ''));
      $out[] = [
        'collection' => $collection,
        'title' => $line('title', 255),
        'cover' => preg_match('/^[0-9a-f-]{36}$/i', $cover) ? $cover : '',
        'section' => $line('section', 255),
      ];
      if (count($out) === static::MAX_ITEMS) {
        break;
      }
    }
    return $out;
  }

  /**
   * The component's props.
   *
   * @param array $items
   *   Clean items (cleanItems()).
   * @param array $options
   *   Keys: columns_wide (2-4), show_count, download, credits ('overlay'
   *   or 'none'), section_level, editor_notes.
   * @param string $label
   *   The grid's accessible name.
   * @param string $id
   *   Stable id prefix.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   *
   * @return array
   *   A render array, or [] without collections.
   */
  public function build(array $items, array $options, string $label, string $id, CacheableMetadata $cacheability): array {
    if (!$items || !class_exists(CollectionListing::class)) {
      return [];
    }
    $settings = GalleryBuilder::cleanSettings([
      'layout' => 'grid',
      'aspect' => 'square',
      'lightbox' => TRUE,
      'credit_display' => ($options['credits'] ?? 'overlay') === 'none' ? 'none' : 'overlay',
      'download' => !empty($options['download']),
    ] + GalleryBuilder::defaultSettings());
    $cover_settings = ['aspect' => 'landscape'] + $settings;
    $editor_notes = !empty($options['editor_notes']);
    $sections = [];
    $skipped = [];
    $section = ['heading' => '', 'tiles' => []];
    foreach ($items as $delta => $item) {
      if ($item['section'] !== '' && ($section['tiles'] || $section['heading'] !== '')) {
        $sections[] = $section;
        $section = ['heading' => '', 'tiles' => []];
      }
      if ($item['section'] !== '') {
        $section['heading'] = $item['section'];
      }
      $listing = CollectionListing::load($item['collection'], $cacheability);
      $photos = [];
      $first = NULL;
      foreach ($listing['items'] as $asset) {
        if (count($photos) === static::MAX_PHOTOS) {
          break;
        }
        $photo = $this->galleryBuilder->collectionItem($asset, $settings, $cacheability);
        if ($photo) {
          $first ??= $asset;
          // Visitors get an empty alt (the editor-only badge is the gallery's).
          unset($photo['alt_missing']);
          $photos[] = $photo;
        }
      }
      $cover = $this->cover($item['cover'], $first, $cover_settings, $cacheability);
      $note = '';
      if ($editor_notes) {
        $note = match (TRUE) {
          $listing['pending'] => (string) $this->t('This collection has not been read from Acquia DAM yet; it appears within a few minutes.'),
          $listing['missing'] => (string) $this->t('This collection is no longer in Acquia DAM: pick another one in Configure block.'),
          !$photos => (string) $this->t('This collection has no released photos, so its tile cannot open.'),
          count($listing['items']) > static::MAX_PHOTOS => (string) $this->t('The overlay shows the first @max of its @count photos.', ['@max' => static::MAX_PHOTOS, '@count' => count($listing['items'])]),
          default => '',
        };
      }
      $title = $item['title'] !== '' ? $item['title'] : ($listing['title'] !== '' ? $listing['title'] : (string) $this->t('Photo collection'));
      if (!$photos) {
        // 1.7.1: no tile for a collection with nothing to open; layout
        // editors see it listed in one note above the grid.
        if ($editor_notes) {
          $skipped[] = ['title' => $title, 'note' => $note];
        }
        continue;
      }
      $section['tiles'][] = array_filter([
        'key' => static::key($item['collection'], $delta),
        'title' => $title,
        'count' => count($photos),
        'cover' => $cover,
        'note' => $note,
        'photos' => $photos,
      ], static fn($value): bool => $value !== '' && $value !== NULL) + ['photos' => [], 'count' => 0];
    }
    if ($section['tiles']) {
      $sections[] = $section;
    }
    $sections = array_values(array_filter($sections, static fn(array $s): bool => (bool) $s['tiles']));
    if (!$sections && !$skipped) {
      return [];
    }
    $wide = max(2, min(4, (int) ($options['columns_wide'] ?? 3)));
    $build = [
      '#type' => 'component',
      '#component' => 'responsive_photo_gallery:collection_grid',
      '#props' => [
        'grid_id' => Html::getClass($id),
        'label' => $label !== '' ? $label : (string) $this->t('Photo collections'),
        'section_level' => max(2, min(6, (int) ($options['section_level'] ?? 3))),
        'columns' => ['narrow' => 1, 'medium' => 2, 'wide' => $wide],
        'show_count' => !array_key_exists('show_count', $options) || !empty($options['show_count']),
        'corners' => 'rounded',
        'credit_display' => $settings['credit_display'] === 'none' ? 'none' : 'overlay',
        'download' => (bool) $settings['download'],
        'editor_notes' => $editor_notes,
        'skipped' => $skipped,
        'sections' => $sections,
      ],
    ];
    if (!HeadingSettings::themeIsMeck()) {
      // The overlay buttons use the meck USWDS button classes.
      $build['#attached']['library'][] = 'responsive_photo_gallery/button_fallback';
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * The tile's cover: the picked image, else the collection's first photo.
   */
  protected function cover(string $uuid, ?array $first, array $settings, CacheableMetadata $cacheability): array {
    if ($uuid !== '' && class_exists(StaffDirectoryMedia::class) && \Drupal::moduleHandler()->moduleExists('staff_directory')) {
      $image = StaffDirectoryMedia::image($uuid, $cacheability, 'wide');
      if ($image !== NULL && !empty($image['src'])) {
        return array_filter([
          'src' => (string) $image['src'],
          'srcset' => (string) ($image['srcset'] ?? ''),
          'width' => (int) ($image['width'] ?? 0),
          'height' => (int) ($image['height'] ?? 0),
          'position' => (string) ($image['position'] ?? ''),
        ]);
      }
    }
    if ($first !== NULL) {
      $photo = $this->galleryBuilder->collectionItem($first, $settings, $cacheability);
      if ($photo) {
        return array_filter([
          'src' => (string) $photo['src'],
          'srcset' => (string) ($photo['srcset'] ?? ''),
          'width' => (int) ($photo['width'] ?? 0),
          'height' => (int) ($photo['height'] ?? 0),
        ]);
      }
    }
    return [];
  }

}
