<?php

declare(strict_types=1);

namespace Drupal\meck_fontawesome\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;

/**
 * On Acquia Dev only, lets anonymous visitors read the allowed-icon feed.
 *
 * Shield (drupal/shield 8.x-1.x) puts HTTP auth in front of Dev. Other sites
 * read www's list from /meck-fontawesome/allowed.json without any credential,
 * so on Dev that one path is added to Shield's excluded paths
 * (shield.settings: method 0 = exclude, paths = newline list). Existing paths
 * are kept as they are; the path is appended, never replacing them.
 *
 * It is a runtime override only: stored config, config export and config
 * import are untouched, and Shield's settings form never saves it. It does
 * nothing on Test, Prod, the IDE, outside Acquia, when Shield is not
 * installed, or when Shield is set to "include" paths (then only the listed
 * paths are shielded and the feed is not one of them).
 */
final class ShieldDevExclusion implements ConfigFactoryOverrideInterface {

  /**
   * The feed path that is excluded from Shield on Dev.
   */
  public const PATH = '/meck-fontawesome/allowed.json';

  /**
   * Acquia Dev environment names: "dev" (Cloud) and "01dev" (Site Factory).
   */
  public const DEV_PATTERN = '/^(\d{2})?dev$/';

  /**
   * The Acquia environment name (AH_SITE_ENVIRONMENT), or ''.
   */
  private string $environment;

  /**
   * Constructs the override.
   *
   * @param \Drupal\Core\Config\StorageInterface $storage
   *   The active config storage (read raw, so no override recursion).
   * @param string|null $environment
   *   The environment name; NULL reads AH_SITE_ENVIRONMENT.
   */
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
      // Shield is not installed: nothing to change.
      return [];
    }
    $paths = self::mergePaths($shield);
    return $paths === NULL ? [] : ['shield.settings' => ['paths' => $paths]];
  }

  /**
   * The Shield paths with the feed added, or NULL when no change is needed.
   *
   * @param array $shield
   *   Raw shield.settings values.
   */
  public static function mergePaths(array $shield): ?string {
    // 0 = exclude the listed paths. Only then does adding the path help.
    if ((int) ($shield['method'] ?? 0) !== 0) {
      return NULL;
    }
    $paths = (string) ($shield['paths'] ?? '');
    foreach (preg_split('/\r\n|\r|\n/', $paths) as $line) {
      if (str_replace(' ', '', $line) === self::PATH) {
        return NULL;
      }
    }
    if (trim($paths) === '') {
      return self::PATH;
    }
    // Keep the separator the site already uses (the form saves "\r\n").
    $separator = str_contains($paths, "\r\n") ? "\r\n" : "\n";
    return rtrim($paths, "\r\n") . $separator . self::PATH;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix() {
    return $this->isDev() ? 'meck_fa_shield_dev' : 'meck_fa_shield_off';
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
