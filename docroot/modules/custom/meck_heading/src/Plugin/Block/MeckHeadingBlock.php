<?php

declare(strict_types=1);

namespace Drupal\meck_heading\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Meck Heading: one heading (H1-H6) in the county site's heading design.
 *
 * The same look as the county homepage's section headings (Popular Online
 * Services, News and Events, Find a Department): bold County 2020 Teal text
 * at the Typography size of its level, with a short rounded accent bar
 * under it. The bar's color is a MeckNC Colors palette ref from the Meck
 * color picker (default Park and Rec Light Orange Darker, as on County),
 * printed as its var(--meck-...) token; "No accent bar" leaves it off.
 */
#[Block(
  id: 'meck_heading',
  admin_label: new TranslatableMarkup('Meck Heading'),
  category: new TranslatableMarkup('MeckNC Components'),
)]
final class MeckHeadingBlock extends BlockBase {

  /**
   * The county homepage headings' bar color.
   */
  public const DEFAULT_ACCENT = 'park_and_rec/light_orange_darker';

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'text_color' => '',
      'accent' => self::DEFAULT_ACCENT,
      'heading_center' => FALSE,
      'anchor' => '',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $levels = array_combine(range(1, 6), array_map(fn($n) => $this->t('H@n', ['@n' => $n]), range(1, 6)));
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $this->configuration['heading'],
      '#maxlength' => 255,
      '#required' => TRUE,
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#description' => $this->t('The heading in the page outline. Most section headings are H2.'),
      '#options' => $levels,
      '#default_value' => (int) $this->configuration['heading_level'],
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Look like'),
      '#description' => $this->t('Show it at another level\'s size without changing the page outline.'),
      '#options' => ['' => $this->t('Same as the level')] + $levels,
      '#default_value' => (string) $this->configuration['heading_display'],
    ];
    if (\Drupal::service('element_info')->hasDefinition('meck_color_picker')) {
      $form['text_color'] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Heading color'),
        '#description' => $this->t('The color of the heading text. Pick one that is easy to read on the section background.'),
        '#shades' => FALSE,
        '#empty_option' => $this->t('Default heading color'),
        '#default_value' => (string) $this->configuration['text_color'],
      ];
      $form['accent'] = [
        '#type' => 'meck_color_picker',
        '#title' => $this->t('Accent bar color'),
        '#description' => $this->t('The short bar under the heading.'),
        '#shades' => FALSE,
        '#empty_option' => $this->t('No accent bar'),
        '#default_value' => (string) $this->configuration['accent'],
      ];
    }
    else {
      // Keep the saved colors when the picker is not there.
      $form['text_color'] = ['#type' => 'value', '#value' => (string) $this->configuration['text_color']];
      $form['accent'] = ['#type' => 'value', '#value' => (string) $this->configuration['accent']];
    }
    $form['heading_center'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Center'),
      '#default_value' => (bool) $this->configuration['heading_center'],
    ];
    $form['anchor'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Anchor (optional)'),
      '#description' => $this->t('An id so links can jump here, such as preservation-resources (letters, numbers and dashes).'),
      '#default_value' => $this->configuration['anchor'],
      '#maxlength' => 64,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $level = (int) $form_state->getValue('heading_level');
    $display = (string) $form_state->getValue('heading_display');
    $this->configuration['heading'] = trim((string) $form_state->getValue('heading'));
    $this->configuration['heading_level'] = (string) ($level >= 1 && $level <= 6 ? $level : 2);
    $this->configuration['heading_display'] = preg_match('/^[1-6]$/', $display) ? $display : '';
    $text_color = (string) $form_state->getValue('text_color');
    $this->configuration['text_color'] = static::isRef($text_color) ? $text_color : '';
    $accent = (string) $form_state->getValue('accent');
    $this->configuration['accent'] = static::isRef($accent) ? $accent : '';
    $this->configuration['heading_center'] = (bool) $form_state->getValue('heading_center');
    $this->configuration['anchor'] = preg_replace('/[^a-z0-9-]+/', '', strtolower(trim((string) $form_state->getValue('anchor'))));
  }

  /**
   * Whether a value is a palette ref, such as "county_2027/teal".
   */
  public static function isRef(string $value): bool {
    return preg_match('/^[a-z0-9_]+\/[a-z0-9_]+(:(dark|light)-[1-6])?$/', $value) === 1;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $text = trim((string) $this->configuration['heading']);
    if ($text === '') {
      return [];
    }
    $level = preg_match('/^[1-6]$/', (string) $this->configuration['heading_level']) ? (string) $this->configuration['heading_level'] : '2';
    $look = preg_match('/^[1-6]$/', (string) $this->configuration['heading_display']) ? (string) $this->configuration['heading_display'] : $level;
    $classes = ['meck-heading', 'meck-heading--h' . $look];
    $attributes = [];
    $styles = [];
    $build = [
      '#type' => 'html_tag',
      '#tag' => 'h' . $level,
      '#value' => Html::escape($text),
      '#attached' => ['library' => ['meck_heading/heading']],
      '#cache' => ['tags' => \Drupal\meck_colors\Palette::TAGS],
    ];
    $accent = (string) $this->configuration['accent'];
    if ($accent !== '' && static::isRef($accent) && \Drupal::hasService('meck_colors.palette')) {
      $var = \Drupal::service('meck_colors.palette')->cssVar($accent);
      if ($var) {
        $classes[] = 'meck-heading--bar';
        $styles[] = '--meck-heading-bar: ' . $var;
      }
    }
    $text_color = (string) $this->configuration['text_color'];
    if ($text_color !== '' && static::isRef($text_color) && \Drupal::hasService('meck_colors.palette')) {
      $var = \Drupal::service('meck_colors.palette')->cssVar($text_color);
      if ($var) {
        // The theme and this module both read --meck-heading-color.
        $styles[] = '--meck-heading-color: ' . $var;
      }
    }
    if ($styles) {
      $attributes['style'] = implode('; ', $styles);
    }
    if ($this->configuration['heading_center']) {
      $classes[] = 'meck-heading--center';
    }
    if ($this->configuration['anchor'] !== '') {
      $attributes['id'] = Html::cleanCssIdentifier((string) $this->configuration['anchor']);
    }
    $attributes['class'] = $classes;
    $build['#attributes'] = $attributes;
    return $build;
  }

}
