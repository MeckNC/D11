<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Inline SVG icons for the admin screens (1.4.1).
 *
 * Claro and Gin do not load Font Awesome, so the admin screens use these
 * instead of fa-* classes. Drawn for this module (no third-party artwork).
 * Every icon is decorative: aria-hidden="true", focusable="false", and the
 * text or accessible name beside it says what it means. Stroke and fill use
 * currentColor, so icons follow the text color. 1em (about 16px) square.
 */
final class Icon {

  /**
   * 24x24 path data. Stroke icons unless the name is listed in FILLED.
   */
  private const PATHS = [
    'pen' => '<path d="M15.5 4.5l4 4L8 20H4v-4L15.5 4.5z"/><path d="M13.5 6.5l4 4"/>',
    'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16.5 9.5"/>',
    'minus-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>',
    'info-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5v.5"/>',
    'alert-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6"/><path d="M12 16.5v.5"/>',
    'warning' => '<path d="M12 3.5L2.5 20h19L12 3.5z"/><path d="M12 10v4.5"/><path d="M12 17.5v.5"/>',
    'star' => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.8l-5.2 2.8 1-5.8-4.3-4.1 5.9-.8L12 3.5z"/>',
    'file-up' => '<path d="M14 3H6v18h12V7l-4-4z"/><path d="M14 3v4h4"/><path d="M12 18v-6M9.5 14.5L12 12l2.5 2.5"/>',
    'file-sheet' => '<path d="M14 3H6v18h12V7l-4-4z"/><path d="M14 3v4h4"/><path d="M9 11h6v6H9zM9 14h6M12 11v6"/>',
    'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
  ];

  /**
   * Font Awesome class to icon name, for the screens that used fa-* in 1.4.0.
   */
  public const FA = [
    'fa-pen' => 'pen',
    'fa-pen-to-square' => 'pen',
    'fa-trash-can' => 'trash',
    'fa-plus' => 'plus',
    'fa-circle-check' => 'check-circle',
    'fa-circle-minus' => 'minus-circle',
    'fa-circle-info' => 'info-circle',
    'fa-circle-exclamation' => 'alert-circle',
    'fa-triangle-exclamation' => 'warning',
    'fa-star' => 'star',
    'fa-file-arrow-up' => 'file-up',
    'fa-file-excel' => 'file-sheet',
    'fa-link' => 'link',
  ];

  /**
   * Allowed tags for a '#markup' string that holds icons: the admin list
   * (Xss::getAdminTagList()) plus the SVG tags used here.
   */
  public static function tags(): array {
    return array_merge(\Drupal\Component\Utility\Xss::getAdminTagList(), ['svg', 'path', 'circle']);
  }

  /**
   * The SVG markup for an icon (by name or by its old fa-* class).
   */
  public static function svg(string $name, string $class = ''): string {
    $name = self::FA[$name] ?? $name;
    $paths = self::PATHS[$name] ?? self::PATHS['info-circle'];
    return '<svg class="mbb-ic mbb-ic--' . $name . ($class !== '' ? ' ' . $class : '') . '" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
  }

}
