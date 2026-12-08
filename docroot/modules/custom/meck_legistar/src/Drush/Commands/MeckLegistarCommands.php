<?php

namespace Drupal\meck_legistar\Drush\Commands;

use Drupal\meck_legistar\LegistarImporter;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for the Legistar meeting import.
 */
final class MeckLegistarCommands extends DrushCommands {

  public function __construct(protected LegistarImporter $importer) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_legistar.importer'));
  }

  /**
   * Imports Legistar meetings as Event content, regardless of the schedule.
   */
  #[CLI\Command(name: 'meck-legistar:import')]
  #[CLI\Option(name: 'force', description: 'Update every meeting, even when Legistar reports no change.')]
  #[CLI\Usage(name: 'drush -l calendar.mecknc.gov meck-legistar:import', description: 'Import meetings into the calendar site.')]
  public function import(array $options = ['force' => FALSE]): void {
    $counts = $this->importer->import((bool) $options['force']);
    $this->logger()->success(dt('Legistar import finished: @created created, @updated updated, @unchanged unchanged, @removed removed, @skipped skipped.', [
      '@created' => $counts['created'],
      '@updated' => $counts['updated'],
      '@unchanged' => $counts['unchanged'],
      '@removed' => $counts['removed'],
      '@skipped' => $counts['skipped'],
    ]));
  }

}
