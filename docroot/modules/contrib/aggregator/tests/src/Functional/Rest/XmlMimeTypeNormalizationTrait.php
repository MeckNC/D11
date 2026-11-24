<?php

declare(strict_types=1);

namespace Drupal\Tests\aggregator\Functional\Rest;

/**
 * Defines a trait for normalizing mime type.
 */
trait XmlMimeTypeNormalizationTrait {

  /**
   * Fixes case of mime type on 11.4+.
   */
  protected static function normalizeMimeType(): void {
    if (\version_compare(\Drupal::VERSION, '11.3.999', '>=')) {
      static::$mimeType = 'text/xml; charset=utf-8';
    }
  }

}
