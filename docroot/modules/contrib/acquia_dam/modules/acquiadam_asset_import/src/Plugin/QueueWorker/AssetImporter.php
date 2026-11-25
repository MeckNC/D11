<?php

declare(strict_types=1);

namespace Drupal\acquiadam_asset_import\Plugin\QueueWorker;

use Drupal\acquia_dam\Plugin\QueueWorker\AssetQueueWorkerBase;
use Drupal\acquia_dam\Service\AssetMediaImportService;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Imports Acquia DAM assets.
 *
 * @QueueWorker (
 *   id = "acquia_dam_asset_import",
 *   title = @Translation("Acquia DAM Asset Importer"),
 *   cron = {"time" = 30}
 * )
 */
#[QueueWorker(
  id: "acquia_dam_asset_import",
  title: new TranslatableMarkup("Acquia DAM Asset Importer"),
  cron: ["time" => 30],
)]
class AssetImporter extends AssetQueueWorkerBase implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * The shared asset media import service.
   *
   * @var \Drupal\acquia_dam\Service\AssetMediaImportService
   */
  protected AssetMediaImportService $assetMediaImportService;

  /**
   * {@inheritdoc}
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\acquia_dam\Service\AssetMediaImportService $asset_media_import_service
   *   The shared asset media import service.
   */
  public function __construct(array $configuration, string $plugin_id, array $plugin_definition, AssetMediaImportService $asset_media_import_service) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->assetMediaImportService = $asset_media_import_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('acquia_dam.asset_media_import'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    // Skip if already imported (safety net for duplicate queue entries).
    if ($this->assetMediaImportService->isAlreadyImported($data['asset_uuid'])) {
      return;
    }

    $this->assetMediaImportService->createMediaEntity($data, (int) ($data['queuer_uid'] ?? 0));
  }

}
