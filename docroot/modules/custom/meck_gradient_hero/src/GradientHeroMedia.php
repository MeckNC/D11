<?php

declare(strict_types=1);

namespace Drupal\meck_gradient_hero;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\Entity\ImageStyle;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageSizes;
use GuzzleHttp\Psr7\Uri;

/**
 * Turns an image media item (Acquia DAM / Widen or core Image) into <img> data.
 *
 * Adapted from meck_hero_search 1.4.0 (HeroSearchMedia, itself copied from
 * location_map_card), so the hero image resolves the same way as the other
 * Meck components' images. The image comes from, in order:
 * 1. a local image file that exists (core Image media, or Acquia DAM with
 *    "Download and sync assets" on), through the Gradient Hero image styles;
 * 2. for Acquia DAM images, the Widen CDN through Acquia DAM's acquia-dam://
 *    stream wrapper, sized with Widen's w= parameter to the style widths;
 * 3. the media thumbnail.
 * Anything else is left out and logged, never shown as a broken image.
 */
final class GradientHeroMedia {

  /**
   * The main image style (1920 wide) and the phone style (960 wide).
   */
  const STYLE = 'meck_gradient_hero';
  const STYLE_PHONE = 'meck_gradient_hero_phone';

  /**
   * The Acquia DAM image source plugin ID and its asset field.
   */
  const DAM_IMAGE_SOURCE = 'acquia_dam_asset:image';
  const DAM_SOURCE_FIELD = 'acquia_dam_asset_id';

  /**
   * Builds image data for a media UUID or ID.
   *
   * @return array|null
   *   Keys: src, srcset, width, height, alt ('' when the media has none),
   *   source ("file", "dam" or "thumbnail"). NULL when there is nothing to
   *   show (missing media, no access, no file).
   */
  public static function image(string $reference, CacheableMetadata $cacheability): ?array {
    $media = static::loadMedia($reference);
    if (!$media instanceof MediaInterface) {
      // A deleted media item: refresh when media changes.
      $cacheability->addCacheTags(['media_list']);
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
    $logger = \Drupal::logger('meck_gradient_hero');

    $field = static::localImageFieldName($type);
    if ($field !== NULL && $media->hasField($field)) {
      $first = $media->get($field)->first();
      if ($first instanceof FileItem && $first->entity instanceof FileInterface) {
        if (static::fileIsReadable($first->entity)) {
          $image = static::fileImage($media, $first, $cacheability);
          if ($image !== NULL) {
            return $image;
          }
        }
        else {
          $logger->warning('Media @id (@bundle) "@label": the image file @uri is missing or unreadable.', $context + ['@uri' => $first->entity->getFileUri()]);
        }
      }
    }

    if (static::isDamImageType($type)) {
      $image = static::damImage($media, $cacheability);
      if ($image !== NULL) {
        return $image;
      }
    }

    $thumbnail = $media->hasField('thumbnail') ? $media->get('thumbnail')->first() : NULL;
    if ($thumbnail instanceof FileItem && $thumbnail->entity instanceof FileInterface && static::fileIsReadable($thumbnail->entity)) {
      $image = static::fileImage($media, $thumbnail, $cacheability);
      if ($image !== NULL) {
        $image['source'] = 'thumbnail';
        return $image;
      }
    }

    $logger->warning('Media @id (@bundle) "@label" was left out of a Gradient Hero: no image could be found.', $context);
    return NULL;
  }

  /**
   * Loads a media item by UUID, by ID or from a "media:ID" picker value.
   */
  public static function loadMedia(string $reference): ?MediaInterface {
    $reference = trim($reference);
    if ($reference === '') {
      return NULL;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('media');
    if (preg_match('/^(?:media:)?(\d+)$/', $reference, $m)) {
      $media = $storage->load($m[1]);
    }
    else {
      $found = $storage->loadByProperties(['uuid' => $reference]);
      $media = reset($found);
    }
    return $media instanceof MediaInterface ? $media : NULL;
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
   * Alt text of the media item itself, or '' when it has none.
   *
   * With meck_component_base, the shared rule (AltText::mediaAlt(): an
   * Acquia DAM image uses its DAM description only, other media their own
   * image alt). Without it, the source image alt. Never the media name.
   */
  public static function alt(MediaInterface $media): string {
    if (class_exists(AltText::class)) {
      return AltText::mediaAlt($media);
    }
    try {
      $field = $media->getSource()->getSourceFieldDefinition($media->get('bundle')->entity)?->getName();
    }
    catch (\Throwable) {
      $field = NULL;
    }
    $item = $field && $media->hasField($field) ? $media->get($field)->first() : NULL;
    return $item instanceof ImageItem ? trim((string) ($item->get('alt')->getValue() ?? '')) : '';
  }

  /**
   * The image field holding a media type's local file, or NULL.
   */
  private static function localImageFieldName(MediaTypeInterface $type): ?string {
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
      $name = (string) $source->getLocalFileAssetField();
      return ($name !== '' && isset($definitions[$name]) && $definitions[$name]->getType() === 'image') ? $name : NULL;
    }
    $name = $source->getSourceFieldDefinition($type)?->getName();
    return ($name !== NULL && isset($definitions[$name]) && $definitions[$name]->getType() === 'image') ? $name : NULL;
  }

  /**
   * Whether a file exists and can be read (local stream wrappers only).
   */
  private static function fileIsReadable(FileInterface $file): bool {
    $uri = (string) $file->getFileUri();
    $scheme = $uri !== '' ? StreamWrapperManager::getScheme($uri) : FALSE;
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
   * Image data from a local image file, through the two image styles.
   */
  private static function fileImage(MediaInterface $media, FileItem $item, CacheableMetadata $cacheability): ?array {
    /** @var \Drupal\file\FileInterface $file */
    $file = $item->entity;
    $access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $uri = $file->getFileUri();
    $orig = [
      'width' => (int) ($item->get('width')->getValue() ?? 0) ?: NULL,
      'height' => (int) ($item->get('height')->getValue() ?? 0) ?: NULL,
    ];
    $generator = \Drupal::service('file_url_generator');
    $sizes = [];
    foreach ([static::STYLE_PHONE, static::STYLE] as $style_id) {
      $style = ImageStyle::load($style_id);
      if (!$style || !$style->supportsUri($uri)) {
        continue;
      }
      $cacheability->addCacheableDependency($style);
      $dims = $orig;
      $style->transformDimensions($dims, $uri);
      $w = (int) ($dims['width'] ?? 0);
      if ($w > 0) {
        $sizes[$w] ??= ['url' => $generator->transformRelative($style->buildUrl($uri)), 'width' => $w, 'height' => (int) ($dims['height'] ?? 0)];
      }
    }
    ksort($sizes);
    $main = $sizes ? end($sizes) : ['url' => $generator->generateString($uri), 'width' => (int) $orig['width'], 'height' => (int) $orig['height']];
    return [
      'src' => $main['url'],
      'srcset' => count($sizes) > 1 ? implode(', ', array_map(static fn($s) => $s['url'] . ' ' . $s['width'] . 'w', $sizes)) : '',
      'width' => $main['width'] ?: NULL,
      'height' => $main['height'] ?: NULL,
      'alt' => static::alt($media),
      'source' => 'file',
    ];
  }

  /**
   * Image data for an Acquia DAM image from the Widen CDN.
   */
  private static function damImage(MediaInterface $media, CacheableMetadata $cacheability): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $logger = \Drupal::logger('meck_gradient_hero');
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
    if (!preg_match('#^https://#', $original)) {
      $logger->warning('Acquia DAM media @id (@bundle) "@label": the asset was not found in the DAM.', $context);
      return NULL;
    }
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset_id]);
    $orig_w = (int) ($properties['width'] ?? 0);
    $orig_h = (int) ($properties['height'] ?? 0);
    $sizes = [];
    foreach ([static::STYLE_PHONE, static::STYLE] as $style_id) {
      $style = ImageStyle::load($style_id);
      if (!$style) {
        continue;
      }
      $cacheability->addCacheableDependency($style);
      $dims = ['width' => $orig_w ?: NULL, 'height' => $orig_h ?: NULL];
      $style->transformDimensions($dims, 'acquia-dam://style.png');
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
    return [
      'src' => ImageSizes::heroQuality($main['url']),
      'srcset' => ImageSizes::heroQuality(count($sizes) > 1 ? implode(', ', array_map(static fn($s) => $s['url'] . ' ' . $s['width'] . 'w', $sizes)) : ''),
      'width' => $main['width'] ?: NULL,
      'height' => $main['height'] ?: NULL,
      'alt' => static::alt($media),
      'source' => 'dam',
    ];
  }

}
