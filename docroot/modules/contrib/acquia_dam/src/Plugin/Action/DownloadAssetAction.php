<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Plugin\Action;

use Drupal\acquia_dam\AssetDownloader;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Action\ActionBase;
use Drupal\Core\Action\Attribute\Action;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;

/**
 * Downloads the latest finalized asset version of selected media items.
 *
 * @Action(
 *    id = "asset_download_action",
 *    label = @Translation("Download asset"),
 *    type = "media"
 *  )
 */
#[Action(
  id: "asset_download_action",
  label: new TranslatableMarkup("Download asset"),
  type: "media"
)]
class DownloadAssetAction extends ActionBase {

  /**
   * {@inheritDoc}
   */
  public function execute($media_item = NULL,?object $object = NULL) {
    if ($media_item instanceof MediaInterface
      && $media_item->getSource() instanceof Asset
      && !empty($media_item->getSource()->getConfiguration()['download_assets'])) {
      AssetDownloader::downloadForMedia($media_item, TRUE);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    assert($object instanceof MediaInterface);
    /** @var \Drupal\media\MediaInterface $object */
    $access = $object->status->access('edit', $account, TRUE)
      ->andIf($object->access('update', $account, TRUE))
      ->andIf(AccessResult::allowedIf(
        $object->getSource() instanceof Asset
        && !empty($object->getSource()->getConfiguration()['download_assets'])
      ));

    return $return_as_object ? $access : $access->isAllowed();
  }

}
