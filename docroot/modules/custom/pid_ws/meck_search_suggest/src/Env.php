<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest;

/**
 * The current environment: local, dev, stage or prod.
 *
 * Uses the same call as docroot/sites/settings/global.settings.php:
 * array_key_first(array_filter(EnvironmentDetector::getEnvironments())).
 * Anything that is not dev, stage or prod (local, the Acquia IDE, CI, ODE,
 * other Acquia envs, or no detector) counts as "local", and local reads the
 * _dev entries (lock D13). A prod value copied to dev by a database copy is
 * never read on dev, because every per-env entry has its own id.
 */
class Env {

  /**
   * The detector class global.settings.php uses.
   */
  public const DETECTOR = '\\Acquia\\Drupal\\RecommendedSettings\\Helpers\\EnvironmentDetector';

  /**
   * Store id suffix per environment.
   */
  public const SUFFIX = [
    'local' => 'dev',
    'dev' => 'dev',
    'stage' => 'stage',
    'prod' => 'prod',
  ];

  /**
   * Auto-suggest entries to read per environment (1.1.1).
   *
   * Auto-suggest has to ask the collection the site actually searches, or it
   * suggests nothing. Until cutover, local, the Acquia IDE and stage search
   * the production collection read-only (global.settings.php), so they read
   * the _prod auto-suggest endpoint and read-only token. Dev searches its own
   * app. Only the read-only auto-suggest entries follow this map: the tracking
   * key and the indexing token still use SUFFIX, so no other environment
   * sends analytics to, or can write to, the production collection. At
   * cutover, set 'stage' => 'stage' here when $meck_search_writable is set.
   */
  public const SEARCH_SUFFIX = [
    'local' => 'prod',
    'dev' => 'dev',
    'stage' => 'prod',
    'prod' => 'prod',
  ];

  /**
   * The env's search server (same list as global.settings.php).
   */
  public const SERVER = [
    'local' => 'local_solr_server',
    'dev' => 'searchstax_studio_dev_server',
    'stage' => 'searchstax_studio_stage_server',
    'prod' => 'searchstax_studio_prod_server',
  ];

  /**
   * Flood check per env (lock R5). Set an env to FALSE only if gate G5 shows
   * that every visitor reaches Drupal with the load balancer's address; the
   * route cache still limits upstream calls.
   */
  public const FLOOD = [
    'local' => TRUE,
    'dev' => TRUE,
    'stage' => TRUE,
    'prod' => TRUE,
  ];

  /**
   * Cached name for this request.
   */
  protected ?string $name = NULL;

  /**
   * The environment name: local, dev, stage or prod.
   */
  public function name(): string {
    if ($this->name !== NULL) {
      return $this->name;
    }
    $env = NULL;
    $class = self::DETECTOR;
    if (class_exists($class) && method_exists($class, 'getEnvironments')) {
      $env = array_key_first(array_filter((array) $class::getEnvironments()));
    }
    return $this->name = (is_string($env) && isset(self::SUFFIX[$env])) ? $env : 'local';
  }

  /**
   * TRUE on the Acquia Cloud IDE (1.2.1).
   *
   * The IDE searches the production collection read-only through the stage
   * server's config (global.settings.php), so it needs the Prod token.
   */
  public function isIde(): bool {
    $class = self::DETECTOR;
    return class_exists($class) && method_exists($class, 'isAhIdeEnv') && (bool) $class::isAhIdeEnv();
  }

  /**
   * The store id suffix for this environment (dev, stage or prod).
   */
  public function suffix(): string {
    return self::SUFFIX[$this->name()];
  }

  /**
   * The store id suffix of the auto-suggest entries this environment reads.
   */
  public function searchSuffix(): string {
    return self::SEARCH_SUFFIX[$this->name()];
  }

  /**
   * The search server id global.settings.php enables on this environment.
   */
  public function serverId(): string {
    return self::SERVER[$this->name()];
  }

  /**
   * TRUE when the suggest route applies flood control on this environment.
   */
  public function floodOn(): bool {
    return self::FLOOD[$this->name()];
  }

}
