<?php
/**
 * Use docroot/sites/default/example.secrets.settings.php as the base file for the file
 * on the server.
 *
 * On local environments you do not need a secret.settings.php. Simply put the
 * values in docroot/sites/default/settings/local.settings.php.
 */
$secrets_file = sprintf('/mnt/files/%s.%s/secrets.settings.php', $_ENV['AH_SITE_GROUP'],$_ENV['AH_SITE_ENVIRONMENT']);

// global.settings.php loads the same file on MEO; load it only once.
if (!defined('MECK_SECRETS_LOADED') && file_exists($secrets_file)) {
  define('MECK_SECRETS_LOADED', TRUE);
  require $secrets_file;
}
