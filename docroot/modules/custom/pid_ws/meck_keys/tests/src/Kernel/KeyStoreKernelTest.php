<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_keys\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_keys\Form\KeysSettingsForm;
use Drupal\meck_keys\KeyStore;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Meck keys store and the Keys and settings page.
 *
 * Uses throwaway test values only.
 *
 * @group meck_keys
 */
#[Group('meck_keys')]
class KeyStoreKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'dblog', 'meck_keys', 'meck_keys_test'];

  /**
   * A throwaway secret used by every test.
   */
  protected const SECRET = 'meck-test-SECRET-7f3a9c1e5b';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('dblog', ['watchdog']);
    $this->installConfig(['system', 'user']);
  }

  /**
   * The store.
   */
  protected function store(): KeyStore {
    return \Drupal::service('meck_keys.store');
  }

  /**
   * Submits the page with values for the two test entries.
   */
  protected function submit(?string $key, ?string $siteId = NULL, bool $clearKey = FALSE): FormState {
    $state = new FormState();
    $defs = $this->store()->definitions();
    $values = [];
    $entries = [
      'meck_keys_test.api_key' => [$key, $clearKey],
      'meck_keys_test.site_id' => [$siteId, FALSE],
    ];
    foreach ($entries as $id => [$value, $clear]) {
      $group = 'g_' . substr(hash('sha256', (string) $defs[$id]['group']), 0, 12);
      $values['keys'][$group][KeysSettingsForm::elementKey($id)] = [
        'value' => (string) $value,
        'clear' => $clear ? 1 : NULL,
      ];
      // An unticked checkbox is not submitted at all (NULL), as in a browser.
    }
    $state->setValues($values + ['op' => 'Save keys and settings']);
    \Drupal::formBuilder()->submitForm(KeysSettingsForm::class, $state);
    $this->store()->resetDefinitions();
    return $state;
  }

  /**
   * Renders the page.
   */
  protected function page(): string {
    $form = \Drupal::formBuilder()->getForm(KeysSettingsForm::class);
    return (string) \Drupal::service('renderer')->renderInIsolation($form);
  }

  /**
   * Every exported config object, as one string.
   */
  protected function allConfig(): string {
    $out = '';
    foreach (['config.storage', 'config.storage.export'] as $service) {
      $storage = \Drupal::service($service);
      foreach ($storage->listAll() as $name) {
        $out .= $name . ':' . json_encode($storage->read($name)) . "\n";
      }
    }
    return $out;
  }

  /**
   * Every watchdog row and every status message, as one string.
   */
  protected function logsAndMessages(): string {
    $rows = \Drupal::database()->select('watchdog', 'w')->fields('w', ['message', 'variables'])->execute()->fetchAll();
    $out = json_encode($rows);
    foreach (\Drupal::messenger()->all() as $list) {
      foreach ($list as $m) {
        $out .= ' ' . $m;
      }
    }
    return (string) $out;
  }

  /**
   * Store API: get, set, has, clear; blank set keeps; ids are checked.
   */
  public function testStoreApi(): void {
    $store = $this->store();
    $this->assertFalse($store->has('meck_keys_test.api_key'));
    $this->assertNull($store->get('meck_keys_test.api_key'));
    $this->assertTrue($store->set('meck_keys_test.api_key', '  ' . self::SECRET . "\n"));
    $this->assertTrue($store->has('meck_keys_test.api_key'));
    $this->assertSame(self::SECRET, $store->get('meck_keys_test.api_key'));
    $this->assertFalse($store->set('meck_keys_test.api_key', '   '));
    $this->assertSame(self::SECRET, $store->get('meck_keys_test.api_key'), 'blank keeps the saved value');
    $this->assertSame(['set' => TRUE, 'updated' => $store->updated('meck_keys_test.api_key'), 'environment' => FALSE, 'platform' => FALSE], $store->status('meck_keys_test.api_key'));
    $this->assertIsInt($store->updated('meck_keys_test.api_key'));
    $store->clear('meck_keys_test.api_key');
    $this->assertFalse($store->has('meck_keys_test.api_key'));
    $this->assertNull($store->updated('meck_keys_test.api_key'));
    try {
      $store->set('no dots or spaces', self::SECRET);
      $this->fail('bad id accepted');
    }
    catch (\InvalidArgumentException $e) {
      $this->assertStringNotContainsString(self::SECRET, $e->getMessage());
    }
    // Not State, so not in the State cache either.
    $store->set('meck_keys_test.api_key', self::SECRET);
    $this->assertNull(\Drupal::state()->get('meck_keys_test.api_key'));
    $this->assertSame(self::SECRET, \Drupal::keyValue(KeyStore::COLLECTION)->get('meck_keys_test.api_key'));
  }

  /**
   * Registered entries: hook list, invalid ids dropped, defaults filled in.
   */
  public function testDefinitions(): void {
    $defs = $this->store()->definitions();
    $this->assertSame(['meck_keys_test.api_key', 'meck_keys_test.site_id'], array_keys($defs));
    $this->assertTrue($defs['meck_keys_test.api_key']['secret']);
    $this->assertFalse($defs['meck_keys_test.site_id']['secret']);
    $this->assertSame('meck_keys_test', $defs['meck_keys_test.api_key']['provider']);
    $this->assertSame('Meck keys test', $defs['meck_keys_test.api_key']['group']);
    $this->assertSame('That is not a test key.', $this->store()->validate('meck_keys_test.api_key', 'bad-value'));
    $this->assertNull($this->store()->validate('meck_keys_test.api_key', self::SECRET));
  }

  /**
   * The page: hidden value, Set / Not set, blank keeps, clear, validation.
   */
  public function testPageNeverShowsSecret(): void {
    $html = $this->page();
    $this->assertStringContainsString('Test API key: <strong class="meck-keys-not-set">Not set.</strong>', $html);
    $this->assertStringContainsString('meck-keys-item', $html);
    $this->assertStringContainsString('type="password"', $html);
    $this->assertStringNotContainsString('Clear the saved value', $html);

    $state = $this->submit(self::SECRET, '307552172');
    $this->assertSame([], $state->getErrors());
    $this->assertSame(self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertSame('307552172', $this->store()->get('meck_keys_test.site_id'));

    $html = $this->page();
    $this->assertStringContainsString('<strong>Set</strong>', $html);
    $this->assertStringContainsString('Replace Test API key', $html);
    $this->assertStringContainsString('Clear the saved value', $html);
    $this->assertStringNotContainsString(self::SECRET, $html);
    $this->assertStringNotContainsString(substr(self::SECRET, -6), $html);
    // A plain (not secret) setting shows its value.
    $this->assertStringContainsString('value="307552172"', $html);

    // Blank submit keeps both.
    $state = $this->submit('', '');
    $this->assertSame([], $state->getErrors());
    $this->assertSame(self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertSame('307552172', $this->store()->get('meck_keys_test.site_id'));

    // A value the component rejects: not saved, error never quotes it.
    $state = $this->submit('bad-' . self::SECRET);
    $errors = implode(' ', array_map('strval', $state->getErrors()));
    $this->assertStringContainsString('Test API key was not saved: That is not a test key.', $errors);
    $this->assertStringNotContainsString(self::SECRET, $errors);
    $this->assertSame(self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $input = $state->getUserInput();
    $this->assertStringNotContainsString(self::SECRET, (string) json_encode($input), 'entered secret not sent back');
    $state->clearErrors();

    // Replace, then clear.
    $this->submit('second-' . self::SECRET);
    $this->assertSame('second-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->submit('', NULL, TRUE);
    $this->assertFalse($this->store()->has('meck_keys_test.api_key'));
    $this->assertStringContainsString('Test API key: <strong class="meck-keys-not-set">Not set.</strong>', $this->page());

    // Nothing in messages or the log ever quoted a value.
    $this->assertStringNotContainsString(self::SECRET, $this->logsAndMessages());
  }

  /**
   * Saved values never reach configuration (so "drush cex" cannot export them).
   */
  public function testNotInConfigExport(): void {
    $this->submit(self::SECRET, '307552172');
    $this->assertTrue($this->store()->has('meck_keys_test.api_key'));
    $config = $this->allConfig();
    $this->assertStringContainsString('system.site', $config, 'export storage was read');
    $this->assertStringNotContainsString(self::SECRET, $config);
    $this->assertStringNotContainsString('meck_keys_test.api_key', $config);
    $this->assertStringNotContainsString('307552172', $config);
    // Uninstall forgets the values.
    \Drupal::service('module_installer')->uninstall(['meck_keys_test', 'meck_keys']);
    $this->assertSame([], \Drupal::keyValue(KeyStore::COLLECTION)->getAll());
    $this->assertSame([], \Drupal::keyValue(KeyStore::META_COLLECTION)->getAll());
  }

  /**
   * Page is under Configuration > Meck Components, with its own permission.
   */
  public function testRouteMenuAndPermission(): void {
    $this->assertSame('/admin/config/meck-components/keys', Url::fromRoute('meck_keys.settings')->toString());
    $route = \Drupal::service('router.route_provider')->getRouteByName('meck_keys.settings');
    $this->assertSame('administer meck keys', $route->getRequirement('_permission'));
    $links = \Drupal::service('plugin.manager.menu.link')->getDefinitions();
    $this->assertSame('system.admin_config', $links['meck_keys.admin_meck_components']['parent']);
    $this->assertSame('Meck Components', (string) $links['meck_keys.admin_meck_components']['title']);
    $this->assertSame('meck_keys.admin_meck_components', $links['meck_keys.settings']['parent']);
    $this->assertSame('Keys and settings', (string) $links['meck_keys.settings']['title']);
    $perms = \Drupal::service('user.permissions')->getPermissions();
    $this->assertTrue($perms['administer meck keys']['restrict access']);

    // Uid 1 is skipped so neither test user is the super user.
    User::create(['name' => 'placeholder', 'uid' => 1])->save();
    $admin_role = Role::create(['id' => 'keys_admin', 'label' => 'Keys admin']);
    $admin_role->grantPermission('administer meck keys')->grantPermission('access administration pages')->save();
    $editor_role = Role::create(['id' => 'editor', 'label' => 'Editor']);
    $editor_role->grantPermission('access administration pages')->save();
    $admin = User::create(['name' => 'keys_admin', 'roles' => ['keys_admin']]);
    $admin->save();
    $editor = User::create(['name' => 'editor', 'roles' => ['editor']]);
    $editor->save();
    $access = \Drupal::service('access_manager');
    $this->assertTrue($access->checkNamedRoute('meck_keys.settings', [], $admin));
    $this->assertFalse($access->checkNamedRoute('meck_keys.settings', [], $editor));
    // The Meck Components section shows only to people who can open a page
    // in it (core's admin menu block access check).
    $this->assertTrue($access->checkNamedRoute('meck_keys.admin_meck_components', [], $admin));
    $this->assertFalse($access->checkNamedRoute('meck_keys.admin_meck_components', [], $editor));
  }

  /**
   * Environment values (settings.php) win, show as such and are never saved.
   */
  public function testEnvironmentValue(): void {
    $this->submit('site-' . self::SECRET, '111');
    $this->assertFalse($this->store()->fromEnvironment('meck_keys_test.api_key'));

    new Settings([KeyStore::SETTINGS_KEY => ['meck_keys_test.api_key' => '  env-' . self::SECRET . '  ']] + Settings::getAll());
    $this->assertTrue($this->store()->fromEnvironment('meck_keys_test.api_key'));
    $this->assertSame('env-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertTrue($this->store()->status('meck_keys_test.api_key')['environment']);
    // The other entry still reads the site value.
    $this->assertSame('111', $this->store()->get('meck_keys_test.site_id'));

    $html = $this->page();
    $this->assertStringContainsString('<strong>Set for this environment</strong>', $html);
    $this->assertStringNotContainsString(self::SECRET, $html);

    // Saving the page (even with Clear ticked) leaves both values alone.
    $this->submit('', NULL, TRUE);
    $this->assertSame('site-' . self::SECRET, \Drupal::keyValue(KeyStore::COLLECTION)->get('meck_keys_test.api_key'));
    $this->assertSame('env-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));

    // An empty environment value falls back to the site value.
    new Settings([KeyStore::SETTINGS_KEY => ['meck_keys_test.api_key' => '']] + Settings::getAll());
    $this->assertFalse($this->store()->fromEnvironment('meck_keys_test.api_key'));
    $this->assertSame('site-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertStringNotContainsString(self::SECRET, $this->logsAndMessages());
  }


  /**
   * 1.3.0: the parent site saves for every site; other sites are read-only.
   */
  public function testParentSavesForEverySite(): void {
    $file = sys_get_temp_dir() . '/meck-keys-test-' . getmypid() . '.json';
    @unlink($file);
    new Settings([
      KeyStore::SETTINGS_KEY => ['meck_keys_test.api_key' => 'env-' . self::SECRET],
      'meck_keys_platform_file' => $file,
      'meck_keys_parent' => TRUE,
    ] + Settings::getAll());
    $this->assertTrue($this->store()->savesToPlatform());
    $html = $this->page();
    $this->assertStringContainsString('This is the parent site.', $html);
    $this->assertStringContainsString('Save for every site', $html);
    $this->assertStringNotContainsString(self::SECRET, $html);

    // A value saved on the parent goes to the shared file and wins over
    // secrets.settings.php; the site database is not used.
    $this->submit('platform-' . self::SECRET);
    $this->assertSame(['meck_keys_test.api_key' => 'platform-' . self::SECRET], json_decode((string) file_get_contents($file), TRUE));
    $this->assertSame('platform-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertNull(\Drupal::keyValue(KeyStore::COLLECTION)->get('meck_keys_test.api_key'));
    $this->assertTrue($this->store()->status('meck_keys_test.api_key')['platform']);
    $this->assertStringContainsString('<strong>Set for every site</strong>', $this->page());

    // Another site: read-only, and a forged submit changes nothing.
    new Settings(['meck_keys_parent' => FALSE] + Settings::getAll());
    $html = $this->page();
    $this->assertStringContainsString('This page is read-only.', $html);
    $this->assertStringNotContainsString('Save keys and settings', $html);
    $this->submit('other-' . self::SECRET, '222');
    $this->assertSame('platform-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertNull($this->store()->get('meck_keys_test.site_id'));

    // Clearing on the parent goes back to secrets.settings.php.
    new Settings(['meck_keys_parent' => TRUE] + Settings::getAll());
    $this->submit('', NULL, TRUE);
    $this->assertSame([], json_decode((string) file_get_contents($file), TRUE));
    $this->assertSame('env-' . self::SECRET, $this->store()->get('meck_keys_test.api_key'));
    $this->assertStringNotContainsString(self::SECRET, $this->logsAndMessages());
    @unlink($file);
    @unlink($file . '.lock');
  }

}
