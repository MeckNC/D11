<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_table_builder\TableData;

/**
 * Edits a responsive table field with the table builder.
 */
#[FieldWidget(
  id: 'responsive_table_builder',
  label: new TranslatableMarkup('Responsive table builder'),
  field_types: ['responsive_table'],
)]
class ResponsiveTableWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $value = $items[$delta]->value ?? '';
    $element += [
      '#type' => 'fieldset',
    ];
    $element['value'] = [
      '#type' => 'responsive_table_builder',
      '#default_value' => $value !== '' ? TableData::decode((string) $value) : TableData::defaults(),
      '#require_content' => !empty($element['#required']),
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    foreach ($values as &$item) {
      $table = is_array($item['value'] ?? NULL) ? TableData::normalize($item['value']) : NULL;
      $item['value'] = $table === NULL || TableData::isEmpty($table) ? '' : TableData::encode($table);
    }
    return $values;
  }

}
