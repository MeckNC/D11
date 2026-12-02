<?php

declare(strict_types=1);

namespace Drupal\meck_heading\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;

/**
 * Meck Heading: one heading (H1-H6), like the county site's headings.
 *
 * Uses the shared component heading (meck_component_base Heading): the
 * element is the chosen level, styled with the theme's meckco-heading-N
 * classes (Typography H1-H6 tokens), and the accent bar
 * (meckco-highlight) takes a MeckNC Colors palette color from the color
 * picker. "Look like" can make it look like another level without changing
 * the page outline.
 */
#[Block(
  id: 'meck_heading',
  admin_label: new TranslatableMarkup('Meck Heading'),
  category: new TranslatableMarkup('MeckNC Components'),
)]
final class MeckHeadingBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
      'anchor' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $elements = Heading::formElements($this->configuration, ['label_fallback' => FALSE]);
    // A heading block always has a heading.
    unset($elements['heading_none']);
    $elements['heading']['#title'] = $this->t('Heading');
    $elements['heading']['#required'] = TRUE;
    $elements['heading']['#description'] = $this->t('The heading text.');
    $elements['heading_highlight']['#title'] = $this->t('Accent color');
    $form += $elements;
    $form['anchor'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Anchor (optional)'),
      '#description' => $this->t('An id so links can jump here, such as preservation-resources (letters, numbers and dashes).'),
      '#default_value' => $this->configuration['anchor'],
      '#maxlength' => 64,
      '#pattern' => '[a-z0-9-]*',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $values = Heading::normalize([
      'heading' => (string) $form_state->getValue('heading'),
      'heading_level' => $form_state->getValue('heading_level'),
      'heading_display' => $form_state->getValue('heading_display'),
      'heading_highlight' => $form_state->getValue('heading_highlight'),
      'heading_center' => (bool) $form_state->getValue('heading_center'),
      'heading_none' => FALSE,
    ]);
    foreach (['heading', 'heading_level', 'heading_display', 'heading_highlight', 'heading_center'] as $key) {
      $this->configuration[$key] = $values[$key];
    }
    $this->configuration['anchor'] = preg_replace('/[^a-z0-9-]+/', '', strtolower(trim((string) $form_state->getValue('anchor'))));
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $values = ['heading_none' => FALSE] + $this->configuration;
    $options = ['classes' => ['meck-heading']];
    // The county site's heading classes even at the element's own level, so
    // the theme and the Typography H1-H6 styles always apply.
    if ((string) ($values['heading_display'] ?? '') === '') {
      $level = Heading::levelValue($values['heading_level'] ?? '2') ?? '2';
      $options['classes'][] = 'meckco-heading-' . $level;
    }
    if ($this->configuration['anchor'] !== '') {
      $options['id'] = $this->configuration['anchor'];
    }
    $heading = Heading::build($values, $options);
    return $heading ?: [];
  }

}
