<?php

namespace Drupal\aggregator_test\Plugin\aggregator\fetcher;

use Drupal\aggregator\Attribute\AggregatorFetcher;
use Drupal\aggregator\FeedInterface;
use Drupal\aggregator\Plugin\aggregator\fetcher\DefaultFetcher;
use Drupal\aggregator\Plugin\FetcherInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a test fetcher implementation.
 *
 * Uses http_client class to download the feed.
 */
#[AggregatorFetcher(
  id: 'aggregator_test_fetcher',
  title: new TranslatableMarkup('Test fetcher')
)]
class TestFetcher extends DefaultFetcher implements FetcherInterface {

  /**
   * {@inheritdoc}
   */
  public function fetch(FeedInterface $feed) {
    if ($feed->label() == 'Do not fetch') {
      return FALSE;
    }
    return parent::fetch($feed);
  }

}
