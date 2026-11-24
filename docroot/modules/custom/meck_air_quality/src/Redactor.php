<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

/**
 * Removes API keys from any text before it is logged or displayed.
 */
final class Redactor {

  /**
   * Redacts the known key and any API_KEY query value.
   */
  public static function redact(string $text, ?string $key): string {
    if ($key !== NULL && $key !== '') {
      $text = str_replace([$key, rawurlencode($key)], '[redacted]', $text);
    }
    return (string) preg_replace('/(api_key=)[^&\s"\')]+/i', '$1[redacted]', $text);
  }

}
