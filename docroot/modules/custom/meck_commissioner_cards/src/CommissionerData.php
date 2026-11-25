<?php

declare(strict_types=1);

namespace Drupal\meck_commissioner_cards;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\LinkField;

/**
 * Saved settings of a Commissioner cards block: defaults, cleaning, checks.
 *
 * Block data: columns ('2', '3' or '4'; 4 is the most per row),
 * heading_level ('2' to '6', every card name) and cards. A card is a name,
 * seat ("Chair, District 4"), party key (Party::PARTIES), photo (media
 * UUID), short text, link (the bio page; required) and chair (TRUE shows it
 * first, on its own row, with a larger photo; only one card can be chair).
 */
final class CommissionerData {

  /**
   * Most cards in one block.
   */
  public const MAX_CARDS = 16;

  /**
   * Field length limits.
   */
  public const MAX_LENGTH = [
    'name' => 80,
    'seat' => 80,
    'text' => 240,
  ];

  /**
   * Cards-per-row choices (4 is the most).
   */
  public const COLUMNS = ['2', '3', '4'];

  /**
   * Block defaults.
   */
  public static function defaults(): array {
    return [
      'columns' => '3',
      'heading_level' => '3',
      'cards' => [],
    ];
  }

  /**
   * An empty card.
   */
  public static function emptyCard(): array {
    return [
      'name' => '',
      'seat' => '',
      'party' => 'none',
      'photo' => '',
      'text' => '',
      'link' => '',
      'chair' => FALSE,
    ];
  }

  /**
   * Normalized block data (unknown keys dropped, types fixed).
   */
  public static function normalize(array $data): array {
    $d = static::defaults();
    $columns = (string) ($data['columns'] ?? $d['columns']);
    $level = (string) ($data['heading_level'] ?? $d['heading_level']);
    $cards = [];
    $chair_seen = FALSE;
    foreach ((array) ($data['cards'] ?? []) as $card) {
      if (!is_array($card)) {
        continue;
      }
      $card = static::normalizeCard($card);
      if (static::isEmpty($card)) {
        continue;
      }
      // Only the first card marked chair keeps it.
      if ($card['chair']) {
        $card['chair'] = !$chair_seen;
        $chair_seen = TRUE;
      }
      $cards[] = $card;
    }
    return [
      'columns' => in_array($columns, self::COLUMNS, TRUE) ? $columns : $d['columns'],
      'heading_level' => preg_match('/^[2-6]$/', $level) ? $level : $d['heading_level'],
      'cards' => array_slice($cards, 0, self::MAX_CARDS),
    ];
  }

  /**
   * One normalized card.
   */
  public static function normalizeCard(array $card): array {
    $out = static::emptyCard();
    foreach (['name', 'seat', 'text'] as $key) {
      $out[$key] = trim((string) preg_replace('/\s+/u', ' ', (string) ($card[$key] ?? '')));
    }
    $out['party'] = Party::key((string) ($card['party'] ?? ''));
    $photo = trim((string) ($card['photo'] ?? ''));
    $out['photo'] = preg_match('/^[0-9a-f-]{36}$/i', $photo) ? strtolower($photo) : '';
    $out['link'] = trim((string) ($card['link'] ?? ''));
    $out['chair'] = !empty($card['chair']);
    return $out;
  }

  /**
   * TRUE when the editor left every field of a card empty.
   */
  public static function isEmpty(array $card): bool {
    foreach (['name', 'seat', 'photo', 'text', 'link'] as $key) {
      if (trim((string) ($card[$key] ?? '')) !== '') {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Problems that block saving one (non-empty) card: field => message.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when the card can be saved.
   */
  public static function cardErrors(array $card, int $n): array {
    $errors = [];
    $args = ['@n' => $n];
    if ($card['name'] === '') {
      $errors['name'] = new TranslatableMarkup('Card @n: add the name (or clear the whole card).', $args);
    }
    if ($card['link'] === '') {
      $errors['link'] = new TranslatableMarkup('Card @n: add the bio page this card links to.', $args);
    }
    elseif (LinkField::safe($card['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Card @n link: pick a page or paste a full web address starting with https://.', $args);
    }
    foreach (self::MAX_LENGTH as $key => $max) {
      if (!isset($errors[$key]) && mb_strlen((string) $card[$key]) > $max) {
        $errors[$key] = new TranslatableMarkup('Card @n: keep it to @max characters.', $args + ['@max' => $max]);
      }
    }
    return $errors;
  }

  /**
   * The chair card first, then the rest in their order.
   *
   * @return array
   *   Keys: chair (the chair card or NULL) and cards (the rest).
   */
  public static function split(array $cards): array {
    $chair = NULL;
    $rest = [];
    foreach ($cards as $card) {
      if ($card['chair'] && $chair === NULL) {
        $chair = $card;
        continue;
      }
      $rest[] = $card;
    }
    return ['chair' => $chair, 'cards' => $rest];
  }

}
