<?php

declare(strict_types=1);

namespace Drupal\meck_services_hero;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageFocus;
use Drupal\meck_component_base\ImageSizes;

/**
 * Resolves local and Acquia DAM image media.
 */
final class HeroImage {

  /**
   * The Acquia DAM image source plugin.
   */
  private const DAM_SOURCE = 'acquia_dam_asset:image';

  /**
   * Returns image bundle IDs for the shared media picker.
   */
  public static function bundles(): array {
    $bundles = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $type) {
      if (self::isImageType($type)) {
        $bundles[] = $type->id();
      }
    }
    return $bundles;
  }

  /**
   * Checks whether the media type carries an image.
   */
  public static function isImageType(MediaTypeInterface $type): bool {
    return $type->getSource()->getPluginId() === self::DAM_SOURCE
      || $type->getSource()->getSourceFieldDefinition($type)?->getType() === 'image';
  }

  /**
   * Builds an image with its own alt text, subject to entity and field access.
   */
  public static function build(?MediaInterface $media, bool $decorative, string $override, CacheableMetadata $cache): array {
    if (!$media) {
      $cache->addCacheTags(\Drupal::entityTypeManager()->getDefinition('media')->getListCacheTags());
      return [];
    }
    $type = $media->get('bundle')->entity;
    $access = $media->access('view', NULL, TRUE);
    $cache->addCacheableDependency($media)->addCacheableDependency($type)->addCacheableDependency($access);
    if (!$access->isAllowed() || !self::isImageType($type)) {
      return [];
    }

    $source = $media->getSource();
    $field = $source->getSourceFieldDefinition($type)?->getName();
    if (!$field) {
      return [];
    }
    $items = $media->get($field);
    $access = $items->access('view', NULL, TRUE);
    $cache->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return [];
    }
    $override = trim($override);
    $alt = $decorative ? '' : ($override !== '' ? $override : AltText::mediaAlt($media));
    if (!$decorative && $alt === '') {
      return [];
    }

    $position = ImageFocus::css($media);
    // The largest image above the fold loads first.
    $attributes = ['fetchpriority' => 'high'] + ($position !== '' ? ['style' => 'object-position: ' . $position] : []);
    $item = $items->first();
    $generator = \Drupal::service('file_url_generator');
    if ($item instanceof ImageItem && $item->entity instanceof FileInterface) {
      $file = $item->entity;
      $access = $file->access('view', NULL, TRUE);
      $cache->addCacheableDependency($file)->addCacheableDependency($access);
      if (!$access->isAllowed()) {
        return [];
      }
      $sizes = ImageSizes::file($file->getFileUri(), (int) $item->width, (int) $item->height, ImageSizes::WIDE, $cache);
      return [
        '#theme' => 'image',
        '#uri' => $sizes['src'] ?? $file->getFileUri(),
        '#width' => $item->width,
        '#height' => $item->height,
        '#alt' => $alt,
        '#attributes' => $attributes + self::srcset($sizes['srcset'] ?? ''),
      ];
    }

    if ($source->getPluginId() !== self::DAM_SOURCE || empty($item?->asset_id)) {
      return [];
    }
    $asset = $item->asset_id;
    $cache->addCacheTags(['acquia-dam-asset:' . $asset]);
    try {
      $version = $item->version_id ?: $source->getMetadata($media, 'version_id');
      $url = $generator->generateString('acquia-dam://' . $asset . ($version ? '/' . $version : ''));
    }
    catch (\Exception) {
      return [];
    }
    if (!str_starts_with($url, 'https://')) {
      return [];
    }
    // 1.1.4: the address alone is the full-size image, so a width is asked.
    $srcset = ImageSizes::widen($url, ImageSizes::WIDE);
    if ($srcset !== '') {
      $url .= (str_contains($url, '?') ? '&' : '?') . 'w=1024';
    }
    return ['#theme' => 'image', '#uri' => ImageSizes::heroQuality($url), '#alt' => $alt, '#attributes' => $attributes + self::srcset(ImageSizes::heroQuality($srcset))];
  }

  /**
   * The srcset and sizes attributes: beside the text it is 55% wide.
   */
  private static function srcset(string $srcset): array {
    return $srcset === '' ? [] : ['srcset' => $srcset, 'sizes' => '(min-width: 48rem) 55vw, 100vw'];
  }

}
