<?php

declare(strict_types=1);

namespace Drupal\meck_global_content\Drush\Commands;

use Drupal\meck_global_content\GlobalContent;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for Meck Global Content (Drush 12 and 13).
 */
final class MeckGlobalContentCommands extends DrushCommands {

  public function __construct(protected GlobalContent $global) {
    parent::__construct();
  }

  /**
   * Creates the commands.
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_global_content.sync'));
  }

  /**
   * Copies www's shared blocks and redirects to this site (run on deploy).
   */
  #[CLI\Command(name: 'meck-global:sync', aliases: ['mgc-sync'])]
  #[CLI\Usage(name: 'drush meck-global:sync', description: 'Copy the shared content from www now.')]
  public function sync(): int {
    $result = $this->global->sync();
    foreach ($result['report'] as $line) {
      $this->logger()->notice($line);
    }
    if (!$result['ok']) {
      // A deploy goes on: the site keeps the content it already had.
      $this->logger()->warning(dt('Global content sync failed: @m. Nothing was changed.', ['@m' => $result['message']]));
      return self::EXIT_SUCCESS;
    }
    $this->logger()->success(dt('Global content: @m.', ['@m' => $result['message']]));
    return self::EXIT_SUCCESS;
  }

}
