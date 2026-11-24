<?php

declare(strict_types=1);

namespace Drupal\property_map;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;

/**
 * Category colors from the MeckNC Colors palette (1.1.4, Addendum 18; 1.1.5).
 *
 * Before 1.1.4 every category got a color by its place in the A-Z category
 * list: the six fixed colors in LEGACY (CSS classes property-map__color-0
 * to -5), repeating after six. None of them is a MeckNC Colors palette
 * color.
 *
 * From 1.1.4 the block keeps one saved color per category in
 * data.category_colors (category key => value):
 * - a palette ref ("county_2020/teal"): editors pick palette colors only;
 * - "legacy:#123a70": a color the map already showed that has no palette
 *   entry with the same hex. It is kept as it is (read only: it can be
 *   kept, not picked again), so maps look the same.
 * A map saved before 1.1.4 (no data.category_colors) renders exactly as
 * before; property_map_post_update_category_colors() writes its colors
 * (same-hex palette entry, else legacy).
 *
 * 1.1.5 (Addendum 19, Mike approved the visible change): the six legacy
 * colors are drawn with their nearest palette colors (REMAP), and
 * property_map_post_update_category_colors_palette() saves those palette
 * refs, so no legacy value is left.
 */
final class CategoryColors {

  /**
   * The six colors before 1.1.4, by class number (property-map.css).
   */
  public const LEGACY = ['#123a70', '#236d32', '#007572', '#a54600', '#6b327e', '#a32e3a'];

  /**
   * Legacy color => nearest palette color (1.1.5, Addendum 19).
   *
   * Nearest by CIEDE2000 among the palette colors that pass 3:1 against
   * white and keep the white marker number at 4.5:1 or more (TEXT_RATIO);
   * the six stay distinct from each other. Same hex in two groups: County
   * 2020 first, then County 2027, then Park and Rec.
   */
  public const REMAP = [
    '#123a70' => 'county_2027/county_dark_blue',
    '#236d32' => 'county_2027/green',
    '#007572' => 'county_2020/teal',
    '#a54600' => 'park_and_rec/light_orange_darker',
    '#6b327e' => 'county_2027/purple',
    '#a32e3a' => 'county_2020/poppy_red_adjusted',
  ];

  /**
   * The data key.
   */
  public const KEY = 'category_colors';

  /**
   * Prefix of a kept legacy color.
   */
  public const LEGACY_PREFIX = 'legacy:';

  /**
   * Suggested palette colors for a new category, in order.
   *
   * Each passes 3:1 against white and keeps the white marker number at
   * 4.5:1 or more; the first one no other category uses is offered.
   */
  public const SUGGEST = [
    'county_2020/purple',
    'county_2020/teal',
    'county_2027/green',
    'county_2020/poppy_red_adjusted',
    'county_2020/logo_blue',
    'county_2027/burgundy',
    'county_2027/bright_blue',
    'county_2020/dark_grey',
  ];

  /**
   * What markers are measured against: their own white outline ring.
   *
   * Every marker badge has a 2px white border (property-map.css), so the
   * color always meets white, whatever the map tiles show; the cards are
   * white too.
   */
  public const MEASURED = '#ffffff';

  /**
   * Non-text contrast (WCAG 2.2 1.4.11) and the white number (text).
   */
  public const MIN_RATIO = 3.0;
  public const TEXT_RATIO = 4.5;

  /**
   * TRUE when the map has 1.1.4 category colors saved.
   */
  public static function saved(array $data): bool {
    return isset($data[self::KEY]) && is_array($data[self::KEY]);
  }

  /**
   * The legacy color a category had before 1.1.4 (by A-Z position).
   */
  public static function legacyAt(int $position): string {
    return self::LEGACY[$position % count(self::LEGACY)];
  }

  /**
   * The hex of a kept legacy value ("legacy:#rrggbb"), or NULL.
   */
  public static function legacyHex(mixed $value): ?string {
    if (is_string($value) && preg_match('/^' . self::LEGACY_PREFIX . '(#[0-9a-f]{6})$/', strtolower($value), $m)) {
      return $m[1];
    }
    return NULL;
  }

  /**
   * The palette ref a legacy color moves to (1.1.5), or NULL.
   *
   * NULL for a hex that is not one of the six, or when the palette (the
   * meck_colors module) is not there to draw it.
   */
  public static function remap(string $hex): ?string {
    $ref = self::REMAP[strtolower($hex)] ?? NULL;
    return $ref !== NULL && self::paletteHex($ref) !== NULL ? $ref : NULL;
  }

  /**
   * The palette hex (#rrggbb) of a ref, or NULL when it does not exist.
   */
  public static function paletteHex(mixed $ref): ?string {
    if (!ComponentColors::isRef($ref) || str_contains((string) $ref, ':')) {
      return NULL;
    }
    $palette = ComponentColors::palette();
    $hex = $palette ? $palette->hex((string) $ref) : NULL;
    return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : NULL;
  }

  /**
   * Every palette color an editor can pick (visible groups and colors).
   *
   * @return string[]
   *   Palette refs.
   */
  public static function refs(): array {
    $palette = ComponentColors::palette();
    if (!$palette) {
      return [];
    }
    $refs = [];
    foreach ($palette->groups() as $gid => $group) {
      foreach (array_keys($palette->colors((string) $gid)) as $key) {
        $refs[] = $gid . '/' . $key;
      }
    }
    return $refs;
  }

  /**
   * The palette ref with exactly this hex, or NULL (County 2020 first).
   */
  public static function match(string $hex): ?string {
    $hex = strtolower($hex);
    foreach (self::refs() as $ref) {
      if (self::paletteHex($ref) === $hex) {
        return $ref;
      }
    }
    return NULL;
  }

  /**
   * The CSS custom property of a palette ref, e.g. --meck-county-2027-green.
   */
  public static function token(string $ref): string {
    $slug = static fn(string $s): string => trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    [$group, $key] = explode('/', $ref, 2);
    return '--meck-' . $slug($group) . '-' . $slug($key);
  }

  /**
   * How one category is drawn.
   *
   * @param array $data
   *   The block data.
   * @param string $key
   *   The category key.
   * @param int $position
   *   The category's place in the A-Z list (0 based).
   *
   * @return array{color: int|string, css: string, hex: string, value: string, legacy: bool}
   *   color: the CSS class number (0-5) for the six legacy colors, else
   *   "p"; css: the --pm-category value for any other color ('' for the
   *   classes, so legacy markup is unchanged); value: the saved value.
   */
  public static function resolve(array $data, string $key, int $position): array {
    $value = self::saved($data) ? ($data[self::KEY][$key] ?? '') : '';
    if (self::paletteHex($value) === NULL) {
      // 1.1.5: a legacy color (saved, or a map from before 1.1.4) is drawn
      // with its palette color, before and after the post-update.
      $remap = self::remap(self::legacyHex($value) ?? self::legacyAt($position));
      $value = $remap ?? $value;
    }
    $hex = self::paletteHex($value);
    if ($hex !== NULL) {
      return [
        'color' => 'p',
        'css' => 'var(' . self::token((string) $value) . ', ' . $hex . ')',
        'hex' => $hex,
        'value' => (string) $value,
        'legacy' => FALSE,
      ];
    }
    $hex = self::legacyHex($value) ?? self::legacyAt($position);
    $class = array_search($hex, self::LEGACY, TRUE);
    return [
      'color' => $class === FALSE ? 'p' : $class,
      'css' => $class === FALSE ? $hex : '',
      'hex' => $hex,
      'value' => self::legacyHex($value) !== NULL ? (string) $value : self::LEGACY_PREFIX . $hex,
      'legacy' => TRUE,
    ];
  }

  /**
   * How every category is drawn, keyed by category key.
   *
   * @param array $data
   *   The block data.
   * @param array<string, string> $categories
   *   Category key => label, A-Z (DirectoryData::categories()).
   *
   * @return array<string, array>
   *   resolve() results plus 'label'.
   */
  public static function all(array $data, array $categories): array {
    $out = [];
    $i = 0;
    foreach ($categories as $key => $label) {
      $out[$key] = self::resolve($data, (string) $key, $i++) + ['label' => $label];
    }
    return $out;
  }

  /**
   * The color values to save for the categories.
   *
   * @param array $submitted
   *   Category key => picked ref ('' = keep the legacy color).
   * @param array|null $previous
   *   The saved category_colors, or NULL for a map saved before 1.1.4.
   * @param array<string, string> $categories
   *   Category key => label, A-Z.
   *
   * @return array<string, string>
   *   Category key => palette ref or "legacy:#hex".
   */
  public static function clean(array $submitted, ?array $previous, array $categories): array {
    $out = [];
    $i = 0;
    foreach (array_keys($categories) as $key) {
      $pick = $submitted[$key] ?? '';
      if (self::paletteHex($pick) !== NULL) {
        $out[$key] = (string) $pick;
      }
      elseif ($previous !== NULL && self::legacyHex($previous[$key] ?? NULL) !== NULL) {
        // 1.1.5: a legacy color is saved as its palette color.
        $hex = (string) self::legacyHex($previous[$key]);
        $out[$key] = self::remap($hex) ?? (string) $previous[$key];
      }
      elseif ($previous !== NULL && self::paletteHex($previous[$key] ?? NULL) !== NULL) {
        $out[$key] = (string) $previous[$key];
      }
      elseif ($previous === NULL) {
        // A map from before 1.1.4: the color it shows (1.1.5: its palette
        // color).
        $hex = self::legacyAt($i);
        $out[$key] = self::match($hex) ?? self::remap($hex) ?? self::LEGACY_PREFIX . $hex;
      }
      else {
        $out[$key] = self::suggest($out + (array) $previous);
      }
      $i++;
    }
    return $out;
  }

  /**
   * The first suggested palette color no other category uses.
   */
  public static function suggest(array $used): string {
    $taken = [];
    foreach ($used as $value) {
      $taken[self::paletteHex($value) ?? self::legacyHex($value) ?? ''] = TRUE;
    }
    $first = '';
    foreach (array_merge(self::SUGGEST, self::refs()) as $ref) {
      $hex = self::paletteHex($ref);
      if ($hex === NULL) {
        continue;
      }
      $first = $first ?: $ref;
      if (!isset($taken[$hex]) && ButtonStyles::ratio($hex, self::MEASURED) >= self::TEXT_RATIO) {
        return $ref;
      }
    }
    return $first;
  }

  /**
   * Editor warnings (never errors): shared colors and low contrast.
   *
   * @param array $data
   *   The block data.
   * @param array<string, string> $categories
   *   Category key => label, A-Z.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Warnings.
   */
  public static function warnings(array $data, array $categories): array {
    $warnings = [];
    $by_hex = [];
    foreach (self::all($data, $categories) as $c) {
      $by_hex[$c['hex']][] = $c['label'];
      $ratio = ButtonStyles::ratio($c['hex'], self::MEASURED);
      if ($ratio < self::MIN_RATIO) {
        $warnings[] = new TranslatableMarkup('Category "@label": the marker color @hex is only @ratio:1 against white (@bg), the outline ring around every marker and the card background. Map markers need at least 3:1 (WCAG 2.2 non-text contrast); pick a darker color.', [
          '@label' => $c['label'],
          '@hex' => $c['hex'],
          '@ratio' => self::ratioText($ratio),
          '@bg' => self::MEASURED,
        ]);
      }
      elseif ($ratio < self::TEXT_RATIO) {
        $warnings[] = new TranslatableMarkup('Category "@label": the white number on the @hex marker is only @ratio:1 (text needs 4.5:1); pick a darker color.', [
          '@label' => $c['label'],
          '@hex' => $c['hex'],
          '@ratio' => self::ratioText($ratio),
        ]);
      }
    }
    foreach ($by_hex as $hex => $labels) {
      if (count($labels) > 1) {
        $warnings[] = new TranslatableMarkup('Categories @list share the same color (@hex). Visitors can still tell them apart by the number, but pick a different color for each.', [
          '@list' => '"' . implode('", "', $labels) . '"',
          '@hex' => $hex,
        ]);
      }
    }
    return $warnings;
  }

  /**
   * A ratio rounded down to 2 decimals (never rounds a fail up to a pass).
   */
  public static function ratioText(float $ratio): string {
    return number_format(floor($ratio * 100) / 100, 2);
  }

}
