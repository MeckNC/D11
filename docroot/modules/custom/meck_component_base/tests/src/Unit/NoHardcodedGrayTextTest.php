<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\Tests\UnitTestCase;

/**
 * Guard: muted/hint text in component CSS is not a hardcoded gray.
 *
 * Walks sibling Meck component modules (and this one) and fails when a
 * public stylesheet, or a Twig/PHP/JS inline style, paints text with a
 * literal muted gray instead of var(--meck-block-muted, <muted hex>) or a
 * component muted variable that already points at it. The muted hex is
 * palette County 2020 Dark Grey #5d594d since 1.5.5 (the old USWDS gray
 * #565c65 is still accepted as that fallback until each module moves).
 *
 * Left alone, by design:
 * - --meck-block-muted root resets and the same hex as a fallback of that
 *   variable
 * - borders, backgrounds, box-shadows and outlines
 * - admin-only form CSS (admin, picker, builder, dam-picker, settings,
 *   editor) that never sits on a tint
 * - meck_colors and meck_typography (a separate job)
 * - meck_air_quality and meck_aq_data_widgets (EPA colors stay)
 * - oauth_server_sso (miniOrange's module, third-party)
 * - the YouTube placeholder foreground on its dark #1b1b1b background
 * - third-party libraries (Pannellum)
 *
 * @group meck_component_base
 */
class NoHardcodedGrayTextTest extends UnitTestCase {

  /**
   * Modules this check does not edit (listed in the report, left as-is).
   */
  public const SKIP_MODULES = [
    'meck_colors',
    'meck_typography',
    'meck_air_quality',
    'meck_aq_data_widgets',
    // miniOrange's OAuth server module, kept in custom/ but not ours to edit.
    'oauth_server_sso',
  ];

  /**
   * Path fragments that are admin-only, tests, or vendored CSS.
   */
  public const SKIP_PATH = [
    '/tests/',
    '/vendor/',
    '/libraries/',
    'pannellum.css',
    '/admin.css',
    '-admin.css',
    '/picker.css',
    '/builder.css',
    '/dam-picker.css',
    '/settings.css',
    '/editor.css',
  ];

  /**
   * Banned six-digit hex values treated as muted/hint grays (lowercase, no #).
   */
  public const BANNED = [
    '4a4a4a',
    '555555',
    '565c65',
    '666666',
    '6b6b6b',
    '707070',
    '71767a',
    '5c5c5c',
    '6c6c6c',
    '777777',
    '888888',
    '999999',
    '6a6a6a',
    '4d4d4d',
    '3d3d3d',
  ];

  /**
   * Banned three-digit shorthand of the same grays.
   */
  public const BANNED_SHORT = [
    '555',
    '666',
    '777',
    '888',
    '999',
  ];

  /**
   * Property or custom-property assignments that may keep a listed hex.
   */
  public const ALLOW = [
    // Root reset so a nested copy does not inherit a parent's override.
    '--meck-block-muted',
    // Placeholder text on the dark #1b1b1b YouTube poster, not on a tint.
    '--ryt-placeholder-fg',
  ];

  /**
   * Custom properties that hold text color (not borders/backgrounds).
   */
  public const TEXT_VARS = '/^--(?:[a-z0-9-]*?(?:muted|meta|hint|label-fg|placeholder-fg|text2)|tb-muted|dsc-meta|mbbsc-meta|rtb-label-fg|ryt-placeholder-fg)$/';

  /**
   * Every public component file is free of hardcoded gray text colors.
   */
  public function testNoHardcodedGrayTextColor(): void {
    $root = dirname(__DIR__, 3);
    $custom = dirname($root);
    $this->assertDirectoryExists($custom);
    $hits = [];
    foreach (scandir($custom) ?: [] as $name) {
      if ($name[0] === '.' || in_array($name, self::SKIP_MODULES, TRUE)) {
        continue;
      }
      $dir = $custom . '/' . $name;
      if (!is_dir($dir)) {
        continue;
      }
      $hits = array_merge($hits, $this->scanTree($dir, $name));
    }
    $this->assertSame([], $hits, "Hardcoded gray text color(s):\n" . implode("\n", $hits));
  }

  /**
   * Scan one module tree.
   *
   * @param string $dir
   *   Module directory.
   * @param string $module
   *   Module machine name (for messages).
   *
   * @return string[]
   *   Hit lines.
   */
  protected function scanTree(string $dir, string $module): array {
    $hits = [];
    $it = new \RecursiveIteratorIterator(
      new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
    );
    foreach ($it as $file) {
      if (!$file->isFile()) {
        continue;
      }
      $path = $file->getPathname();
      $rel = $module . '/' . ltrim(substr($path, strlen($dir)), '/');
      $skip = FALSE;
      foreach (self::SKIP_PATH as $part) {
        if (str_contains($rel, $part) || str_ends_with($rel, substr($part, 1))) {
          $skip = TRUE;
          break;
        }
      }
      if ($skip) {
        continue;
      }
      $ext = strtolower($file->getExtension());
      if ($ext === 'css') {
        $hits = array_merge($hits, $this->scanCss($path, $rel));
      }
      elseif (in_array($ext, ['twig', 'php', 'js', 'mjs'], TRUE)) {
        $hits = array_merge($hits, $this->scanInline($path, $rel));
      }
    }
    return $hits;
  }

  /**
   * Find banned text-color assignments in a stylesheet.
   *
   * @param string $path
   *   Absolute path.
   * @param string $rel
   *   Path relative to the custom modules folder.
   *
   * @return string[]
   *   Hit lines.
   */
  protected function scanCss(string $path, string $rel): array {
    $css = (string) file_get_contents($path);
    $css = preg_replace('~/\*.*?\*/~s', ' ', $css) ?? $css;
    $hits = [];
    if (!preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER)) {
      return [];
    }
    foreach ($rules as $rule) {
      $body = $rule[2];
      if (!preg_match_all('/(?<![a-z0-9-])(--[a-z0-9-]+|(?<![a-z-])color)\s*:\s*([^;}{]+)/i', $body, $decls, PREG_SET_ORDER)) {
        continue;
      }
      foreach ($decls as $decl) {
        $prop = strtolower(trim($decl[1]));
        $value = trim($decl[2]);
        if ($prop !== 'color' && !preg_match(self::TEXT_VARS, $prop)) {
          continue;
        }
        if (in_array($prop, self::ALLOW, TRUE)) {
          continue;
        }
        if ($this->isAllowedValue($value)) {
          continue;
        }
        if ($hex = $this->bannedHex($value)) {
          $hits[] = $rel . ': ' . $prop . ': ' . $value . ' (#' . $hex . ')';
        }
      }
    }
    return $hits;
  }

  /**
   * Find style="color: #gray" (and JS/PHP cousins) in other sources.
   *
   * @param string $path
   *   Absolute path.
   * @param string $rel
   *   Path relative to the custom modules folder.
   *
   * @return string[]
   *   Hit lines.
   */
  protected function scanInline(string $path, string $rel): array {
    $src = (string) file_get_contents($path);
    $hits = [];
    if (!preg_match_all('/color\s*[:=]\s*[\'"]?(#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))/', $src, $m, PREG_SET_ORDER)) {
      return [];
    }
    foreach ($m as $row) {
      $value = $row[1];
      if ($hex = $this->bannedHex($value)) {
        $hits[] = $rel . ': inline ' . $row[0] . ' (#' . $hex . ')';
      }
    }
    return $hits;
  }

  /**
   * Whether a CSS value already goes through --meck-block-muted.
   *
   * @param string $value
   *   Declaration value.
   *
   * @return bool
   *   TRUE if the value is a muted variable reference.
   */
  protected function isAllowedValue(string $value): bool {
    $v = preg_replace('/\s+/', '', strtolower($value)) ?? $value;
    if (str_contains($v, 'var(--meck-block-muted')) {
      return TRUE;
    }
    // Component muted vars already point at --meck-block-muted.
    if (preg_match('/^var\(--[a-z0-9-]*muted\)$/', $v)) {
      return TRUE;
    }
    return FALSE;
  }

  /**
   * Banned hex inside a CSS color value, or NULL.
   *
   * @param string $value
   *   Declaration value or color token.
   *
   * @return string|null
   *   6-digit lowercase hex without #, or NULL.
   */
  protected function bannedHex(string $value): ?string {
    if (preg_match_all('/#([0-9a-fA-F]{3,8})\b/', $value, $m)) {
      foreach ($m[1] as $raw) {
        $hex = strtolower($raw);
        if (strlen($hex) === 3 || strlen($hex) === 4) {
          $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        elseif (strlen($hex) === 8) {
          $hex = substr($hex, 0, 6);
        }
        if (in_array($hex, self::BANNED, TRUE) || (strlen($raw) === 3 && in_array(strtolower($raw), self::BANNED_SHORT, TRUE))) {
          // Fallback of --meck-block-muted is allowed even when this
          // function is asked about a larger value.
          if (preg_match('/var\(\s*--meck-block-muted\s*,\s*#' . preg_quote($raw, '/') . '\s*\)/i', $value)) {
            continue;
          }
          return $hex;
        }
      }
    }
    if (preg_match_all('/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i', $value, $m, PREG_SET_ORDER)) {
      foreach ($m as $row) {
        $hex = sprintf('%02x%02x%02x', (int) $row[1], (int) $row[2], (int) $row[3]);
        if (in_array($hex, self::BANNED, TRUE)) {
          return $hex;
        }
      }
    }
    return NULL;
  }

}
