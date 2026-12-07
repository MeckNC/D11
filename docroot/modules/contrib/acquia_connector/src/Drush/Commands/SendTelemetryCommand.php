<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Drush\Commands;

use Drupal\acquia_connector\Command\SendTelemetryCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush entry point for the acquia:telemetry-send command.
 *
 * Drush discovers commands in this directory and instantiates them with
 * create(). The command itself lives in the parent class, which the core
 * "dr" CLI discovers on its own.
 */
#[AsCommand(
  name: BaseCommand::NAME,
  description: 'Sends the Drupal module statistics telemetry report now.',
  aliases: BaseCommand::ALIASES,
)]
final class SendTelemetryCommand extends BaseCommand {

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
    return new static($container->get('acquia_connector.telemetry_service'));
  }

}
