<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Commands;

// Drush 12 moved the interface to a new namespace and deprecated the old one.
// Drush 11 only has the old one, so alias it to the new name there.
if (!interface_exists('\Drush\Commands\sql\sanitize\SanitizePluginInterface')) {
  class_alias('\Drush\Drupal\Commands\sql\SanitizePluginInterface', '\Drush\Commands\sql\sanitize\SanitizePluginInterface');
}

use Consolidation\AnnotatedCommand\CommandData;
use Drupal\Core\State\StateInterface;
use Drush\Commands\DrushCommands;
use Drush\Commands\sql\sanitize\SanitizePluginInterface;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Acquia Connector integration to SQL sanitize for Drush.
 *
 * @deprecated in acquia_connector:4.2.0 and is removed from
 *   acquia_connector:5.0.0. Drush 13.7 and later use
 *   \Drupal\acquia_connector\Drush\Listeners\SanitizeListener
 *   instead. This class is only loaded by earlier Drush versions through
 *   drush.services.yml.
 *
 * @see https://www.drupal.org/project/acquia_connector/issues/3594574
 */
final class SqlSanitizeCommands extends DrushCommands implements SanitizePluginInterface {

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  private StateInterface $state;

  /**
   * Constructs a new SqlSanitizeCommands object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(StateInterface $state) {
    parent::__construct();
    $this->state = $state;
  }

  /**
   * Removes Acquia Connector information from the database.
   *
   * {@inheritdoc}
   *
   * @hook post-command sql-sanitize
   */
  public function sanitize($result, CommandData $commandData): void {
    // Also removes any legacy state key data.
    $this->state->deleteMultiple([
      'acquia_subscription_data',
      'acquia_connector.subscription_data',
      'acquia_connector.key',
      'acquia_connector.identifier',
      'acquia_connector.application_uuid',
    ]);
    $this->logger()->success(dt('Removed Acquia Connector Keys.'));
  }

  /**
   * {@inheritdoc}
   *
   * @hook on-event sql-sanitize-confirms
   */
  public function messages(&$messages, InputInterface $input): void {
    $messages[] = dt('Remove Acquia Connector Keys.');
  }

}
