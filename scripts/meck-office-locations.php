<?php

/**
 * @file
 * Fills this site's footer office block with its department's details.
 *
 * Usage:
 *   drush php:script scripts/meck-office-locations.php -- --dry-run
 *   drush php:script scripts/meck-office-locations.php
 *   drush cr
 *
 * Every Stage site was built with the same footer offices (the Government
 * Center and Human Resources) and no phone or email. This sets the Meck
 * office location block (Block layout > Footer about) to the site's own
 * office, hours, phone and email from scripts/data/meck-office-locations.yml
 * (the live site's footer, in AP style).
 *
 * - The site is the first part of the address (code-mecklenburgmeostage...
 *   is "code"); --site=code picks another entry.
 * - Only a block still showing the default offices with no phone and email
 *   is changed. A block an editor has changed is listed and left alone;
 *   --force changes it too.
 * - The heading, the labels and where the block sits are not changed.
 * - Safe to run again: a second run reports nothing to change.
 */

use Drupal\Core\Serialization\Yaml;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$force = in_array('--force', $args, TRUE);
$site = explode('-', \Drupal::request()->getHost())[0];
foreach ($args as $arg) {
  if (str_starts_with((string) $arg, '--site=')) {
    $site = substr((string) $arg, 7);
  }
}
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-office-locations.yml'));
$entry = $data['sites'][$site] ?? NULL;
if (!$entry) {
  echo "Nothing to do: no office details listed for \"$site\".\n";
  return;
}

$blocks = \Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['plugin' => 'meck_office_location']);
if (!$blocks) {
  echo "Stopped: $site has no Meck office location block placed (run drush updb first).\n";
  return;
}

$keys = ['label', 'address1', 'address2', 'city', 'state', 'zipcode', 'url'];
$empty = array_fill_keys($keys, '');
$office = array_map(static fn ($value): string => trim((string) $value), array_intersect_key($entry['office'] + $empty, $empty));
$office = array_merge($empty, $office);
// Offices every site started with: not an editor's work.
$defaults = [
  'charlotte-mecklenburg government center|600 e. fourth st.|',
  'human resources|judge clifton e. johnson building|700 e. fourth st., suite 220',
  'business office|charlotte-mecklenburg government center|600 e. fourth st.',
  'business office 1|charlotte-mecklenburg government center|600 e. fourth st.',
  'business office 2|charlotte-mecklenburg government center|600 e. fourth st.',
];
$fingerprint = static fn (array $location): string => mb_strtolower(implode('|', [
  trim((string) ($location['label'] ?? '')),
  trim((string) ($location['address1'] ?? '')),
  trim((string) ($location['address2'] ?? '')),
]));

$changed = 0;
foreach ($blocks as $block) {
  $settings = $block->get('settings');
  $new = $settings;
  $new['locations'] = [$office, $empty, $empty];
  $new['hours'] = (string) $entry['hours'];
  $new['phone'] = (string) $entry['phone'];
  $new['email'] = (string) $entry['email'];
  $name = $block->id() . ' (' . $block->getTheme() . ')';
  if ($new == $settings) {
    echo "  $name: already has the $site details.\n";
    continue;
  }
  $untouched = trim((string) ($settings['phone'] ?? '')) === '' && trim((string) ($settings['email'] ?? '')) === '';
  foreach ((array) ($settings['locations'] ?? []) as $location) {
    if (trim((string) ($location['address1'] ?? '')) !== '' && !in_array($fingerprint($location), $defaults, TRUE)) {
      $untouched = FALSE;
    }
  }
  if (!$untouched && !$force) {
    echo "  $name: left alone, an editor has changed it (--force to replace).\n";
    continue;
  }
  $line = implode(', ', array_filter([$office['label'], $office['address1'], $office['address2'], $office['city'] . ', ' . $office['state'] . ' ' . $office['zipcode']]));
  echo '  ' . $name . ': ' . ($dry ? 'would set' : 'set') . " $line | {$new['hours']} | " . ($new['phone'] ?: 'no phone') . ' | ' . ($new['email'] ?: 'no email') . "\n";
  if (!$dry) {
    $block->set('settings', $new);
    $block->save();
  }
  $changed++;
}
echo $changed ? ($dry ? "Dry run: $changed block(s) would change.\n" : "Done: $changed block(s) changed. Run drush cr.\n") : "Nothing to change.\n";
