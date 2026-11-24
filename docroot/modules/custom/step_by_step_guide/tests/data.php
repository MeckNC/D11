<?php

/**
 * @file
 * Checks for 1.1.2 button color and online links. Run with drush php:script.
 */

use Drupal\step_by_step_guide\StepGuideData;
use Drupal\step_by_step_guide\StepGuideSpec;

/**
 * Reports one assertion and throws when it fails.
 */
function check($ok, $message) {
  if (!$ok) {
    throw new RuntimeException($message);
  }
  echo "PASS $message\n";
}

$teal = ['title' => 'A', 'button_color' => 'primary-color-teal'];
$purple = ['title' => 'B', 'button_color' => 'primary-color-purple'];
$empty = ['title' => 'C', 'button_color' => ''];
check(StepGuideData::deriveButtonColor([$teal, $teal, $purple]) === 'primary-color-teal', 'majority color wins');
check(StepGuideData::deriveButtonColor([$purple, $teal]) === 'primary-color-purple', 'a tie goes to the earlier step');
check(StepGuideData::deriveButtonColor([$empty, $empty]) === '', 'all theme color stays empty');
check(StepGuideData::deriveButtonColor([
  ['title' => 'Old', 'button_color' => 'primary-color-poppy-red'],
]) === 'primary-color-poppy-red-adjusted', 'plain poppy red becomes adjusted');

$migrated = StepGuideData::migrateButtonColor(['steps' => [$teal, $teal]]);
check($migrated['button_color'] === 'primary-color-teal', 'migrate fills a missing block color');
$kept = StepGuideData::migrateButtonColor(['button_color' => 'primary-color-purple', 'steps' => [$teal]]);
check($kept['button_color'] === 'primary-color-purple', 'an already-saved block color is kept');

$norm = StepGuideData::normalize([
  'steps' => [[
    'title' => 'Apply',
    'button_text' => 'Apply online',
    'button_url' => 'https://www.mecknc.gov/permits',
    'button_color' => 'primary-color-teal',
  ]],
]);
check($norm['button_color'] === 'primary-color-teal', 'normalize migrates the block color');
check(!array_key_exists('button_color', $norm['steps'][0]), 'normalized steps no longer store a color');

$err = StepGuideSpec::locationErrors([
  'location_type' => 'online',
  'online_text' => 'Permit portal',
  'online_url' => 'https://www.mecknc.gov/permits',
]);
check($err === [], 'https online link is accepted');
$err = StepGuideSpec::locationErrors([
  'location_type' => 'online',
  'online_text' => 'Portal',
  'online_url' => '/permits',
]);
check($err === [], 'local path online link is accepted');
$err = StepGuideSpec::locationErrors([
  'location_type' => 'online',
  'online_text' => 'Portal',
  'online_url' => 'javascript:alert(1)',
]);
check(isset($err['online_url']), 'unsafe online link is rejected');
$err = StepGuideSpec::locationErrors([
  'location_type' => 'online',
  'online_text' => 'Portal',
  'online_url' => '',
]);
check(isset($err['online_url']), 'empty online link is rejected when Online is chosen');

echo "ALL PASS\n";
