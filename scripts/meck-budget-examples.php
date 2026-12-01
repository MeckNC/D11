<?php

/**
 * @file
 * Loads the EXAMPLE budget book workbooks for one fiscal year in one go.
 *
 * Usage (from docroot/, or with the full path):
 *   drush php:script ../scripts/meck-budget-examples.php
 *   drush php:script ../scripts/meck-budget-examples.php -- --fy=2026
 *   drush php:script ../scripts/meck-budget-examples.php -- --dry-run
 *   drush php:script ../scripts/meck-budget-examples.php -- --replace
 *
 * Options:
 *   --fy=       Fiscal year: 2027 (default) or 2026, the sets in
 *               meck_budget_book/examples.
 *   --dry-run   Check every file and report; save nothing.
 *   --replace   Re-import items that were already imported (otherwise they
 *               are left as they are).
 *
 * The same as the wizard, without 33 uploads: it starts the year as a
 * draft when it does not exist (stage Adopted; departments as the wizard's
 * Start step would copy them), then runs every workbook through the
 * module's own Importer, the checks the Import screen uses, and saves the
 * clean ones. Files with errors are listed and not saved. An agency file
 * whose agency name only resembles the department is skipped and listed
 * (the wizard asks a person to confirm those). Nothing is published: review
 * and publish the year in the wizard (Content > Budget book). The pages
 * show the module's "Example data for testing" notice.
 */

use Drupal\meck_budget_book\Importer;
use Drupal\meck_budget_book\Spec;

$args = $extra ?? [];
$opt = static function (string $name) use ($args): ?string {
  foreach ($args as $a) {
    if ($a === '--' . $name) {
      return '1';
    }
    if (str_starts_with($a, '--' . $name . '=')) {
      return substr($a, strlen($name) + 3);
    }
  }
  return NULL;
};
$fy = (int) ($opt('fy') ?? 2027);
$dry = $opt('dry-run') !== NULL;
$replace = $opt('replace') !== NULL;

$dir = \Drupal::service('extension.list.module')->getPath('meck_budget_book') . '/examples/FY' . $fy;
if (!is_dir($dir)) {
  echo "No example set for FY$fy ($dir).\n";
  return;
}

// Chapter item => file part.
$chapter_files = [
  'glance' => 'at-a-glance',
  'summaries' => 'budget-summaries',
  'revenue' => 'revenue-detail',
  'expenditure' => 'expenditure-detail',
  'cip' => 'capital-program',
  'appendix' => 'financial-appendices',
];

/** @var \Drupal\meck_budget_book\Store $store */
$store = \Drupal::service('meck_budget_book.store');
$year = $store->year($fy);
if (!$year) {
  // As the wizard's Start step: copy departments and page text of the newest
  // published year, else the default department list.
  $src = $store->newestPublished();
  $from = $src ? $store->year($src) : NULL;
  $texts = [];
  foreach (Spec::TEXT_PAGES as $p => $label) {
    $texts[$p] = ['text' => $from['texts'][$p]['text'] ?? '', 'checked' => FALSE];
  }
  $year = [
    'fy' => $fy,
    'stage' => 'Adopted',
    'status' => 'draft',
    'departments' => $from ? $from['departments'] : Spec::defaultDepartments(),
    'texts' => $texts,
    'source_fy' => $src,
  ];
  if ($dry) {
    echo "FY$fy does not exist yet: it would be started as a draft.\n";
  }
  else {
    $store->saveYear($year);
    echo "FY$fy started as a draft.\n";
    $year = $store->year($fy);
  }
}
elseif (($year['status'] ?? '') === 'published') {
  echo "FY$fy is already published. Not touching it.\n";
  return;
}

$importer = new Importer();
$index = $store->agencyIndex();
$counts = ['saved' => 0, 'kept' => 0, 'skipped' => 0, 'errors' => 0, 'missing' => 0];

foreach ($store->expected($year) as $item => $e) {
  $part = $e['wb'] === 'agency' ? 'agency-' . substr($item, 7) : ($chapter_files[$item] ?? $item);
  $file = "$dir/meckbb-$part-FY$fy-EXAMPLE.xlsx";
  $label = str_pad($e['name'], 44);
  if (!is_file($file)) {
    echo "  $label no example file\n";
    $counts['missing']++;
    continue;
  }
  if (!$replace && $store->get($fy, $item)) {
    echo "  $label already imported (kept; --replace to import again)\n";
    $counts['kept']++;
    continue;
  }
  $aliases = $e['wb'] === 'agency' ? ($index[substr($item, 7)]['names'] ?? []) : [];
  $res = $importer->run($file, $item, $fy, $e['wb'] === 'agency' ? $e['name'] : '', $aliases);
  if ($res['errors']) {
    echo "  $label ERRORS, not saved:\n";
    foreach ($res['errors'] as $err) {
      echo '      - ' . strip_tags((string) $err) . "\n";
    }
    $counts['errors']++;
    continue;
  }
  if (!empty($res['agency_check'])) {
    echo "  $label skipped: the file's agency \"{$res['agency_check']['file']}\" only resembles it; import it in the wizard to confirm\n";
    $counts['skipped']++;
    continue;
  }
  if ($dry) {
    echo "  $label OK (would be saved)\n";
    $counts['saved']++;
    continue;
  }
  $store->put($fy, $item, $res['data'], basename($file), 1);
  echo "  $label saved" . ($res['warnings'] ? ' (' . count($res['warnings']) . ' warnings)' : '') . "\n";
  $counts['saved']++;
}

printf("FY%d: %d %s, %d kept, %d skipped, %d with errors, %d without an example file.%s\n",
  $fy, $counts['saved'], $dry ? 'would be saved' : 'saved', $counts['kept'], $counts['skipped'], $counts['errors'], $counts['missing'],
  $dry ? ' Nothing was saved (dry run).' : ' Review and publish it in Content > Budget book.');
