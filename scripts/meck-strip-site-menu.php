<?php

/**
 * @file
 * Takes "/site-menu" (or "/site_menu") out of this site's page addresses.
 *
 *   drush php:script scripts/meck-strip-site-menu.php              (dry run)
 *   drush php:script scripts/meck-strip-site-menu.php -- --apply
 *
 * /site-menu/contact-us becomes /contact-us. The old address redirects to
 * the page (redirect module, 301). A page whose new address is already used
 * by another page or redirect is left as it is and listed. Saves nothing
 * without --apply.
 */

use Drupal\path_alias\Entity\PathAlias;

$apply = in_array('--apply', $extra ?? [], TRUE);
$site = explode('-', \Drupal::request()->getHost())[0];
$db = \Drupal::database();
$aliases = $db->query("SELECT id, path, alias, langcode FROM {path_alias} WHERE path LIKE '/node/%' AND (alias LIKE '/site-menu/%' OR alias LIKE '/site\\_menu/%')")->fetchAll();
$redirects = \Drupal::moduleHandler()->moduleExists('redirect');
$moved = $skipped = 0;

foreach ($aliases as $row) {
  $new = preg_replace('~^/site[-_]menu(?=/)~i', '', $row->alias);
  if ($new === '' || $new === '/' || $new === $row->alias) {
    continue;
  }
  // Taken by another page's address, or by a redirect source?
  $taken = $db->query('SELECT path FROM {path_alias} WHERE alias = :a AND path <> :p', [':a' => $new, ':p' => $row->path])->fetchField();
  if (!$taken && $redirects) {
    $taken = $db->query('SELECT rid FROM {redirect} WHERE redirect_source__path = :s', [':s' => ltrim($new, '/')])->fetchField() ? 'a redirect' : FALSE;
  }
  if ($taken) {
    echo "  SKIP $site {$row->alias} -> $new (already used by $taken)\n";
    $skipped++;
    continue;
  }
  echo "  MOVE $site {$row->alias} -> $new\n";
  $moved++;
  if (!$apply) {
    continue;
  }
  $alias = PathAlias::load($row->id);
  $alias->setAlias($new)->save();
  // Keep Pathauto from putting the old address back on the next save.
  $nid = (int) substr($row->path, 6);
  if (\Drupal::moduleHandler()->moduleExists('pathauto') && ($node = \Drupal::entityTypeManager()->getStorage('node')->load($nid)) && $node->hasField('path')) {
    $state = \Drupal::keyValue('pathauto_state.node');
    $state->set((string) $nid, 0);
  }
  if ($redirects) {
    $exists = $db->query('SELECT rid FROM {redirect} WHERE redirect_source__path = :s', [':s' => ltrim($row->alias, '/')])->fetchField();
    if (!$exists) {
      \Drupal\redirect\Entity\Redirect::create([
        'redirect_source' => ltrim($row->alias, '/'),
        'redirect_redirect' => 'internal:' . $row->path,
        'language' => $row->langcode ?: 'und',
        'status_code' => 301,
      ])->save();
    }
  }
}

echo sprintf("SITEMENU %s: %s %d, skipped %d%s\n", $site, $apply ? 'moved' : 'would move', $moved, $skipped, $redirects ? '' : ' (no redirect module: old addresses will not redirect)');
if ($apply && $moved) {
  \Drupal::service('router.builder')->rebuildIfNeeded();
  \Drupal\Core\Cache\Cache::invalidateTags(['node_list', 'rendered']);
}
