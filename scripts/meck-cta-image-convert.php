<?php

/**
 * @file
 * Replaces the old "CTA with image" sections with Image text (2 col).
 *
 * Usage (per site):
 *   drush php:script scripts/meck-cta-image-convert.php            (dry run)
 *   drush php:script scripts/meck-cta-image-convert.php -- --apply
 * Every site in this environment, one at a time (add --apply to save):
 *   drush php:script scripts/meck-cta-image-convert.php -- --all
 *
 * The page copy from the live sites turned each "CTA with image" (a photo
 * with a heading, a rule and one button over it) into one Meck Text block
 * with the parts loose in it. Each becomes an Image text (2 col) block: a
 * rounded card, the photo on the left at 60%, a teal heading bar and a teal
 * button. The block keeps its UUID, region, weight and section.
 *
 * Only a block holding exactly those parts and nothing else is replaced.
 * Reported and left alone: blocks with other content, photos not found in
 * DAM, links the component refuses, pages with a newer draft revision and
 * pages with unsaved Layout Builder changes. The page's earlier revision
 * keeps the old block.
 */

use Drupal\Component\Utility\Html;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\SectionComponent;
use Drupal\media\Entity\Media;
use Drupal\meck_image_text\ImageTextData;

$apply = in_array('--apply', $extra ?? [], TRUE);

if (in_array('--all', $extra ?? [], TRUE)) {
  // One address per site folder, Acquia's own address first.
  $sites = $pick = [];
  include DRUPAL_ROOT . '/sites/sites.php';
  foreach ($sites as $name => $dir) {
    $acquia = str_ends_with($name, '.acquia-sites.com');
    if (!isset($pick[$dir]) || ($acquia && !$pick[$dir][1])) {
      $pick[$dir] = [$name, $acquia];
    }
  }
  ksort($pick);
  $failed = [];
  foreach ($pick as [$name]) {
    $status = 0;
    passthru('cd ' . escapeshellarg(dirname(DRUPAL_ROOT)) . ' && timeout 900 ./vendor/bin/drush --uri=' . escapeshellarg("https://$name") . ' php:script scripts/meck-cta-image-convert.php' . ($apply ? ' -- --apply' : '') . ' 2>&1', $status);
    if ($status !== 0) {
      $failed[] = $name;
      echo "FAILED    $name\n";
    }
  }
  echo 'ALL       ' . count($pick) . ' site(s), ' . count($failed) . " failed\n";
  return;
}

// Approved new wording, by the start of the old heading. The old heading
// becomes the text. Every other section keeps its own heading.
$headings = [
  'Just1Call is the single portal of entry' => 'Help for seniors starts with Just1Call',
];

$host = preg_replace('/[-.].*$/', '', \Drupal::request()->getHost());
$etm = \Drupal::entityTypeManager();

/**
 * The parts of a "CTA with image", 'other' (looks like one, holds more), or NULL.
 */
$parse = static function (string $html): array|string|null {
  if (!preg_match('~<h[1-6][^>]*>.*?</h[1-6]>\s*<hr\b.*?<a\b~is', $html)) {
    return NULL;
  }
  $xp = new \DOMXPath(Html::load($html));
  $line = static fn(?string $s): string => trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $s));
  $order = [];
  foreach ($xp->query('//img|//drupal-media|//h1|//h2|//h3|//h4|//h5|//h6|//hr|//a|//iframe|//table|//video') as $el) {
    $order[] = preg_match('/^h[1-6]$/', $el->nodeName) ? 'h' : ($el->nodeName === 'drupal-media' ? 'img' : $el->nodeName);
  }
  $h = $xp->query('//h1|//h2|//h3|//h4|//h5|//h6')->item(0);
  $a = $xp->query('//a')->item(0);
  $img = $xp->query('//img|//drupal-media')->item(0);
  $all = $line($xp->document->textContent);
  if ($order !== ['img', 'h', 'hr', 'a'] || $all !== $line($h->textContent . ' ' . $a->textContent) && str_replace(' ', '', $all) !== str_replace(' ', '', $h->textContent . $a->textContent)) {
    return 'other';
  }
  return [
    'src' => $img->getAttribute('src'),
    'uuid' => $img->getAttribute('data-entity-uuid'),
    'level' => substr($h->nodeName, 1),
    'title' => $line($h->textContent),
    'href' => trim($a->getAttribute('href')),
    'button' => $line($a->textContent),
  ];
};

/**
 * The DAM image media UUID for a Widen URL: [UUID or NULL, note].
 */
$dam = static function (string $src) use ($etm, $apply): array {
  if (!preg_match('~widen\.net/content/([a-z0-9]+)/[^/]+/([^?#]+)~i', $src, $m)) {
    return [NULL, 'photo is not from DAM'];
  }
  [, $ext, $file] = $m;
  $storage = $etm->getStorage('media');
  if ($found = $storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.external_id' => $ext])) {
    return [reset($found)->uuid(), ''];
  }
  if (!\Drupal::hasService('acquia_dam.client.factory')) {
    return [NULL, 'DAM is not set up on this site'];
  }
  $base = pathinfo(rawurldecode($file), PATHINFO_FILENAME);
  try {
    $items = \Drupal::service('acquia_dam.client.factory')->getSiteClient()->search('fn:' . $base . '*', '-created_date', 20)['items'] ?? [];
  }
  catch (\Throwable $e) {
    return [NULL, 'DAM search failed: ' . $e->getMessage()];
  }
  foreach ($items as $item) {
    if (($item['external_id'] ?? '') !== $ext) {
      continue;
    }
    if ($found = $storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.asset_id' => $item['id']])) {
      return [reset($found)->uuid(), ''];
    }
    if (!$apply) {
      return ['new', 'photo will be added from DAM'];
    }
    $media = Media::create([
      'bundle' => 'acquia_dam_image',
      'name' => $item['filename'] ?? $base,
      'acquia_dam_asset_id' => ['asset_id' => $item['id'], 'version_id' => $item['version_id'] ?? NULL, 'external_id' => $ext],
      'status' => 1,
      'uid' => 1,
    ]);
    $media->save();
    return [$media->uuid(), 'photo added from DAM'];
  }
  return [NULL, "photo $ext ($base) not found in DAM"];
};

$storage = $etm->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$ready = \Drupal::service('plugin.manager.block')->hasDefinition('meck_image_text');
$done = $left = 0;
$ids = $storage->getQuery()->accessCheck(FALSE)->exists(OverridesSectionStorage::FIELD_NAME)->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $nid = $node->id();
    $where = "$host node/$nid " . \Drupal::service('path_alias.manager')->getAliasByPath("/node/$nid") . ($node->isPublished() ? '' : ' (unpublished)');
    $keys = [];
    foreach (['default', 'full'] as $mode) {
      foreach (['', '.' . $node->language()->getId()] as $lang) {
        $keys[] = "node.$nid.$mode$lang";
      }
    }
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $changed = 0;
    foreach ($sections as $delta => $section) {
      foreach ($section->getComponents() as $uuid => $component) {
        $at = "$where section " . ($delta + 1);
        $old = $component->get('configuration');
        if ($component->getPluginId() !== 'meck_text') {
          if (preg_match('/cta.?with.?image/i', $component->getPluginId() . json_encode($old))) {
            echo "LEFT      $at: old block " . $component->getPluginId() . "\n";
            $left++;
          }
          continue;
        }
        $parts = $parse((string) ($old['data']['text']['value'] ?? ''));
        if ($parts === NULL) {
          continue;
        }
        $why = '';
        $note = '';
        $data = [];
        if ($parts === 'other') {
          $why = 'the block holds other content too: ' . mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags($old['data']['text']['value']))), 0, 160);
        }
        elseif (!$ready) {
          $why = 'Image text (2 col) is not enabled';
        }
        elseif (count(array_filter($keys, static fn($k) => $drafts->get($k) !== NULL))) {
          $why = 'the page has unsaved Layout Builder changes';
        }
        elseif ((int) $storage->getLatestRevisionId($nid) !== (int) $node->getRevisionId()) {
          $why = 'the page has a newer draft';
        }
        else {
          [$media, $note] = $parts['uuid'] !== '' ? [$parts['uuid'], ''] : $dam($parts['src']);
          $title = $parts['title'];
          $text = '';
          foreach ($headings as $start => $new) {
            if (str_starts_with($title, $start)) {
              [$title, $text] = [$new, $title];
            }
          }
          $data = ImageTextData::normalize([
            'item_level' => $parts['level'],
            'item_display' => '3',
            'split' => '60',
            'card' => 'rounded',
            'items' => [
              [
                'media_uuid' => $media === 'new' ? '' : (string) $media,
                'side' => 'left',
                'title' => $title,
                'accent' => 'county_2027/teal',
                'text' => $text,
                'link' => $parts['href'],
                'action_text' => $parts['button'],
                'action_style' => 'solid:teal',
              ],
            ],
          ]);
          $why = $media === NULL ? $note : implode(' ', array_map('strval', ImageTextData::errors($data)));
        }
        if ($why !== '') {
          echo "LEFT      $at: $why\n";
          $left++;
          continue;
        }
        $item = $data['items'][0];
        echo ($apply ? 'REPLACED  ' : 'WOULD     ') . "$at: \"{$item['title']}\" [{$item['action_text']} -> {$item['link']}]" . ($note !== '' ? " ($note)" : '') . "\n";
        $new = new SectionComponent($uuid, $component->getRegion(), [
          'id' => 'meck_image_text',
          'label' => mb_substr($item['title'], 0, 120),
          'label_display' => '0',
          'provider' => 'meck_image_text',
          'context_mapping' => [],
          'data' => $data,
        ], $component->get('additional') ?? []);
        $weight = $component->getWeight();
        $section->removeComponent($uuid);
        // appendComponent() gives the next weight; restore the old one.
        $section->appendComponent($new);
        $new->setWeight($weight);
        $changed++;
      }
    }
    $done += $changed;
    if ($changed && $apply) {
      $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
      $node->set(OverridesSectionStorage::FIELD_NAME, $sections);
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Old "CTA with image" section replaced with Image text (2 col).');
      $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
      if ($state) {
        $node->set('moderation_state', $state);
      }
      $node->save();
    }
  }
  $storage->resetCache($chunk);
}

echo "SUMMARY   $host: " . ($apply ? 'replaced' : 'would replace') . " $done, left alone $left\n";
