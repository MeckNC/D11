<?php

/**
 * @file
 * Creates the default config of enabled modules that is missing.
 *
 * Usage:
 *   drush php:script scripts/meck-install-missing-config.php -- meck_park meck_property_page
 *   drush php:script scripts/meck-install-missing-config.php -- meck_park --dry-run
 *
 * Why: a config split can switch a module on during a config import (Parks'
 * site_parkandrec adds meck_park and meck_property_page). Drupal does not
 * install a module's own config/install files during an import, because the
 * import is expected to bring them, and the split's folder is empty. So the
 * module was on without its content type, fields and vocabularies (Parks on
 * Stage, Dec. 2026).
 *
 * For each named module that is enabled, every file in its config/install
 * whose name is not in the active config is created, in dependency order
 * (vocabularies and types before field storage, field storage before fields,
 * fields before displays). Nothing that exists is changed. Optional config
 * (config/optional) is created only when all its module dependencies are on.
 */

use Drupal\Core\Config\FileStorage;
use Drupal\Core\Config\InstallStorage;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$modules = array_values(array_filter($args, static fn($a) => !str_starts_with($a, '--')));
if (!$modules) {
  echo "Name the modules, for example: -- meck_park meck_property_page\n";
  return;
}

$handler = \Drupal::moduleHandler();
$list = \Drupal::service('extension.list.module');
$active = \Drupal::service('config.storage');
$manager = \Drupal::service('config.manager');
$enabled = array_keys($handler->getModuleList());
$wanted = [];

foreach ($modules as $module) {
  if (!$handler->moduleExists($module)) {
    echo "! $module is not enabled; skipped.\n";
    continue;
  }
  $path = $list->getPath($module);
  foreach ([InstallStorage::CONFIG_INSTALL_DIRECTORY => FALSE, InstallStorage::CONFIG_OPTIONAL_DIRECTORY => TRUE] as $dir => $optional) {
    if (!is_dir("$path/$dir")) {
      continue;
    }
    $storage = new FileStorage("$path/$dir");
    foreach ($storage->listAll() as $name) {
      if ($active->exists($name) || isset($wanted[$name])) {
        continue;
      }
      $data = $storage->read($name);
      if ($optional && array_diff($data['dependencies']['module'] ?? [], $enabled)) {
        continue;
      }
      $wanted[$name] = $data;
    }
  }
}

if (!$wanted) {
  echo "Nothing missing.\n";
  return;
}

// Dependency order within what is missing.
// An item is added only after everything it depends on (a PHP array keeps
// the order keys are first set in, so nothing is set before its turn).
$ordered = [];
$seen = [];
$visit = static function (string $name) use (&$visit, &$ordered, &$seen, $wanted): void {
  if (isset($seen[$name]) || !isset($wanted[$name])) {
    return;
  }
  $seen[$name] = TRUE;
  foreach ($wanted[$name]['dependencies']['config'] ?? [] as $dep) {
    $visit($dep);
  }
  $ordered[$name] = $wanted[$name];
};
foreach (array_keys($wanted) as $name) {
  $visit($name);
}

$made = 0;
foreach ($ordered as $name => $data) {
  echo ($dry ? '  would create ' : '  create ') . $name . "\n";
  if ($dry) {
    continue;
  }
  $type = $manager->getEntityTypeIdByName($name);
  try {
    if ($type) {
      $storage = \Drupal::entityTypeManager()->getStorage($type);
      $storage->createFromStorageRecord($data)->save();
    }
    else {
      \Drupal::configFactory()->getEditable($name)->setData($data)->save();
    }
    $made++;
  }
  catch (\Throwable $e) {
    echo "  ! $name: " . $e->getMessage() . "\n";
  }
}
echo $dry ? count($ordered) . " missing (dry run, nothing saved).\n" : "$made created.\n";
