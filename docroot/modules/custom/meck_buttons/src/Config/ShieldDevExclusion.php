<?php

declare(strict_types=1);

namespace Drupal\meck_buttons\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;
use Drupal\meck_fontawesome\Config\ShieldDevExclusion as FontAwesomeShieldDevExclusion;
use Drupal\meck_tabs\Config\ShieldDevExclusion as TabsShieldDevExclusion;

/**
 * On Acquia Dev only, lets anonymous visitors read the button styles feed.
 *
 * Part of the meck_fontawesome method (lock Q14): Shield puts HTTP auth in
 * front of Dev, other sites read www's styles from /meck-buttons/styles.json
 * without any credential, so on Dev that one path is appended to Shield's
 * excluded paths (method 0 = exclude). Existing paths are kept.
 *
 * Config overrides do not add up: for the same value the override with the
 * higher priority wins. This one runs first (priority 7; meck_tabs 6,
 * meck_fontawesome 5), so its value also keeps their feed paths.
 *
 * A runtime override only: stored config, config export and import are
 * untouched. Nothing happens on Test, Prod, the IDE, outside Acquia, without
 * Shield, or when Shield is set to "include" paths.
 */
final class ShieldDevExclusion implements ConfigFactoryOverrideInterface {

  /**
   * The feed path that is excluded from Shield on Dev.
   */
  public const PATH = '/meck-buttons/styles.json';

  /**
   * Acquia Dev environment names: "dev" (Cloud) and "01dev" (Site Factory).
   */
  public const DEV_PATTERN = '/^(\d{2})?dev$/';

  /**
   * The Acquia environment name (AH_SITE_ENVIRONMENT), or ''.
   */
  private string $environment;

  public function __construct(
    private readonly StorageInterface $storage,
    ?string $environment = NULL,
  ) {
    $this->environment = $environment ?? (string) (getenv('AH_SITE_ENVIRONMENT') ?: '');
  }

  /**
   * TRUE on an Acquia Dev environment.
   */
  public function isDev(): bool {
    return (bool) preg_match(self::DEV_PATTERN, strtolower(trim($this->environment)));
  }

  /**
   * {@inheritdoc}
   */
  public function loadOverrides($names) {
    if (!in_array('shield.settings', $names, TRUE) || !$this->isDev()) {
      return [];
    }
    $shield = $this->storage->read('shield.settings');
    if (!is_array($shield)) {
      return [];
    }
    $paths = self::mergePaths($shield);
    return $paths === NULL ? [] : ['shield.settings' => ['paths' => $paths]];
  }

  /**
   * Shield's paths with every Meck feed added, or NULL when nothing is needed.
   *
   * @param array $shield
   *   Raw shield.settings values.
   */
  public static function mergePaths(array $shield): ?string {
    if ((int) ($shield['method'] ?? 0) !== 0) {
      return NULL;
    }
    $raw = (string) ($shield['paths'] ?? '');
    // The other feeds first (their overrides lose to this one).
    $paths = $raw;
    if (class_exists(TabsShieldDevExclusion::class)) {
      $paths = TabsShieldDevExclusion::mergePaths($shield) ?? $raw;
    }
    elseif (class_exists(FontAwesomeShieldDevExclusion::class)) {
      $paths = FontAwesomeShieldDevExclusion::mergePaths($shield) ?? $raw;
    }
    $has = FALSE;
    foreach (preg_split('/\r\n|\r|\n/', $paths) as $line) {
      if (str_replace(' ', '', $line) === self::PATH) {
        $has = TRUE;
      }
    }
    if (!$has) {
      $separator = str_contains($paths, "\r\n") ? "\r\n" : "\n";
      $paths = trim($paths) === '' ? self::PATH : rtrim($paths, "\r\n") . $separator . self::PATH;
    }
    return $paths === $raw ? NULL : $paths;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix() {
    return $this->isDev() ? 'meck_buttons_shield_dev' : 'meck_buttons_shield_off';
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

}
