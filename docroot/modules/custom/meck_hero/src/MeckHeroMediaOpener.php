<?php

declare(strict_types=1);

namespace Drupal\meck_hero;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Session\AccountInterface;
use Drupal\media_library\MediaLibraryOpenerInterface;
use Drupal\media_library\MediaLibraryState;

/**
 * Returns the photo picked in the Media Library to the hero block form.
 *
 * @see \Drupal\meck_hero\Element\MeckHeroMediaPicker
 */
final class MeckHeroMediaOpener implements MediaLibraryOpenerInterface {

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
        ->addCommand(new InvokeCommand('[data-mh-picker-value="' . $key . '"]', 'val', ['media:' . $id]))
        ->addCommand(new InvokeCommand('[data-mh-picker-update="' . $key . '"]', 'trigger', ['mousedown']));
    }
    // Core's Media Library closes its own dialog after this response.
    return $response;
  }

}
