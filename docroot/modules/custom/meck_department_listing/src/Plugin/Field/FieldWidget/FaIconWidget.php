<?php

declare(strict_types=1);

namespace Drupal\meck_department_listing\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_department_listing\DepartmentIcon;

/**
 * The Meck Font Awesome icon picker for a text field ("style:name").
 */
#[FieldWidget(
  id: 'meck_fa_icon',
  label: new TranslatableMarkup('Meck Font Awesome icon picker'),
  field_types: ['string'],
)]
final class FaIconWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    [$name, $style] = DepartmentIcon::parse($items[$delta]->value ?? '');
    $picker = \Drupal::service('element_info')->hasDefinition('meck_fa_icon_picker');
    $element['value'] = $picker ? [
      '#type' => 'meck_fa_icon_picker',
      '#title' => $element['#title'],
      '#description' => $element['#description'],
      '#default_value' => ['icon' => $name, 'style' => $style],
    ] : [
      '#type' => 'value',
      '#value' => $items[$delta]->value ?? '',
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    foreach ($values as &$value) {
      $v = $value['value'] ?? '';
      if (is_array($v)) {
        $icon = trim((string) ($v['icon'] ?? ''));
        $value['value'] = $icon === '' ? '' : (trim((string) ($v['style'] ?? '')) ?: 'solid') . ':' . $icon;
      }
    }
    return $values;
  }

}
