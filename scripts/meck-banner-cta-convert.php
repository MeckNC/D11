<?php

/**
 * @file
 * Replaces the live sites' old CTA banners with Banner CTA blocks.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-banner-cta-convert.php            (dry run)
 *   drush php:script scripts/meck-banner-cta-convert.php -- --apply
 *   ... -- --apply --node=12   (one page only)
 * Every site in this environment, one at a time (add --apply to save):
 *   drush php:script scripts/meck-banner-cta-convert.php -- --all
 *
 * The page copy from the live sites turned each CTA banner (a heading and one
 * button on a color band) into a Meck Text block with a loose heading and
 * button. Each becomes a Banner CTA in its default colors. The heading level,
 * link and button text stay as they are on this site, and the block keeps its
 * UUID, region, weight and section.
 *
 * Only a block that holds exactly one heading and one button, and whose words
 * are in scripts/data/live-cta-banners.json for this site, is replaced.
 * Reported and left alone: blocks with other content, settings Banner CTA
 * refuses (such as a heading over 80 characters), pages with a newer draft
 * and pages with unsaved Layout Builder changes. The page's earlier revision
 * keeps the old block.
 */

use Drupal\Component\Utility\Html;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_banner_cta\BannerCtaData;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);

if (in_array('--all', $args, TRUE)) {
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
    passthru('cd ' . escapeshellarg(dirname(DRUPAL_ROOT)) . ' && timeout 900 ./vendor/bin/drush --uri=' . escapeshellarg("https://$name") . ' php:script scripts/meck-banner-cta-convert.php' . ($apply ? ' -- --apply' : '') . ' 2>&1', $status);
    if ($status !== 0) {
      $failed[] = $name;
      echo "FAILED    $name\n";
    }
  }
  echo 'ALL       ' . count($pick) . ' site(s), ' . count($failed) . " failed\n";
  return;
}

$only = 0;
foreach ($args as $arg) {
  if (preg_match('/^--node=(\d+)$/', $arg, $m)) {
    $only = (int) $m[1];
  }
}

$host = preg_replace('/[-.].*$/', '', \Drupal::request()->getHost());
$line = static fn(?string $s): string => trim((string) preg_replace('/[\s\x{00A0}\x{200B}]+/u', ' ', (string) $s));
$key = static fn(string $s): string => (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($s));

// This site's live banners, by their words.
$live = [];
foreach (json_decode((string) file_get_contents(__DIR__ . '/data/live-cta-banners.json'), TRUE)['banners'] as $row) {
  if ($row['site'] === $host) {
    $live[$key($row['heading'])][$key($row['button'])] = $row + ['seen' => FALSE];
  }
}
if (!$live) {
  echo "SUMMARY   $host: no CTA banners on the live site\n";
  return;
}

/**
 * The one heading and one button a text holds, or NULL when it holds more.
 */
$parse = static function (string $html) use ($line, $key): ?array {
  $xp = new \DOMXPath(Html::load($html));
  $order = [];
  foreach ($xp->query('//img|//drupal-media|//drupal-entity|//h1|//h2|//h3|//h4|//h5|//h6|//hr|//a|//iframe|//table|//video|//script|//form') as $el) {
    $order[] = preg_match('/^h[1-6]$/', $el->nodeName) ? 'h' : $el->nodeName;
  }
  if ($order !== ['h', 'a']) {
    return NULL;
  }
  $h = $xp->query('//h1|//h2|//h3|//h4|//h5|//h6')->item(0);
  $a = $xp->query('//a')->item(0);
  if ($key($xp->document->textContent) !== $key($h->textContent . $a->textContent)) {
    return NULL;
  }
  return [
    'level' => substr($h->nodeName, 1),
    'heading' => $line($h->textContent),
    'button' => $line($a->textContent),
    'href' => trim($a->getAttribute('href')),
  ];
};

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$ready = \Drupal::service('plugin.manager.block')->hasDefinition('meck_banner_cta');
$done = $left = $already = 0;
$query = $storage->getQuery()->accessCheck(FALSE)->exists(OverridesSectionStorage::FIELD_NAME);
if ($only) {
  $query->condition('nid', $only);
}
foreach (array_chunk($query->execute(), 50) as $chunk) {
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
        if ($component->getPluginId() === 'meck_banner_cta') {
          $data = $old['data'] ?? [];
          $already++;
          foreach ($live as $h => $rows) {
            foreach ($rows as $b => $row) {
              if ($key($data['button_text'] ?? '') === $b && in_array($key($data['heading'] ?? ''), [$h, $key($row['new_heading'] ?? '-')], TRUE)) {
                $live[$h][$b]['seen'] = TRUE;
              }
            }
          }
          continue;
        }
        if ($component->getPluginId() !== 'meck_text') {
          continue;
        }
        $html = (string) ($old['data']['text']['value'] ?? '');
        $parts = $parse($html);
        $why = '';
        $data = [];
        if ($parts === NULL) {
          // A live banner's heading inside a block that holds more.
          $text = $key(strip_tags($html));
          foreach ($live as $h => $rows) {
            foreach ($rows as $b => $row) {
              if (str_contains($text, $h . $b) || str_ends_with($text, $h)) {
                $live[$h][$b]['seen'] = TRUE;
                $why = 'the block holds other content, or no button: "' . $row['heading'] . '"';
              }
            }
          }
          if ($why === '') {
            continue;
          }
        }
        else {
          $row = $live[$key($parts['heading'])][$key($parts['button'])] ?? NULL;
          if ($row === NULL) {
            continue;
          }
          $live[$key($parts['heading'])][$key($parts['button'])]['seen'] = TRUE;
          $data = BannerCtaData::normalize([
            'heading' => $row['new_heading'] ?? $parts['heading'],
            'heading_level' => $parts['level'],
            'subheading' => $row['subheading'] ?? '',
            'button_text' => $parts['button'],
            'link' => $parts['href'],
          ]);
          if (!$ready) {
            $why = 'Banner CTA is not enabled';
          }
          elseif (count(array_filter($keys, static fn($k) => $drafts->get($k) !== NULL))) {
            $why = 'the page has unsaved Layout Builder changes';
          }
          elseif ((int) $storage->getLatestRevisionId($nid) !== (int) $node->getRevisionId()) {
            $why = 'the page has a newer draft';
          }
          elseif (mb_strlen($data['heading']) > BannerCtaData::MAX_LENGTH['heading']) {
            $why = 'the heading is ' . mb_strlen($data['heading']) . ' characters (the limit is ' . BannerCtaData::MAX_LENGTH['heading'] . '): "' . $data['heading'] . '"';
          }
          elseif (mb_strlen($data['button_text']) > BannerCtaData::MAX_LENGTH['button_text']) {
            $why = 'the button text is over ' . BannerCtaData::MAX_LENGTH['button_text'] . ' characters: "' . $data['button_text'] . '"';
          }
          else {
            $why = implode(' ', array_map('strval', BannerCtaData::errors($data)));
          }
        }
        if ($why !== '') {
          echo "LEFT      $at: $why\n";
          $left++;
          continue;
        }
        echo ($apply ? 'REPLACED  ' : 'WOULD     ') . "$at: \"{$data['heading']}\"" . ($data['subheading'] !== '' ? " / \"{$data['subheading']}\"" : '') . " [{$data['button_text']} -> {$data['link']}]\n";
        $new = new SectionComponent($uuid, $component->getRegion(), [
          'id' => 'meck_banner_cta',
          'label' => mb_substr($data['heading'], 0, 120),
          'label_display' => '0',
          'provider' => 'meck_banner_cta',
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
      $node->setRevisionLogMessage('Old CTA banner replaced with Banner CTA.');
      $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
      if ($state) {
        $node->set('moderation_state', $state);
      }
      $node->save();
    }
  }
  $storage->resetCache($chunk);
}

if (!$only) {
  foreach ($live as $rows) {
    foreach ($rows as $row) {
      if (!$row['seen']) {
        echo "MISSING   $host {$row['page']}: \"{$row['heading']}\" [{$row['button']}] is on the live site but was not found here\n";
      }
    }
  }
}
echo "SUMMARY   $host: " . ($apply ? 'replaced' : 'would replace') . " $done, left alone $left, Banner CTA blocks already here $already\n";
