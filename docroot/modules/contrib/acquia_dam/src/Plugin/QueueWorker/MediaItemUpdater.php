<?php

namespace Drupal\acquia_dam\Plugin\QueueWorker;

use Drupal\acquia_dam\Service\AssetMediaSyncService;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Updates media items based on changes of their corresponding DAM assets.
 *
 * @QueueWorker (
 *   id = "acquia_dam_media_item_update",
 *   title = @Translation("Acquia DAM media item updater"),
 *   cron = {"time" = 30}
 * )
 */
#[QueueWorker(
  id: 'acquia_dam_media_item_update',
  title: new TranslatableMarkup('Acquia DAM media item updater'),
  cron: ['time' => 30],
)]
class MediaItemUpdater extends AssetQueueWorkerBase implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * Drupal logger channel service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $loggerChannel;

  /**
   * The asset media sync service.
   *
   * @var \Drupal\acquia_dam\Service\AssetMediaSyncService
   */
  protected $assetMediaSyncService;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    LoggerChannelInterface $loggerChannel,
    AssetMediaSyncService $assetMediaSyncService,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->loggerChannel         = $loggerChannel;
    $this->assetMediaSyncService = $assetMediaSyncService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('logger.factory')->get('acquia_dam.media_item_update'),
      $container->get('acquia_dam.asset_media_sync'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data): bool {
    if (empty($data['asset_id']) || empty($data['media_id'])) {
      return FALSE;
    }

    try {
      return $this->assetMediaSyncService->syncAsset(
        $data['asset_id'],
        $data['media_id'],
        $data['user_id'] ?? 0,
      );
    }
    catch (\Exception $exception) {
      $this->processException($exception);
    }
  }

}
