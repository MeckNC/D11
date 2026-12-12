<?php

declare(strict_types=1);

namespace Drupal\meck_page_alert\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\BlockWidth;
use Drupal\meck_component_base\Heading;

/**
 * Meck Page Alert: a USWDS alert box inside one page.
 *
 * For department editors and less urgent notices (a facility closed this
 * week, a form temporarily unavailable). County-wide alerts across the top
 * of every site are Meck Global Alerts, posted only by the global alert
 * team.
 */
#[Block(
  id: 'meck_page_alert',
  admin_label: new TranslatableMarkup('Meck page alert'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class PageAlertBlock extends BlockBase {

  /**
   * Kinds (Figma "Alert Banners") => USWDS modifier.
   */
  public const TYPES = [
    'info' => ['Info (blue)', 'info'],
    'success' => ['Success (green)', 'success'],
    'warning_yellow' => ['Warning (yellow)', 'warning'],
    'warning' => ['Warning (red): attention or closure', 'error'],
  ];

  /**
   * Text formats an editor may use (links, bold, lists).
   */
  public const FORMATS = ['simple', 'filtered_html', 'basic_html'];

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'type' => 'info',
      'heading' => '',
      'heading_level' => 'h3',
      // 1.2.0: '' (same as the level), '1' to '6' or 'hidden'.
      'heading_display' => '',
      'text' => ['value' => '', 'format' => 'simple'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->getConfiguration();
    $form['type'] = [
      '#type' => 'radios',
      '#title' => $this->t('Kind'),
      '#options' => [
        'info' => $this->t('Info (blue)'),
        'success' => $this->t('Success (green)'),
        'warning_yellow' => $this->t('Warning (yellow)'),
        'warning' => $this->t('Warning (red): attention or closure'),
      ],
      '#default_value' => isset(self::TYPES[$config['type']]) ? $config['type'] : 'info',
    ];
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $config['heading'],
      '#maxlength' => 120,
      '#description' => $this->t('Optional, for example "Attention: Closure of Facility". Without one, the alert is a slim one-line box.'),
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'],
      '#default_value' => $config['heading_level'],
    ];
    $form['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => static::display($config['heading_display'] ?? ''),
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $formats = array_values(array_intersect(self::FORMATS, array_keys(filter_formats(\Drupal::currentUser()))));
    $form['text'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Message'),
      '#default_value' => $config['text']['value'] ?? '',
      '#format' => in_array($config['text']['format'] ?? '', $formats, TRUE) ? $config['text']['format'] : ($formats[0] ?? NULL),
      '#required' => TRUE,
      '#rows' => 3,
    ];
    if ($formats) {
      $form['text']['#allowed_formats'] = $formats;
    }
    // 1.2.1 (Mike, Dec. 12, 2026, #1020): width in the column, like Meck
    // Text. A new alert (no message yet) starts at 75%; saved alerts keep
    // their width (100% when none was saved).
    $new = trim((string) ($config['text']['value'] ?? '')) === '' && !isset($config['width']);
    $form += BlockWidth::elements($new ? '75' : ($config['width'] ?? 'full'), $config['place'] ?? NULL, $this->t('alert'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $type = (string) $form_state->getValue('type');
    $this->configuration['type'] = isset(self::TYPES[$type]) ? $type : 'info';
    $this->configuration['heading'] = trim((string) $form_state->getValue('heading'));
    $level = (string) $form_state->getValue('heading_level');
    $this->configuration['heading_level'] = in_array($level, ['h2', 'h3', 'h4'], TRUE) ? $level : 'h3';
    $this->configuration['heading_display'] = static::display($form_state->getValue('heading_display'));
    $text = (array) $form_state->getValue('text');
    $this->configuration['text'] = [
      'value' => (string) ($text['value'] ?? ''),
      'format' => (string) ($text['format'] ?? 'simple'),
    ];
    $this->configuration['width'] = BlockWidth::width($form_state->getValue('width'));
    $this->configuration['place'] = BlockWidth::place($form_state->getValue('place'), $this->configuration['width']);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $config = $this->getConfiguration();
    $text = (array) ($config['text'] ?? []);
    if (trim(strip_tags((string) ($text['value'] ?? ''))) === '' && trim((string) $config['heading']) === '') {
      return [];
    }
    $type = isset(self::TYPES[$config['type']]) ? $config['type'] : 'info';
    $build = [
      '#theme' => 'meck_page_alert',
      '#type' => self::TYPES[$type][1],
      '#heading' => (string) $config['heading'],
      '#heading_level' => in_array($config['heading_level'], ['h2', 'h3', 'h4'], TRUE) ? $config['heading_level'] : 'h3',
      '#heading_class' => static::displayClass(static::display($config['heading_display'] ?? '')),
      '#text' => [
        '#type' => 'processed_text',
        '#text' => (string) ($text['value'] ?? ''),
        '#format' => (string) ($text['format'] ?? 'simple'),
      ],
      '#attached' => Heading::attached(),
    ];
    return BlockWidth::wrap($build, $config['width'] ?? 'full', $config['place'] ?? NULL);
  }

  /**
   * A heading style: '', '1' to '6' or 'hidden' ('' for anything else).
   */
  public static function display(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return isset(Heading::displayOptions()[$value]) ? $value : '';
  }

  /**
   * The heading class for a style: '', meckco-heading-N or visually-hidden.
   */
  public static function displayClass(string $display): string {
    return match ($display) {
      '' => '',
      Heading::HIDDEN => 'visually-hidden',
      default => 'meckco-heading-' . $display,
    };
  }

}
