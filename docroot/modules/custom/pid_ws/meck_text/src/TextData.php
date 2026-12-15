<?php

declare(strict_types=1);

namespace Drupal\meck_text;

/**
 * The saved settings of a Meck Text block.
 *
 * text: the HTML and its text format; bg_color: a MeckNC Colors ref or ''
 * (none); text_color: a ref or '' (automatic: white or County black on a
 * background, the default text color without one); use_palette_colors:
 * use the MeckNC Colors palette in place of typography color tokens.
 */
final class TextData {

  /**
   * White and County black, the automatic text colors.
   */
  public const WHITE = '#ffffff';
  public const BLACK = '#333333';

  /**
   * Minimum contrast for text (WCAG AA, normal text).
   */
  public const MIN_RATIO = 4.5;

  /**
   * How much of its column the block fills (1.2.0, Mike, Dec. 9, 2026).
   *
   * "reading" (1.2.1) caps the block at a readable line length (75
   * characters). In a narrower column it fills the column. 1.3.0: 100% is
   * the default, except on news.
   */
  public const WIDTHS = [
    '100' => '100% (fill the column)',
    '75' => '75%',
    '67' => '67%',
    '50' => '50%',
    'reading' => 'Reading width (75ch)',
  ];

  /**
   * Where a narrower block sits in its column (1.2.0).
   *
   * The text inside always stays left aligned.
   */
  public const ALIGNS = [
    'left' => 'Left',
    'center' => 'Middle',
    'right' => 'Right',
  ];

  /**
   * Default settings.
   */
  public static function defaults(): array {
    return [
      'text' => ['value' => '', 'format' => NULL],
      'bg_color' => '',
      'text_color' => '',
      'use_palette_colors' => FALSE,
      'width' => self::DEFAULT_WIDTH,
      'align' => 'left',
    ];
  }

  /**
   * The width of a new block, and of one saved with none (1.3.0).
   */
  public const DEFAULT_WIDTH = '100';

  /**
   * The width a newly added block starts with on news (1.2.3, #1020).
   */
  public const NEWS_WIDTH = '75';

  /**
   * The news content types, which keep their narrower text (1.3.0).
   */
  public const NEWS_BUNDLES = ['news', 'meck_news'];

  /**
   * Whether a content type is news.
   */
  public static function isNews(?string $bundle): bool {
    return in_array($bundle, self::NEWS_BUNDLES, TRUE);
  }

  /**
   * Cleans saved or submitted settings.
   */
  public static function normalize(array $d): array {
    $text = $d['text'] ?? [];
    if (is_string($text)) {
      $text = ['value' => $text];
    }
    $format = $text['format'] ?? NULL;
    return [
      'text' => [
        'value' => is_string($text['value'] ?? NULL) ? $text['value'] : '',
        'format' => is_string($format) && preg_match('/^[a-z0-9_]{1,255}$/', $format) ? $format : NULL,
      ],
      'bg_color' => self::ref($d['bg_color'] ?? ''),
      'text_color' => self::ref($d['text_color'] ?? ''),
      'use_palette_colors' => (bool) ($d['use_palette_colors'] ?? FALSE),
      'width' => isset(self::WIDTHS[(string) ($d['width'] ?? '')]) ? (string) $d['width'] : self::DEFAULT_WIDTH,
      'align' => isset(self::ALIGNS[(string) ($d['align'] ?? '')]) ? (string) $d['align'] : 'left',
    ];
  }

  /**
   * A palette ref ("group/name" or "group/name:shade") or ''.
   */
  public static function ref(mixed $v): string {
    return is_string($v) && preg_match('#^[a-z0-9_]+/[a-z0-9_]+(:(dark|light)-[1-6])?$#', $v) ? $v : '';
  }

  /**
   * The automatic text color on a background hex: white or County black,
   * whichever reaches 4.5:1, or NULL when neither does.
   */
  public static function autoText(string $bg_hex): ?string {
    $w = self::ratio(self::WHITE, $bg_hex);
    $b = self::ratio(self::BLACK, $bg_hex);
    $best = $w >= $b ? [self::WHITE, $w] : [self::BLACK, $b];
    return $best[1] >= self::MIN_RATIO ? $best[0] : NULL;
  }

  /**
   * White or County black, whichever contrasts more (even below 4.5:1).
   */
  public static function autoTextBest(string $bg_hex): string {
    return self::ratio(self::WHITE, $bg_hex) >= self::ratio(self::BLACK, $bg_hex) ? self::WHITE : self::BLACK;
  }

  /**
   * WCAG contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
    $l = static function (string $hex): float {
      $hex = ltrim($hex, '#');
      $c = [];
      foreach ([0, 2, 4] as $i) {
        $v = hexdec(substr($hex, $i, 2)) / 255;
        $c[] = $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
      }
      return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };
    $x = $l($a);
    $y = $l($b);
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
  }

  /**
   * The text hex for a pair, or NULL when the pair is not readable.
   *
   * @param string|null $bg_hex
   *   Background hex, or NULL for none (the page is assumed white).
   * @param string|null $text_hex
   *   Chosen text hex, or NULL for automatic.
   *
   * @return string|null|false
   *   The text hex to print, NULL to print none (theme text color), FALSE
   *   when the chosen colors fail 4.5:1.
   */
  public static function textFor(?string $bg_hex, ?string $text_hex): string|null|false {
    if ($text_hex === NULL) {
      if ($bg_hex === NULL) {
        return NULL;
      }
      return self::autoText($bg_hex) ?? FALSE;
    }
    return self::ratio($text_hex, $bg_hex ?? self::WHITE) >= self::MIN_RATIO ? $text_hex : FALSE;
  }

}
