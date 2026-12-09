<?php

declare(strict_types=1);

namespace Drupal\meck_cta;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Saved settings of a CTA block: defaults, cleaning and checks.
 *
 * Block data: columns ('1', '2' or '3'), heading_level ('2' to '6', the
 * level of every card heading), heading_display ('' = same as the level, or
 * '1' to '6': how big the card headings look, not their level) and cards
 * (1 to MAX_CARDS). A card is an
 * optional Font Awesome icon (name + style), a heading, short text, the
 * button text, the link the whole card goes to, and three palette swatches
 * (background, trim, button).
 */
final class CtaData {

  /**
   * Most cards in one block (two rows of three).
   */
  public const MAX_CARDS = 6;

  /**
   * Field length limits.
   */
  public const MAX_LENGTH = [
    'heading' => 80,
    'text' => 220,
    'button_text' => 40,
    'icon' => 60,
  ];

  /**
   * Column choices.
   */
  public const COLUMNS = ['1', '2', '3'];

  /**
   * Block defaults.
   */
  public static function defaults(): array {
    return [
      'columns' => '2',
      'heading_level' => '2',
      'heading_display' => '',
      'cards' => [],
    ];
  }

  /**
   * Card heading style options: same as the level, or look like H1 to H6.
   */
  public static function displayOptions(): array {
    $options = Heading::displayOptions();
    unset($options[Heading::HIDDEN]);
    return $options;
  }

  /**
   * An empty card with the default colors.
   */
  public static function emptyCard(): array {
    return [
      'icon' => '',
      'icon_style' => 'solid',
      'heading' => '',
      'text' => '',
      'button_text' => '',
      'link' => '',
    ] + CtaColors::DEFAULTS;
  }

  /**
   * Normalized block data (unknown keys dropped, types fixed).
   */
  public static function normalize(array $data): array {
    $d = static::defaults();
    $columns = (string) ($data['columns'] ?? $d['columns']);
    $level = (string) ($data['heading_level'] ?? $d['heading_level']);
    $display = (string) ($data['heading_display'] ?? '');
    $cards = [];
    foreach ((array) ($data['cards'] ?? []) as $card) {
      if (!is_array($card)) {
        continue;
      }
      $card = static::normalizeCard($card);
      if (static::isEmpty($card)) {
        continue;
      }
      $cards[] = $card;
    }
    return [
      'columns' => in_array($columns, self::COLUMNS, TRUE) ? $columns : $d['columns'],
      'heading_level' => preg_match('/^[2-6]$/', $level) ? $level : $d['heading_level'],
      'heading_display' => isset(static::displayOptions()[$display]) ? $display : '',
      'cards' => array_slice($cards, 0, self::MAX_CARDS),
    ];
  }

  /**
   * One normalized card.
   */
  public static function normalizeCard(array $card): array {
    $out = static::emptyCard();
    foreach (['heading', 'button_text'] as $key) {
      $out[$key] = static::line((string) ($card[$key] ?? ''));
    }
    $out['text'] = trim((string) preg_replace('/\s+/u', ' ', (string) ($card['text'] ?? '')));
    $out['link'] = trim((string) ($card['link'] ?? ''));
    $out['icon'] = FontAwesome::cleanName((string) ($card['icon'] ?? ''));
    $out['icon_style'] = FontAwesome::style((string) ($card['icon_style'] ?? 'solid'));
    foreach (CtaColors::FIELDS as $field) {
      $value = (string) ($card[$field] ?? '');
      $out[$field] = CtaColors::isRef($value) ? $value : CtaColors::DEFAULTS[$field];
    }
    return $out;
  }

  /**
   * TRUE when the editor left every text field of a card empty.
   */
  public static function isEmpty(array $card): bool {
    foreach (['heading', 'text', 'button_text', 'link', 'icon'] as $key) {
      if (trim((string) ($card[$key] ?? '')) !== '') {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * One line of text: whitespace collapsed, trimmed.
   */
  public static function line(string $value): string {
    return trim((string) preg_replace('/\s+/u', ' ', $value));
  }

  /**
   * Problems that block saving one (non-empty) card: field => message.
   *
   * @param array $card
   *   A normalized card.
   * @param int $n
   *   The card number shown to the editor (1-based).
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when the card can be saved.
   */
  public static function cardErrors(array $card, int $n): array {
    $errors = [];
    $args = ['@n' => $n];
    if ($card['heading'] === '') {
      $errors['heading'] = new TranslatableMarkup('Card @n: add a heading (or clear the whole card).', $args);
    }
    if ($card['button_text'] === '') {
      $errors['button_text'] = new TranslatableMarkup('Card @n: add the button text, for example "Learn more about HOMES".', $args);
    }
    if ($card['link'] === '') {
      $errors['link'] = new TranslatableMarkup('Card @n: add the page or web address the card goes to.', $args);
    }
    elseif (LinkField::safe($card['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Card @n link: pick a page or paste a full web address starting with https://.', $args);
    }
    foreach (self::MAX_LENGTH as $key => $max) {
      if (!isset($errors[$key]) && mb_strlen((string) $card[$key]) > $max) {
        $errors[$key] = new TranslatableMarkup('Card @n: keep it to @max characters.', $args + ['@max' => $max]);
      }
    }
    if ($card['icon'] !== '' && !FontAwesome::isValidName($card['icon'])) {
      $errors['icon'] = new TranslatableMarkup('Card @n icon: use a Font Awesome icon name like briefcase or fire (no spaces).', $args);
    }
    return $errors + CtaColors::errors($card, $n);
  }

}
