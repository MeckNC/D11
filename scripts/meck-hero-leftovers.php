<?php

/**
 * @file
 * Removes the old copy of a page's hero left in a Meck Text block below it.
 *
 * Usage (per site, through the "Stage site" workflow, task drush):
 *   drush php:script scripts/meck-hero-leftovers.php            (dry run)
 *   drush php:script scripts/meck-hero-leftovers.php -- --apply
 *
 * The page copy from the live sites pasted some live heroes into a Meck Text
 * block (photo, text and buttons as a bulleted list). The pages have a Meck
 * Hero now, so the page shows both. Only the pages in $pages are read.
 *
 * A block is removed only when the hero already has all of it: the same
 * photo, every sentence and every button (text and link). A heading in the
 * old copy must match the hero title. Anything else is reported as LEFT, and
 * so are pages with a newer draft or unsaved Layout Builder changes.
 * Each page gets one new revision; the earlier one keeps the old block.
 * Safe to run again: a second run finds nothing.
 */

use Drupal\Component\Utility\Html;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\meck_layouts\DatumSectionSettings;
use Drupal\meck_layouts\Plugin\Layout\DatumSection;
use Drupal\meck_layouts\Plugin\Layout\MeckSection;

$apply = in_array('--apply', $extra ?? [], TRUE);
$host = preg_replace('/[-.].*$/', '', \Drupal::request()->getHost());

// Site => page paths.
$pages = [
  'health' => [
    '/services/food-security/farmers-markets',
    '/Maternal-and-Child-Health/wic',
    '/population-health/tobacco-free/quit-menthol-your-way',
    '/population-health/tobacco-free/tobacco-free-coalition',
  ],
][$host] ?? [];
if (!$pages) {
  echo "Nothing to do: no pages listed for \"$host\".\n";
  return;
}

$line = static fn(?string $s): string => trim((string) preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', (string) $s));
$plain = static fn(string $html): string => $line(Html::decodeEntities(strip_tags(str_replace('<', ' <', $html))));
$widen = static fn(string $url): string => preg_match('~widen\.net/content/([a-z0-9]+)/~i', $url, $m) ? strtolower($m[1]) : '';
$link = static fn(string $url): string => rtrim(preg_replace('~^(internal:|https?://[^/]*mecklenburgmeo[^/]*|https?://health\.mecknc\.gov)~i', '', trim($url)), '/');

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');

/**
 * Why the old copy in $html can't go, '' when the hero has it all, or NULL
 * when the block is not an old hero copy.
 */
$check = static function (string $html, array $hero, string $photo) use ($line, $plain, $widen, $link): ?string {
  $doc = Html::load($html);
  $xp = new \DOMXPath($doc);
  $section = $xp->query('//section[.//img]')->item(0);
  if (!$section || $photo === '' || $widen($xp->query('.//img', $section)->item(0)->getAttribute('src')) !== $photo) {
    return NULL;
  }
  if ($xp->query('//img')->length !== 1 || $xp->query('//iframe|//video|//table|//drupal-media|//form|//object|//embed|//script')->length) {
    return 'the block holds other media too';
  }
  $buttons = [];
  foreach ([['primary_text', 'primary_url'], ['secondary_text', 'secondary_url']] as [$t, $u]) {
    $buttons[] = $line($hero[$t] ?? '') . ' > ' . $link((string) ($hero[$u] ?? ''));
  }
  foreach (iterator_to_array($xp->query('//a')) as $a) {
    if (!in_array($line($a->textContent) . ' > ' . $link($a->getAttribute('href')), $buttons, TRUE)) {
      return 'the hero lacks the button "' . $line($a->textContent) . '"';
    }
    $a->parentNode->removeChild($a);
  }
  foreach (iterator_to_array($xp->query('//h1|//h2|//h3|//h4|//h5|//h6')) as $h) {
    if (mb_strtolower($line($h->textContent)) !== mb_strtolower($line($hero['title'] ?? ''))) {
      return 'its heading is not the hero title: "' . $line($h->textContent) . '"';
    }
    $h->parentNode->removeChild($h);
  }
  $text = $plain((string) (is_array($hero['text'] ?? '') ? ($hero['text']['value'] ?? '') : ($hero['text'] ?? '')));
  $rest = $plain(Html::serialize($doc));
  return $rest === '' || str_contains($text, $rest) ? '' : 'the hero lacks some of its text: "' . mb_substr($rest, 0, 160) . '"';
};

// A Meck section's outer spacing ('' for other layouts), and setting it (Meck
// or stored Datum settings, as in meck-section-spacing-report.php).
$spacing = static function (Section $section): string {
  $layout = $section->getLayout();
  return $layout instanceof MeckSection || $layout instanceof DatumSection ? (string) ($layout->settings()['spacing_outer'] ?? '') : '';
};
$set_spacing = static function (Section $section, string $size): void {
  $layout = $section->getLayout();
  $settings = $section->getLayoutSettings();
  $section->setLayoutSettings($layout instanceof DatumSection
    ? DatumSectionSettings::update($settings, ['spacing_outer' => $size], $layout->settings())
    : ['spacing_outer' => $size] + $settings);
};

$done = $left = 0;
foreach ($pages as $path) {
  $internal = \Drupal::service('path_alias.manager')->getPathByAlias($path);
  $node = preg_match('~^/node/(\d+)$~', $internal, $m) ? $storage->load($m[1]) : NULL;
  if (!$node || !$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
    echo "LEFT      $path: page not found\n";
    $left++;
    continue;
  }
  $nid = $node->id();
  $where = "$host node/$nid $path";
  $why = (int) $storage->getLatestRevisionId($nid) !== (int) $node->getRevisionId() ? 'the page has a newer draft' : '';
  foreach (['default', 'full'] as $mode) {
    foreach (['', '.' . $node->language()->getId()] as $lang) {
      if ($drafts->get("node.$nid.$mode$lang") !== NULL) {
        $why = 'the page has unsaved Layout Builder changes';
      }
    }
  }
  if ($why !== '') {
    echo "LEFT      $where: $why\n";
    $left++;
    continue;
  }

  $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
  $hero = NULL;
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $component) {
      if (!$hero && $component->getPluginId() === 'meck_hero') {
        $hero = $component;
      }
    }
  }
  if (!$hero) {
    echo "LEFT      $where: no Meck Hero on the page\n";
    $left++;
    continue;
  }
  $conf = $hero->get('configuration');
  $media = $etm->getStorage('media')->loadByProperties(['uuid' => $conf['media_uuid'] ?? '']);
  $media = reset($media) ?: NULL;
  $photo = $media && $media->hasField('acquia_dam_asset_id') ? strtolower((string) $media->get('acquia_dam_asset_id')->external_id) : '';

  $log = [];
  foreach ($sections as $delta => $section) {
    foreach ($section->getComponents() as $uuid => $component) {
      if ($component->getPluginId() !== 'meck_text') {
        continue;
      }
      $html = (string) ($component->get('configuration')['data']['text']['value'] ?? '');
      $why = $check($html, $conf, $photo);
      if ($why === NULL) {
        continue;
      }
      $at = "$where section " . ($delta + 1) . " block $uuid";
      if ($why !== '') {
        echo "LEFT      $at: $why\n";
        $left++;
        continue;
      }
      echo ($apply ? 'REMOVED   ' : 'WOULD     ') . "remove $at: \"" . mb_substr($plain($html), 0, 160) . "\"\n";
      $section->removeComponent($uuid);
      if (!$section->getComponents()) {
        // The next section moves up to the breadcrumb: when it has no space of
        // its own, it takes over the space of the section that goes.
        $next = $sections[$delta + 1] ?? NULL;
        $space = $spacing($section);
        if ($next && $spacing($next) === 'remove' && !in_array($space, ['', 'remove'], TRUE)) {
          $set_spacing($next, $space);
          echo ($apply ? 'SPACED    ' : 'WOULD     ') . "space $where: next section from none to $space\n";
        }
        unset($sections[$delta]);
      }
      $log[] = 'Old copy of the hero removed.';
    }
  }
  if (!$log) {
    continue;
  }
  $done++;
  if ($apply) {
    $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
    $node->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage(implode(' ', array_unique($log)));
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    if ($state) {
      $node->set('moderation_state', $state);
    }
    $node->save();
  }
}
echo "SUMMARY   $host: " . ($apply ? 'changed' : 'would change') . " $done page(s), left alone $left\n";
