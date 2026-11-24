<?php
// Align UUIDs of config created during install with the sync source, so the
// config import updates those items instead of deleting and recreating them.
$source = new \Drupal\Core\Config\FileStorage(getenv('CFG_SOURCE') ?: '/tmp/cfg-merged');
$active = \Drupal::service('config.storage');
$n = 0;
foreach ($source->listAll() as $name) {
  $want = $source->read($name);
  $have = $active->read($name);
  if (!$have || empty($want['uuid']) || empty($have['uuid']) || $want['uuid'] === $have['uuid']) continue;
  \Drupal::configFactory()->getEditable($name)->set('uuid', $want['uuid'])->save(TRUE);
  $n++;
}
echo "uuid-sync: aligned $n config items\n";
