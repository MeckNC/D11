<?php

declare(strict_types=1);

namespace Drupal\meck_quick_links;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Saved settings of a Quick links block: defaults, cleaning, checks.
 */
final class QuickLinksData {

  /**
   * Column choices: Auto fills the region; 1-4 are fixed.
   */
  public const COLUMNS = ['auto', '1', '2', '3', '4'];

  /**
   * Longest tile text.
   */
  public const LABEL_MAX = 80;

  /**
   * Defaults for a new block (v16 mockup look, no tiles yet).
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      // 1.2.0: '' (same as the level), '1'-'6' or 'hidden'.
      'heading_display' => '',
      'intro' => '',
      'columns' => 'auto',
      'trim_color' => QuickLinksColors::DEFAULT_TRIM,
      'tiles' => [],
      'browse_enabled' => TRUE,
      'browse_label' => 'Browse all',
      'browse_link' => '',
    ];
  }

  /**
   * The class of a heading style: '', visually-hidden or meckco-heading-N.
   */
  public static function headingClass(string $display): string {
    if ($display === Heading::HIDDEN) {
      return 'visually-hidden';
    }
    return preg_match('/^[1-6]$/', $display) ? 'meckco-heading-' . $display : '';
  }

  /**
   * Normalized data: known keys only, trimmed strings, valid choices.
   */
  public static function normalize(array $data): array {
    $d = $data + static::defaults();
    $str = static fn($v): string => is_scalar($v) ? trim((string) $v) : '';
    $level = $str($d['heading_level']);
    $display = $str($d['heading_display']);
    $columns = $str($d['columns']);
    $trim = $str($d['trim_color']);
    return [
      'heading' => $str($d['heading']),
      'heading_level' => preg_match('/^[1-6]$/', $level) ? $level : '2',
      'heading_display' => isset(Heading::displayOptions()[$display]) ? $display : '',
      'intro' => $str($d['intro']),
      'columns' => in_array($columns, self::COLUMNS, TRUE) ? $columns : 'auto',
      'trim_color' => $trim !== '' ? $trim : QuickLinksColors::DEFAULT_TRIM,
      'tiles' => static::cleanTiles(is_array($d['tiles']) ? $d['tiles'] : []),
      'browse_enabled' => (bool) $d['browse_enabled'],
      'browse_label' => $str($d['browse_label']),
      'browse_link' => $str($d['browse_link']),
    ];
  }

  /**
   * Tiles with text or a link, in order: label and link, plus icon and
   * icon_style when a tile has an icon (1.1.0).
   */
  public static function cleanTiles(array $tiles): array {
    $out = [];
    foreach ($tiles as $tile) {
      if (!is_array($tile)) {
        continue;
      }
      $label = trim((string) ($tile['label'] ?? ''));
      $link = trim((string) ($tile['link'] ?? ''));
      if ($label === '' && $link === '') {
        continue;
      }
      $clean = ['label' => $label, 'link' => $link];
      [$icon, $style] = static::cleanIcon($tile['icon'] ?? '', $tile['icon_style'] ?? '');
      if ($icon !== '') {
        $clean['icon'] = $icon;
        $clean['icon_style'] = $style;
      }
      $out[] = $clean;
    }
    return $out;
  }

  /**
   * A tile's optional Font Awesome icon (1.1.0): [name, style], or ['', ''].
   *
   * Takes the icon picker's value (['icon' => ..., 'style' => ...]) or a
   * saved name and style. Names look like "house" or "fa-house".
   */
  public static function cleanIcon($icon, $style = ''): array {
    if (is_array($icon)) {
      $style = (string) ($icon['style'] ?? $style);
      $icon = (string) ($icon['icon'] ?? '');
    }
    $icon = preg_replace('/^fa-/', '', strtolower(trim((string) $icon))) ?? '';
    if ($icon === '' || strlen($icon) > 60 || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $icon)) {
      return ['', ''];
    }
    $style = strtolower(trim((string) $style));
    if ($style === '' || strlen($style) > 40 || !preg_match('/^[a-z]+(-[a-z]+)*$/', $style)) {
      $style = 'solid';
    }
    return [$icon, $style];
  }

  /**
   * Problems with one tile: field => message (empty when it is fine).
   */
  public static function tileErrors(array $tile, int $n): array {
    $errors = [];
    $missing = LinkField::pairMissing($tile['label'], $tile['link']);
    if ($missing === 'text') {
      $errors['label'] = new TranslatableMarkup('Tile @n: add the tile text, or clear the link.', ['@n' => $n]);
    }
    elseif ($missing === 'link') {
      $errors['link'] = new TranslatableMarkup('Tile @n: add the link, or clear the tile text.', ['@n' => $n]);
    }
    elseif (LinkField::safe($tile['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Tile @n link: pick a page or paste a full web address starting with https://.', ['@n' => $n]);
    }
    if (mb_strlen($tile['label']) > self::LABEL_MAX) {
      $errors['label'] = new TranslatableMarkup('Tile @n: keep the text under @max characters.', [
        '@n' => $n,
        '@max' => self::LABEL_MAX,
      ]);
    }
    return $errors;
  }

  /**
   * Browse all button problems: field => message (only when it is on).
   */
  public static function browseErrors(array $data): array {
    if (!$data['browse_enabled']) {
      return [];
    }
    $errors = [];
    if ($data['browse_label'] === '') {
      $errors['browse_label'] = new TranslatableMarkup('Browse all button: add the button text, or turn the button off.');
    }
    if ($data['browse_link'] === '') {
      $errors['browse_link'] = new TranslatableMarkup('Browse all button: add the link, or turn the button off.');
    }
    elseif (LinkField::safe($data['browse_link']) === NULL) {
      $errors['browse_link'] = new TranslatableMarkup('Browse all button link: pick a page or paste a full web address starting with https://.');
    }
    return $errors;
  }

  /**
   * TRUE when the Browse all button is shown on the page.
   */
  public static function browseShown(array $data): bool {
    return $data['browse_enabled'] && $data['browse_label'] !== '' && LinkField::safe($data['browse_link']) !== NULL;
  }

}
