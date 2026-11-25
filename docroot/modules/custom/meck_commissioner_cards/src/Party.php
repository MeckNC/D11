<?php

declare(strict_types=1);

namespace Drupal\meck_commissioner_cards;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Party choices: the label shown on the card, an icon and a band color.
 *
 * Every party gets the same treatment: the party color on the top bar, the
 * name underline, the icon badge and the button, the party name in words
 * (color is never the only cue, WCAG 1.4.1), and white button text at 4.5:1
 * or better (checked in tests). "none" uses a neutral gray and shows no
 * party badge, for nonpartisan seats.
 */
final class Party {

  /**
   * Key => [label, icon, icon style, color].
   *
   * The color is the default fill of the party's Meck button tone (TONES),
   * used as the fallback for that tone's token, so the bar, underline, badge
   * and button of a card are one color.
   */
  public const PARTIES = [
    'democrat' => ['Democrat', 'democrat', 'solid', '#2058ca'],
    'republican' => ['Republican', 'republican', 'solid', '#d93838'],
    'libertarian' => ['Libertarian', 'flag-usa', 'solid', '#493c1a'],
    'green' => ['Green', 'leaf', 'solid', '#5b682b'],
    'unaffiliated' => ['Unaffiliated', 'circle-user', 'solid', '#5d594d'],
    'none' => ['No party shown', '', 'solid', '#001e62'],
  ];

  /**
   * The Meck button tone (meck_buttons 1.1.0+) for each party.
   */
  public const TONES = [
    'democrat' => 'blue',
    'republican' => 'red',
    'libertarian' => 'gold',
    'green' => 'green',
    'unaffiliated' => 'grey',
    'none' => 'navy',
  ];

  /**
   * The CSS color of a party: its Meck button tone's fill token.
   */
  public static function css(string $value): string {
    $key = static::key($value);
    return 'var(--meck-button-' . self::TONES[$key] . '-bg, ' . self::PARTIES[$key][3] . ')';
  }

  /**
   * The Meck button tone for a party key.
   */
  public static function tone(string $value): string {
    return self::TONES[static::key($value)];
  }

  /**
   * The white text drawn on every band.
   */
  public const TEXT = '#ffffff';

  /**
   * Form options: key => label.
   */
  public static function options(): array {
    $out = [];
    foreach (array_keys(self::PARTIES) as $key) {
      $out[$key] = static::label($key);
    }
    return $out;
  }

  /**
   * The translatable party name (literal strings, so they can be translated).
   */
  public static function label(string $key): TranslatableMarkup {
    return match ($key) {
      'democrat' => new TranslatableMarkup('Democrat'),
      'republican' => new TranslatableMarkup('Republican'),
      'libertarian' => new TranslatableMarkup('Libertarian'),
      'green' => new TranslatableMarkup('Green'),
      'unaffiliated' => new TranslatableMarkup('Unaffiliated'),
      default => new TranslatableMarkup('No party shown'),
    };
  }

  /**
   * A valid party key ('none' for anything unknown).
   */
  public static function key(string $value): string {
    return isset(self::PARTIES[$value]) ? $value : 'none';
  }

  /**
   * Display data for a party, or NULL for "none".
   *
   * @return array|null
   *   Keys: key, label (translatable), icon, style and color.
   */
  public static function get(string $value): ?array {
    $key = static::key($value);
    if ($key === 'none') {
      return NULL;
    }
    [, $icon, $style, $color] = self::PARTIES[$key];
    return [
      'key' => $key,
      'label' => static::label($key),
      'icon' => $icon,
      'style' => $style,
      'color' => $color,
    ];
  }

  /**
   * WCAG contrast ratio of two #rrggbb colors.
   */
  public static function contrast(string $a, string $b): float {
    $la = static::luminance($a);
    $lb = static::luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * WCAG relative luminance of a #rrggbb color.
   */
  public static function luminance(string $hex): float {
    $hex = ltrim($hex, '#');
    $out = 0.0;
    foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
      $c = hexdec(substr($hex, $i * 2, 2)) / 255;
      $c = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
      $out += $weight * $c;
    }
    return $out;
  }

}
