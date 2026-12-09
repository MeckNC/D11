<?php

declare(strict_types=1);

namespace Drupal\meck_image_text;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Settings of the Meck Image Text block.
 *
 * One block holds a list of items. Each item is a two-column band: a DAM
 * image on the left or right, and a heading (with a Meck palette accent
 * bar), text and zero, one or two Meck Buttons on the other side, as www's
 * "image and text" sections.
 */
final class ImageTextData {

  /**
   * Longest card title kept: a page title's own limit (Mike, Dec. 7, 2026).
   *
   * Titles were cut mid-word at a shorter limit; the whole title shows now.
   */
  public const TITLE_MAX = 255;

  /**
   * Most items in one block.
   */
  public const MAX_ITEMS = 12;

  /**
   * Image column share of the width: 40, 50 or 60 (percent).
   */
  public const SPLITS = ['40', '50', '60'];

  public const SIDES = ['left', 'right'];

  /**
   * The default button style (www's red buttons).
   */
  public const BUTTON_STYLE = 'solid:red';

  /**
   * The default heading accent color.
   */
  public const DEFAULT_ACCENT = '';

  /**
   * Card styles (Figma "Image Text (1 Column)").
   *
   * Rounded or Square: a white card with a grey border, the image filling its
   * side. None: the image and text with no card.
   */
  public const CARDS = ['rounded', 'square', 'none'];

  /**
   * Block defaults.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      // 1.3.0: Heading styles: '' (same as the level), '1'-'6' or, for the
      // heading only, 'hidden'.
      'heading_display' => '',
      'item_level' => '2',
      'item_display' => '',
      'split' => '50',
      'card' => 'rounded',
      'items' => [],
    ];
  }

  /**
   * An empty item.
   */
  public static function emptyItem(string $side = 'left'): array {
    return [
      'media_uuid' => '',
      'side' => $side,
      'tag' => '',
      'title' => '',
      'accent' => self::DEFAULT_ACCENT,
      'text' => '',
      'link' => '',
      'action_text' => '',
      'action_style' => self::BUTTON_STYLE,
      'link2' => '',
      'action_text2' => '',
      'action_style2' => self::BUTTON_STYLE,
    ];
  }

  /**
   * A trimmed single-line string.
   */
  public static function line(mixed $value, int $max): string {
    $value = is_scalar($value) ? (string) $value : '';
    return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $value)), 0, $max);
  }

  /**
   * A heading level '2'-'6'.
   */
  public static function level(mixed $value, string $default = '2'): string {
    $value = ltrim(strtolower(is_scalar($value) ? (string) $value : ''), 'h');
    return preg_match('/^[2-6]$/', $value) ? $value : $default;
  }

  /**
   * A heading style: '', '1'-'6' or (when $hidden) 'hidden'; '' otherwise.
   */
  public static function display(mixed $value, bool $hidden = TRUE): string {
    $value = is_scalar($value) ? (string) $value : '';
    $options = Heading::displayOptions();
    if (!$hidden) {
      unset($options[Heading::HIDDEN]);
    }
    return isset($options[$value]) ? $value : '';
  }

  /**
   * A Meck Button style: "solid:tone" or "white:tone".
   */
  public static function buttonStyle(mixed $value): string {
    [$style, $tone] = array_pad(explode(':', is_scalar($value) ? (string) $value : '', 2), 2, '');
    return in_array($style, ['solid', 'white'], TRUE) && isset(ButtonStyles::TONES[$tone]) ? "$style:$tone" : self::BUTTON_STYLE;
  }

  /**
   * A palette ref ("group/color"), or ''.
   */
  public static function ref(mixed $value): string {
    $value = is_scalar($value) ? trim((string) $value) : '';
    return preg_match('~^[a-z0-9_]+/[a-z0-9_]+$~', $value) ? $value : '';
  }

  /**
   * One cleaned item.
   */
  public static function cleanItem(array $item): array {
    $item += static::emptyItem();
    $uuid = is_scalar($item['media_uuid']) ? trim((string) $item['media_uuid']) : '';
    $text = is_scalar($item['text']) ? (string) $item['text'] : '';
    $text = trim((string) preg_replace("/\r\n?/", "\n", $text));
    return [
      'media_uuid' => preg_match('/^[0-9a-f-]{36}$/i', $uuid) ? $uuid : '',
      'side' => in_array($item['side'], self::SIDES, TRUE) ? $item['side'] : 'left',
      'tag' => static::line($item['tag'], 40),
      'title' => static::line($item['title'], self::TITLE_MAX),
      'accent' => static::ref($item['accent']),
      'text' => mb_substr($text, 0, 1500),
      'link' => static::line($item['link'], 2048),
      'action_text' => static::line($item['action_text'], 60),
      'action_style' => static::buttonStyle($item['action_style']),
      'link2' => static::line($item['link2'], 2048),
      'action_text2' => static::line($item['action_text2'], 60),
      'action_style2' => static::buttonStyle($item['action_style2']),
    ];
  }

  /**
   * TRUE when an item has nothing in it.
   */
  public static function isEmpty(array $item): bool {
    return $item['title'] === '' && $item['media_uuid'] === '' && $item['text'] === '' && $item['link'] === '' && $item['link2'] === '';
  }

  /**
   * The text as paragraphs (a blank line starts a new one).
   *
   * @return string[]
   *   The paragraphs.
   */
  public static function paragraphs(string $text): array {
    $out = [];
    foreach (preg_split("/\n\s*\n/", $text) ?: [] as $p) {
      $p = trim((string) preg_replace('/\s+/u', ' ', $p));
      if ($p !== '') {
        $out[] = $p;
      }
    }
    return $out;
  }

  /**
   * The buttons an item shows: 0, 1 or 2 (a link needs its text).
   *
   * @return array<int, array{link: string, text: string, style: string}>
   *   The buttons, in order.
   */
  public static function buttons(array $item): array {
    $out = [];
    foreach (['' , '2'] as $n) {
      if ($item["link$n"] !== '' && $item["action_text$n"] !== '') {
        $out[] = ['link' => $item["link$n"], 'text' => $item["action_text$n"], 'style' => $item["action_style$n"]];
      }
    }
    return $out;
  }

  /**
   * Normalized block data (any saved or submitted shape).
   */
  public static function normalize(array $data): array {
    $d = $data + static::defaults();
    $items = [];
    foreach (array_values((array) $d['items']) as $item) {
      if (!is_array($item)) {
        continue;
      }
      $item = static::cleanItem($item);
      if (!static::isEmpty($item)) {
        $items[] = $item;
      }
    }
    return [
      'heading' => static::line($d['heading'], 120),
      'heading_level' => static::level($d['heading_level']),
      'heading_display' => static::display($d['heading_display']),
      'item_level' => static::level($d['item_level']),
      'item_display' => static::display($d['item_display'], FALSE),
      'split' => in_array((string) $d['split'], self::SPLITS, TRUE) ? (string) $d['split'] : '50',
      'card' => in_array((string) $d['card'], self::CARDS, TRUE) ? (string) $d['card'] : 'rounded',
      'items' => array_slice($items, 0, self::MAX_ITEMS),
    ];
  }

  /**
   * Errors for normalized data: "items.N.field" or a field key => message.
   */
  public static function errors(array $data): array {
    $errors = [];
    if ($data['items'] === []) {
      $errors['items'] = new TranslatableMarkup('Add at least one item with a heading.');
    }
    foreach ($data['items'] as $i => $item) {
      $n = $i + 1;
      if ($item['title'] === '') {
        $errors["items.$i.title"] = new TranslatableMarkup('Item @n: enter a heading.', ['@n' => $n]);
      }
      foreach (['' => 1, '2' => 2] as $suffix => $b) {
        if ($item["link$suffix"] === '') {
          continue;
        }
        if (LinkField::safe($item["link$suffix"]) === NULL) {
          $errors["items.$i.link$suffix"] = new TranslatableMarkup('Item @n, button @b: use a page on this site, a path that starts with /, or an https:// address.', ['@n' => $n, '@b' => $b]);
        }
        if ($item["action_text$suffix"] === '') {
          $errors["items.$i.action_text$suffix"] = new TranslatableMarkup('Item @n: enter the text of button @b.', ['@n' => $n, '@b' => $b]);
        }
      }
    }
    return $errors;
  }

  /**
   * The CSS value of a palette ref (var(--meck-...)), or NULL.
   */
  public static function cssVar(string $ref): ?string {
    if ($ref === '' || !\Drupal::hasContainer() || !\Drupal::hasService('meck_colors.palette')) {
      return NULL;
    }
    $css = \Drupal::service('meck_colors.palette')->cssVar($ref);
    return is_string($css) && preg_match('/^var\(--[a-z0-9-]+\)$/', $css) ? $css : NULL;
  }

}
