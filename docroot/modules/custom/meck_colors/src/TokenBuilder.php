<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

/**
 * Builds the 3-layer token set and the generated CSS from plain arrays.
 *
 * Layer 1, core palette: --meck-{group}-{color} plus -dark-1..6 and
 * -light-1..6 for groups that offer shades. Every color is written, hidden
 * ones too, so pages already using a hidden color keep working.
 * Layer 2, semantic: --meck-color-{role}, mapped per group to core tokens.
 * Layer 3, per site: the site's default group sets the semantic map on
 * :root, with optional per-site role overrides on top. Every group's map is
 * also written under .meck-colors--{group} and [data-meck-colors="{id}"]
 * so a section can opt into another group's map.
 *
 * No Drupal dependencies, so it is unit tested directly. The Palette service
 * feeds it from the config entities.
 */
final class TokenBuilder {

  /**
   * Groups keyed by id, in display order.
   *
   * @var array<string, array>
   */
  private array $groups = [];

  /**
   * Colors keyed by group id, then color key, in display order.
   *
   * @var array<string, array<string, array>>
   */
  private array $colors = [];

  /**
   * @param array $groups
   *   Each: id, label, weight, shades (bool), hidden (bool), semantic
   *   (role => ref).
   * @param array $colors
   *   Each: group, key, label, hex, weight, hidden (bool), dark (6 hex),
   *   light (6 hex).
   */
  public function __construct(array $groups, array $colors) {
    $sort = static fn(array $a, array $b): int => [(int) ($a['weight'] ?? 0), (string) ($a['label'] ?? '')] <=> [(int) ($b['weight'] ?? 0), (string) ($b['label'] ?? '')];
    usort($groups, $sort);
    foreach ($groups as $g) {
      $g += ['shades' => TRUE, 'hidden' => FALSE, 'semantic' => [], 'label' => $g['id'], 'weight' => 0];
      $this->groups[$g['id']] = $g;
      $this->colors[$g['id']] = [];
    }
    usort($colors, $sort);
    foreach ($colors as $c) {
      if (!isset($this->groups[$c['group']])) {
        continue;
      }
      $c += ['hidden' => FALSE, 'dark' => [], 'light' => [], 'weight' => 0];
      $c['hex'] = ColorMath::normalizeHex($c['hex']) ?? '#000000';
      $this->colors[$c['group']][$c['key']] = $c;
    }
  }

  /**
   * Group ids in order.
   */
  public function groupIds(): array {
    return array_keys($this->groups);
  }

  /**
   * One group array, or NULL.
   */
  public function group(string $id): ?array {
    return $this->groups[$id] ?? NULL;
  }

  /**
   * Colors of one group keyed by color key.
   */
  public function colors(string $group): array {
    return $this->colors[$group] ?? [];
  }

  /**
   * "county_2027" -> "county-2027".
   */
  public static function slug(string $id): string {
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($id)), '-');
  }

  /**
   * The core token name: --meck-county-2027-teal-light-3.
   */
  public static function coreToken(string $group, string $key, ?string $variant = NULL): string {
    return '--meck-' . self::slug($group) . '-' . self::slug($key) . ($variant ? '-' . $variant : '');
  }

  /**
   * Variant names in order: dark-1..6 then light-1..6.
   */
  public static function variants(): array {
    $out = [];
    foreach (['dark', 'light'] as $dir) {
      for ($i = 1; $i <= ColorMath::STEPS; $i++) {
        $out[] = $dir . '-' . $i;
      }
    }
    return $out;
  }

  /**
   * The hex of one color or shade, or NULL when it does not exist.
   */
  public function hex(string $group, string $key, ?string $variant = NULL): ?string {
    $c = $this->colors[$group][$key] ?? NULL;
    if (!$c) {
      return NULL;
    }
    if ($variant === NULL || $variant === '') {
      return $c['hex'];
    }
    if (empty($this->groups[$group]['shades']) || !preg_match('/^(dark|light)-([1-6])$/', $variant, $m)) {
      return NULL;
    }
    $list = $c[$m[1]];
    $hex = $list[(int) $m[2] - 1] ?? NULL;
    return ColorMath::normalizeHex($hex) ?? ColorMath::shade($c['hex'], $m[1], (int) $m[2]);
  }

  /**
   * Layer 1: [token => hex] for every color and shade, hidden ones too.
   */
  public function coreTokens(): array {
    $out = [];
    foreach ($this->colors as $group => $colors) {
      foreach ($colors as $key => $c) {
        $out[self::coreToken($group, $key)] = $c['hex'];
        if (!empty($this->groups[$group]['shades'])) {
          foreach (self::variants() as $v) {
            $out[self::coreToken($group, $key, $v)] = $this->hex($group, $key, $v);
          }
        }
      }
    }
    return $out;
  }

  /**
   * Parses a reference.
   *
   * @return array
   *   ['type' => 'hex'|'auto'|'color', ...]. Color refs carry group, key
   *   and variant.
   *
   * @throws \InvalidArgumentException
   */
  public static function parseRef(string $ref, ?string $context_group = NULL): array {
    $ref = trim($ref);
    if ($ref !== '' && $ref[0] === '#') {
      $hex = ColorMath::normalizeHex($ref);
      if (!$hex) {
        throw new \InvalidArgumentException(sprintf('"%s" is not a hex color.', $ref));
      }
      return ['type' => 'hex', 'hex' => $hex];
    }
    if (preg_match('/^auto:([a-z0-9-]+)$/', $ref, $m)) {
      return ['type' => 'auto', 'role' => $m[1]];
    }
    if (!preg_match('/^(?:([a-z0-9_]+)\/)?([a-z0-9_]+)(?::((?:dark|light)-[1-6]))?$/', $ref, $m)) {
      throw new \InvalidArgumentException(sprintf('"%s" is not a color reference.', $ref));
    }
    $group = $m[1] !== '' ? $m[1] : $context_group;
    if (!$group) {
      throw new \InvalidArgumentException(sprintf('"%s" needs a group, like county_2027/teal.', $ref));
    }
    return ['type' => 'color', 'group' => $group, 'key' => $m[2], 'variant' => $m[3] ?? NULL];
  }

  /**
   * Resolves a color reference to ['hex', 'css', 'token'].
   *
   * @param string $ref
   *   "county_2027/teal:dark-2", "teal" (with a context group) or "#hex".
   *   "auto:" refs are resolved by semanticMap() only.
   *
   * @throws \InvalidArgumentException
   */
  public function resolve(string $ref, ?string $context_group = NULL): array {
    $p = self::parseRef($ref, $context_group);
    if ($p['type'] === 'hex') {
      return ['hex' => $p['hex'], 'css' => $p['hex'], 'token' => NULL];
    }
    if ($p['type'] === 'auto') {
      throw new \InvalidArgumentException('"auto:" can only be used in a semantic map.');
    }
    if (!isset($this->groups[$p['group']])) {
      throw new \InvalidArgumentException(sprintf('Unknown color group "%s".', $p['group']));
    }
    if (!isset($this->colors[$p['group']][$p['key']])) {
      throw new \InvalidArgumentException(sprintf('Unknown color "%s" in group "%s".', $p['key'], $p['group']));
    }
    if ($p['variant'] && empty($this->groups[$p['group']]['shades'])) {
      throw new \InvalidArgumentException(sprintf('Group "%s" uses solid colors only, so "%s" has no shades.', $p['group'], $p['key']));
    }
    $token = self::coreToken($p['group'], $p['key'], $p['variant']);
    return ['hex' => $this->hex($p['group'], $p['key'], $p['variant']), 'css' => 'var(' . $token . ')', 'token' => $token];
  }

  /**
   * Layer 2: one group's semantic map, resolved.
   *
   * @param string $group
   *   Group id.
   * @param array $overrides
   *   Optional role => ref overrides (layer 3, per site).
   *
   * @return array
   *   role => ['ref', 'hex', 'css', 'token'] in SemanticRoles order. Roles
   *   the group does not map are left out. Refs that do not resolve are
   *   left out too and listed by semanticErrors().
   */
  public function semanticMap(string $group, array $overrides = []): array {
    $map = array_merge($this->groups[$group]['semantic'] ?? [], array_filter($overrides, static fn($v) => is_string($v) && trim($v) !== ''));
    $out = [];
    $auto = [];
    foreach (SemanticRoles::ROLES as $role => $info) {
      if (!isset($map[$role])) {
        continue;
      }
      $ref = trim((string) $map[$role]);
      try {
        $p = self::parseRef($ref, $group);
        if ($p['type'] === 'auto') {
          $auto[$role] = [$ref, $p['role']];
          $out[$role] = NULL;
          continue;
        }
        $out[$role] = ['ref' => $ref] + $this->resolve($ref, $group);
      }
      catch (\InvalidArgumentException) {
        // Reported by semanticErrors().
      }
    }
    foreach ($auto as $role => [$ref, $target]) {
      if (empty($out[$target]['hex'])) {
        unset($out[$role]);
        continue;
      }
      $best = ColorMath::bestText($out[$target]['hex']);
      $out[$role] = ['ref' => $ref, 'hex' => $best['text'], 'css' => $best['text'], 'token' => NULL];
    }
    return array_filter($out);
  }

  /**
   * Problems in a semantic map: role => message.
   */
  public function semanticErrors(string $group, array $overrides = []): array {
    $map = array_merge($this->groups[$group]['semantic'] ?? [], array_filter($overrides, static fn($v) => is_string($v) && trim($v) !== ''));
    $errors = [];
    foreach ($map as $role => $ref) {
      if (!isset(SemanticRoles::ROLES[$role])) {
        $errors[$role] = sprintf('Unknown role "%s".', $role);
        continue;
      }
      try {
        $p = self::parseRef((string) $ref, $group);
        if ($p['type'] === 'auto') {
          if (!isset($map[$p['role']]) || self::parseRef((string) $map[$p['role']], $group)['type'] === 'auto') {
            $errors[$role] = sprintf('"%s" must point at a mapped role that is not auto.', $ref);
          }
          continue;
        }
        $this->resolve((string) $ref, $group);
      }
      catch (\InvalidArgumentException $e) {
        $errors[$role] = $e->getMessage();
      }
    }
    return $errors;
  }

  /**
   * Contrast results for a group's map: list of [fg, bg, ratio, min, pass].
   */
  public function contrastReport(string $group, array $overrides = []): array {
    $map = $this->semanticMap($group, $overrides);
    $out = [];
    foreach (SemanticRoles::PAIRS as [$fg, $bg, $min]) {
      if (empty($map[$fg]['hex']) || empty($map[$bg]['hex'])) {
        continue;
      }
      $ratio = ColorMath::contrast($map[$fg]['hex'], $map[$bg]['hex']);
      $out[] = ['fg' => $fg, 'bg' => $bg, 'ratio' => $ratio, 'min' => $min, 'pass' => $ratio >= $min];
    }
    return $out;
  }

  /**
   * The generated stylesheet.
   *
   * @param string|null $default_group
   *   The site default group (layer 3). NULL or unknown: the first group.
   * @param array $overrides
   *   Per-site role => ref overrides.
   */
  public function css(?string $default_group, array $overrides = []): string {
    if ($default_group === NULL || !isset($this->groups[$default_group])) {
      $default_group = array_key_first($this->groups);
    }
    $lines = [];
    $lines[] = '/* Generated by the meck_colors module. Do not edit: change colors at Configuration > MeckNC > MeckNC Colors. */';
    $lines[] = ':root {';
    foreach ($this->colors as $group => $colors) {
      if (!$colors) {
        continue;
      }
      $lines[] = '  /* Core palette: ' . self::comment($this->groups[$group]['label']) . ' */';
      foreach ($colors as $key => $c) {
        $lines[] = '  ' . self::coreToken($group, $key) . ': ' . $c['hex'] . ';';
        if (!empty($this->groups[$group]['shades'])) {
          foreach (self::variants() as $v) {
            $lines[] = '  ' . self::coreToken($group, $key, $v) . ': ' . $this->hex($group, $key, $v) . ';';
          }
        }
      }
    }
    if ($default_group !== NULL) {
      $lines[] = '  /* Semantic, site default group: ' . self::comment($this->groups[$default_group]['label']) . ($overrides ? ', with site overrides' : '') . ' */';
      foreach ($this->semanticMap($default_group, $overrides) as $role => $v) {
        $lines[] = '  ' . SemanticRoles::token($role) . ': ' . $v['css'] . ';';
      }
    }
    $lines[] = '}';
    foreach ($this->groups as $group => $g) {
      $map = $this->semanticMap($group);
      if (!$map) {
        continue;
      }
      $lines[] = '/* Semantic map for sections that opt into ' . self::comment($g['label']) . ' */';
      $lines[] = '.meck-colors--' . self::slug($group) . ', [data-meck-colors="' . $group . '"] {';
      foreach ($map as $role => $v) {
        $lines[] = '  ' . SemanticRoles::token($role) . ': ' . $v['css'] . ';';
      }
      $lines[] = '}';
    }
    return implode("\n", $lines) . "\n";
  }

  /**
   * Every token with its value, for the token list and the Tokens page.
   *
   * @return array
   *   List of [layer, group, token, value (hex), css, ref, hidden].
   */
  public function tokenList(?string $default_group, array $overrides = []): array {
    $out = [];
    foreach ($this->colors as $group => $colors) {
      foreach ($colors as $key => $c) {
        $out[] = ['layer' => 'core', 'group' => $group, 'token' => self::coreToken($group, $key), 'value' => $c['hex'], 'css' => $c['hex'], 'ref' => $group . '/' . $key, 'label' => $c['label'], 'hidden' => !empty($c['hidden'])];
        if (!empty($this->groups[$group]['shades'])) {
          foreach (self::variants() as $v) {
            $hex = $this->hex($group, $key, $v);
            $out[] = ['layer' => 'core', 'group' => $group, 'token' => self::coreToken($group, $key, $v), 'value' => $hex, 'css' => $hex, 'ref' => $group . '/' . $key . ':' . $v, 'label' => $c['label'] . ' ' . $v, 'hidden' => !empty($c['hidden'])];
          }
        }
      }
    }
    foreach ($this->groups as $group => $g) {
      foreach ($this->semanticMap($group) as $role => $v) {
        $out[] = ['layer' => 'semantic', 'group' => $group, 'token' => SemanticRoles::token($role), 'value' => $v['hex'], 'css' => $v['css'], 'ref' => $v['ref'], 'label' => SemanticRoles::ROLES[$role][0], 'hidden' => FALSE];
      }
    }
    if ($default_group === NULL || !isset($this->groups[$default_group])) {
      $default_group = array_key_first($this->groups);
    }
    if ($default_group !== NULL) {
      foreach ($this->semanticMap($default_group, $overrides) as $role => $v) {
        $out[] = ['layer' => 'site', 'group' => $default_group, 'token' => SemanticRoles::token($role), 'value' => $v['hex'], 'css' => $v['css'], 'ref' => $v['ref'], 'label' => SemanticRoles::ROLES[$role][0], 'hidden' => FALSE];
      }
    }
    return $out;
  }

  /**
   * Makes a label safe inside a CSS comment.
   */
  private static function comment(string $text): string {
    return str_replace(['*/', '/*'], '', $text);
  }

}
