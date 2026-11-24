<?php

/**
 * @file
 * Checks for the 1.0.16 intro flatten and heading container.
 *
 * Run with drush php:script.
 */

use Drupal\interactive_timeline\TimelineData;
use Drupal\interactive_timeline\TimelineRenderer;

/**
 * Reports one assertion and throws when it fails.
 */
function check($ok, $message) {
  if (!$ok) {
    throw new RuntimeException($message);
  }
  echo "PASS $message\n";
}

$stored = [
  'heading' => 'Example milestones',
  'heading_level' => '2',
  'heading_display' => '',
  'heading_highlight' => '',
  'heading_center' => FALSE,
  'heading_none' => FALSE,
  'intro' => [
    'value' => '<p>Sample dates for the how-to video.</p>',
    'format' => 'basic_html',
  ],
  'layout' => 'vertical',
  'background' => 'none',
  'collapse_more' => TRUE,
  'animate' => TRUE,
  'entries' => [
    [
      'date_label' => '2024',
      'title' => 'Test program starts',
      'summary' => ['value' => '<p>Opened.</p>', 'format' => 'basic_html'],
    ],
    [
      'date_label' => '2026',
      'title' => 'Test expansion',
      'summary' => ['value' => '<p>Opened more.</p>', 'format' => 'basic_html'],
    ],
  ],
];

$flat = TimelineData::flatten($stored);
check(isset($flat['intro']['value']) && str_contains($flat['intro']['value'], 'Sample dates'), 'stored formatted intro is kept by flatten()');
check(!isset($flat['value']), 'flatten() does not unpack intro value/format onto the root');

$norm = TimelineData::normalize($stored);
check($norm['intro']['value'] !== '' && str_contains($norm['intro']['value'], 'Sample dates for the how-to video.'), 'normalize() keeps a saved intro');
check($norm['heading'] === 'Example milestones', 'heading text is kept');

$grouped = [
  'intro' => [
    'heading' => 'Example milestones',
    'heading_level' => '2',
    'heading_display' => '',
    'heading_highlight' => '',
    'heading_center' => FALSE,
    'heading_none' => FALSE,
    'intro' => [
      'value' => '<p>From the form group.</p>',
      'format' => 'basic_html',
    ],
  ],
  'layout' => 'horizontal',
  'background' => 'none',
  'entries' => $stored['entries'],
];
$form = TimelineData::normalize($grouped);
check(str_contains($form['intro']['value'], 'From the form group.'), 'form group named intro still unpacks the intro field');
check($form['heading'] === 'Example milestones' && $form['layout'] === 'horizontal', 'heading and layout are read from the grouped form');

$build = TimelineRenderer::build($norm, 'test-116');
check(isset($build['#slots']['intro']), 'renderer adds the intro slot when intro text is saved');
$html = (string) \Drupal::service('renderer')->renderRoot($build);
check(str_contains($html, 'itl__intro') && str_contains($html, 'Sample dates for the how-to video.'), 'rendered markup includes the intro');
check(str_contains($html, 'itl__inner'), 'heading and entries are wrapped in itl__inner');
check(preg_match('/itl__inner[\s\S]*itl__heading[\s\S]*itl-v[\s\S]*<\/div>\s*<\/section>/', $html) === 1, 'heading and vertical entries are inside itl__inner');

$h = TimelineData::normalize(['layout' => 'horizontal'] + $stored);
$hbuild = TimelineRenderer::build($h, 'test-116-h');
$hhtml = (string) \Drupal::service('renderer')->renderRoot($hbuild);
check(str_contains($hhtml, 'itl__inner') && str_contains($hhtml, 'itl-h__slides'), 'horizontal layout also uses itl__inner');
check(str_contains($hhtml, 'Sample dates for the how-to video.'), 'intro also renders in the horizontal layout');

echo "ALL checks PASS\n";
