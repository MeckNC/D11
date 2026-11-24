<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\responsive_google_map\MapData;

/**
 * Stores one Google map: the validated link or address plus display options.
 *
 * @property string $source
 * @property string $title
 * @property string $location
 * @property int $zoom
 * @property string $map_type
 * @property string $aspect
 * @property int $height
 * @property bool $directions
 * @property bool $click_to_load
 */
#[FieldType(
  id: 'responsive_google_map',
  label: new TranslatableMarkup('Google map (responsive)'),
  description: new TranslatableMarkup('An accessible, responsive Google Maps embed from a link, embed code or address.'),
  category: 'mecklenburg_components',
  default_widget: 'responsive_google_map',
  default_formatter: 'responsive_google_map',
  constraints: ['ResponsiveGoogleMap' => []],
)]
class ResponsiveGoogleMapItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function mainPropertyName() {
    return 'source';
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['source'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Google Maps link or address'))
      ->setRequired(TRUE);
    $properties['title'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Map title'));
    $properties['location'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Location text'));
    $properties['zoom'] = DataDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Zoom'));
    $properties['map_type'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Map type'));
    $properties['aspect'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Shape'));
    $properties['height'] = DataDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Fixed height'));
    $properties['directions'] = DataDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Show directions link'));
    $properties['click_to_load'] = DataDefinition::create('boolean')
      ->setLabel(new TranslatableMarkup('Click to load'));
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'source' => ['type' => 'varchar', 'length' => 2048, 'not null' => FALSE],
        'title' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE],
        'location' => ['type' => 'varchar', 'length' => 1000, 'not null' => FALSE],
        'zoom' => ['type' => 'int', 'size' => 'tiny', 'unsigned' => TRUE, 'not null' => FALSE],
        'map_type' => ['type' => 'varchar', 'length' => 16, 'not null' => FALSE],
        'aspect' => ['type' => 'varchar', 'length' => 8, 'not null' => FALSE],
        'height' => ['type' => 'int', 'size' => 'small', 'unsigned' => TRUE, 'not null' => FALSE],
        'directions' => ['type' => 'int', 'size' => 'tiny', 'not null' => FALSE],
        'click_to_load' => ['type' => 'int', 'size' => 'tiny', 'not null' => FALSE],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $source = $this->get('source')->getValue();
    return $source === NULL || trim((string) $source) === '';
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    $values = MapData::normalize($this->toArray());
    foreach ($values as $name => $value) {
      $this->set($name, is_bool($value) ? (int) $value : $value);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition) {
    return [
      'source' => '600 E 4th St, Charlotte, NC 28202',
      'title' => 'Map of Charlotte-Mecklenburg Government Center',
      'location' => '',
      'zoom' => 0,
      'map_type' => 'roadmap',
      'aspect' => '16x9',
      'height' => 450,
      'directions' => 1,
      'click_to_load' => 0,
    ];
  }

}
