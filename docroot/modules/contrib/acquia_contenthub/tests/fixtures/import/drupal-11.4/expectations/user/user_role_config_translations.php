<?php

/**
 * @file
 * Expectation for user role configuration entity translation scenario.
 *
 * In Drupal 11.4+ the anonymous role has a dependency on filter_format,
 * and ConfigEntityHandler replaces the fixture UUID with the pre-existing
 * anonymous role UUID. The entityLoader fallback loads by role ID instead.
 */

use Drupal\Tests\acquia_contenthub\Kernel\Stubs\CdfExpectations;

$data = [
  'label' => [
    'en' => 'Anonymous user',
    'be' => 'BE: Anonymous user',
    'ru' => 'RU: Anonymous user',
  ],
  'weight' => [
    'en' => 0,
    'be' => 0,
    'ru' => 0,
  ],
  'permissions:0' => [
    'en' => 'access comments',
    'be' => 'access comments',
    'ru' => 'access comments',
  ],
];

$expectation = new CdfExpectations($data);
$expectation->setLangcodes(['en', 'be', 'ru']);
$expectation->setEntityLoader(function () {
  return \Drupal::entityTypeManager()->getStorage('user_role')->load('anonymous');
});

return [
  'b7a60b03-3ae2-4480-b261-f72021817346' => $expectation,
];
