<?php

declare(strict_types=1);

namespace Drupal\meck_image_text_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Block data for Meck Image Text Card: defaults, cleaning, colors and checks.
 *
 * Figma "Image Text Card": cards with an optional tag band, an optional
 * image, a title, optional text and an optional action. With a link the
 * action is either a "Learn More >" text link (the whole card is clickable
 * and gets the hover tint) or an approved Meck Button.
 */
final class ImageTextCardData {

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
   * Cards per row on wide screens.
   */
  public const COLUMNS = ['2', '3', '4', '5', '6'];

  /**
   * The card color a new block starts with (Figma Backgrounds/Dark Teal).
   */
  public const DEFAULT_COLOR = 'county_2027/teal';

  /**
   * The action style for the "Learn More >" text link.
   */
  public const LINK_STYLE = 'link';

  /**
   * The tone a block's buttons fall back to (an unknown saved tone).
   */
  public const DEFAULT_TONE = 'blue';

  /**
   * Minimum contrast of the card color against white (the tag band text).
   */
  public const MIN_RATIO = 4.5;

  /**
   * Defaults for a new block.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      // 1.6.0: heading styles: '' (same as the level), '1'-'6' or, for the
      // heading only, 'hidden'.
      'heading_display' => '',
      'card_level' => 'auto',
      'card_display' => '',
      'intro' => '',
      'columns' => '3',
      'color' => self::DEFAULT_COLOR,
      'cards' => [],
      'more_text' => 'See More',
      'more_link' => '',
      'default_image' => '',
      'phone' => 'stack',
      // 1.7.0: one button style for every card: 'link' ("Learn More >" text
      // links) or a Meck Button tone (button 1 Solid, button 2 White, the
      // outline of the same tone).
      'buttons' => self::LINK_STYLE,
    ];
  }

  /**
   * Phone layouts: one or two cards per row, or a swipe-through carousel.
   */
  public const PHONE = ['stack', 'two', 'carousel'];

  /**
   * An empty card.
   */
  public static function emptyCard(): array {
    return [
      'tag' => '',
      'media_uuid' => '',
      'title' => '',
      'text' => '',
      'link' => '',
      'action_text' => 'Learn More',
      'link2' => '',
      'action_text2' => '',
    ];
  }

  /**
   * A trimmed single-line string.
   */
  public static function line(mixed $value, int $max): string {
    $value = is_scalar($value) ? (string) $value : '';
    return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, $max);
  }

  /**
   * A heading level '1'-'6'.
   */
  public static function level(mixed $value, string $default = '2'): string {
    $value = ltrim(strtolower(is_scalar($value) ? (string) $value : ''), 'h');
    return preg_match('/^[1-6]$/', $value) ? $value : $default;
  }

  /**
   * A heading style: '', '1'-'6' or (when $hidden) 'hidden'; '' otherwise.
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
   * The card title level: the one chosen, or one below the section heading.
   */
  public static function cardLevel(array $data): string {
    $level = (string) ($data['card_level'] ?? '');
    return preg_match('/^[2-6]$/', $level) ? $level : (string) min(6, (int) $data['heading_level'] + 1);
  }

  /**
   * A pre-1.7.0 card action style: "link", or "solid:tone" / "white:tone".
   */
  public static function actionStyle(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    if ($value === self::LINK_STYLE) {
      return $value;
    }
    [$style, $tone] = array_pad(explode(':', $value, 2), 2, '');
    return in_array($style, ['solid', 'white'], TRUE) && isset(ButtonStyles::TONES[$tone]) ? "$style:$tone" : self::LINK_STYLE;
  }

  /**
   * The block's button style: 'link' or a Meck Button tone.
   */
  public static function buttons(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return $value === self::LINK_STYLE || isset(ButtonStyles::TONES[$value]) ? $value : self::LINK_STYLE;
  }

  /**
   * The block's button style from blocks saved before 1.7.0.
   *
   * Each card had its own styles then. The first card with a link decides:
   * "Learn More >" stays a link, a Meck Button keeps its tone.
   */
  public static function legacyButtons(array $cards): string {
    foreach ($cards as $card) {
      if (!is_array($card)) {
        continue;
      }
      if (static::line($card['link'] ?? '', 2048) !== '') {
        $style = static::actionStyle($card['action_style'] ?? self::LINK_STYLE);
        return $style === self::LINK_STYLE ? $style : explode(':', $style, 2)[1];
      }
      if (static::line($card['link2'] ?? '', 2048) !== '') {
        // Button 2 was always a Meck Button.
        $style = static::actionStyle($card['action_style2'] ?? '');
        return $style === self::LINK_STYLE ? self::DEFAULT_TONE : explode(':', $style, 2)[1];
      }
    }
    return self::LINK_STYLE;
  }

  /**
   * The Meck Button style of button 1 or 2: "solid:tone" or "white:tone".
   *
   * NULL with 'link' (both actions are "Learn More >" text links).
   */
  public static function buttonStyle(string $buttons, int $n): ?string {
    if ($buttons === self::LINK_STYLE) {
      return NULL;
    }
    return ($n === 1 ? 'solid:' : 'white:') . $buttons;
  }

  /**
   * How many buttons a card shows: 0, 1 or 2 (a link needs its text).
   */
  public static function buttonCount(array $card): int {
    return ($card['link'] !== '' ? 1 : 0) + ($card['link2'] !== '' && $card['action_text2'] !== '' ? 1 : 0);
  }

  /**
   * One cleaned card.
   */
  public static function cleanCard(array $card): array {
    $card += static::emptyCard();
    $uuid = is_scalar($card['media_uuid']) ? trim((string) $card['media_uuid']) : '';
    return [
      'tag' => static::line($card['tag'], 40),
      'media_uuid' => preg_match('/^[0-9a-f-]{36}$/i', $uuid) ? $uuid : '',
      'title' => static::line($card['title'], self::TITLE_MAX),
      'text' => mb_substr(trim(is_scalar($card['text']) ? (string) $card['text'] : ''), 0, 400),
      'link' => static::line($card['link'], 2048),
      'action_text' => static::line($card['action_text'], 80) ?: 'Learn More',
      'link2' => static::line($card['link2'], 2048),
      'action_text2' => static::line($card['action_text2'], 80),
    ];
  }

  /**
   * TRUE when a card has nothing in it.
   */
  public static function isEmpty(array $card): bool {
    return $card['title'] === '' && $card['tag'] === '' && $card['media_uuid'] === '' && $card['text'] === '' && $card['link'] === '' && $card['link2'] === '';
  }

  /**
   * Normalized block data (any saved or submitted shape).
   */
  public static function normalize(array $data): array {
    $d = $data + static::defaults();
    $cards = [];
    foreach (array_values((array) $d['cards']) as $card) {
      if (!is_array($card)) {
        continue;
      }
      $card = static::cleanCard($card);
      if (!static::isEmpty($card)) {
        $cards[] = $card;
      }
    }
    $color = is_scalar($d['color']) ? (string) $d['color'] : '';
    $buttons = array_key_exists('buttons', $data) ? static::buttons($data['buttons']) : static::legacyButtons(array_values((array) $d['cards']));
    return [
      'heading' => static::line($d['heading'], 120),
      'heading_level' => static::level($d['heading_level']),
      'heading_display' => static::display($d['heading_display']),
      'card_level' => preg_match('/^[2-6]$/', (string) $d['card_level']) ? (string) $d['card_level'] : 'auto',
      'card_display' => static::display($d['card_display'], FALSE),
      'intro' => static::line($d['intro'], 300),
      'columns' => in_array((string) $d['columns'], self::COLUMNS, TRUE) ? (string) $d['columns'] : '3',
      'color' => preg_match('~^[a-z0-9_]+/[a-z0-9_]+$~', $color) ? $color : self::DEFAULT_COLOR,
      'cards' => array_slice($cards, 0, self::MAX_CARDS),
      'more_text' => static::line($d['more_text'], 80) ?: 'See More',
      'more_link' => static::line($d['more_link'], 2048),
      'default_image' => is_scalar($d['default_image']) && preg_match('/^[0-9a-f-]{36}$/i', (string) $d['default_image']) ? (string) $d['default_image'] : '',
      'phone' => in_array((string) $d['phone'], self::PHONE, TRUE) ? (string) $d['phone'] : 'stack',
      'buttons' => $buttons,
    ];
  }

  /**
   * Errors for normalized data: field key => message.
   *
   * Card errors are keyed "cards.N.field" (N from 0).
   */
  public static function errors(array $data): array {
    $errors = [];
    if ($data['more_link'] !== '' && LinkField::safe($data['more_link']) === NULL) {
      $errors['more_link'] = new TranslatableMarkup('Use a page on this site, a path that starts with /, or an https:// address.');
    }
    if (static::hex($data['color']) === NULL) {
      $errors['color'] = new TranslatableMarkup('Pick a MeckNC Colors palette color for the cards.');
    }
    elseif (!static::passes((string) static::hex($data['color']))) {
      $errors['color'] = new TranslatableMarkup('That card color is too light for the white tag text (needs 4.5:1). Pick a darker palette color.');
    }
    if ($data['cards'] === []) {
      $errors['cards'] = new TranslatableMarkup('Add at least one card with a title.');
    }
    foreach ($data['cards'] as $i => $card) {
      $n = $i + 1;
      if ($card['title'] === '') {
        $errors["cards.$i.title"] = new TranslatableMarkup('Card @n: enter a title.', ['@n' => $n]);
      }
      if ($card['link'] !== '' && LinkField::safe($card['link']) === NULL) {
        $errors["cards.$i.link"] = new TranslatableMarkup('Card @n: use a page on this site, a path that starts with /, or an https:// address.', ['@n' => $n]);
      }
      if ($card['link2'] !== '' && LinkField::safe($card['link2']) === NULL) {
        $errors["cards.$i.link2"] = new TranslatableMarkup('Card @n, button 2: use a page on this site, a path that starts with /, or an https:// address.', ['@n' => $n]);
      }
      if ($card['link2'] !== '' && $card['action_text2'] === '') {
        $errors["cards.$i.action_text2"] = new TranslatableMarkup('Card @n: enter the text of button 2.', ['@n' => $n]);
      }
    }
    return $errors;
  }

  /**
   * The palette service, or NULL when meck_colors is not available.
   */
  public static function palette(): ?object {
    return \Drupal::hasContainer() && \Drupal::hasService('meck_colors.palette') ? \Drupal::service('meck_colors.palette') : NULL;
  }

  /**
   * The #rrggbb of a palette ref, or NULL.
   */
  public static function hex(string $ref): ?string {
    $hex = static::palette()?->hex($ref);
    return is_string($hex) && preg_match('/^#[0-9a-f]{6}$/i', $hex) ? strtolower($hex) : NULL;
  }

  /**
   * The CSS value of a palette ref (a var(--meck-…) value), or NULL.
   */
  public static function cssVar(string $ref): ?string {
    $css = static::palette()?->cssVar($ref);
    return is_string($css) && $css !== '' ? $css : NULL;
  }

  /**
   * WCAG 2.x contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
    $l = static function (string $hex): float {
      $hex = ltrim($hex, '#');
      $out = 0.0;
      foreach ([0.2126, 0.7152, 0.0722] as $i => $w) {
        $c = hexdec(substr($hex, $i * 2, 2)) / 255;
        $out += $w * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
      }
      return $out;
    };
    $la = $l($a);
    $lb = $l($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * TRUE when a color passes as a card color (4.5:1 with white).
   */
  public static function passes(string $hex): bool {
    return static::ratio($hex, '#ffffff') >= self::MIN_RATIO;
  }

  /**
   * The palette refs the card color picker offers: every passing color.
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(): array {
    $palette = static::palette();
    if (!$palette) {
      return [self::DEFAULT_COLOR];
    }
    $refs = [];
    foreach (array_keys($palette->groups()) as $group) {
      foreach (array_keys($palette->colors($group)) as $key) {
        $hex = static::hex("$group/$key");
        if ($hex !== NULL && static::passes($hex)) {
          $refs[] = "$group/$key";
        }
      }
    }
    return $refs ?: [self::DEFAULT_COLOR];
  }

}
