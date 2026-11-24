<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder;

use Drupal\Core\Session\AccountInterface;
use Drupal\filter\Entity\FilterFormat;
use Drupal\filter\FilterFormatInterface;
use Drupal\meck_component_base\ComponentColors;

/**
 * Site-wide settings: header color styles and allowed text formats.
 *
 * Settings live in the responsive_table_builder.settings config object and can
 * be changed at /admin/config/content/responsive-table-builder, with
 * "drush config:edit responsive_table_builder.settings", through config
 * import, or with a $config override in settings.php.
 */
final class TableSettings {

  /**
   * Config object name.
   */
  public const CONFIG = 'responsive_table_builder.settings';

  /**
   * Minimum text contrast for a header style (WCAG 2.1 SC 1.4.3, level AA).
   */
  public const MIN_CONTRAST = 4.5;

  /**
   * Which header cells a style applies to.
   */
  public const TARGETS = ['both', 'col', 'row'];

  /**
   * Built-in header styles, used when the config object is missing.
   *
   * Taken from the Mecklenburg County "meck" theme (USWDS based) palette. Each
   * entry: label, classes (theme classes printed on the th), background and
   * text colors (fallback values applied by this module's CSS).
   */
  public const DEFAULT_HEADER_STYLES = [
    'primary-color-purple' => [
      'label' => 'Purple, white text',
      'classes' => 'bg-meckco-primary-color-purple',
      'background' => '#211746',
      'text' => '#ffffff',
      'background_ref' => 'county_2020/purple',
      'text_ref' => 'county_2020/white',
    ],
    'secondary-color-logo-blue' => [
      'label' => 'Logo blue, white text',
      'classes' => 'bg-meckco-secondary-color-logo-blue',
      'background' => '#001e62',
      'text' => '#ffffff',
      'background_ref' => 'county_2020/logo_blue',
      'text_ref' => 'county_2020/white',
    ],
    'primary-color-teal' => [
      'label' => 'Teal, white text',
      'classes' => 'bg-meckco-primary-color-teal',
      'background' => '#00768a',
      'text' => '#ffffff',
      'background_ref' => 'county_2020/teal',
      'text_ref' => 'county_2020/white',
    ],
    'primary-color-poppy-red-adjusted' => [
      'label' => 'Poppy red adjusted, white text',
      'classes' => 'bg-meckco-primary-color-poppy-red-adjusted',
      'background' => '#d93838',
      'text' => '#ffffff',
      'background_ref' => 'county_2020/poppy_red_adjusted',
      'text_ref' => 'county_2020/white',
    ],
    'color-faded-purple' => [
      'label' => 'Faded purple, purple text',
      'classes' => 'bg-meckco-color-faded-purple',
      'background' => '#f5f5fa',
      'text' => '#211746',
      'background_ref' => 'county_2020/faded_purple',
      'text_ref' => 'county_2020/purple',
    ],
    'color-overlay-gray' => [
      'label' => 'Overlay gray, dark text',
      'classes' => 'bg-meckco-color-overlay-gray',
      'background' => '#f5f5f6',
      'text' => '#333333',
      'background_ref' => 'county_2020/overlay_gray',
      'text_ref' => 'county_2020/black',
    ],
    'secondary-color-cool-gray' => [
      'label' => 'Cool gray, dark text',
      'classes' => 'bg-meckco-secondary-color-cool-gray',
      'background' => '#a1a1a4',
      'text' => '#333333',
      'background_ref' => 'county_2020/cool_grey',
      'text_ref' => 'county_2020/black',
    ],
    'secondary-color-blue' => [
      'label' => 'Blue, dark text',
      'classes' => 'bg-meckco-secondary-color-blue',
      'background' => '#5aa3d2',
      'text' => '#333333',
      'background_ref' => 'county_2020/blue',
      'text_ref' => 'county_2020/black',
    ],
    'secondary-color-gold' => [
      'label' => 'Gold, dark text',
      'classes' => 'bg-meckco-secondary-color-gold',
      'background' => '#c1962e',
      'text' => '#333333',
      'background_ref' => 'county_2020/gold',
      'text_ref' => 'county_2020/black',
    ],
    'secondary-color-green' => [
      'label' => 'Green, dark text',
      'classes' => 'bg-meckco-secondary-color-green',
      'background' => '#b0d239',
      'text' => '#333333',
      'background_ref' => 'county_2020/green',
      'text_ref' => 'county_2020/black',
    ],
  ];

  /**
   * The theme's dark text color (USWDS ink) that 1.5.3 offered as "ink".
   *
   * 1.5.4: header pairs use the palette Black (county_2020/black, #333333)
   * instead. A style still saved with "ink" or #1b1b1b text is read as
   * Black, and post_update_ink_to_black relinks it.
   */
  public const INK = '#1b1b1b';

  /**
   * The palette ref that replaces "ink" (1.5.4).
   */
  public const BLACK_REF = 'county_2020/black';

  /**
   * Text colors offered for a header pair (1.5.3): palette ref => label.
   *
   * Only pairs with 4.5:1 text contrast are saved. 1.5.4: "ink" (#1b1b1b,
   * not a palette color) is gone; its pairs use Black (#333333).
   */
  public const TEXT_CHOICES = [
    'county_2020/white' => 'White',
    'county_2020/black' => 'Black (#333333)',
    'county_2020/purple' => 'Purple',
    'county_2020/logo_blue' => 'Logo blue',
  ];

  /**
   * A saved text ref with "ink" read as Black (1.5.4).
   */
  public static function textRef(string $ref): string {
    return $ref === 'ink' ? static::BLACK_REF : $ref;
  }

  /**
   * Whether a saved style uses the 1.5.3 "ink" text (#1b1b1b).
   */
  public static function usesInk(array $style): bool {
    $ref = (string) ($style['text_ref'] ?? '');
    return $ref === 'ink' || ($ref === '' && static::normalizeHex((string) ($style['text'] ?? '')) === static::INK);
  }

  /**
   * A style with its "ink" text switched to palette Black (1.5.4), or NULL.
   *
   * NULL when the style does not use ink, or when Black would give less than
   * 4.5:1 on its background (then the style keeps #1b1b1b as a custom hex).
   */
  public static function inkToBlack(array $style): ?array {
    if (!static::usesInk($style)) {
      return NULL;
    }
    $background = (string) ($style['background_ref'] ?? '') !== '' ? static::refHex((string) $style['background_ref']) : '';
    $background = $background ?: static::normalizeHex((string) ($style['background'] ?? ''));
    $black = static::refHex(static::BLACK_REF);
    if ($background === '' || $black === '' || static::contrast($background, $black) < static::MIN_CONTRAST) {
      return NULL;
    }
    $style['text'] = $black;
    // A pair keeps its refs; a custom background (no ref) keeps a plain hex.
    $style['text_ref'] = (string) ($style['background_ref'] ?? '') !== '' ? static::BLACK_REF : '';
    return $style;
  }

  /**
   * An ink style that cannot use Black keeps #1b1b1b as a custom hex.
   */
  public static function keepInk(array $style): array {
    if (($style['text_ref'] ?? '') === 'ink') {
      $style['text'] = static::INK;
      $style['text_ref'] = '';
    }
    return $style;
  }

  /**
   * The hex of a pair color: a palette ref, or '' when unknown.
   *
   * "ink", saved by 1.5.3, is read as Black (#333333) since 1.5.4.
   */
  public static function refHex(string $ref): string {
    $ref = static::textRef($ref);
    if (!ComponentColors::isRef($ref)) {
      return '';
    }
    $palette = ComponentColors::palette();
    $hex = $palette ? $palette->hex($ref) : NULL;
    if (!is_string($hex) || $hex === '') {
      // Without meck_colors, the County 2020 theme colors are still known.
      foreach (ComponentColors::COLORS as $color) {
        if ($color['ref'] === $ref) {
          $hex = $color['hex'];
        }
      }
    }
    return is_string($hex) ? static::normalizeHex($hex) : '';
  }

  /**
   * The theme class for a background ref (bg-meckco-NAME), or ''.
   */
  public static function refClasses(string $ref): string {
    foreach (array_merge(ComponentColors::ROLES['accent'], ComponentColors::ROLES['background'], ['primary-color-poppy-red']) as $name) {
      if ((ComponentColors::COLORS[$name]['ref'] ?? '') === $ref) {
        return 'bg-meckco-' . $name;
      }
    }
    return '';
  }

  /**
   * Every palette color (no shades) as ref => #rrggbb, County 2020 first.
   *
   * @return array<string, string>
   *   Hex values keyed by ref.
   */
  public static function paletteHexes(): array {
    $out = [];
    foreach (ComponentColors::COLORS as $color) {
      $out[$color['ref']] = static::normalizeHex($color['hex']);
    }
    $palette = ComponentColors::palette();
    if ($palette) {
      foreach ($palette->groups() as $gid => $group) {
        foreach ($palette->colors($gid) as $key => $color) {
          $out[$gid . '/' . $key] = static::normalizeHex((string) $color->getHex());
        }
      }
    }
    return array_filter($out);
  }

  /**
   * The ref with exactly this hex (County 2020 first), or ''.
   *
   * @param string $hex
   *   A hex color.
   * @param bool $text
   *   TRUE for a text color. Unused since 1.5.4 ("ink" is gone); kept for
   *   callers.
   */
  public static function exactRef(string $hex, bool $text = FALSE): string {
    $hex = static::normalizeHex($hex);
    $found = array_search($hex, static::paletteHexes(), TRUE);
    return is_string($found) ? $found : '';
  }

  /**
   * The nearest palette ref to a hex (RGB distance) and its hex.
   *
   * @return array{ref: string, hex: string, distance: float}
   *   The nearest color.
   */
  public static function nearestRef(string $hex, bool $text = FALSE): array {
    $hex = static::normalizeHex($hex);
    $candidates = static::paletteHexes();
    $best = ['ref' => '', 'hex' => '', 'distance' => INF];
    foreach ($candidates as $ref => $candidate) {
      $d = 0.0;
      foreach ([1, 3, 5] as $o) {
        $d += (hexdec(substr($hex, $o, 2)) - hexdec(substr($candidate, $o, 2))) ** 2;
      }
      $d = sqrt($d);
      if ($d < $best['distance']) {
        $best = ['ref' => (string) $ref, 'hex' => $candidate, 'distance' => round($d, 1)];
      }
    }
    return $best;
  }

  /**
   * Header style keys saved by 1.1.x, mapped to the meck values (same colors).
   */
  public const LEGACY_HEADER_STYLES = [
    'meck_purple' => 'primary-color-purple',
    'meck_logo_blue' => 'secondary-color-logo-blue',
    'meck_teal' => 'primary-color-teal',
    'meck_poppy_red_adjusted' => 'primary-color-poppy-red-adjusted',
    'meck_faded_purple' => 'color-faded-purple',
    'meck_overlay_gray' => 'color-overlay-gray',
    'meck_cool_gray' => 'secondary-color-cool-gray',
    'meck_blue' => 'secondary-color-blue',
    'meck_gold' => 'secondary-color-gold',
    'meck_green' => 'secondary-color-green',
  ];

  /**
   * Labels the built-in styles had in 1.1.x, where 1.2.0 changed them.
   */
  public const LEGACY_LABELS = [
    'primary-color-poppy-red-adjusted' => 'Poppy red (adjusted), white text',
    'color-overlay-gray' => 'Light gray, dark text',
    'secondary-color-blue' => 'Light blue, dark text',
  ];

  /**
   * Built-in allowed text formats: none listed means every enabled format.
   *
   * No machine name is assumed, because sites do not all have basic_html.
   */
  public const DEFAULT_FORMATS = [];

  /**
   * Returns the valid header styles, keyed by machine name.
   *
   * Styles with invalid colors or with text contrast under 4.5:1 are left out,
   * so editors can never pick a failing pair.
   *
   * @return array<string, array{label: string, classes: string, background: string, text: string, ratio: float}>
   *   The styles.
   */
  public static function headerStyles(): array {
    $config = \Drupal::config(static::CONFIG)->get('header_styles');
    $styles = is_array($config) ? $config : static::DEFAULT_HEADER_STYLES;
    $valid = [];
    foreach ($styles as $key => $style) {
      $key = (string) $key;
      if (!is_array($style)) {
        continue;
      }
      // 1.5.4: "ink" text (#1b1b1b) is read as palette Black (#333333).
      $style = static::inkToBlack($style) ?? static::keepInk($style);
      // 1.5.3: a palette pair reads its colors from MeckNC Colors, so a
      // color changed on the Colors page reaches the tables. Same hex today.
      foreach (['background' => 'background_ref', 'text' => 'text_ref'] as $field => $ref_field) {
        $hex = static::refHex((string) ($style[$ref_field] ?? ''));
        if ($hex !== '') {
          $style[$field] = $hex;
        }
      }
      if (static::validateStyle($key, $style) !== []) {
        continue;
      }
      $valid[$key] = static::cleanStyle($style);
    }
    return $valid;
  }

  /**
   * Returns one valid header style, or NULL.
   */
  public static function headerStyle(string $key): ?array {
    $key = static::styleKey($key);
    return $key === '' ? NULL : (static::headerStyles()[$key] ?? NULL);
  }

  /**
   * Maps a stored header style key to a configured one.
   *
   * Keys saved by 1.1.x (meck_purple...) map to the meck values
   * (primary-color-purple...) unless the site still defines the old key.
   */
  public static function styleKey(string $key): string {
    if ($key === '' || !isset(static::LEGACY_HEADER_STYLES[$key])) {
      return $key;
    }
    $config = \Drupal::config(static::CONFIG)->get('header_styles');
    $styles = is_array($config) ? $config : static::DEFAULT_HEADER_STYLES;
    return isset($styles[$key]) ? $key : static::LEGACY_HEADER_STYLES[$key];
  }

  /**
   * Normalizes a style that passed validation.
   */
  public static function cleanStyle(array $style): array {
    $background = static::normalizeHex((string) $style['background']);
    $text = static::normalizeHex((string) $style['text']);
    return [
      'label' => trim((string) $style['label']),
      'classes' => implode(' ', static::splitClasses((string) ($style['classes'] ?? ''))),
      'background' => $background,
      'text' => $text,
      'ratio' => round(static::contrast($background, $text), 2),
      'background_ref' => (string) ($style['background_ref'] ?? ''),
      'text_ref' => (string) ($style['text_ref'] ?? ''),
    ];
  }

  /**
   * Validates one header style definition.
   *
   * @return string[]
   *   Error messages (untranslated English); empty when the style is valid.
   */
  public static function validateStyle(string $key, array $style): array {
    $errors = [];
    if (!preg_match('/^[a-z0-9_-]{1,64}$/', $key)) {
      $errors[] = sprintf('"%s": the key must use only lowercase letters, numbers, hyphens and underscores.', $key);
    }
    if (trim((string) ($style['label'] ?? '')) === '') {
      $errors[] = sprintf('"%s": a label is required.', $key);
    }
    foreach (static::splitClasses((string) ($style['classes'] ?? '')) as $class) {
      if (!preg_match('/^-?[_a-zA-Z][_a-zA-Z0-9-]*$/', $class)) {
        $errors[] = sprintf('"%s": "%s" is not a valid CSS class name.', $key, $class);
      }
    }
    $background = static::normalizeHex((string) ($style['background'] ?? ''));
    $text = static::normalizeHex((string) ($style['text'] ?? ''));
    if ($background === '' || $text === '') {
      $errors[] = sprintf('"%s": background and text must be hex colors such as #211746 or #fff.', $key);
    }
    elseif (($ratio = static::contrast($background, $text)) < static::MIN_CONTRAST) {
      $errors[] = sprintf('"%s": text contrast is %.2f:1; it must be at least 4.5:1 (WCAG 1.4.3).', $key, floor($ratio * 100) / 100);
    }
    return $errors;
  }

  /**
   * Splits a class string into a list of unique class names.
   *
   * @return string[]
   *   Class names.
   */
  public static function splitClasses(string $classes): array {
    return array_values(array_unique(array_filter(preg_split('/\s+/', trim($classes)) ?: [])));
  }

  /**
   * Normalizes #abc / #aabbcc (any case) to lowercase #aabbcc, or ''.
   */
  public static function normalizeHex(string $hex): string {
    $hex = strtolower(trim($hex));
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $hex, $m)) {
      return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
    }
    return preg_match('/^#[0-9a-f]{6}$/', $hex) ? $hex : '';
  }

  /**
   * WCAG 2.x relative luminance of a #aabbcc color.
   */
  public static function luminance(string $hex): float {
    $hex = static::normalizeHex($hex);
    $channels = [];
    foreach ([1, 3, 5] as $offset) {
      $c = hexdec(substr($hex, $offset, 2)) / 255;
      $channels[] = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
  }

  /**
   * WCAG 2.x contrast ratio between two colors (1 to 21).
   */
  public static function contrast(string $a, string $b): float {
    $la = static::luminance($a);
    $lb = static::luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * Returns the configured allowed text format IDs, in order of preference.
   *
   * @return string[]
   *   Format IDs.
   */
  public static function allowedFormats(): array {
    $config = \Drupal::config(static::CONFIG)->get('allowed_formats');
    $formats = is_array($config) && $config ? $config : static::DEFAULT_FORMATS;
    return array_values(array_filter(array_map('strval', $formats)));
  }

  /**
   * Returns every enabled format the account may use, in the site's order.
   *
   * @return string[]
   *   Format IDs.
   */
  public static function accountFormats(AccountInterface $account): array {
    $formats = \Drupal::entityTypeManager()->getStorage('filter_format')->loadByProperties(['status' => TRUE]);
    uasort($formats, [FilterFormat::class, 'sort']);
    $ids = [];
    foreach ($formats as $id => $format) {
      if ($format instanceof FilterFormatInterface && $format->access('use', $account)) {
        $ids[] = (string) $id;
      }
    }
    return $ids;
  }

  /**
   * Returns the allowed formats that an account may use.
   *
   * With no formats configured, every enabled format the account may use is
   * allowed. When the configured formats no longer exist (or the account may
   * use none of them), the account's own formats are used, then the site's
   * fallback format, so the editor always gets a working text_format element.
   *
   * @return string[]
   *   Format IDs.
   */
  public static function formatsForAccount(AccountInterface $account): array {
    // Same rules as filter_formats($account), without the helper that is
    // deprecated in Drupal 11.4: enabled formats the account may use.
    $storage = \Drupal::entityTypeManager()->getStorage('filter_format');
    $formats = [];
    foreach ($storage->loadMultiple(static::allowedFormats()) as $id => $format) {
      if ($format instanceof FilterFormatInterface && $format->status() && $format->access('use', $account)) {
        $formats[(string) $id] = $format;
      }
    }
    // Keep the configured order.
    $ids = array_values(array_filter(static::allowedFormats(), static fn(string $id): bool => isset($formats[$id])));
    if (!$ids) {
      $ids = static::accountFormats($account);
    }
    if (!$ids) {
      $fallback = \Drupal::config('filter.settings')->get('fallback_format');
      $ids = [is_string($fallback) && $fallback !== '' ? $fallback : 'plain_text'];
    }
    return $ids;
  }

}
