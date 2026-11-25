<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Kernel\Form;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam_webhooks\Form\AcquiaDamWebhookConfigForm;
use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Core\Form\FormState;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for AcquiaDamWebhookConfigForm.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Form\AcquiaDamWebhookConfigForm
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class AcquiaDamWebhookConfigFormTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['acquia_dam_webhooks'];

  /**
   * All supported event types.
   *
   * @var string[]
   */
  private const EVENT_TYPES = [
    'asset_deleted',
    'asset_metadata_value_updated',
    'asset_version_added',
    'asset_expiration_date_updated',
    'asset_release_date_updated',
    'asset_created',
  ];

  /**
   * Essential event types.
   *
   * @var string[]
   */
  private const ESSENTIAL_TYPES = [
    'asset_deleted',
    'asset_metadata_value_updated',
    'asset_version_added',
  ];

  /**
   * Optional event types.
   *
   * @var string[]
   */
  private const OPTIONAL_TYPES = [
    'asset_expiration_date_updated',
    'asset_release_date_updated',
    'asset_created',
  ];

  /**
   * The mocked webhook manager.
   *
   * @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager|\PHPUnit\Framework\MockObject\MockObject
   */
  protected WebhookManager $webhookManager;

  /**
   * The mocked DAM site client.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClient|\PHPUnit\Framework\MockObject\MockObject
   */
  protected AcquiaDamClient $client;

  /**
   * The mocked DAM client factory.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory|\PHPUnit\Framework\MockObject\MockObject
   */
  protected AcquiaDamClientFactory $clientFactory;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['acquia_dam_webhooks']);

    $this->webhookManager = $this->createMock(WebhookManager::class);
    $this->webhookManager->method('getEventTypes')->willReturn(self::EVENT_TYPES);
    $this->webhookManager->method('getEssentialEventTypes')->willReturn(self::ESSENTIAL_TYPES);
    $this->webhookManager->method('getDeliveryUrl')->willReturn('https://example.com/acquia-dam/webhook');
    $this->container->set('acquia_dam_webhooks.webhook_manager', $this->webhookManager);

    $this->client = $this->createMock(AcquiaDamClient::class);
    $this->clientFactory = $this->createMock(AcquiaDamClientFactory::class);
    $this->clientFactory->method('getSiteClient')->willReturn($this->client);
    $this->container->set('acquia_dam.client.factory', $this->clientFactory);
  }

  /**
   * Returns a form instance wired to the (mocked) container services.
   *
   * @return \Drupal\acquia_dam_webhooks\Form\AcquiaDamWebhookConfigForm
   *   The form object.
   */
  private function getForm(): AcquiaDamWebhookConfigForm {
    return AcquiaDamWebhookConfigForm::create($this->container);
  }

  /**
   * Returns messenger messages of a given type as plain strings.
   *
   * @param string $type
   *   The message type (status, warning or error).
   *
   * @return string[]
   *   The messages, cast to strings.
   */
  private function messages(string $type): array {
    $messages = $this->container->get('messenger')->messagesByType($type);
    return array_map(static fn(mixed $message): string => (string) $message, $messages);
  }

  /**
   * Asserts that each expected substring appears in the given message type.
   *
   * @param string $type
   *   The message type.
   * @param string[] $substrings
   *   The substrings to look for.
   */
  private function assertMessages(string $type, array $substrings): void {
    $all = implode(' ', $this->messages($type));
    foreach ($substrings as $substring) {
      $this->assertStringContainsString($substring, $all);
    }
  }

  /**
   * Returns the currently configured webhook event types.
   *
   * @return string[]
   *   The configured event type machine names.
   */
  private function webhookEventTypes(): array {
    return \Drupal::configFactory()
      ->get('acquia_dam_webhooks.settings')
      ->get('webhook_event_types') ?? [];
  }

  /**
   * Tests that the event type metadata is complete and consistent.
   */
  public function testEventTypeInfoIntegrity(): void {
    $info = AcquiaDamWebhookConfigForm::EVENT_TYPE_INFO;

    $this->assertSame(self::EVENT_TYPES, array_keys($info));

    foreach ($info as $event_type => $entry) {
      $this->assertNotEmpty($entry['label'], "Missing label for $event_type.");
      $this->assertNotEmpty($entry['description'], "Missing description for $event_type.");
      $this->assertContains(
        $entry['group'],
        ['essential', 'optional'],
        "Unexpected group for $event_type."
      );
      $this->assertContains(
        $entry['render_group'],
        ['essential', 'optional'],
        "Unexpected render_group for $event_type."
      );
    }

    $essential = array_keys(array_filter(
      $info,
      static fn(array $entry): bool => $entry['group'] === 'essential'
    ));
    $optional = array_keys(array_filter(
      $info,
      static fn(array $entry): bool => $entry['group'] === 'optional'
    ));

    $this->assertSame(self::ESSENTIAL_TYPES, $essential);
    $this->assertSame(self::OPTIONAL_TYPES, $optional);

    // The optional group holds both the inline date events and the queued
    // asset_created event; render_group mirrors group for every event type.
    foreach ($info as $event_type => $entry) {
      $this->assertSame(
        $entry['group'],
        $entry['render_group'],
        "render_group must mirror group for $event_type."
      );
    }
  }

  /**
   * Tests the buildForm output for a fully configured form.
   */
  public function testBuildFormStructure(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', ['asset_deleted'])
      ->set('webhook_asset_created_allow_all', TRUE)
      ->save();
    $this->webhookManager->method('getStoredWebhookIds')
      ->willReturn(['asset_deleted' => 'wh-id-1']);

    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    // Public delivery URL -> no dev warning banner.
    $this->assertArrayNotHasKey('dev_warning', $form);

    // Prerequisites are closed when webhooks are already registered.
    $this->assertTrue($form['prerequisites']['#open']);

    // Event checkboxes are grouped correctly.
    foreach (self::ESSENTIAL_TYPES as $type) {
      $this->assertArrayHasKey($type, $form['essential']);
    }
    // The two optional date events render in the
    // optional group (not essential).
    $this->assertArrayHasKey('asset_expiration_date_updated', $form['optional']);
    $this->assertArrayHasKey('asset_release_date_updated', $form['optional']);
    $this->assertArrayNotHasKey('asset_expiration_date_updated', $form['essential']);
    $this->assertArrayNotHasKey('asset_release_date_updated', $form['essential']);
    // asset_created is moved into its wrapper within the optional group.
    $this->assertArrayHasKey('asset_created', $form['optional']['asset_created_wrapper']);
    $this->assertArrayNotHasKey('asset_created', $form['optional']);

    // Default values reflect the saved config.
    $this->assertSame(1, $form['essential']['asset_deleted']['#default_value']);
    $this->assertSame(0, $form['essential']['asset_version_added']['#default_value']);

    // Registration badges reflect the stored webhook IDs.
    $this->assertStringContainsString('Registered', $form['essential']['asset_deleted']['#suffix']);
    $this->assertStringContainsString('wh-id-1', $form['essential']['asset_deleted']['#suffix']);
    $this->assertStringContainsString('Not registered', $form['essential']['asset_version_added']['#suffix']);

    // Delivery URL markup.
    $this->assertStringContainsString('https://example.com/acquia-dam/webhook', $form['general_settings']['delivery_url']['#markup']);

    // asset_created import configuration defaults.
    $allow_all = $form['optional']['asset_created_wrapper']['asset_created_config']['webhook_asset_created_allow_all'];
    $this->assertTrue($allow_all['#default_value']);

    // Status table has one row per event type.
    $this->assertCount(count(self::EVENT_TYPES), $form['status']['table']['#rows']);

    // All action buttons are present.
    foreach (['register_essential', 'register_selected', 'sync', 'ping', 'deregister'] as $button) {
      $this->assertArrayHasKey($button, $form['actions_group']);
    }
    // Independent action buttons skip full form validation so they are not
    // blocked by e.g. the asset_created group requirements.
    foreach (['register_essential', 'sync', 'ping', 'deregister'] as $button) {
      $this->assertSame([], $form['actions_group'][$button]['#limit_validation_errors']);
    }
    // Register-selected persists the checked configuration, so it must still
    // run the full validation (including asset_created requirements).
    $this->assertArrayNotHasKey('#limit_validation_errors', $form['actions_group']['register_selected']);
    // The essential quick-register button stays enabled while any essential
    // webhook is not yet registered (only asset_deleted is stored here).
    $this->assertFalse($form['actions_group']['register_essential']['#disabled']);
  }

  /**
   * Tests that the essential register button disables when already registered.
   */
  public function testRegisterEssentialButtonDisabled(): void {
    $this->webhookManager->method('getStoredWebhookIds')
      ->willReturn([
        'asset_deleted' => 'id-1',
        'asset_metadata_value_updated' => 'id-2',
        'asset_version_added' => 'id-3',
      ]);

    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    $this->assertTrue($form['actions_group']['register_essential']['#disabled']);
    $this->assertStringContainsString(
      'already registered',
      (string) $form['actions_group']['register_essential']['#description']
    );
  }

  /**
   * Tests that the prerequisites details opens when no webhooks are stored.
   */
  public function testBuildFormPrerequisitesOpen(): void {
    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    $this->assertTrue($form['prerequisites']['#open']);
  }

  /**
   * Data provider for testBuildFormDevWarning().
   *
   * @return array<string, array{url: string, expectWarning: bool}>
   *   The delivery URL and whether the dev warning must be shown.
   */
  public static function providerDeliveryUrl(): array {
    return [
      'public hostname' => ['url' => 'https://example.com/acquia-dam/webhook', 'expectWarning' => FALSE],
      'public ip' => ['url' => 'https://8.8.8.8/acquia-dam/webhook', 'expectWarning' => FALSE],
      'localhost' => ['url' => 'https://localhost/acquia-dam/webhook', 'expectWarning' => TRUE],
      'localhost.localdomain' => ['url' => 'https://localhost.localdomain/acquia-dam/webhook', 'expectWarning' => TRUE],
      'single-label host' => ['url' => 'https://myhost/acquia-dam/webhook', 'expectWarning' => TRUE],
      'invalid url' => ['url' => 'not a url', 'expectWarning' => TRUE],
      'loopback ipv4' => ['url' => 'https://127.0.0.1/acquia-dam/webhook', 'expectWarning' => TRUE],
      '10/8' => ['url' => 'https://10.1.2.3/acquia-dam/webhook', 'expectWarning' => TRUE],
      '172.16/12 inside' => ['url' => 'https://172.20.0.1/acquia-dam/webhook', 'expectWarning' => TRUE],
      '172.16/12 boundary' => ['url' => 'https://172.31.255.255/acquia-dam/webhook', 'expectWarning' => TRUE],
      '172.16/12 outside' => ['url' => 'https://172.32.0.1/acquia-dam/webhook', 'expectWarning' => FALSE],
      '192.168/16' => ['url' => 'https://192.168.1.1/acquia-dam/webhook', 'expectWarning' => TRUE],
      'link-local ipv4' => ['url' => 'https://169.254.1.1/acquia-dam/webhook', 'expectWarning' => TRUE],
      'ipv6 loopback' => ['url' => 'https://[::1]/acquia-dam/webhook', 'expectWarning' => TRUE],
      'ipv6 fc00/7' => ['url' => 'https://[fc00::1]/acquia-dam/webhook', 'expectWarning' => TRUE],
      'ipv6 link-local' => ['url' => 'https://[fe80::1]/acquia-dam/webhook', 'expectWarning' => TRUE],
    ];
  }

  /**
   * Tests the dev environment warning banner for private delivery URLs.
   *
   * @param string $url
   *   The delivery URL.
   * @param bool $expectWarning
   *   Whether the warning banner is expected.
   *
   * @dataProvider providerDeliveryUrl
   */
  #[DataProvider('providerDeliveryUrl')]
  public function testBuildFormDevWarning(string $url, bool $expectWarning): void {
    $manager = $this->createMock(WebhookManager::class);
    $manager->method('getEventTypes')->willReturn(self::EVENT_TYPES);
    $manager->method('getEssentialEventTypes')->willReturn(self::ESSENTIAL_TYPES);
    $manager->method('getDeliveryUrl')->willReturn($url);
    $this->container->set('acquia_dam_webhooks.webhook_manager', $manager);

    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    if ($expectWarning) {
      $this->assertArrayHasKey('dev_warning', $form);
      $this->assertStringContainsString($url, $form['dev_warning']['#value']->__toString());
    }
    else {
      $this->assertArrayNotHasKey('dev_warning', $form);
    }
  }

  /**
   * Tests that DAM asset groups populate the group select and are cached.
   */
  public function testBuildFormAssetGroupOptions(): void {
    $this->client->expects($this->once())
      ->method('getAssetGroups')
      ->willReturn([
        'items' => [
          ['uuid' => 'grp-a', 'name' => 'Group A'],
          ['uuid' => 'grp-b', 'name' => 'Group B'],
        ],
      ]);

    $form_state = new FormState();
    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);

    $options = $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['group_uuid']['#options'];
    $this->assertSame(['grp-a' => 'Group A', 'grp-b' => 'Group B'], $options);

    // Rebuilding with the same form state uses the cached options.
    $form_object->buildForm([], $form_state);
  }

  /**
   * Tests that a failed asset group lookup renders an empty select.
   */
  public function testBuildFormAssetGroupsException(): void {
    $this->client->method('getAssetGroups')
      ->willThrowException(new \Exception('DAM API unavailable'));

    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    $options = $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['group_uuid']['#options'];
    $this->assertSame([], $options);
  }

  /**
   * Tests that only DAM-sourced media bundles appear as options.
   */
  public function testBuildFormMediaBundleOptions(): void {
    $dam_type = $this->createImageMediaType();

    $non_dam_type = MediaType::create([
      'id' => strtolower($this->randomMachineName()),
      'label' => $this->randomString(),
      'source' => 'image',
      'queue_thumbnail_downloads' => FALSE,
    ]);
    $source = $non_dam_type->getSource();
    $source_field = $source->createSourceField($non_dam_type);
    $configuration = $source->getConfiguration();
    $configuration['source_field'] = $source_field->getName();
    $source->setConfiguration($configuration);
    $non_dam_type->save();

    $form_state = new FormState();
    $form = $this->getForm()->buildForm([], $form_state);

    $options = $form['optional']['asset_created_wrapper']['asset_created_config']['groups_wrapper']['add_group']['group_media_types']['#options'];
    $this->assertArrayHasKey($dam_type->id(), $options);
    $this->assertArrayNotHasKey($non_dam_type->id(), $options);
  }

  /**
   * Data provider for testValidateAssetCreated().
   *
   * @return array<string, array{assetCreated: int, allowAll: int, configGroups: array, stateGroups: array, expectError: bool}>
   *   Form values, pre-existing group config, and whether an error is expected.
   */
  public static function providerValidateAssetCreated(): array {
    return [
      'disabled no groups' => [
        'assetCreated' => 0,
        'allowAll' => 0,
        'configGroups' => [],
        'stateGroups' => [],
        'expectError' => FALSE,
      ],
      'disabled with groups' => [
        'assetCreated' => 0,
        'allowAll' => 0,
        'configGroups' => ['g1' => ['name' => 'G', 'media_types' => []]],
        'stateGroups' => [],
        'expectError' => FALSE,
      ],
      'enabled allow all' => [
        'assetCreated' => 1,
        'allowAll' => 1,
        'configGroups' => [],
        'stateGroups' => [],
        'expectError' => FALSE,
      ],
      'enabled no allow all no groups' => [
        'assetCreated' => 1,
        'allowAll' => 0,
        'configGroups' => [],
        'stateGroups' => [],
        'expectError' => TRUE,
      ],
      'enabled groups in config' => [
        'assetCreated' => 1,
        'allowAll' => 0,
        'configGroups' => ['g1' => ['name' => 'G', 'media_types' => []]],
        'stateGroups' => [],
        'expectError' => FALSE,
      ],
      'enabled groups in form state' => [
        'assetCreated' => 1,
        'allowAll' => 0,
        'configGroups' => [],
        'stateGroups' => ['g1' => ['name' => 'G', 'media_types' => []]],
        'expectError' => FALSE,
      ],
      'enabled allow all plus config groups' => [
        'assetCreated' => 1,
        'allowAll' => 1,
        'configGroups' => ['g1' => ['name' => 'G', 'media_types' => []]],
        'stateGroups' => [],
        'expectError' => FALSE,
      ],
    ];
  }

  /**
   * Tests the asset_created import configuration validation.
   *
   * @param int $assetCreated
   *   Whether asset_created is enabled.
   * @param int $allowAll
   *   Whether "Allow all asset processing" is checked.
   * @param array $configGroups
   *   Groups stored in configuration.
   * @param array $stateGroups
   *   Groups stored in form state.
   * @param bool $expectError
   *   Whether a validation error is expected.
   *
   * @dataProvider providerValidateAssetCreated
   */
  #[DataProvider('providerValidateAssetCreated')]
  public function testValidateAssetCreated(int $assetCreated, int $allowAll, array $configGroups, array $stateGroups, bool $expectError): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_asset_created_groups', $configGroups)
      ->save();

    $form_state = new FormState();
    $form_state->setValues([
      'asset_created' => $assetCreated,
      'webhook_asset_created_allow_all' => $allowAll,
    ]);
    if (!empty($stateGroups)) {
      $form_state->set('asset_created_groups', $stateGroups);
    }

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    // The form builder normally assigns #parents before validation; the
    // direct buildForm() call above skips that step.
    $form['optional']['asset_created_wrapper']['asset_created_config']['#parents'] = [
      'optional',
      'asset_created_wrapper',
      'asset_created_config',
    ];
    $form_object->validateForm($form, $form_state);

    $errors = $form_state->getErrors();
    if ($expectError) {
      $this->assertNotCount(0, $errors, 'Expected a validation error.');
    }
    else {
      $this->assertCount(0, $errors, 'No validation error expected.');
    }
  }

  /**
   * Tests that submitForm persists all settings to configuration.
   */
  public function testSubmitFormPersistsConfig(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_asset_created_groups', ['existing' => ['name' => 'Old', 'media_types' => []]])
      ->save();

    $form_state = new FormState();
    $form_state->setValues([
      'webhook_enabled' => TRUE,
      'webhook_sync_frequency' => 2592000,
      'asset_deleted' => 1,
      'asset_version_added' => 1,
      'asset_created' => 0,
      'webhook_asset_created_allow_all' => TRUE,
    ]);
    $form_state->set('asset_created_groups', ['new-grp' => ['name' => 'New', 'media_types' => ['image']]]);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitForm($form, $form_state);

    $config = $this->config('acquia_dam_webhooks.settings');
    $this->assertTrue($config->get('webhook_enabled'));
    $this->assertSame(2592000, $config->get('webhook_sync_frequency'));
    $this->assertSame(['asset_deleted', 'asset_version_added'], $config->get('webhook_event_types'));
    $this->assertTrue($config->get('webhook_asset_created_allow_all'));
    // Form-state groups take precedence over the previously saved groups.
    $this->assertSame(['new-grp' => ['name' => 'New', 'media_types' => ['image']]], $config->get('webhook_asset_created_groups'));

    $this->assertMessages('status', ['Webhook settings saved.']);
  }

  /**
   * Tests that submitting "Register essential webhooks" restricts registration.
   */
  public function testSubmitRegisterEssential(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', ['asset_created'])
      ->save();

    $this->webhookManager->expects($this->once())
      ->method('register')
      ->willReturnCallback(function (): array {
        $this->assertSame(self::ESSENTIAL_TYPES, $this->webhookEventTypes());
        return ['asset_deleted' => 'id-1', 'asset_version_added' => 'id-2'];
      });

    $form_state = new FormState();
    $form_state->setValues([
      'webhook_enabled' => TRUE,
      'webhook_sync_frequency' => 86400,
      'asset_deleted' => 1,
      'asset_version_added' => 1,
      'webhook_asset_created_allow_all' => FALSE,
    ]);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitRegisterEssential($form, $form_state);

    // register() ran with the essential types; the stored configuration now
    // includes the essential types alongside the user's checked selection.
    $this->assertSame(
      ['asset_deleted', 'asset_version_added', 'asset_metadata_value_updated'],
      $this->webhookEventTypes()
    );
    $this->assertMessages('status', ['Webhook settings saved.', 'Registered webhook for', 'Asset deleted']);
  }

  /**
   * Data provider for testRegisterOutcomes().
   *
   * @return array<string, array{registered: array, errors: array, expectedStatus: string[], expectedWarnings: string[], expectedErrors: string[]}>
   *   The register() result, per-type errors, and the expected messages.
   */
  public static function providerRegisterOutcomes(): array {
    return [
      'registered' => [
        'registered' => ['asset_deleted' => 'id-1', 'asset_created' => 'id-2'],
        'errors' => [],
        'expectedStatus' => ['Registered webhook for'],
        'expectedWarnings' => [],
        'expectedErrors' => [],
      ],
      'empty with errors' => [
        'registered' => [],
        'errors' => ['asset_deleted' => 'DAM refused the request'],
        'expectedStatus' => [],
        'expectedWarnings' => [],
        'expectedErrors' => ['Could not register webhook for', 'DAM refused the request'],
      ],
      'empty no errors' => [
        'registered' => [],
        'errors' => [],
        'expectedStatus' => [],
        'expectedWarnings' => ['No webhooks were registered'],
        'expectedErrors' => [],
      ],
    ];
  }

  /**
   * Tests the messenger feedback produced by registerTypes().
   *
   * @param array $registered
   *   The register() result keyed by event type.
   * @param array $errors
   *   The per-event-type failure messages.
   * @param string[] $expectedStatus
   *   Expected status message substrings.
   * @param string[] $expectedWarnings
   *   Expected warning message substrings.
   * @param string[] $expectedErrors
   *   Expected error message substrings.
   *
   * @dataProvider providerRegisterOutcomes
   */
  #[DataProvider('providerRegisterOutcomes')]
  public function testRegisterOutcomes(array $registered, array $errors, array $expectedStatus, array $expectedWarnings, array $expectedErrors): void {
    $this->webhookManager->method('register')->willReturn($registered);
    $this->webhookManager->method('getLastErrors')->willReturn($errors);

    $form_state = new FormState();
    $form_state->setValues([
      'webhook_enabled' => TRUE,
      'webhook_sync_frequency' => 86400,
      'asset_deleted' => 1,
      'webhook_asset_created_allow_all' => FALSE,
    ]);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitRegisterEssential($form, $form_state);

    $this->assertMessages('status', $expectedStatus);
    $this->assertMessages('warning', $expectedWarnings);
    $this->assertMessages('error', $expectedErrors);
  }

  /**
   * Data provider for testSubmitRegisterSelected().
   *
   * @return array<string, array{selected: string[], expectRegister: bool}>
   *   The checked event types and whether register() must be invoked.
   */
  public static function providerRegisterSelected(): array {
    return [
      'no selection warns' => [
        'selected' => [],
        'expectRegister' => FALSE,
      ],
      'selected registers' => [
        'selected' => ['asset_deleted', 'asset_created'],
        'expectRegister' => TRUE,
      ],
    ];
  }

  /**
   * Tests the "Register selected webhooks" submit handler.
   *
   * @param string[] $selected
   *   The checked event types.
   * @param bool $expectRegister
   *   Whether register() must be invoked.
   *
   * @dataProvider providerRegisterSelected
   */
  #[DataProvider('providerRegisterSelected')]
  public function testSubmitRegisterSelected(array $selected, bool $expectRegister): void {
    $values = [
      'webhook_enabled' => TRUE,
      'webhook_sync_frequency' => 86400,
      'webhook_asset_created_allow_all' => FALSE,
    ];
    foreach ($selected as $type) {
      $values[$type] = 1;
    }

    $invocation = $this->webhookManager->expects($expectRegister ? $this->once() : $this->never())
      ->method('register');
    if ($expectRegister) {
      $invocation->willReturnCallback(function () use ($selected): array {
        $this->assertSame($selected, $this->webhookEventTypes());
        return ['asset_deleted' => 'id-1'];
      });
    }

    $form_state = new FormState();
    $form_state->setValues($values);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitRegisterSelected($form, $form_state);

    if ($expectRegister) {
      $this->assertSame($selected, $this->webhookEventTypes());
      $this->assertMessages('status', ['Webhook settings saved.', 'Registered webhook for']);
    }
    else {
      $this->assertMessages('warning', ['No event types selected']);
    }
  }

  /**
   * Data provider for testSubmitSync().
   *
   * @return array<string, array{summary: array, expectedStatus: string[], expectedErrors: string[]}>
   *   The syncFromDam() summary and the expected messages.
   */
  public static function providerSyncSummary(): array {
    return [
      'empty' => [
        'summary' => ['ok' => [], 'repaired' => [], 'failed' => []],
        'expectedStatus' => [],
        'expectedErrors' => [],
      ],
      'all healthy' => [
        'summary' => ['ok' => ['asset_deleted', 'asset_version_added'], 'repaired' => [], 'failed' => []],
        'expectedStatus' => ['OK: asset_deleted, asset_version_added'],
        'expectedErrors' => [],
      ],
      'repaired only' => [
        'summary' => ['ok' => [], 'repaired' => ['asset_deleted'], 'failed' => []],
        'expectedStatus' => ['Re-registered: asset_deleted'],
        'expectedErrors' => [],
      ],
      'failed only' => [
        'summary' => ['ok' => [], 'repaired' => [], 'failed' => ['asset_deleted']],
        'expectedStatus' => [],
        'expectedErrors' => ['Failed: asset_deleted'],
      ],
      'mixed' => [
        'summary' => ['ok' => ['asset_deleted'], 'repaired' => ['asset_version_added'], 'failed' => ['asset_created']],
        'expectedStatus' => ['OK: asset_deleted', 'Re-registered: asset_version_added'],
        'expectedErrors' => ['Failed: asset_created'],
      ],
    ];
  }

  /**
   * Tests the "Sync from DAM" submit handler messenger feedback.
   *
   * @param array $summary
   *   The syncFromDam() summary.
   * @param string[] $expectedStatus
   *   Expected status message substrings.
   * @param string[] $expectedErrors
   *   Expected error message substrings.
   *
   * @dataProvider providerSyncSummary
   */
  #[DataProvider('providerSyncSummary')]
  public function testSubmitSync(array $summary, array $expectedStatus, array $expectedErrors): void {
    $this->webhookManager->method('syncFromDam')->willReturn($summary);

    $form_state = new FormState();
    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitSync($form, $form_state);

    $this->assertMessages('status', $expectedStatus);
    $this->assertMessages('error', $expectedErrors);
  }

  /**
   * Data provider for testSubmitPing().
   *
   * @return array<string, array{results: array, expectedStatus: string[], expectedWarnings: string[], expectedErrors: string[]}>
   *   The pingAll() results and the expected messages.
   */
  public static function providerPingResults(): array {
    return [
      'empty warns' => [
        'results' => [],
        'expectedStatus' => [],
        'expectedWarnings' => ['No registered webhooks to ping.'],
        'expectedErrors' => [],
      ],
      'all ok' => [
        'results' => ['asset_deleted' => TRUE, 'asset_version_added' => TRUE],
        'expectedStatus' => ['Ping OK for <em>Asset deleted</em>.', 'Ping OK for <em>Asset version added</em>.'],
        'expectedWarnings' => [],
        'expectedErrors' => [],
      ],
      'all failed' => [
        'results' => ['asset_deleted' => FALSE],
        'expectedStatus' => [],
        'expectedWarnings' => [],
        'expectedErrors' => ['Ping FAILED for <em>Asset deleted</em>.'],
      ],
      'mixed' => [
        'results' => ['asset_deleted' => TRUE, 'asset_created' => FALSE],
        'expectedStatus' => ['Ping OK for <em>Asset deleted</em>.'],
        'expectedWarnings' => [],
        'expectedErrors' => ['Ping FAILED for <em>Asset created</em>.'],
      ],
      'unknown type falls back to key' => [
        'results' => ['unknown_event' => TRUE],
        'expectedStatus' => ['Ping OK for <em>unknown_event</em>.'],
        'expectedWarnings' => [],
        'expectedErrors' => [],
      ],
    ];
  }

  /**
   * Tests the "Ping all webhooks" submit handler messenger feedback.
   *
   * @param array $results
   *   The pingAll() results keyed by event type.
   * @param string[] $expectedStatus
   *   Expected status message substrings.
   * @param string[] $expectedWarnings
   *   Expected warning message substrings.
   * @param string[] $expectedErrors
   *   Expected error message substrings.
   *
   * @dataProvider providerPingResults
   */
  #[DataProvider('providerPingResults')]
  public function testSubmitPing(array $results, array $expectedStatus, array $expectedWarnings, array $expectedErrors): void {
    $this->webhookManager->method('pingAll')->willReturn($results);

    $form_state = new FormState();
    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitPing($form, $form_state);

    $this->assertMessages('status', $expectedStatus);
    $this->assertMessages('warning', $expectedWarnings);
    $this->assertMessages('error', $expectedErrors);
  }

  /**
   * Tests the "Deregister all webhooks" submit handler.
   */
  public function testSubmitDeregister(): void {
    $this->webhookManager->expects($this->once())->method('deregisterAll');
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', ['asset_deleted', 'asset_created'])
      ->save();

    $form_state = new FormState();
    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->submitDeregister($form, $form_state);

    $this->assertSame(
      [],
      $this->config('acquia_dam_webhooks.settings')->get('webhook_event_types')
    );
    $this->assertMessages('status', ['All webhooks deregistered and cleared from State and configuration.']);
  }

  /**
   * Data provider for testAddGroupToConfig().
   *
   * @return array<string, array{uuid: string, enableFilter: bool, mediaTypes: array, assetGroups: array, existingState: array, expectStored: array|null}>
   *   Form values, available asset groups, and the expected stored groups.
   */
  public static function providerAddGroup(): array {
    return [
      'empty uuid noop' => [
        'uuid' => '',
        'enableFilter' => FALSE,
        'mediaTypes' => [],
        'assetGroups' => [],
        'existingState' => [],
        'expectStored' => NULL,
      ],
      'filter off stores all types' => [
        'uuid' => 'grp-a',
        'enableFilter' => FALSE,
        'mediaTypes' => ['image', 'video'],
        'assetGroups' => ['grp-a' => 'Group A'],
        'existingState' => [],
        'expectStored' => ['grp-a' => ['name' => 'Group A', 'media_types' => []]],
      ],
      'filter on stores checked types' => [
        'uuid' => 'grp-a',
        'enableFilter' => TRUE,
        'mediaTypes' => ['image' => 'image', 'video' => 'video', 'unchecked' => 0],
        'assetGroups' => ['grp-a' => 'Group A'],
        'existingState' => [],
        'expectStored' => ['grp-a' => ['name' => 'Group A', 'media_types' => ['image', 'video']]],
      ],
      'unknown group falls back to uuid' => [
        'uuid' => 'unknown-uuid',
        'enableFilter' => FALSE,
        'mediaTypes' => [],
        'assetGroups' => [],
        'existingState' => [],
        'expectStored' => ['unknown-uuid' => ['name' => 'unknown-uuid', 'media_types' => []]],
      ],
      'updates existing group' => [
        'uuid' => 'grp-b',
        'enableFilter' => TRUE,
        'mediaTypes' => ['image' => 'image'],
        'assetGroups' => ['grp-b' => 'Group B'],
        'existingState' => ['grp-b' => ['name' => 'Old', 'media_types' => []]],
        'expectStored' => ['grp-b' => ['name' => 'Group B', 'media_types' => ['image']]],
      ],
    ];
  }

  /**
   * Tests the add/update group submit handler.
   *
   * @param string $uuid
   *   The selected group UUID.
   * @param bool $enableFilter
   *   Whether the media type filter is enabled.
   * @param array $mediaTypes
   *   The checked media types.
   * @param array $assetGroups
   *   The available asset groups as [uuid => name].
   * @param array $existingState
   *   Groups already stored in form state.
   * @param array|null $expectStored
   *   The expected stored groups, or NULL when the handler must be a no-op.
   *
   * @dataProvider providerAddGroup
   */
  #[DataProvider('providerAddGroup')]
  public function testAddGroupToConfig(string $uuid, bool $enableFilter, array $mediaTypes, array $assetGroups, array $existingState, ?array $expectStored): void {
    if (!empty($assetGroups)) {
      $items = [];
      foreach ($assetGroups as $group_uuid => $name) {
        $items[] = ['uuid' => $group_uuid, 'name' => $name];
      }
      $this->client->method('getAssetGroups')->willReturn(['items' => $items]);
    }

    $form_state = new FormState();
    $form_state->setValues([
      'group_uuid' => $uuid,
      'enable_filter' => $enableFilter,
      'group_media_types' => $mediaTypes,
    ]);
    if (!empty($existingState)) {
      $form_state->set('asset_created_groups', $existingState);
    }

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->addGroupToConfig($form, $form_state);

    if ($expectStored === NULL) {
      $this->assertFalse($form_state->has('asset_created_groups'));
      $this->assertFalse($form_state->isRebuilding());
      return;
    }

    $this->assertSame($expectStored, $form_state->get('asset_created_groups'));
    $this->assertTrue($form_state->isRebuilding());
    $this->assertSame('', $form_state->getValue('group_uuid'));
    $this->assertFalse($form_state->getValue('enable_filter'));
    $this->assertSame([], $form_state->getValue('group_media_types'));

    $user_input = $form_state->getUserInput();
    $this->assertSame('', $user_input['group_uuid']);
    $this->assertFalse($user_input['enable_filter']);
    $this->assertSame([], $user_input['group_media_types']);
  }

  /**
   * Tests that the remove group handler deletes the targeted group.
   */
  public function testRemoveGroupFromConfig(): void {
    $form_state = new FormState();
    $form_state->set('asset_created_groups', [
      'grp-a' => ['name' => 'Group A', 'media_types' => []],
      'grp-b' => ['name' => 'Group B', 'media_types' => ['image']],
    ]);
    $form_state->setValues(['group_uuid' => 'grp-a']);
    $form_state->setTriggeringElement(['#name' => 'remove_group_grp-a']);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->removeGroupFromConfig($form, $form_state);

    $this->assertSame(
      ['grp-b' => ['name' => 'Group B', 'media_types' => ['image']]],
      $form_state->get('asset_created_groups')
    );
    $this->assertTrue($form_state->isRebuilding());
    // The removed group was selected in the sub-form, so it gets reset.
    $this->assertSame('', $form_state->getValue('group_uuid'));
    $this->assertFalse($form_state->getValue('enable_filter'));
    $this->assertSame([], $form_state->getValue('group_media_types'));
  }

  /**
   * Tests that the remove group handler falls back to config groups.
   */
  public function testRemoveGroupFromConfigFromConfig(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_asset_created_groups', [
        'grp-a' => ['name' => 'Group A', 'media_types' => []],
        'grp-b' => ['name' => 'Group B', 'media_types' => ['image']],
      ])
      ->save();

    $form_state = new FormState();
    $form_state->setTriggeringElement(['#name' => 'remove_group_grp-b']);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->removeGroupFromConfig($form, $form_state);

    $this->assertSame(
      ['grp-a' => ['name' => 'Group A', 'media_types' => []]],
      $form_state->get('asset_created_groups')
    );
    $this->assertTrue($form_state->isRebuilding());
  }

  /**
   * Tests that the remove group handler is a no-op without a target.
   */
  public function testRemoveGroupFromConfigNoOp(): void {
    $form_state = new FormState();
    $form_state->setTriggeringElement([]);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $form_object->removeGroupFromConfig($form, $form_state);

    $this->assertFalse($form_state->has('asset_created_groups'));
    $this->assertFalse($form_state->isRebuilding());
  }

  /**
   * Tests that the AJAX callback returns the groups wrapper.
   */
  public function testAjaxGroupsWrapper(): void {
    $form_state = new FormState();
    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);

    $wrapper = $form_object->ajaxGroupsWrapper($form, $form_state);
    $this->assertSame('asset-created-groups-wrapper', $wrapper['#attributes']['id']);
  }

  /**
   * Tests that the group filter AJAX callback pre-populates stored types.
   */
  public function testAjaxUpdateGroupFilter(): void {
    $type_a = $this->createImageMediaType();
    $type_b = $this->createVideoMediaType();

    $form_state = new FormState();
    $form_state->set('asset_created_groups', [
      'grp-a' => ['name' => 'Group A', 'media_types' => [$type_a->id(), $type_b->id()]],
    ]);
    $form_state->setValues(['group_uuid' => 'grp-a']);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $add_group = $form_object->ajaxUpdateGroupFilter($form, $form_state);

    $this->assertTrue($add_group['enable_filter']['#checked']);
    $this->assertTrue($add_group['group_media_types'][$type_a->id()]['#checked']);
    $this->assertTrue($add_group['group_media_types'][$type_b->id()]['#checked']);
  }

  /**
   * Tests that the group filter AJAX callback resets when nothing is selected.
   */
  public function testAjaxUpdateGroupFilterResets(): void {
    $type_a = $this->createImageMediaType();

    $form_state = new FormState();
    $form_state->setValues(['group_uuid' => '']);

    $form_object = $this->getForm();
    $form = $form_object->buildForm([], $form_state);
    $add_group = $form_object->ajaxUpdateGroupFilter($form, $form_state);

    $this->assertFalse($add_group['enable_filter']['#checked']);
    $this->assertFalse($add_group['group_media_types'][$type_a->id()]['#checked']);
  }

}
