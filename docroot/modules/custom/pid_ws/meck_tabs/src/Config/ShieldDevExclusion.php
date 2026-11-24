<?php

declare(strict_types=1);

namespace Drupal\meck_tabs\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;
use Drupal\meck_fontawesome\Config\ShieldDevExclusion as FontAwesomeShieldDevExclusion;

/**
 * On Acquia Dev only, lets anonymous visitors read the Meck Tabs feed (1.3.0).
 *
 * The same as meck_fontawesome's ShieldDevExclusion (Mike's lock Q9): Shield
 * puts HTTP auth in front of Dev, other sites read www's list from
 * /meck-tabs/allowed.json without any credential, so on Dev that one path is
 * appended to Shield's excluded paths (method 0 = exclude). Existing paths
 * are kept.
 *
 * Config overrides do not add up: for the same value the override with the
 * higher priority wins. This one runs before meck_fontawesome's (priority 6
 * against 5), so its value also keeps meck_fontawesome's feed path.
 *
 * A runtime override only: stored config, config export and import are
 * untouched. Nothing happens on Test, Prod, the IDE, outside Acquia, without
 * Shield, or when Shield is set to "include" paths.
 */
final class ShieldDevExclusion implements ConfigFactoryOverrideInterface {

  /**
   * The feed path that is excluded from Shield on Dev.
   */
  public const PATH = '/meck-tabs/allowed.json';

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
   * Shield's paths with both feeds added, or NULL when nothing is needed.
   *
   * @param array $shield
   *   Raw shield.settings values.
   */
  public static function mergePaths(array $shield): ?string {
    if ((int) ($shield['method'] ?? 0) !== 0) {
      return NULL;
    }
    $raw = (string) ($shield['paths'] ?? '');
    // meck_fontawesome's path first (its override loses to this one).
    $paths = class_exists(FontAwesomeShieldDevExclusion::class) ? (FontAwesomeShieldDevExclusion::mergePaths($shield) ?? $raw) : $raw;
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
    return $this->isDev() ? 'meck_tabs_shield_dev' : 'meck_tabs_shield_off';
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
