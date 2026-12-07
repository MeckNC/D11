<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Command;

use Drupal\acquia_connector\Subscription;
use Drupal\Core\State\StateInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Refreshes the Acquia subscription data.
 *
 * Drupal 11.4 and later discover this command for the core "dr" CLI. Drush
 * 12 and later use the subclass in
 * \Drupal\acquia_connector\Drush\Commands\RefreshSubscriptionCommand, so
 * this class is not final.
 */
#[AsCommand(
  name: self::NAME,
  description: 'Refreshes Acquia Connector Subscription Data.',
  aliases: self::ALIASES,
)]
class RefreshSubscriptionCommand extends Command {

  /**
   * The command name.
   */
  public const NAME = 'acquia:refresh-subscription';

  /**
   * The command aliases.
   */
  public const ALIASES = ['ac-r'];

  /**
   * The state keys that hold local subscription data.
   */
  public const STATE_KEYS = [
    'acquia_subscription_data',
    'acquia_connector.subscription_data',
    'acquia_connector.key',
    'acquia_connector.identifier',
    'acquia_connector.application_uuid',
  ];

  /**
   * Constructs a RefreshSubscriptionCommand object.
   *
   * @param \Drupal\acquia_connector\Subscription $subscription
   *   The Acquia subscription service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    protected readonly Subscription $subscription,
    protected readonly StateInterface $state,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('reset', NULL, InputOption::VALUE_NONE, 'Reset the local subscription data before refreshing.');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $io = new SymfonyStyle($input, $output);

    if ($input->getOption('reset')) {
      // Also removes any legacy state key data.
      $this->state->deleteMultiple(self::STATE_KEYS);
    }

    $subscription = $this->subscription->getSubscription(TRUE);
    if ($output->isVerbose()) {
      $settings = $this->subscription->getSettings();
      $output->writeln('Subscription ID: ' . $settings->getIdentifier());
      $output->writeln('Subscription Key: ' . $settings->getSecretKey());
      $output->writeln('Subscription App UUID: ' . $settings->getApplicationUuid());
      $output->writeln('Subscription Metadata:');
      $output->writeln(print_r($settings->getMetadata(), TRUE));
      $output->writeln('Subscription Data:');
      $output->writeln(print_r($subscription, TRUE));
    }

    $overrides = $this->subscription->getEnvironmentOverrides();
    if ($overrides !== []) {
      $io->warning(sprintf('The stored values for %s differ from the ones this Acquia Cloud environment provides, and take priority over them. If the site was cloned or moved from another application, run this command with --reset to use the values of this environment.', implode(', ', $overrides)));
    }

    if (!$subscription) {
      $io->error('Error trying to connect to Acquia. You may need to manually authenticate to retrieve keys.');
      return Command::FAILURE;
    }

    $io->success('Successfully refreshed Subscription.');
    drupal_flush_all_caches();
    return Command::SUCCESS;
  }

}
