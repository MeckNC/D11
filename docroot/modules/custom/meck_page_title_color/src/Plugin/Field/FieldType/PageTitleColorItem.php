<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Field\Plugin\Field\FieldType\StringItem;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;

/**
 * Stores a title band swatch and its visibility.
 */
#[FieldType(
  id: 'meck_page_title_color',
  label: new TranslatableMarkup('Meck page title color'),
  default_widget: 'meck_page_title_color',
  default_formatter: 'string',
  no_ui: TRUE,
)]
final class PageTitleColorItem extends StringItem {

  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    return parent::propertyDefinitions($field_definition) + [
      'hide_title' => DataDefinition::create('boolean')->setLabel(new TranslatableMarkup('Hide page title')),
    ];
  }

  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    $schema = parent::schema($field_definition);
    $schema['columns']['hide_title'] = ['type' => 'int', 'size' => 'tiny', 'not null' => FALSE];
    return $schema;
  }

  public function setValue($values, $notify = TRUE) {
    if (is_array($values) && !empty($values['hide_title'])) {
      $values['value'] ??= '';
    }
    parent::setValue($values, $notify);
  }

  public function preSave() {
    // Legacy storage keeps the value column non-null. A hidden title can
    // use the empty swatch sentinel even when set through typed data.
    if ($this->hide_title && $this->value === NULL) {
      $this->value = '';
    }
  }

  public function isEmpty() {
    return parent::isEmpty() && !$this->hide_title;
  }

}
