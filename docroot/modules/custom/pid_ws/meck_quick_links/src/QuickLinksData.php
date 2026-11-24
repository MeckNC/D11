<?php

declare(strict_types=1);

namespace Drupal\meck_quick_links;

use Drupal\Core\StringTranslation\TranslatableMarkup;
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
   * Normalized data: known keys only, trimmed strings, valid choices.
   */
  public static function normalize(array $data): array {
    $d = $data + static::defaults();
    $str = static fn($v): string => is_scalar($v) ? trim((string) $v) : '';
    $level = $str($d['heading_level']);
    $columns = $str($d['columns']);
    $trim = $str($d['trim_color']);
    return [
      'heading' => $str($d['heading']),
      'heading_level' => preg_match('/^[1-6]$/', $level) ? $level : '2',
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
   * Tiles with text or a link, in order: [label, link] only.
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
      $out[] = ['label' => $label, 'link' => $link];
    }
    return $out;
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
