<?php

/**
 * @file
 * Copies a department site's menu (Site navigation) from its live site.
 *
 * Usage:
 *   drush php:script scripts/meck-site-menu.php -- --source=https://health.mecknc.gov
 *   drush php:script scripts/meck-site-menu.php -- --source=https://health.mecknc.gov --dry-run
 *   ... --login-link=<drush uli link on the source>  (hub: behind its login)
 *
 * Reads the live homepage's "Site navigation" block (#block-sitenavigation,
 * the usa-sidenav list, nested lists kept) and rebuilds this site's
 * site-navigation menu the way the meck_uswds department menu expects it:
 * one top item (the first live link, usually the department's home, "/")
 * with every other live link under it, in the live order.
 *
 * Links: paths on the live site ("/About") become this site's own paths
 * (internal:/About), whether or not a page is there yet; links to other
 * sites stay as they are. Running it again replaces the menu's items (only
 * menu_link_content items in site-navigation; nothing else is touched).
 */

use Drupal\menu_link_content\Entity\MenuLinkContent;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$source = '';
foreach ($args as $a) {
  if (str_starts_with($a, '--source=')) {
    $source = rtrim(substr($a, 9), '/');
  }
}
if (!preg_match('#^https?://[a-z0-9.-]+\.mecknc\.gov$#i', $source)) {
  echo "Give --source=https://<site>.mecknc.gov\n";
  exit(1);
}
$menu = 'site-navigation';
if (!\Drupal::entityTypeManager()->getStorage('menu')->load($menu)) {
  echo "No $menu menu on this site.\n";
  exit(1);
}

// --login-link=: a one-time login link (drush uli) for a source site whose
// homepage is behind its login (hub). It starts a session for the read.
$http = \Drupal::httpClient();
foreach ($args as $a) {
  if (str_starts_with($a, '--login-link=') && parse_url(substr($a, 13), PHP_URL_HOST) === parse_url($source, PHP_URL_HOST)) {
    $http = \Drupal::service('http_client_factory')->fromOptions(['cookies' => new \GuzzleHttp\Cookie\CookieJar()]);
    $http->get(substr($a, 13), ['timeout' => 60, 'http_errors' => FALSE]);
  }
}
try {
  $html = (string) $http->get($source . '/', ['timeout' => 60, 'verify' => !str_starts_with($source, 'https://template.')])->getBody();
}
catch (\Throwable $e) {
  echo "Could not read $source: " . $e->getMessage() . "\n";
  exit(1);
}

$doc = new \DOMDocument();
libxml_use_internal_errors(TRUE);
$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
libxml_clear_errors();
$xp = new \DOMXPath($doc);
$nav = $xp->query('//*[@id="block-sitenavigation"]')->item(0);
$list = $nav ? $xp->query('.//ul', $nav)->item(0) : NULL;
if (!$list) {
  echo "MENU none: $source has no Site navigation block. Nothing changed.\n";
  // return, not exit(): Drush reports exit() in a script as a failure.
  return;
}

$source_host = strtolower((string) parse_url($source, PHP_URL_HOST));
$to_uri = static function (string $href) use ($source_host): ?string {
  $href = trim($href);
  if ($href === '' || $href === '#') {
    return 'route:<nolink>';
  }
  if (preg_match('#^(mailto|tel):#i', $href)) {
    return $href;
  }
  $host = strtolower((string) parse_url($href, PHP_URL_HOST));
  if ($host !== '' && $host !== $source_host) {
    return preg_match('#^https?://#i', $href) ? $href : NULL;
  }
  $path = (string) (parse_url($href, PHP_URL_PATH) ?: '/');
  $query = parse_url($href, PHP_URL_QUERY);
  $fragment = parse_url($href, PHP_URL_FRAGMENT);
  if ($path === '/' && !$query && !$fragment) {
    return 'internal:/';
  }
  return 'internal:' . $path . ($query ? '?' . $query : '') . ($fragment ? '#' . $fragment : '');
};

// The live list as a tree: [title, uri, children].
$read = static function (\DOMElement $ul) use (&$read, $xp, $to_uri): array {
  $out = [];
  foreach ($xp->query('./li', $ul) as $li) {
    $a = $xp->query('./a|./span|./button', $li)->item(0);
    if (!$a) {
      continue;
    }
    $title = trim(preg_replace('/\s+/', ' ', $a->textContent));
    $uri = $a->nodeName === 'a' ? $to_uri((string) $a->getAttribute('href')) : 'route:<nolink>';
    if ($title === '' || $uri === NULL) {
      continue;
    }
    $sub = $xp->query('./ul', $li)->item(0);
    $out[] = [$title, $uri, $sub ? $read($sub) : []];
  }
  return $out;
};
$items = $read($list);
if (!$items) {
  echo "MENU none: the Site navigation block on $source is empty. Nothing changed.\n";
  return;
}

// One top item (the department home) holding the rest.
$top = array_shift($items);
$top[2] = array_merge($top[2], $items);
$tree = [$top];

$count = 0;
$print = static function (array $tree, int $depth = 0) use (&$print, &$count): void {
  foreach ($tree as [$title, $uri, $children]) {
    $count++;
    echo str_repeat('  ', $depth + 1), "- $title ($uri)\n";
    $print($children, $depth + 1);
  }
};
echo "Site navigation from $source:\n";
$print($tree);

if ($dry) {
  echo "MENU dry run: $count items; nothing saved.\n";
  return;
}

$storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
$old = $storage->loadByProperties(['menu_name' => $menu]);
if ($old) {
  $storage->delete($old);
}
$save = static function (array $tree, string $parent = '') use (&$save, $menu): void {
  $weight = 0;
  foreach ($tree as [$title, $uri, $children]) {
    $link = MenuLinkContent::create([
      'title' => mb_substr($title, 0, 255),
      'link' => ['uri' => $uri],
      'menu_name' => $menu,
      'parent' => $parent,
      'weight' => $weight++,
      'expanded' => TRUE,
      'enabled' => TRUE,
    ]);
    $link->save();
    if ($children) {
      $save($children, $link->getPluginId());
    }
  }
};
$save($tree);
\Drupal::service('plugin.manager.menu.link')->rebuild();
\Drupal::service('cache_tags.invalidator')->invalidateTags(['config:system.menu.' . $menu]);
echo "MENU saved: $count items (replaced " . count($old) . ").\n";
