<?php

/**
 * @file
 * Adds a Meck Hero to every page that has a hero on the live site but none here.
 *
 * Usage (on the Stage site, through the "Stage site" workflow, task drush):
 *   drush php:script scripts/meck-add-missing-heroes.php -- --source=https://health.mecknc.gov --like=/service/hiv-sti-community-services
 *       (dry run: lists what would change, saves nothing)
 *   ... -- --source=... --like=... --apply
 *   ... -- --source=... --like=... --only=/clinical-services,/smile --apply
 *
 * Without --like the heroes get the standard look (photo beside the text,
 * the site's default gradient, H1 in the Heading 2 style, a full-width
 * "Hero" section with no spacing, title band hidden), as on the Historic
 * Landmarks property pages. Add --dept-photos to also finish each Hero,
 * department home from the live page's hero: its photo when the block has
 * none, its buttons (up to two) when the block has none, and the pasted
 * copy of the live hero taken out of the page text once the block shows
 * that photo:
 *   ... -- --source=https://tax.mecknc.gov --dept-photos
 *
 * Add --live-prefix=/site-menu when some live pages sit under another address:
 * a page not found at its own address on the live site is looked up again
 * with that prefix (/blog here, /site-menu/blog there):
 *   ... -- --source=https://health.mecknc.gov --live-prefix=/site-menu --only=/blog
 *
 * --like names a page on this site whose Meck Hero is the model: every new
 * hero copies its look (photo placement, gradient, band and text colors,
 * heading level and heading style) and the settings of the section it sits
 * in, and the page title band is hidden as on that page, so the hero title
 * is the page's only H1.
 *
 * What each hero gets from the live page's hero (section.usa-hero or
 * section.hero-with-textbox, the meck theme heroes):
 * - title: the hero heading (else the page title);
 * - text: the paragraphs of the hero's text box (plain text);
 * - up to two buttons from the text box (links to the live site become
 *   paths on this site);
 * - photo: the same Acquia DAM image, found by its Widen ID (as
 *   scripts/meck-www-sync.php does), else the page's own Image. A live photo
 *   with empty alt text stays decorative. Photo focus is left at the middle;
 *   editors can set it in the block form.
 *
 * The page copy pasted many live heroes into a Meck Text block as plain
 * markup (a <section> holding the hero photo, its text and its buttons).
 * When a hero is added, that pasted section is taken out of the text, so
 * the photo and text do not show twice; a Meck Text block left empty is
 * removed.
 *
 * Left alone: pages that already have any hero block (Meck Hero, Gradient
 * Hero, Department or Search hero, Services hero), pages whose live page has
 * no hero or does not exist, and pages without a layout of their own. A page
 * with no photo is listed, not changed (a Meck Hero needs a photo).
 *
 * The hero goes into the newest revision, in the same moderation state. When
 * a page has an unpublished draft newer than its published version, the
 * hero is added to both, so the published page shows it now and the draft
 * keeps it when published. Each changed page's Layout Builder draft
 * (tempstore) is cleared. Running it again changes nothing.
 */

use Drupal\Component\Utility\Html;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_component_base\LinkField;
use Drupal\media\Entity\Media;
use Drupal\meck_hero\Plugin\Block\MeckHeroBlock;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$dept_photos = in_array('--dept-photos', $args, TRUE);
$source = '';
$like = '';
$live_prefix = '';
$only = [];
foreach ($args as $arg) {
  $arg = (string) $arg;
  if (str_starts_with($arg, '--source=')) {
    $source = rtrim(substr($arg, 9), '/');
  }
  elseif (str_starts_with($arg, '--like=')) {
    $like = rtrim(substr($arg, 7), '/');
  }
  elseif (str_starts_with($arg, '--live-prefix=')) {
    $live_prefix = '/' . trim(substr($arg, 14), '/');
    $live_prefix = $live_prefix === '/' ? '' : $live_prefix;
  }
  elseif (str_starts_with($arg, '--only=')) {
    foreach (explode(',', substr($arg, 7)) as $p) {
      if (trim($p) !== '') {
        $only[] = rtrim(trim($p), '/') ?: '/';
      }
    }
  }
}
if (!preg_match('#^https://[a-z0-9.-]+\.mecknc\.gov$#i', $source)) {
  echo "Name the live site with --source=, for example --source=https://health.mecknc.gov\n";
  exit(1);
}
if (!\Drupal::service('plugin.manager.block')->hasDefinition('meck_hero')) {
  echo "Meck Hero is not installed on this site. Nothing changed.\n";
  return;
}

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$media_storage = $etm->getStorage('media');
$aliases = \Drupal::service('path_alias.manager');
$uuid = \Drupal::service('uuid');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$http = \Drupal::httpClient();
$hero_ids = ['meck_hero', 'meck_gradient_hero', 'meck_hero_dept', 'meck_hero_search', 'meck_services_hero'];
$source_host = strtolower((string) parse_url($source, PHP_URL_HOST));

// ------------------------------------------------------------- The model.
$node_for = static function (string $path) use ($aliases, $storage): ?object {
  $internal = $aliases->getPathByAlias($path);
  return preg_match('#^/node/(\d+)$#', $internal, $m) ? $storage->load($m[1]) : NULL;
};
$model = $like !== '' ? $node_for($like) : NULL;
$model_component = NULL;
$model_section = NULL;
if ($model && $model->hasField(OverridesSectionStorage::FIELD_NAME)) {
  foreach ($model->get(OverridesSectionStorage::FIELD_NAME)->getSections() as $s) {
    foreach ($s->getComponents() as $c) {
      if ($c->getPluginId() === 'meck_hero') {
        [$model_component, $model_section] = [$c, $s];
        break 2;
      }
    }
  }
}
if ($like !== '' && !$model_component) {
  echo "$like has no Meck Hero on this site. Nothing changed.\n";
  exit(1);
}
if ($model_component) {
  $mc = $model_component->get('configuration');
  $style = array_intersect_key($mc, array_flip(['heading_level', 'heading_display', 'photo_layout', 'gradient', 'band_color', 'text_color']));
  $hide_title = $model->hasField('field_page_title_color') ? (int) ($model->get('field_page_title_color')->hide_title ?? 0) : 1;
  echo "Model: $like (node/" . $model->id() . '): ' . implode(', ', array_map(fn($k, $v) => "$k=" . ($v === '' ? "''" : $v), array_keys($style), $style)) . '; section ' . $model_section->getLayoutId() . '; title band ' . ($hide_title ? 'hidden' : 'shown') . "\n\n";
}
else {
  if (!\Drupal::service('plugin.manager.core.layout')->hasDefinition('meck_full_width')) {
    echo "The Meck full-width section is not on this site. Name a model page with --like=. Nothing changed.\n";
    exit(1);
  }
  $mc = [];
  $style = ['heading_level' => '1', 'heading_display' => '2', 'photo_layout' => 'beside', 'gradient' => '', 'band_color' => '', 'text_color' => ''];
  $hide_title = 1;
  echo "Model: none; the standard look (photo beside the text, site gradient, H1 as Heading 2, full-width section, title band hidden)\n\n";
}

// ----------------------------------------------------------- Live heroes.
// The hero on a live page, or NULL (no hero), or FALSE (page not found).
$live_hero = static function (string $path) use ($http, $source, $source_host): array|null|false {
  $url = $source . ($path === '/' ? '/' : $path);
  for ($try = 1; ; $try++) {
    try {
      $res = $http->get($url, ['timeout' => 60, 'http_errors' => FALSE, 'headers' => ['Accept' => 'text/html']]);
      $status = $res->getStatusCode();
      if (($status >= 500 || $status === 429) && $try < 4) {
        sleep(5 * 3 ** ($try - 1));
        continue;
      }
      break;
    }
    catch (\GuzzleHttp\Exception\TransferException $e) {
      if ($try >= 4) {
        throw $e;
      }
      sleep(5 * 3 ** ($try - 1));
    }
  }
  if ($status !== 200) {
    return FALSE;
  }
  $doc = new \DOMDocument();
  @$doc->loadHTML('<?xml encoding="utf-8"?>' . (string) $res->getBody());
  $xp = new \DOMXPath($doc);
  $cls = static fn(string $c): string => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
  $hero = $xp->query('//main//section[' . $cls('usa-hero') . ' or ' . $cls('hero-with-textbox') . ']')->item(0);
  if (!$hero instanceof \DOMElement) {
    return NULL;
  }
  $text = static fn(?\DOMNode $n): string => $n ? trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $n->textContent))) : '';
  $box = $xp->query('.//*[' . $cls('usa-hero__callout') . ' or ' . $cls('hero-with-textbox__content') . ']', $hero)->item(0) ?? $hero;
  $paragraphs = [];
  foreach ($xp->query('.//p', $box) as $p) {
    if (($t = $text($p)) !== '') {
      $paragraphs[] = $t;
    }
  }
  $buttons = [];
  foreach ($xp->query('.//a[@href]', $box) as $a) {
    $label = $text($a);
    $href = trim($a->getAttribute('href'));
    // Links inside the paragraphs are part of the text, not buttons.
    if ($label === '' || $xp->query('ancestor::p', $a)->length) {
      continue;
    }
    $parts = parse_url($href);
    if (isset($parts['host']) && strtolower($parts['host']) === $source_host) {
      $href = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
    if (MeckHeroBlock::checkUrl($href) === NULL) {
      $buttons[] = ['text' => mb_substr($label, 0, 128), 'url' => $href];
    }
    if (count($buttons) === 2) {
      break;
    }
  }
  $img = $xp->query('.//img', $hero)->item(0);
  return [
    'title' => $text($xp->query('.//h1|.//h2', $box)->item(0)),
    'text' => implode("\n\n", $paragraphs),
    'buttons' => $buttons,
    'src' => $img instanceof \DOMElement ? html_entity_decode($img->getAttribute('src')) : '',
    'decorative' => $img instanceof \DOMElement && trim($img->getAttribute('alt')) === '',
  ];
};

// This site's image media for a Widen image URL (mecknc.widen.net/content/
// <external id>/...): the media with that external ID, else the DAM asset
// with that external ID, linked as media (as scripts/meck-www-sync.php does).
// When it finds nothing, $why says why (shown in the "No photo" list).
$widen = static function (string $src, ?string &$why = NULL) use ($media_storage, $apply): ?object {
  $why = NULL;
  if (!preg_match('~widen\.net/content/([a-z0-9]+)/[^/]+/([^?#]+)~i', $src, $m)) {
    $why = 'not a Widen image link';
    return NULL;
  }
  [, $ext, $file] = $m;
  $found = $media_storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.external_id' => $ext]);
  if ($found) {
    return reset($found);
  }
  if (!\Drupal::hasService('acquia_dam.client.factory')) {
    $why = 'the Acquia DAM module is not on this site';
    return NULL;
  }
  // Search the DAM by file name. Names with spaces need quotes, or the DAM
  // reads each word as its own search term; try the whole name, the name
  // without its extension, then (for names with no spaces) a prefix search.
  $name = str_replace('"', '', rawurldecode($file));
  $base = pathinfo($name, PATHINFO_FILENAME);
  $queries = array_unique(array_filter([
    'fn:"' . $name . '"',
    'fn:"' . $base . '"',
    '"' . $base . '"',
    str_contains($base, ' ') ? '' : 'fn:' . $base . '*',
  ]));
  $item = NULL;
  $errors = [];
  $seen = 0;
  foreach ($queries as $query) {
    try {
      $res = \Drupal::service('acquia_dam.client.factory')->getSiteClient()->search($query, '-created_date', 50);
    }
    catch (\Throwable $e) {
      $errors[] = $query . ': ' . get_class($e) . ': ' . $e->getMessage();
      continue;
    }
    foreach ($res['items'] ?? [] as $candidate) {
      $seen++;
      if (($candidate['external_id'] ?? '') === $ext) {
        $item = $candidate;
        break 2;
      }
    }
  }
  if ($item === NULL) {
    $why = $errors
      ? 'DAM search failed: ' . implode(' | ', $errors)
      : "DAM search by file name found $seen asset(s), none with Widen ID $ext";
    return NULL;
  }
  $found = $media_storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.asset_id' => $item['id']]);
  if ($found) {
    return reset($found);
  }
  $media = Media::create([
    'bundle' => 'acquia_dam_image',
    'name' => $item['filename'] ?? $base,
    'acquia_dam_asset_id' => ['asset_id' => $item['id'], 'version_id' => $item['version_id'] ?? NULL, 'external_id' => $ext],
    'status' => 1,
    'uid' => 1,
  ]);
  if ($apply) {
    $media->save();
  }
  return $media;
};

// A new hero section, like the model's.
$hero_section = static function (array $hero, object $media, string $label) use ($uuid, $mc, $style, $model_section, $model_component): Section {
  $conf = [
    'id' => 'meck_hero',
    'label' => mb_substr($label, 0, 120),
    'provider' => 'meck_hero',
    'label_display' => '0',
    'title' => $hero['title'],
    'text' => $hero['text'],
    'media_uuid' => (string) $media->uuid(),
    'decorative' => $hero['decorative'],
    'primary_text' => $hero['buttons'][0]['text'] ?? '',
    'primary_url' => $hero['buttons'][0]['url'] ?? '',
    'secondary_text' => $hero['buttons'][1]['text'] ?? '',
    'secondary_url' => $hero['buttons'][1]['url'] ?? '',
    'focus_x' => NULL,
    'focus_y' => NULL,
    'focus_mode' => '',
  ] + $style + $mc;
  if (!$model_section) {
    $section = new Section('meck_full_width', ['label' => 'Hero', 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove']);
    $section->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
    $section->appendComponent(new SectionComponent($uuid->generate(), 'column_one', $conf));
    return $section;
  }
  $section = new Section($model_section->getLayoutId(), $model_section->getLayoutSettings(), [], $model_section->getThirdPartySettings('lb_plus') ? ['lb_plus' => ['uuid' => $uuid->generate()] + $model_section->getThirdPartySettings('lb_plus')] : []);
  $section->appendComponent(new SectionComponent($uuid->generate(), $model_component->getRegion(), $conf));
  return $section;
};

// Takes the live hero that the page copy pasted into a Meck Text block (a
// <section> holding the hero photo $src) out of $sections. Returns how many
// were taken out. A wrapper holding nothing else goes with it; a Meck Text
// block left with no text and no media is removed, and so is a section
// left with no blocks.
$strip_pasted = static function (array &$sections, string $src): int {
  if (!preg_match('~widen\.net/content/([a-z0-9]+)/~i', $src, $m)) {
    return 0;
  }
  $needle = '/content/' . $m[1] . '/';
  $removed = 0;
  foreach ($sections as $delta => $section) {
    foreach ($section->getComponents() as $component) {
      if ($component->getPluginId() !== 'meck_text') {
        continue;
      }
      $conf = $component->get('configuration');
      $html = (string) ($conf['data']['text']['value'] ?? '');
      if (stripos($html, $needle) === FALSE) {
        continue;
      }
      $doc = Html::load($html);
      $xp = new \DOMXPath($doc);
      $hit = NULL;
      foreach ($xp->query('//section') as $candidate) {
        foreach ($candidate->getElementsByTagName('img') as $img) {
          if (stripos($img->getAttribute('src'), $needle) !== FALSE) {
            $hit = $candidate;
            break 2;
          }
        }
      }
      if (!$hit) {
        continue;
      }
      $only_child = static function (\DOMNode $n): bool {
        foreach ($n->parentNode->childNodes as $sibling) {
          if ($sibling !== $n && ($sibling instanceof \DOMElement || trim($sibling->textContent) !== '')) {
            return FALSE;
          }
        }
        return TRUE;
      };
      while ($hit->parentNode instanceof \DOMElement && $hit->parentNode->nodeName === 'div' && $only_child($hit)) {
        $hit = $hit->parentNode;
      }
      $hit->parentNode->removeChild($hit);
      $left = Html::serialize($doc);
      $removed++;
      if (trim(strip_tags($left, '<img><iframe><video><table><drupal-media><svg><form><embed><object>')) === '') {
        $section->removeComponent($component->getUuid());
        if (!$section->getComponents()) {
          unset($sections[$delta]);
        }
        continue;
      }
      $conf['data']['text']['value'] = $left;
      $component->setConfiguration($conf);
    }
  }
  return $removed;
};

// Saves $sections as a new revision of $revision, in the same state.
$save_layout = static function (object $revision, array $sections, string $log): void {
  $state = $revision->hasField('moderation_state') ? $revision->get('moderation_state')->value : NULL;
  $revision->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
  $revision->setNewRevision(TRUE);
  $revision->setRevisionLogMessage($log);
  $revision->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  if ($state) {
    $revision->set('moderation_state', $state);
  }
  $revision->save();
};

// The Hero, department home blocks of a revision that have no photo.
$dept_missing = static function (object $revision): array {
  $out = [];
  foreach ($revision->get(OverridesSectionStorage::FIELD_NAME)->getSections() as $s) {
    foreach ($s->getComponents() as $c) {
      if ($c->getPluginId() === 'meck_hero_dept' && trim((string) ($c->get('configuration')['data']['bg_media'] ?? '')) === '') {
        $out[] = $c;
      }
    }
  }
  return $out;
};

// All the Hero, department home blocks of a revision.
$dept_blocks = static function (object $revision): array {
  $out = [];
  foreach ($revision->get(OverridesSectionStorage::FIELD_NAME)->getSections() as $s) {
    foreach ($s->getComponents() as $c) {
      if ($c->getPluginId() === 'meck_hero_dept') {
        $out[] = $c;
      }
    }
  }
  return $out;
};

$add_hero = static function (object $revision, Section $section, string $log, string $src = '') use ($hide_title, $strip_pasted): void {
  $sections = $revision->get(OverridesSectionStorage::FIELD_NAME)->getSections();
  $strip_pasted($sections, $src);
  $state = $revision->hasField('moderation_state') ? $revision->get('moderation_state')->value : NULL;
  $revision->set(OverridesSectionStorage::FIELD_NAME, array_merge([$section], array_values($sections)));
  if ($hide_title && $revision->hasField('field_page_title_color')) {
    $revision->set('field_page_title_color', ['value' => $revision->get('field_page_title_color')->value, 'hide_title' => 1]);
  }
  $revision->setNewRevision(TRUE);
  $revision->setRevisionLogMessage($log);
  $revision->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  if ($state) {
    $revision->set('moderation_state', $state);
  }
  $revision->save();
};

// ----------------------------------------------------------------- Pages.
$has_hero = static function (object $node) use ($hero_ids): bool {
  foreach ($node->get(OverridesSectionStorage::FIELD_NAME)->getSections() as $s) {
    foreach ($s->getComponents() as $c) {
      if (in_array($c->getPluginId(), $hero_ids, TRUE)) {
        return TRUE;
      }
    }
  }
  return FALSE;
};

$front = (string) $aliases->getAliasByPath((string) \Drupal::config('system.site')->get('page.front'));
$ids = $storage->getQuery()->accessCheck(FALSE)->sort('nid')->execute();
$tally = ['changed' => 0, 'has hero' => 0, 'no live hero' => 0, 'not on live' => 0, 'no own layout' => 0, 'no photo' => 0, 'failed' => 0];
$lists = ['no photo' => [], 'no own layout' => [], 'failed' => []];
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
      continue;
    }
    $path = $aliases->getAliasByPath('/node/' . $node->id());
    if ($only && !in_array($path, $only, TRUE)) {
      continue;
    }
    if (!str_starts_with($path, '/') || str_starts_with($path, '/node/')) {
      // No address of its own: nothing on the live site to compare.
      $tally['not on live']++;
      continue;
    }
    $latest_id = $storage->getLatestRevisionId($node->id());
    $latest = $latest_id && $latest_id != $node->getRevisionId() ? $storage->loadRevision($latest_id) : NULL;
    if ($dept_photos && ($dept_blocks($node) || ($latest && $dept_blocks($latest)))) {
      // A Hero, department home: give it the live hero's photo when it has
      // none and the live hero's buttons when it has none, and take the
      // pasted copy of the live hero out of the page text.
      $hero = NULL;
      try {
        $hero = $live_hero($path);
        if (!is_array($hero) && $path === $front) {
          $hero = $live_hero('/');
        }
      }
      catch (\Throwable $e) {
        $tally['failed']++;
        $lists['failed'][] = "$path (" . $e->getMessage() . ')';
        continue;
      }
      $src = is_array($hero) ? $hero['src'] : '';
      $why = NULL;
      $needs_photo = (bool) ($dept_missing($node) || ($latest && $dept_missing($latest)));
      $media = $needs_photo && $src !== '' ? $widen($src, $why) : NULL;
      if ($needs_photo && !$media) {
        $tally['no photo']++;
        $lists['no photo'][] = $path . ' (Hero, department home: ' . ($src !== '' ? 'live photo ' . $src . ($why ? "\n      why: $why" : '') : "no hero photo on $source") . ')';
      }
      $buttons = [];
      foreach (is_array($hero) ? $hero['buttons'] : [] as $button) {
        if (class_exists(LinkField::class) && LinkField::safe($button['url']) !== NULL) {
          $buttons[] = $button;
        }
      }
      // Changes one revision's sections; returns what it did.
      $fix = static function (array &$sections) use ($media, $buttons, $src, $strip_pasted): array {
        $did = [];
        foreach ($sections as $s) {
          foreach ($s->getComponents() as $c) {
            if ($c->getPluginId() !== 'meck_hero_dept') {
              continue;
            }
            $conf = $c->get('configuration');
            $data = (array) ($conf['data'] ?? []);
            if ($media && trim((string) ($data['bg_media'] ?? '')) === '') {
              $data['bg_media'] = (string) $media->uuid();
              $did['photo'] = 'photo ' . $media->label();
            }
            if ($buttons && trim((string) ($data['button1_text'] ?? '')) === '' && trim((string) ($data['button2_text'] ?? '')) === '') {
              foreach (array_values($buttons) as $i => $button) {
                $data['button' . ($i + 1) . '_text'] = $button['text'];
                $data['button' . ($i + 1) . '_link'] = $button['url'];
              }
              $did['buttons'] = count($buttons) . ' button(s) from the live hero';
            }
            $conf['data'] = $data;
            $c->setConfiguration($conf);
          }
        }
        // Only when this page's hero shows that photo, so nothing is lost.
        $shows = FALSE;
        foreach ($sections as $s) {
          foreach ($s->getComponents() as $c) {
            $shows = $shows || ($c->getPluginId() === 'meck_hero_dept' && trim((string) ($c->get('configuration')['data']['bg_media'] ?? '')) !== '');
          }
        }
        if ($shows && $strip_pasted($sections, $src)) {
          $did['pasted'] = 'pasted copy of the hero taken out of the text';
        }
        return $did;
      };
      $copy = static fn(object $revision): array => array_map(static fn(Section $s): Section => Section::fromArray($s->toArray()), $revision->get(OverridesSectionStorage::FIELD_NAME)->getSections());
      $plan = [];
      foreach (array_filter([$node, $latest]) as $revision) {
        $sections = $copy($revision);
        if ($did = $fix($sections)) {
          $plan[] = [$revision, $sections, $did];
        }
      }
      if (!$plan) {
        $tally['has hero']++;
        continue;
      }
      $tally['changed']++;
      echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $path . ' [Hero, department home: ' . implode('; ', $plan[0][2]) . (count($plan) > 1 ? '; also in its newer draft' : '') . "]\n";
      if ($apply) {
        $media && $media->isNew() && $media->save();
        foreach ($plan as [$revision, $sections, $did]) {
          $save_layout($revision, $sections, 'Hero, department home: ' . implode('; ', $did) . ' (from the hero on ' . $source . $path . ').');
        }
        foreach (['default', 'full'] as $mode) {
          foreach (['', '.' . $node->language()->getId()] as $lang) {
            $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
          }
        }
      }
      continue;
    }
    if ($has_hero($node) && (!$latest || $has_hero($latest))) {
      $tally['has hero']++;
      continue;
    }
    $live_path = $path;
    try {
      $hero = $live_hero($path);
      if ($hero === FALSE && $live_prefix !== '') {
        $live_path = $live_prefix . $path;
        $hero = $live_hero($live_path);
      }
    }
    catch (\Throwable $e) {
      $tally['failed']++;
      $lists['failed'][] = "$path (" . $e->getMessage() . ')';
      continue;
    }
    if ($hero === FALSE) {
      $tally['not on live']++;
      continue;
    }
    if ($hero === NULL) {
      $tally['no live hero']++;
      continue;
    }
    if (!$node->get(OverridesSectionStorage::FIELD_NAME)->getSections()) {
      $tally['no own layout']++;
      $lists['no own layout'][] = $path;
      continue;
    }
    $notes = [];
    $why = NULL;
    $media = $hero['src'] !== '' ? $widen($hero['src'], $why) : NULL;
    if (!$media && $node->hasField('field_image') && ($own = $node->get('field_image')->entity)) {
      $media = $own;
      $notes[] = "photo: the page's own Image (live photo not found in DAM" . ($why ? ": $why" : '') . ')';
    }
    if (!$media) {
      $tally['no photo']++;
      $lists['no photo'][] = $path . ($hero['src'] !== '' ? ' (live photo ' . $hero['src'] . ')' : '') . ($why ? "\n      why: $why" : '');
      continue;
    }
    if ($hero['title'] === '') {
      $hero['title'] = (string) $node->label();
      $notes[] = 'title: the page title';
    }
    if ($hero['buttons']) {
      $notes[] = count($hero['buttons']) . ' button(s)';
    }
    if ($live_path !== $path) {
      $notes[] = 'live page: ' . $live_path;
    }
    if ($latest) {
      $notes[] = 'also added to its newer draft';
    }
    // On copies, so the page's own sections stay whole until it is saved.
    $probe = array_map(static fn(Section $s): Section => Section::fromArray($s->toArray()), $node->get(OverridesSectionStorage::FIELD_NAME)->getSections());
    if ($strip_pasted($probe, $hero['src'])) {
      $notes[] = 'pasted copy of the hero taken out of the text';
    }
    $tally['changed']++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $path . ' "' . $hero['title'] . '"' . ($notes ? ' [' . implode('; ', $notes) . ']' : '') . "\n";
    if (!$apply) {
      continue;
    }
    $log = 'Meck Hero added' . ($like !== '' ? ", like the hero on $like," : '') . ' from the hero on ' . $source . $live_path . '.';
    $media->isNew() && $media->save();
    // The published (default) revision first, then a newer draft, so the
    // draft stays the latest revision.
    if (!$has_hero($node)) {
      $add_hero($node, $hero_section($hero, $media, (string) $node->label()), $log, $hero['src']);
    }
    if ($latest && !$has_hero($latest)) {
      $add_hero($latest, $hero_section($hero, $media, (string) $node->label()), $log, $hero['src']);
    }
    foreach (['default', 'full'] as $mode) {
      foreach (['', '.' . $node->language()->getId()] as $lang) {
        $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
      }
    }
  }
  $storage->resetCache($chunk);
}

echo "\n" . ($apply ? 'Changed' : 'Would change') . ' ' . $tally['changed'] . ' page(s).' . ($apply ? '' : ' Dry run: nothing saved. Add --apply to save.') . "\n";
echo 'Left alone: ' . $tally['has hero'] . ' with a hero already, ' . $tally['no live hero'] . ' with no hero on ' . $source . ', ' . $tally['not on live'] . " not on that site.\n";
foreach ($lists as $what => $paths) {
  if ($paths) {
    echo "\n" . ucfirst($what) . ' (' . count($paths) . "), not changed:\n  " . implode("\n  ", $paths) . "\n";
  }
}
