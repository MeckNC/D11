<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use GuzzleHttp\Psr7\Uri;

/**
 * Turns an image media item (Acquia DAM / Widen or core Image) into an <img>.
 *
 * Copied from location_map_card 1.2.4 (LocationMapCardMedia), so the feature
 * card image works exactly like the other components' images; only the
 * lookup (media ID instead of UUID) and the log channel differ.
 *
 * The image comes from, in order:
 * 1. a local image file that really exists (core Image media, or Acquia DAM
 *    with "Download and sync assets" on);
 * 2. for Acquia DAM images, the Widen CDN, through Acquia DAM's own
 *    acquia-dam:// stream wrapper (embed mode, the Acquia DAM default, or a
 *    downloaded file that is gone);
 * 3. the media thumbnail.
 * A media item with none of these is left out and logged, never shown as a
 * broken image.
 */
final class HeroSearchMedia {

  /**
   * The Acquia DAM image source plugin ID.
   */
  const DAM_IMAGE_SOURCE = 'acquia_dam_asset:image';

  /**
   * The Acquia DAM asset ID field.
   */
  const DAM_SOURCE_FIELD = 'acquia_dam_asset_id';

  /**
   * The Acquia DAM alt text field.
   */
  const DAM_ALT_FIELD = 'acquia_dam_alt_text';

  /**
   * Builds image data for a media ID.
   *
   * @param string $id
   *   The media ID.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   * @param string $style
   *   The main image style (its width is used for the Widen CDN too).
   * @param string $alt_override
   *   Alt text that replaces the media alt text.
   * @param string $small_style
   *   The image style of the smaller srcset size (1.6.0; default "large").
   *
   * @return array|null
   *   Keys: src, width, height, alt ('' when the image has none), srcset,
   *   label, source ("file", "dam" or "thumbnail"). NULL when there is
   *   nothing to show.
   */
  public static function image(string $id, CacheableMetadata $cacheability, string $style = 'wide', string $alt_override = '', string $small_style = 'large'): ?array {
    $media = static::loadMedia($id);
    if (!$media instanceof MediaInterface) {
      return NULL;
    }
    $cacheability->addCacheableDependency($media);
    $access = $media->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
    if (!$type instanceof MediaTypeInterface) {
      return NULL;
    }
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('meck_hero_search');

    // 1. A local image file that is really there.
    $field = static::localImageFieldName($type);
    if ($field !== NULL && $media->hasField($field)) {
      $first = $media->get($field)->first();
      if ($first instanceof FileItem && $first->entity instanceof FileInterface) {
        if (static::fileIsReadable($first->entity)) {
          $image = static::fileImage($media, $first, $style, $alt_override, $cacheability, $small_style);
          if ($image !== NULL) {
            return $image;
          }
        }
        else {
          $logger->warning('Media @id (@bundle) "@label": the image file @uri is missing or unreadable.', $context + ['@uri' => $first->entity->getFileUri()]);
        }
      }
    }

    // 2. Acquia DAM image: the Widen CDN.
    if (static::isDamImageType($type)) {
      $image = static::damImage($media, $style, $alt_override, $cacheability, $small_style);
      if ($image !== NULL) {
        return $image;
      }
    }
    elseif ($field === NULL) {
      $logger->warning('Media @id (@bundle) "@label" has no image file.', $context);
    }

    // 3. The media thumbnail.
    $thumbnail = $media->get('thumbnail')->first();
    if ($thumbnail instanceof FileItem && $thumbnail->entity instanceof FileInterface && static::fileIsReadable($thumbnail->entity)) {
      $logger->notice('Media @id (@bundle) "@label" is shown with its thumbnail.', $context);
      $image = static::fileImage($media, $thumbnail, $style, $alt_override, $cacheability, $small_style);
      if ($image !== NULL) {
        $image['source'] = 'thumbnail';
        return $image;
      }
    }

    // 4. Nothing to show: leave it out rather than render a broken image.
    $logger->warning('Media @id (@bundle) "@label" was left out: no image could be found.', $context);
    return NULL;
  }

  /**
   * Whether a media type holds images (detected, never hardcoded).
   */
  public static function isImageMediaType(MediaTypeInterface $type): bool {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      // A source plugin from an uninstalled module.
      return FALSE;
    }
    if ($source instanceof Image || static::isDamImageType($type)) {
      return TRUE;
    }
    $definition = $source->getSourceFieldDefinition($type);
    return $definition !== NULL && $definition->getType() === 'image';
  }

  /**
   * Whether a media type uses the Acquia DAM image source.
   */
  public static function isDamImageType(MediaTypeInterface $type): bool {
    return $type->get('source') === static::DAM_IMAGE_SOURCE;
  }

  /**
   * The image field holding a media type's local file, or NULL.
   *
   * Core Image media use their source field. Acquia DAM with "Download and
   * sync assets" keeps a copy in its local file field; in embed mode there is
   * no local file (see damImage()).
   */
  public static function localImageFieldName(MediaTypeInterface $type): ?string {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      return NULL;
    }
    if ($source instanceof Image) {
      return $source->getSourceFieldDefinition($type)?->getName();
    }
    $definitions = \Drupal::service('entity_field.manager')->getFieldDefinitions('media', (string) $type->id());
    if (method_exists($source, 'getLocalFileAssetField')) {
      $configuration = $source->getConfiguration();
      if (array_key_exists('download_assets', $configuration) && !$configuration['download_assets']) {
        return NULL;
      }
      $field_name = (string) $source->getLocalFileAssetField();
      return ($field_name !== '' && isset($definitions[$field_name]) && $definitions[$field_name]->getType() === 'image') ? $field_name : NULL;
    }
    $field_name = $source->getSourceFieldDefinition($type)?->getName();
    return ($field_name !== NULL && isset($definitions[$field_name]) && $definitions[$field_name]->getType() === 'image') ? $field_name : NULL;
  }

  /**
   * Whether a file exists and can be read (local stream wrappers only).
   */
  public static function fileIsReadable(FileInterface $file): bool {
    $uri = (string) $file->getFileUri();
    if ($uri === '') {
      return FALSE;
    }
    $scheme = StreamWrapperManager::getScheme($uri);
    $wrapper = $scheme ? \Drupal::service('stream_wrapper_manager')->getViaScheme($scheme) : FALSE;
    if (!$wrapper) {
      return FALSE;
    }
    // Remote stream wrappers (for example acquia-dam://) cannot be checked
    // cheaply; trust them.
    if (!($wrapper::getType() & StreamWrapperInterface::LOCAL)) {
      return TRUE;
    }
    return @is_file($uri) && @is_readable($uri);
  }

  /**
   * Builds image data from a local image file item.
   */
  private static function fileImage(MediaInterface $media, FileItem $item, string $style, string $alt_override, CacheableMetadata $cacheability, string $small_style = 'large'): ?array {
    /** @var \Drupal\file\FileInterface $file */
    $file = $item->entity;
    $access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $uri = $file->getFileUri();
    $orig_w = (int) ($item->get('width')->getValue() ?? 0);
    $orig_h = (int) ($item->get('height')->getValue() ?? 0);
    $width = $orig_w;
    $height = $orig_h;
    $generator = \Drupal::service('file_url_generator');
    $src = $generator->generateString($uri);
    $srcset = [];
    $image_style = ImageStyle::load($style);
    if ($image_style && $image_style->supportsUri($uri)) {
      $cacheability->addCacheableDependency($image_style);
      $dims = ['width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL];
      $image_style->transformDimensions($dims, $uri);
      $src = $generator->transformRelative($image_style->buildUrl($uri));
      if (!empty($dims['width']) && !empty($dims['height'])) {
        $width = (int) $dims['width'];
        $height = (int) $dims['height'];
      }
      $small = ImageStyle::load($small_style);
      if ($small && $style !== $small_style && $small->supportsUri($uri)) {
        $cacheability->addCacheableDependency($small);
        $sd = ['width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL];
        $small->transformDimensions($sd, $uri);
        if (!empty($sd['width']) && $sd['width'] < $width) {
          $srcset[] = $generator->transformRelative($small->buildUrl($uri)) . ' ' . $sd['width'] . 'w';
          $srcset[] = $src . ' ' . $width . 'w';
        }
      }
    }
    return [
      'src' => $src,
      'width' => $width ?: NULL,
      'height' => $height ?: NULL,
      'alt' => trim($alt_override) !== '' ? trim($alt_override) : static::alt($media, $item),
      'srcset' => implode(', ', $srcset),
      'label' => (string) $media->label(),
      'source' => 'file',
    ];
  }

  /**
   * Builds image data for an Acquia DAM image from the Widen CDN.
   *
   * The URL of the original comes from Acquia DAM's stream wrapper
   * (acquia-dam://ASSET/VERSION, the URI its embed formatter renders), so the
   * CDN host, file name and version match Acquia DAM. Sizes use Widen's w=
   * resize parameter, from the image style widths, never wider than the
   * original.
   */
  private static function damImage(MediaInterface $media, string $style, string $alt_override, CacheableMetadata $cacheability, string $small_style = 'large'): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('meck_hero_search');
    if ($asset_id === '') {
      $logger->warning('Acquia DAM media @id (@bundle) "@label" has no asset id.', $context);
      return NULL;
    }
    try {
      $source = $media->getSource();
      $version_id = trim((string) $media->get($field)->version_id);
      if ($version_id === '') {
        $version_id = (string) ($source->getMetadata($media, 'version_id') ?? '');
      }
      $properties = (array) ($source->getMetadata($media, 'image_properties') ?? []);
      $original = \Drupal::service('file_url_generator')->generateString('acquia-dam://' . $asset_id . ($version_id !== '' ? '/' . $version_id : ''));
    }
    catch (\Throwable $e) {
      $logger->warning('Acquia DAM media @id (@bundle) "@label" could not be loaded from the DAM: @message', $context + ['@message' => $e->getMessage()]);
      return NULL;
    }
    // Acquia DAM returns an empty URL when the asset is gone (404).
    if (!preg_match('#^https://#', $original)) {
      $logger->warning('Acquia DAM media @id (@bundle) "@label": the asset was not found in the DAM.', $context);
      return NULL;
    }
    // The tag Acquia DAM invalidates when it syncs a new asset version.
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset_id]);
    $orig_w = isset($properties['width']) ? (int) $properties['width'] : 0;
    $orig_h = isset($properties['height']) ? (int) $properties['height'] : 0;
    $sizes = [];
    foreach (array_unique([$style, $small_style]) as $style_id) {
      $image_style = ImageStyle::load($style_id);
      if (!$image_style) {
        continue;
      }
      $cacheability->addCacheableDependency($image_style);
      $dims = ['width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL];
      $image_style->transformDimensions($dims, 'acquia-dam://style.png');
      $w = (int) ($dims['width'] ?? 0);
      if ($w <= 0) {
        continue;
      }
      if ($orig_w > 0) {
        $w = min($w, $orig_w);
      }
      $h = $orig_w > 0 && $orig_h > 0 ? (int) round($orig_h * $w / $orig_w) : (int) ($dims['height'] ?? 0);
      $url = ($orig_w > 0 && $w >= $orig_w) ? $original : (string) Uri::withQueryValues(new Uri($original), ['w' => (string) $w]);
      $sizes[$w] ??= ['url' => $url, 'width' => $w, 'height' => $h];
    }
    ksort($sizes);
    $main = $sizes ? end($sizes) : ['url' => $original, 'width' => $orig_w, 'height' => $orig_h];
    $srcset = count($sizes) > 1 ? implode(', ', array_map(fn($s) => $s['url'] . ' ' . $s['width'] . 'w', $sizes)) : '';
    return [
      'src' => $main['url'],
      'width' => $main['width'] ?: NULL,
      'height' => $main['height'] ?: NULL,
      'alt' => trim($alt_override) !== '' ? trim($alt_override) : static::alt($media, NULL),
      'srcset' => $srcset,
      'label' => (string) $media->label(),
      'source' => 'dam',
    ];
  }

  /**
   * Alt text of the media item itself, or '' when it has none (1.3.1).
   *
   * The shared AltText::mediaAlt() (meck_component_base 1.5.6): an Acquia
   * DAM image uses its DAM description only; other images their own image
   * alt. Never the media name, title or file name: with no description the
   * alt stays empty, so the block's "write alt text or choose Decorative"
   * rule applies. $item is kept for callers and no longer used.
   */
  public static function alt(MediaInterface $media, ?FileItem $item = NULL): string {
    return AltText::mediaAlt($media);
  }

  /**
   * Loads a media item by ID, or NULL.
   */
  public static function loadMedia(string $id): ?MediaInterface {
    if (!preg_match('/^\d+$/', $id)) {
      return NULL;
    }
    $media = \Drupal::entityTypeManager()->getStorage('media')->load($id);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * Loads a media item by UUID, or NULL (1.6.0: the background photo).
   */
  public static function loadByUuid(string $uuid): ?MediaInterface {
    if (!preg_match(HeroSearchData::UUID_PATTERN, $uuid)) {
      return NULL;
    }
    $found = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['uuid' => $uuid]);
    $media = reset($found);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * Image data for a media UUID (see image()), or NULL.
   */
  public static function imageByUuid(string $uuid, CacheableMetadata $cacheability, string $style = 'wide', string $alt_override = '', string $small_style = 'large'): ?array {
    $media = static::loadByUuid($uuid);
    return $media ? static::image((string) $media->id(), $cacheability, $style, $alt_override, $small_style) : NULL;
  }

  /**
   * Media types that hold images (core Image and Acquia DAM image types).
   *
   * @return string[]
   *   Media type IDs.
   */
  public static function imageBundles(): array {
    $out = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $type) {
      if ($type instanceof MediaTypeInterface && static::isImageMediaType($type)) {
        $out[] = (string) $type->id();
      }
    }
    return $out;
  }

}
