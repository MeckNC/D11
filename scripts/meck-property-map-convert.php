<?php

/**
 * @file
 * Property pages: pasted Google Maps iframes => the Responsive Google Map block.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-property-map-convert.php            (dry run)
 *   drush php:script scripts/meck-property-map-convert.php -- --apply
 *   ... -- --types=meck_historic_property,meck_park   (default both)
 *
 * Historic property pages migrated from hl.mecknc.gov carry the old site's
 * small map: a Google Maps <iframe> pasted into a Meck Text block. For each
 * such page this:
 * - takes the iframe out of the text (and its wrapper when that held only
 *   the map); a text block left empty is removed,
 * - puts a Responsive Google Map block (the county's accessible map
 *   component: 16:9, skip link, address, Open in Google Maps and
 *   Get directions) in a new full-width section right after it, with the
 *   same map (the iframe's address), titled "Map of <page>" and the
 *   page's address as its location, under the heading "Map".
 *
 * Pages with no pasted map are left alone. Each changed page gets a new
 * revision in the same moderation state; its Layout Builder draft is cleared.
 */

use Drupal\Component\Utility\Html;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);
$types = ['meck_historic_property', 'meck_park'];
foreach ($args as $arg) {
  if (str_starts_with($arg, '--types=')) {
    $types = array_filter(array_map('trim', explode(',', substr($arg, 8))));
  }
}
if (!\Drupal::moduleHandler()->moduleExists('responsive_google_map')) {
  echo "Responsive Google Map is not enabled here: nothing to do.\n";
  return;
}

$uuid = \Drupal::service('uuid');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$pattern = '~<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']*google\.[a-z.]+/maps[^"\']*)["\'][^>]*>\s*</iframe>~i';

/**
 * The text without its map iframes, and the first map URL.
 */
$strip = static function (string $html) use ($pattern): array {
  if (!preg_match($pattern, $html, $m)) {
    return [$html, ''];
  }
  $src = Html::decodeEntities($m[1]);
  $doc = Html::load($html);
  $xpath = new \DOMXPath($doc);
  foreach (iterator_to_array($xpath->query('//iframe')) as $iframe) {
    if (!preg_match('~google\.[a-z.]+/maps~i', (string) $iframe->getAttribute('src'))) {
      continue;
    }
    $node = $iframe;
    // Remove wrappers that held only the map.
    while (($parent = $node->parentNode) && $parent->nodeName !== 'body' && trim($parent->textContent) === '' && $parent->getElementsByTagName('img')->length === 0 && $parent->getElementsByTagName('iframe')->length === 1) {
      $node = $parent;
    }
    $node->parentNode->removeChild($node);
  }
  return [trim(Html::serialize($doc)), $src];
};

$count = 0;
$ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', $types, 'IN')->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
      continue;
    }
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $new_sections = [];
    $found = '';
    foreach ($sections as $section) {
      $new_sections[] = $section;
      $section_src = '';
      foreach ($section->getComponents() as $cuuid => $component) {
        if ($component->getPluginId() !== 'meck_text') {
          continue;
        }
        $config = $component->get('configuration');
        $html = (string) ($config['data']['text']['value'] ?? '');
        if (stripos($html, '<iframe') === FALSE) {
          continue;
        }
        [$clean, $src] = $strip($html);
        if ($src === '') {
          continue;
        }
        $section_src = $section_src ?: $src;
        if (trim(strip_tags($clean, '<img><iframe><video><table>')) === '') {
          $section->removeComponent($cuuid);
        }
        else {
          $config['data']['text']['value'] = $clean;
          $component->setConfiguration($config);
        }
      }
      if ($section_src === '' || $found !== '') {
        continue;
      }
      $found = $section_src;
      $address = class_exists('\Drupal\meck_property_page\PropertyData') ? \Drupal\meck_property_page\PropertyData::addressLines($node) : [];
      $map_section = new Section('meck_one_column', ['label' => 'Map']);
      $map_section->appendComponent(new SectionComponent($uuid->generate(), 'column_one', [
        'id' => 'responsive_google_map',
        'label' => 'Map',
        'label_display' => '0',
        'provider' => 'responsive_google_map',
        'heading' => 'Map',
        'heading_level' => '2',
        'heading_display' => '',
        'heading_highlight' => '',
        'heading_center' => FALSE,
        'heading_none' => FALSE,
        'map' => [
          'source' => $section_src,
          'title' => 'Map of ' . $node->label(),
          'location' => implode("\n", $address),
          'zoom' => 0,
          'map_type' => 'roadmap',
          'aspect' => '16x9',
          'height' => 450,
          'directions' => TRUE,
          'click_to_load' => FALSE,
        ],
        'width' => 'full',
      ]));
      $new_sections[] = $map_section;
    }
    if ($found === '') {
      continue;
    }
    $count++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $node->label() . "\n";
    if ($apply) {
      $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
      $node->set(OverridesSectionStorage::FIELD_NAME, $new_sections);
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Pasted Google map replaced by the Responsive Google Map block.');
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
  }
  $storage->resetCache($chunk);
}
echo "\n" . ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . "\n";
