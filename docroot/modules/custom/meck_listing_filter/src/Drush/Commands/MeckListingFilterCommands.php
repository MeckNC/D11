<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Drush\Commands;

use Drupal\meck_listing_filter\Snapshot;
use Drupal\meck_listing_filter\SourceManager;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for Meck Listing Filter (Drush 12 and 13).
 */
final class MeckListingFilterCommands extends DrushCommands {

  public function __construct(
    protected SourceManager $sources,
    protected Snapshot $snapshot,
  ) {
    parent::__construct();
  }

  /**
   * Creates the commands.
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('meck_listing_filter.sources'),
      $container->get('meck_listing_filter.snapshot'),
    );
  }

  /**
   * Rebuilds listing copies from the search index now.
   */
  #[CLI\Command(name: 'meck-listing-filter:refresh', aliases: ['mlf-refresh'])]
  #[CLI\Argument(name: 'source', description: 'A listing (services, historic_properties…); all when left out.')]
  #[CLI\Usage(name: 'drush meck-listing-filter:refresh', description: 'Rebuild every listing on this site.')]
  #[CLI\Usage(name: 'drush meck-listing-filter:refresh services', description: 'Rebuild the services listing only.')]
  public function refresh(string $source = ''): int {
    $ids = $source !== '' ? [$source] : array_keys($this->sources->all());
    $failed = 0;
    foreach ($ids as $id) {
      if (!$this->sources->get($id)) {
        $this->logger()->error(dt('No listing called @id on this site.', ['@id' => $id]));
        $failed++;
        continue;
      }
      if ($this->snapshot->refresh($id)) {
        $count = $this->snapshot->status()[$id]['count'] ?? 0;
        $this->logger()->success(dt('@id: @n items.', ['@id' => $id, '@n' => $count]));
      }
      else {
        $this->logger()->warning(dt('@id: not refreshed; the last good copy is kept.', ['@id' => $id]));
        $failed++;
      }
    }
    return $failed ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

}
