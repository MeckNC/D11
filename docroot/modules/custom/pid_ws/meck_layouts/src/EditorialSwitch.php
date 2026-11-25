<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\node\Entity\NodeType;

/**
 * The one switch for putting the Meck types in the Editorial workflow.
 *
 * meck_layouts.settings:editorial_workflow (default TRUE since Mike's call, Nov 17 2026). Turn it off with:
 *   drush config:set meck_layouts.settings editorial_workflow 0 -y
 * and on again with 1. Saving the setting (outside a config import) or running
 * meck_layouts_update_10101() applies it:
 * - ON: each Meck type is added to workflows.workflow.editorial, and its form
 *   gets the same moderation_state / publish_state / unpublish_state widgets
 *   as the original type's form.
 * - OFF: the Meck types are removed from the workflow and those widgets are
 *   hidden again. Content already saved keeps its published status.
 * Nothing about the original types or their pages changes either way.
 */
final class EditorialSwitch {

  /**
   * Meck type => original type.
   */
  public const TYPES = [
    'meck_event' => 'event',
    'meck_facility' => 'facility',
    'meck_global' => 'global',
    'meck_news' => 'news',
    'meck_page' => 'page',
    'meck_service' => 'service',
  ];

  /**
   * Widgets that belong to the workflow.
   */
  public const WIDGETS = ['moderation_state', 'publish_state', 'unpublish_state'];

  /**
   * The workflow id.
   */
  public const WORKFLOW = 'editorial';

  /**
   * Applies the setting. Returns a short list of what changed.
   */
  public static function apply(?bool $on = NULL): array {
    $on ??= (bool) \Drupal::config('meck_layouts.settings')->get('editorial_workflow');
    $changed = [];
    if (!\Drupal::moduleHandler()->moduleExists('content_moderation')) {
      return $changed;
    }
    $workflow = \Drupal::entityTypeManager()->getStorage('workflow')->load(self::WORKFLOW);
    if (!$workflow) {
      return $changed;
    }
    $plugin = $workflow->getTypePlugin();
    $save = FALSE;
    foreach (self::TYPES as $meck => $orig) {
      if (!NodeType::load($meck)) {
        continue;
      }
      $in = $plugin->appliesToEntityTypeAndBundle('node', $meck);
      if ($on && !$in) {
        $plugin->addEntityTypeAndBundle('node', $meck);
        $save = TRUE;
        $changed[] = "workflow+$meck";
      }
      elseif (!$on && $in) {
        $plugin->removeEntityTypeAndBundle('node', $meck);
        $save = TRUE;
        $changed[] = "workflow-$meck";
      }
    }
    if ($save) {
      $workflow->save();
    }
    foreach (self::TYPES as $meck => $orig) {
      $form = EntityFormDisplay::load("node.$meck.default");
      if (!$form) {
        continue;
      }
      // The original type may be gone (for example Event once its content
      // has moved to Meck Event): copy the widgets from Basic page instead.
      $source = EntityFormDisplay::load("node.$orig.default") ?? EntityFormDisplay::load('node.page.default');
      $dirty = FALSE;
      foreach (self::WIDGETS as $name) {
        $component = $source ? $source->getComponent($name) : NULL;
        if ($on && $component && $form->getComponent($name) !== $component) {
          $form->setComponent($name, $component);
          $dirty = TRUE;
        }
        elseif (!$on && $form->getComponent($name)) {
          $form->removeComponent($name);
          $dirty = TRUE;
        }
      }
      if ($dirty) {
        $form->save();
        $changed[] = "form:$meck";
      }
    }
    return $changed;
  }

}
