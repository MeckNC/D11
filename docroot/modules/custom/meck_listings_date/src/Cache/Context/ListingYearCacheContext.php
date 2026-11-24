<?php

declare(strict_types=1);

namespace Drupal\meck_listings_date\Cache\Context;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\Context\CacheContextInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_listings_date\ListingDateFormatter;

/**
 * Varies Drupal render and dynamic page caches by the New York year.
 */
final class ListingYearCacheContext implements CacheContextInterface {

  public function __construct(private readonly ListingDateFormatter $formatter) {}

  /**
   * {@inheritdoc}
   */
  public static function getLabel() {
    return new TranslatableMarkup('Meck listings calendar year');
  }

  /**
   * {@inheritdoc}
   */
  public function getContext(): string {
    return $this->formatter->currentYear();
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata(): CacheableMetadata {
    return new CacheableMetadata();
  }

}
