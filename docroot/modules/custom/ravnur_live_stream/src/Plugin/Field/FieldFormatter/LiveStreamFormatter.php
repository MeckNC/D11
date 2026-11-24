<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\ravnur_live_stream\StreamData;
use Drupal\ravnur_live_stream\StreamRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;

/**
 * Shows a Ravnur live stream field with the live-stream-card component.
 */
#[FieldFormatter(
  id: 'ravnur_live_stream',
  label: new TranslatableMarkup('Ravnur live stream card'),
  field_types: ['ravnur_live_stream'],
)]
class LiveStreamFormatter extends FormatterBase {

  use HeadingSettingsTrait;

  /**
   * Whether the saved settings predate the heading settings (1.0.x).
   */
  protected bool $legacySettings = FALSE;

  /**
   * The stream renderer.
   */
  protected StreamRenderer $streamRenderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->streamRenderer = $container->get('ravnur_live_stream.renderer');
    $instance->legacySettings = !array_key_exists('heading', (array) ($configuration['settings'] ?? []));
    return $instance;
  }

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
      'title_description' => $this->t('Used for items that have no heading of their own; an item heading (and its level) wins. Display style, highlight and alignment apply to every item.'),
      'open' => FALSE,
    ]);
    $form['heading_settings']['#element_validate'][] = [Heading::class, 'flattenGroupValues'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary() {
    return array_merge(
      [$this->t('Click-to-load card; layout, palette and buttons are set per item.')],
      [static::headingSummary($this->getSettings())],
    );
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
      $heading = $this->legacySettings ? NULL : $this->getSettings();
      $build = $this->streamRenderer->build(StreamData::normalize((array) $item->getValue()), $seed, $heading);
      if ($build) {
        $elements[$delta] = $build;
      }
    }
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition) {
    return $field_definition->getType() === 'ravnur_live_stream';
  }

}
