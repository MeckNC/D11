<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\Drush\Commands;

use Drupal\meck_dam_collections\CollectionDirectory;
use Drupal\meck_dam_collections\CollectionSync;
use Drupal\meck_dam_collections\SnapshotStore;
use Drupal\meck_dam_collections\SyncScheduler;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush: sync and inspect DAM collection copies.
 */
final class CollectionCommands extends DrushCommands {

  public function __construct(
    protected CollectionSync $sync,
    protected SnapshotStore $store,
    protected SyncScheduler $scheduler,
    protected CollectionDirectory $directory,
  ) {
    parent::__construct();
  }

  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('meck_dam_collections.sync'),
      $container->get('meck_dam_collections.store'),
      $container->get('meck_dam_collections.scheduler'),
      $container->get('meck_dam_collections.directory'),
    );
  }

  /**
   * Syncs collections now: one ID, every used one (--all) or the due ones.
   */
  #[CLI\Command(name: 'meck-dam:collections-sync', aliases: ['mdc-sync'])]
  #[CLI\Argument(name: 'id', description: 'A DAM collection ID.')]
  #[CLI\Option(name: 'all', description: 'Every collection a block uses, due or not.')]
  #[CLI\Usage(name: 'drush mdc-sync', description: 'Sync the collections that are due (what cron does).')]
  public function sync(string $id = '', array $options = ['all' => FALSE]): void {
    $ids = $id !== '' ? [$id] : ($options['all'] ? $this->store->used() : array_values(array_filter($this->store->used(), [$this->scheduler, 'isDue'])));
    foreach ($ids as $cid) {
      $r = $this->sync->sync($cid);
      $this->io()->writeln(sprintf('%s: %s%s%s', $cid, $r['result'], $r['count'] !== NULL ? ', ' . $r['count'] . ' files' : '', $r['error'] !== '' ? ' (' . $r['error'] . ')' : ''));
    }
    if (!$ids) {
      $this->io()->writeln('Nothing due.');
    }
  }

  /**
   * Lists the collections this site's blocks use and their sync state.
   */
  #[CLI\Command(name: 'meck-dam:collections-status', aliases: ['mdc-status'])]
  public function status(): void {
    foreach ($this->store->used() as $id) {
      $s = $this->store->status($id);
      $snap = $this->store->snapshot($id);
      $this->io()->writeln(sprintf("%s\t%s\t%s files\tlast good %s\t%s", $id, $s['title'] ?: ($snap['title'] ?? ''), $snap !== NULL ? count($snap['items']) : '-', $s['last_success'] ? date('Y-m-d H:i', (int) $s['last_success']) : 'never', $s['error']));
    }
  }

  /**
   * Finds DAM collections by title (for testing the picker).
   */
  #[CLI\Command(name: 'meck-dam:collections-find', aliases: ['mdc-find'])]
  #[CLI\Argument(name: 'words', description: 'Words in the title.')]
  public function find(string $words): void {
    foreach ($this->directory->search($words, 50) as $c) {
      $this->io()->writeln(sprintf("%s\t%d files\t%s", $c['id'], $c['total_items'], $c['title']));
    }
  }

}
