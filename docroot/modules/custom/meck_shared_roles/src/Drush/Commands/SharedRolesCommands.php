<?php

declare(strict_types=1);

namespace Drupal\meck_shared_roles\Drush\Commands;

use Drupal\meck_shared_roles\SharedRoles;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush: copy County's roles, workflow and workflow emails here.
 */
final class SharedRolesCommands extends DrushCommands {

  public function __construct(private readonly SharedRoles $roles) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_shared_roles.sync'));
  }

  /**
   * Copies County's roles, Editorial workflow and workflow emails.
   */
  #[CLI\Command(name: 'meck-shared-roles:sync')]
  #[CLI\Option(name: 'dry-run', description: 'Only list what would change.')]
  #[CLI\Usage(name: 'drush meck-shared-roles:sync --dry-run', description: 'What would change on this site.')]
  public function sync(array $options = ['dry-run' => FALSE]): int {
    $dry = (bool) $options['dry-run'];
    $result = $this->roles->refresh($dry);
    if ($result === NULL) {
      $this->logger()->error('Not read from County: ' . $this->roles->status()['message']);
      return self::EXIT_FAILURE;
    }
    foreach ($result['changes'] as $line) {
      $this->output()->writeln(($dry ? 'WOULD ' : 'DONE ') . $line);
    }
    foreach ($result['notes'] as $line) {
      $this->output()->writeln('NOTE ' . $line);
    }
    if (!$result['changes']) {
      $this->output()->writeln('Nothing to change: this site matches County.');
    }
    return self::EXIT_SUCCESS;
  }

}
