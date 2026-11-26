<?php

/**
 * Fills the Footer menu (and Employee Access in Footer secondary) with the
 * columns and links on www.mecknc.gov. Safe to run again: an item that
 * already exists (same title under the same parent) is left as it is.
 *
 * drush php:script ../scripts/footer-menu.php   (from docroot/)
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;

$columns = [
  'Website Information' => [
    'Brand Guidelines' => 'https://www.mecknc.gov/brand-guidelines',
    'Privacy and Legal Notices' => 'https://www.mecknc.gov/Policies/Privacy-and-Legal-Notices',
    'Social Media Accounts' => 'https://pi.mecknc.gov/Social-Media',
    'Web Accessibility Statement' => 'https://www.mecknc.gov/Policies/Web-Accessibility-Statement',
  ],
  'Getting Started' => [
    'Department Directory' => 'https://www.mecknc.gov/Departments',
    'Employment' => 'https://hr.mecknc.gov/',
    'HHS Services' => 'https://hhs.mecknc.gov',
    'Pay Taxes' => 'https://tax.mecknc.gov/services/pay',
    'Watch BOCC Broadcasts' => 'https://watch.mecknc.gov',
  ],
  'Assistance' => [
    'Accessibility Toolbar' => 'https://www.mecknc.gov/Accessibility-Toolbar',
    'Accessibility' => 'https://ada.mecknc.gov/',
    'CharMeck 311' => 'https://www.mecknc.gov/CharMeck311',
    'Public Record Requests' => 'https://pi.mecknc.gov/Services/Public-Records-Requests',
    'Request a Speaker' => 'https://www.mecknc.gov/Need-a-Speaker',
  ],
];
$secondary = [
  'Employee Access' => 'https://www.mecknc.gov/employee-access',
];

$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$find = static function (string $menu, string $title, string $parent) use ($storage): ?MenuLinkContent {
  $hits = $storage->loadByProperties(['menu_name' => $menu, 'title' => $title, 'parent' => $parent]);
  return $hits ? reset($hits) : NULL;
};
$add = static function (string $menu, string $title, string $uri, string $parent, int $weight, bool $expanded = FALSE) use ($find): array {
  if ($link = $find($menu, $title, $parent)) {
    return [$link, 'kept'];
  }
  $link = MenuLinkContent::create([
    'menu_name' => $menu,
    'title' => $title,
    'link' => ['uri' => $uri],
    'parent' => $parent,
    'weight' => $weight,
    'expanded' => $expanded,
    'enabled' => TRUE,
    'langcode' => 'en',
  ]);
  $link->save();
  return [$link, 'added'];
};

$counts = ['added' => 0, 'kept' => 0];
$w = 0;
foreach ($columns as $heading => $links) {
  // Column headings are not links on www: <nolink>.
  [$parent, $state] = $add('footer', $heading, 'route:<nolink>', '', $w++, TRUE);
  $counts[$state]++;
  $cw = 0;
  foreach ($links as $title => $uri) {
    [, $state] = $add('footer', $title, $uri, 'menu_link_content:' . $parent->uuid(), $cw++);
    $counts[$state]++;
  }
}
$sw = 0;
foreach ($secondary as $title => $uri) {
  [, $state] = $add('footer-secondary', $title, $uri, '', $sw++);
  $counts[$state]++;
}
\Drupal::service('plugin.manager.menu.link')->rebuild();
echo "Footer menu: {$counts['added']} added, {$counts['kept']} already there.\n";
