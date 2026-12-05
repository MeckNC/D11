<?php

declare(strict_types=1);

namespace Drupal\meck_optimize;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;

/**
 * Feeds Acquia Optimize its settings from Meck keys and settings.
 *
 * The values come from the key store (the parent site's shared file,
 * secrets.settings.php or this site's Keys and settings page), so every site
 * has the same service account without anyone typing it in again, and a
 * value saved on one site's Acquia Optimize page cannot drift from it. A key
 * that is not set leaves the module's own setting alone.
 */
final class OptimizeConfigOverrides implements ConfigFactoryOverrideInterface {

  public const CONFIG = 'acquia_optimize.settings';

  /**
   * Store ids and the Acquia Optimize settings they fill.
   */
  public const MAP = [
    'meck_optimize.api_key' => 'api_key',
    'meck_optimize.api_url' => 'api_url',
    'meck_optimize.accessibility' => 'accessibility',
  ];

  /**
   * The WCAG level used when none is set anywhere.
   */
  public const DEFAULT_ACCESSIBILITY = 'WCAG21-AA';

  /**
   * TRUE while the key store is being read (no overrides inside it).
   */
  private bool $reading = FALSE;

  /**
   * {@inheritdoc}
   */
  public function loadOverrides($names): array {
    if (!in_array(self::CONFIG, $names, TRUE) || $this->reading || !\Drupal::hasService('meck_keys.store')) {
      return [];
    }
    $this->reading = TRUE;
    try {
      $values = self::values();
    }
    catch (\Throwable) {
      $values = [];
    }
    finally {
      $this->reading = FALSE;
    }
    return $values ? [self::CONFIG => $values] : [];
  }

  /**
   * The Acquia Optimize settings the key store sets, keyed by setting name.
   *
   * @return array<string, string>
   *   Only settings with a value.
   */
  public static function values(): array {
    $store = \Drupal::service('meck_keys.store');
    $out = [];
    foreach (self::MAP as $id => $setting) {
      $value = trim((string) $store->get($id));
      if ($value !== '') {
        $out[$setting] = $id === 'meck_optimize.api_url' ? rtrim($value, '/') : $value;
      }
    }
    if (isset($out['api_key']) && !isset($out['accessibility'])) {
      $out['accessibility'] = self::DEFAULT_ACCESSIBILITY;
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix(): string {
    return 'meck_optimize';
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
  public function getCacheableMetadata($name): CacheableMetadata {
    return new CacheableMetadata();
  }

}
