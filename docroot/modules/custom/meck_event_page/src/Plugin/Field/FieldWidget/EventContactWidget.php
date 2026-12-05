<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Name, email and phone on one row.
 */
#[FieldWidget(
  id: 'meck_event_contact',
  label: new TranslatableMarkup('Event contact'),
  field_types: ['meck_event_contact'],
)]
class EventContactWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $item = $items[$delta];
    $element += ['#type' => 'container', '#attributes' => ['class' => ['container-inline']]];
    $element['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => (string) $item->name,
      '#maxlength' => 120,
      '#size' => 30,
    ];
    $element['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#default_value' => (string) $item->email,
      '#size' => 30,
    ];
    $element['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone'),
      '#default_value' => (string) $item->phone,
      '#maxlength' => 40,
      '#size' => 16,
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    foreach ($values as &$value) {
      foreach (['name', 'email', 'phone'] as $key) {
        $value[$key] = trim((string) ($value[$key] ?? ''));
      }
    }
    return $values;
  }

}
