<?php

declare(strict_types=1);

namespace Drupal\meck_waste_search\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Type an item and see how to recycle or dispose of it.
 */
#[Block(
  id: 'meck_waste_search',
  admin_label: new TranslatableMarkup('CheckMeck Waste Search'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class WasteSearchBlock extends BlockBase {

  public function defaultConfiguration(): array {
    return [
      'heading' => 'Search for an item',
      'heading_level' => '2',
      'intro' => "Type the name of an item and we'll tell you how to recycle or dispose of it.",
      'label_display' => '0',
    ];
  }

  public function blockForm($form, FormStateInterface $form_state): array {
    $form['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading'),
      '#default_value' => $this->configuration['heading'],
      '#maxlength' => 255,
    ];
    $form['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => ['2' => 'H2', '3' => 'H3', '4' => 'H4'],
      '#default_value' => $this->configuration['heading_level'],
    ];
    $form['intro'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Intro'),
      '#rows' => 2,
      '#default_value' => $this->configuration['intro'],
    ];
    return $form;
  }

  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['heading'] = trim((string) $form_state->getValue('heading'));
    $level = (string) $form_state->getValue('heading_level');
    $this->configuration['heading_level'] = in_array($level, ['2', '3', '4'], TRUE) ? $level : '2';
    $this->configuration['intro'] = trim((string) $form_state->getValue('intro'));
  }

  /**
   * The item list (name, options as HTML, notes) and the excluded words.
   */
  public static function data(): array {
    static $data;
    if ($data === NULL) {
      $raw = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/data/items.json'), TRUE);
      $data = is_array($raw) ? $raw : ['items' => [], 'excluded_words' => []];
    }
    return $data;
  }

  public function build(): array {
    $c = $this->configuration;
    $id = Html::getUniqueId('meck-waste-search');
    $data = static::data();
    return [
      '#theme' => 'meck_waste_search',
      '#id' => $id,
      '#heading' => (string) ($c['heading'] ?? ''),
      '#heading_level' => in_array((string) ($c['heading_level'] ?? '2'), ['2', '3', '4'], TRUE) ? (string) $c['heading_level'] : '2',
      '#intro' => (string) ($c['intro'] ?? ''),
      '#attached' => [
        'library' => ['meck_waste_search/search'],
        'drupalSettings' => [
          'meckWasteSearch' => [
            'items' => $data['items'] ?? [],
            'excluded' => $data['excluded_words'] ?? [],
          ],
        ],
      ],
    ];
  }

}
