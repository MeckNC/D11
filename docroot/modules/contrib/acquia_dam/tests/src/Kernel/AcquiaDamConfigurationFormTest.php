<?php

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Acquia DAM configuration form.
 *
 * @group acquia_dam_kernel
 * @coversDefaultClass \Drupal\acquia_dam\Form\AcquiaDamConfigurationForm
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AcquiaDamConfigurationFormTest extends AcquiaDamKernelTestBase {

  /**
   * Tests config form access for admin.
   */
  public function testFormAccessAdmin(): void {
    $this->drupalSetUpCurrentUser([], [], TRUE);

    // Configure Acquia DAM.
    $request = $this->getMockedRequest('/admin/config/acquia-dam', 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    // Disconnect the site from Acquia DAM.
    $request = $this->getMockedRequest('/acquia-dam/disconnect', 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
  }

  /**
   * Provides data for testFormAccess.
   *
   * @return array
   *   The array of urls.
   */
  public static function formAccessDataProvider(): array {
    return [
      'main config with permission' => ['/admin/config/acquia-dam', TRUE, 200],
      'main config without permission' => ['/admin/config/acquia-dam', FALSE, 403],
      'metadata with permission' => ['/admin/config/acquia-dam/metadata', TRUE, 200],
      'metadata without permission' => ['/admin/config/acquia-dam/metadata', FALSE, 403],
      'image-styles with permission' => ['/admin/config/acquia-dam/image-styles', TRUE, 200],
      'image-styles without permission' => ['/admin/config/acquia-dam/image-styles', FALSE, 403],
      'integration-links with permission' => ['/admin/config/acquia-dam/integration-links', TRUE, 200],
      'integration-links without permission' => ['/admin/config/acquia-dam/integration-links', FALSE, 403],
    ];
  }

  /**
   * Tests config form access for user with permission.
   *
   * @dataProvider formAccessDataProvider
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testFormAccessWithPermission(string $path, bool $withPermission, int $expectedStatus): void {
    $permissions = $withPermission ? ['administer acquia_dam'] : [];
    $this->drupalSetUpCurrentUser([], $permissions);
    $request = $this->getMockedRequest($path, 'GET');
    $response = $this->processRequest($request);
    self::assertEquals($expectedStatus, $response->getStatusCode());
  }

  /**
   * Tests disconnecting the site and changing the domain.
   *
   * @throws \Exception
   */
  public function testFormDisconnect(): void {
    $this->drupalSetUpCurrentUser([], [
      'administer acquia_dam',
    ]);
    // Step 1: Disconnect the site from Acquia DAM.
    $request = $this->getMockedRequest('/acquia-dam/disconnect', 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringContainsString('Are you sure you want to disconnect this site from Acquia DAM?', (string) $response->getContent());
    $response = $this->doFormSubmit(
      '/acquia-dam/disconnect',
      [],
      'Disconnect'
    );
    self::assertEquals(303, $response->getStatusCode());

    // Visit configuration page to verify the success message and disconnection.
    $request = $this->getMockedRequest("/admin/config/acquia-dam", 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringContainsString('Site successfully disconnected from Acquia DAM.', (string) $response->getContent());

    // Verify user data is cleared after disconnect + domain change.
    $user_data = $this->container->get('user.data');
    $this->assertNotEmpty($user_data->get('acquia_dam'));

    // Step 2: Change the domain to "https://test2.widencollective.com".
    $data = [
      'access_token' => $this->randomString(),
      'domain' => 'https://test2.widencollective.com',
      'op' => 'Authenticate Site',
    ];

    // Submit the form with the new domain.
    $response = $this->doFormSubmit(
      '/admin/config/acquia-dam',
      $data
    );
    // This should result in a 303 redirect back to the configuration form.
    self::assertEquals(303, $response->getStatusCode());

    // Verify user data was cleared after domain change
    // (deleteAllUserData is called when site is not authenticated).
    $this->assertEmpty($user_data->get('acquia_dam'));

    // Step 3: Verify the domain is updated in the configuration.
    $config = $this->container->get('config.factory')->get('acquia_dam.settings');
    self::assertEquals('test2.widencollective.com', $config->get('domain'));

    // Step 4: Visit the configuration page and verify
    // the new domain is displayed.
    $request = $this->getMockedRequest("/admin/config/acquia-dam", 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    // Check for the domain field containing the new domain value.
    self::assertStringContainsString('test2.widencollective.com', (string) $response->getContent());
  }

  /**
   * Tests domain change clears user data when site is not authenticated.
   *
   * @throws \Exception
   */
  public function testDomainChangeClearsUserDataAfterDisconnect(): void {
    $user_data = $this->container->get('user.data');

    $this->drupalSetUpCurrentUser([], ['administer acquia_dam']);

    // Verify user data exists before.
    $this->assertNotEmpty($user_data->get('acquia_dam'));

    // Step 1: Visit the disconnect page to extract form tokens.
    $response = $this->getMockedRequest('/acquia-dam/disconnect', 'GET');
    $response = $this->processRequest($response);
    self::assertEquals(200, $response->getStatusCode());

    // Submit the disconnect form.
    $response = $this->doFormSubmit('/acquia-dam/disconnect', [], 'Disconnect');
    self::assertEquals(303, $response->getStatusCode());

    // The disconnect form calls cancelSiteRegistration but NOT
    // deleteAllUserData. User data should still exist at this point.
    $this->assertNotEmpty($user_data->get('acquia_dam'));

    // Step 2: Visit the config page to extract form tokens.
    $response = $this->getMockedRequest('/admin/config/acquia-dam', 'GET');
    $response = $this->processRequest($response);
    self::assertEquals(200, $response->getStatusCode());

    // Change the domain. The site is no longer authenticated,
    // so the else branch calls deleteAllUserData().
    $response = $this->doFormSubmit('/admin/config/acquia-dam', [
      'access_token' => $this->randomString(),
      'domain' => 'https://test3.widencollective.com',
    ]);
    self::assertEquals(303, $response->getStatusCode());

    // Step 3: Verify user data was cleared by the domain change.
    $this->assertEmpty($user_data->get('acquia_dam'));
  }

  /**
   * Tests the access token is required for API token authentication.
   *
   * @throws \Exception
   */
  public function testApiTokenRequired(): void {
    $this->drupalSetUpCurrentUser([], ['administer acquia_dam']);
    $this->processRequest($this->getMockedRequest('/acquia-dam/disconnect', 'GET'));
    $this->doFormSubmit('/acquia-dam/disconnect', [], 'Disconnect');

    $this->processRequest($this->getMockedRequest('/admin/config/acquia-dam', 'GET'));
    $response = $this->doFormSubmit('/admin/config/acquia-dam', [
      'access_token' => '',
      'domain' => 'test4.widencollective.com',
    ]);
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringContainsString('API access token field is required.', (string) $response->getContent());
    $domain = $this->config('acquia_dam.settings')->get('domain');
    self::assertNotEquals('test4.widencollective.com', $domain);
  }

  /**
   * Creates roles and an admin user for the settings fieldset tests.
   *
   * Only roles with "create media" are offered as allowed roles.
   */
  private function prepareSettingsForm(): void {
    foreach (['editor', 'reviewer'] as $role_id) {
      Role::create(['id' => $role_id, 'label' => ucfirst($role_id)])
        ->grantPermission('create media')
        ->save();
    }
    Role::create(['id' => 'viewer', 'label' => 'Viewer'])->save();
    $this->drupalSetUpCurrentUser([], ['administer acquia_dam']);
  }

  /**
   * Loads the configuration form.
   */
  private function loadForm(): void {
    $response = $this->processRequest($this->getMockedRequest('/admin/config/acquia-dam', 'GET'));
    self::assertSame(200, $response->getStatusCode());
  }

  /**
   * Loads the form, submits it and returns fresh settings config.
   *
   * Like a browser, unchecked checkboxes must be left out of the values.
   *
   * @param array $values
   *   Submitted form values.
   * @param string $op
   *   The submit button label.
   *
   * @return \Drupal\Core\Config\ImmutableConfig
   *   The settings after submission.
   */
  private function submit(array $values, string $op) {
    $this->loadForm();
    $this->doFormSubmit('/admin/config/acquia-dam', $values, $op);
    $this->container->get('config.factory')->clearStaticCache();
    return $this->config('acquia_dam.settings');
  }

  /**
   * Tests the fieldsets render with their elements only when authenticated.
   *
   * @covers ::buildForm
   */
  public function testFieldsetsVisibility(): void {
    $this->prepareSettingsForm();
    $this->loadForm();
    self::assertStringContainsString('Single site authentication mode', $this->getRawContent());
    self::assertNotEmpty($this->cssSelect('input[name="single_site_auth_enabled"][type="checkbox"]'));
    self::assertNotEmpty($this->cssSelect('input[value="Save single site authentication settings"]'));
    self::assertStringContainsString('Offline media selection', $this->getRawContent());
    self::assertNotEmpty($this->cssSelect('input[name="enable_offline_selection"][type="checkbox"]'));
    self::assertNotEmpty($this->cssSelect('textarea[name="offline_notice"]'));
    self::assertNotEmpty($this->cssSelect('input[value="Save offline selection settings"]'));

    // The single site and offline selection fieldsets are hidden for a site that is not connected.
    $this->disconnectDamSite();
    $this->loadForm();
    self::assertStringNotContainsString('Single site authentication mode', $this->getRawContent());
    self::assertStringNotContainsString('Offline media selection', $this->getRawContent());
  }

  /**
   * Tests only roles with the "create media" permission are offered.
   *
   * @covers ::buildForm
   */
  public function testOnlyMediaCreatorRolesAreOffered(): void {
    $this->prepareSettingsForm();
    $this->loadForm();
    self::assertNotEmpty($this->cssSelect('input[name="single_site_auth_roles[editor]"]'));
    self::assertNotEmpty($this->cssSelect('input[name="single_site_auth_roles[reviewer]"]'));
    self::assertEmpty($this->cssSelect('input[name="single_site_auth_roles[viewer]"]'));
    self::assertEmpty($this->cssSelect('input[name="single_site_auth_roles[anonymous]"]'));
  }

  /**
   * Tests the form shows the stored single site auth settings.
   *
   * @covers ::buildForm
   */
  #[DataProvider('singleSiteSettingsProvider')]
  public function testSingleSiteDefaultsReflectConfig(bool $enabled, array $roles): void {
    $this->prepareSettingsForm();
    $this->config('acquia_dam.settings')
      ->set('single_site_auth_enabled', $enabled)
      ->set('single_site_auth_roles', $roles)
      ->save();
    $this->loadForm();

    $checkbox = $this->cssSelect('input[name="single_site_auth_enabled"]');
    self::assertSame($enabled, isset($checkbox[0]->attributes()->checked));
    foreach (['editor', 'reviewer'] as $role_id) {
      $role_checkbox = $this->cssSelect('input[name="single_site_auth_roles[' . $role_id . ']"]');
      self::assertSame(in_array($role_id, $roles, TRUE), isset($role_checkbox[0]->attributes()->checked), "Role $role_id checked state.");
    }
  }

  /**
   * Data provider for single site settings.
   *
   * @return array
   *   Test scenarios.
   */
  public static function singleSiteSettingsProvider(): array {
    return [
      'enabled with one role' => [TRUE, ['editor']],
      'enabled with two roles' => [TRUE, ['editor', 'reviewer']],
      'disabled with a role kept' => [FALSE, ['reviewer']],
      'disabled without roles' => [FALSE, []],
    ];
  }

  /**
   * Tests submitting stores the setting and only the checked roles.
   *
   * @covers ::validateSingleSiteAuthForm
   * @covers ::submitSingleSiteAuthForm
   */
  public function testSingleSiteSubmitSavesSettings(): void {
    $this->prepareSettingsForm();
    $settings = $this->submit([
      'single_site_auth_enabled' => 1,
      'single_site_auth_roles' => ['editor' => 'editor'],
    ], 'Save single site authentication settings');

    self::assertTrue($settings->get('single_site_auth_enabled'));
    self::assertSame(['editor' => 'editor'], $settings->get('single_site_auth_roles'));
  }

  /**
   * Tests that enabling without any role is rejected and nothing is saved.
   *
   * @covers ::validateSingleSiteAuthForm
   */
  public function testSingleSiteRequiresRoleWhenEnabled(): void {
    $this->prepareSettingsForm();
    $settings = $this->submit(['single_site_auth_enabled' => 1], 'Save single site authentication settings');

    self::assertStringContainsString('You must select at least one role when single site authentication mode is enabled.', $this->getRawContent());
    self::assertFalse((bool) $settings->get('single_site_auth_enabled'));
  }

  /**
   * Tests that disabling without roles is allowed.
   *
   * @covers ::submitSingleSiteAuthForm
   */
  public function testSingleSiteCanBeDisabledWithoutRoles(): void {
    $this->prepareSettingsForm();
    $this->config('acquia_dam.settings')
      ->set('single_site_auth_enabled', TRUE)
      ->set('single_site_auth_roles', ['editor'])
      ->save();

    $settings = $this->submit([], 'Save single site authentication settings');

    self::assertFalse($settings->get('single_site_auth_enabled'));
    self::assertSame([], $settings->get('single_site_auth_roles'));
  }

  /**
   * Tests the settings saved by the form validate against the config schema.
   */
  public function testSettingsSchemaIsValid(): void {
    $this->config('acquia_dam.settings')
      ->set('single_site_auth_enabled', TRUE)
      ->set('single_site_auth_roles', ['editor'])
      ->set('enable_offline_selection', TRUE)
      ->set('offline_notice', 'Notice')
      ->save();

    $violations = $this->container->get('config.typed')
      ->get('acquia_dam.settings')
      ->validate();
    self::assertCount(0, $violations, (string) $violations);
  }

  /**
   * Tests the form shows the stored offline selection settings.
   *
   * @covers ::buildForm
   */
  #[DataProvider('offlineSettingsProvider')]
  public function testOfflineDefaultsReflectConfig(bool $enabled, string $notice): void {
    $this->prepareSettingsForm();
    $this->config('acquia_dam.settings')
      ->set('enable_offline_selection', $enabled)
      ->set('offline_notice', $notice)
      ->save();
    $this->loadForm();

    $checkbox = $this->cssSelect('input[name="enable_offline_selection"]');
    self::assertSame($enabled, isset($checkbox[0]->attributes()->checked));
    self::assertSame($notice, trim((string) $this->cssSelect('textarea[name="offline_notice"]')[0]));
  }

  /**
   * Tests submitting stores the offline selection settings.
   *
   * @covers ::submitOfflineSelectionForm
   */
  #[DataProvider('offlineSettingsProvider')]
  public function testOfflineSubmitSavesSettings(bool $enabled, string $notice): void {
    $this->prepareSettingsForm();
    $values = ['offline_notice' => $notice];
    if ($enabled) {
      $values['enable_offline_selection'] = 1;
    }
    $settings = $this->submit($values, 'Save offline selection settings');

    self::assertSame($enabled, $settings->get('enable_offline_selection'));
    self::assertSame($notice, $settings->get('offline_notice'));
  }

  /**
   * Data provider for offline selection settings.
   *
   * @return array
   *   Test scenarios.
   */
  public static function offlineSettingsProvider(): array {
    return [
      'enabled with notice' => [TRUE, 'Test notice'],
      'disabled with custom notice' => [FALSE, 'Custom notice text'],
    ];
  }

}
