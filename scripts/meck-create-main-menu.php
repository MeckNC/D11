<?php

/**
 * @file
 * Builds the county Main navigation mega menus as on www.mecknc.gov.
 *
 * Run on the county (www) site: drush php:script scripts/meck-create-main-menu.php
 *
 * Top items: Residents, Businesses, Government (each a mega menu of headed
 * columns). Public Notices is not part of the D11 menu (Nov. 30, 2026): an
 * existing top-level Public Notices item is removed. Headings are <nolink> items; the
 * theme renders a top item whose children are all headings with links as
 * the column mega (meck_uswds 1.0.48).
 *
 * Safe to run again: it finds the top items by title, replaces everything
 * under the three mega items, and keeps other Main navigation items.
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;

$menu = [
  'Residents' => [
    'Services for Me' => [
      ['Birth and Death Certificates', 'https://health.mecknc.gov/services/office-vital-records'],
      ['Marriage and Divorce Records', 'https://deeds.mecknc.gov/'],
      ['Browse by Department Listing', 'https://www.mecknc.gov/Departments'],
      ['Health and Human Services', 'https://hhs.mecknc.gov/'],
      ['Park and Recreation', 'https://parkandrec.mecknc.gov/'],
      ['Accessibility', 'https://ada.mecknc.gov/'],
      ['GIS & Mapping', 'https://gis.mecknc.gov/'],
    ],
    'How do I?' => [
      ['Pay Taxes and Fees', 'https://tax.mecknc.gov/services/pay'],
      ['View Arrest Records', 'https://mecksheriffweb.mecklenburgcountync.gov/'],
      ['Vote in Mecklenburg County', 'https://vote.mecknc.gov/'],
      ['Work for Mecklenburg County', 'https://meckcounty.csod.com/ux/ats/careersite/1/home?c=meckcounty'],
      ['Recycle in Mecklenburg County', 'https://wipeoutwaste.mecknc.gov/'],
      ['Use the Accessibility Toolbar', 'https://www.mecknc.gov/Accessibility-Toolbar'],
    ],
  ],
  'Businesses' => [
    'Services for Businesses' => [
      ['Business Taxes and Fees', 'https://tax.mecknc.gov/services/pay'],
      ['Construction, Building and Land Development', 'https://luesa.mecknc.gov/'],
      ['Economic Development', 'https://oed.mecknc.gov/'],
      ['Food and Facilities Sanitation', 'https://health.mecknc.gov/envhealth/food-and-facilities-sanitation'],
      ['Lodging, Childcare and Institutions', 'https://health.mecknc.gov/envhealth/lodging-child-care-institutions'],
      ['Waste and Recycling', 'https://wipeoutwaste.mecknc.gov/'],
    ],
    'Doing Business with the County' => [
      ['Vendor Enrollment and Opportunities', 'https://www.meckprocure.com/'],
      ['Vendor Resources and Support', 'https://fin.mecknc.gov/procurement'],
    ],
  ],
  'Government' => [
    'County Government' => [
      ['About Mecklenburg County', 'https://www.mecknc.gov/about'],
      ["County Manager's Office", 'https://mgr.mecknc.gov/'],
      ['Board of County Commissioners', 'https://bocc.mecknc.gov/'],
      ['County Budget', 'https://budget.mecknc.gov/'],
      ['County Departments', 'https://www.mecknc.gov/Departments'],
      ['Community Relations', 'https://pi.mecknc.gov/community-engagement'],
    ],
    'How do I?' => [
      ['Do Business with the County', 'https://fin.mecknc.gov/procurement'],
      ['Request a Public Record', 'https://pi.mecknc.gov/Services/Public-Records-Requests'],
      ['Request a Speaker', 'https://www.mecknc.gov/Need-a-Speaker'],
      ['Watch a BOCC Meeting', 'https://watch.mecknc.gov/'],
      ['Join a County Advisory Board or Committee', 'https://bocc.mecknc.gov/AdvisoryBoards'],
    ],
  ],
];
// Top-level items that are not in the D11 menu: removed when found.
$remove = ['Public Notices'];

$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');

$top = static function (string $title, string $uri, int $weight) use ($storage): MenuLinkContent {
  $found = array_filter(
    $storage->loadByProperties(['menu_name' => 'main', 'title' => $title]),
    static fn(MenuLinkContent $link): bool => (string) $link->getParentId() === '',
  );
  $link = $found ? reset($found) : MenuLinkContent::create([
    'menu_name' => 'main',
    'title' => $title,
    'link' => ['uri' => $uri],
  ]);
  $link->set('weight', $weight)->set('enabled', TRUE)->set('expanded', TRUE)->save();
  return $link;
};

$delete_below = static function (MenuLinkContent $parent) use ($storage, &$delete_below): void {
  foreach ($storage->loadByProperties(['menu_name' => 'main', 'parent' => $parent->getPluginId()]) as $child) {
    $delete_below($child);
    $child->delete();
  }
};

$weight = 0;
foreach ($menu as $title => $columns) {
  $parent = $top($title, 'route:<nolink>', $weight++);
  $delete_below($parent);
  $col_weight = 0;
  foreach ($columns as $heading => $items) {
    $column = MenuLinkContent::create([
      'menu_name' => 'main',
      'title' => $heading,
      'link' => ['uri' => 'route:<nolink>'],
      'parent' => $parent->getPluginId(),
      'weight' => $col_weight++,
      'expanded' => TRUE,
    ]);
    $column->save();
    foreach ($items as $i => [$label, $url]) {
      MenuLinkContent::create([
        'menu_name' => 'main',
        'title' => $label,
        'link' => ['uri' => $url],
        'parent' => $column->getPluginId(),
        'weight' => $i,
      ])->save();
    }
  }
}
$removed = 0;
foreach ($remove as $title) {
  foreach ($storage->loadByProperties(['menu_name' => 'main', 'title' => $title]) as $link) {
    if ((string) $link->getParentId() === '') {
      $delete_below($link);
      $link->delete();
      $removed++;
    }
  }
}

\Drupal::service('plugin.manager.menu.link')->rebuild();
echo "Main navigation: Residents, Businesses and Government mega menus." . ($removed ? " Removed Public Notices.\n" : "\n");
