<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Queue\QueueFactory;

/**
 * Decides which collections are due and puts them on the sync queue.
 *
 * Each used collection is checked every sync_interval seconds (default 300).
 * After a failure the wait doubles (up to 12 intervals), so a DAM outage or
 * rate limit is not hammered. A collection already on the queue is not
 * added again, so several blocks sharing it cause one fetch.
 */
class SyncScheduler {

  /**
   * The queue name (and QueueWorker plugin ID).
   */
  const QUEUE = 'meck_dam_collection_sync';

  public function __construct(
    protected SnapshotStore $store,
    protected QueueFactory $queueFactory,
    protected ConfigFactoryInterface $configFactory,
    protected TimeInterface $time,
  ) {}

  /**
   * Seconds between checks of one collection.
   */
  public function interval(): int {
    return max(60, (int) ($this->configFactory->get('meck_dam_collections.settings')->get('sync_interval') ?: 300));
  }

  /**
   * Whether a collection is due now.
   */
  public function isDue(string $id): bool {
    $status = $this->store->status($id);
    if (!empty($status['queued']) && (int) $status['queued'] > $this->time->getCurrentTime() - 3600) {
      return FALSE;
    }
    $wait = $this->interval() * min(12, 2 ** max(0, (int) ($status['failures'] ?? 0)));
    return (int) $status['last_attempt'] <= $this->time->getCurrentTime() - $wait;
  }

  /**
   * Queues every used collection that is due.
   *
   * @return string[]
   *   The collection IDs queued.
   */
  public function queueDue(): array {
    $queued = [];
    foreach ($this->store->used() as $id) {
      if ($this->isDue($id)) {
        $this->queue($id);
        $queued[] = $id;
      }
    }
    return $queued;
  }

  /**
   * Queues one collection now (a new block, or a webhook for its asset).
   */
  public function queue(string $id): void {
    $status = $this->store->status($id);
    if (!empty($status['queued']) && (int) $status['queued'] > $this->time->getCurrentTime() - 3600) {
      return;
    }
    $this->store->setStatus($id, ['queued' => $this->time->getCurrentTime()]);
    $this->queueFactory->get(self::QUEUE)->createItem(['id' => $id]);
  }

}
