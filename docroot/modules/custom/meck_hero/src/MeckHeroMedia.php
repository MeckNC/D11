<?php

declare(strict_types=1);

namespace Drupal\meck_hero;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\Entity\ImageStyle;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageSizes;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use GuzzleHttp\Psr7\Uri;

/**
 * Turns an image media item (Acquia DAM / Widen or core Image) into the hero
 * photo: the WHOLE photo (never cropped on the server) at several widths.
 *
 * The meck theme's hero asks Acquia DAM for center-cropped renditions
 * (crop=yes&w=1408&h=600 and w=1024&h=555), so the crop cannot follow the
 * subject. This module asks for uncropped renditions (Widen w= resize only)
 * and the browser crops them with object-fit: cover and object-position set
 * from the block's focus point.
 *
 * Sources, in order:
 * 1. Acquia DAM images: the Widen CDN (like today's hero), through Acquia
 *    DAM's own acquia-dam:// stream wrapper for the host, file name and
 *    version;
 * 2. a local image file (core Image media, or an Acquia DAM copy downloaded
 *    with "Download and sync assets"), with this site's scale-only image
 *    styles for the smaller sizes;
 * 3. the media thumbnail.
 */
final class MeckHeroMedia {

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
   * Widths (pixels) asked of the Widen CDN for the srcset. 1408 and 1024 are
   * the meck theme hero widths; 480 and 768 are for phones; 2048 for large
   * high-density screens. Never wider than the original.
   */
  const WIDTHS = [480, 768, 1024, 1408, 2048];

  /**
   * Hero height on phones and tablets, and the desktop minimum (34.5rem).
   */
  const MIN_HEIGHT = 552;

  /**
   * Loads a media item by UUID.
   */
  public static function loadMedia(string $uuid): ?MediaInterface {
    if ($uuid === '') {
      return NULL;
    }
    $found = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['uuid' => $uuid]);
    $media = $found ? reset($found) : NULL;
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * The image media type IDs on this site (detected, never hardcoded).
   *
   * @return string[]
   *   Media type IDs.
   */
  public static function imageBundles(): array {
    $bundles = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      if ($type instanceof MediaTypeInterface && $type->status() && static::isImageMediaType($type)) {
        $bundles[] = (string) $id;
      }
    }
    // Acquia DAM first: it is the county's photo library.
    usort($bundles, static fn ($a, $b) => (int) !str_starts_with($a, 'acquia_dam') <=> (int) !str_starts_with($b, 'acquia_dam') ?: strcmp($a, $b));
    return $bundles;
  }

  /**
   * Builds the hero image for a media item.
   *
   * @return array|null
   *   Keys: src, srcset, sizes, width, height, alt ('' when decorative),
   *   label, source ("dam", "file" or "thumbnail"). NULL when there is
   *   nothing to show.
   */
  public static function image(MediaInterface $media, CacheableMetadata $cacheability, bool $decorative = FALSE): ?array {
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
    $logger = \Drupal::logger('meck_hero');
    $image = NULL;

    // 1. Acquia DAM: the Widen CDN, uncropped.
    if (static::isDamImageType($type)) {
      $image = static::damImage($media, $cacheability);
    }
    // 2. A local image file that is really there.
    if ($image === NULL) {
      $field = static::localImageFieldName($type);
      $item = ($field !== NULL && $media->hasField($field)) ? $media->get($field)->first() : NULL;
      if ($item instanceof FileItem && $item->entity instanceof FileInterface) {
        if (static::fileIsReadable($item->entity)) {
          $image = static::fileImage($item, $cacheability);
        }
        else {
          $logger->warning('Media @id (@bundle) "@label": the image file @uri is missing or unreadable.', $context + ['@uri' => $item->entity->getFileUri()]);
        }
      }
    }
    // 3. The media thumbnail.
    if ($image === NULL) {
      $thumb = $media->hasField('thumbnail') ? $media->get('thumbnail')->first() : NULL;
      if ($thumb instanceof FileItem && $thumb->entity instanceof FileInterface && static::fileIsReadable($thumb->entity)) {
        $logger->notice('Media @id (@bundle) "@label" is shown with its thumbnail.', $context);
        $image = static::fileImage($thumb, $cacheability);
        if ($image !== NULL) {
          $image['source'] = 'thumbnail';
        }
      }
    }
    if ($image === NULL) {
      $logger->warning('Media @id (@bundle) "@label": no hero image could be found.', $context);
      return NULL;
    }
    $image['alt'] = $decorative ? '' : static::alt($media);
    $image['label'] = (string) $media->label();
    $image['sizes'] = static::sizes((int) $image['width'], (int) $image['height']);
    return $image;
  }

  /**
   * The sizes attribute.
   *
   * Desktop (64em and up): the hero is as wide as its column (at most the
   * 88rem grid container). Below that the hero is 34.5rem (552px) tall and
   * cropped to the screen width, so a landscape photo is drawn wider than the
   * screen: max(100vw, 552px x the photo's aspect ratio).
   */
  public static function sizes(int $width, int $height): string {
    $cover = ($width > 0 && $height > 0) ? (int) ceil(self::MIN_HEIGHT * $width / $height) : 0;
    $small = $cover > 0 ? 'max(100vw, ' . $cover . 'px)' : '100vw';
    return '(min-width: 64em) min(100vw, 88rem), ' . $small;
  }

  /**
   * The Acquia DAM original URL and size, or NULL.
   *
   * @return array|null
   *   Keys: url (https), width, height, asset_id.
   */
  public static function damOriginal(MediaInterface $media): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('meck_hero');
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
      // The URL Acquia DAM's own embed formatter uses for the original,
      // with no image style effects (so no crop=yes, w= or h=).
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
    return [
      'url' => $original,
      'width' => isset($properties['width']) ? (int) $properties['width'] : 0,
      'height' => isset($properties['height']) ? (int) $properties['height'] : 0,
      'asset_id' => $asset_id,
    ];
  }

  /**
   * A Widen CDN URL for the whole photo at a width (w= only, never crop).
   */
  public static function damUrl(array $original, int $width): string {
    if ($original['width'] > 0 && $width >= $original['width']) {
      return $original['url'];
    }
    return (string) Uri::withQueryValues(new Uri($original['url']), ['w' => (string) $width]);
  }

  /**
   * Builds the uncropped srcset for an Acquia DAM image.
   */
  private static function damImage(MediaInterface $media, CacheableMetadata $cacheability): ?array {
    $original = static::damOriginal($media);
    if ($original === NULL) {
      return NULL;
    }
    // The tag Acquia DAM invalidates when it syncs a new asset version.
    $cacheability->addCacheTags(['acquia-dam-asset:' . $original['asset_id']]);
    [$ow, $oh] = [$original['width'], $original['height']];
    $sizes = [];
    foreach (self::WIDTHS as $w) {
      if ($ow > 0 && $w > $ow) {
        $w = $ow;
      }
      $sizes[$w] ??= [
        'url' => static::damUrl($original, $w),
        'width' => $w,
        'height' => $ow > 0 && $oh > 0 ? (int) round($oh * $w / $ow) : 0,
      ];
    }
    ksort($sizes);
    // The fallback src: the 1408 desktop width (or the largest there is).
    $main = $sizes[1408] ?? end($sizes);
    return [
      'src' => ImageSizes::heroQuality($main['url']),
      'srcset' => ImageSizes::heroQuality(implode(', ', array_map(static fn ($s) => $s['url'] . ' ' . $s['width'] . 'w', $sizes))),
      'width' => $main['width'] ?: NULL,
      'height' => $main['height'] ?: NULL,
      'source' => 'dam',
    ];
  }

  /**
   * Builds the srcset for a local image file: the original plus this site's
   * scale-only image styles (styles that crop are never used).
   */
  private static function fileImage(FileItem $item, CacheableMetadata $cacheability): ?array {
    /** @var \Drupal\file\FileInterface $file */
    $file = $item->entity;
    $access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $uri = (string) $file->getFileUri();
    $ow = (int) ($item->get('width')->getValue() ?? 0);
    $oh = (int) ($item->get('height')->getValue() ?? 0);
    if (($ow <= 0 || $oh <= 0) && ($info = @getimagesize($uri))) {
      [$ow, $oh] = [(int) $info[0], (int) $info[1]];
    }
    $generator = \Drupal::service('file_url_generator');
    $original = $generator->transformRelative($generator->generateString($uri));
    $sizes = [];
    if ($ow > 0 && $oh > 0) {
      foreach (static::scaleStyles() as $style) {
        if (!$style->supportsUri($uri)) {
          continue;
        }
        $dims = ['width' => $ow, 'height' => $oh];
        $style->transformDimensions($dims, $uri);
        $w = (int) ($dims['width'] ?? 0);
        if ($w >= 320 && $w < $ow && !isset($sizes[$w])) {
          $cacheability->addCacheableDependency($style);
          $sizes[$w] = ['url' => $generator->transformRelative($style->buildUrl($uri)), 'width' => $w, 'height' => (int) ($dims['height'] ?? round($oh * $w / $ow))];
        }
      }
      // The original, unless it is a poster-size file and a large enough
      // style exists.
      $largest = $sizes ? max(array_keys($sizes)) : 0;
      if ($ow <= 2560 || $largest < 1408) {
        $sizes[$ow] = ['url' => $original, 'width' => $ow, 'height' => $oh];
      }
    }
    else {
      $sizes[0] = ['url' => $original, 'width' => 0, 'height' => 0];
    }
    ksort($sizes);
    $main = end($sizes);
    foreach ($sizes as $w => $s) {
      if ($w >= 1408) {
        $main = $s;
        break;
      }
    }
    return [
      'src' => $main['url'],
      'srcset' => count($sizes) > 1 ? implode(', ', array_map(static fn ($s) => $s['url'] . ' ' . $s['width'] . 'w', $sizes)) : '',
      'width' => $main['width'] ?: NULL,
      'height' => $main['height'] ?: NULL,
      'source' => 'file',
    ];
  }

  /**
   * Image styles that only scale (no crop, no upscale), by width.
   *
   * @return \Drupal\image\ImageStyleInterface[]
   *   Styles.
   */
  public static function scaleStyles(): array {
    $styles = [];
    foreach (ImageStyle::loadMultiple() as $style) {
      $effects = $style->getEffects()->getConfiguration();
      if (!$effects) {
        continue;
      }
      $ok = TRUE;
      foreach ($effects as $effect) {
        $id = (string) ($effect['id'] ?? '');
        $data = (array) ($effect['data'] ?? []);
        if ($id === 'image_convert') {
          continue;
        }
        if ($id !== 'image_scale' || !empty($data['upscale']) || empty($data['width'])) {
          $ok = FALSE;
          break;
        }
      }
      if ($ok) {
        $styles[] = $style;
      }
    }
    return $styles;
  }

  /**
   * Whether a media type holds images (detected, never hardcoded).
   */
  public static function isImageMediaType(MediaTypeInterface $type): bool {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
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
    if (!($wrapper::getType() & StreamWrapperInterface::LOCAL)) {
      return TRUE;
    }
    return @is_file($uri) && @is_readable($uri);
  }

  /**
   * Alt text: the media's own alt text, else the media name (logged).
   */
  public static function alt(MediaInterface $media): string {
    $alt = static::mediaAlt($media);
    if ($alt !== '') {
      return $alt;
    }
    \Drupal::logger('meck_hero')->warning('Media @id (@bundle) has no alternative text; the media name is used instead. Add alt text to the media item, or mark the hero photo as decorative.', [
      '@id' => $media->id(),
      '@bundle' => $media->bundle(),
    ]);
    $name = trim(pathinfo(trim((string) $media->label()), PATHINFO_FILENAME));
    return $name !== '' ? $name : (string) t('Image @id', ['@id' => $media->id()]);
  }

  /**
   * The media item's own alt text, or ''.
   *
   * Order: the Acquia DAM alt text field (the DAM is the source of truth),
   * the source image field's alt, the downloaded DAM copy's alt, the
   * thumbnail alt.
   */
  public static function mediaAlt(MediaInterface $media): string {
    // A DAM photo's alt text is its DAM description, as in every component.
    if (AltText::isDam($media) && ($alt = AltText::mediaAlt($media)) !== '') {
      return $alt;
    }
    if ($media->hasField(static::DAM_ALT_FIELD)) {
      $alt = trim((string) $media->get(static::DAM_ALT_FIELD)->value);
      if ($alt !== '') {
        return $alt;
      }
    }
    $candidates = [];
    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
    $field = $type instanceof MediaTypeInterface ? static::localImageFieldName($type) : NULL;
    foreach (array_filter([$field, 'acquia_dam_managed_image']) as $name) {
      if ($media->hasField($name)) {
        $candidates[] = $media->get($name)->first();
      }
    }
    foreach ($candidates as $candidate) {
      $alt = $candidate instanceof FileItem && $candidate->getFieldDefinition()->getType() === 'image' ? trim((string) ($candidate->get('alt')->getValue() ?? '')) : '';
      if ($alt !== '') {
        return $alt;
      }
    }
    return '';
  }

}
