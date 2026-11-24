<?php

require __DIR__ . '/../../acsf-helpers.php';

/**
 * Deploy code to PROD.
 */

// Ensure we have the credentials to make the request.
if (!isset($_SERVER['ACSF_API_USERNAME'])) {
  throw new \Exception('You must set the ACSF_API_USERNAME environment variable.');
}
if (!isset($_SERVER['ACSF_API_KEY'])) {
  throw new \Exception('You must set the ACSF_API_KEY environment variable.');
}

if (empty($argv[1])) {
  throw new \Exception('You must pass the tag as an argument, e.g. php code-checkout.php release-2021-09-22-build.');
}
$ref = 'tags/' . $argv[1];

check_ref_exists('https://www.mecklenburgacsf.acsitefactory.com', $ref);
checkout_code('https://www.mecklenburgacsf.acsitefactory.com', $ref);
