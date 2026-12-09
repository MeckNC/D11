<?php

/**
 * @file
 * Historic property pages: "Property Quick Links" becomes "Property Overview".
 *
 * Run on the Historic Landmarks (HLC) site:
 *   drush php:script scripts/meck-historic-overview-heading.php
 *   drush php:script scripts/meck-historic-overview-heading.php -- --apply
 * Without --apply it only lists what it would change.
 * Add --undo to put "Property Quick Links" back:
 *   drush php:script scripts/meck-historic-overview-heading.php -- --undo --apply
 *
 * Natascha, Dec. 9, 2026: the heading above the address, summary and link
 * buttons of every Meck Historic Property page said "Property Quick Links".
 * It is a heading in a Meck Text block of the page's own layout, so each
 * page is changed. Only the heading's words change; its level, classes and
 * place stay. A page without that heading is listed. Pages already changed
 * are left alone, so the script can be run again. Each changed page gets a
 * new revision in the same moderation state; its Layout Builder draft is
 * cleared.
 *
 * Later on Dec. 9 Natascha decided to keep "Property Quick Links". The
 * rename had reached 172 of the 386 pages on Stage; --undo puts those back.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;

$apply = in_array('--apply', $extra ?? [], TRUE);
$undo = in_array('--undo', $extra ?? [], TRUE);
$old_text = $undo ? 'Property Overview' : 'Property Quick Links';
$new_text = $undo ? 'Property Quick Links' : 'Property Overview';

$storage = \Drupal::entityTypeManager()->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$plain = static fn(string $html): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));

$ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'meck_historic_property')->sort('nid')->execute();
$count = 0;
$already = 0;
$listed = [];
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $where = 'node/' . $node->id() . ' ' . $node->toUrl()->toString();
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME) || !($sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections())) {
      $listed[] = "NO LAYOUT OF ITS OWN $where";
      continue;
    }
    $changed = 0;
    $has_new = FALSE;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() !== 'meck_text') {
          continue;
        }
        $conf = $component->get('configuration');
        $html = (string) ($conf['data']['text']['value'] ?? '');
        if ($html === '') {
          continue;
        }
        // Only a heading whose whole text is the old words; its tags and
        // any markup around the words stay.
        $out = preg_replace_callback('~(<(h[1-6])\b[^>]*>)(.*?)(</\2>)~is', static function (array $m) use ($plain, $old_text, $new_text, &$changed, &$has_new): string {
          $words = $plain($m[3]);
          if (strcasecmp($words, $new_text) === 0) {
            $has_new = TRUE;
          }
          if (strcasecmp($words, $old_text) !== 0) {
            return $m[0];
          }
          $changed++;
          $inner = str_ireplace($old_text, $new_text, $m[3], $n);
          return $m[1] . ($n ? $inner : $new_text) . $m[4];
        }, $html);
        if ($out !== NULL && $out !== $html) {
          $conf['data']['text']['value'] = $out;
          $component->setConfiguration($conf);
        }
      }
    }
    if (!$changed) {
      if ($has_new) {
        $already++;
      }
      else {
        $listed[] = "NO \"$old_text\" HEADING $where";
      }
      continue;
    }
    $count++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . $where . "\n";
    if (!$apply) {
      continue;
    }
    $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
    $node->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('"' . $old_text . '" heading renamed "' . $new_text . '".');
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
  $storage->resetCache($chunk);
}
if ($listed) {
  echo "\nTo look at by hand:\n" . implode("\n", $listed) . "\n";
}
echo "\n" . count($ids) . " page(s) read. Already \"$new_text\": $already.\n";
echo ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . "\n";
