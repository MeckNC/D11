<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Traits;

/**
 * Places blocks on a Layout Builder page via lb_plus's real placement pipeline.
 *
 * Placing a block is a shared move across the page-builder behavior tests, so
 * this trait gathers it in lb_plus, the module that owns the placement pipeline.
 * It is meant for a WebDriverTestBase: the method relies on getSession() and
 * assertJsCondition() from the using class, and on a page already opened in Edit
 * Mode (so drupalSettings['LB+'] is published).
 */
trait PlaceBlockTrait {

  /**
   * Places a block on the current layout via lb_plus's real placement pipeline.
   *
   * Fires the exact AJAX the New Block drop handler issues, minus the native
   * HTML5 drag gesture that WebDriver cannot reliably synthesize. The block runs
   * the full server-side pipeline (section creation -> block content with
   * field_sample_value -> insert -> tempstore -> layout re-render). Only the
   * drag input is skipped; the behavior under test is not.
   *
   * With no $layout_block_uuid the block goes into a new root section (the
   * "blank page" destination). With one, the destination carries that UUID so
   * the placement controller resolves the layout block's own section list and
   * inserts the block inside it, which is how a block lands one level deep in a
   * nested layout. Both go through the same root storage endpoint; only the
   * destination differs, exactly as the drop handler builds it.
   *
   * @param string $plugin_id
   *   The block plugin id to place (e.g. 'inline_block:basic').
   * @param string|null $layout_block_uuid
   *   The UUID of the layout block to place inside, or NULL to place at the
   *   root.
   */
  protected function placeBlockViaTool(string $plugin_id, ?string $layout_block_uuid = NULL): void {
    $session = $this->getSession();
    $this->assertJsCondition("typeof drupalSettings !== 'undefined' && drupalSettings['LB+'] && !!drupalSettings['LB+'].sectionStorage", 20000);

    // A nested destination adds the layout block UUID; the empty-reference +
    // layout-block branch of the placement controller uses it to resolve the
    // layout block's own section list (DropZones / Dropzones::getOrCreateSection).
    $destination = "{ type: 'section', preceding_section: 'last' }";
    if ($layout_block_uuid !== NULL) {
      $destination = "{ type: 'section', preceding_section: 'last', layout_block_uuid: '$layout_block_uuid' }";
    }

    $script = <<<JS
(function () {
  var storage = drupalSettings['LB+'];
  var ajax = Drupal.NavigationPlus.ModePluginBase.ajax({
    url: '/lb-plus/place-block/' + storage.sectionStorageType + '/' + storage.sectionStorage,
    type: 'POST',
    dataType: 'text',
    submit: {
      place_block: {
        plugin_id: '$plugin_id',
        destination: $destination
      }
    }
  });
  ajax.execute();
})();
JS;
    $session->executeScript($script);
  }

}
