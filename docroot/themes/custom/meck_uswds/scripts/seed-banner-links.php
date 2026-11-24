<?php

/**
 * @file
 * Seeds the Round 9 banner menu during installation or upgrade via Drush.
 */

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Extension\ThemeSettingsProvider;

$state = \Drupal::state();
$seed_key = 'meck_uswds.banner_links_seeded';
if ($state->get($seed_key)) {
  return;
}

$entities = \Drupal::entityTypeManager();
$menus = $entities->getStorage('menu');
$links = $entities->getStorage('menu_link_content');
$config = new FileStorage(dirname(__DIR__) . '/config/install');

$transaction = \Drupal::database()->startTransaction();
try {
  if (!$menus->load('banner-links')) {
    $menus->create($config->read('system.menu.banner-links'))->save();
  }

  $setting = class_exists(ThemeSettingsProvider::class)
    ? \Drupal::service(ThemeSettingsProvider::class)->getSetting('meck_accessibility_url', 'meck_uswds')
    : theme_get_setting('meck_accessibility_url', 'meck_uswds');
  $support = UrlHelper::stripDangerousProtocols(trim((string) $setting)) ?: '/accessibility';
  if (!UrlHelper::isExternal($support)) {
    $support = 'internal:' . $support;
  }

  $defaults = [
    ['Employment', 'https://hr.mecknc.gov/', 0],
    ['Accessibility Support', $support, 1],
  ];
  foreach ($defaults as [$title, $uri, $weight]) {
    if (!$links->loadByProperties(['menu_name' => 'banner-links', 'title' => $title])) {
      $links->create([
        'menu_name' => 'banner-links',
        'title' => $title,
        'link' => ['uri' => $uri],
        'weight' => $weight,
      ])->save();
    }
  }
  $state->set($seed_key, TRUE);
}
catch (\Throwable $error) {
  $transaction->rollBack();
  throw $error;
}
