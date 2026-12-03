<?php

/**
 * @file
 * Historic property pages: Gradient Hero => the solid page title band.
 *
 * Usage (on the HLC site):
 *   drush php:script scripts/meck-historic-hero-to-title.php            (dry run)
 *   drush php:script scripts/meck-historic-hero-to-title.php -- --apply
 *
 * Removes the Meck Gradient Hero block from each Historic property page's
 * layout. The page then shows the solid title band like a regular page
 * (theme 1.0.81, Page title color 1.4.0: Light Orange Darker unless the
 * editor picks another color). Nothing else in the layout changes.
 *
 * Kept from the hero when the page has none of its own:
 * - its summary => the page's Summary (shown under the title in the band),
 * - its image => the page's Image (used by cards and the Explorer).
 *
 * Each changed page gets a new revision in the same moderation state; its
 * Layout Builder draft is cleared.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;

$apply = in_array('--apply', $extra ?? [], TRUE);
$storage = \Drupal::entityTypeManager()->getStorage('node');
$media = \Drupal::entityTypeManager()->getStorage('media');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'meck_historic_property')->execute();
$count = 0;
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
      continue;
    }
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $hero = NULL;
    foreach ($sections as $delta => $section) {
      foreach ($section->getComponents() as $uuid => $component) {
        if ($component->getPluginId() === 'meck_gradient_hero') {
          $hero ??= $component->get('configuration');
          $section->removeComponent($uuid);
        }
      }
      if ($hero !== NULL && !$section->getComponents()) {
        unset($sections[$delta]);
      }
    }
    if ($hero === NULL) {
      continue;
    }
    $notes = [];
    $summary = trim(strip_tags((string) ($hero['summary'] ?? '')));
    if ($summary !== '' && $node->hasField('field_summary') && $node->get('field_summary')->isEmpty()) {
      $node->set('field_summary', $summary);
      $notes[] = 'summary kept';
    }
    $media_uuid = (string) ($hero['media_uuid'] ?? '');
    if ($media_uuid !== '' && $node->hasField('field_image') && $node->get('field_image')->isEmpty()) {
      $found = $media->loadByProperties(['uuid' => $media_uuid]);
      if ($found) {
        $node->set('field_image', reset($found)->id());
        $notes[] = 'image kept';
      }
    }
    $count++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $node->label() . ($notes ? ' (' . implode(', ', $notes) . ')' : '') . "\n";
    if ($apply) {
      $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
      $node->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Gradient Hero replaced by the page title band.');
      $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
      if ($state) {
        $node->set('moderation_state', $state);
      }
      $node->save();
      foreach (['default', 'full'] as $mode) {
        foreach (['', '.' . $node->language()->getId()] as $lang) {
          $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
        }
      }
    }
  }
  $storage->resetCache($chunk);
}
echo "\n" . ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . "\n";
