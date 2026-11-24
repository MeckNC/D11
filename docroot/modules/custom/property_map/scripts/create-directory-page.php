<?php

/**
 * @file
 * Creates ONLY a new unpublished Basic page from an explicitly supplied JSON file.
 *
 * Run through Drush php:script on the intended site after reviewing the dataset:
 * PROPERTY_MAP_SEED_JSON=/absolute/directory.json drush php:script path/to/this.php
 * Never run automatically during module installation. No remote requests are made.
 */

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\property_map\DirectoryData;

if (!\Drupal::moduleHandler()->moduleExists('property_map')) {
  throw new RuntimeException('Enable property_map first. This helper installs nothing.');
}
$path = getenv('PROPERTY_MAP_SEED_JSON');
if (!$path || !is_readable($path)) {
  throw new RuntimeException('Set PROPERTY_MAP_SEED_JSON to a readable, reviewed JSON file.');
}
$input = json_decode(file_get_contents($path), TRUE, 64, JSON_THROW_ON_ERROR);
if (!is_array($input) || empty($input['title']) || empty($input['locations']) || !is_array($input['locations'])) {
  throw new RuntimeException('JSON requires title, categories (array of labels), and locations (nonempty array).');
}
if (!NodeType::load('page')) {
  throw new RuntimeException('Basic page (page) bundle does not exist. No configuration changed.');
}
$display = EntityViewDisplay::load('node.page.default');
if (!$display || !$display->isLayoutBuilderEnabled() || !$display->isOverridable()) {
  throw new RuntimeException('Basic page default display must already have Layout Builder and per-page overrides enabled. This helper refuses to change shared display configuration.');
}
$labels = array_values(array_unique(array_filter(array_map('trim', (array) ($input['categories'] ?? [])))));
if (!$labels) {
  throw new RuntimeException('Provide at least one category label.');
}
$categories = DirectoryData::categories(implode("\n", $labels));
$idsByLabel = array_flip($categories);
$data = DirectoryData::normalize([
  'heading' => trim((string) ($input['heading'] ?? $input['title'])),
  'heading_level' => '2',
  'categories' => implode("\n", $labels),
  'batch_size' => (int) ($input['batch_size'] ?? 10),
]);
foreach ($input['locations'] as $i => $record) {
  if (!is_array($record) || trim($record['name'] ?? '') === '' || trim($record['address'] ?? '') === '' || !isset($idsByLabel[$record['category'] ?? ''])) {
    throw new RuntimeException('Every record needs name, address and category matching a provided label. Invalid index: ' . $i);
  }
  $url = trim((string) ($record['url'] ?? ''));
  if ($url !== '' && !DirectoryData::safeUrl($url)) {
    throw new RuntimeException('Unsafe URL at index ' . $i);
  }
  $lat = (string) ($record['latitude'] ?? '');
  $lng = (string) ($record['longitude'] ?? '');
  if (($lat !== '' || $lng !== '') && !DirectoryData::coordinatesValid($lat, $lng)) {
    throw new RuntimeException('Provide both valid independent coordinates or neither at index ' . $i);
  }
  // Google-derived coordinates must NEVER be supplied as permanent overrides.
  if (($lat !== '' || $lng !== '') && empty($input['independent_coordinates_confirmed'])) {
    throw new RuntimeException('Coordinate overrides require independent_coordinates_confirmed: true and documented non-Google provenance.');
  }
  $data['locations'][] = [
    'id' => \Drupal::service('uuid')->generate(),
    'name' => trim((string) $record['name']),
    'address' => trim((string) $record['address']),
    'description' => trim((string) ($record['description'] ?? '')),
    'category' => $idsByLabel[$record['category']],
    'url' => $url,
    'node_uuid' => '',
    'media_uuid' => '',
    'alt' => '',
    'latitude' => $lat,
    'longitude' => $lng,
    'weight' => $i,
    // Direct seeding never invokes the on-save geocoder or paid APIs.
    'geocode_hash' => hash('sha256', trim((string) $record['address'])),
  ];
}
$component = \Drupal::service('uuid')->generate();
$section = new Section('layout_onecol');
$section->appendComponent(new SectionComponent($component, 'content', [
  'id' => 'property_map',
  'label' => $data['heading'],
  'label_display' => '0',
  'instance' => \Drupal::service('uuid')->generate(),
  'data' => $data,
]));
$node = Node::create([
  'type' => 'page',
  'title' => trim((string) $input['title']),
  'status' => 0,
  'langcode' => \Drupal::languageManager()->getDefaultLanguage()->getId(),
  'layout_builder__layout' => [$section],
]);
$node->save();
echo json_encode([
  'created_new_node' => (int) $node->id(),
  'published' => FALSE,
  'component_uuid' => $component,
  'locations' => count($data['locations']),
  'categories' => $categories,
  'review_path' => '/node/' . $node->id(),
  'layout_path' => '/node/' . $node->id() . '/layout',
  'note' => 'Only a new unpublished node was created. Review and publish separately. No API calls, aliases, existing nodes or shared display configuration were changed.',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
