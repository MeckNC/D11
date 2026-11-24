<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\data_stat_cards\StatCardStyles;
use Drupal\data_stat_cards\StatCardsData;

/**
 * Site-wide settings for Data Stat Cards.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'data_stat_cards_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['data_stat_cards.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('data_stat_cards.settings');
    $form['max_cards'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum cards per block'),
      '#min' => 1,
      '#max' => StatCardsData::HARD_MAX,
      '#default_value' => StatCardsData::maxCards(),
      '#required' => TRUE,
      '#description' => $this->t('Between 1 and @max. Fewer, well-chosen numbers are easier to read; 3 to 6 is typical.', ['@max' => StatCardsData::HARD_MAX]),
    ];
    $form['allow_count_up'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Let editors turn on the count-up animation'),
      '#default_value' => (bool) $config->get('allow_count_up'),
      '#description' => $this->t('On for new blocks (since 1.3.0); editors can turn it off per block, and blocks saved before 1.3.0 keep their own setting. It never runs for visitors who ask for reduced motion, lasts about one second, and screen readers always get the final value. Turning this off stops the animation on every block and hides the per-block checkbox; each block keeps its own setting for when you turn it back on.'),
    ];
    $form['default_accent'] = StatCardStyles::picker([
      '#type' => 'select',
      '#title' => $this->t('Accent for the first new card'),
      '#options' => StatCardStyles::accentOptions(),
      '#meck_check' => 'accent',
      '#default_value' => StatCardsData::defaultAccent(),
      '#description' => $this->t('Later cards rotate through the palette. Accents are decorative bars; card text is always dark on white.'),
    ], 'accent');

    $rows = [];
    foreach (StatCardStyles::cardRatios() as $name => $ratio) {
      $rows[] = [
        $name,
        StatCardStyles::CARD[$name],
        sprintf('%.2f:1', $ratio),
        $ratio >= StatCardStyles::MIN_TEXT ? $this->t('Pass') : $this->t('Fail'),
      ];
    }
    foreach (StatCardStyles::BACKGROUNDS as $bg) {
      foreach (StatCardStyles::SECTION_TEXT as $name => $color) {
        $ratio = StatCardStyles::ratio($color, $bg['background']);
        $rows[] = [
          $bg['label'] . ' / ' . $name,
          $color . ' on ' . $bg['background'],
          sprintf('%.2f:1', $ratio),
          $ratio >= StatCardStyles::MIN_TEXT ? $this->t('Pass') : $this->t('Fail'),
        ];
      }
    }
    foreach (StatCardStyles::CHIPS as $mood => $chip) {
      $ratio = StatCardStyles::ratio($chip['text'], $chip['background']);
      $rows[] = [
        'trend chip (' . $mood . ')',
        $chip['text'] . ' on ' . $chip['background'],
        sprintf('%.2f:1', $ratio),
        $ratio >= StatCardStyles::MIN_TEXT ? $this->t('Pass') : $this->t('Fail'),
      ];
    }
    foreach (StatCardStyles::ICON_COLORS as $key => $icon) {
      $ratio = StatCardStyles::ratio($icon['color'], $icon['badge']);
      $rows[] = [
        'icon ' . $key . ' (3:1, decorative)',
        $icon['color'] . ' on ' . $icon['badge'],
        sprintf('%.2f:1', $ratio),
        $ratio >= StatCardStyles::MIN_UI ? $this->t('Pass') : $this->t('Fail'),
      ];
    }
    $form['contrast'] = [
      '#type' => 'details',
      '#title' => $this->t('Text contrast (WCAG 2.1 AA needs 4.5:1, icons 3:1)'),
      'table' => [
        '#type' => 'table',
        '#header' => [
          $this->t('Text'),
          $this->t('Colors'),
          $this->t('Contrast'),
          $this->t('Result'),
        ],
        '#rows' => $rows,
      ],
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $max = max(1, min(StatCardsData::HARD_MAX, (int) $form_state->getValue('max_cards')));
    $this->config('data_stat_cards.settings')
      ->set('max_cards', $max)
      ->set('allow_count_up', (bool) $form_state->getValue('allow_count_up'))
      ->set('default_accent', StatCardStyles::accentKey((string) $form_state->getValue('default_accent')))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
