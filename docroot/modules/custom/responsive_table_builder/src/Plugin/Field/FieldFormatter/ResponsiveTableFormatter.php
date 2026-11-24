<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_table_builder\TableData;
use Drupal\responsive_table_builder\TableRenderer;
use Drupal\meck_component_base\Heading;

/**
 * Renders a responsive table field with the responsive-table component.
 */
#[FieldFormatter(
  id: 'responsive_table',
  label: new TranslatableMarkup('Responsive table'),
  field_types: ['responsive_table'],
)]
class ResponsiveTableFormatter extends FormatterBase {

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
      'title_description' => $this->t('Optional heading shown once above the table(s).'),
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
      $seed = implode(':', [
        $entity->getEntityTypeId(),
        (string) $entity->id(),
        $items->getFieldDefinition()->getName(),
        (string) $delta,
        $langcode,
      ]);
      $build = TableRenderer::build(TableData::decode((string) $item->get('value')->getValue()), $seed);
      if ($build) {
        $elements[$delta] = $build;
      }
    }
    return static::prependHeadingToItems($elements, $this->getSettings());
  }

}
