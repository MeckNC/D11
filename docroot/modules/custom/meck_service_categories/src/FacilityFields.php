<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Amenities and Region on Meck Facility (1.1.0, Mike, Dec. 13, 2026).
 *
 * The options are www's shared Facility amenities and Regions lists, the
 * same on every county site. Amenities also offers this site's own Park
 * amenities where that vocabulary exists (Park and Recreation), so a park
 * facility can use them too. Runs on install and from an update hook; safe
 * to run again.
 */
final class FacilityFields {

  public const BUNDLE = 'meck_facility';
  public const AMENITIES = 'field_facility_amenities';
  public const REGION = 'field_facility_region';

  /**
   * 1.3.0: the facility's parent location (Mike, Dec. 14, 2026), one page
   * of these types on this site: a park around a dog park, for example.
   */
  public const PARENT = 'field_parent_location';

  /**
   * Content types a parent location can be, with their labels, in order.
   */
  public const PARENT_TYPES = [
    'meck_facility' => 'Facility',
    'meck_park' => 'Park',
    'meck_historic_property' => 'Historic Property',
  ];

  /**
   * Site-specific vocabularies Amenities also offers, when they exist.
   */
  public const LOCAL_AMENITIES = ['meck_park_amenity'];

  /**
   * Creates what is missing. Returns a short report.
   */
  public static function ensure(): string {
    $done = [];
    foreach (['amenities', 'regions'] as $list) {
      $vid = CategoryLists::LISTS[$list]['vocabulary'];
      if (!Vocabulary::load($vid)) {
        Vocabulary::create([
          'vid' => $vid,
          'name' => $list === 'amenities' ? 'Meck Facility Amenity' : 'Meck Region',
          'description' => 'Shared ' . strtolower(CategoryLists::LISTS[$list]['label']) . ' (Appearance > Meck Service Categories, managed on www). Do not edit terms here.',
        ])->save();
        $done[] = "vocabulary $vid";
      }
      if (FieldStorageConfig::loadByName('taxonomy_term', 'field_meck_key') && !FieldConfig::loadByName('taxonomy_term', $vid, 'field_meck_key')) {
        FieldConfig::create([
          'field_name' => 'field_meck_key',
          'entity_type' => 'taxonomy_term',
          'bundle' => $vid,
          'label' => 'Key',
          'description' => 'The fixed key from Appearance > Meck Service Categories; the same on every county site.',
        ])->save();
        $done[] = "Key on $vid";
      }
    }
    if (!NodeType::load(self::BUNDLE)) {
      return $done ? 'Added ' . implode(', ', $done) . '. No Meck Facility content type on this site.' : 'No Meck Facility content type on this site.';
    }
    $amenity_targets = ['meck_facility_amenity' => 'meck_facility_amenity'];
    foreach (self::LOCAL_AMENITIES as $vid) {
      if (Vocabulary::load($vid)) {
        $amenity_targets[$vid] = $vid;
      }
    }
    $fields = [
      self::AMENITIES => ['Amenities', -1, $amenity_targets, 'options_buttons', 'What visitors find here. Tick all that apply. Shared options come from www and are the same on every county site' . (count($amenity_targets) > 1 ? '; Park amenities are this site\'s own.' : '.')],
      self::REGION => ['Region', 1, ['meck_region' => 'meck_region'], 'options_select', 'The part of the county the facility is in. Options come from www and are the same on every county site.'],
    ];
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', self::BUNDLE, 'default');
    $after = $form->getComponent('field_facility_category')['weight'] ?? 10;
    $weight = 1;
    foreach ($fields as $name => [$label, $cardinality, $targets, $widget, $description]) {
      if (!FieldStorageConfig::loadByName('node', $name)) {
        FieldStorageConfig::create([
          'field_name' => $name,
          'entity_type' => 'node',
          'type' => 'entity_reference',
          'cardinality' => $cardinality,
          'settings' => ['target_type' => 'taxonomy_term'],
        ])->save();
        $done[] = "storage $name";
      }
      $field = FieldConfig::loadByName('node', self::BUNDLE, $name);
      if (!$field) {
        FieldConfig::create([
          'field_name' => $name,
          'entity_type' => 'node',
          'bundle' => self::BUNDLE,
          'label' => $label,
          'description' => $description,
          'settings' => [
            'handler' => 'default:taxonomy_term',
            'handler_settings' => ['target_bundles' => $targets, 'sort' => ['field' => 'name', 'direction' => 'asc'], 'auto_create' => FALSE],
          ],
        ])->save();
        $done[] = "field $name";
      }
      elseif (($field->getSetting('handler_settings')['target_bundles'] ?? []) != $targets) {
        // A site that gains Park amenities later offers them too.
        $settings = $field->getSetting('handler_settings');
        $settings['target_bundles'] = $targets;
        $field->setSetting('handler_settings', $settings)->save();
        $done[] = "options of $name";
      }
      if (!$form->getComponent($name)) {
        $form->setComponent($name, ['type' => $widget, 'weight' => $after + $weight++, 'region' => 'content', 'settings' => []]);
        $form->save();
        $done[] = "$name on the edit form";
      }
    }
    $done = array_merge($done, static::categoryDropdown(), static::parentField());
    return $done ? 'Added ' . implode(', ', $done) . '.' : 'Nothing to add.';
  }

  /**
   * The parent types this site has: bundle => label.
   */
  public static function parentTypes(): array {
    $out = [];
    foreach (self::PARENT_TYPES as $bundle => $label) {
      if (NodeType::load($bundle)) {
        $out[$bundle] = $label;
      }
    }
    return $out;
  }

  /**
   * Parent location on Meck Facility (1.3.0). Safe to run again.
   *
   * @return string[]
   *   What changed.
   */
  public static function parentField(): array {
    if (!NodeType::load(self::BUNDLE)) {
      return [];
    }
    $done = [];
    $targets = array_combine(array_keys(static::parentTypes()), array_keys(static::parentTypes()));
    if (!FieldStorageConfig::loadByName('node', self::PARENT)) {
      FieldStorageConfig::create([
        'field_name' => self::PARENT,
        'entity_type' => 'node',
        'type' => 'entity_reference',
        'cardinality' => 1,
        'settings' => ['target_type' => 'node'],
      ])->save();
      $done[] = 'storage ' . self::PARENT;
    }
    $field = FieldConfig::loadByName('node', self::BUNDLE, self::PARENT);
    if (!$field) {
      FieldConfig::create([
        'field_name' => self::PARENT,
        'entity_type' => 'node',
        'bundle' => self::BUNDLE,
        'label' => 'Parent location',
        'description' => 'The facility, park or historic property this facility is part of.',
        'settings' => [
          'handler' => 'default:node',
          'handler_settings' => ['target_bundles' => $targets, 'sort' => ['field' => 'title', 'direction' => 'ASC'], 'auto_create' => FALSE],
        ],
      ])->save();
      $done[] = 'field ' . self::PARENT;
    }
    elseif (($field->getSetting('handler_settings')['target_bundles'] ?? []) != $targets) {
      $settings = $field->getSetting('handler_settings');
      $settings['target_bundles'] = $targets;
      $field->setSetting('handler_settings', $settings)->save();
      $done[] = 'types of ' . self::PARENT;
    }
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', self::BUNDLE, 'default');
    if (!$form->getComponent(self::PARENT)) {
      $after = $form->getComponent(self::REGION)['weight'] ?? $form->getComponent('field_facility_category')['weight'] ?? 10;
      $form->setComponent(self::PARENT, ['type' => 'meck_parent_location', 'weight' => $after + 1, 'region' => 'content', 'settings' => [], 'third_party_settings' => []])->save();
      $done[] = 'Parent location on the edit form';
    }
    return $done;
  }

  /**
   * Pages a facility can be part of, by type: bundle => [label, pages].
   *
   * Only types with pages on this site; the facility itself is left out.
   *
   * @return array<string, array{label: string, pages: array<int, string>}>
   *   Options for the Parent location widget.
   */
  public static function parentOptions(?int $self = NULL): array {
    $out = [];
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    foreach (static::parentTypes() as $bundle => $label) {
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', $bundle)->sort('title')->execute();
      // Keys are revision IDs; leave the facility itself out.
      $ids = array_diff($ids, [(string) $self]);
      if (!$ids) {
        continue;
      }
      $pages = [];
      foreach ($storage->loadMultiple($ids) as $node) {
        $pages[(int) $node->id()] = (string) $node->label() . ($node->isPublished() ? '' : ' (' . t('unpublished') . ')');
      }
      $out[$bundle] = ['label' => $label, 'pages' => $pages];
    }
    return $out;
  }

  /**
   * Facility category: one dropdown per category (1.2.0).
   *
   * Was a type-ahead box. Each category is now picked from the Facility
   * category list (County's shared categories and the site's own), with
   * "Add another item" for more.
   *
   * @return string[]
   *   What changed.
   */
  public static function categoryDropdown(): array {
    if (!FieldConfig::loadByName('node', self::BUNDLE, 'field_facility_category')) {
      return [];
    }
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', self::BUNDLE, 'default');
    $component = $form->getComponent('field_facility_category');
    if (($component['type'] ?? '') === 'meck_term_dropdown') {
      return [];
    }
    $form->setComponent('field_facility_category', [
      'type' => 'meck_term_dropdown',
      'weight' => $component['weight'] ?? 7,
      'region' => 'content',
      'settings' => [],
      'third_party_settings' => [],
    ])->save();
    return ['the Facility category dropdown'];
  }

}
