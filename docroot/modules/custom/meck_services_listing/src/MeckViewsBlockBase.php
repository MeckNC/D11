<?php

namespace Drupal\meck_services_listing;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\views\Element\View;
use Drupal\views\ViewExecutable;

abstract class MeckViewsBlockBase extends BlockBase {
  /**
   * Drupal\Core\Entity\EntityTypeManagerInterface definition.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  abstract public function build();

  protected function preprocessUUIDs(array $values, $separator = '+') {
    $result = 'all';

    if ($values) {
      $uuids = [];

      foreach ($values as $value) {
        $uuids[] = $value->uuid;
      }

      $result = implode($separator, $uuids);
    }

    return $result;
  }

  protected function buildViewRenderArray(ViewExecutable $view, $display_id, $args) {
    // We ask ViewExecutable::buildRenderable() to avoid creating a render cache
    // entry for the view output by passing FALSE, because we're going to cache
    // the whole block instead.
    if ($output = $view->buildRenderable($display_id, array_values($args), FALSE)) {
      // Block module expects to get a final render array, without another
      // top-level #pre_render callback. So, here we make sure that Views'
      // #pre_render callback has already been applied.
      $output = View::preRenderViewElement($output);

      // When view_build is empty, the actual render array output for this View
      // is going to be empty. In that case, return just #cache, so that the
      // render system knows the reasons (cache contexts & tags) why this Views
      // block is empty, and can cache it accordingly.
      if (empty($output['view_build'])) {
        $output = ['#cache' => $output['#cache']];
      }

      return $output;
    }

    return [];
  }


}
