<?php

namespace Drupal\acquia_dam;

/**
 * Create widen specific image url.
 */
final class EmbedCodeUrlBuilder {

  /**
   * Image formats available on the Widen end.
   *
   * @see \Drupal\image\Plugin\Field\FieldType\ImageItem::defaultFieldSettings()
   */
  const AVAILABLE_IMAGE_FORMATS = [
    'gif',
    'jpeg',
    'jpg',
    'png',
    'web',
#   'webp',
  ];

  /**
   * Converts image effect plugin configuration to query parameters.
   *
   * @param array $effects
   *   Array of effects from a particular style.
   * @param array $image_properties
   *   Image properties.
   * @param string $uri
   *   Image uri.
   *
   * @return array
   *   Query parameters for embed code URL.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public static function mapImageEffects(array $effects, array $image_properties, string $uri): array {
    $anchor_mapping = [
      'center-center' => 'c',
      'top' => 'n',
      'right-top' => 'ne',
      'right' => 'e',
      'right-bottom' => 'se',
      'bottom' => 's',
      'left-bottom' => 'sw',
      'left' => 'w',
      'left-top' => 'nw',
    ];
    $values = [];
    $values['format'] = 'web';

    foreach ($effects as $effect) {
      switch ($effect['id']) {
        case 'focal_point_scale_and_crop':
        case 'focal_point_crop':
          $crop_width = $effect['data']['width'];
          $crop_height = $effect['data']['height'];

          // Always request the crop up front. A missing crop entity, or a
          // crop larger than the source, must degrade to a centre crop rather
          // than emitting no crop parameters at all -- that makes the CDN
          // return the full, uncropped asset and blows out the layout.
          $values['crop'] = 'yes';
          $values['w'] = $crop_width;
          $values['h'] = $crop_height;

          // Both focal point effects are handled identically here.
          //
          // Widen offers two mutually exclusive crop modes, and `a` silently
          // wins whenever both are present:
          //   - `a=x,y`  a literal pixel window at the asset's native
          //              resolution. Pixel-accurate, but NEVER scaled, so a
          //              1024x555 style against a 2000x1331 asset returns a
          //              zoomed half-frame instead of the whole scaled image.
          //   - `k=<keyword>` a true cover-scale-then-crop: the asset is
          //              scaled to cover w x h and the named region is kept.
          // There is no parameter that crops to a window *and* scales it, so
          // honouring the focal point exactly and scaling are not both
          // achievable. Scaling is what the image style promises, so we scale
          // and express the editor's focal point as the nearest keep region.
          if (!isset($effect['data']['crop_type'])) {
            break;
          }

          $crop_storage = \Drupal::entityTypeManager()->getStorage('crop');
          /** @var \Drupal\crop\CropInterface|null $crop */
          $crop = $crop_storage->getCrop($uri, $effect['data']['crop_type']);
          // Crop entities for DAM assets are saved against a derivative URI
          // that carries a `.png` extension (see
          // ImageStyleHelper::buildUriForCrop()), while the render path
          // intentionally builds the derivative URI without an extension so
          // the CDN can optimise the format (see
          // AcquiaDamThemeHooks::preprocessResponsiveImage()). Retry the
          // lookup with the extension so a stored focal point is applied.
          if (!$crop) {
            $crop = $crop_storage->getCrop($uri . '.png', $effect['data']['crop_type']);
          }
          if (!$crop) {
            // No focal point set for this asset/style: centre crop.
            \Drupal::logger('acquia_dam')->debug(sprintf('No crop entity for %s; falling back to centre crop.', $uri));
            break;
          }

          /** @var \Drupal\acquia_dam\ImageStyleHelper $image_style_helper */
          $image_style_helper = \Drupal::service('acquia_dam.image_style_support');
          // Need to recalculate the values if those are higher than 2048.
          [$calculated_with, $calculated_height] = $image_style_helper->handleLargeImages($image_properties['width'], $image_properties['height']);

          $position = $crop->position();
          $keep = self::calculateKeepRegionForWiden(
            $position['x'],
            $position['y'],
            $crop_width,
            $crop_height,
            $calculated_with,
            $calculated_height
          );
          if ($keep !== NULL) {
            $values['k'] = $keep;
          }
          break;

        case 'image_convert':
          if (in_array($effect['data']['extension'], self::AVAILABLE_IMAGE_FORMATS, TRUE)) {
            $values['format'] = $effect['data']['extension'];
          }
          break;

        case 'image_rotate':
          $values['r'] = $effect['data']['degrees'];
          if ($effect['data']['bgcolor'] !== "") {
            $values['color'] = str_replace('#', '', $effect['data']['bgcolor']);
          }
          break;

        case 'image_resize':
          $values['w'] = self::getDimensionValue($effect['data']['width']);
          $values['h'] = self::getDimensionValue($effect['data']['height']);
          break;

        case 'image_crop':
          $values['crop'] = 'yes';
          $values['k'] = $anchor_mapping[$effect['data']['anchor']];

          $values['w'] = self::getDimensionValue($effect['data']['width']);
          $values['h'] = self::getDimensionValue($effect['data']['height']);

          break;

        case 'image_scale':
          if ($effect['data']['width'] && $image_properties['aspect_ratio'] >= 1) {
            $values['w'] = self::calculateScaleDimensions(
              self::getDimensionValue($image_properties['width']),
              self::getDimensionValue($effect['data']['width']),
              $effect['data']['upscale']
            );
            break;
          }

          // If width is not set or set but ratio lower than 1.
          if ($effect['data']['height']) {
            $values['h'] = self::calculateScaleDimensions(
              self::getDimensionValue($image_properties['height']),
              self::getDimensionValue($effect['data']['height']),
              $effect['data']['upscale']
            );
          }

          break;

        case 'image_scale_and_crop':
          $values['crop'] = 'yes';
          $values['k'] = $anchor_mapping[$effect['data']['anchor']] ?? 'c';
          $values['w'] = self::calculateScaleDimensions(
            $image_properties['width'],
            self::getDimensionValue($effect['data']['width']),
            TRUE
          );
          $values['h'] = self::calculateScaleDimensions(
            $image_properties['height'],
            self::getDimensionValue($effect['data']['height']),
            TRUE
          );
          break;
      }
    }
    return $values;
  }

  /**
   * Scale dimension calculation.
   *
   * @param int $original_dimension
   *   Original image dimension.
   * @param int $scale_dimension
   *   Requested scale dimension.
   * @param bool $upscale
   *   Allow upscale.
   *
   * @return int
   *   Returns the correct scale dimension.
   */
  protected static function calculateScaleDimensions(int $original_dimension, int $scale_dimension, bool $upscale): int {
    if ($original_dimension > $scale_dimension) {
      return $scale_dimension;
    }

    if ($upscale && $scale_dimension > $original_dimension) {
      return $scale_dimension;
    }

    return $original_dimension;
  }

  /**
   * Gets a dimension value.
   *
   * @param int $number
   *   Current dimension value.
   *
   * @return int
   *   Returns the current value or maximum allowed if the current is higher.
   */
  protected static function getDimensionValue(int $number): int {
    return $number > 2048 ? 2048 : $number;
  }

  /**
   * Maps a focal point to the nearest Widen "keep" region.
   *
   * Widen's `k` parameter performs a true cover-scale-then-crop: the asset is
   * scaled until it covers the requested width and height, then the named
   * region is kept. Only one axis is ever cropped -- whichever overflows after
   * the cover scale -- so only the three keep values along that axis are
   * meaningful. We work out where the focal point would place the crop window
   * in the scaled image and snap to whichever of the three available window
   * positions (start, centre, end) is closest.
   *
   * @param int $focal_x
   *   Focal point x coordinate, in source pixels.
   * @param int $focal_y
   *   Focal point y coordinate, in source pixels.
   * @param int $crop_width
   *   Target width of the image style.
   * @param int $crop_height
   *   Target height of the image style.
   * @param int $origin_width
   *   Width of the source image, already capped to Widen's maximum.
   * @param int $origin_height
   *   Height of the source image, already capped to Widen's maximum.
   *
   * @return string|null
   *   A Widen keep keyword, or NULL when neither axis is cropped and Widen's
   *   default is already correct.
   */
  protected static function calculateKeepRegionForWiden(int $focal_x, int $focal_y, int $crop_width, int $crop_height, int $origin_width, int $origin_height): ?string {
    if ($origin_width <= 0 || $origin_height <= 0 || $crop_width <= 0 || $crop_height <= 0) {
      return NULL;
    }

    // Cover scale: the smallest factor that makes the source cover the target.
    $scale = max($crop_width / $origin_width, $crop_height / $origin_height);
    $scaled_width = $origin_width * $scale;
    $scaled_height = $origin_height * $scale;

    // How much of each axis has to be cropped away after that scale. Rounding
    // error leaves a sub-pixel value on the axis that is not cropped.
    $overflow_x = $scaled_width - $crop_width;
    $overflow_y = $scaled_height - $crop_height;

    if ($overflow_x < 1 && $overflow_y < 1) {
      // Source and target share an aspect ratio; nothing is cropped away.
      return NULL;
    }

    if ($overflow_x >= $overflow_y) {
      $offset = ($focal_x * $scale) - ($crop_width / 2);
      $overflow = $overflow_x;
      $regions = ['w', 'c', 'e'];
    }
    else {
      $offset = ($focal_y * $scale) - ($crop_height / 2);
      $overflow = $overflow_y;
      $regions = ['n', 'c', 's'];
    }

    // Clamp the ideal window to the image, then snap to the nearest of the
    // three window positions Widen can actually produce.
    $offset = max(0.0, min((float) $overflow, (float) $offset));
    $candidates = [0.0, $overflow / 2, (float) $overflow];

    $best = 0;
    foreach ($candidates as $index => $candidate) {
      if (abs($candidate - $offset) < abs($candidates[$best] - $offset)) {
        $best = $index;
      }
    }

    return $regions[$best];
  }

  /**
   * Anchor point calculation.
   *
   * We use position coordinates to calculate the proper anchor point for WIDEN.
   * Using anchor() method returns position values since focal point does not
   * save crop with and height value.
   *
   * @param int $coordinate
   *   Crop position x or y coordinate.
   * @param int $crop_length
   *   Width or height of the cropped image.
   * @param int $origin_length
   *   Width or height of the original image.
   *
   * @return int
   *   Returns the calculated anchor point.
   */
  protected static function calculateAnchorPointForWiden(int $coordinate, int $crop_length, int $origin_length): int {
    if ($coordinate - $crop_length / 2 <= 0) {
      return 0;
    }
    if ($coordinate + $crop_length / 2 > $origin_length) {
      return $origin_length - $crop_length;
    }

    return $coordinate - $crop_length / 2;
  }

}
