<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\responsive_table_builder\TableData;

/**
 * Stores one responsive table as JSON.
 *
 * @property string $value
 */
#[FieldType(
  id: 'responsive_table',
  label: new TranslatableMarkup('Responsive table'),
  description: new TranslatableMarkup('An accessible data table built in the edit form (caption, header cells, stacked or scrolling on small screens).'),
  category: 'mecklenburg_components',
  default_widget: 'responsive_table_builder',
  default_formatter: 'responsive_table',
  cardinality: 1,
)]
class ResponsiveTableItem extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['value'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Table (JSON)'))
      ->setRequired(TRUE);
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    return [
      'columns' => [
        'value' => [
          'type' => 'text',
          'size' => 'big',
          'not null' => FALSE,
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    $value = $this->get('value')->getValue();
    return $value === NULL || $value === '' || TableData::isEmpty(TableData::decode((string) $value));
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    // Whatever the source (form, API, migration), store sanitized data.
    $this->set('value', TableData::encode(TableData::decode((string) $this->get('value')->getValue())));
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition) {
    $table = TableData::defaults(3, 3);
    $table['caption'] = 'Sample table';
    foreach ($table['rows'] as $r => $row) {
      foreach (array_keys($row) as $c) {
        $table['rows'][$r][$c]['text'] = $r === 0 ? 'Heading ' . ($c + 1) : "Row $r, value " . ($c + 1);
      }
    }
    return ['value' => TableData::encode($table)];
  }

}
