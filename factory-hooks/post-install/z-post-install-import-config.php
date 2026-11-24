<?php

/**
 * @file
 * Factory Hook: post-install.
 *
 * This imports configurations that are ignored but necessary during install.
 *
 * See https://devrygroup.atlassian.net/wiki/spaces/MT/pages/613843479/Config+Management for details.
 */

//// Acquia hosting site / environment names.
$site = getenv('AH_SITE_GROUP');
$env = getenv('AH_SITE_ENVIRONMENT');
$uri = FALSE;

global $_acsf_site_name;

// ACSF Database Role.
if (!empty($GLOBALS['gardens_site_settings']['conf']['acsf_db_name'])) {
  $db_role = $GLOBALS['gardens_site_settings']['conf']['acsf_db_name'];
}

$docroot = sprintf('/var/www/html/%s.%s/docroot', $site, $env);

// DRUSH executable.
$drush = sprintf('/var/www/html/%s.%s/vendor/bin/drush', $site, $env);

function error($message) {
  fwrite(STDERR, $message);
  exit(1);
}

fwrite(STDERR, sprintf("Running post-install config import on: site: %s; env: %s; db_role: %s; name: %s;\n", $site, $env, $db_role, $_acsf_site_name));

include_once $docroot . '/sites/g/sites.inc';
$sites_json = gardens_site_data_load_file();
if (!$sites_json) {
  error('The ACSF site registry could not be loaded from the server.');
}

foreach ($sites_json['sites'] as $site_domain => $site_info) {
  if ($site_info['conf']['acsf_db_name'] === $db_role && !empty($site_info['flags']['preferred_domain'])) {
    $uri = $site_domain;
    fwrite(STDERR, "Site domain: $uri;\n");
    break;
  }
}
if (!$uri) {
  error('Could not find the preferred domain that belongs to the site.');
}

// Run config imports multiple times to make sure all splits are accounted for.
for ($runs = 1; $runs < 3; $runs++) {
  $command = sprintf(
    '%s config-import -l %s -y  || %s config-import -l %s -y',
    escapeshellarg($drush),
    escapeshellarg($uri),
    escapeshellarg($drush),
    escapeshellarg($uri)
  );
  fwrite(STDERR, "Executing(run:$runs): $command;\n");
  exec($command, $output, $result);
  if ($result) {
    fwrite(STDERR, "Command execution returned status code: $result!\n");
    exit($result);
  }
}

///* Use these values for local testing:
//$docroot = sprintf('/var/www/html/%s.%s/docroot', $site, $env);
//$docroot = '/var/www/mecknc/docroot';
//$drush = $docroot . '/../vendor/bin/drush';
//$uri = 'mecknc.gov';
//*/

$command = sprintf(
  'echo %s | %s sqlc -l %s | tail -n 1',
  escapeshellarg('select data from config where name=\'core.extension\';'),
  escapeshellarg($drush),
  escapeshellarg($uri)
);

$result = 0;
$output = [];
fwrite(STDERR, "Executing: $command;\n");
exec($command, $output, $result);
if ($result) {
  fwrite(STDERR, "Command execution returned status code: $result!\n");
  exit($result);
}

$extension_config = unserialize($output[0]);
$installed_profile = $extension_config['profile'];

$partial_config_source = $docroot . '/profiles/custom/' . $installed_profile . '/config/post-install';
$command = sprintf(
  '%s config-import sync --partial --source=%s -l %s -y',
  escapeshellarg($drush),
  escapeshellarg($partial_config_source),
  escapeshellarg($uri)
);
fwrite(STDERR, "Executing: $command;\n");

$result = 0;
$output = [];
exec($command, $output, $result);
if ($result) {
  fwrite(STDERR, "Command execution returned status code: $result!\n");
  exit($result);
}
