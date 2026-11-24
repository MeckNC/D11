<?php

declare(strict_types=1);

namespace Drupal\meck_typography;

/**
 * Builds the 3-layer typography token set and the generated CSS.
 *
 * Layer 1, core: --meck-font-{id}, --meck-font-{id}-stack, and
 * --meck-size-{style}-{prop} (desktop as the default, -mobile variants).
 * Layer 2, semantic: --meck-type-{style}-{prop}, pointing at the core
 * tokens. Paragraph also writes --meck-type-body-* aliases.
 * Layer 3, per site: optional overrides of the semantic tokens on :root.
 *
 * A max-width 63.99em query remaps semantic size and line-height tokens
 * to the mobile core tokens. No element selectors are written, so
 * attaching this stylesheet does not change how the site looks.
 *
 * No Drupal dependencies, so it is unit tested directly.
 */
final class TokenBuilder {

  /**
   * Fonts keyed by id, in display order.
   *
   * @var array<string, array>
   */
  private array $fonts = [];

  /**
   * Styles keyed by id, in display order.
   *
   * @var array<string, array>
   */
  private array $styles = [];

  /**
   * Semantic properties written for every style.
   */
  public const PROPS = [
    'family',
    'weight',
    'style',
    'size',
    'line-height',
    'letter-spacing',
    'transform',
    'decoration',
    'color',
    'spacing-before',
    'spacing-after',
    'max-width',
  ];

  /**
   * @param array $fonts
   *   Each: id, label, family, stack, weight (sort), hidden?.
   * @param array $styles
   *   Each: id, label, element, font, font_weight, font_style,
   *   text_transform, text_decoration, letter_spacing, size_desktop,
   *   size_mobile, line_height_desktop, line_height_mobile, color,
   *   spacing_before, spacing_after, max_width, list_indent, list_marker,
   *   border, padding, focus_outline, background, weight (sort).
   */
  public function __construct(array $fonts, array $styles) {
    $sort = static fn(array $a, array $b): int => [(int) ($a['weight'] ?? 0), (string) ($a['label'] ?? $a['id'] ?? '')] <=> [(int) ($b['weight'] ?? 0), (string) ($b['label'] ?? $b['id'] ?? '')];
    usort($fonts, $sort);
    foreach ($fonts as $f) {
      $f += [
        'family' => $f['id'],
        'stack' => $f['family'] ?? $f['id'],
        'label' => $f['id'],
        'weight' => 0,
        'hidden' => FALSE,
      ];
      $this->fonts[$f['id']] = $f;
    }
    usort($styles, $sort);
    foreach ($styles as $s) {
      $s += [
        'label' => $s['id'],
        'element' => $s['id'],
        'font' => '',
        'font_weight' => 400,
        'font_style' => 'normal',
        'text_transform' => 'none',
        'text_decoration' => 'none',
        'letter_spacing' => '0',
        'size_desktop' => '1rem',
        'size_mobile' => '1rem',
        'line_height_desktop' => '1.5',
        'line_height_mobile' => '1.5',
        'color' => '',
        'spacing_before' => '0',
        'spacing_after' => '0',
        'max_width' => 'none',
        'list_indent' => '',
        'list_marker' => '',
        'border' => '',
        'padding' => '',
        'focus_outline' => '',
        'background' => '',
        'weight' => 0,
        'hidden' => FALSE,
      ];
      $this->styles[$s['id']] = $s;
    }
  }

  /**
   * Font ids in order.
   */
  public function fontIds(): array {
    return array_keys($this->fonts);
  }

  /**
   * Style ids in order.
   */
  public function styleIds(): array {
    return array_keys($this->styles);
  }

  /**
   * One font array, or NULL.
   */
  public function font(string $id): ?array {
    return $this->fonts[$id] ?? NULL;
  }

  /**
   * One style array, or NULL.
   */
  public function style(string $id): ?array {
    return $this->styles[$id] ?? NULL;
  }

  /**
   * --meck-font-{id}.
   */
  public static function fontToken(string $id, bool $stack = FALSE): string {
    return '--meck-font-' . ElementCatalog::slug($id) . ($stack ? '-stack' : '');
  }

  /**
   * --meck-size-{style}-{prop} or --meck-size-{style}-{prop}-mobile.
   */
  public static function sizeToken(string $id, string $prop, bool $mobile = FALSE): string {
    return '--meck-size-' . ElementCatalog::slug($id) . '-' . ElementCatalog::slug($prop) . ($mobile ? '-mobile' : '');
  }

  /**
   * Quotes a CSS font family name when it contains spaces or reserved chars.
   */
  public static function quoteFamily(string $family): string {
    $family = trim($family);
    if ($family === '') {
      return 'sans-serif';
    }
    if (preg_match('/^[a-zA-Z0-9-]+$/', $family)) {
      return $family;
    }
    return '"' . str_replace('"', '\\"', $family) . '"';
  }

  /**
   * Layer 1: font and size tokens.
   *
   * @return array<string, string>
   */
  public function coreTokens(): array {
    $out = [];
    foreach ($this->fonts as $id => $f) {
      $out[self::fontToken($id)] = self::quoteFamily((string) $f['family']);
      $stack = trim((string) $f['stack']);
      $out[self::fontToken($id, TRUE)] = $stack !== '' ? $stack : self::quoteFamily((string) $f['family']);
    }
    foreach ($this->styles as $id => $s) {
      $out[self::sizeToken($id, 'size')] = (string) $s['size_desktop'];
      $out[self::sizeToken($id, 'size', TRUE)] = (string) $s['size_mobile'];
      $out[self::sizeToken($id, 'line-height')] = (string) $s['line_height_desktop'];
      $out[self::sizeToken($id, 'line-height', TRUE)] = (string) $s['line_height_mobile'];
      $out[self::sizeToken($id, 'letter-spacing')] = (string) $s['letter_spacing'];
      $out[self::sizeToken($id, 'weight')] = (string) $s['font_weight'];
    }
    return $out;
  }

  /**
   * Resolved semantic map: token => css value (usually var(--meck-size-...)).
   *
   * @param array $overrides
   *   Optional token-or-short-key => css value (layer 3).
   *
   * @return array<string, string>
   */
  public function semanticMap(array $overrides = []): array {
    $out = [];
    foreach ($this->styles as $id => $s) {
      $map = $this->styleSemantics($s);
      foreach ($map as $token => $value) {
        $out[$token] = $value;
      }
    }
    foreach ($overrides as $key => $value) {
      if (!is_string($value) || trim($value) === '') {
        continue;
      }
      $token = str_starts_with((string) $key, '--') ? (string) $key : '--meck-type-' . ElementCatalog::slug((string) $key);
      $out[$token] = trim($value);
    }
    return $out;
  }

  /**
   * Semantic tokens for one style, including body aliases for paragraph.
   *
   * @return array<string, string>
   */
  public function styleSemantics(array $s): array {
    $id = (string) $s['id'];
    $family_token = $s['font'] && isset($this->fonts[$s['font']])
      ? 'var(' . self::fontToken((string) $s['font'], TRUE) . ')'
      : 'inherit';
    $values = [
      'family' => $family_token,
      'weight' => 'var(' . self::sizeToken($id, 'weight') . ')',
      'style' => (string) $s['font_style'],
      'size' => 'var(' . self::sizeToken($id, 'size') . ')',
      'line-height' => 'var(' . self::sizeToken($id, 'line-height') . ')',
      'letter-spacing' => 'var(' . self::sizeToken($id, 'letter-spacing') . ')',
      'transform' => (string) $s['text_transform'],
      'decoration' => (string) $s['text_decoration'],
      'color' => (string) ($s['color'] !== '' ? $s['color'] : 'inherit'),
      'spacing-before' => (string) $s['spacing_before'],
      'spacing-after' => (string) $s['spacing_after'],
      'max-width' => (string) $s['max_width'],
    ];
    if (!empty($s['list_indent'])) {
      $values['indent'] = (string) $s['list_indent'];
    }
    if (!empty($s['list_marker'])) {
      $values['marker'] = (string) $s['list_marker'];
    }
    if (!empty($s['border'])) {
      $values['border'] = (string) $s['border'];
    }
    if (!empty($s['padding'])) {
      $values['padding'] = (string) $s['padding'];
    }
    if (!empty($s['focus_outline'])) {
      $values['focus-outline'] = (string) $s['focus_outline'];
    }
    if (!empty($s['background'])) {
      $values['background'] = (string) $s['background'];
    }
    $out = [];
    foreach ($values as $prop => $value) {
      $out[ElementCatalog::token($id, $prop)] = $value;
      if ($id === 'paragraph') {
        $out[ElementCatalog::bodyAlias($prop)] = 'var(' . ElementCatalog::token($id, $prop) . ')';
      }
    }
    return $out;
  }

  /**
   * The generated stylesheet (variables only, no element rules).
   *
   * @param array $overrides
   *   Per-site semantic overrides (layer 3).
   */
  public function css(array $overrides = []): string {
    $lines = [];
    $lines[] = '/* Generated by the meck_typography module. Do not edit: change fonts and styles at Configuration > MeckNC > MeckNC Typography. */';
    $lines[] = '/* Variables only: this file does not restyle headings, body text or links. */';
    $lines[] = ':root {';
    $lines[] = '  /* Core fonts */';
    foreach ($this->fonts as $id => $f) {
      $lines[] = '  ' . self::fontToken($id) . ': ' . self::quoteFamily((string) $f['family']) . ';';
      $stack = trim((string) $f['stack']);
      $lines[] = '  ' . self::fontToken($id, TRUE) . ': ' . ($stack !== '' ? $stack : self::quoteFamily((string) $f['family'])) . ';';
    }
    $lines[] = '  /* Core sizes (desktop defaults, plus mobile variants) */';
    foreach ($this->styles as $id => $s) {
      $lines[] = '  ' . self::sizeToken($id, 'size') . ': ' . $s['size_desktop'] . ';';
      $lines[] = '  ' . self::sizeToken($id, 'size', TRUE) . ': ' . $s['size_mobile'] . ';';
      $lines[] = '  ' . self::sizeToken($id, 'line-height') . ': ' . $s['line_height_desktop'] . ';';
      $lines[] = '  ' . self::sizeToken($id, 'line-height', TRUE) . ': ' . $s['line_height_mobile'] . ';';
      $lines[] = '  ' . self::sizeToken($id, 'letter-spacing') . ': ' . $s['letter_spacing'] . ';';
      $lines[] = '  ' . self::sizeToken($id, 'weight') . ': ' . $s['font_weight'] . ';';
    }
    $lines[] = '  /* Semantic tokens */';
    $base = $this->semanticMap();
    foreach ($base as $token => $value) {
      $lines[] = '  ' . $token . ': ' . $value . ';';
    }
    if ($overrides) {
      $lines[] = '  /* Per-site semantic overrides */';
      foreach ($this->semanticMap($overrides) as $token => $value) {
        if (!isset($base[$token]) || $base[$token] !== $value) {
          $lines[] = '  ' . $token . ': ' . $value . ';';
        }
      }
    }
    $lines[] = '}';
    $lines[] = '/* Below the USWDS desktop breakpoint (64em), semantic size and line-height follow the mobile core tokens. */';
    $lines[] = '@media (max-width: 63.99em) {';
    $lines[] = '  :root {';
    foreach ($this->styles as $id => $s) {
      $lines[] = '    ' . ElementCatalog::token($id, 'size') . ': var(' . self::sizeToken($id, 'size', TRUE) . ');';
      $lines[] = '    ' . ElementCatalog::token($id, 'line-height') . ': var(' . self::sizeToken($id, 'line-height', TRUE) . ');';
      if ($id === 'paragraph') {
        $lines[] = '    ' . ElementCatalog::bodyAlias('size') . ': var(' . ElementCatalog::token($id, 'size') . ');';
        $lines[] = '    ' . ElementCatalog::bodyAlias('line-height') . ': var(' . ElementCatalog::token($id, 'line-height') . ');';
      }
    }
    $lines[] = '  }';
    $lines[] = '}';
    return implode("\n", $lines) . "\n";
  }

  /**
   * Every token with its value, for the Tokens page and tokens.csv.
   *
   * @return list<array{layer: string, token: string, value: string, label: string, group: string}>
   */
  public function tokenList(array $overrides = []): array {
    $out = [];
    foreach ($this->fonts as $id => $f) {
      $out[] = ['layer' => 'core', 'group' => 'font', 'token' => self::fontToken($id), 'value' => self::quoteFamily((string) $f['family']), 'label' => $f['label']];
      $stack = trim((string) $f['stack']);
      $out[] = ['layer' => 'core', 'group' => 'font', 'token' => self::fontToken($id, TRUE), 'value' => $stack !== '' ? $stack : self::quoteFamily((string) $f['family']), 'label' => $f['label'] . ' stack'];
    }
    foreach ($this->styles as $id => $s) {
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'size'), 'value' => (string) $s['size_desktop'], 'label' => $s['label'] . ' size (desktop)'];
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'size', TRUE), 'value' => (string) $s['size_mobile'], 'label' => $s['label'] . ' size (mobile)'];
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'line-height'), 'value' => (string) $s['line_height_desktop'], 'label' => $s['label'] . ' line height (desktop)'];
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'line-height', TRUE), 'value' => (string) $s['line_height_mobile'], 'label' => $s['label'] . ' line height (mobile)'];
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'letter-spacing'), 'value' => (string) $s['letter_spacing'], 'label' => $s['label'] . ' letter spacing'];
      $out[] = ['layer' => 'core', 'group' => $id, 'token' => self::sizeToken($id, 'weight'), 'value' => (string) $s['font_weight'], 'label' => $s['label'] . ' weight'];
    }
    foreach ($this->semanticMap() as $token => $value) {
      $out[] = ['layer' => 'semantic', 'group' => 'semantic', 'token' => $token, 'value' => $value, 'label' => $token];
    }
    if ($overrides) {
      $base = $this->semanticMap();
      foreach ($this->semanticMap($overrides) as $token => $value) {
        if (!isset($base[$token]) || $base[$token] !== $value) {
          $out[] = ['layer' => 'site', 'group' => 'site', 'token' => $token, 'value' => $value, 'label' => $token];
        }
      }
    }
    return $out;
  }

}
