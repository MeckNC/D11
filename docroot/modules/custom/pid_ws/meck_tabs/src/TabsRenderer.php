<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\LinkField;

/**
 * Builds the Meck Tabbed render array.
 */
final class TabsRenderer {

  /**
   * The query argument that opens a tab (?tab=<link name>).
   */
  public const QUERY = 'tab';

  /**
   * A stable HTML id base for one block's data.
   */
  public static function id(array $data): string {
    $slugs = array_column($data['tabs'], 'slug');
    return 'meck-tabs-' . substr(hash('sha256', $data['heading'] . '|' . implode(',', $slugs)), 0, 8);
  }

  /**
   * A link for an <a href>: /paths get the base path and the URL alias.
   */
  public static function href(string $value): string {
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      try {
        return Url::fromUserInput($value)->toString();
      }
      catch (\InvalidArgumentException $e) {
        return rtrim(base_path(), '/') . $value;
      }
    }
    return $value;
  }

  /**
   * The render array.
   *
   * @param array $data
   *   Normalized data (TabsData::normalize()).
   * @param \Drupal\meck_tabs\TabsContent $content
   *   The content service.
   * @param string|null $requested
   *   The ?tab= value of this request, or NULL.
   */
  public static function build(array $data, TabsContent $content, ?string $requested): array {
    $cache = new CacheableMetadata();
    $cache->addCacheContexts(['url.query_args:' . self::QUERY]);
    $cache->addCacheTags(Palette::TAGS);
    if (count($data['tabs']) < TabsData::MIN_TABS) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    $id = static::id($data);
    $open = TabsData::openSlug($data, $requested);
    $tabs = [];
    // 1.3.5: a tab's content sits under the tabs heading, so its headings
    // start one level below it (at the set level when the heading is empty).
    $level = (int) $data['heading_level'];
    $base = min(6, trim((string) $data['heading']) !== '' ? $level + 1 : $level);
    foreach ($data['tabs'] as $tab) {
      $items = [];
      // 1.5.0: the tab's own News or Events listing comes first.
      $listing = $content->buildListing($tab['listing'] ?? [], $id . '-' . $tab['slug'], $cache, $base);
      if ($listing) {
        $items[] = $listing;
      }
      foreach ($tab['items'] as $ref) {
        $item = $content->build($ref, $cache, $base);
        if ($item) {
          $items[] = $item;
        }
      }
      // The tab's own color overrides the accent for this tab only.
      $tab_css = TabsColors::tabCss($tab['color']);
      $tabs[] = static::tabMetadata($tab, $id, $open, $tab_css !== NULL ? '--mt-accent: ' . $tab_css : '') + [
        'items' => $items,
      ];
    }
    $build = [
      '#theme' => 'meck_tabs',
      '#id' => $id,
      '#heading' => $data['heading'],
      '#heading_level' => 'h' . $data['heading_level'],
      '#heading_display' => $data['heading_display'],
      '#intro' => $data['intro'],
      '#phone_mode' => $data['phone_mode'],
      '#style' => static::style($data),
      '#tabs' => $tabs,
      '#attached' => ['library' => array_merge(['meck_tabs/tabs'], array_filter(array_map('strval', array_column($tabs, 'icon'))) ? ['meck_fontawesome/webfont'] : [])],
    ];
    // 1.4.0: the shared heading style fallback, only when a style is set.
    if ($data['heading_display'] !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Builds the shared tab metadata from normalized tab data.
   */
  public static function tabMetadata(array $tab, string $id, string $open, string $accent_style): array {
    $view_all = NULL;
    $safe = LinkField::safe($tab['view_all_link']);
    if ($safe !== NULL) {
      $text = $tab['view_all_text'] !== '' ? $tab['view_all_text'] : (string) new TranslatableMarkup('View all');
      $link = LinkField::attributes($safe);
      // Add the tab name for screen readers unless the text already names it.
      $view_all = [
        'text' => $text,
        'context' => stripos($text, $tab['label']) === FALSE ? $tab['label'] : '',
        'href' => static::href($safe),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    $icon = TabsIcons::markup($tab['icon'], $tab['icon_style']);
    return [
      'accent_style' => $accent_style,
      'slug' => $tab['slug'],
      'label' => $tab['label'],
      'icon' => $icon !== '' ? Markup::create($icon) : '',
      'intro' => $tab['intro'],
      'view_all' => $view_all,
      'selected' => $tab['slug'] === $open,
      'tab_id' => $id . '-tab-' . $tab['slug'],
      'panel_id' => $id . '-panel-' . $tab['slug'],
      'href' => '?' . self::QUERY . '=' . rawurlencode($tab['slug']) . '#' . $id,
    ];
  }

  /**
   * The inline style: only colors that differ from the stylesheet defaults.
   *
   * 1.2.0: --mt-head (section heading) and --mt-accent (selected underline,
   * View all link, focus ring). The 1.0.0 selected fill and
   * underline variables are no longer drawn.
   */
  public static function style(array $data): string {
    $c = TabsColors::resolve($data);
    $d = TabsColors::resolve(TabsColors::DEFAULTS);
    $vars = [];
    if ($c['head']['css'] !== $d['head']['css']) {
      $vars['--mt-head'] = $c['head']['css'];
      // 1.3.6: the theme's Typography heading rule (meck_uswds 1.0.80)
      // reads a picked heading color from --meck-heading-color.
      $vars['--meck-heading-color'] = $c['head']['css'];
    }
    if ($c['accent']['ref'] !== $d['accent']['ref']) {
      $vars['--mt-accent'] = $c['accent']['css'];
    }
    $out = [];
    foreach ($vars as $k => $v) {
      if ($v !== NULL) {
        $out[] = $k . ': ' . $v;
      }
    }
    return implode('; ', $out);
  }

}
