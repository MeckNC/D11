<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * One dropdown per term, with "Add another item" (1.2.0, Mike, Dec. 13).
 *
 * For multi-value term references such as Facility category: each value is a
 * dropdown of the vocabulary's published terms, children indented under
 * their parent (Park and Rec > Dog Parks), and Drupal's own "Add another
 * item" adds the next dropdown. Nothing is typed, so no stray terms.
 */
#[FieldWidget(
  id: 'meck_term_dropdown',
  label: new TranslatableMarkup('Dropdown per term (Meck)'),
  field_types: ['entity_reference'],
  multiple_values: FALSE,
)]
final class TermDropdownWidget extends WidgetBase {

  /**
   * Options per field, built once per request.
   *
   * @var array<string, array<int, string>>
   */
  protected array $options = [];

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    return $field_definition->getFieldStorageDefinition()->getSetting('target_type') === 'taxonomy_term';
  }

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $options = $this->termOptions();
    $current = (int) ($items[$delta]->target_id ?? 0);
    // A saved term that is no longer offered (unpublished) stays selectable
    // on that page, so saving never drops it silently.
    if ($current && !isset($options[$current]) && ($term = $items[$delta]->entity)) {
      $options[$current] = $term->label() . ' (' . $this->t('no longer offered') . ')';
    }
    $element['target_id'] = $element + [
      '#type' => 'select',
      '#options' => $options,
      '#empty_option' => $this->t('- Choose -'),
      '#empty_value' => '',
      '#default_value' => $current ?: '',
      // The field's own Required applies to the first dropdown only.
      '#required' => $element['#required'] && $delta === 0,
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    $out = [];
    $seen = [];
    foreach ($values as $value) {
      $tid = (int) ($value['target_id'] ?? 0);
      if ($tid && !isset($seen[$tid])) {
        $seen[$tid] = TRUE;
        $out[] = ['target_id' => $tid] + (isset($value['_weight']) ? ['_weight' => $value['_weight']] : []);
      }
    }
    return $out;
  }

  /**
   * Published terms of the field's vocabularies: tid => label, as a tree.
   */
  protected function termOptions(): array {
    $key = $this->fieldDefinition->getUniqueIdentifier();
    if (isset($this->options[$key])) {
      return $this->options[$key];
    }
    $vocabularies = array_keys((array) ($this->fieldDefinition->getSetting('handler_settings')['target_bundles'] ?? []));
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    $options = [];
    foreach ($vocabularies as $vid) {
      foreach ($storage->loadTree($vid, 0, NULL, FALSE) as $term) {
        if (empty($term->status)) {
          continue;
        }
        $options[(int) $term->tid] = str_repeat('– ', (int) $term->depth) . $term->name;
      }
    }
    return $this->options[$key] = $options;
  }

}
