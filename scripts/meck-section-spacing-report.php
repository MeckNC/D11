<?php

/**
 * @file
 * Lists saved sections with no space above and below. Changes nothing.
 *
 * Usage:
 *   drush php:script scripts/meck-section-spacing-report.php   (per site)
 *
 * For each Meck section whose outer spacing is None, one line:
 *   WOULD   would get Small outer space.
 *   REVIEW  full-width section without a hero: may run edge to edge.
 *   SKIP    hero, banner or header band; or already padded by its inner space.
 * AUTO is a section saved with no spacing value: it follows the default.
 * Empty sections are only counted. "newer draft" marks a page whose latest
 * revision is not the one reported. Default layouts are listed as DEFAULT.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\meck_layouts\Plugin\Layout\DatumSection;
use Drupal\meck_layouts\Plugin\Layout\MeckSection;

$site = (string) parse_url(\Drupal::request()->getSchemeAndHttpHost(), PHP_URL_HOST);
$site = explode('-mecklenburgmeo', $site)[0];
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
    }
    $storage->resetCache($chunk);
  }
}

foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
  if ($display->getThirdPartySetting('layout_builder', 'enabled')) {
    $report($display->getThirdPartySetting('layout_builder', 'sections') ?: [], $display->id(), FALSE);
  }
}

echo "SUMMARY | $site | $checked page(s) checked, $pages with WOULD";
foreach ($total as $group => $n) {
  echo " | $group $n";
}
echo "\n";
