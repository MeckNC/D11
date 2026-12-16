<?php

declare(strict_types=1);

namespace Drupal\meck_icon_cta\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\SubformStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_icon_card\IconCardColors;
use Drupal\meck_icon_card\IconCardRenderer;
use Drupal\meck_icon_cta\IconCtaData;

/**
 * Icon CTA: square or large icon cards that send people to a page.
 *
 * With "No link" they are plain icon and text items, for a list or highlights.
 */
#[Block(
  id: 'meck_icon_cta_card',
  admin_label: new TranslatableMarkup('Icon CTA'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class IconCtaBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['label_display' => '0', 'data' => IconCtaData::defaults()] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * The saved cards replace the defaults (a deep merge would append them).
   */
  public function setConfiguration(array $configuration) {
    parent::setConfiguration($configuration);
    if (is_array($configuration['data']['cards'] ?? NULL)) {
      $this->configuration['data']['cards'] = array_values($configuration['data']['cards']);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * The normalized saved settings.
   */
  protected function data(): array {
    return IconCtaData::normalize((array) ($this->configuration['data'] ?? []));
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $d = $this->data();
    $form['#attached']['library'][] = 'meck_icon_cta/builder';
    $form['#attributes']['class'][] = 'mict-builder';
    // Fields that only large cards use.
    $parents = [...($form['#parents'] ?? ['settings']), 'section', 'style'];
    $style_input = array_shift($parents) . '[' . implode('][', $parents) . ']';
    $is_square = [':input[name="' . $style_input . '"]' => ['value' => 'square']];
    $large = ['invisible' => $is_square];
    // Fields that only cards with a link use.
    $no_link = [':input[name="' . substr($style_input, 0, -strlen('[style]')) . '[no_link]"]' => ['checked' => TRUE]];
    $linked = ['invisible' => $no_link];
    // A list of conditions means "any of these".
    $large_linked = ['invisible' => [$is_square, $no_link]];

    $form['section'] = [
      '#type' => 'details',
      '#title' => $this->t('Heading and style'),
      '#open' => TRUE,
    ];
    $s = &$form['section'];
    $s['heading'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Heading (optional)'),
      '#default_value' => $d['heading'],
      '#maxlength' => 120,
    ];
    $s['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading level'),
      '#options' => Heading::levelOptions(),
      '#default_value' => $d['heading_level'],
    ];
    $s['heading_display'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading style'),
      '#options' => Heading::displayOptions(),
      '#default_value' => $d['heading_display'],
      '#description' => $this->t('How big the heading looks. It does not change the heading level.'),
    ];
    $s['style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Card style'),
      '#options' => [
        'square' => $this->t('Square card: an icon with text below. The whole card is the link.'),
        'large' => $this->t('Large card, icon on top: a larger icon with text below, and optional additional text.'),
        'wide' => $this->t('Large card, icon beside the text: the same, with the icon on the left.'),
      ],
      '#default_value' => $d['style'],
    ];
    $s['no_link'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('No link: show the cards as plain items, not clickable'),
      '#default_value' => $d['no_link'],
      '#description' => $this->t('For a list or to highlight items. The cards have no border, background or hover effect, and need no link.'),
    ];
    $s['icon_size'] = [
      '#type' => 'select',
      '#title' => $this->t('Icon size'),
      '#options' => [
        'l' => $this->t('Large'),
        'xl' => $this->t('Extra large'),
        'xxl' => $this->t('Huge'),
      ],
      '#default_value' => $d['icon_size'],
      '#states' => $large,
    ];
    $s['icon_background'] = [
      '#type' => 'select',
      '#title' => $this->t('Icon background'),
      '#options' => [
        'none' => $this->t('None'),
        'light' => $this->t('Light circle'),
        'white' => $this->t('White circle'),
        'solid' => $this->t('Solid circle with a white icon'),
      ],
      '#default_value' => $d['icon_background'],
      '#description' => $this->t('A white circle only shows on cards with no link, in a section with a background color.'),
    ];
    $s['columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Cards per row'),
      '#options' => array_combine(IconCtaData::COLUMNS, IconCtaData::COLUMNS),
      '#default_value' => $d['columns'],
      '#description' => $this->t('On wide screens. Leftover cards go on a new row, centered. A narrow section gets fewer so cards are never squeezed.'),
    ];
    $s['phone_columns'] = [
      '#type' => 'select',
      '#title' => $this->t('Cards per row on phones'),
      '#options' => array_combine(IconCtaData::PHONE_COLUMNS, IconCtaData::PHONE_COLUMNS),
      '#default_value' => $d['phone_columns'],
    ];
    $s['color'] = \Drupal::service('element_info')->hasDefinition('meck_color_picker') ? [
      '#type' => 'meck_color_picker',
      '#title' => $this->t('Card color'),
      '#description' => $this->t('The icon, the card border and the light tint when someone points at a card. Only colors that show well on white are offered.'),
      '#refs' => IconCtaData::refs(),
      '#shades' => FALSE,
      '#empty_option' => FALSE,
      '#default_value' => $d['color'],
    ] : ['#type' => 'value', '#value' => $d['color']];
    $s['tone'] = [
      '#type' => 'select',
      '#title' => $this->t('Button color'),
      '#options' => ButtonStyles::TONES,
      '#default_value' => $d['tone'],
      '#states' => $large_linked,
    ];
    unset($s);

    // Card rows: the saved cards (at least one), plus rows added with "Add
    // card", minus rows taken off with "Remove". Rows keep their index so
    // typed values stay with their card when the list changes.
    $state = static::listState($form_state);
    $rows = $state->get('mict_rows') ?? range(0, max(1, count($d['cards'])) - 1);
    $state->set('mict_rows', $rows);
    $wrapper = Html::cleanCssIdentifier('mict-cards-' . implode('-', $form['#parents'] ?? ['settings']));
    $ajax = [
      'callback' => [static::class, 'cardsAjax'],
      'wrapper' => $wrapper,
      'effect' => 'none',
    ];
    $form['cards'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . $wrapper . '">',
      '#suffix' => '</div>',
    ];
    foreach (array_values($rows) as $position => $i) {
      $n = $position + 1;
      $new = !isset($d['cards'][$i]);
      $form['cards'][$i] = $this->cardForm($n, $d['cards'][$i] ?? IconCtaData::emptyCard(), $new, $large, $linked, $large_linked);
      $form['cards'][$i]['remove'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove card @n', ['@n' => $n]),
        '#name' => 'mict_remove_' . $wrapper . '_' . $i,
        '#mict_row' => $i,
        '#submit' => [[static::class, 'removeCardSubmit']],
        '#ajax' => $ajax,
        '#limit_validation_errors' => [],
        '#attributes' => ['class' => ['button--small', 'button--danger']],
        '#access' => count($rows) > 1,
      ];
    }
    $form['cards']['add'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add card'),
      '#name' => 'mict_add_' . $wrapper,
      '#submit' => [[static::class, 'addCardSubmit']],
      '#ajax' => $ajax,
      '#limit_validation_errors' => [],
      '#attributes' => ['class' => ['button--small']],
      '#access' => count($rows) < IconCtaData::MAX_CARDS,
    ];
    return $form;
  }

  /**
   * The fields of one card.
   */
  protected function cardForm(int $n, array $card, bool $new, array $large, array $linked, array $large_linked): array {
    $title = $card['text'] !== ''
      ? $this->t('Card @n: @text', ['@n' => $n, '@text' => $card['text']])
      : $this->t('Card @n', ['@n' => $n]);
    return [
      '#type' => 'details',
      '#title' => $title,
      '#open' => $new,
      '#attributes' => ['class' => ['mict-card-form']],
      'icon' => [
        '#type' => 'meck_fa_icon_picker',
        '#title' => $this->t('Card @n icon', ['@n' => $n]),
        '#default_value' => ['icon' => $card['icon'], 'style' => $card['icon_style']],
      ],
      'text' => [
        '#type' => 'textfield',
        '#title' => $this->t('Text'),
        '#default_value' => $card['text'],
        '#maxlength' => 160,
        '#description' => $this->t('Shown below the icon, for example "Log in to your Homeowner Dashboard".'),
      ],
      'body' => [
        '#type' => 'textarea',
        '#title' => $this->t('Additional text (optional)'),
        '#default_value' => $card['body'],
        '#maxlength' => IconCtaData::BODY_MAX,
        '#rows' => 3,
        '#description' => $this->t('Large cards only. Shown left aligned under the text. An empty line starts a new paragraph.'),
        '#states' => $large,
      ],
      'link' => LinkField::element(['#title' => $this->t('Link'), '#states' => $linked], $card['link']),
      'button' => [
        '#type' => 'textfield',
        '#title' => $this->t('Button text (optional)'),
        '#description' => $this->t('Large cards only. Leave empty for no button; the whole card is the link either way.'),
        '#default_value' => $card['button'],
        '#maxlength' => 60,
        '#states' => $large_linked,
      ],
    ];
  }

  /**
   * The form state that keeps the card rows (the whole form's, in a subform).
   */
  protected static function listState(FormStateInterface $form_state): FormStateInterface {
    return $form_state instanceof SubformStateInterface ? $form_state->getCompleteFormState() : $form_state;
  }

  /**
   * Adds one empty card ("Add card").
   */
  public static function addCardSubmit(array &$form, FormStateInterface $form_state): void {
    $state = static::listState($form_state);
    $rows = (array) ($state->get('mict_rows') ?? [0]);
    if (count($rows) < IconCtaData::MAX_CARDS) {
      $rows[] = $rows ? max($rows) + 1 : 0;
    }
    $state->set('mict_rows', array_values($rows));
    $state->setRebuild();
  }

  /**
   * Takes one card off ("Remove card").
   */
  public static function removeCardSubmit(array &$form, FormStateInterface $form_state): void {
    $state = static::listState($form_state);
    $rows = (array) ($state->get('mict_rows') ?? [0]);
    if (count($rows) > 1) {
      $rows = array_diff($rows, [$form_state->getTriggeringElement()['#mict_row'] ?? -1]);
    }
    $state->set('mict_rows', array_values($rows));
    $state->setRebuild();
  }

  /**
   * Ajax: the rebuilt card list.
   */
  public static function cardsAjax(array &$form, FormStateInterface $form_state): array {
    $parents = $form_state->getTriggeringElement()['#array_parents'];
    // "Add card" sits in the list; "Remove" sits in a card in the list.
    return NestedArray::getValue($form, array_slice($parents, 0, end($parents) === 'add' ? -1 : -2)) ?? [];
  }

  /**
   * The submitted cards, cleaned, keyed by form row (empty cards dropped).
   */
  protected function submittedCards(FormStateInterface $form_state): array {
    $out = [];
    foreach ((array) $form_state->getValue('cards') as $i => $row) {
      if (!is_array($row)) {
        continue;
      }
      $row['icon_style'] = $row['icon']['style'] ?? 'solid';
      $row['icon'] = $row['icon']['icon'] ?? '';
      $card = IconCtaData::cleanCard($row);
      if (!IconCtaData::isEmpty($card)) {
        $out[$i] = $card;
      }
    }
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state) {
    $cards = $this->submittedCards($form_state);
    $no_link = (bool) $form_state->getValue(['section', 'no_link']);
    if ($cards === []) {
      $form_state->setErrorByName('cards', $no_link
        ? $this->t('Add at least one card: an icon and its text.')
        : $this->t('Add at least one card: an icon, its text and a link.'));
    }
    $positions = array_flip(array_values(array_filter(array_keys($form['cards'] ?? []), 'is_int')));
    foreach ($cards as $i => $card) {
      foreach (IconCtaData::cardErrors($card, ($positions[$i] ?? $i) + 1, $no_link) as $field => $message) {
        $form_state->setErrorByName("cards][$i][$field", $message);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['label_display'] = '0';
    $this->configuration['data'] = IconCtaData::normalize([
      'cards' => array_values($this->submittedCards($form_state)),
    ] + (array) $form_state->getValue('section'));
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $d = $this->data();
    $cards = [];
    foreach ($d['cards'] as $card) {
      $link = $d['no_link'] ? NULL : IconCardRenderer::link($card['link']);
      if ((!$d['no_link'] && $link === NULL) || $card['text'] === '') {
        continue;
      }
      $out = [
        'icon' => $card['icon'] !== '' ? Markup::create(Icon::markup($card['icon'], $card['icon_style'])) : '',
        'text' => $card['text'],
      ];
      if ($d['style'] !== 'square') {
        $out['body'] = IconCtaData::paragraphs($card['body']);
      }
      if ($link !== NULL && $d['style'] !== 'square' && $card['button'] !== '') {
        // The button names its card, so "Learn More" is never on its own.
        $out['button'] = [
          '#type' => 'meck_button',
          '#label' => $card['button'],
          '#url' => $link['href'],
          '#tone' => $d['tone'],
          '#attributes' => $link['attributes'] + [
            'aria-label' => trim($card['button'] . ': ' . $card['text'] . ' ' . $link['suffix']),
            'class' => ['mict__button'],
          ],
        ];
      }
      elseif ($link !== NULL) {
        $out['link'] = $link;
      }
      $cards[] = $out;
    }
    $cache = ['tags' => [...Palette::TAGS, ButtonStyles::CACHE_TAG]];
    if ($cards === []) {
      return ['#cache' => $cache];
    }
    $display = $d['heading_display'];
    $heading_class = $display !== '' ? 'meckco-heading-' . $display : '';
    return [
      '#type' => 'component',
      '#component' => 'meck_icon_cta:icon-cta',
      '#props' => [
        'heading' => $d['heading'],
        'heading_tag' => 'h' . $d['heading_level'],
        'heading_class' => $display === Heading::HIDDEN ? 'visually-hidden' : $heading_class,
        'card_style' => $d['style'],
        'no_link' => $d['no_link'],
        'icon_size' => $d['icon_size'],
        'icon_background' => $d['icon_background'],
        'columns' => $d['columns'],
        'phone_columns' => $d['phone_columns'],
        'color' => (string) IconCardColors::css($d['color']),
        'cards' => $cards,
      ],
      '#attached' => ['library' => ['meck_fontawesome/webfont', 'meck_component_base/heading']],
      '#cache' => $cache,
    ];
  }

}
