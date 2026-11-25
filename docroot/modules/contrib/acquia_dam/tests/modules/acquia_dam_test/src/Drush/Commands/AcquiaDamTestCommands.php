<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_test\Drush\Commands;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\State\StateInterface;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;

/**
 * Drush commands for Acquia DAM testing.
 */
final class AcquiaDamTestCommands extends DrushCommands {

  /**
   * Constructs an AcquiaDamTestCommands object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\acquia_dam\AcquiadamAuthService $authService
   *   The Acquia DAM authentication service.
   * @param \Drupal\Core\Extension\ModuleInstallerInterface $moduleInstaller
   *   The module installer service.
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
    private StateInterface $state,
    private AcquiadamAuthService $authService,
    private ModuleInstallerInterface $moduleInstaller,
  ) {
    parent::__construct();
  }

  /**
   * Sets up Acquia DAM connection for testing.
   *
   * @param array $options
   *   The command options.
   *
   * @command acquia-dam:test-setup
   * @option domain The Acquia DAM domain to use.
   * @option token The authentication token to use.
   * @option user-id The user ID to set the token for.
   * @aliases dam-test-setup
   * @usage acquia-dam:test-setup
   *   Sets up Acquia DAM with default test values.
   * @usage acquia-dam:test-setup --domain=custom.widencollective.com --token=CUSTOM123 --user-id=2
   *   Sets up Acquia DAM with custom values.
   */
  #[CLI\Command(name: 'acquia-dam:test-setup', aliases: ['dam-test-setup'])]
  #[CLI\Option(name: 'domain', description: 'The Acquia DAM domain to use')]
  #[CLI\Option(name: 'token', description: 'The authentication token to use')]
  #[CLI\Option(name: 'user-id', description: 'The user ID to set the token for')]
  #[CLI\Usage(name: 'acquia-dam:test-setup', description: 'Sets up Acquia DAM with default test values.')]
  #[CLI\Usage(name: 'acquia-dam:test-setup --domain=custom.widencollective.com --token=CUSTOM123 --user-id=2', description: 'Sets up Acquia DAM with custom values.')]
  #[CLI\Usage(name: 'acquia-dam:test-setup --user-id=2', description: 'Sets up Acquia DAM for user with id 2.')]  public function testSetup(
    array $options = [
      'domain' => 'laser.widencollective.com',
      'token' => 'ABC123',
      'user-id' => 1,
    ],
  ): void {
    $domain = $options['domain'];
    $token = $options['token'];
    $userId = (int) $options['user-id'];

    // Step 1: Enable acquia_dam_test module.
    $this->logger()->notice('Enabling acquia_dam_test module...');
    if (!$this->moduleInstaller->install(['acquia_dam_test'])) {
      $this->logger()->warning('acquia_dam_test module is already enabled or could not be enabled.');
    }
    else {
      $this->logger()->success('acquia_dam_test module enabled successfully.');
    }

    // Step 2: Set domain configuration.
    $this->logger()->notice('Setting Acquia DAM domain configuration...');
    $config = $this->configFactory->getEditable('acquia_dam.settings');
    $config->set('domain', $domain);
    $config->save();
    $this->logger()->success("Domain set to: {$domain}");

    // Step 3: Set state token.
    $this->logger()->notice('Setting Acquia DAM token in state...');
    $this->state->set('acquia_dam_token', $token);
    $this->logger()->success("Token set in state: {$token}");

    // Step 4: Set user data.
    $this->logger()->notice("Setting user data for user ID {$userId}...");
    try {
      $this->authService->setUserData($userId, ['acquia_dam_token' => $token]);
      $this->logger()->success("User data set successfully for user ID {$userId}.");
    }
    catch (\Exception $e) {
      $this->logger()->error("Failed to set user data: {$e->getMessage()}");
      return;
    }

    // Summary.
    $this->logger()->success('✓ Acquia DAM test setup completed successfully!');
    $this->io()->table(
      ['Setting', 'Value'],
      [
        ['Module', 'acquia_dam_test (enabled)'],
        ['Domain', $domain],
        ['Token', $token],
        ['User ID', $userId],
      ]
    );
  }

  /**
   * Tears down Acquia DAM test configuration.
   *
   * @command acquia-dam:test-setup-teardown
   * @aliases dam-test-setup-teardown
   * @usage acquia-dam:test-setup-teardown
   *   Removes Acquia DAM test configuration.
   */
  #[CLI\Command(name: 'acquia-dam:test-setup-teardown', aliases: ['dam-test-setup-teardown'])]
  public function testTeardown(): void {
    $this->logger()->notice('Tearing down Acquia DAM test configuration...');

    // Clear domain configuration.
    $config = $this->configFactory->getEditable('acquia_dam.settings');
    $config->clear('domain');
    $config->save();
    $this->logger()->success('Domain configuration cleared.');

    // Clear state token.
    $this->state->delete('acquia_dam_token');
    $this->logger()->success('Token cleared from state.');

    // Note: User data is not cleared automatically to prevent
    // accidental data loss.
    $this->logger()->warning('User data not cleared automatically. Clear manually if needed.');

    $this->logger()->success('✓ Acquia DAM test teardown completed!');
  }

}
