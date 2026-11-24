<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\meck_keys\KeyStore;

/**
 * The GA4 service-account key: write-only, never in config, code or a repo.
 *
 * Since 1.3.0 the key is entered on Configuration > Meck Components > Keys
 * and settings and kept in the Meck keys store (meck_keys, store id
 * "meck_hero_search.ga4_key"). If the site already uses the Key module and
 * has a key named "meck_hero_search_ga4", that key is read instead (the Key
 * module then decides where it lives). This class never logs, prints or
 * returns the key to a page: summary() gives only "saved" and the last 4
 * characters of client_email.
 *
 * The store is optional in the container so the site still builds when
 * 1.3.0 code is deployed before update 10001 turns meck_keys on; until then
 * no key is read.
 */
final class Ga4Credentials {

  /**
   * Meck keys store id of the pasted JSON key.
   */
  public const STORE_ID = 'meck_hero_search.ga4_key';

  /**
   * Where 1.1.0-1.2.0 kept the key (State API). Moved by update 10001.
   */
  public const LEGACY_STATE_KEY = 'meck_hero_search.ga4_key';

  /**
   * Key module entity id, used when the Key module is present.
   */
  public const KEY_ID = 'meck_hero_search_ga4';

  public function __construct(
    protected ?KeyStore $keys,
    protected ModuleHandlerInterface $moduleHandler,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Where the key is read from: "key" (Key module) or "store" (Meck keys).
   */
  public function where(): string {
    return $this->keyModuleValue() !== NULL ? 'key' : 'store';
  }

  /**
   * The Key module value, when that module and key exist.
   */
  protected function keyModuleValue(): ?string {
    if (!$this->moduleHandler->moduleExists('key')) {
      return NULL;
    }
    try {
      $key = $this->entityTypeManager->getStorage('key')->load(self::KEY_ID);
      $value = $key ? (string) $key->getKeyValue() : '';
    }
    catch (\Throwable) {
      return NULL;
    }
    return $value === '' ? NULL : $value;
  }

  /**
   * The decoded key for signing, or NULL when none is saved or it is bad.
   *
   * @return array{client_email: string, private_key: string}|null
   *   Only the two fields the signer needs.
   */
  public function get(): ?array {
    $raw = $this->keyModuleValue() ?? $this->keys?->get(self::STORE_ID);
    if (!is_string($raw) || $raw === '') {
      return NULL;
    }
    try {
      return self::parse($raw);
    }
    catch (Ga4Exception) {
      return NULL;
    }
  }

  /**
   * TRUE when a usable key is saved.
   */
  public function has(): bool {
    return $this->get() !== NULL;
  }

  /**
   * What the settings page may show: saved + last 4 of client_email.
   *
   * @return array{saved: bool, last4: string, where: string}
   *   Never the key.
   */
  public function summary(): array {
    $key = $this->get();
    return [
      'saved' => $key !== NULL,
      'last4' => $key ? mb_substr($key['client_email'], -4) : '',
      'where' => $this->where(),
    ];
  }

  /**
   * Saves a pasted key (Meck keys store). Checks it first.
   *
   * @throws \Drupal\meck_hero_search\Ga4\Ga4Exception
   *   When it is not a Google service-account key, in plain words.
   */
  public function save(string $json): void {
    self::parse($json);
    if ($this->keys === NULL) {
      throw new Ga4Exception('Turn on "Meck keys and settings" (run the database updates) before saving a key.');
    }
    $this->keys->set(self::STORE_ID, trim($json));
  }

  /**
   * Removes the saved key (uninstall), and any 1.2.0 State copy.
   */
  public function forget(StateInterface $state): void {
    $this->keys?->clear(self::STORE_ID);
    $state->delete(self::LEGACY_STATE_KEY);
  }

  /**
   * Moves a 1.1.0-1.2.0 key from the State API into the Meck keys store.
   *
   * The value is never printed, logged or returned. A key already saved on
   * Keys and settings wins; the old State copy is removed either way.
   *
   * @return string
   *   "moved", "kept" (store already had a key) or "none" (nothing old).
   */
  public function moveLegacyKey(StateInterface $state): string {
    $old = $state->get(self::LEGACY_STATE_KEY);
    if (!is_string($old) || trim($old) === '') {
      $state->delete(self::LEGACY_STATE_KEY);
      return 'none';
    }
    if ($this->keys === NULL) {
      throw new \LogicException('Meck keys and settings is not installed.');
    }
    $result = 'kept';
    if (!$this->keys->has(self::STORE_ID)) {
      $this->keys->set(self::STORE_ID, trim($old));
      $result = 'moved';
    }
    $state->delete(self::LEGACY_STATE_KEY);
    return $result;
  }

  /**
   * Validate callback for Keys and settings: NULL, or plain words.
   */
  public static function validate(string $json): ?string {
    try {
      self::parse($json);
    }
    catch (Ga4Exception $e) {
      return $e->getMessage();
    }
    return NULL;
  }

  /**
   * Checks a pasted service-account JSON key and returns what signing needs.
   *
   * @throws \Drupal\meck_hero_search\Ga4\Ga4Exception
   *   Plain words; never quotes the pasted text.
   */
  public static function parse(string $json): array {
    $data = json_decode(trim($json), TRUE);
    if (!is_array($data)) {
      throw new Ga4Exception('That is not a JSON key file. In Google Cloud, open the service account, choose Keys > Add key > Create new key > JSON, and paste the whole file.');
    }
    if (($data['type'] ?? '') !== 'service_account') {
      throw new Ga4Exception('That JSON is not a service-account key (its "type" must be "service_account"). Paste the JSON key file of the service account.');
    }
    $email = (string) ($data['client_email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      throw new Ga4Exception('The key has no valid "client_email". Paste the whole JSON key file.');
    }
    $pem = (string) ($data['private_key'] ?? '');
    if (!str_contains($pem, 'PRIVATE KEY-----') || @openssl_pkey_get_private($pem) === FALSE) {
      while (openssl_error_string() !== FALSE) {
        // Clear OpenSSL errors (they are not shown or logged).
      }
      throw new Ga4Exception('The key\'s "private_key" could not be read. Paste the whole JSON key file, unchanged.');
    }
    return ['client_email' => $email, 'private_key' => $pem];
  }

}
