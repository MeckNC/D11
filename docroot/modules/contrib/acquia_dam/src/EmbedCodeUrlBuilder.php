<?php

namespace Drupal\acquia_dam;

use Drupal\crop\CropInterface;

/**
 * Create widen specific image url.
 */
final class EmbedCodeUrlBuilder {

  /**
   * Image formats available on the Acquia DAM (Widen) end.
   *
   * @see \Drupal\image\Plugin\Field\FieldType\ImageItem::defaultFieldSettings()
   */
  const AVAILABLE_IMAGE_FORMATS = [
    'gif',
    'jpeg',
    'jpg',
    'png',
    'web',
  // 'webp',
  ];

  /**
   * Converts image effect plugin configuration to query parameters.
   *
   * Only one focal point effect per image style is supported: this
   * translation produces a single crop box plus anchor per Widen URL, so
   * when multiple focal point effects are chained the last one's dimensions
   * win and can leave a stale anchor behind.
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
          $values['crop'] = 'yes';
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
          $values['k'] = 'c';
          if (isset($effect['data']['crop_type'])) {
            $crop = self::findCropEntity($uri, $effect['data']['crop_type']);
            if ($crop) {
              /** @var \Drupal\acquia_dam\ImageStyleHelper $image_style_helper */
              $image_style_helper = \Drupal::service('acquia_dam.image_style_support');
              $position = $crop->position();
              $relative = $image_style_helper->absoluteToRelativeEmbed(
                $position['x'],
                $position['y'],
                $image_properties['width'],
                $image_properties['height']
              );
              $values['k'] = self::focalPointToWidenKeep($relative['x'], $relative['y']);
            }
          }
          break;

        case 'focal_point_crop':
          if (isset($effect['data']['crop_type'])) {
            $params = self::getFocalPointCropParameters(
              $image_properties,
              $uri,
              $effect['data']['crop_type'],
              $effect['data']['width'],
              $effect['data']['height']
            );
            if ($params) {
              self::applyCropParameters($values, $params);
            }
          }
          break;

        case 'focal_point_crop_by_width':
          // Crop to a fixed width keeping the source aspect ratio, anchored
          // on the focal point. The height is derived from the source
          // dimensions.
          if (isset($effect['data']['width'])
            && isset($effect['data']['crop_type'])
            && !empty($image_properties['width'])) {
            $crop_width = $effect['data']['width'];
            $crop_height = (int) round($image_properties['height'] * ($crop_width / $image_properties['width']));
            $params = self::getFocalPointCropParameters($image_properties, $uri, $effect['data']['crop_type'], $crop_width, $crop_height);
            if ($params) {
              self::applyCropParameters($values, $params);
            }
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
   * Applies crop query parameters to the URL values array.
   *
   * Any stale 'a' anchor from an earlier effect is cleared first, then the
   * crop's own parameters are copied over. 'color' is passed through when
   * present (e.g. an image_rotate background) but is not cleared here.
   *
   * @param array $values
   *   The accumulated URL query values, modified in place.
   * @param array $params
   *   Crop parameters from getFocalPointCropParameters().
   */
  private static function applyCropParameters(array &$values, array $params): void {
    $values['crop'] = $params['crop'];
    $values['w'] = $params['w'];
    $values['h'] = $params['h'];
    unset($values['a']);
    if (isset($params['a'])) {
      $values['a'] = $params['a'];
    }
    if (isset($params['color'])) {
      $values['color'] = $params['color'];
    }
  }

  /**
   * Builds the Widen crop parameters for a focal point crop.
   *
   * Resolves the crop entity, converts the style's crop box from original
   * pixels into Widen's "web" rendition coordinate space (the source scaled to
   * at most 2048px) so the delivered crop frames the same area as the local
   * focal_point derivative, and converts the stored focal point position into a
   * Widen anchor point. A box that still exceeds the rendition is scaled down
   * uniformly to fit. Widen does not upscale a region smaller than the
   * requested canvas, it pads it, so the emitted box is the region size.
   *
   * @param array $image_properties
   *   Image properties.
   * @param string $uri
   *   Image uri.
   * @param string $crop_type
   *   Crop type of the focal point effect.
   * @param int $crop_width
   *   Width of the crop box, in original style pixels.
   * @param int $crop_height
   *   Height of the crop box, in original style pixels.
   *
   * @return array
   *   Crop, width, height and anchor ('a') query parameters, or empty when the
   *   crop cannot be applied (missing crop entity or unresolved dimensions).
   */
  protected static function getFocalPointCropParameters(array $image_properties, string $uri, string $crop_type, int $crop_width, int $crop_height): array {
    $crop = self::findCropEntity($uri, $crop_type);
    if (!$crop) {
      \Drupal::logger('acquia_dam')->error(sprintf('Cannot find crop entity for %s', $uri));
      return [];
    }

    /** @var \Drupal\acquia_dam\ImageStyleHelper $image_style_helper */
    $image_style_helper = \Drupal::service('acquia_dam.image_style_support');
    // Clamp source dimensions to the Acquia DAM (Widen) 2048px rendition.
    [$calculated_width, $calculated_height] = $image_style_helper->handleLargeImages($image_properties['width'], $image_properties['height']);

    // Bail on missing dimensions (avoids divide by zero).
    if ($calculated_width < 1 || $calculated_height < 1
      || empty($image_properties['width']) || empty($image_properties['height'])) {
      return [];
    }

    // Scale the crop box into the rendition's coordinate space so the framing
    // matches the local derivative. Scale the true style box, then shrink
    // uniformly below if it still exceeds the rendition: capping the box at
    // 2048 before scaling would shrink it twice and warp the aspect ratio.
    $scale_x = $calculated_width / $image_properties['width'];
    $scale_y = $calculated_height / $image_properties['height'];
    $crop_width = (int) round($crop_width * $scale_x);
    $crop_height = (int) round($crop_height * $scale_y);

    if ($crop_width < 1 || $crop_height < 1) {
      return [];
    }

    // Shrink a box larger than the source to fit, keeping aspect ratio. The
    // 2048 clamp cancels out of this ratio, so the branch fires whenever the
    // style box exceeds the source, at any source size.
    $overflow = max($crop_width / $calculated_width, $crop_height / $calculated_height);
    if ($overflow > 1) {
      $crop_width = (int) round($crop_width / $overflow);
      $crop_height = (int) round($crop_height / $overflow);
    }

    $position = $crop->position();
    return [
      'crop' => 'yes',
      'w' => $crop_width,
      'h' => $crop_height,
      'a' => self::calculateAnchorPointForWiden($position['x'], $crop_width, $calculated_width)
      . ','
      . self::calculateAnchorPointForWiden($position['y'], $crop_height, $calculated_height),
    ];
  }

  /**
   * Maps a relative focal point to the nearest Widen keep anchor.
   *
   * @param int $x
   *   Relative horizontal focal point (0-100).
   * @param int $y
   *   Relative vertical focal point (0-100).
   *
   * @return string
   *   Widen keep anchor: c, n, s, e, w, ne, nw, se, sw.
   */
  protected static function focalPointToWidenKeep(int $x, int $y): string {
    $horizontal = $x < 34 ? 'w' : ($x > 66 ? 'e' : '');
    $vertical = $y < 34 ? 'n' : ($y > 66 ? 's' : '');
    $keep = $vertical . $horizontal;
    return $keep === '' ? 'c' : $keep;
  }

  /**
   * Lists the crop URI storage variants for a derivative URI.
   *
   * Core stores crops against the derivative URI, but legacy rows may use
   * the bare source URI or its extension-less form, so all are returned in
   * lookup order.
   *
   * @param string $uri
   *   The derivative image uri to resolve.
   *
   * @return string[]
   *   Deduplicated candidate crop URIs.
   */
  public static function getCropSourceUris(string $uri): array {
    // Core pattern: {scheme}://styles/{style}/{scheme}/{target}. The scheme
    // appears twice; extension-less rows are the legacy storage form.
    if (preg_match('#^([a-z0-9-]+)://styles/[^/]+/[a-z0-9-]+/(.+?)(?:\.\w+)?$#', $uri, $matches)) {
      $source_uri = $matches[1] . '://' . $matches[2];
    }
    else {
      $source_uri = $uri;
    }
    // Crops are stored against the full derivative URI including its file
    // extension. When the caller passes the extension-less form (core's
    // buildUri() output), the extension-restored derivative is the only
    // candidate that matches storage; deriving the source URI alone would
    // strip the extension and never resolve the stored row. Only append an
    // extension when the given URI does not already carry one, so a URI that
    // already ends in .png does not also produce a .png.png lookup.
    $candidates = [$uri];
    if (!preg_match('#\.\w+$#', $uri)) {
      $candidates[] = $uri . '.png';
    }
    return array_values(
      array_unique(array_merge($candidates, [$source_uri, $source_uri . '.png']))
    );
  }

  /**
   * Finds a crop across URI storage variants.
   *
   * Covers the derivative, derivative.png, bare, and bare.png forms.
   *
   * @param string $uri
   *   The derivative image uri the stream wrapper looks up.
   * @param string $crop_type
   *   The crop type to look up.
   *
   * @return \Drupal\crop\CropInterface|null
   *   The crop entity, or NULL when no known URI form has a matching row.
   */
  protected static function findCropEntity(string $uri, string $crop_type): ?CropInterface {
    $storage = \Drupal::entityTypeManager()->getStorage('crop');
    foreach (self::getCropSourceUris($uri) as $candidate) {
      $crop = $storage->getCrop($candidate, $crop_type);
      if ($crop) {
        return $crop;
      }
    }
    return NULL;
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
      // The box is shrunk to fit the rendition above, so it can never be
      // longer than the origin and this cannot drop below 0.
      return $origin_length - $crop_length;
    }

    return (int) round($coordinate - $crop_length / 2);
  }

}
