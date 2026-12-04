<?php

declare(strict_types=1);

namespace Drupal\meck_department_listing;

/**
 * Turns Department terms into Icon Card cards (no Drupal calls: testable).
 */
final class DepartmentCards {

  public const SORTS = ['name', 'weight'];

  /**
   * Settings and their defaults.
   */
  public const DEFAULTS = [
    'heading' => '',
    'heading_level' => '2',
    'intro' => '',
    'columns' => '3',
    'sort' => 'name',
    'show_divisions' => TRUE,
    'exclude' => [],
  ];

  /**
   * Normalized settings.
   */
  public static function settings(array $c): array {
    $c += self::DEFAULTS;
    return [
      'heading' => trim((string) $c['heading']),
      'heading_level' => preg_match('/^[1-6]$/', (string) $c['heading_level']) ? (string) $c['heading_level'] : '2',
      'intro' => trim((string) $c['intro']),
      'columns' => in_array((string) $c['columns'], ['auto', '1', '2', '3', '4', '5', '6'], TRUE) ? (string) $c['columns'] : '3',
      'sort' => in_array($c['sort'], self::SORTS, TRUE) ? $c['sort'] : 'name',
      'show_divisions' => (bool) $c['show_divisions'],
      'exclude' => array_values(array_filter(array_map('strval', (array) $c['exclude']), static fn($v) => (bool) preg_match('/^[0-9a-f-]{36}$/i', $v))),
    ];
  }

  /**
   * Icon Card cards from term rows.
   *
   * @param array $rows
   *   Rows: uuid, name, url, parent (parent term name or ''), icon
   *   ("style:name"), color (palette ref or ''), weight, published.
   * @param array $settings
   *   Normalized settings.
   *
   * @return array
   *   Cards: title, description, icon, icon_style, link, color.
   */
  public static function cards(array $rows, array $settings): array {
    $rows = array_values(array_filter($rows, static function (array $r) use ($settings): bool {
      return !empty($r['published']) && trim((string) $r['name']) !== '' && trim((string) $r['url']) !== ''
        && !in_array($r['uuid'], $settings['exclude'], TRUE)
        && ($settings['show_divisions'] || ($r['parent'] ?? '') === '');
    }));
    $collator = static fn(string $s): string => strtolower(preg_replace('/^[^\pL\pN]+/u', '', $s));
    usort($rows, static function (array $a, array $b) use ($settings, $collator): int {
      if ($settings['sort'] === 'weight' && (int) $a['weight'] !== (int) $b['weight']) {
        return (int) $a['weight'] <=> (int) $b['weight'];
      }
      return strcmp($collator($a['name']), $collator($b['name']));
    });
    $cards = [];
    foreach ($rows as $r) {
      [$icon, $style] = DepartmentIcon::parse($r['icon'] ?? '');
      $cards[] = [
        'title' => trim(preg_replace('/^[\x{200B}\s]+/u', '', (string) $r['name'])),
        'description' => self::divisionLine((string) ($r['parent'] ?? '')),
        'icon' => $icon,
        'icon_style' => $style,
        'link' => trim((string) $r['url']),
        'color' => (string) ($r['color'] ?? ''),
      ];
    }
    return $cards;
  }

  /**
   * "A division of …" for a parent name ("the" before an office or the
   * County Manager's Office, as on the Department Directory).
   */
  public static function divisionLine(string $parent): string {
    $parent = trim($parent);
    if ($parent === '') {
      return '';
    }
    $the = preg_match('/^(Office|County|Department)\b/', $parent) ? 'the ' : '';
    return "A division of $the$parent";
  }

}
