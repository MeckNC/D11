<?php

require __DIR__ . '/../../acsf-helpers.php';

// Ensure we have the credentials to make the request.
if (!isset($_SERVER['ACSF_API_USERNAME'])) {
  throw new \Exception('You must set the ACSF_API_USERNAME environment variable.');
}
if (!isset($_SERVER['ACSF_API_KEY'])) {
  throw new \Exception('You must set the ACSF_API_KEY environment variable.');
}

if (empty($argv[1])) {
  throw new \Exception('You must pass a list of sites to deploy, e.g. php sync-db-and-files.php county,hub,template,bocc,pi,mgr.');
}

stage_lower_environment('test', $argv[1]);
