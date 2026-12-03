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
 * Runtime-only SearchStax update token for this environment's server (1.1.0).
 *
 * The Search API server configs keep an empty update_token in git. When the
 * "SearchStax read and write token (indexing)" entry for this environment is
 * set on the Keys and settings page (or in $settings['meck_keys'] in the
 * environment's secrets.settings.php), it becomes
 * search_api.server.<this env's server>:backend_config.connector_config.update_token
 * for the request. Only servers named searchstax_* are touched, so the
 * Acquia IDE and local (local_solr_server) never get a token and never
 * write to SearchStax. A $config value in secrets.settings.php is applied
 * after module overrides, so it still wins. Nothing is exported.
 *
 * The value is read straight from the meck_keys key/value collection, as
 * TrackingOverride does (meck_keys.store would be a circular dependency).
 */
final class IndexTokenOverride implements ConfigFactoryOverrideInterface {

  /**
   * The value for this request (FALSE: not read yet).
   */
  protected string|null|false $token = FALSE;

  /**
   * The server the Cloud IDE searches with (pointed at production).
   */
  public const IDE_SERVER = 'searchstax_studio_stage_server';

  public function __construct(
    protected KeyValueFactoryInterface $keyValueFactory,
    protected Env $env,
  ) {}

  /**
   * The overridden configuration name, or NULL off SearchStax.
   */
  public function name(): ?string {
    // 1.2.1: the Cloud IDE reads production through the stage server's
    // config, read-only (global.settings.php).
    if ($this->readsProd()) {
      return 'search_api.server.' . self::IDE_SERVER;
    }
    $server = $this->env->serverId();
    return str_starts_with($server, 'searchstax_') ? 'search_api.server.' . $server : NULL;
  }

  /**
   * The env's indexing token, or NULL when blank.
   */
  protected function token(): ?string {
    if ($this->token === FALSE) {
      try {
        $id = SuggestSettings::id('index_token', $this->readsProd() ? 'prod' : $this->env->suffix());
        $environment = Settings::get(KeyStore::SETTINGS_KEY, []);
        $value = is_array($environment) && is_string($environment[$id] ?? NULL) && trim($environment[$id]) !== ''
          ? $environment[$id]
          : $this->keyValueFactory->get(KeyStore::COLLECTION)->get($id);
        $this->token = is_string($value) && trim($value) !== '' ? trim($value) : NULL;
      }
      catch (\Throwable) {
        // Before install (no key/value table yet): no override.
        $this->token = NULL;
      }
    }
    return $this->token;
  }

  /**
   * {@inheritdoc}
   */
  public function loadOverrides($names) {
    $name = $this->name();
    if ($name === NULL || !in_array($name, $names, TRUE)) {
      return [];
    }
    $token = $this->token();
    if ($token === NULL) {
      return [];
    }
    return [$name => ['backend_config' => ['connector_config' => ['update_token' => $token]]]];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix() {
    return 'meck_search_suggest_index_' . ($this->env->isIde() ? 'ide' : $this->env->suffix());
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
    return new CacheableMetadata();
  }


  /**
   * TRUE when this request searches production read-only (1.3.0).
   *
   * The Cloud IDE always does; the D11 stage sites do until cutover
   * ($settings['meck_search_reads_prod'], global.settings.php).
   */
  protected function readsProd(): bool {
    return $this->env->isIde() || (bool) Settings::get('meck_search_reads_prod', FALSE);
  }

}
