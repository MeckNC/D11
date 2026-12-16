<?php

declare(strict_types=1);

namespace Drupal\meck_icon_cta;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;
use Drupal\meck_fontawesome\Icon;
use Drupal\meck_icon_card\IconCardColors;

/**
 * Icon CTA block data: defaults, cleaning and checks.
 */
final class IconCtaData {

  public const MAX_CARDS = 12;
  public const STYLES = ['square', 'large', 'wide'];
  public const ICON_BACKGROUNDS = ['none', 'light', 'white', 'solid'];
  public const ICON_SIZES = ['l', 'xl', 'xxl'];
  public const COLUMNS = ['1', '2', '3', '4', '5', '6'];
  public const PHONE_COLUMNS = ['1', '2'];
  public const DEFAULT_COLOR = 'county_2027/bright_blue';
  public const BODY_MAX = 500;

  /**
   * Least contrast of the card color on white (WCAG 1.4.11, graphics).
   *
   * The color paints the icon and the card border, never text.
   */
  public const MIN_RATIO = 3.0;

  /**
   * Defaults for a new block.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'style' => 'square',
      'no_link' => FALSE,
      'icon_size' => 'l',
      'icon_background' => 'light',
      'columns' => '4',
      'phone_columns' => '1',
      'color' => self::DEFAULT_COLOR,
      'tone' => 'blue',
      'cards' => [],
    ];
  }

  /**
   * An empty card.
   */
  public static function emptyCard(): array {
    return [
      'icon' => '',
      'icon_style' => 'solid',
      'text' => '',
      'body' => '',
      'link' => '',
      'button' => '',
    ];
  }

  /**
   * A trimmed single-line string.
   */
  private static function line(mixed $value, int $max): string {
    $value = is_scalar($value) ? (string) $value : '';
    return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, $max);
  }

  /**
   * The value when it is one of the choices, else the default.
   */
  private static function choice(mixed $value, array $choices, string $default): string {
    $value = is_scalar($value) ? (string) $value : '';
    return in_array($value, $choices, TRUE) ? $value : $default;
  }

  /**
   * One cleaned card.
   */
  public static function cleanCard(array $card): array {
    $card += static::emptyCard();
    $icon = Icon::cleanName(static::line($card['icon'], 60));
    $icon_style = is_scalar($card['icon_style']) ? (string) $card['icon_style'] : '';
    $body = is_scalar($card['body']) ? str_replace(["\r\n", "\r"], "\n", (string) $card['body']) : '';
    return [
      'icon' => Icon::isValidName($icon) ? $icon : '',
      'icon_style' => Icon::isValidStyle($icon_style) ? $icon_style : 'solid',
      'text' => static::line($card['text'], 160),
      'body' => mb_substr(trim($body), 0, self::BODY_MAX),
      'link' => static::line($card['link'], 2048),
      'button' => static::line($card['button'], 60),
    ];
  }

  /**
   * TRUE when a card has no icon, text or link.
   */
  public static function isEmpty(array $card): bool {
    return $card['icon'] === '' && $card['text'] === '' && $card['body'] === '' && $card['link'] === '';
  }

  /**
   * Normalized block data (any saved or submitted shape).
   */
  public static function normalize(array $data): array {
    $defaults = static::defaults();
    $d = $data + $defaults;
    $cards = [];
    foreach ((array) $d['cards'] as $card) {
      if (is_array($card) && !static::isEmpty($card = static::cleanCard($card))) {
        $cards[] = $card;
      }
    }
    $displays = array_map('strval', array_keys(Heading::displayOptions()));
    return [
      'heading' => static::line($d['heading'], 120),
      'heading_level' => Heading::levelValue($d['heading_level']) ?? '2',
      'heading_display' => static::choice($d['heading_display'], $displays, ''),
      'style' => static::choice($d['style'], self::STYLES, $defaults['style']),
      'no_link' => !empty($d['no_link']),
      'icon_size' => static::choice($d['icon_size'], self::ICON_SIZES, $defaults['icon_size']),
      'icon_background' => static::choice($d['icon_background'], self::ICON_BACKGROUNDS, $defaults['icon_background']),
      'columns' => static::choice($d['columns'], self::COLUMNS, $defaults['columns']),
      'phone_columns' => static::choice($d['phone_columns'], self::PHONE_COLUMNS, $defaults['phone_columns']),
      'color' => static::color($d['color']),
      'tone' => static::choice($d['tone'], array_keys(ButtonStyles::TONES), $defaults['tone']),
      'cards' => array_slice($cards, 0, self::MAX_CARDS),
    ];
  }

  /**
   * A palette ref that reads on the white card, else the default.
   */
  public static function color(mixed $value): string {
    $hex = is_string($value) ? IconCardColors::hex($value) : NULL;
    return $hex !== NULL && static::passes($hex) ? $value : self::DEFAULT_COLOR;
  }

  /**
   * TRUE when a color is strong enough for the icon and border on white.
   */
  public static function passes(string $hex): bool {
    return IconCardColors::ratio($hex, IconCardColors::WHITE) >= self::MIN_RATIO;
  }

  /**
   * The palette refs the color picker offers.
   */
  public static function refs(): array {
    if (!\Drupal::hasService('meck_colors.palette')) {
      return IconCardColors::refs();
    }
    $palette = \Drupal::service('meck_colors.palette');
    $refs = [];
    foreach (array_keys($palette->groups()) as $group) {
      foreach (array_keys($palette->colors($group)) as $key) {
        $hex = IconCardColors::hex($group . '/' . $key);
        if ($hex !== NULL && static::passes($hex)) {
          $refs[] = $group . '/' . $key;
        }
      }
    }
    return $refs;
  }

  /**
   * The additional text as paragraphs (an empty line starts a new one).
   */
  public static function paragraphs(string $body): array {
    return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', $body) ?: []), 'strlen'));
  }

  /**
   * Problems with one cleaned card: field => message.
   *
   * Cards in a "No link" block need no link.
   */
  public static function cardErrors(array $card, int $n, bool $no_link = FALSE): array {
    $errors = [];
    if ($card['icon'] === '') {
      $errors['icon'] = new TranslatableMarkup('Card @n: pick an icon.', ['@n' => $n]);
    }
    if ($card['text'] === '') {
      $errors['text'] = new TranslatableMarkup('Card @n: add the text under the icon.', ['@n' => $n]);
    }
    if (!$no_link && LinkField::safe($card['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Card @n: pick the page the card goes to, or paste a full web address starting with https://.', ['@n' => $n]);
    }
    return $errors;
  }

}
