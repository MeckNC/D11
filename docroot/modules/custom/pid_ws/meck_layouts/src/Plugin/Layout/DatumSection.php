<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Layout;

use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_layouts\DatumSectionSettings;
use Drupal\meck_layouts\SectionSettings;

/**
 * Renders stored Datum layouts with the Meck section template.
 */
final class DatumSection extends MeckSection {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label' => ''];
  }

  /**
   * {@inheritdoc}
   */
  public function getConfiguration() {
    return $this->configuration;
  }

  /**
   * {@inheritdoc}
   */
  public function setConfiguration(array $configuration) {
    $this->configuration = $configuration;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getContextMapping() {
    // The Meck layout has no contexts to resolve. Keep any Datum mappings
    // in the stored configuration for the original plugin.
    return array_intersect_key(parent::getContextMapping(), $this->getContextDefinitions());
  }

  /**
   * {@inheritdoc}
   */
  public function setContextMapping(array $context_mapping) {
    // Layout Builder submits an empty mapping for layouts without contexts.
    if ($context_mapping !== []) {
      parent::setContextMapping($context_mapping);
    }
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function settings(): array {
    return DatumSectionSettings::normalize($this->kind(), $this->configuration['values'] ?? NULL, static function (string $color): ?string {
      $ref = SectionSettings::isRef($color) ? $color : ComponentColors::ref($color);
      $hex = $ref !== NULL ? ComponentColors::hex($ref) : NULL;
      return $hex !== NULL && SectionSettings::textOn($hex) !== NULL ? $ref : NULL;
    });
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $stored = $this->configuration;
    $this->configuration += $this->defaultConfiguration();
    try {
      $form = parent::buildConfigurationForm($form, $form_state);
    }
    finally {
      $this->configuration = $stored;
    }

    unset($form['columns'], $form['gap'], $form['header_align'], $form['width'], $form['cards_per_row']);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    $label = $form_state->getValue('label');
    // Textfields represent a missing or null label as an empty string.
    if (is_string($label) && $label !== (string) ($this->configuration['label'] ?? '')) {
      $this->configuration['label'] = $label;
    }
    $this->configuration = DatumSectionSettings::update($this->configuration, $form_state->getValues(), $this->settings());
  }

}
