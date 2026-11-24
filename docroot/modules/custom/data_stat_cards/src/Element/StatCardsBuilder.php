<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards\Element;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\FocusFirstCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\data_stat_cards\FontAwesome;
use Drupal\data_stat_cards\FormattedText;
use Drupal\data_stat_cards\StatCardsData;
use Drupal\data_stat_cards\StatCardStyles;

/**
 * Stat cards builder form element.
 *
 * Every control is a real, labelled form element. "Add card", "Remove card N"
 * and "Move card N up/down" are ordinary submit buttons (they work without
 * JavaScript) enhanced with AJAX. After an AJAX change, focus moves to a
 * sensible control and the change is announced to screen readers.
 *
 * Usage:
 * @code
 * $form['stat_cards'] = [
 *   '#type' => 'data_stat_cards_builder',
 *   '#default_value' => $section,
 *   '#required' => TRUE,
 * ];
 * @endcode
 *
 * The submitted value is a normalized section (see StatCardsData).
 */
#[FormElement('data_stat_cards_builder')]
class StatCardsBuilder extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#default_value' => [],
      '#process' => [
        [static::class, 'processBuilder'],
      ],
      '#element_validate' => [
        [static::class, 'validateBuilder'],
      ],
      '#attached' => [
        'library' => ['data_stat_cards/builder'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return $element['#default_value'] ?? [];
    }
    return is_array($input) ? $input : [];
  }

  /**
   * Returns the form state storage key for one builder instance.
   *
   * @return string[]
   *   The key.
   */
  protected static function storageKey(array $parents): array {
    return ['data_stat_cards', implode('][', $parents)];
  }

  /**
   * Builds the child elements.
   */
  public static function processBuilder(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $key = static::storageKey($element['#parents']);
    $state = $form_state->get($key);
    if (!is_array($state) || !isset($state['section'])) {
      $default = $element['#default_value'] ?? [];
      $state = [
        // Drop stored empty cards, then add one empty card if there are none.
        'section' => StatCardsData::normalize(StatCardsData::normalize(is_array($default) && $default ? $default : StatCardsData::defaults()), TRUE),
        'message' => '',
        'focus' => '',
      ];
      $form_state->set($key, $state);
    }
    $section = $state['section'];
    $element['#dsc_message'] = (string) ($state['message'] ?? '');
    $element['#dsc_focus'] = (string) ($state['focus'] ?? '');
    if ($element['#dsc_message'] !== '' || $element['#dsc_focus'] !== '') {
      $form_state->set($key, ['message' => '', 'focus' => ''] + $state);
    }
    $cards = $section['cards'];
    $count = count($cards);
    $max = StatCardsData::maxCards();
    $wrapper_id = 'dsc-builder-' . substr(hash('sha256', implode('-', $element['#array_parents'])), 0, 12);
    $name = 'dsc_' . substr(hash('sha256', implode('-', $element['#parents'])), 0, 8);
    $element['#dsc_wrapper_id'] = $wrapper_id;
    $element['#prefix'] = '<div id="' . $wrapper_id . '" class="dsc-builder">';
    $element['#suffix'] = '</div>';

    $button = static function (string $op, int $index, TranslatableMarkup $label, string $focus, array $classes = []) use ($element, $wrapper_id, $name): array {
      return [
        '#type' => 'submit',
        '#value' => $label,
        '#name' => $name . '_' . $op . '_' . $index,
        '#submit' => [[static::class, 'submitOperation']],
        '#limit_validation_errors' => [$element['#parents']],
        '#ajax' => [
          'callback' => [static::class, 'ajaxRefresh'],
          'wrapper' => $wrapper_id,
          'progress' => ['type' => 'throbber', 'message' => NULL],
        ],
        '#dsc_op' => $op,
        '#dsc_index' => $index,
        '#dsc_parents' => $element['#parents'],
        '#dsc_array_parents' => $element['#array_parents'],
        '#attributes' => [
          'class' => array_merge(['button--small', 'dsc-builder__op'], $classes),
          'data-dsc-focus' => $focus,
        ],
      ];
    };
    $required_label = ['class' => ['js-form-required', 'form-required']];

    if ($element['#dsc_message'] !== '') {
      $element['status'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#plain_text' => $element['#dsc_message'],
        '#attributes' => ['class' => ['dsc-builder__status']],
        '#weight' => -100,
      ];
    }
    $element['help'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => new TranslatableMarkup('Each card shows one big number with a label. Put the meaning in words: trends are always written out (“Up 4% from FY2025”), and arrows, icons and colors only back up the words.'),
      '#attributes' => ['class' => ['dsc-builder__help']],
      '#weight' => -99,
    ];

    $element['intro'] = [
      '#type' => 'text_format',
      '#title' => new TranslatableMarkup('Intro text'),
      '#default_value' => $section['intro']['value'],
      // NULL (saved format gone or disabled) selects the editor's default.
      '#format' => FormattedText::formFormat($section['intro']['format'] ?? NULL),
      '#rows' => 3,
      '#description' => new TranslatableMarkup('Optional short paragraph above the cards.'),
      '#weight' => -88,
    ];

    $element['layout'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Layout, background and animation'),
      '#open' => FALSE,
      '#weight' => -80,
    ];
    $element['layout']['columns'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Columns on wide screens'),
      '#options' => [
        'auto' => new TranslatableMarkup('Automatic (as many as fit)'),
        '2' => new TranslatableMarkup('2 columns'),
        '3' => new TranslatableMarkup('3 columns'),
        '4' => new TranslatableMarkup('4 columns'),
      ],
      '#default_value' => $section['columns'],
      '#description' => new TranslatableMarkup('Cards always stack in one column on phones and use two columns on tablets or narrow layout regions.'),
    ];
    $element['layout']['background'] = StatCardStyles::picker([
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Section background'),
      '#options' => StatCardStyles::backgroundOptions(),
      '#meck_check' => 'background',
      '#default_value' => $section['background'],
      '#description' => new TranslatableMarkup('Cards stay white on every background, so their text contrast never changes.'),
    ], 'background');
    $element['layout']['corners'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Corner style'),
      '#options' => [
        'rounded' => new TranslatableMarkup('Rounded'),
        'square' => new TranslatableMarkup('Square'),
      ],
      '#default_value' => $section['corners'],
      '#description' => new TranslatableMarkup('Rounded (12 pixels) is the default, the same as the live stream player and the galleries. Applies to the cards, the background box, icons and trend labels.'),
    ];
    if (StatCardsData::countUpAllowed()) {
      $element['layout']['count_up'] = [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Count up the numbers when they scroll into view'),
        '#default_value' => $section['count_up'],
        '#description' => new TranslatableMarkup('About one second. Never runs for visitors who ask their device to reduce motion, and screen readers always get the final number.'),
      ];
    }
    else {
      // Turned off site-wide: hide the checkbox but keep the saved value, so
      // turning it back on restores each block as it was. The renderer
      // never animates while it is off.
      $element['layout']['count_up'] = [
        '#type' => 'value',
        '#value' => $section['count_up'],
      ];
    }

    $element['cards'] = [
      '#type' => 'fieldset',
      '#title' => new TranslatableMarkup('Cards (@count of up to @max)', ['@count' => $count, '@max' => $max]),
      '#attributes' => ['class' => ['dsc-builder__cards']],
      '#weight' => -60,
    ];
    $element['cards']['items'] = ['#type' => 'container'];
    $open = $state['open'] ?? NULL;
    foreach ($cards as $i => $card) {
      $n = $i + 1;
      $item = [
        // Each card is a details element so long lists stay short. Open:
        // the first card on first load, empty (new) cards, the card that an
        // add, remove or move button just changed, and cards with errors.
        '#type' => 'details',
        '#title' => $card['label'] !== ''
          ? new TranslatableMarkup('Card @n: @label', ['@n' => $n, '@label' => $card['label']])
          : new TranslatableMarkup('Card @n', ['@n' => $n]),
        '#open' => $open === NULL ? $i === 0 : ($open === $i || StatCardsData::isEmptyCard($card)),
        '#attributes' => ['class' => ['dsc-builder__card']],
      ];
      $item['value'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Value'),
        '#default_value' => $card['value'],
        '#maxlength' => StatCardsData::MAX_LENGTH['value'],
        '#size' => 20,
        '#label_attributes' => $required_label,
        '#attributes' => ['aria-required' => 'true', 'data-dsc-focus' => "value-$i"],
        '#description' => new TranslatableMarkup('The big number as it should look, for example $2.4B, 1,250 or 98%.'),
      ];
      $item['value_sr'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Spoken value (optional)'),
        '#default_value' => $card['value_sr'],
        '#maxlength' => StatCardsData::MAX_LENGTH['value_sr'],
        '#description' => new TranslatableMarkup('How a screen reader should say the value, for example "2.4 billion dollars". Recommended for abbreviations such as $2.4B or 15K. When filled in, screen readers hear this instead of the value.'),
      ];
      if ($card['value_sr'] === '' && StatCardsData::looksAbbreviated($card['value'])) {
        $item['value_sr']['#description'] = [
          '#type' => 'html_tag',
          '#tag' => 'span',
          '#value' => new TranslatableMarkup('“@value” looks abbreviated. Add how it should be read, for example "2.4 billion dollars".', ['@value' => $card['value']]),
          '#attributes' => ['class' => ['dsc-builder__hint']],
        ];
      }
      $item['label'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Label'),
        '#default_value' => $card['label'],
        '#maxlength' => StatCardsData::MAX_LENGTH['label'],
        '#label_attributes' => $required_label,
        '#attributes' => ['aria-required' => 'true'],
        '#description' => new TranslatableMarkup('What the value measures, for example "Total county budget". Screen readers read the label first, then the value.'),
      ];
      // Optional card link. Same input rules as the core link widget: pick a
      // page from the suggestions, or type /path, ?query, #anchor or an
      // http(s) address. The entity_autocomplete validator is replaced by the
      // card validation, so any allowed path or address can be typed.
      $item['link'] = [
        '#type' => 'entity_autocomplete',
        '#target_type' => StatCardsData::LINK_TARGET_TYPE,
        '#process_default_value' => FALSE,
        '#element_validate' => [],
        '#title' => new TranslatableMarkup('Link (optional)'),
        '#default_value' => StatCardsData::linkDisplay($card['link']),
        '#maxlength' => StatCardsData::MAX_LENGTH['link'],
        '#attributes' => [
          // Do not search for page titles when a path is typed.
          'data-autocomplete-first-character-blacklist' => '/#?',
          'data-autocomplete-first-character-denylist' => '/#?',
        ],
        '#description' => new TranslatableMarkup('Makes the whole card a link. Start typing a page title and pick it from the list, or enter a path on this site such as /node/123 or /search?keyword=parks, or a full address starting with https://. The link is read out as the label and value, so no extra link text is needed. Leave empty for a card that is not a link.'),
      ];

      $item['icon_group'] = [
        '#type' => 'fieldset',
        '#title' => new TranslatableMarkup('Icon'),
        '#attributes' => ['class' => ['dsc-builder__group']],
      ];
      $item['icon_group']['icon'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Font Awesome icon (optional)'),
        '#default_value' => $card['icon'],
        '#maxlength' => StatCardsData::MAX_LENGTH['icon'],
        '#size' => 30,
        '#attributes' => ['spellcheck' => 'false', 'autocomplete' => 'off'],
        '#description' => new TranslatableMarkup('Use the icon name without the “fa-” or “fa-solid-” prefix, for example users, sack-dollar or tree. Look up icons at <a href=":url" target="_blank">fontawesome.com/search (opens in a new tab)</a>. Leave empty for no icon.', [':url' => 'https://fontawesome.com/search']),
      ];
      $item['icon_group']['icon_style'] = [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Icon style'),
        '#options' => StatCardStyles::iconStyleOptions(),
        '#default_value' => $card['icon_style'],
      ];
      $item['icon_group']['icon_color'] = StatCardStyles::picker([
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Icon color'),
        '#options' => StatCardStyles::iconColorOptions(),
        '#meck_check' => 'icon',
        '#default_value' => $card['icon_color'],
        '#description' => new TranslatableMarkup('Same choices as the site’s other icon components. The icon is decorative, so screen readers skip it.'),
      ], 'highlight');
      if (!FontAwesome::themeLibraryExists()) {
        $item['icon_group']['icon_color']['#description'] = new TranslatableMarkup('Same choices as the site’s other icon components. The icon is decorative, so screen readers skip it. Font Awesome is not available on this site (no meck theme), so icons are saved but not shown.');
      }

      $item['trend_group'] = [
        '#type' => 'fieldset',
        '#title' => new TranslatableMarkup('Trend'),
        '#attributes' => ['class' => ['dsc-builder__group']],
      ];
      $item['trend_group']['trend'] = [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Direction'),
        '#options' => [
          'none' => new TranslatableMarkup('None'),
          'up' => new TranslatableMarkup('Up'),
          'down' => new TranslatableMarkup('Down'),
          'flat' => new TranslatableMarkup('No change'),
        ],
        '#default_value' => $card['trend'],
        '#description' => new TranslatableMarkup('Adds a Font Awesome arrow. The direction is always written out as well.'),
      ];
      $item['trend_group']['trend_amount'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Change (optional)'),
        '#default_value' => $card['trend_amount'],
        '#maxlength' => StatCardsData::MAX_LENGTH['trend_amount'],
        '#size' => 20,
        '#description' => new TranslatableMarkup('For example 4%, 3 points or 5 days. Shown after the direction: “Up 4%”.'),
      ];
      $item['trend_group']['trend_compare'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Compared with (optional)'),
        '#default_value' => $card['trend_compare'],
        '#maxlength' => StatCardsData::MAX_LENGTH['trend_compare'],
        '#description' => new TranslatableMarkup('For example “from last year” or “from FY2025”.'),
      ];
      $item['trend_group']['trend_mood'] = [
        '#type' => 'radios',
        '#title' => new TranslatableMarkup('Is up good or bad?'),
        '#options' => [
          'up_good' => new TranslatableMarkup('Up is good (up shows teal, down shows red)'),
          'up_bad' => new TranslatableMarkup('Up is bad (up shows red, down shows teal)'),
          'neither' => new TranslatableMarkup('Neither (always gray)'),
        ],
        '#default_value' => $card['trend_mood'],
        '#description' => new TranslatableMarkup('Color only backs up the words. Screen readers also hear “an improvement” or “a decline”.'),
        '#after_build' => [[static::class, 'radiosDescription']],
      ];
      if ($card['trend_text'] !== '') {
        // Saved with 1.2.0. Still shown as written until Change or Compared
        // with is filled in.
        $item['trend_group']['trend_text'] = [
          '#type' => 'textfield',
          '#title' => new TranslatableMarkup('Trend text (from version 1.2.0)'),
          '#default_value' => $card['trend_text'],
          '#maxlength' => StatCardsData::MAX_LENGTH['trend_text'],
          '#description' => new TranslatableMarkup('Shown as written while Change and Compared with are empty. Fill in Change and Compared with to use the new trend label; this text is then removed when you save.'),
        ];
      }

      $item['meta'] = [
        '#type' => 'fieldset',
        '#title' => new TranslatableMarkup('Source and date'),
        '#attributes' => ['class' => ['dsc-builder__group']],
      ];
      $item['meta']['as_of_date'] = [
        '#type' => 'date',
        '#title' => new TranslatableMarkup('As of date (optional)'),
        '#default_value' => $card['as_of_date'],
      ];
      $item['meta']['as_of'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('…or a period (optional)'),
        '#default_value' => $card['as_of'],
        '#maxlength' => StatCardsData::MAX_LENGTH['as_of'],
        '#size' => 30,
        '#description' => new TranslatableMarkup('A date shows as “As of July 1, 2026”. A period such as FY2026 or Q3 2026 shows as written.'),
      ];
      $item['meta']['source_text'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Source text (optional)'),
        '#default_value' => $card['source_text'],
        '#maxlength' => StatCardsData::MAX_LENGTH['source_text'],
        '#description' => new TranslatableMarkup('Name the source, for example "FY2026 Adopted Budget". Shown as "Source: …".'),
      ];
      $item['meta']['source_url'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Source link (optional)'),
        '#default_value' => $card['source_url'],
        '#maxlength' => StatCardsData::MAX_LENGTH['source_url'],
        '#description' => new TranslatableMarkup('A page on this site starting with / or a full https:// address. Without a link the source shows as plain text.'),
      ];
      $item['accent'] = StatCardStyles::picker([
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Accent color'),
        '#options' => StatCardStyles::accentOptions(),
        '#meck_check' => 'accent',
        '#default_value' => $card['accent'],
        '#description' => new TranslatableMarkup('Decorative bar at the top of the card. Do not use color to carry meaning.'),
      ], 'accent');
      $item['ops'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['dsc-builder__ops']],
      ];
      if ($i > 0) {
        $item['ops']['up'] = $button('up', $i, new TranslatableMarkup('Move card @n up', ['@n' => $n]), "up-$i");
      }
      if ($i < $count - 1) {
        $item['ops']['down'] = $button('down', $i, new TranslatableMarkup('Move card @n down', ['@n' => $n]), "down-$i");
      }
      if ($count > 1) {
        $item['ops']['remove'] = $button('remove', $i, new TranslatableMarkup('Remove card @n', ['@n' => $n]), "remove-$i", ['dsc-builder__op--remove']);
      }
      $element['cards']['items'][$i] = $item;
    }
    if ($count < $max) {
      $element['cards']['add'] = $button('add', 0, new TranslatableMarkup('Add another card'), 'add', ['dsc-builder__op--add']);
    }
    else {
      $element['cards']['full'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => new TranslatableMarkup('This block has the maximum of @max cards. Use a second block for more.', ['@max' => $max]),
        '#attributes' => ['class' => ['dsc-builder__help'], 'tabindex' => '-1', 'data-dsc-focus' => 'add'],
      ];
    }
    return $element;
  }

  /**
   * Flattens submitted values into a raw section.
   *
   * @return array<string, mixed>
   *   The raw section.
   */
  protected static function rawValues(array $values): array {
    if (isset($values['layout']) && is_array($values['layout'])) {
      $values += $values['layout'];
      unset($values['layout']);
    }
    return $values;
  }

  /**
   * Validates and normalizes the builder value.
   */
  public static function validateBuilder(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $raw = static::rawValues((array) $form_state->getValue($element['#parents']));
    $trigger = $form_state->getTriggeringElement();
    $is_op = isset($trigger['#dsc_op']);
    if ($is_op) {
      $form_state->setValueForElement($element, StatCardsData::normalize($raw, TRUE));
      return;
    }
    $items = is_array($raw['cards']['items'] ?? NULL) ? $raw['cards']['items'] : [];
    $kept = 0;
    foreach ($items as $i => $item) {
      if (!is_array($item)) {
        continue;
      }
      $card = StatCardsData::normalizeCard($item);
      if (StatCardsData::isEmptyCard($card)) {
        continue;
      }
      $kept++;
      foreach (StatCardsData::validateCard($card) as $field => $message) {
        $target = static::cardField($element['cards']['items'][$i] ?? [], $field);
        if ($target !== NULL) {
          $form_state->setError($target, new TranslatableMarkup('Card @n: @message', [
            '@n' => $i + 1,
            '@message' => $message,
          ]));
        }
      }
    }
    if (!$kept && !empty($element['#required']) && isset($element['cards']['items'][0]['value'])) {
      $form_state->setError($element['cards']['items'][0]['value'], new TranslatableMarkup('Add at least one card with a value and a label.'));
    }
    $form_state->setValueForElement($element, StatCardsData::normalize($raw));
  }

  /**
   * Finds a card field, directly in the card or in one of its groups.
   *
   * @return array<string, mixed>|null
   *   The form element, or NULL.
   */
  protected static function cardField(array $item, string $field): ?array {
    if (isset($item[$field]) && is_array($item[$field])) {
      return $item[$field];
    }
    foreach (StatCardsData::GROUPS as $group) {
      if (isset($item[$group][$field]) && is_array($item[$group][$field])) {
        return $item[$group][$field];
      }
    }
    return NULL;
  }

  /**
   * Submit handler for the add, remove and move buttons.
   */
  public static function submitOperation(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $parents = $trigger['#dsc_parents'];
    $key = static::storageKey($parents);
    $section = $form_state->getValue($parents);
    if (!is_array($section) || !isset($section['cards'])) {
      $section = $form_state->get($key)['section'] ?? StatCardsData::defaults();
    }
    $section = StatCardsData::normalize($section, TRUE);
    $cards = $section['cards'];
    $count = count($cards);
    $i = (int) $trigger['#dsc_index'];
    $message = '';
    $focus = '';
    $open = $i;

    switch ($trigger['#dsc_op']) {
      case 'add':
        if ($count < StatCardsData::maxCards()) {
          $previous = $cards[$count - 1]['accent'] ?? NULL;
          $cards[] = StatCardsData::emptyCard(static::nextAccent($previous));
          $message = new TranslatableMarkup('Card @n added. Enter its value and label.', ['@n' => count($cards)]);
          $focus = 'value-' . (count($cards) - 1);
          $open = count($cards) - 1;
        }
        break;

      case 'remove':
        if ($count > 1 && isset($cards[$i])) {
          array_splice($cards, $i, 1);
          $message = new TranslatableMarkup('Card @n removed. @count cards left.', [
            '@n' => $i + 1,
            '@count' => count($cards),
          ]);
          $focus = 'value-' . min($i, count($cards) - 1);
          $open = min($i, count($cards) - 1);
        }
        break;

      case 'up':
      case 'down':
        $to = $trigger['#dsc_op'] === 'up' ? $i - 1 : $i + 1;
        if ($to >= 0 && $to < $count) {
          [$cards[$i], $cards[$to]] = [$cards[$to], $cards[$i]];
          $message = new TranslatableMarkup('Card @from moved to position @to.', ['@from' => $i + 1, '@to' => $to + 1]);
          $op = $trigger['#dsc_op'];
          $edge = $op === 'up' ? $to === 0 : $to === $count - 1;
          $focus = $edge ? ($op === 'up' ? 'down' : 'up') . "-$to" : "$op-$to";
          $open = $to;
        }
        break;
    }

    $section['cards'] = $cards;
    $form_state->set($key, [
      'section' => $section,
      'message' => (string) $message,
      'focus' => $focus,
      'open' => $open,
    ]);
    // Clear the submitted input so the rebuilt form shows the new order
    // instead of re-applying old values to shifted cards.
    $input = $form_state->getUserInput();
    NestedArray::unsetValue($input, $parents);
    $form_state->setUserInput($input);
    $form_state->setRebuild();
  }

  /**
   * Picks the next accent so new cards vary without editor effort.
   */
  protected static function nextAccent(?string $previous): string {
    $keys = array_keys(StatCardStyles::ACCENTS);
    $previous = $previous === NULL ? NULL : StatCardStyles::accentKey($previous);
    $at = $previous === NULL ? FALSE : array_search($previous, $keys, TRUE);
    // Rotate through the four main meck colors first.
    $main = [
      'primary-color-purple',
      'primary-color-teal',
      'primary-color-poppy-red-adjusted',
      'secondary-color-logo-blue',
    ];
    if ($at === FALSE) {
      return StatCardsData::defaultAccent();
    }
    $pos = array_search($previous, $main, TRUE);
    if ($pos !== FALSE) {
      return $main[($pos + 1) % count($main)];
    }
    return $keys[($at + 1) % count($keys)];
  }

  /**
   * After-build callback: fixes the radios' aria-describedby.
   */
  public static function radiosDescription(array $element): array {
    // Core copies the radios' aria-describedby ("ID--description") onto each
    // radio, but the composite fieldset prints the description as
    // "ID--wrapper--description" and already points to it. Drop the broken
    // reference from the radios so none points to a missing ID.
    foreach (Element::children($element) as $key) {
      unset($element[$key]['#attributes']['aria-describedby']);
    }
    return $element;
  }

  /**
   * AJAX callback: re-renders the builder, moves focus, announces the change.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $element = NestedArray::getValue($form, $trigger['#dsc_array_parents']);
    $wrapper = '#' . $element['#dsc_wrapper_id'];
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand($wrapper, $element));
    if (!empty($element['#dsc_message'])) {
      $response->addCommand(new AnnounceCommand($element['#dsc_message']));
    }
    if (!empty($element['#dsc_focus'])) {
      $response->addCommand(new FocusFirstCommand($wrapper . ' [data-dsc-focus="' . $element['#dsc_focus'] . '"]'));
    }
    return $response;
  }

}
