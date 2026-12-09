<?php

/**
 * @file
 * Historic property pages: headed sections and a map as wide as the text.
 *
 * Usage (on the HLC site):
 *   drush php:script scripts/meck-historic-page-sections.php            (dry run)
 *   drush php:script scripts/meck-historic-page-sections.php -- --apply
 *
 * Natascha, Dec. 9, 2026: on the landmark pages the map was too large, the
 * long text had no heading, and the address sat under the map. On every
 * Meck Historic Property page with a layout of its own this:
 * - adds a "Property History" heading above the long text: the first section
 *   after the hero whose only text block is one Meck Text without a heading
 *   of its own. The heading looks like the page's "Property Quick Links"
 *   heading (an H2 shown as heading 5) and goes at the top of that text, so
 *   it keeps a heading's usual space above the first paragraph. Where the
 *   text's format would strip the heading's class, a copy of the "Property
 *   Quick Links" heading block with the words changed goes above the text
 *   instead;
 * - sets every Responsive Google Map on the page to "Same width as the
 *   text" and "Location text and links: Above the map"
 *   (responsive_google_map 1.3.0), and gives its heading the look of the
 *   other two section headings (H2 shown as heading 5);
 * - keeps a map in an Embed code or Meck Text block (Trolley Walk's My
 *   Maps map) within the width of the text.
 * - gives "Property History" the same space above it as the map heading has
 *   (Natascha, Dec. 9): the section above the long text gets Small outer
 *   spacing, the long text's section none, the map's section Medium. Only
 *   on the usual page (links, long text, map, in that order); others are
 *   listed.
 *
 * A page with no long text section gets no "Property History" heading and
 * is listed; so is a page whose long text already starts with a heading.
 * Pages already changed are left alone, so the script can be run again.
 * Each changed page gets a new revision in the same moderation state; its
 * Layout Builder draft is cleared.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\SectionComponent;

$apply = in_array('--apply', $extra ?? [], TRUE);
$heading_text = 'Property History';
// Renamed "Property Overview" by meck-historic-overview-heading.php; both
// names are recognized.
$links_text = 'Property Quick Links';
$measure = 'max-width: 46rem;';

if (!array_key_exists('text', \Drupal\responsive_google_map\BlockWidth::options())) {
  echo "Responsive Google Map 1.3.0 is not on this site (no \"Same width as the text\"). Nothing done.\n";
  return;
}
$uuid = \Drupal::service('uuid');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');

// The text of a Meck Text block, and what it holds.
$text_of = static fn(SectionComponent $c): string => (string) ($c->get('configuration')['data']['text']['value'] ?? '');
$plain = static fn(string $html): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
$is_heading_only = static fn(string $html): bool => (bool) preg_match('~^\s*<h[1-6]\b[^>]*>.*?</h[1-6]>\s*$~is', $html);
$sorted = static function ($section): array {
  $components = $section->getComponents();
  uasort($components, static fn(SectionComponent $a, SectionComponent $b): int => $a->getWeight() <=> $b->getWeight());
  return $components;
};

$ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'meck_historic_property')->sort('nid')->execute();
$count = 0;
$tally = ['heading' => 0, 'maps' => 0, 'embeds' => 0, 'space' => 0];
$listed = [];
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $where = 'node/' . $node->id() . ' ' . $node->toUrl()->toString();
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME) || !($sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections())) {
      $listed[] = "NO LAYOUT OF ITS OWN $where";
      continue;
    }
    $done = [];

    // 1. The maps.
    $has_map = FALSE;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        $conf = $component->get('configuration');
        if ($component->getPluginId() === 'responsive_google_map') {
          $has_map = TRUE;
          $new = ['width' => 'text', 'info_position' => 'above', 'heading_display' => '5'];
          // A heading an editor hid or restyled keeps its look.
          if (!in_array((string) ($conf['heading_display'] ?? ''), ['', '5'], TRUE)) {
            unset($new['heading_display']);
          }
          if (array_intersect_key($conf, $new) != $new) {
            $component->setConfiguration($new + $conf);
            $tally['maps']++;
            $done['map'] = 'map as wide as the text, address above it';
          }
          continue;
        }
        // A map pasted as an iframe (Embed code, or Meck Text where Embed
        // code is not installed): its 100%-wide box stops at the text width.
        $key = $component->getPluginId() === 'meck_embed_code' ? ['code'] : ($component->getPluginId() === 'meck_text' ? ['data', 'text', 'value'] : NULL);
        $html = $key ? (string) \Drupal\Component\Utility\NestedArray::getValue($conf, $key) : '';
        if ($html !== '' && preg_match('~<iframe\b[^>]*google\.[a-z.]+/maps~i', $html)) {
          $has_map = TRUE;
          $box = '<div style="position: relative; width: 100%; padding-bottom: 56.25%;">';
          if (str_contains($html, $box) && !str_contains($html, $measure)) {
            // The box is 16:9 by its padding, which is a share of its
            // parent's width, so the limit goes on a wrapper around it.
            $html = preg_replace('~' . preg_quote($box, '~') . '(.*?</iframe>\s*)</div>~is', '<div style="' . $measure . '">' . $box . '$1</div></div>', $html, 1);
            \Drupal\Component\Utility\NestedArray::setValue($conf, $key, $html);
            $component->setConfiguration($conf);
            $tally['embeds']++;
            $done['embed'] = 'embedded map as wide as the text';
          }
        }
      }
    }

    // 2. The "Property History" heading.
    $links_heading = NULL;
    $already = FALSE;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() !== 'meck_text') {
          continue;
        }
        $html = $text_of($component);
        if (!$is_heading_only($html)) {
          // The words inside a longer text are not this script's heading.
          continue;
        }
        if (strcasecmp($plain($html), $heading_text) === 0) {
          $already = TRUE;
        }
        elseif (strcasecmp($plain($html), $links_text) === 0 || strcasecmp($plain($html), 'Property Overview') === 0) {
          $links_heading ??= $component;
        }
      }
    }
    $why = '';
    if (!$already) {
      $target = NULL;
      foreach ($sections as $delta => $section) {
        $components = $sorted($section);
        $first = reset($components);
        if ($delta === 0 || !$first || $first->getPluginId() !== 'meck_text') {
          continue;
        }
        $texts = array_filter($components, static fn(SectionComponent $c): bool => $c->getPluginId() === 'meck_text');
        $others = array_diff(array_map(static fn(SectionComponent $c): string => $c->getPluginId(), $components), ['meck_text', 'responsive_youtube', 'responsive_photo_gallery']);
        $html = $text_of($first);
        if (count($texts) !== 1 || $others || $plain($html) === '' || preg_match('~<iframe\b~i', $html)) {
          continue;
        }
        if (preg_match('~^\s*<(h[1-6])\b[^>]*>(.*?)</\1>~is', $html, $m)) {
          // Its own heading; "Property History" from an earlier run is fine.
          $why = strcasecmp($plain($m[2]), $heading_text) === 0 ? 'done' : 'its long text already starts with a heading';
          break;
        }
        $target = [$section, $first];
        break;
      }
      $h2 = '<h2 class="meckco-heading-5">' . $heading_text . '</h2>';
      $body_conf = $target ? $target[1]->get('configuration') : [];
      $format = (string) ($body_conf['data']['text']['format'] ?? '');
      if ($target && $format !== '' && str_contains((string) check_markup($h2, $format), 'meckco-heading-5')) {
        // At the top of the long text itself.
        $body_conf['data']['text']['value'] = $h2 . "\n" . $body_conf['data']['text']['value'];
        $target[1]->setConfiguration($body_conf);
        $tally['heading']++;
        $done['heading'] = '"' . $heading_text . '" heading';
      }
      elseif ($target) {
        [$section, $first] = $target;
        $conf = $links_heading ? $links_heading->get('configuration') : [
          'id' => 'meck_text',
          'label_display' => '0',
          'provider' => 'meck_text',
          'data' => ['text' => ['value' => '<h2 class="meckco-heading-5">' . $links_text . '</h2>', 'format' => 'full_html'], 'bg_color' => '', 'text_color' => '', 'use_palette_colors' => FALSE],
        ];
        $conf['label'] = $heading_text;
        $conf['data']['text']['value'] = str_ireplace([$links_text, 'Property Overview'], $heading_text, (string) $conf['data']['text']['value']);
        // First in the long text's region: insertComponent() moves the text
        // and what follows it down (appendComponent() would put it last).
        $section->insertComponent(0, new SectionComponent($uuid->generate(), $first->getRegion(), $conf));
        $tally['heading']++;
        $done['heading'] = '"' . $heading_text . '" heading (its own block)';
      }
      elseif ($why === '') {
        $why = 'no long text section';
      }
      if (!$target && $why !== 'done') {
        $listed[] = "NO \"$heading_text\" HEADING ($why) $where";
      }
    }

    // 3. The same space above "Property History" as above the map heading.
    // What sits above each heading is the section before it, so three
    // sections get set spacing: the one above the long text Small, the long
    // text's own none, the map's Medium. On a computer that is 62px above
    // "Property History" and 59px above "Map"; on a phone 56px and 52px.
    $keys = array_keys($sections);
    $history = NULL;
    foreach ($keys as $i => $delta) {
      foreach ($sections[$delta]->getComponents() as $component) {
        if ($component->getPluginId() === 'meck_text' && preg_match('~^\s*<(h[1-6])\b[^>]*>(.*?)</\1>~is', $text_of($component), $m) && strcasecmp($plain($m[2]), $heading_text) === 0) {
          $history = $i;
          break 2;
        }
      }
    }
    if ($history !== NULL) {
      $is_map = static function ($section): bool {
        foreach ($section->getComponents() as $c) {
          $conf = $c->get('configuration');
          if ($c->getPluginId() === 'responsive_google_map' || preg_match('~<iframe\b[^>]*google\.[a-z.]+/maps~i', (string) ($conf['code'] ?? '') . (string) ($conf['data']['text']['value'] ?? ''))) {
            return TRUE;
          }
        }
        return FALSE;
      };
      $space = static function ($section, string $outer) use (&$done): void {
        $settings = $section->getLayoutSettings();
        if (($settings['spacing_outer'] ?? '') !== $outer || ($settings['spacing_inner'] ?? '') !== 'remove') {
          $section->setLayoutSettings(['spacing_outer' => $outer, 'spacing_inner' => 'remove'] + $settings);
          $done['space'] = 'same space above the headings';
        }
      };
      // The section above: only the usual one, which ends with the links.
      $above = $history > 0 ? $sections[$keys[$history - 1]] : NULL;
      $above_ids = $above ? array_map(static fn(SectionComponent $c): string => $c->getPluginId(), $above->getComponents()) : [];
      // The next section that holds anything: the map, on the usual page.
      $below = NULL;
      foreach (array_slice($keys, $history + 1) as $delta) {
        if ($sections[$delta]->getComponents()) {
          $below = $sections[$delta];
          break;
        }
      }
      if ($history > 1 && in_array('meck_quick_links', $above_ids, TRUE) && $below && $is_map($below)) {
        $space($above, 'sm');
        $space($sections[$keys[$history]], 'remove');
        $space($below, 'md');
      }
      else {
        $listed[] = "SPACE ABOVE THE HEADINGS NOT SET (sections in another order) $where";
      }
    }
    if (!$has_map) {
      $listed[] = "NO MAP ON THE PAGE $where";
    }
    if (!$done) {
      continue;
    }
    $tally['space'] += isset($done['space']) ? 1 : 0;
    $count++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . $where . ' [' . implode('; ', $done) . "]\n";
    if (!$apply) {
      continue;
    }
    $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
    $node->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Property History heading; map as wide as the text, with the address above it; same space above both headings.');
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    if ($state) {
      $node->set('moderation_state', $state);
    }
    $node->save();
    foreach (['default', 'full'] as $mode) {
      foreach (['', '.' . $node->language()->getId()] as $lang) {
        $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
      }
    }
  }
  $storage->resetCache($chunk);
}
if ($listed) {
  echo "\nTo look at by hand:\n" . implode("\n", $listed) . "\n";
}
echo "\n" . count($ids) . " page(s) read. Headings: {$tally['heading']}. Maps: {$tally['maps']}. Embedded maps: {$tally['embeds']}. Spacing: {$tally['space']}.\n";
echo ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . "\n";
