<?php

/**
 * @file
 * Lists saved sections with no space above and below; --apply sets them to
 * Medium. Without a flag it changes nothing.
 *
 * Usage:
 *   drush php:script scripts/meck-section-spacing-report.php               (per site, report)
 *   drush php:script scripts/meck-section-spacing-report.php -- --apply
 *   drush php:script scripts/meck-section-spacing-report.php -- --undo
 *
 * --apply changes only the WOULD sections of pages, in the published version
 * and in a newer draft, in place. Default layouts are only reported. The
 * sections changed are kept in the "meck_layouts.spacing_none_to_medium"
 * key-value collection; --undo sets those still at Medium back to None.
 *
 * For each Meck section whose outer spacing is None, one line:
 *   WOULD   would get Medium outer space.
 *   REVIEW  full-width section without a hero: may run edge to edge.
 *   SKIP    hero, banner or header band; or already padded by its inner space.
 * AUTO is a section saved with no spacing value: it follows the default.
 * Empty sections are only counted. "newer draft" marks a page whose latest
 * revision is not the one reported. Default layouts are listed as DEFAULT.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\meck_layouts\DatumSectionSettings;
use Drupal\meck_layouts\Plugin\Layout\DatumSection;
use Drupal\meck_layouts\Plugin\Layout\MeckSection;

$site = (string) parse_url(\Drupal::request()->getSchemeAndHttpHost(), PHP_URL_HOST);
$site = explode('-mecklenburgmeo', $site)[0];
$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);
$undo = in_array('--undo', $args, TRUE);
if (array_diff($args, ['--apply', '--undo']) || ($apply && $undo)) {
  throw new \InvalidArgumentException('Use --apply or --undo, or no flag for a report.');
}
$record = \Drupal::keyValue('meck_layouts.spacing_none_to_medium');
$total = array_fill_keys(['WOULD', 'REVIEW', 'SKIP', 'AUTO', 'EMPTY', 'SPACED', 'OTHER', 'ERROR'], 0);

/**
 * The result for one section: [group, reason].
 */
$classify = static function (Section $section): array {
  $layout = $section->getLayout();
  if (!$layout instanceof MeckSection) {
    return ['OTHER', ''];
  }
  $ids = array_map(static fn($c): string => $c->getPluginId(), array_values($section->getComponents()));
  if (!$layout instanceof DatumSection && !isset($section->getLayoutSettings()['spacing_outer'])) {
    return ['AUTO', implode(', ', $ids)];
  }
  $s = $layout->settings();
  if ($s['spacing_outer'] !== 'remove') {
    return ['SPACED', ''];
  }
  if (!$ids) {
    return ['EMPTY', ''];
  }
  $list = implode(', ', array_unique($ids));
  foreach ($ids as $id) {
    if (preg_match('/hero|banner|(news|event|person|property)_header/', $id)) {
      return ['SKIP', 'hero or banner: ' . $list];
    }
  }
  // Inner space only shows on a section with a background.
  if ($s['bg_color'] !== '' && $s['spacing_inner'] !== 'remove') {
    return ['SKIP', 'has inner space: ' . $list];
  }
  if (in_array($section->getLayoutId(), ['meck_full_width', 'datum_section:full-width'], TRUE)) {
    return ['REVIEW', 'full width: ' . $list];
  }
  return ['WOULD', $list];
};

$report = static function (array $sections, string $where, bool $count = TRUE) use ($classify, &$total, $site): bool {
  $would = FALSE;
  foreach ($sections as $delta => $section) {
    try {
      [$group, $why] = $classify($section);
    }
    catch (\Throwable $e) {
      [$group, $why] = ['ERROR', $e->getMessage()];
    }
    if ($count) {
      $total[$group]++;
    }
    $would = $would || $group === 'WOULD';
    if (!in_array($group, ['SPACED', 'EMPTY', 'OTHER'], TRUE)) {
      echo implode(' | ', [$count ? $group : "DEFAULT $group", $site, $where, 'section ' . ($delta + 1), $why]), "\n";
    }
  }
  return $would;
};

$etm = \Drupal::entityTypeManager();

/**
 * Sets a section's outer spacing (Meck or stored Datum settings).
 */
$set = static function (Section $section, string $size): void {
  $layout = $section->getLayout();
  $settings = $section->getLayoutSettings();
  $section->setLayoutSettings($layout instanceof DatumSection
    ? DatumSectionSettings::update($settings, ['spacing_outer' => $size], $layout->settings())
    : ['spacing_outer' => $size] + $settings);
};

/**
 * A section's blocks, to recognize it again in --undo.
 */
$key = static function (Section $section): string {
  $uuids = array_keys($section->getComponents());
  sort($uuids);
  return implode(',', $uuids);
};

/**
 * Saves changed sections in the same revision, without new history.
 */
$save = static function ($node, array $sections): void {
  $node->set(OverridesSectionStorage::FIELD_NAME, $sections);
  $node->setNewRevision(FALSE);
  $node->setSyncing(TRUE);
  $node->save();
};

if ($undo) {
  $n = 0;
  foreach ($record->getAll() as $revision_id => $keys) {
    $node = $etm->getStorage('node')->loadRevision($revision_id);
    if (!$node) {
      continue;
    }
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $hit = 0;
    foreach ($sections as $section) {
      if (in_array($key($section), $keys, TRUE) && $section->getLayout() instanceof MeckSection && $section->getLayout()->settings()['spacing_outer'] === 'md') {
        $set($section, 'remove');
        $hit++;
      }
    }
    if ($hit) {
      $save($node, $sections);
      $n += $hit;
    }
    $record->delete($revision_id);
  }
  echo "UNDONE | $site | $n section(s) set back to None\n";
  return;
}

$changed = 0;
$drafts = 0;
$pages = 0;
$checked = 0;
$field = OverridesSectionStorage::FIELD_NAME;
if (isset(\Drupal::service('entity_field.manager')->getFieldStorageDefinitions('node')[$field])) {
  $storage = $etm->getStorage('node');
  $ids = $storage->getQuery()->accessCheck(FALSE)->exists($field)->execute();
  foreach (array_chunk($ids, 50) as $chunk) {
    foreach ($storage->loadMultiple($chunk) as $node) {
      if (!$node->hasField($field)) {
        continue;
      }
      $checked++;
      $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id());
      $notes = $node->isPublished() ? '' : ', unpublished';
      if ((int) $storage->getLatestRevisionId($node->id()) !== (int) $node->getRevisionId()) {
        $notes .= ', newer draft';
      }
      $pages += (int) $report($node->get($field)->getSections(), "node/{$node->id()} $alias ({$node->bundle()}$notes)");
      if (!$apply) {
        continue;
      }
      $revisions = [$node];
      $latest = (int) $storage->getLatestRevisionId($node->id());
      if ($latest !== (int) $node->getRevisionId()) {
        $revisions[] = $storage->loadRevision($latest);
      }
      foreach (array_filter($revisions) as $i => $revision) {
        $sections = $revision->get($field)->getSections();
        $keys = [];
        foreach ($sections as $section) {
          if ($classify($section)[0] === 'WOULD') {
            $keys[] = $key($section);
            $set($section, 'md');
          }
        }
        if ($keys) {
          // Recorded first, so a run that stops halfway can be undone.
          $id = (string) $revision->getRevisionId();
          $record->set($id, array_values(array_unique(array_merge($record->get($id, []), $keys))));
          $save($revision, $sections);
          $i ? $drafts += count($keys) : $changed += count($keys);
        }
      }
    }
    $storage->resetCache($chunk);
  }
}

foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
  if ($display->getThirdPartySetting('layout_builder', 'enabled')) {
    $report($display->getThirdPartySetting('layout_builder', 'sections') ?: [], $display->id(), FALSE);
  }
}

if ($apply) {
  echo "APPLIED | $site | $changed section(s) set to Medium, plus $drafts in newer drafts\n";
}
echo "SUMMARY | $site | $checked page(s) checked, $pages with WOULD";
foreach ($total as $group => $n) {
  echo " | $group $n";
}
echo "\n";
