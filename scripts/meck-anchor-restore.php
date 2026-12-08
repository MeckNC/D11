<?php

/**
 * @file
 * Puts a live page's in-page link targets back on the copy of that page here.
 *
 *   drush php:script scripts/meck-anchor-restore.php -- --source=https://health.mecknc.gov --only=/FreeLowCostClinics
 *   drush php:script scripts/meck-anchor-restore.php -- --source=https://health.mecknc.gov --only=/a,/b --apply
 *
 * The page copy (scripts/meck-www-sync.php) kept "On this page" links such as
 * <a href="#findhelp"> but not the id="findhelp" on the heading they point
 * to, so the links go nowhere. For each in-page link on the live page this:
 *
 *   - finds the element the link points to on the live page, and gives the
 *     same element in a Meck Text block here (same tag, same text) its id,
 *     and its inline style when it has one;
 *   - puts the live page's own markup back on a <nav> list of in-page links
 *     here when its text is the same (the class, the label id and the list
 *     items' inline styles).
 *
 * A dry run unless --apply is given; a changed page is saved as a new
 * revision. Safe to run again: an id already on the page is skipped.
 */

$source = '';
$only = [];
$apply = FALSE;
foreach ($extra ?? [] as $a) {
  if (str_starts_with($a, '--source=')) {
    $source = rtrim(substr($a, 9), '/');
  }
  elseif (str_starts_with($a, '--only=')) {
    $only = array_values(array_filter(array_map('trim', explode(',', substr($a, 7)))));
  }
  elseif ($a === '--apply') {
    $apply = TRUE;
  }
}
if (!preg_match('~^https://[a-z0-9.-]+\.mecknc\.gov$~', $source) || !$only) {
  echo "Give --source=https://<site>.mecknc.gov and --only=/page[,/page].\n";
  return;
}

$norm = static fn(string $s): string => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' ', $s)), ENT_QUOTES | ENT_HTML5))));
$http = \Drupal::httpClient();
$aliases = \Drupal::service('path_alias.manager');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$host = preg_replace('~^https?://~', '', $source);
$total = 0;

foreach ($only as $path) {
  $path = '/' . ltrim($path, '/');
  echo "\n$path\n";
  if (!preg_match('~^/node/(\d+)$~', $aliases->getPathByAlias($path), $m) || !($node = $storage->load((int) $m[1])) || !$node->hasField('layout_builder__layout')) {
    echo "  No page with a layout at this address here. Skipped.\n";
    continue;
  }
  try {
    $html = (string) $http->get($source . str_replace('%2F', '/', rawurlencode($path)), ['timeout' => 90])->getBody();
  }
  catch (\Throwable $e) {
    echo "  The live page did not answer (" . $e->getMessage() . "). Skipped.\n";
    continue;
  }
  $start = stripos($html, '<main');
  $end = strripos($html, '<footer');
  $main = substr($html, $start === FALSE ? 0 : $start, ($end ?: strlen($html)) - ($start ?: 0));
  $main = preg_replace('~<!--.*?-->|<(script|style)\b.*?</\1\s*>~is', '', $main);

  // The targets of the live page's in-page links: id => [tag, text, style].
  preg_match_all('~<a\b[^>]*\bhref="#([A-Za-z][^"]*)"~i', $main, $lm);
  $targets = [];
  foreach (array_unique($lm[1]) as $id) {
    if (!preg_match('~<([a-z][a-z0-9]*)\b([^>]*\bid="' . preg_quote($id, '~') . '"[^>]*)>(.*?)</\1>~is', $main, $t)) {
      continue;
    }
    $targets[$id] = [strtolower($t[1]), $norm($t[3]), preg_match('~\bstyle="([^"]*)"~i', $t[2], $s) ? $s[1] : ''];
  }
  // The live page's lists of in-page links, by their text.
  $navs = [];
  if (preg_match_all('~<nav\b[^>]*>.*?</nav>~is', $main, $nm)) {
    foreach ($nm[0] as $nav) {
      if (preg_match('~href="#~', $nav)) {
        $navs[$norm($nav)] = preg_replace('~\sdata-list-item-id="[^"]*"~', '', $nav);
      }
    }
  }
  if (!$targets && !$navs) {
    echo "  No in-page links on the live page.\n";
    continue;
  }

  $sections = $node->get('layout_builder__layout')->getSections();
  $all = serialize($sections);
  $changed = 0;
  $placed = [];
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $component) {
      if ($component->getPluginId() !== 'meck_text') {
        continue;
      }
      $config = $component->get('configuration');
      $text = $before = (string) ($config['data']['text']['value'] ?? '');
      if ($text === '') {
        continue;
      }
      foreach ($navs as $key => $nav) {
        $text = preg_replace_callback('~<nav\b[^>]*>.*?</nav>~is', static function ($m) use ($norm, $key, $nav, &$placed) {
          if ($m[0] !== $nav && $norm($m[0]) === $key) {
            $placed['nav'] = TRUE;
            return $nav;
          }
          return $m[0];
        }, $text);
      }
      foreach ($targets as $id => [$tag, $label, $style]) {
        if ($label === '' || isset($placed[$id]) || preg_match('~\bid=\\\\?"' . preg_quote($id, '~') . '\\\\?"~', $all)) {
          continue;
        }
        $text = preg_replace_callback('~<' . $tag . '\b([^>]*)>(.*?)</' . $tag . '>~is', static function ($m) use ($norm, $id, $label, $style, $tag, &$placed) {
          if (isset($placed[$id]) || $norm($m[2]) !== $label || preg_match('~\bid="~i', $m[1])) {
            return $m[0];
          }
          $placed[$id] = TRUE;
          $attrs = $m[1] . ' id="' . $id . '"' . ($style !== '' && !preg_match('~\bstyle="~i', $m[1]) ? ' style="' . $style . '"' : '');
          return '<' . $tag . $attrs . '>' . $m[2] . '</' . $tag . '>';
        }, $text);
      }
      if ($text !== $before) {
        $config['data']['text']['value'] = $text;
        $component->setConfiguration($config);
        $changed++;
      }
    }
  }
  foreach ($targets as $id => [$tag, $label]) {
    if (isset($placed[$id])) {
      echo "  + id=\"$id\" on <$tag> \"" . mb_substr($label, 0, 50) . "\".\n";
      $total++;
    }
    elseif (preg_match('~\bid=\\\\?"' . preg_quote($id, '~') . '\\\\?"~', $all)) {
      echo "  = id=\"$id\": already here.\n";
    }
    else {
      echo "  ! id=\"$id\" (<$tag> \"" . mb_substr($label, 0, 50) . "\"): no element with that text in a Meck Text block here. Place by hand.\n";
    }
  }
  if (isset($placed['nav'])) {
    echo "  + the list of in-page links has the live page's markup again.\n";
    $total++;
  }
  if (!$changed || !$apply) {
    continue;
  }
  $node->set('layout_builder__layout', array_values($sections));
  $node->setNewRevision(TRUE);
  $node->setRevisionUserId(1);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage("In-page link targets copied from $host$path by scripts/meck-anchor-restore.php");
  $node->save();
  echo "  Saved.\n";
}
echo "\n" . ($apply ? "$total changes made." : "Dry run: $total changes. Add --apply to save.") . "\n";
