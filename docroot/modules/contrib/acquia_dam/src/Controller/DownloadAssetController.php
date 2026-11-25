<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Controller;

use Drupal\acquia_dam\AssetDownloader;
use Drupal\acquia_dam\Enum\AssetStatus;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Controller\ControllerBase;
use Drupal\media\MediaInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Handles manually invoked asset downloads.
 *
 * Downloads the latest finalized version of the DAM asset associated with a
 * single media item. Only available for media types with "Download and Sync
 * Assets" enabled.
 */
class DownloadAssetController extends ControllerBase {

  /**
   * Downloads the latest finalized asset version for the media item.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media item whose DAM asset should be downloaded.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect response.
   */
  public function downloadAsset(MediaInterface $media): RedirectResponse {
    $media_item_name = $media->getName();
    $redirection_target = 'view.dam_content_overview.page_1';

    // Check if the media source is an Acquia DAM asset.
    if (!$media->getSource() instanceof Asset) {
      throw new NotFoundHttpException('Media is not an Acquia DAM asset.');
    }

    // Downloading is only supported when the media type is configured to
    // download and sync assets locally.
    if (empty($media->getSource()->getConfiguration()['download_assets'])) {
      $this->messenger()->addWarning($this->t('Downloading assets is not enabled for this media type.'));
      return $this->redirect($redirection_target);
    }

    // If the asset is deleted in Acquia DAM, we do not want to download it.
    if ($media->getSource()->getStatus($media) === AssetStatus::DELETED) {
      $this->messenger()->addWarning($this->t('The media item is associated with a deleted DAM asset. No download will be performed.'));
      return $this->redirect($redirection_target);
    }

    try {
      AssetDownloader::downloadForMedia($media, TRUE);
      $this->messenger()->addStatus($this->t('The latest asset version for %media_item_name has been downloaded.', [
        '%media_item_name' => $media_item_name,
      ]));
    }
    catch (\Exception $e) {
      $this->getLogger('acquia_dam')->error($e->getMessage());
      $this->messenger()->addError($this->t('An unexpected error occurred while downloading the asset for media item %media_item_name.', [
        '%media_item_name' => $media_item_name,
      ]));
    }

    return $this->redirect($redirection_target);
  }

}
