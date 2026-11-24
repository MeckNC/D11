<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Drush\Commands;

use Consolidation\OutputFormatters\StructuredData\RowsOfFields;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\meck_not_found_feedback\HitStorage;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for 404 feedback (Drush 12 and 13).
 */
final class MeckNotFoundFeedbackCommands extends DrushCommands {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected TimeInterface $time,
    protected HitStorage $storage,
  ) {
    parent::__construct();
  }

  /**
   * Creates the commands.
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('config.factory'),
      $container->get('datetime.time'),
      $container->get('meck_not_found_feedback.storage'),
    );
  }

  /**
   * Lists the most-hit broken addresses.
   */
  #[CLI\Command(name: 'meck-404:stats', aliases: ['mnf-stats'])]
  #[CLI\Option(name: 'days', description: 'Days to include (default 30).')]
  #[CLI\Option(name: 'limit', description: 'Most addresses to list (default 25).')]
  #[CLI\Option(name: 'status', description: 'open (default), fixed, ignored or all.')]
  #[CLI\FieldLabels(labels: ['url' => 'Broken URL', 'hits' => 'Hits', 'internal' => 'From our pages', 'comments' => 'Comments', 'last' => 'Last seen', 'status' => 'Status'])]
  #[CLI\DefaultTableFields(fields: ['url', 'hits', 'internal', 'comments', 'last', 'status'])]
  #[CLI\Usage(name: 'drush meck-404:stats', description: 'Open broken addresses from the last 30 days, most hits first.')]
  #[CLI\Usage(name: 'drush meck-404:stats --days=7 --limit=10 --format=csv', description: 'Top 10 from the last week as CSV.')]
  public function stats(array $options = ['days' => 30, 'limit' => 25, 'status' => 'open', 'format' => 'table']): RowsOfFields {
    $days = max(1, (int) $options['days']);
    $limit = max(1, (int) $options['limit']);
    $status = in_array($options['status'], HitStorage::STATUSES, TRUE) ? $options['status'] : 'open';
    $now = $this->time->getRequestTime();
    $from = $now - $days * 86400;
    $totals = $this->storage->totalsSince($from);
    $this->logger()->notice(dt('Last @d days: @h hits on @u addresses; @i from our own pages; @c with comments.', [
      '@d' => $days,
      '@h' => $totals['hits'],
      '@u' => $totals['urls'],
      '@i' => $totals['internal'],
      '@c' => $totals['comments'],
    ]));
    $rows = [];
    foreach (array_slice($this->storage->groups(['from' => $from, 'to' => $now, 'status' => $status]), 0, $limit) as $g) {
      $rows[] = [
        'url' => $g['path'] . ($g['query'] !== '' ? '?' . $g['query'] : ''),
        'hits' => $g['hits'],
        'internal' => $g['internal'],
        'comments' => $g['comments'],
        'last' => date('Y-m-d H:i', $g['last']),
        'status' => $g['status'],
      ];
    }
    return new RowsOfFields($rows);
  }

  /**
   * Deletes old 404 hits and their comments now (cron also does this).
   */
  #[CLI\Command(name: 'meck-404:purge', aliases: ['mnf-purge'])]
  #[CLI\Option(name: 'older-than', description: 'Delete hits older than this many days (default: the retention setting).')]
  #[CLI\Usage(name: 'drush meck-404:purge', description: 'Delete hits older than the retention setting (180 days by default).')]
  #[CLI\Usage(name: 'drush meck-404:purge --older-than=30 -y', description: 'Delete hits more than 30 days old without asking.')]
  public function purge(array $options = ['older-than' => NULL]): int {
    $days = $options['older-than'] === NULL
      ? (int) $this->configFactory->get('meck_not_found_feedback.settings')->get('retention_days')
      : (int) $options['older-than'];
    if ($days < 1) {
      $this->logger()->error(dt('--older-than must be at least 1 day.'));
      return self::EXIT_FAILURE;
    }
    $before = $this->time->getRequestTime() - $days * 86400;
    $count = $this->storage->countBefore($before);
    if (!$count) {
      $this->logger()->success(dt('Nothing older than @d days.', ['@d' => $days]));
      return self::EXIT_SUCCESS;
    }
    if (!$this->io()->confirm((string) \Drupal::translation()->formatPlural($count, 'Delete 1 hit older than @d days? This cannot be undone.', 'Delete @count hits older than @d days? This cannot be undone.', ['@d' => $days]))) {
      $this->logger()->notice(dt('Cancelled.'));
      return self::EXIT_SUCCESS;
    }
    $deleted = $this->storage->purge($before);
    $this->logger()->success(dt('Deleted @n hits older than @d days.', ['@n' => $deleted, '@d' => $days]));
    return self::EXIT_SUCCESS;
  }

}
