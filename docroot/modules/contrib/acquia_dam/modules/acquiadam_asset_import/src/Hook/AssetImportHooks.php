<?php

namespace Drupal\acquiadam_asset_import\Hook;

use Drupal\acquiadam_asset_import\Services\AssetQueueService;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * System-level hook implementations for Acquia DAM Bulk Asset Import module.
 */
class AssetImportHooks {

  /**
   * Constructs an AssetImportHooks object.
   *
   * @param \Drupal\acquiadam_asset_import\Services\AssetQueueService $assetQueueService
   *   The asset queue service.
   */
  public function __construct(private readonly AssetQueueService $assetQueueService) {}

  /**
   * Implements hook_cron().
   *
   * Add assets to queue from Acquia DAM.
   */
  #[Hook('cron')]
  public function addAssetsToQueue(): void {
    $this->assetQueueService->addAssetsToQueue();
  }

}
