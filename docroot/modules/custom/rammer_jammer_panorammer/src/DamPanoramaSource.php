<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer;

use Drupal\media\MediaInterface;

/**
 * Resolves a panorama URL for an Acquia DAM media item.
 *
 * Download-and-sync media keep their local file. Embed-mode media have only
 * an asset id. The URL comes from Acquia DAM's acquia-dam:// stream wrapper
 * (or the asset's original embed metadata). A JPEG rendition at most 4096
 * pixels wide is preferred, because that is the WebGL texture limit on many
 * phones. The original embed URL is the fallback.
 */
final class DamPanoramaSource {

  /**
   * Widest JPEG requested from the DAM CDN.
   */
  public const MAX_WIDTH = 4096;

  /**
   * Matching height for a 2:1 equirectangular image.
   */
  public const MAX_HEIGHT = 2048;

  /**
   * Remote panorama URL, or NULL when this media item is not a DAM asset.
   */
  public static function remoteUrl(MediaInterface $media): ?string {
    if (!\Drupal::moduleHandler()->moduleExists('acquia_dam')) {
      return NULL;
    }
    $source = $media->getSource();
    if (!method_exists($source, 'getSourceFieldValue')) {
      return NULL;
    }
    $value = $source->getSourceFieldValue($media);
    $asset_id = is_array($value) ? (string) ($value['asset_id'] ?? '') : '';
    if ($asset_id === '') {
      return NULL;
    }
    $version_id = (string) ($value['version_id'] ?? '');
    $uri = 'acquia-dam://' . $asset_id . ($version_id !== '' ? '/' . $version_id : '');
    $external = '';
    $wrapper = \Drupal::service('stream_wrapper_manager')->getViaUri($uri);
    if ($wrapper && method_exists($wrapper, 'getExternalUrl')) {
      $external = (string) $wrapper->getExternalUrl();
    }
    if ($external === '' && method_exists($source, 'getMetadata')) {
      $embeds = $source->getMetadata($media, 'embeds');
      if (is_array($embeds)) {
        $external = (string) ($embeds['original']['url'] ?? '');
      }
    }
    return $external !== '' ? self::scaledJpeg($external) : NULL;
  }

  /**
   * Prefer the DAM JPEG rendition at 4096×2048.
   *
   * The stream wrapper and EmbedCodeUrlBuilder already describe this shape:
   * /content/{id}/{format}/{file} with w and h query parameters. The host and
   * any existing parameters (such as the DAM user token) are kept.
   */
  public static function scaledJpeg(string $external_url, int $width = self::MAX_WIDTH, int $height = self::MAX_HEIGHT): string {
    $parts = parse_url($external_url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || empty($parts['path'])) {
      return $external_url;
    }
    if (!preg_match('#^(.*?/content/[^/]+/)[^/]+/([^/]+)$#', $parts['path'], $match)) {
      return $external_url;
    }
    $stem = pathinfo(rawurldecode($match[2]), PATHINFO_FILENAME);
    if ($stem === '') {
      return $external_url;
    }
    $path = $match[1] . 'jpeg/' . rawurlencode($stem) . '.jpeg';
    $query = [];
    if (!empty($parts['query'])) {
      parse_str($parts['query'], $query);
    }
    unset($query['download']);
    $query['w'] = (string) $width;
    $query['h'] = (string) $height;
    $url = $parts['scheme'] . '://' . $parts['host'] . $path;
    return $query ? $url . '?' . http_build_query($query) : $url;
  }

}
