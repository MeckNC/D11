<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_hero_search\Form\SuggestionsForm;
use Drupal\meck_hero_search\Ga4\Ga4Credentials;
use Drupal\meck_keys\Form\KeysSettingsForm;
use Drupal\meck_keys\KeyStore;
use PHPUnit\Framework\Attributes\Group;

/**
 * Since 1.3.0 the GA4 key comes from Meck keys and settings (meck_keys).
 *
 * A throwaway key is generated here (openssl_pkey_new) and thrown away.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class Ga4KeysStoreKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'dblog'];

  /**
   * A throwaway test key (JSON).
   */
  protected string $json;

  /**
   * The fake service-account e-mail of the throwaway key.
   */
  protected string $email = 'hero-keys-test@fake-project.iam.gserviceaccount.com';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('dblog', ['watchdog']);
    $this->installConfig(['system']);
    \Drupal::service('module_installer')->install(['meck_hero_search']);
    $this->container = \Drupal::getContainer();
    $res = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($res, $pem);
    $this->json = (string) json_encode([
      'type' => 'service_account',
      'project_id' => 'fake-project',
      'private_key_id' => 'test',
      'private_key' => $pem,
      'client_email' => $this->email,
      'token_uri' => 'https://oauth2.googleapis.com/token',
    ]);
  }

  /**
   * The Meck keys store.
   */
  protected function keys(): KeyStore {
    return \Drupal::service('meck_keys.store');
  }

  /**
   * A line from the middle of the throwaway private key.
   */
  protected function pemLine(): string {
    return substr(explode("\n", json_decode($this->json, TRUE)['private_key'])[1], 0, 40);
  }

  /**
   * Installing 1.3.0 turns on meck_keys; the key is read from its store only.
   */
  public function testReadsKeyFromStore(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_keys'));
    $creds = \Drupal::service('meck_hero_search.ga4_credentials');
    $this->assertFalse($creds->has());
    // An old State copy alone is not read any more (update 10001 moves it).
    \Drupal::state()->set(Ga4Credentials::LEGACY_STATE_KEY, $this->json);
    $this->assertFalse($creds->has());
    \Drupal::state()->delete(Ga4Credentials::LEGACY_STATE_KEY);
    $this->keys()->set(Ga4Credentials::STORE_ID, $this->json);
    $this->assertTrue($creds->has());
    $this->assertSame($this->email, $creds->get()['client_email']);
    $this->assertSame(['saved' => TRUE, 'last4' => '.com', 'where' => 'store'], $creds->summary());
    // The GA4 source sees the key too.
    $this->assertTrue(\Drupal::service('meck_hero_search.source.ga4')->isAvailable());
    // save() writes to the store, never config.
    $this->keys()->clear(Ga4Credentials::STORE_ID);
    $creds->save($this->json);
    $this->assertSame($this->json, $this->keys()->get(Ga4Credentials::STORE_ID));
    $this->assertNull(\Drupal::state()->get(Ga4Credentials::LEGACY_STATE_KEY));
    foreach (\Drupal::service('config.storage')->listAll() as $name) {
      $data = (string) json_encode(\Drupal::service('config.storage')->read($name));
      $this->assertStringNotContainsString('hero-keys-test', $data, $name);
      $this->assertStringNotContainsString($this->pemLine(), $data, $name);
    }
  }

  /**
   * Update 10001 moves a 1.2.0 State key into the store, never printing it.
   */
  public function testUpdateMovesLegacyKey(): void {
    \Drupal::moduleHandler()->loadInclude('meck_hero_search', 'install');
    // 1.2.0 site: key in State, nothing in the store.
    \Drupal::state()->set(Ga4Credentials::LEGACY_STATE_KEY, $this->json);
    $message = meck_hero_search_update_10001();
    $this->assertStringContainsString('now lives on Configuration > Meck Components > Keys and settings', $message);
    $this->assertStringNotContainsString('hero-keys-test', $message);
    $this->assertStringNotContainsString('PRIVATE KEY', $message);
    $this->assertSame($this->json, $this->keys()->get(Ga4Credentials::STORE_ID));
    $this->assertNull(\Drupal::state()->get(Ga4Credentials::LEGACY_STATE_KEY), 'old copy removed');
    $this->assertTrue(\Drupal::service('meck_hero_search.ga4_credentials')->has());

    // Store already has a (newer) key: kept; old copy still removed.
    \Drupal::state()->set(Ga4Credentials::LEGACY_STATE_KEY, '{"type":"old"}');
    $message = meck_hero_search_update_10001();
    $this->assertStringContainsString('already had a GA4 key; it was kept', $message);
    $this->assertSame($this->json, $this->keys()->get(Ga4Credentials::STORE_ID));
    $this->assertNull(\Drupal::state()->get(Ga4Credentials::LEGACY_STATE_KEY));

    // Nothing to move.
    $message = meck_hero_search_update_10001();
    $this->assertStringContainsString('no saved GA4 key to move', $message);

    $rows = json_encode(\Drupal::database()->select('watchdog', 'w')->fields('w', ['message', 'variables'])->execute()->fetchAll());
    $this->assertStringNotContainsString('hero-keys-test', (string) $rows);
    $this->assertStringNotContainsString($this->pemLine(), (string) $rows);
  }

  /**
   * Keys and settings lists the GA4 key, checks it, and never shows it.
   */
  public function testKeysPageHasGa4Key(): void {
    $defs = $this->keys()->definitions();
    $this->assertArrayHasKey(Ga4Credentials::STORE_ID, $defs);
    $def = $defs[Ga4Credentials::STORE_ID];
    $this->assertTrue($def['secret']);
    $this->assertSame('Hero search', (string) $def['group']);
    $this->assertSame('meck_hero_search', $def['provider']);
    $group = 'g_' . substr(hash('sha256', (string) $def['group']), 0, 12);
    $submit = function (string $value) use ($group): FormState {
      $state = new FormState();
      $state->setValues([
        'keys' => [
          $group => [
            KeysSettingsForm::elementKey(Ga4Credentials::STORE_ID) => ['value' => $value, 'clear' => NULL],
          ],
        ],
        'op' => 'Save keys and settings',
      ]);
      \Drupal::formBuilder()->submitForm(KeysSettingsForm::class, $state);
      return $state;
    };
    // Not a service-account key: plain-words error, not saved, not echoed.
    $bad = '{"type":"user","client_email":"hero-keys-test@x.y"}';
    $state = $submit($bad);
    $errors = implode(' ', array_map('strval', $state->getErrors()));
    $this->assertStringContainsString('was not saved', $errors);
    $this->assertStringContainsString('not a service-account key', $errors);
    $this->assertStringNotContainsString('hero-keys-test', $errors);
    $this->assertFalse($this->keys()->has(Ga4Credentials::STORE_ID));
    // A good key is saved and Hero search reads it.
    $state = $submit($this->json);
    $this->assertSame([], $state->getErrors());
    $this->assertTrue(\Drupal::service('meck_hero_search.ga4_credentials')->has());
    // Keys page: "Set", never the key.
    $form = \Drupal::formBuilder()->getForm(KeysSettingsForm::class);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringContainsString('Google Analytics service-account key (JSON): <strong>Set</strong>', $html);
    $this->assertStringNotContainsString('hero-keys-test', $html);
    $this->assertStringNotContainsString($this->pemLine(), $html);
    $this->assertStringNotContainsString('PRIVATE KEY', $html);
    // Hero search page: no key field any more, a link to Keys and settings.
    $form = \Drupal::formBuilder()->getForm(SuggestionsForm::class);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringNotContainsString('name="ga4_key"', $html);
    $this->assertStringContainsString('href="/admin/config/meck-components/keys"', $html);
    $this->assertStringContainsString('Key saved.', $html);
    $this->assertStringNotContainsString('hero-keys-test', $html);
    foreach (\Drupal::messenger()->all() as $list) {
      foreach ($list as $m) {
        $this->assertStringNotContainsString('hero-keys-test', (string) $m);
      }
    }
  }

}
