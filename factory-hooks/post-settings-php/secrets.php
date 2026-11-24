<?php
/**
 * Use docroot/sites/default/example.secrets.settings.php as the base file for the file
 * on the server.
 *
 * On local environments you do not need a secret.settings.php. Simply put the
 * values in docroot/sites/default/settings/local.settings.php.
 */
$secrets_file = sprintf('/mnt/files/%s.%s/secrets.settings.php', $_ENV['AH_SITE_GROUP'],$_ENV['AH_SITE_ENVIRONMENT']);

if (file_exists($secrets_file)) {
  require $secrets_file;
}
