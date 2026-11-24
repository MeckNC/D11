<?php

namespace Drupal\aggregator\Plugin\QueueWorker;

use Drupal\aggregator\Entity\Feed;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Updates a feed's items.
 */
#[QueueWorker(
  id: self::PLUGIN_ID,
  title: new TranslatableMarkup('Aggregator refresh'),
  cron: ['time' => 60],
)]
class AggregatorRefresh extends QueueWorkerBase {

  public const PLUGIN_ID = 'aggregator_feeds';

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    $feed = Feed::load($data);
    if ($feed) {
      $feed->refreshItems();
    }
  }

}
