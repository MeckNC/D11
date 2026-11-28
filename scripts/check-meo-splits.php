<?php

/**
 * @file
 * Shows which site split each MEO hostname gets, and its module list key.
 *
 * Usage: php scripts/check-meo-splits.php < domains.txt
 * (one hostname per line, for example from the Acquia domain list). Compare
 * with: python3 scripts/meck_modules.py HOSTNAME --explain
 */

// phpcs:disable DrupalPractice.CodeAnalysis.VariableAnalysis
$config = [];
require __DIR__ . '/../factory-hooks/post-settings-php/meo-splits.php';
while (($line = fgets(STDIN)) !== FALSE) {
  $host = trim($line);
  if ($host === '' || $host[0] === '#') {
    continue;
  }
  $key = meck_meo_site_key($host);
  printf("%-45s %-14s %s\n", $host, $key, meck_meo_site_split($key));
}
