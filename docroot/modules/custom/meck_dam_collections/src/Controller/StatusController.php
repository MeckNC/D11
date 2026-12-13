<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\meck_dam_collections\SnapshotStore;
use Drupal\meck_dam_collections\SyncScheduler;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin page: the collections this site's blocks use and their sync state.
 */
final class StatusController extends ControllerBase {

  public function __construct(protected SnapshotStore $store, protected SyncScheduler $scheduler, protected DateFormatterInterface $dates) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_dam_collections.store'), $container->get('meck_dam_collections.scheduler'), $container->get('date.formatter'));
  }

  public function page(): array {
    $rows = [];
    foreach ($this->store->used() as $id) {
      $s = $this->store->status($id);
      $snap = $this->store->snapshot($id);
      $when = static fn(int $t): string => $t > 0 ? $this->dates->format($t, 'short') : (string) $this->t('never');
      $rows[] = [
        $s['title'] ?: ($snap['title'] ?? $id),
        $snap !== NULL ? count($snap['items']) : $this->t('not yet'),
        $when((int) $s['last_success']),
        $when((int) $s['last_attempt']),
        $s['error'] ?: $this->t('none'),
      ];
    }
    return [
      'intro' => ['#markup' => '<p>' . $this->t('Acquia DAM collections that Document List and Photo Gallery blocks on this site use. Each is checked every @n minutes (cron must run that often) and right after a DAM webhook for one of its files. A listing changes only after a complete read; when a read fails, visitors keep seeing the last good copy.', ['@n' => (int) round($this->scheduler->interval() / 60)]) . '</p>'],
      'table' => [
        '#type' => 'table',
        '#header' => [$this->t('Collection'), $this->t('Files'), $this->t('Last good read'), $this->t('Last try'), $this->t('Last problem')],
        '#rows' => $rows,
        '#empty' => $this->t('No block on this site lists a DAM collection yet.'),
      ],
      '#cache' => ['max-age' => 0],
    ];
  }

}
