<?php

declare(strict_types=1);

namespace Drupal\meck_accordion;

use Drupal\Component\Transliteration\PhpTransliteration;
use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\FormattedText;
use Drupal\meck_component_base\Heading;
use Drupal\meck_fontawesome\Icon;

/**
 * Saved settings of a Meck Accordion block: defaults, cleaning and checks.
 *
 * Block data:
 * - style: 'divider' (Divider list), 'cards' (Cards) or 'steps' (Numbered
 *   steps).
 * - heading_level: '2' to '6', the heading element around every panel
 *   button (page outline).
 * - heading_display: '' (same as the level) or '1' to '6', how big the
 *   panel titles look (adds meckco-heading-N; not the heading level).
 * - expand_all: TRUE to show the "Expand all / Collapse all" button.
 * - panels: 1 to MAX_PANELS panels. A panel is a plain-text title, a rich
 *   text body (value + text format), open (start open; FALSE by default)
 *   and anchor (the panel's link ID: #anchor opens it).
 *
 * Anchors are saved, so a panel link never changes when its title changes.
 * An empty anchor is made from the title; duplicates on the page get -2, -3.
 */
final class AccordionData {

  /**
   * Styles, in form order.
   */
  public const STYLES = ['divider', 'cards', 'steps'];

  /**
   * Palette roles for the two independently colored surfaces.
   */
  public const COLOR_ROLES = [
    'header_color' => 'button',
    'panel_color' => 'background',
  ];

  /**
   * Most panels in one accordion.
   */
  public const MAX_PANELS = 20;

  /**
   * Field length limits.
   */
  public const MAX_LENGTH = [
    'title' => 160,
    'anchor' => 64,
  ];

  /**
   * Tags that are content on their own (a panel with only an image is fine).
   */
  protected const MEDIA_TAGS = '<img><iframe><video><audio><object><embed><table><svg><drupal-media>';

  /**
   * Block defaults.
   */
  public static function defaults(): array {
    return [
      'style' => 'divider',
      'heading_level' => '3',
      'heading_display' => '',
      'expand_all' => FALSE,
      'header_color' => '',
      'panel_color' => '',
      'panels' => [],
    ];
  }

  /**
   * Panel title style options: same as the level, or look like H1 to H6.
   */
  public static function displayOptions(): array {
    $options = Heading::displayOptions();
    unset($options[Heading::HIDDEN]);
    return $options;
  }

  /**
   * An empty panel (closed by default).
   */
  public static function emptyPanel(): array {
    return [
      'title' => '',
      'body' => ['value' => '', 'format' => NULL],
      'open' => FALSE,
      'anchor' => '',
      'icon' => '',
      'icon_style' => 'solid',
    ];
  }

  /**
   * Normalized block data (unknown keys dropped, types fixed, anchors set).
   *
   * @param array $data
   *   Saved or submitted data.
   * @param string[] $taken
   *   Anchors already used on the page by other accordions.
   */
  public static function normalize(array $data, array $taken = []): array {
    $d = static::defaults();
    $style = (string) ($data['style'] ?? $d['style']);
    $level = (string) ($data['heading_level'] ?? $d['heading_level']);
    $display = (string) ($data['heading_display'] ?? '');
    $panels = [];
    foreach ((array) ($data['panels'] ?? []) as $panel) {
      if (!is_array($panel)) {
        continue;
      }
      $panel = static::normalizePanel($panel);
      if (!static::isEmpty($panel)) {
        $panels[] = $panel;
      }
    }
    return [
      'style' => in_array($style, static::STYLES, TRUE) ? $style : $d['style'],
      'heading_level' => preg_match('/^[2-6]$/', $level) ? $level : $d['heading_level'],
      'heading_display' => isset(static::displayOptions()[$display]) ? $display : '',
      'expand_all' => !empty($data['expand_all']),
      'header_color' => static::color($data['header_color'] ?? '', 'button'),
      'panel_color' => static::color($data['panel_color'] ?? '', 'background'),
      'panels' => static::assignAnchors(array_slice($panels, 0, static::MAX_PANELS), $taken),
    ];
  }

  /**
   * Keeps the component default when the palette pick fails its role guard.
   */
  private static function color(mixed $value, string $role): string {
    $key = ComponentColors::key($value, $role, TRUE);
    $hex = ComponentColors::hex($key);
    if ($hex === NULL || !ComponentColors::roleColorOk($role, $hex) || ButtonStyles::textOn($hex) === NULL) {
      return '';
    }
    return $key;
  }

  /**
   * One panel with types fixed (the anchor is cleaned, not made unique).
   */
  public static function normalizePanel(array $panel): array {
    $body = $panel['body'] ?? [];
    if (!is_array($body)) {
      $body = ['value' => (string) $body];
    }
    $title = Html::decodeEntities(strip_tags((string) ($panel['title'] ?? '')));
    $title = trim(preg_replace('/\s+/u', ' ', $title) ?? '');
    $anchor = trim((string) ($panel['anchor'] ?? ''));
    $icon = Icon::cleanName((string) ($panel['icon'] ?? ''));
    $icon_style = (string) ($panel['icon_style'] ?? 'solid');
    return [
      'title' => mb_substr($title, 0, static::MAX_LENGTH['title']),
      'body' => [
        'value' => (string) ($body['value'] ?? ''),
        'format' => FormattedText::clean($body['format'] ?? NULL),
      ],
      'open' => !empty($panel['open']),
      'anchor' => $anchor === '' ? '' : static::slug($anchor),
      'icon' => Icon::isValidName($icon) ? $icon : '',
      'icon_style' => Icon::isValidStyle($icon_style) ? $icon_style : 'solid',
    ];
  }

  /**
   * TRUE when a panel has neither a title nor any body content.
   */
  public static function isEmpty(array $panel): bool {
    return trim((string) ($panel['title'] ?? '')) === '' && static::bodyIsEmpty((string) ($panel['body']['value'] ?? ''));
  }

  /**
   * TRUE when rich text has no words and no media (image, embed, table).
   */
  public static function bodyIsEmpty(string $html): bool {
    $text = Html::decodeEntities(strip_tags($html, static::MEDIA_TAGS));
    return trim(str_replace("\u{00A0}", ' ', $text)) === '';
  }

  /**
   * A link ID: lowercase letters, digits, hyphens and underscores.
   *
   * Never empty, never starts with a digit, at most MAX_LENGTH['anchor'].
   */
  public static function slug(string $text): string {
    $s = (new PhpTransliteration())->transliterate($text, 'en', '');
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9_-]+/', '-', $s) ?? '';
    $s = preg_replace('/-{2,}/', '-', $s) ?? '';
    $s = trim($s, '-_');
    if ($s === '') {
      return 'panel';
    }
    if (ctype_digit($s[0])) {
      $s = 'panel-' . $s;
    }
    return rtrim(substr($s, 0, static::MAX_LENGTH['anchor']), '-_');
  }

  /**
   * Gives every panel a page-unique anchor (from its title when empty).
   *
   * @param array[] $panels
   *   Normalized panels.
   * @param string[] $taken
   *   Anchors used on the page by other accordions.
   */
  public static function assignAnchors(array $panels, array $taken = []): array {
    $used = array_fill_keys(array_map('strval', $taken), TRUE);
    foreach ($panels as $i => $panel) {
      $base = ($panel['anchor'] ?? '') !== '' ? static::slug((string) $panel['anchor']) : static::slug((string) ($panel['title'] ?? ''));
      $candidate = $base;
      for ($n = 2; isset($used[$candidate]); $n++) {
        $suffix = '-' . $n;
        $candidate = rtrim(substr($base, 0, static::MAX_LENGTH['anchor'] - strlen($suffix)), '-_') . $suffix;
      }
      $used[$candidate] = TRUE;
      $panels[$i]['anchor'] = $candidate;
    }
    return $panels;
  }

  /**
   * Form errors per panel, keyed by the panel's form index.
   *
   * @param array[] $panels
   *   Normalized panels keyed by form index (empty panels are skipped).
   * @param string[] $taken
   *   Anchors used on the page by other accordions.
   *
   * @return array<int, array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>>
   *   Form index => field ('title', 'body' or 'anchor') => message.
   */
  public static function panelErrors(array $panels, array $taken = []): array {
    $errors = [];
    $seen = array_fill_keys(array_map('strval', $taken), 'page');
    foreach ($panels as $i => $panel) {
      if (static::isEmpty($panel)) {
        continue;
      }
      $n = (int) $i + 1;
      if (trim((string) $panel['title']) === '') {
        $errors[$i]['title'] = new TranslatableMarkup('Panel @n: add a title (the button visitors click).', ['@n' => $n]);
      }
      if (static::bodyIsEmpty((string) ($panel['body']['value'] ?? ''))) {
        $errors[$i]['body'] = new TranslatableMarkup('Panel @n: add the text that shows when the panel opens.', ['@n' => $n]);
      }
      $anchor = (string) ($panel['anchor'] ?? '');
      if ($anchor !== '') {
        $anchor = static::slug($anchor);
        if (isset($seen[$anchor])) {
          $args = ['@n' => $n, '@id' => $anchor];
          $errors[$i]['anchor'] = $seen[$anchor] === 'page'
            ? new TranslatableMarkup('Panel @n: the link ID "@id" is already used by another accordion on this page. Choose another, or clear it to make one from the title.', $args)
            : new TranslatableMarkup('Panel @n: the link ID "@id" is already used by another panel. Each panel needs its own link ID.', $args);
        }
        $seen[$anchor] = 'panel';
      }
    }
    return $errors;
  }

}
