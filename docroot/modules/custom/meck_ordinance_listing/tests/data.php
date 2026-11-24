<?php

/**
 * @file
 * Heading mapping (1.0.5) and in-place results (1.0.6) checks.
 *
 * Run with drush php:script.
 */

use Drupal\meck_component_base\Heading;
use Drupal\meck_ordinance_listing\OrdinanceListingBuilder;

/**
 * Reports one assertion and throws when it fails.
 */
function check($ok, $message) {
  if (!$ok) {
    throw new RuntimeException($message);
  }
  echo "PASS $message\n";
}

$plain = OrdinanceListingBuilder::normalize([
  'heading' => 'Find an ordinance',
  'heading_level' => '2',
]);
check($plain['heading'] === 'Find an ordinance' && $plain['heading_level'] === '2', 'default title and H2 are kept');
check($plain['heading_display'] === '' && $plain['heading_none'] === FALSE, 'display stays same-as-level and No heading is off');
check(!array_key_exists('heading_hidden', $plain), 'normalized settings do not keep heading_hidden');

$legacy = OrdinanceListingBuilder::normalize([
  'heading' => 'HM-B meck_ordinance_listing',
  'heading_level' => '2',
  'heading_display' => '',
  'heading_highlight' => '',
  'heading_center' => FALSE,
  'heading_hidden' => TRUE,
]);
check($legacy['heading_display'] === Heading::HIDDEN, 'old hide-heading checkbox maps to Hidden display style');
check($legacy['heading_none'] === FALSE, 'old hide-heading checkbox does not become No heading');
check($legacy['heading'] === 'HM-B meck_ordinance_listing', 'hidden heading text is kept');

$legacy_with_style = OrdinanceListingBuilder::normalize([
  'heading' => 'Styled hidden',
  'heading_level' => '3',
  'heading_display' => '4',
  'heading_hidden' => TRUE,
]);
check($legacy_with_style['heading_display'] === Heading::HIDDEN, 'old checkbox wins over a saved display style');
check($legacy_with_style['heading_none'] === FALSE && $legacy_with_style['heading_level'] === '3', 'level is kept when forcing Hidden');

$none = OrdinanceListingBuilder::normalize([
  'heading' => 'Find an ordinance',
  'heading_none' => TRUE,
]);
check($none['heading_none'] === TRUE && $none['heading'] === 'Find an ordinance', 'No heading is stored and the title is kept');

$empty = OrdinanceListingBuilder::normalize([
  'heading' => '',
  'heading_none' => FALSE,
]);
check($empty['heading'] === '' && $empty['heading_none'] === FALSE, 'an empty title stays empty and is not No heading');

$missing = OrdinanceListingBuilder::normalize([]);
check($missing['heading'] === 'Find an ordinance', 'a missing title uses the default');

$hidden_style = OrdinanceListingBuilder::normalize([
  'heading' => 'Screen reader title',
  'heading_display' => 'hidden',
]);
check($hidden_style['heading_display'] === Heading::HIDDEN && $hidden_style['heading_none'] === FALSE, 'Hidden display style is kept');

$props = OrdinanceListingBuilder::headingProps($legacy);
check(str_contains($props['classes'], 'visually-hidden'), 'Hidden display adds visually-hidden');
check($props['text'] === 'HM-B meck_ordinance_listing', 'heading text is still passed for Hidden');

$none_props = OrdinanceListingBuilder::headingProps($none);
check($none_props['text'] === '', 'No heading prints no heading text');

// 1.0.6: in-place results markup and the no-JS fragment.
$builder = \Drupal::service('meck_ordinance_listing.builder');
$build = $builder->build(['heading' => 'Find an ordinance'], 'test-seed');
check(in_array('meck_ordinance_listing/listing', $build['#attached']['library'] ?? [], TRUE), 'the in-place results library is attached');
check(in_array('meck_component_base/heading', $build['#attached']['library'] ?? [], TRUE), 'the shared heading library is still attached');
$id = $build['#props']['id'];
check(str_ends_with($build['#props']['action'], '#' . $id . '-results'), 'the form lands on the results without JavaScript');
check(str_ends_with($build['#props']['clear_url'], '#' . $id . '-results'), 'Clear lands on the results without JavaScript');
$html = (string) \Drupal::service('renderer')->renderInIsolation($build);
check(str_contains($html, 'id="' . $id . '-results"') && str_contains($html, 'data-meck-ol-region'), 'the results region has the fragment id');
check(str_contains($html, 'data-meck-ol-body') && str_contains($html, 'data-meck-ol-count'), 'body and count hooks are printed');
check((bool) preg_match('/<p class="meck-ol__count"[^>]*aria-live="polite"/', $html), 'the count line is a polite live region');
check(substr_count($html, 'id="' . $id . '-results"') === 1, 'the results id is printed once');

echo "ALL checks PASS\n";
