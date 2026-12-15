<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\crop\CropInterface;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;
use Drupal\media\MediaInterface;

/**
 * The focal point an editor set on an image media item (1.6.12).
 *
 * Uploaded images keep it on their file (Focal Point's image widget); Acquia
 * DAM images keep it on the media item (meck_dam's "Focal point" on the media
 * edit form). Image styles with a Focal Point crop already use it. This class
 * gives the same point to components that crop in the browser with
 * object-fit: cover.
 */
final class ImageFocus {

  /**
   * The Acquia DAM asset ID field.
   */
  const DAM_FIELD = 'acquia_dam_asset_id';

  /**
   * The CSS object-position for an image, or '' to keep the stylesheet's.
   *
   * The center (50,50) is Focal Point's default, saved for every uploaded
   * image, so it counts as "not set".
   */
  public static function css(?MediaInterface $media): string {
    $focus = static::position($media);
    return $focus === NULL || $focus === ['x' => 50, 'y' => 50] ? '' : $focus['x'] . '% ' . $focus['y'] . '%';
  }

  /**
   * The saved focal point in percent, or NULL when there is none.
   *
   * @return array{x: int, y: int}|null
   *   The distance from the left and from the top.
   */
  public static function position(?MediaInterface $media): ?array {
    if ($media === NULL || !\Drupal::moduleHandler()->moduleExists('crop')) {
      return NULL;
    }
    $type = (string) \Drupal::config('focal_point.settings')->get('crop_type');
    if ($type === '') {
      return NULL;
    }
    try {
      return $media->hasField(static::DAM_FIELD) ? static::dam($media, $type) : static::file($media, $type);
    }
    catch (\Throwable) {
      // A focal point is a nicety: never lose the image over it.
      return NULL;
    }
  }

  /**
   * The URI an Acquia DAM image's focal point is saved under, or ''.
   */
  public static function damUri(MediaInterface $media): string {
    $item = $media->hasField(static::DAM_FIELD) ? $media->get(static::DAM_FIELD)->first() : NULL;
    $asset = trim((string) ($item?->asset_id ?? ''));
    $version = trim((string) ($item?->version_id ?? ''));
    return $asset !== '' && $version !== '' ? "acquia-dam://$asset/$version.png" : '';
  }

  /**
   * The Acquia DAM image's focal point record, or NULL.
   *
   * The one for the whole image first, else one saved for a single image
   * style (how Acquia DAM's own form saves them).
   */
  public static function damCrop(MediaInterface $media, string $type): ?CropInterface {
    $uri = static::damUri($media);
    if ($uri === '' || $media->isNew()) {
      return NULL;
    }
    $version = basename($uri, '.png');
    $found = NULL;
    $crops = \Drupal::entityTypeManager()->getStorage('crop')->loadByProperties([
      'type' => $type,
      'entity_type' => 'media',
      'entity_id' => $media->id(),
    ]);
    foreach ($crops as $crop) {
      $crop_uri = (string) $crop->get('uri')->value;
      if ($crop_uri === $uri) {
        return $crop;
      }
      if ($found === NULL && str_contains($crop_uri, $version)) {
        $found = $crop;
      }
    }
    return $found;
  }

  /**
   * Widen's crop anchor (k=) nearest to a focal point; 'c' is the center.
   */
  public static function widenAnchor(?array $focus): string {
    if ($focus === NULL) {
      return 'c';
    }
    $anchor = ($focus['y'] < 34 ? 'n' : ($focus['y'] > 66 ? 's' : '')) . ($focus['x'] < 34 ? 'w' : ($focus['x'] > 66 ? 'e' : ''));
    return $anchor === '' ? 'c' : $anchor;
  }

  /**
   * The focal point of an Acquia DAM image.
   */
  private static function dam(MediaInterface $media, string $type): ?array {
    $crop = static::damCrop($media, $type);
    if ($crop === NULL) {
      return NULL;
    }
    $helper = \Drupal::service('acquia_dam.image_style_support');
    $size = $helper->getImageDimensions($media);
    if ($size === NULL) {
      return NULL;
    }
    $position = $crop->position();
    return static::percent($helper->absoluteToRelativeEmbed((int) $position['x'], (int) $position['y'], $size[0], $size[1]));
  }

  /**
   * The focal point of an uploaded image.
   */
  private static function file(MediaInterface $media, string $type): ?array {
    $field = $media->getSource()->getSourceFieldDefinition($media->get('bundle')->entity)?->getName();
    $item = $field !== NULL ? $media->get($field)->first() : NULL;
    if (!$item instanceof ImageItem || !$item->entity instanceof FileInterface) {
      return NULL;
    }
    $width = (int) $item->width;
    $height = (int) $item->height;
    $crop = \Drupal::entityTypeManager()->getStorage('crop')->getCrop($item->entity->getFileUri(), $type);
    if (!$crop instanceof CropInterface || $width <= 0 || $height <= 0) {
      return NULL;
    }
    $position = $crop->position();
    return static::percent(['x' => $position['x'] / $width * 100, 'y' => $position['y'] / $height * 100]);
  }

  /**
   * Whole percentages between 0 and 100.
   */
  private static function percent(array $position): array {
    $clean = static fn (int|float $n): int => (int) max(0, min(100, round($n)));
    return ['x' => $clean($position['x']), 'y' => $clean($position['y'])];
  }

}
