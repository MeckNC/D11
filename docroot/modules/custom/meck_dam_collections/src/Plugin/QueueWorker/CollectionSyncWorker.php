<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\Plugin\QueueWorker;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_dam_collections\CollectionSync;
use Drupal\meck_dam_collections\SnapshotStore;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Syncs one DAM collection (queued by cron, a new block or a webhook).
 */
#[QueueWorker(
  id: 'meck_dam_collection_sync',
  title: new TranslatableMarkup('Sync DAM collections'),
  cron: ['time' => 120],
)]
final class CollectionSyncWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  public function __construct(array $configuration, $plugin_id, $plugin_definition, protected CollectionSync $sync, protected SnapshotStore $store) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('meck_dam_collections.sync'), $container->get('meck_dam_collections.store'));
  }

  /**
   * {@inheritdoc}
   *
   * A failed sync is recorded in the status and retried on a later run
   * (with a growing wait), not by putting the item back on the queue.
   */
  public function processItem($data) {
    $id = (string) ($data['id'] ?? '');
    if ($id === '') {
      return;
    }
    $this->store->setStatus($id, ['queued' => 0]);
    $this->sync->sync($id);
  }

}
