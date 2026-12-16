<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageFocus;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use GuzzleHttp\Psr7\Uri;

/**
 * Turns an image media item (Acquia DAM / Widen or core Image) into an <img>.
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
final class StaffDirectoryMedia {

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
   * 1.1.9: widest Acquia DAM image fetched for the lightbox, in pixels.
   */
  const FULL_MAX = 2048;

  /**
   * Builds image data for a media UUID.
   *
   * @param string $uuid
   *   The media UUID.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   * @param string $style
   *   The main image style (its width is used for the Widen CDN too).
   * @param string $alt_override
   *   Alt text that replaces the media alt text.
   *
   * @return array|null
   *   Keys: src, width, height, alt ('' when the image has none), srcset,
   *   label, position (1.7.2: CSS object-position of the focal point, or ''),
   *   source ("file", "dam" or "thumbnail"), full (1.1.9: the
   *   original image for a lightbox: src, width, height) and media_alt (the
   *   media's own alt text, '' when it has none). NULL when there is nothing
   *   to show.
   */
  public static function image(string $uuid, CacheableMetadata $cacheability, string $style = 'wide', string $alt_override = ''): ?array {
    $media = StaffDirectoryData::loadMedia($uuid);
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
    $logger = \Drupal::logger('staff_directory');

    // 1. A local image file that is really there.
    $field = static::localImageFieldName($type);
    if ($field !== NULL && $media->hasField($field)) {
      $first = $media->get($field)->first();
      if ($first instanceof FileItem && $first->entity instanceof FileInterface) {
        if (static::fileIsReadable($first->entity)) {
          $image = static::fileImage($media, $first, $style, $alt_override, $cacheability);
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
      $image = static::damImage($media, $style, $alt_override, $cacheability);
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
      $image = static::fileImage($media, $thumbnail, $style, $alt_override, $cacheability);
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
  private static function fileImage(MediaInterface $media, FileItem $item, string $style, string $alt_override, CacheableMetadata $cacheability): ?array {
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
      $small = ImageStyle::load('large');
      if ($small && $style !== 'large' && $small->supportsUri($uri)) {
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
      // 1.7.2: the CSS object-position of the image's focal point, or ''.
      'position' => ImageFocus::css($media),
      'source' => 'file',
      // 1.1.9: the original file, for the photo lightbox.
      'full' => ['src' => $generator->transformRelative($generator->generateString($uri)), 'width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL],
      'media_alt' => static::mediaAlt($media, $item),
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
  private static function damImage(MediaInterface $media, string $style, string $alt_override, CacheableMetadata $cacheability): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('staff_directory');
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
    foreach (array_unique([$style, 'large']) as $style_id) {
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
      // 1.7.2: the CSS object-position of the image's focal point, or ''.
      'position' => ImageFocus::css($media),
      'source' => 'dam',
      // 1.1.9: the DAM original for the photo lightbox, resized by the Widen
      // CDN to at most FULL_MAX pixels wide so phones do not fetch a poster.
      'full' => ($orig_w > static::FULL_MAX)
        ? ['src' => (string) Uri::withQueryValues(new Uri($original), ['w' => (string) static::FULL_MAX]), 'width' => static::FULL_MAX, 'height' => $orig_h > 0 ? (int) round($orig_h * static::FULL_MAX / $orig_w) : NULL]
        : ['src' => $original, 'width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL],
      'media_alt' => static::mediaAlt($media, NULL),
    ];
  }

  /**
   * Alt text of the media item itself, or '' when it has none (1.5.4).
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
   * The media item's own alt text, or '' when it has none (1.5.4).
   *
   * Same as alt(): the shared AltText::mediaAlt() (DAM description only,
   * never the media name). Kept for callers.
   */
  public static function mediaAlt(MediaInterface $media, ?FileItem $item = NULL): string {
    return AltText::mediaAlt($media);
  }

}
