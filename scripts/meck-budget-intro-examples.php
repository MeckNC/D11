<?php

/**
 * @file
 * Fills a budget year's Introduction with EXAMPLE text, to try the pages.
 *
 * Usage (from docroot/, or with the full path):
 *   drush php:script ../scripts/meck-budget-intro-examples.php
 *   drush php:script ../scripts/meck-budget-intro-examples.php -- --fy=2027 --published
 *   drush php:script ../scripts/meck-budget-intro-examples.php -- --clear.
 *
 * Options:
 *   --fy=         Fiscal year (default 2027). The year must exist.
 *   --published   Also write to a published year (otherwise only a draft).
 *   --replace     Overwrite sections that already have text.
 *   --clear       Remove the example text again (only text this script
 *                 wrote: every line starts "Example text").
 *
 * Every section gets a short summary, two fact chips, a body with two
 * Heading 3 sub-sections and an "In plain words" line, all starting
 * "Example text"; the Budget Roadmap gets six generic milestones. Nothing
 * comes from the budget PDF: OMB replaces all of it under Content > Budget
 * book > Text and workbooks > Introduction. Sections are left unchecked.
 */

use Drupal\meck_budget_book\Intro;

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

/** @var \Drupal\meck_budget_book\Store $store */
$store = \Drupal::service('meck_budget_book.store');
$year = $store->year($fy);
if (!$year) {
  echo "FY$fy does not exist. Start it in Content > Budget book first.\n";
  return;
}
if (($year['status'] ?? '') === 'published' && $opt('published') === NULL) {
  echo "FY$fy is published. Add --published to write example text to it.\n";
  return;
}

$mark = 'Example text';
$is_example = static fn(array $v): bool => str_starts_with((string) ($v['summary'] ?? ''), $mark);

if ($opt('clear') !== NULL) {
  $n = 0;
  foreach (array_keys(Intro::SECTIONS) as $s) {
    $k = Intro::textKey($s);
    if (isset($year['texts'][$k]) && $is_example((array) $year['texts'][$k])) {
      unset($year['texts'][$k]);
      $n++;
    }
  }
  $road = $year['texts']['chapter_process']['data']['entries'] ?? [];
  if ($road && str_starts_with((string) ($road[0]['title'] ?? ''), $mark)) {
    unset($year['texts']['chapter_process']);
    $n++;
  }
  $store->saveYear($year);
  echo "FY$fy: removed $n example sections.\n";
  return;
}

$replace = $opt('replace') !== NULL;
$written = 0;
foreach (array_keys(Intro::SECTIONS) as $i => $s) {
  $k = Intro::textKey($s);
  if (!$replace && Intro::filled($year, $s)) {
    echo '  ' . str_pad(Intro::title($year, $s), 48) . " has text (kept; --replace to overwrite)\n";
    continue;
  }
  $title = Intro::title(['fy' => $fy], $s);
  $year['texts'][$k] = [
    'summary' => "$mark for testing: a one or two sentence summary of the $title, written for residents.",
    'facts' => ["$mark fact " . ($i + 1), 'Example chip'],
    'body' => [
      'value' => "<p>$mark for testing. OMB replaces this with the $title for FY$fy, in plain words.</p>"
      . "<h3>$mark: first part</h3><p>$mark. A short paragraph.</p>"
      . "<h3>$mark: second part</h3><p>$mark. Another short paragraph.</p>",
      'format' => Intro::FORMAT,
    ],
    'plain' => "$mark: one sentence a resident would say about this.",
    'checked' => FALSE,
  ];
  echo '  ' . str_pad($title, 48) . " example text written\n";
  $written++;
}
if ($replace || !Intro::hasRoadmap($year)) {
  $entry = static fn(string $date, string $title) => [
    'date_label' => $date,
    'datetime' => '',
    'title' => "$mark: $title",
    'summary' => ['value' => "<p>$mark for testing.</p>", 'format' => NULL],
  ];
  $year['texts']['chapter_process'] = [
    'data' => [
      'entries' => [
        $entry('July', 'fiscal year begins'),
        $entry('Fall', 'Board retreat'),
        $entry('Winter', 'first public hearing'),
        $entry('Spring', 'departments send requests'),
        $entry('May', 'recommended budget'),
        $entry('June', 'budget adopted'),
      ],
    ],
  ];
  echo '  ' . str_pad('Budget Roadmap', 48) . " six example milestones written\n";
  $written++;
}
else {
  echo '  ' . str_pad('Budget Roadmap', 48) . " has milestones (kept; --replace to overwrite)\n";
}
$store->saveYear($year);
echo "FY$fy: $written written. See /budget" . (($year['status'] ?? '') === 'published' ? '' : "?fy=$fy&preview=1") . " (Introduction). Remove with --clear.\n";
