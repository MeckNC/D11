<?php

declare(strict_types=1);

namespace Drupal\document_list;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Session\AccountInterface;
use Drupal\media_library\MediaLibraryOpenerInterface;
use Drupal\media_library\MediaLibraryState;

/**
 * Returns the document picked in the Media Library to the block form.
 *
 * @see \Drupal\document_list\Element\DocumentListMediaPicker
 */
final class DocumentListMediaOpener implements MediaLibraryOpenerInterface {

  /**
   * {@inheritdoc}
   */
  public function checkAccess(MediaLibraryState $state, AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIfHasPermission($account, 'view media')->addCacheContexts(['url.query_args']);
  }

  /**
   * {@inheritdoc}
   */
  public function getSelectionResponse(MediaLibraryState $state, array $selected_ids): AjaxResponse {
    $key = preg_replace('/[^a-z0-9_-]/i', '', (string) ($state->getOpenerParameters()['widget'] ?? ''));
    $id = (int) end($selected_ids);
    $response = new AjaxResponse();
    if ($key !== '' && $id > 0) {
      $response
        ->addCommand(new InvokeCommand('[data-docl-picker-value="' . $key . '"]', 'val', ['media:' . $id]))
        ->addCommand(new InvokeCommand('[data-docl-picker-update="' . $key . '"]', 'trigger', ['mousedown']));
    }
    // Core's Media Library closes its own dialog after this response.
    return $response;
  }

}
