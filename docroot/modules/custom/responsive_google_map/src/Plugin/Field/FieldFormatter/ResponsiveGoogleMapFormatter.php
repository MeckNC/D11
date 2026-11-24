<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_google_map\MapData;
use Drupal\responsive_google_map\MapRenderer;
use Drupal\meck_component_base\Heading;

/**
 * Displays a Google map field as an accessible, responsive embed.
 */
#[FieldFormatter(
  id: 'responsive_google_map',
  label: new TranslatableMarkup('Responsive Google map'),
  field_types: ['responsive_google_map'],
)]
class ResponsiveGoogleMapFormatter extends FormatterBase {

  use HeadingSettingsTrait;

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings() {
    return [...Heading::defaults()] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state) {
    $form = parent::settingsForm($form, $form_state);
    $form['heading_settings'] = static::headingForm($this->getSettings(), [
      'label_fallback' => FALSE,
      'title_description' => $this->t('Optional heading shown once above the map(s).'),
      'open' => FALSE,
    ]);
    $form['heading_settings']['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    return [static::headingSummary($this->getSettings())];
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];
    $entity = $items->getEntity();
    foreach ($items as $delta => $item) {
      $seed = implode(':', [$entity->getEntityTypeId(), (string) $entity->id(), $items->getName(), (string) $delta]);
      $elements[$delta] = MapRenderer::build(MapData::normalize($item->toArray()), $seed);
    }
    return static::prependHeadingToItems($elements, $this->getSettings());
  }

}
