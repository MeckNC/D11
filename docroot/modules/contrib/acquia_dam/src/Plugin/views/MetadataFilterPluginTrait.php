<?php

namespace Drupal\acquia_dam\Plugin\views;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Exception\DamClientException;
use Drupal\acquia_dam\Exception\DamConnectException;
use Drupal\acquia_dam\Exception\DamServerException;
use Drupal\Core\Cache\CacheBackendInterface;

/**
 * Provides trait for creating metadata filter from the DAM.
 */
trait MetadataFilterPluginTrait {

  /**
   * Get the client interface.
   *
   * @return \Drupal\acquia_dam\Client\AcquiaDamClient
   *   Connection object.
   */
  abstract public function getClient(): AcquiaDamClient;

  /**
   * Get the cache backend.
   *
   * @return \Drupal\Core\Cache\CacheBackendInterface
   *   The cache backend.
   */
  abstract protected function getCacheBackend(): CacheBackendInterface;

  /**
   * Adds display_key to the plugin's options.
   *
   * @param array $options
   *   The options.
   */
  protected function defineDisplayKeyOption(array &$options): void {
    $options['display_key'] = ['default' => ''];
  }

  /**
   * Fetches metadata fields from DAM with caching.
   *
   * @param string $field_types
   *   Comma-separated list of field types to filter.
   *
   * @return array
   *   Array of fields with display_key and display_name.
   */
  protected function getMetadataFields(string $field_types): array {
    // Static cache for multiple calls in same request.
    static $cached_fields = [];

    $cache_key = md5($field_types);
    if (isset($cached_fields[$cache_key])) {
      return $cached_fields[$cache_key];
    }

    // Persistent cache.
    $cid = 'acquia_dam:metadata_fields:' . $cache_key;
    $cache = $this->getCacheBackend();

    if ($cached = $cache->get($cid)) {
      $cached_fields[$cache_key] = $cached->data;
      return $cached->data;
    }

    // Fetch from DAM API.
    try {
      /** @var array<string, mixed> $list */
      $list = $this->getClient()->getDisplayKeysV1();

      // V1 returns all fields; filter client-side to match requested types.
      $allowed_types = array_map('trim', explode(',', $field_types));
      $filtered_fields = array_values(array_filter(
        $list['fields'] ?? [],
        fn($f) => in_array($f['field_type'] ?? '', $allowed_types, TRUE)
      ));

      // Cache for 24 hours.
      $cache->set($cid, $filtered_fields, time() + 86400, ['acquia_dam:metadata']);

      $cached_fields[$cache_key] = $filtered_fields;
      return $filtered_fields;
    }
    catch (DamClientException | DamServerException | DamConnectException $e) {
      $this->messenger()->addError($e->getMessage());
      return [];
    }
  }

  /**
   * Fetches the appropriate display key from the DAM creates the option.
   *
   * @param array $form
   *   Option form.
   * @param string $field_types
   *   Type of the field on which the display key will be fetched.
   * @param string $display_key
   *   Display key option's default value.
   */
  protected function buildDisplayKeyOption(array &$form, string $field_types, string $display_key = '') {
    $fields = $this->getMetadataFields($field_types);

    if (empty($fields)) {
      $display_key_options = [];
    }
    else {
      $display_keys = array_column($fields, 'display_key');
      $display_names = array_column($fields, 'display_name');
      $display_key_options = array_combine($display_keys, $display_names);
    }

    $form['display_key'] = [
      '#type' => 'select',
      '#title' => $this->t('Display Keys'),
      '#description' => $this->t('Available display keys from the metadata'),
      '#options' => $display_key_options,
      '#default_value' => $display_key,
      '#required' => TRUE,
    ];
  }

}
