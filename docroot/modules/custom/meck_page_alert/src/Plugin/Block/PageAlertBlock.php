<?php

declare(strict_types=1);

namespace Drupal\meck_page_alert\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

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
    $text = (array) $form_state->getValue('text');
    $this->configuration['text'] = [
      'value' => (string) ($text['value'] ?? ''),
      'format' => (string) ($text['format'] ?? 'simple'),
    ];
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
    return [
      '#theme' => 'meck_page_alert',
      '#type' => self::TYPES[$type][1],
      '#heading' => (string) $config['heading'],
      '#heading_level' => in_array($config['heading_level'], ['h2', 'h3', 'h4'], TRUE) ? $config['heading_level'] : 'h3',
      '#text' => [
        '#type' => 'processed_text',
        '#text' => (string) ($text['value'] ?? ''),
        '#format' => (string) ($text['format'] ?? 'simple'),
      ],
    ];
  }

}
