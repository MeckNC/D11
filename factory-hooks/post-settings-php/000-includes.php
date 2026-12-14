<?php

/**
 * @file
 * ACSF post-settings-php hook.
 *
 * @see https://docs.acquia.com/site-factory/extend/hooks/settings-php/
 *
 * phpcs:disable DrupalPractice.CodeAnalysis.VariableAnalysis
 */

use Acquia\Drupal\RecommendedSettings\Helpers\EnvironmentDetector;

// Do NOT let BLT override what the default config directory is.
$blt_override_config_directories = FALSE;

// Set config directories to default location.
$config_directories['vcs'] = '../config/default';
$config_directories['sync'] = '../config/default';
$settings['config_sync_directory'] = '../config/default';

// If the site profile name isn't set, try getting it from Drupal.
// Note: these lines are to avoid an issue with site creation.
if (empty($_acsf_site_profile_name)) {
  try {
    $_acsf_site_profile_name = \Drupal::installProfile();
  } catch (\Exception $e) {
    $_acsf_site_profile_name = 'mecklenburg';
  }
}

// Temporary workaround to override the default MySQL wait_timeout setting.
$databases['default']['default']['init_commands'] = array(
  'wait_timeout' => "SET SESSION wait_timeout=3600",
);

if (function_exists('acquia_hosting_db_choose_active')) {
  acquia_hosting_db_choose_active($conf['acquia_hosting_site_info']['db'], 'default', $databases, $conf);
}

// READ COMMITTED, as Drupal and Acquia recommend (status report
// "Transaction isolation level", Mike, Dec. 14, 2026). Fewer lock waits and
// deadlocks than MySQL's REPEATABLE-READ default. Set after the connection
// is chosen so it applies to the active database.
if (isset($databases['default']['default']) && is_array($databases['default']['default'])) {
  $databases['default']['default']['isolation_level'] = 'READ COMMITTED';
}

// Environment and site config splits, by Acquia environment and hostname.
require_once __DIR__ . '/meo-splits.php';

/**
 * Reference - docroot/core/assets/scaffold/files/example.settings.local.php
 */
$settings['config_exclude_modules'] = ['miniorange_saml', 'oauth_server_sso', 'miniorange_oauth_client'];

// Acquia lift settings.
if (EnvironmentDetector::isAcsfEnv()) {
  $id = $GLOBALS['config']['acsf_site_id'];
  $env = $_ENV['AH_SITE_ENVIRONMENT'];
  $config['acquia_lift.settings']['credential']['site_id'] = $id . '_' . $env;
  $config['acquia_lift.settings']['credential']['account_id'] = 'MECKLENBURGCOUNTY';
  $config['acquia_lift.settings']['advanced']['content_replacement_mode'] = 'trusted';
}
