<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Drush\Commands;

use Drupal\acquia_connector\Command\RefreshSubscriptionCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush entry point for the acquia:refresh-subscription command.
 *
 * Drush discovers commands in this directory and instantiates them with
 * create(). The command itself lives in the parent class, which the core
 * "dr" CLI discovers on its own.
 */
#[AsCommand(
  name: BaseCommand::NAME,
  description: 'Refreshes Acquia Connector Subscription Data.',
  aliases: BaseCommand::ALIASES,
)]
final class RefreshSubscriptionCommand extends BaseCommand {

  /**
   * Creates the command from the Drupal container.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The Drupal service container.
   *
   * @return static
   *   The command.
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('acquia_connector.subscription'),
      $container->get('state'),
    );
  }

}
