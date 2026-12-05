<?php

declare(strict_types=1);

namespace Drupal\meck_optimize\Drush\Commands;

use Drupal\meck_optimize\Monsido;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Lists (and adds) Meck sites missing from Acquia Optimize.
 */
final class MeckOptimizeCommands extends DrushCommands {

  public function __construct(private readonly Monsido $monsido) {
    parent::__construct();
  }

  public static function create(ContainerInterface $container): self {
    return new self($container->get('meck_optimize.monsido'));
  }

  #[CLI\Command(name: 'meck-optimize:domains')]
  #[CLI\Option(name: 'add', description: 'Add the missing sites to Acquia Optimize (needs the Admin API key in Keys and settings). Omit to only list them.')]
  #[CLI\Usage(name: 'drush meck-optimize:domains', description: 'List the live sites that are not in Acquia Optimize.')]
  public function domains(array $options = ['add' => FALSE]): int {
    if (!$this->monsido->ready()) {
      $this->logger()->error('The Acquia Optimize service account is not set in Keys and settings.');
      return self::EXIT_FAILURE;
    }
    [$missing, $template, $count] = $this->monsido->missing();
    if (!$count) {
      $this->logger()->error('Acquia Optimize did not answer, or the account has no domains.');
      return self::EXIT_FAILURE;
    }
    $this->output()->writeln(sprintf('Acquia Optimize has %d domains; %d live Meck sites are missing.', $count, count($missing)));
    $failed = 0;
    foreach ($missing as $live => $request_host) {
      $title = Monsido::titleFor($live);
      if (!$options['add']) {
        $this->output()->writeln("  missing: https://$live  (\"$title\", Drupal site $request_host)");
        continue;
      }
      [$ok, $result] = $this->monsido->addDomain($live, $title, $template);
      $this->output()->writeln(($ok ? '  added: ' : '  NOT added: ') . "https://$live ($result)");
      $failed += $ok ? 0 : 1;
    }
    return $failed ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

}
