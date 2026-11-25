<?php

declare(strict_types=1);

namespace Drupal\depcalc\Command;

use Drupal\depcalc\Cache\DepcalcCacheBackend;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Clears the depcalc cache.
 *
 * Drupal 11.4 and later discover this command for the core "dr" CLI, which
 * Drush 15 uses. Drush 13 and earlier use
 * \Drupal\depcalc\Commands\DepcalcCommands instead.
 */
#[AsCommand(
  name: 'depcalc:clear-cache',
  description: 'Clears the depcalc cache.',
  aliases: ['dep-cc'],
)]
final class ClearCacheCommand {

  public function __construct(
    #[Autowire(service: 'cache.depcalc')]
    private readonly DepcalcCacheBackend $cache,
  ) {}

  /**
   * Clears the depcalc cache.
   */
  public function __invoke(InputInterface $input, OutputInterface $output): int {
    $this->cache->deleteAllPermanent();
    (new SymfonyStyle($input, $output))->success('Cleared depcalc cache.');
    return Command::SUCCESS;
  }

}
