<?php

namespace Drupal\acquia_dam;

use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\MediaTypeInterface;

/**
 * Asset Download Service.
 *
 * Provides methods to download assets from Widen dam locally and verify counts.
 */
final class AssetDownloader {

  use StringTranslationTrait;

  /**
   * Downloads assets locally.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media bundle to download.
   * @param bool $redownload
   *   Whether to force redownload of assets.
   * @param int $limit
   *   Maximum number of assets to process. 0 means no limit.
   * @param int $offset
   *   Offset to start processing assets from.
   */
  public static function buildBatch(MediaTypeInterface $media_type, bool $redownload = FALSE, int $limit = 0, int $offset = 0): void {
    $page_size = 10;
    $asset_repository = \Drupal::service('acquia_dam.asset_repository');
    $total_media_items = $redownload ? $asset_repository->countTotalAssets($media_type->id()) : $asset_repository->countLocalAssets($media_type, FALSE);
    $start = $offset;
    $end = $limit > 0 ? min($offset + $limit, $total_media_items) : $total_media_items;
    if ($end <= $start) {
      return;
    }
    $processed_total = $end - $start;
    $batch_builder = new BatchBuilder();
    $batch_builder->setTitle(t('Downloading and syncing assets'))
      ->setInitMessage(t('Starting the download and sync process'))
      ->setErrorMessage(t('An error occurred during the download and sync process.'))
      ->setProgressMessage(t('Processed @current out of @total media items.'))
      ->setFinishCallback([self::class, 'finish']);

    $current_offset = $start;
    while ($current_offset < $end) {
      $fetch_limit = min($page_size, $end - $current_offset);
      $media_items = self::fetchLocalAssets($media_type, $fetch_limit, $current_offset, $redownload);
      if (empty($media_items)) {
        break;
      }
      foreach ($media_items as $media_item) {
        $batch_builder->addOperation(
          [self::class, 'process'],
          [$media_item, $processed_total, $redownload],
        );
      }
      $current_offset += $fetch_limit;
    }

    batch_set($batch_builder->toArray());
  }

  /**
   * Batch operation callback to process a media item.
   *
   * @param int $media_item
   *   An array of media items to process.
   * @param int $total_media_items
   *   The total number of media items.
   * @param bool $redownload
   *   Whether to force redownload of assets.
   * @param array $context
   *   The batch context array.
   */
  public static function process(int $media_item, int $total_media_items, bool $redownload, &$context): void {
    $storage = \Drupal::service('entity_type.manager')->getStorage('media');

    /** @var \Drupal\media\Entity\Media $media */
    $media = $storage->load($media_item);

    static $progress = 0;
    // Initialize sandbox values only during the first execution.
    if (!isset($context['sandbox']['progress'])) {
      $context['sandbox']['progress'] = $progress;
      $context['sandbox']['max'] = $total_media_items;
    }

    try {
      $asset_id = $media->getSource()->getMetadata($media, "asset_id");
      /** @var \Drupal\acquia_dam\Plugin\media\acquia_dam\MediaSourceTypeInterface $source */
      $source = $media->getSource();

      // Check if the asset is available in Acquia DAM.
      $status = $source->getMetadata($media, 'is_asset_available');
      $context['message'] = t('processing media item @id', [
        '@id' => $media->id(),
      ]);
      // If the asset is not available, we need to unpublish the media entity.
      if (!$status && $media->isPublished()) {
        // The asset is not available in Acquia DAM, unpublish in Drupal.
        $media->setUnpublished()->save();

        // Log the unpublish action.
        \Drupal::service('logger.channel.acquia_dam')->warning(
          'The asset %asset_id is not available in Acquia DAM. Unpublished the media entity: @mid.',
          [
            '%asset_id' => $asset_id,
            '@mid' => $media->id(),
          ]
        );
        return;
      }
      $client = \Drupal::service('acquia_dam.client.factory')->getSiteClient();
      $file = \Drupal::service('acquia_dam.asset_file_helper')->downloadFile($media, $media->getSource(), $client->getAsset($asset_id), $asset_id, $redownload);
      if ($file) {
        $media->set($source->getLocalFileAssetField(), ['target_id' => $file->id()]);
        $media->save();
      }
    }
    catch (\Exception $e) {
      \Drupal::service('logger.channel.acquia_dam')->error($e->getMessage());
      $context['message'] = t('An error occurred while processing media item @id: @message', [
        '@id' => $media->id(),
        '@message' => $e->getMessage(),
      ]);
      $context['results']['errors'][] = $e->getMessage();
    }

    $context['sandbox']['progress'] = ++$progress;

    // Update the progress message.
    $context['message'] = t('Processed @current out of @total media items.', [
      '@current' => $context['sandbox']['progress'],
      '@total' => $context['sandbox']['max'],
    ]);
  }

  /**
   * Batch finished callback.
   *
   * @param bool $success
   *   TRUE if the batch processing was successful, FALSE otherwise.
   * @param array $results
   *   An array of results from the batch processing.
   * @param array $operations
   *   An array of remaining operations, if any.
   */
  public static function finish(bool $success, array $results, array $operations): void {
    $messenger = \Drupal::service('messenger');
    if ($success) {
      $messenger->addMessage(t('All assets have been downloaded and synced successfully.'));
    }
    else {
      $messenger->addMessage(t('An error occurred during the download and sync process.'), 'error');
    }
  }

  /**
   * Fetch local assets that are missing.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media bundle to check.
   * @param int $limit
   *   The number of items to fetch.
   * @param int $offset
   *   The offset to start fetching from.
   * @param bool $redownload
   *   Whether to force redownload of assets.
   *
   * @return array
   *   An array of media IDs that need to be downloaded.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public static function fetchLocalAssets(MediaTypeInterface $media_type, int $limit, int $offset = 0, bool $redownload = FALSE): array {
    $query = \Drupal::service('entity_type.manager')
      ->getStorage('media')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition('bundle', $media_type->id())
      // Only published items.
      ->condition('status', 1);

    // When NOT redownloading, only fetch media items without local files.
    if (!$redownload) {
      $query->condition($media_type->getSource()->getLocalFileAssetField(), NULL, 'IS NULL');
    }

    $query->range($offset, $limit);

    return $query->execute();
  }

}
