<?php

declare(strict_types=1);

namespace Drupal\meck_keys;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreInterface;
use Drupal\Core\Site\Settings;

/**
 * The Meck keys store: get / set / has / clear, plus the registered list.
 *
 * Values live in the key/value store (collection "meck_keys"), not in
 * configuration, so "drush cex" never writes them to the repository. The
 * key/value store is used directly (not State) so values are not copied
 * into the State cache either.
 *
 * 1.1.0: an environment can also set values in settings.php, normally in
 * the secrets.settings.php file outside the repository that every site in
 * an Acquia environment loads (factory-hooks/post-settings-php/secrets.php):
 *
 *   $settings['meck_keys']['meck_reciteme.key'] = '...';
 *
 * A value set there wins over the site database, so every site, including
 * a new install, has it without anyone entering it on the page.
 *
 * 1.3.0 (Dec. 2026): the parent site (the Meck regions parent, County)
 * edits the environment's values for every site. Its saves go to a shared
 * file beside secrets.settings.php ($settings['meck_keys_platform_file'],
 * /mnt/files/<group>.<env>/meck-keys.platform.json), which every site in the
 * environment reads and which wins over secrets.settings.php. Every other
 * site's page is read-only.
 *
 * This class never logs, prints or puts a value in an exception message.
 */
class KeyStore {

  /**
   * Key/value collection that holds the values.
   */
  public const COLLECTION = 'meck_keys';

  /**
   * Key/value collection with when each value was last saved (no values).
   */
  public const META_COLLECTION = 'meck_keys.meta';

  /**
   * Store ids: module name, a dot, then letters, digits, _ . or -.
   */
  public const ID_PATTERN = '/^[a-z][a-z0-9_]*\.[a-z0-9_.\-]+$/';

  /**
   * The settings.php key that holds environment values, keyed by store id.
   */
  public const SETTINGS_KEY = 'meck_keys';

  /**
   * Registered definitions (static cache for one request).
   *
   * @var array<string, array<string, mixed>>|null
   */
  protected ?array $definitions = NULL;

  /**
   * The shared file's values (static cache for one request).
   *
   * @var array<string, string>|null
   */
  protected ?array $platform = NULL;

  /**
   * The file $platform was read from.
   */
  protected string $platformRead = '';

  public function __construct(
    protected KeyValueFactoryInterface $keyValueFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected TimeInterface $time,
    protected ModuleExtensionList $moduleList,
  ) {}

  /**
   * The value store.
   */
  protected function values(): KeyValueStoreInterface {
    return $this->keyValueFactory->get(self::COLLECTION);
  }

  /**
   * The "last saved" store (timestamps only).
   */
  protected function meta(): KeyValueStoreInterface {
    return $this->keyValueFactory->get(self::META_COLLECTION);
  }

  /**
   * Throws when an id is not a store id (the message names the id only).
   */
  protected static function checkId(string $id): void {
    if (preg_match(self::ID_PATTERN, $id) !== 1) {
      throw new \InvalidArgumentException(sprintf('"%s" is not a Meck keys store id (use module_name.key_name).', $id));
    }
  }

  /**
   * The value: the environment's (settings.php) if set, else the saved one.
   */
  public function get(string $id): ?string {
    self::checkId($id);
    return $this->environmentValue($id) ?? $this->siteValue($id);
  }

  /**
   * The value set in settings.php for this environment, or NULL.
   */
  public function environmentValue(string $id): ?string {
    self::checkId($id);
    $platform = $this->platformValues()[$id] ?? NULL;
    if (is_string($platform) && trim($platform) !== '') {
      return trim($platform);
    }
    $values = Settings::get(self::SETTINGS_KEY, []);
    $value = is_array($values) ? ($values[$id] ?? NULL) : NULL;
    $value = is_string($value) ? trim($value) : '';
    return $value !== '' ? $value : NULL;
  }

  /**
   * The shared platform file's path, or '' when the environment has none.
   */
  public static function platformFile(): string {
    return (string) Settings::get('meck_keys_platform_file', '');
  }

  /**
   * Values saved by the parent site for every site (the shared file).
   *
   * @return array<string, string>
   */
  public function platformValues(): array {
    $file = static::platformFile();
    if ($this->platform !== NULL && $this->platformRead === $file) {
      return $this->platform;
    }
    $this->platformRead = $file;
    $data = $file !== '' && is_readable($file) ? json_decode((string) file_get_contents($file), TRUE) : NULL;
    $out = [];
    foreach (is_array($data) ? $data : [] as $id => $value) {
      if (is_string($id) && preg_match(self::ID_PATTERN, $id) === 1 && is_string($value) && trim($value) !== '') {
        $out[$id] = trim($value);
      }
    }
    return $this->platform = $out;
  }

  /**
   * TRUE on the parent site, which edits values for every site.
   *
   * $settings['meck_keys_parent'] (TRUE or FALSE) decides when set; else
   * the Meck regions parent site (County) is the parent.
   */
  public function isParent(): bool {
    $forced = Settings::get('meck_keys_parent');
    if (is_bool($forced)) {
      return $forced;
    }
    return \Drupal::hasService('meck_regions.county_source')
      && \Drupal::service('meck_regions.county_source')->role() === 'county';
  }

  /**
   * TRUE when saves go to the shared file (parent site, file configured).
   */
  public function savesToPlatform(): bool {
    return static::platformFile() !== '' && $this->isParent();
  }

  /**
   * Saves (or with '' removes) one value in the shared file. Parent only.
   *
   * @return bool
   *   TRUE when the file was written.
   */
  protected function writePlatform(string $id, string $value): bool {
    if (!$this->savesToPlatform()) {
      return FALSE;
    }
    $file = static::platformFile();
    $handle = @fopen($file . '.lock', 'c');
    if ($handle === FALSE || !flock($handle, LOCK_EX)) {
      return FALSE;
    }
    try {
      $this->platform = NULL;
      $values = $this->platformValues();
      if (trim($value) === '') {
        unset($values[$id]);
      }
      else {
        $values[$id] = trim($value);
      }
      ksort($values);
      $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
      if (@file_put_contents($tmp, json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n") === FALSE) {
        return FALSE;
      }
      @chmod($tmp, 0640);
      if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return FALSE;
      }
      $this->platform = $values;
      return TRUE;
    }
    finally {
      flock($handle, LOCK_UN);
      fclose($handle);
    }
  }

  /**
   * TRUE when the parent site saved this value for every site.
   */
  public function fromPlatform(string $id): bool {
    self::checkId($id);
    return isset($this->platformValues()[$id]);
  }

  /**
   * TRUE when settings.php sets the value for this environment.
   */
  public function fromEnvironment(string $id): bool {
    return $this->environmentValue($id) !== NULL;
  }

  /**
   * The value saved on this site's page, or NULL.
   */
  protected function siteValue(string $id): ?string {
    $value = $this->values()->get($id);
    return is_string($value) && $value !== '' ? $value : NULL;
  }

  /**
   * TRUE when a value is saved.
   */
  public function has(string $id): bool {
    return $this->get($id) !== NULL;
  }

  /**
   * Saves a value. An empty (or all-space) value keeps the saved one.
   *
   * To remove a value use clear().
   *
   * @return bool
   *   TRUE when a new value was saved.
   */
  public function set(string $id, string $value): bool {
    self::checkId($id);
    $value = trim($value);
    if ($value === '') {
      return FALSE;
    }
    if ($this->savesToPlatform()) {
      if (!$this->writePlatform($id, $value)) {
        throw new \RuntimeException(sprintf('The shared keys file could not be written for "%s".', $id));
      }
      $this->meta()->set($id, $this->time->getCurrentTime());
      return TRUE;
    }
    $this->values()->set($id, $value);
    $this->meta()->set($id, $this->time->getCurrentTime());
    return TRUE;
  }

  /**
   * Removes a saved value.
   */
  public function clear(string $id): void {
    self::checkId($id);
    if ($this->savesToPlatform() && $this->fromPlatform($id)) {
      $this->writePlatform($id, '');
    }
    $this->values()->delete($id);
    $this->meta()->delete($id);
  }

  /**
   * When the value was last saved (Unix time), or NULL.
   */
  public function updated(string $id): ?int {
    self::checkId($id);
    $time = $this->meta()->get($id);
    return is_numeric($time) ? (int) $time : NULL;
  }

  /**
   * What a page may show about a value. Never the value of a secret.
   *
   * @return array{set: bool, updated: int|null, environment: bool}
   *   Set or not, when it was saved on this site, and whether settings.php
   *   sets it for this environment.
   */
  public function status(string $id): array {
    return [
      'set' => $this->has($id),
      'updated' => $this->updated($id),
      'environment' => $this->fromEnvironment($id),
      'platform' => $this->fromPlatform($id),
    ];
  }

  /**
   * Runs a definition's validate callback. Returns a plain-words error or NULL.
   */
  public function validate(string $id, string $value): ?string {
    $definition = $this->definitions()[$id] ?? NULL;
    $callback = $definition['validate'] ?? NULL;
    if ($callback === NULL || trim($value) === '') {
      return NULL;
    }
    if (!is_callable($callback)) {
      return 'This value cannot be checked (the component that uses it is missing its check).';
    }
    try {
      $error = $callback(trim($value));
    }
    catch (\Throwable) {
      return 'The value could not be checked.';
    }
    return is_string($error) || $error instanceof \Stringable ? (string) $error : NULL;
  }

  /**
   * Keys and settings registered with hook_meck_keys_info().
   *
   * @return array<string, array<string, mixed>>
   *   Keyed by store id; each has title, description, secret, group,
   *   weight, provider and (optional) validate.
   */
  public function definitions(): array {
    if ($this->definitions !== NULL) {
      return $this->definitions;
    }
    $all = [];
    $this->moduleHandler->invokeAllWith('meck_keys_info', function (callable $hook, string $module) use (&$all): void {
      $list = $hook();
      foreach (is_array($list) ? $list : [] as $id => $definition) {
        if (!is_string($id) || preg_match(self::ID_PATTERN, $id) !== 1 || !is_array($definition)) {
          continue;
        }
        $all[$id] = $definition + [
          'title' => $id,
          'description' => '',
          'secret' => TRUE,
          'group' => $this->moduleList->getName($module),
          'weight' => 0,
        ];
        $all[$id]['provider'] = $module;
        $all[$id]['secret'] = (bool) $all[$id]['secret'];
      }
    });
    $this->moduleHandler->alter('meck_keys_info', $all);
    uasort($all, static function (array $a, array $b): int {
      $left = [(string) $a['group'], (int) $a['weight'], (string) $a['title']];
      $right = [(string) $b['group'], (int) $b['weight'], (string) $b['title']];
      return $left <=> $right;
    });
    return $this->definitions = $all;
  }

  /**
   * Forgets the static list (after modules are installed).
   */
  public function resetDefinitions(): void {
    $this->definitions = NULL;
  }

}
