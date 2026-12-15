<?php

declare(strict_types=1);

namespace Drupal\meck_icon_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Block data for the Icon card component: defaults, cleaning and checks.
 */
final class IconCardData {

  /**
   * Longest card title kept: a page title's own limit (Mike, Dec. 7, 2026).
   *
   * Titles were cut mid-word at a shorter limit; the whole title shows now.
   */
  public const TITLE_MAX = 255;

  /**
   * Most cards in one block.
   */
  public const MAX_CARDS = 12;

  /**
   * Most "Also popular" links.
   */
  public const MAX_ALSO = 8;

  /**
   * Column choices: auto (fits the section) or a fixed 1-4.
   */
  public const COLUMNS = ['auto', '1', '2', '3', '4', '5', '6'];

  /**
   * Defaults for a new block.
   */
  public static function defaults(): array {
    return [
      'heading' => 'Popular Services',
      'heading_level' => '2',
      // 1.4.0: heading styles ('' = same as the level). The heading may be
      // 'hidden' (screen readers only); card titles may not.
      'heading_display' => '',
      'card_level' => 'auto',
      'card_display' => '',
      'intro' => '',
      'show_all' => TRUE,
      'all_text' => 'All services and departments',
      'all_link' => '',
      'columns' => 'auto',
      'cards' => [],
      'also_label' => 'Also popular:',
      'also_links' => [],
    ];
  }

  /**
   * A trimmed single-line string.
   */
  protected static function line(mixed $value, int $max): string {
    $value = is_scalar($value) ? (string) $value : '';
    $value = trim((string) preg_replace('/\s+/u', ' ', $value));
    return mb_substr($value, 0, $max);
  }

  /**
   * A heading level '1'-'6' (default '2').
   */
  public static function level(mixed $value, string $default = '2'): string {
    $value = is_scalar($value) ? (string) $value : '';
    $value = ltrim(strtolower($value), 'h');
    return preg_match('/^[1-6]$/', $value) ? $value : $default;
  }

  /**
   * A heading style: '', '1'-'6' or (when allowed) 'hidden'; else ''.
   */
  public static function display(mixed $value, bool $hidden = TRUE): string {
    $value = is_scalar($value) ? (string) $value : '';
    $options = Heading::displayOptions();
    if (!$hidden) {
      unset($options[Heading::HIDDEN]);
    }
    return isset($options[$value]) ? $value : '';
  }

  /**
   * The class of a heading style: '', visually-hidden or meckco-heading-N.
   */
  public static function displayClass(string $display): string {
    if ($display === Heading::HIDDEN) {
      return 'visually-hidden';
    }
    return preg_match('/^[1-6]$/', $display) ? 'meckco-heading-' . $display : '';
  }

  /**
   * The card title level: the one chosen, or one below the section heading.
   */
  public static function cardLevel(array $data): string {
    $level = (string) ($data['card_level'] ?? '');
    return preg_match('/^[2-6]$/', $level) ? $level : (string) min(6, (int) $data['heading_level'] + 1);
  }

  /**
   * Normalized block data (any saved or submitted shape).
   */
  public static function normalize(array $data): array {
    $d = $data + static::defaults();
    $out = [
      'heading' => static::line($d['heading'], 120),
      'heading_level' => static::level($d['heading_level']),
      'heading_display' => static::display($d['heading_display']),
      'card_level' => preg_match('/^[2-6]$/', (string) $d['card_level']) ? (string) $d['card_level'] : 'auto',
      'card_display' => static::display($d['card_display'], FALSE),
      'intro' => static::line($d['intro'], 300),
      // 1.3.0: the "view all" link can be turned off without losing its
      // text and address.
      'show_all' => !in_array($d['show_all'], [FALSE, 0, '0', ''], TRUE),
      'all_text' => static::line($d['all_text'], 60),
      'all_link' => trim(is_scalar($d['all_link']) ? (string) $d['all_link'] : ''),
      'columns' => in_array((string) $d['columns'], self::COLUMNS, TRUE) ? (string) $d['columns'] : 'auto',
      'cards' => static::cleanCards(is_array($d['cards']) ? $d['cards'] : []),
      'also_label' => static::line($d['also_label'], 80),
      'also_links' => static::cleanAlso(is_array($d['also_links']) ? $d['also_links'] : []),
    ];
    return $out;
  }

  /**
   * Cards in order (by weight when given), empty rows dropped.
   */
  public static function cleanCards(array $rows): array {
    $rows = array_values(array_filter($rows, 'is_array'));
    if ($rows !== [] && isset($rows[0]['weight'])) {
      $i = 0;
      foreach ($rows as &$row) {
        $row['_pos'] = $i++;
      }
      unset($row);
      usort($rows, [static::class, 'byWeight']);
    }
    $out = [];
    foreach ($rows as $row) {
      $card = [
        'icon' => FontAwesome::cleanName(static::line($row['icon'] ?? '', 60)),
        'icon_style' => FontAwesome::style((string) ($row['icon_style'] ?? 'solid')),
        'title' => static::line($row['title'] ?? '', self::TITLE_MAX),
        'description' => static::line($row['description'] ?? '', 200),
        'link' => trim(is_scalar($row['link'] ?? '') ? (string) ($row['link'] ?? '') : ''),
        'color' => is_string($row['color'] ?? NULL) ? trim($row['color']) : '',
      ];
      if ($card['icon'] === '' && $card['title'] === '' && $card['description'] === '' && $card['link'] === '') {
        continue;
      }
      if ($card['color'] === '') {
        $card['color'] = IconCardColors::defaultFor(count($out));
      }
      $out[] = $card;
      if (count($out) >= self::MAX_CARDS) {
        break;
      }
    }
    return $out;
  }

  /**
   * The "Also popular" links in order, empty rows dropped.
   */
  public static function cleanAlso(array $rows): array {
    $rows = array_values(array_filter($rows, 'is_array'));
    if ($rows !== [] && isset($rows[0]['weight'])) {
      $i = 0;
      foreach ($rows as &$row) {
        $row['_pos'] = $i++;
      }
      unset($row);
      usort($rows, [static::class, 'byWeight']);
    }
    $out = [];
    foreach ($rows as $row) {
      $link = [
        'text' => static::line($row['text'] ?? '', 80),
        'link' => trim(is_scalar($row['link'] ?? '') ? (string) ($row['link'] ?? '') : ''),
      ];
      if ($link['text'] === '' && $link['link'] === '') {
        continue;
      }
      $out[] = $link;
      if (count($out) >= self::MAX_ALSO) {
        break;
      }
    }
    return $out;
  }

  /**
   * Sorts rows by weight, then by their original position.
   */
  public static function byWeight(array $a, array $b): int {
    return [(int) ($a['weight'] ?? 0), $a['_pos']] <=> [(int) ($b['weight'] ?? 0), $b['_pos']];
  }

  /**
   * Problems with one card: field => message (empty when it is fine).
   */
  public static function cardErrors(array $card, int $n): array {
    $errors = [];
    if ($card['title'] === '') {
      $errors['title'] = new TranslatableMarkup('Card @n: add a title (or clear the whole row).', ['@n' => $n]);
    }
    if ($card['icon'] === '') {
      $errors['icon'] = new TranslatableMarkup('Card @n: pick an icon.', ['@n' => $n]);
    }
    elseif (!FontAwesome::isValidName($card['icon'])) {
      $errors['icon'] = new TranslatableMarkup('Card @n icon: use the Font Awesome name only (letters, numbers and dashes), for example credit-card.', ['@n' => $n]);
    }
    if ($card['link'] === '') {
      $errors['link'] = new TranslatableMarkup('Card @n: add the link the card goes to.', ['@n' => $n]);
    }
    elseif (LinkField::safe($card['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Card @n link: pick a page or paste a full web address starting with https://.', ['@n' => $n]);
    }
    $color = IconCardColors::error($card['color'], $n);
    if ($color) {
      $errors['color'] = $color;
    }
    return $errors;
  }

  /**
   * Problems with one "Also popular" link: field => message.
   */
  public static function alsoErrors(array $row, int $n): array {
    $errors = [];
    $missing = LinkField::pairMissing($row['text'], $row['link']);
    if ($missing === 'text') {
      $errors['text'] = new TranslatableMarkup('Also popular link @n: @m', ['@n' => $n, '@m' => LinkField::PAIR_ERROR]);
    }
    elseif ($missing === 'link' || $row['link'] === '') {
      $errors['link'] = new TranslatableMarkup('Also popular link @n: add the link, or clear the text.', ['@n' => $n]);
    }
    elseif (LinkField::safe($row['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Also popular link @n: pick a page or paste a full web address starting with https://.', ['@n' => $n]);
    }
    return $errors;
  }

  /**
   * Problems with the "All services" link: field => message.
   */
  public static function allErrors(array $data): array {
    if (empty($data['show_all']) || $data['all_link'] === '') {
      return [];
    }
    if ($data['all_text'] === '') {
      return ['all_text' => new TranslatableMarkup('"All services" link: @m', ['@m' => LinkField::PAIR_ERROR])];
    }
    if (LinkField::safe($data['all_link']) === NULL) {
      return ['all_link' => new TranslatableMarkup('"All services" link: pick a page or paste a full web address starting with https://.')];
    }
    return [];
  }

}
