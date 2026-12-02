<?php

/**
 * @file
 * Turns Card container sections into one-column sections.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-card-container-convert.php            (dry run)
 *   drush php:script scripts/meck-card-container-convert.php -- --apply
 *
 * A Card container is converted only when its cards row holds blocks that
 * lay out their own cards (Icon card, CTA cards, Image text card, Services
 * cards, ...) or nothing: those keep their grid in a one-column section.
 * The header, cards and footer blocks move to the one column in that
 * order; background and spacing are kept. A container whose cards row has
 * one-card blocks (which would stack) is listed and left alone.
 *
 * Node layouts get a new revision ("Card container retired"), in the same
 * moderation state. Default layouts of content types are only reported.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);

// Blocks that hold and arrange several cards on their own.
$multi = [
  'meck_icon_card', 'meck_cta', 'meck_image_text_card', 'meck_services_cards',
  'meck_historic_property_cards', 'meck_facility_cards', 'meck_commissioner_cards',
  'data_stat_cards',
];

/**
 * The one-column replacement for a Card container, or a reason it is kept.
 */
$convert = static function (Section $old) use ($multi): Section|string {
  $rows = ['row_one' => [], 'row_two' => [], 'row_three' => []];
  foreach ($old->getComponents() as $component) {
    $rows[$component->getRegion()][] = $component;
  }
  foreach ($rows['row_two'] as $component) {
    if (!in_array($component->getPluginId(), $multi, TRUE)) {
      return 'its cards row has one-card block ' . $component->getPluginId() . ' (cards would stack)';
    }
  }
  $settings = $old->getLayoutSettings();
  $new = new Section('meck_one_column', [
    'label' => (string) ($settings['label'] ?? ''),
    'bg_color' => (string) ($settings['bg_color'] ?? ''),
    'spacing_outer' => (string) ($settings['spacing_outer'] ?? 'sm'),
    'spacing_inner' => (string) ($settings['spacing_inner'] ?? 'remove'),
  ], [], $old->getThirdPartySettings('lb_plus') ? ['lb_plus' => $old->getThirdPartySettings('lb_plus')] : []);
  $weight = 0;
  foreach ($rows as $components) {
    usort($components, static fn($a, $b) => $a->getWeight() <=> $b->getWeight());
    foreach ($components as $component) {
      $copy = clone $component;
      $copy->setRegion('column_one');
      $copy->setWeight($weight++);
      $new->appendComponent($copy);
    }
  }
  return $new;
};

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$converted = $kept = 0;
$ids = $storage->getQuery()->accessCheck(FALSE)->exists(OverridesSectionStorage::FIELD_NAME)->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $changed = FALSE;
    $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id());
    foreach ($sections as $delta => $section) {
      if ($section->getLayoutId() !== 'meck_card_container') {
        continue;
      }
      $result = $convert($section);
      $where = 'node/' . $node->id() . " $alias section " . ($delta + 1);
      if (is_string($result)) {
        echo "KEPT      $where: $result\n";
        $kept++;
        continue;
      }
      echo ($apply ? 'CONVERTED ' : 'WOULD CONVERT ') . "$where (" . count($result->getComponents()) . " block(s) into one column)\n";
      $sections[$delta] = $result;
      $changed = TRUE;
      $converted++;
    }
    if ($changed && $apply) {
      $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
      $node->set(OverridesSectionStorage::FIELD_NAME, $sections);
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Card container retired: its blocks moved to a one-column section.');
      $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
      if ($state) {
        $node->set('moderation_state', $state);
      }
      $node->save();
    }
  }
  $storage->resetCache($chunk);
}

foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
  foreach ($display->getThirdPartySetting('layout_builder', 'sections') ?: [] as $delta => $section) {
    if ($section->getLayoutId() === 'meck_card_container') {
      echo 'DEFAULT   ' . $display->id() . ' section ' . ($delta + 1) . ": a default layout; change it in Manage display.\n";
    }
  }
}

echo "\n" . ($apply ? "Converted $converted" : "Would convert $converted") . " section(s); kept $kept." . ($apply ? '' : " Dry run: nothing saved. Add -- --apply to save.") . "\n";
