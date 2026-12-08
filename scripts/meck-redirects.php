<?php

/**
 * @file
 * Adds the old addresses the live site redirects and this site does not.
 *
 * Usage:
 *   drush php:script scripts/meck-redirects.php -- --dry-run
 *   drush php:script scripts/meck-redirects.php
 *
 * The list is scripts/data/meck-redirects.yml: for this site, old address
 * => where it goes (a path here, or a full address on another county site).
 * The site is the first part of the address (code-mecklenburgmeostage... is
 * "code"); --site=code picks another entry.
 *
 * - An old address that already has a redirect, or is a page here, is left
 *   alone and listed.
 * - A redirect to a path here is only made when that page exists.
 * - Each is a permanent (301) redirect, editable under Configuration > URL
 *   redirects. Safe to run again: a second run adds nothing.
 */

use Drupal\Core\Serialization\Yaml;
use Drupal\redirect\Entity\Redirect;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$site = explode('-', \Drupal::request()->getHost())[0];
foreach ($args as $arg) {
  if (str_starts_with((string) $arg, '--site=')) {
    $site = substr((string) $arg, 7);
  }
}
if (!\Drupal::moduleHandler()->moduleExists('redirect')) {
  echo "Stopped: the Redirect module is not on.\n";
  return;
}
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-redirects.yml'));
$list = $data['sites'][$site] ?? [];
if (!$list) {
  echo "Nothing to do: no redirects listed for \"$site\".\n";
  return;
}

$db = \Drupal::database();
$aliases = \Drupal::service('path_alias.manager');
$validator = \Drupal::service('path.validator');
// A path here that is a page: an alias, or a route that answers.
$is_page = static function (string $path) use ($aliases, $validator, $db): bool {
  if ($aliases->getPathByAlias($path) !== $path) {
    return TRUE;
  }
  // Aliases match whatever the capital letters.
  if ($db->query('SELECT 1 FROM {path_alias} WHERE LOWER(alias) = :a AND status = 1', [':a' => mb_strtolower($path)])->fetchField()) {
    return TRUE;
  }
  $url = $validator->getUrlIfValidWithoutAccessCheck($path);
  return $url && $url->isRouted() && $url->getRouteName() !== 'system.404';
};

$added = 0;
foreach ($list as $from => $to) {
  $from = '/' . trim((string) $from, '/');
  $to = (string) $to;
  $source = ltrim($from, '/');
  if ($db->query('SELECT rid FROM {redirect} WHERE LOWER(redirect_source__path) = :s', [':s' => mb_strtolower($source)])->fetchField()) {
    echo "  has a redirect already: $from\n";
    continue;
  }
  if ($is_page($from)) {
    echo "  is a page here, left alone: $from\n";
    continue;
  }
  if (str_starts_with($to, '/')) {
    if ($to !== '/' && !$is_page($to)) {
      echo "  SKIPPED, no page here at $to: $from\n";
      continue;
    }
    $uri = 'internal:' . $to;
  }
  elseif (preg_match('~^https://[^\s]+$~', $to)) {
    $uri = $to;
  }
  else {
    echo "  SKIPPED, not an address: $from => $to\n";
    continue;
  }
  echo '  ' . ($dry ? 'would add' : 'added') . ": $from => $to\n";
  if (!$dry) {
    Redirect::create([
      'redirect_source' => $source,
      'redirect_redirect' => $uri,
      'language' => 'und',
      'status_code' => 301,
    ])->save();
  }
  $added++;
}
echo ($dry ? 'Dry run: ' : 'Done: ') . $added . ' redirect(s)' . ($dry ? ' would be added' : ' added') . ' of ' . count($list) . " listed.\n";
