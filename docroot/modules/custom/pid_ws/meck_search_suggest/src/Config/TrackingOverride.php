<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\meck_keys\KeyStore;
use Drupal\meck_search_suggest\Env;
use Drupal\meck_search_suggest\SuggestSettings;

/**
 * Runtime-only override of searchstax.settings (lock 3.5, D4).
 *
 * When the env's tracking key entry is set:
 * - analytics_key <- that entry;
 * - eu_cookie_compliance.enabled <- FALSE (tracking for every visitor).
 * When it is blank nothing is overridden, so the site behaves as today
 * (tracking off). Nothing is exported: config overrides never reach
 * "drush cex" and never change the stored configuration.
 *
 * The value is read straight from the meck_keys key/value collection
 * (KeyStore::COLLECTION): meck_keys.store depends on extension.list.module,
 * which depends on config.factory, so a config override cannot use it.
 * 1.0.2: like KeyStore::get() (meck_keys 1.1.0), a value in
 * $settings['meck_keys'] (the environment's secrets.settings.php) wins.
 */
final class TrackingOverride implements ConfigFactoryOverrideInterface {

  /**
   * The overridden configuration object.
   */
  public const NAME = 'searchstax.settings';

  /**
   * The value for this request (FALSE: not read yet).
   */
  protected string|null|false $key = FALSE;

  public function __construct(
    protected KeyValueFactoryInterface $keyValueFactory,
    protected Env $env,
  ) {}

  /**
   * The env's tracking key, or NULL when blank.
   */
  protected function trackingKey(): ?string {
    if ($this->key === FALSE) {
      try {
        $id = SuggestSettings::id('tracking_key', $this->env->suffix());
        $environment = Settings::get(KeyStore::SETTINGS_KEY, []);
        $value = is_array($environment) && is_string($environment[$id] ?? NULL) && trim($environment[$id]) !== ''
          ? $environment[$id]
          : $this->keyValueFactory->get(KeyStore::COLLECTION)->get($id);
        $this->key = is_string($value) && trim($value) !== '' ? trim($value) : NULL;
      }
      catch (\Throwable) {
        // Before install (no key/value table yet): no override.
        $this->key = NULL;
      }
    }
    return $this->key;
  }

  /**
   * {@inheritdoc}
   */
  public function loadOverrides($names) {
    if (!in_array(self::NAME, $names, TRUE)) {
      return [];
    }
    $key = $this->trackingKey();
    if ($key === NULL) {
      return [];
    }
    return [
      self::NAME => [
        'analytics_key' => $key,
        'eu_cookie_compliance' => ['enabled' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix() {
    return 'meck_search_suggest_' . $this->env->suffix();
  }

  /**
   * {@inheritdoc}
   */
  public function createConfigObject($name, $collection = StorageInterface::DEFAULT_COLLECTION) {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata($name) {
    $metadata = new CacheableMetadata();
    if ($name === self::NAME) {
      $metadata->addCacheTags([SuggestSettings::TAG_AUTOSUGGEST]);
    }
    return $metadata;
  }

}
