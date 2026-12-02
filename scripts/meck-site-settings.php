<?php

/**
 * @file
 * Sets a department or program site's name and department (Meck Regions).
 *
 * Usage:
 *   drush php:script scripts/meck-site-settings.php -- --name="Public Health" --department="Public Health"
 *   drush php:script scripts/meck-site-settings.php -- --name="Historic Latta Place"
 *
 * --name        The site name (Basic site settings; system.site is not
 *               imported, so each site keeps its own).
 * --department  The department, by name, from the parent (County) site's
 *               Department list. Leave it out for a program site: no
 *               department is set, and the header shows the site name
 *               without the "Department" label (meck_uswds 1.0.79).
 *
 * Prints "SETTINGS ok" or "DEPT NOT FOUND: <the list>" (the name is still
 * set) so batch runs can report it.
 */

$args = (array) ($extra ?? []);
$name = $dept = NULL;
foreach ($args as $a) {
  if (str_starts_with($a, '--name=')) {
    $name = trim(substr($a, 7), " \"'");
  }
  elseif (str_starts_with($a, '--department=')) {
    $dept = trim(substr($a, 13), " \"'");
  }
}
$factory = \Drupal::configFactory();
if ($name) {
  $factory->getEditable('system.site')->set('name', $name)->save();
}
$status = 'ok';
if (\Drupal::hasService('meck_regions.site_department')) {
  $service = \Drupal::service('meck_regions.site_department');
  $value = '';
  if ($dept) {
    // The parent's list may be cached from before its terms were added.
    drupal_flush_all_caches();
    $options = array_map('strval', $service->options());
    $norm = static fn(string $s): string => strtolower(trim(preg_replace('/\s+/', ' ', str_replace('&', 'and', $s))));
    foreach ($options as $uuid => $label) {
      if ($norm($label) === $norm($dept)) {
        $value = (string) $uuid;
        break;
      }
    }
    if ($value === '') {
      $status = 'DEPT NOT FOUND: ' . $dept . ' (list: ' . implode(' | ', $options) . ')';
    }
  }
  if ($value !== '' || !$dept) {
    $factory->getEditable('meck_regions.settings')->set('site_department', $value)->save();
  }
}
drupal_flush_all_caches();
$current = \Drupal::hasService('meck_regions.site_department') ? \Drupal::service('meck_regions.site_department')->current() : NULL;
echo 'SETTINGS ', $status, ' | name: ', \Drupal::config('system.site')->get('name'), ' | department: ', $current['name'] ?? '(program site, none)', PHP_EOL;
