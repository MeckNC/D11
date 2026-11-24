<?php

namespace Drupal\meck_search\Config;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryOverrideInterface;
use Drupal\Core\Config\StorageInterface;

/**
 * Overrides Search API index read_only based on the site's indexing setting.
 *
 * When 'enable_indexing' is FALSE in meck_search.site_settings, both the
 * content and services indexes are forced into read-only mode, preventing
 * this ACSF site from writing to the shared SearchStax index.
 */
class SearchIndexReadOnlyOverride implements ConfigFactoryOverrideInterface {

  /**
   * The config storage service.
   *
   * @var \Drupal\Core\Config\StorageInterface
   */
  protected StorageInterface $configStorage;

  public function __construct(StorageInterface $config_storage) {
    $this->configStorage = $config_storage;
  }
  /**
   * {@inheritdoc}
   */
  public function loadOverrides($names): array {
    $overrides = [];

    $indexConfigs = [
      'search_api.index.content',
      'search_api.index.services',
    ];

    $relevant = array_intersect($names, $indexConfigs);
    if (empty($relevant)) {
      return $overrides;
    }

    $siteSettings = $this->configStorage->read('meck_search.site_settings');
    $indexingEnabled = $siteSettings['enable_indexing'] ?? FALSE;

    if (!$indexingEnabled) {
      foreach ($relevant as $configName) {
        $overrides[$configName]['read_only'] = TRUE;
      }
    }
    return $overrides;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheSuffix(): string {
    return 'MeckSearchIndexReadOnly';
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata($name): CacheableMetadata {
    $metadata = new CacheableMetadata();
    $metadata->addCacheTags(['config:meck_search.site_settings']);
    return $metadata;
  }

  /**
   * {@inheritdoc}
   */
  public function createConfigObject($name, $collection = StorageInterface::DEFAULT_COLLECTION) {
    return NULL;
  }

}
