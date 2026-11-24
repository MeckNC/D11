<?php

if (file_exists('/var/www/site-php')) {
  require("/mnt/gfs/{$_ENV['AH_SITE_NAME']}/config/saml/saml20-idp-remote.php");
}
