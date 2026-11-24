<?php

namespace Drupal\lb_plus;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\RemoveCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\CloseDialogCommand;
use Drupal\layout_builder\SectionStorageInterface;

/**
 * Provides AJAX responses to rebuild LB+.
 */
trait LbPlusRebuildTrait {

  /**
   * Rebuilds the layout and closes the dialog.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   * @param string|null $layoutBlockUuid
   *   The UUID of the layout block being edited (for nested layouts), or NULL
   *   for root level.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   An AJAX response to rebuild the layout and close the dialog.
   */
  protected function rebuildAndClose(SectionStorageInterface $section_storage, ?string $layoutBlockUuid = NULL): AjaxResponse {
    $response = $this->rebuildLayout($section_storage, $layoutBlockUuid);
    $response->addCommand(new CloseDialogCommand('.ui-dialog-content'));
    return $response;
  }

  /**
   * Rebuilds the layout.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   * @param string|null $layoutBlockUuid
   *   The UUID of the layout block being edited (for nested layouts), or NULL
   *   for root level.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   An AJAX response to rebuild the active layout.
   */
  protected function rebuildLayout(SectionStorageInterface $section_storage, ?string $layoutBlockUuid = NULL): AjaxResponse {
    $response = new AjaxResponse();
    $response->addCommand(new RemoveCommand('[data-drupal-messages]'));
    $layout = [
      '#type' => 'layout_builder_plus',
      '#section_storage' => $section_storage,
    ];
    $selector = '#layout-builder';
    if ($layoutBlockUuid) {
      $layout['#layout_block_uuid'] = $layoutBlockUuid;
      $selector = "[data-nested-storage-uuid='$layoutBlockUuid']";
    }
    $response->addCommand(new ReplaceCommand($selector, $layout));

    return $response;
  }

  /**
   * Refresh place block sidebar.
   *
   * The blocks listed in the place block sidebar can differ based on the entity
   * being edited e.g. when switching from editing the main entity to a nested
   * layout block.
   *
   * @param \Drupal\Core\Ajax\AjaxResponse $response
   *   The ajax response.
   */
  protected function updatePlaceBlockSidebar(AjaxResponse $response) {
    $panel = \Drupal::service('navigation_plus.ui')->buildSidebarPanel('place_block');
    $response->addCommand(new ReplaceCommand('#place_block', $panel));
  }

  /**
   * Rebuild a left-rail sidebar panel.
   *
   * @param \Drupal\Core\Ajax\AjaxResponse $response
   *   The ajax response.
   * @param string $sidebar_id
   *   The sidebar plugin id (== its DOM id) to rebuild.
   *
   * @return void
   */
  public function rebuildLeftSidebar(AjaxResponse $response, string $sidebar_id): void {
    $panel = \Drupal::service('navigation_plus.ui')->buildSidebarPanel($sidebar_id);
    $response->addCommand(new ReplaceCommand("#$sidebar_id", $panel));
  }


}
