<?php

require __DIR__ . '/../../acsf-helpers.php';

// Ensure we have the credentials to make the request.
if (!isset($_SERVER['ACSF_API_USERNAME'])) {
  throw new \Exception('You must set the ACSF_API_USERNAME environment variable.');
}
if (!isset($_SERVER['ACSF_API_KEY'])) {
  throw new \Exception('You must set the ACSF_API_KEY environment variable.');
}

check_ref_exists('https://www.test-mecklenburgacsf.acsitefactory.com', 'staging-deploy');
checkout_code('https://www.test-mecklenburgacsf.acsitefactory.com', 'staging-deploy');
