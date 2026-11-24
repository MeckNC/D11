<?php

declare(strict_types=1);

namespace Drupal\meck_footer_blocks\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Four text boxes for one office: label, address lines 1 and 2, map link.
 *
 * Used by Drupal Canvas for the `locations` prop of the Meck office location
 * SDC (one widget per office, "Add another item" for more offices).
 */
#[FieldWidget(
  id: 'meck_office_default',
  label: new TranslatableMarkup('Meck office'),
  field_types: ['meck_office'],
)]
final class MeckOfficeWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $item = $items[$delta];
    $element += [
      '#type' => 'fieldset',
    ];
    $element['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#description' => $this->t('For example Business Office.'),
      '#default_value' => $item->label ?? '',
      '#maxlength' => 255,
    ];
    $element['line1'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Address line 1'),
      '#description' => $this->t('Building or street. An office with this empty is not shown.'),
      '#default_value' => $item->line1 ?? '',
      '#maxlength' => 255,
    ];
    $element['line2'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Address line 2'),
      '#description' => $this->t('Street, city, state and ZIP code, AP style, for example 600 E. Fourth St., Charlotte, NC 28202.'),
      '#default_value' => $item->line2 ?? '',
      '#maxlength' => 255,
    ];
    $element['url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Map link'),
      '#description' => $this->t('Optional. A full https:// address or a path on this site that starts with /. It links the address.'),
      '#default_value' => $item->url ?? '',
      '#maxlength' => 2048,
    ];
    return $element;
  }

}
