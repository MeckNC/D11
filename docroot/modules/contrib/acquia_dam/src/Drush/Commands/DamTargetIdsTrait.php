<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Drush\Commands;

/**
 * Shared handling of the --asset_id / --media_id Drush options.
 *
 * Provides parsing of the comma-separated option values and reporting of
 * targets that could not be resolved, so the download and update commands do
 * not duplicate this logic. Consuming classes must be Drush command classes
 * (providing io()) and use StringTranslationTrait (providing t()).
 */
trait DamTargetIdsTrait {

  /**
   * Parses the --asset_id / --media_id options into lists.
   *
   * @param array $options
   *   The command options array.
   *
   * @return array
   *   An array with keys:
   *   - asset_ids: string[] the parsed DAM asset IDs.
   *   - media_ids: string[] the parsed media IDs.
   *   - targeted: bool TRUE when either list is non-empty.
   */
  protected function parseTargetIds(array $options): array {
    $asset_ids = array_filter(array_map('trim', explode(',', (string) ($options['asset_id'] ?? ''))));
    $media_ids = array_filter(array_map('trim', explode(',', (string) ($options['media_id'] ?? ''))));

    return [
      'asset_ids' => array_values($asset_ids),
      'media_ids' => array_values($media_ids),
      'targeted' => (bool) ($asset_ids || $media_ids),
    ];
  }

  /**
   * Reports targets that could not be resolved as warnings.
   *
   * @param array $skipped
   *   The 'skipped' array returned by
   *   \Drupal\acquia_dam\AssetRepository::resolveMediaTargets().
   */
  protected function reportSkippedTargets(array $skipped): void {
    foreach ($skipped['invalid_media_ids'] ?? [] as $id) {
      $this->io()->warning((string) $this->t('Ignoring invalid media ID "@id".', ['@id' => $id]));
    }
    foreach ($skipped['not_found_media_ids'] ?? [] as $id) {
      $this->io()->warning((string) $this->t('Media ID @id was not found. Skipped.', ['@id' => $id]));
    }
    foreach ($skipped['wrong_bundle_media_ids'] ?? [] as $id) {
      $this->io()->warning((string) $this->t('Media ID @id is not an Acquia DAM asset of the requested media type. Skipped.', ['@id' => $id]));
    }
    foreach ($skipped['unmatched_asset_ids'] ?? [] as $id) {
      $this->io()->warning((string) $this->t('Asset ID @id has no matching media. Skipped.', ['@id' => $id]));
    }
  }

}
