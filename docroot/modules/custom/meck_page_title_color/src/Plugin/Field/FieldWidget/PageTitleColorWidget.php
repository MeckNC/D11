<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_colors\Element\ColorPicker;
use Drupal\meck_page_title_color\FieldSetup;
use Drupal\meck_page_title_color\SiteDefaults;
use Drupal\meck_page_title_color\Plugin\Validation\Constraint\PageTitleColor;

/**
 * Uses the Meck palette picker for the page title.
 */
#[FieldWidget(
  id: 'meck_page_title_color',
  label: new TranslatableMarkup('Meck page title color'),
  field_types: ['meck_page_title_color'],
)]
final class PageTitleColorWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $refs = \Drupal::service('meck_page_title_color.colors')->allowedRefs();
    $current = (string) ($items[$delta]->value ?? '');
    $uses_page_default = in_array($items->getEntity()->bundle(), FieldSetup::PAGE_DEFAULT_BUNDLES, TRUE);
    if ($uses_page_default && $current === '') {
      $current = SiteDefaults::titleColor();
    }
    $description = $element['#description'];
    if ($current !== '' && !in_array($current, $refs, TRUE)) {
      $description = $this->t('The previous color is unavailable. Choose a color shown here.');
    }

    $element['value'] = $element;
    $element['value']['#description'] = $description;
    $element['value'] += [
      '#type' => 'meck_color_picker',
      '#default_value' => in_array($current, $refs, TRUE) ? $current : '',
      '#empty_option' => $uses_page_default ? FALSE : $this->t('Default'),
      '#refs' => $refs,
      '#shades' => FALSE,
      '#process' => [[ColorPicker::class, 'processPicker'], [static::class, 'showStandaloneShades']],
      '#element_validate' => [[static::class, 'validateSelection']],
    ];
    $element['hide_title'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide page title'),
      '#default_value' => (bool) ($items[$delta]->hide_title ?? FALSE),
    ];
    return $element;
  }

  /**
   * Keeps passing shades visible when their base is unavailable as a swatch.
   */
  public static function showStandaloneShades(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $refs = array_fill_keys($element['#refs'], TRUE);
    foreach (array_keys($element) as $key) {
      if (!is_string($key) || !str_starts_with($key, 'group_') || !isset($element[$key]['shades'])) {
        continue;
      }
      foreach (\Drupal\Core\Render\Element::children($element[$key]['shades']) as $shade_key) {
        $panel = &$element[$key]['shades'][$shade_key];
        if (!isset($refs[$panel['#attributes']['data-base']])) {
          $panel['#attributes']['class'][] = 'meck-title-color-shades';
          $element['#attached']['library'][] = 'meck_page_title_color/picker';
        }
        unset($panel);
      }
    }
    return $element;
  }

  /**
   * Rejects forged submissions before extracting the field value.
   */
  public static function validateSelection(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $value = $element['#value'];
    if ($value !== '' && !in_array($value, $element['#refs'], TRUE)) {
      $form_state->setError($element, t(PageTitleColor::MESSAGE));
      return;
    }
    $form_state->setValueForElement($element, $value);
  }

}
