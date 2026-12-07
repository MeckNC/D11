<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Command;

use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Sends the Acquia Connector extension report on demand.
 *
 * Drupal 11.4 and later discover this command for the core "dr" CLI. Drush
 * 12 and later use the subclass in
 * \Drupal\acquia_connector\Drush\Commands\SendTelemetryCommand, so this
 * class is not final.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Sends the Drupal module statistics telemetry report now.',
  aliases: self::ALIASES,
)]
class SendTelemetryCommand extends Command {

  /**
   * The command name.
   */
  public const NAME = 'acquia:telemetry-send';

  /**
   * The command aliases.
   */
  public const ALIASES = ['ac-ts'];

  /**
   * Constructs a SendTelemetryCommand object.
   *
   * @param \Drupal\acquia_connector\Services\AcquiaTelemetryService $telemetry
   *   The Acquia telemetry service.
   */
  public function __construct(
    protected readonly AcquiaTelemetryService $telemetry,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->setHelp('The automatic report is never sent from the command line and at most once per day. This command bypasses the daily gate and restarts the 24 hour window.')
      ->addOption('force', NULL, InputOption::VALUE_NONE, 'Send even when this is not an Acquia production environment.')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Print the log lines that would be written, without logging them.');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $io = new SymfonyStyle($input, $output);
    $items = $this->telemetry->collectExtensions();

    if ($input->getOption('dry-run')) {
      foreach ($this->telemetry->buildLines(AcquiaTelemetryService::DEFAULT_EVENT, $items) as $line) {
        $output->writeln($line);
      }
      return Command::SUCCESS;
    }

    if (!$input->getOption('force') && !$this->telemetry->isProductionEnvironment()) {
      $io->error('Telemetry is only sent from Acquia production environments. Use --force to override.');
      return Command::FAILURE;
    }

    $lines = $this->telemetry->send(AcquiaTelemetryService::DEFAULT_EVENT, $items, ['force' => TRUE]);
    if ($output->isVerbose()) {
      foreach ($lines as $line) {
        $output->writeln($line);
      }
    }

    if ($lines === []) {
      $io->warning('No telemetry was logged. Set the acquia_connector.telemetry.loud state key to see the error.');
      return Command::SUCCESS;
    }
    $io->success(sprintf('Logged %d telemetry line(s).', count($lines)));
    return Command::SUCCESS;
  }

}
