<?php

declare(strict_types=1);

namespace Drupal\meck_shared_terms\Drush\Commands;

use Drupal\meck_shared_terms\SharedTerms;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Loads County's shared terms now.
 */
final class SharedTermsCommands extends DrushCommands {

  public function __construct(private readonly SharedTerms $terms) {
    parent::__construct();
  }

  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_shared_terms.sync'));
  }

  #[CLI\Command(name: 'meck-shared-terms:sync')]
  #[CLI\Usage(name: 'drush meck-shared-terms:sync', description: 'Make this site\'s shared lists (Department, Service type, Program type, Age group, News and Events category, Facility category) match County.')]
  public function sync(): int {
    if ($this->terms->isSource()) {
      $this->output()->writeln('This is County: the other sites follow it.');
      return self::EXIT_SUCCESS;
    }
    $this->terms->refresh(TRUE);
    $status = $this->terms->status();
    $this->output()->writeln(($status['ok'] === FALSE ? 'Not read: ' : 'Shared terms: ') . $status['message']);
    return $status['ok'] === FALSE ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

}
