<?php

declare(strict_types=1);

namespace Drupal\meck_quick_links;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Markup;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\GridColumns;
use Drupal\meck_component_base\LinkField;

/**
 * Builds the Quick links render array from normalized block data.
 */
final class QuickLinksRenderer {

  /**
   * The render array ([] when there is nothing to show).
   *
   * @param array $data
   *   QuickLinksData::normalize() output.
   * @param string $seed
   *   Seed for the element id (stable per block).
   */
  public static function build(array $data, string $seed): array {
    $id = Html::getId('meck-quick-links-' . substr(hash('sha256', $seed), 0, 8));
    $props = static::props($data, $id);
    $cacheability = new CacheableMetadata();
    if (class_exists(Palette::class)) {
      $cacheability->addCacheTags(Palette::TAGS);
    }
    if ($props['tiles'] === [] && $props['heading'] === '' && $props['browse'] === NULL) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $build = [
      '#type' => 'component',
      '#component' => 'meck_quick_links:quick-links',
      '#props' => $props,
      // 1.0.2: "Browse all" is a Meck Button.
      '#attached' => ['library' => ['meck_buttons/buttons']],
    ];
    // 1.2.0: the shared heading style fallback, only when a style is set.
    if ($props['heading_class'] !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    // 1.1.0: the Font Awesome webfont when a tile has an icon.
    foreach ($props['tiles'] as $tile) {
      if ($tile['icon'] !== NULL) {
        $build['#attached']['library'][] = 'meck_fontawesome/webfont';
        break;
      }
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Component props.
   */
  public static function props(array $data, string $id): array {
    $tiles = [];
    foreach ($data['tiles'] as $tile) {
      $href = LinkField::safe($tile['link']);
      if ($href === NULL || $tile['label'] === '') {
        continue;
      }
      $link = LinkField::attributes($href);
      $tiles[] = [
        'icon' => static::icon($tile),
        'label' => $tile['label'],
        'href' => static::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    $browse = NULL;
    if (QuickLinksData::browseShown($data)) {
      $href = (string) LinkField::safe($data['browse_link']);
      $link = LinkField::attributes($href);
      $browse = [
        'label' => $data['browse_label'],
        'href' => static::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    return [
      'id' => $id,
      'heading' => $data['heading'],
      'heading_level' => 'h' . $data['heading_level'],
      'heading_class' => QuickLinksData::headingClass($data['heading_display'] ?? ''),
      'intro' => $data['intro'],
      // 1.3.1 (#988): no lone tile on the last row (7 tiles as 4 + 3).
      'columns' => static::columns((string) $data['columns'], count($tiles)),
      'style' => static::style($data),
      'tiles' => $tiles,
      'browse' => $browse,
    ];
  }

  /**
   * The tiles-per-row value, balanced for the number of tiles.
   */
  public static function columns(string $columns, int $count): string {
    if ($columns === 'auto') {
      $balanced = GridColumns::balanced(3, $count);
      return $balanced === 3 ? 'auto' : (string) $balanced;
    }
    if (!ctype_digit($columns)) {
      return $columns;
    }
    return (string) GridColumns::balanced((int) $columns, $count);
  }

  /**
   * A tile's icon markup (1.1.0), or NULL for no icon. The icon is
   * decorative (aria-hidden); meck_fontawesome draws it.
   */
  public static function icon(array $tile): ?Markup {
    $icon = (string) ($tile['icon'] ?? '');
    if ($icon === '' || !\Drupal::hasContainer() || !\Drupal::moduleHandler()->moduleExists('meck_fontawesome')) {
      return NULL;
    }
    $markup = \Drupal\meck_fontawesome\Icon::markup($icon, (string) ($tile['icon_style'] ?? 'solid'));
    return $markup === '' ? NULL : Markup::create($markup);
  }

  /**
   * A site path as a URL with the base path; full addresses unchanged.
   */
  public static function href(string $value): string {
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      return rtrim(base_path(), '/') . $value;
    }
    return $value;
  }

  /**
   * Inline style: the trim color, only when it is not the default teal.
   */
  public static function style(array $data): string {
    $trim = QuickLinksColors::trim($data['trim_color']);
    if ($trim['ref'] === QuickLinksColors::DEFAULT_TRIM) {
      return '';
    }
    return '--mql-trim: ' . $trim['css'];
  }

}
