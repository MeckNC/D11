<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;
use Drupal\meck_buttons\Config\ShieldDevExclusion as ButtonsShieldDevExclusion;
use Drupal\meck_fontawesome\Config\ShieldDevExclusion as FontAwesomeShieldDevExclusion;
use Drupal\meck_tabs\Config\ShieldDevExclusion as TabsShieldDevExclusion;
use Drupal\meck_layouts\SpacingFeed;

/**
 * Excludes the spacing feed from Shield on Acquia Dev.
 */
final class ShieldDevExclusion implements ConfigFactoryOverrideInterface {

  /**
   * The feed path that is excluded from Shield on Dev.
   */
  public const PATH = SpacingFeed::PATH;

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
    if (class_exists(ButtonsShieldDevExclusion::class)) {
      $paths = ButtonsShieldDevExclusion::mergePaths($shield) ?? $raw;
    }
    elseif (class_exists(TabsShieldDevExclusion::class)) {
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
    return $this->isDev() ? 'meck_layouts_shield_dev' : 'meck_layouts_shield_off';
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
