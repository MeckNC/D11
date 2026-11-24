<?php

namespace Drupal\meck_style_checker;

use Drupal\editor\Entity\Editor;

/**
 * Adds or removes the Check style button on CKEditor 5 toolbars.
 */
final class Toolbar {

  public const ITEM = 'checkStyle';

  /**
   * CKEditor 5 editors keyed by text format ID.
   *
   * @return \Drupal\editor\Entity\Editor[]
   *   The editors.
   */
  public static function editors(): array {
    $out = [];
    foreach (Editor::loadMultiple() as $editor) {
      if ($editor->getEditor() === 'ckeditor5') {
        $out[$editor->id()] = $editor;
      }
    }
    return $out;
  }

  /**
   * Whether the format's toolbar has the button.
   */
  public static function has(Editor $editor): bool {
    $settings = $editor->getSettings();
    return in_array(self::ITEM, $settings['toolbar']['items'] ?? [], TRUE);
  }

  /**
   * Adds or removes the button. Returns TRUE when the editor changed.
   */
  public static function set(Editor $editor, bool $on): bool {
    if (self::has($editor) === $on) {
      return FALSE;
    }
    $settings = $editor->getSettings();
    $items = $settings['toolbar']['items'] ?? [];
    if ($on) {
      $items[] = '|';
      $items[] = self::ITEM;
    }
    else {
      $items = array_values(array_filter($items, fn($i) => $i !== self::ITEM));
      // Tidy a trailing or doubled separator left behind.
      while ($items && end($items) === '|') {
        array_pop($items);
      }
      $clean = [];
      foreach ($items as $i) {
        if ($i === '|' && end($clean) === '|') {
          continue;
        }
        $clean[] = $i;
      }
      $items = $clean;
    }
    $settings['toolbar']['items'] = $items;
    $editor->setSettings($settings)->save();
    return TRUE;
  }

  /**
   * Cleans one rule row from the form or a CSV line.
   */
  public static function cleanRule(array $r): ?array {
    $find = trim((string) ($r['find'] ?? ''));
    $replace = trim((string) ($r['replace'] ?? ''));
    if ($find === '' || $replace === '') {
      return NULL;
    }
    $bool = function ($v, $default) {
      if ($v === NULL || $v === '') {
        return $default;
      }
      if (is_string($v)) {
        return in_array(strtolower(trim($v)), ['1', 'true', 'yes', 'y', 'x'], TRUE);
      }
      return (bool) $v;
    };
    return [
      'find' => mb_substr($find, 0, 200),
      'replace' => mb_substr($replace, 0, 200),
      'why' => mb_substr(trim(strip_tags((string) ($r['why'] ?? ''))), 0, 300),
      'whole_word' => $bool($r['whole_word'] ?? NULL, TRUE),
      'match_case' => $bool($r['match_case'] ?? NULL, FALSE),
      'first_reference' => $bool($r['first_reference'] ?? NULL, FALSE),
    ];
  }

}
