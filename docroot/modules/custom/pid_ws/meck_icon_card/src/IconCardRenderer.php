<?php

declare(strict_types=1);

namespace Drupal\meck_icon_card;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\GridColumns;
use Drupal\meck_component_base\LinkField;

/**
 * Builds the Icon card render array from normalized block data.
 */
final class IconCardRenderer {

  /**
   * The render array.
   *
   * @param array $data
   *   IconCardData::normalize() output. The optional heading_display and
   *   card_display keys (heading styles, default '') are read here too, so
   *   callers that add them after normalize() (Department listing) work.
   * @param string $seed
   *   Seed for the element id (stable per block).
   */
  public static function build(array $data, string $seed): array {
    $cacheability = new CacheableMetadata();
    $id = Html::getId('meck-icon-card-' . substr(hash('sha256', $seed), 0, 8));
    $fa = FontAwesome::available();
    $build = [
      '#type' => 'component',
      '#component' => 'meck_icon_card:icon-card',
      '#props' => static::props($data, $id, $fa),
    ];
    if ($fa) {
      $build['#attached']['library'][] = 'meck_fontawesome/webfont';
    }
    // 1.4.0: the shared heading style fallback, only when a style is set.
    if ($build['#props']['heading_class'] !== '' || $build['#props']['card_class'] !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    if (class_exists('\\Drupal\\meck_colors\\Palette')) {
      $cacheability->addCacheTags(Palette::TAGS);
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * A link for the template: href, attributes (new tab) and hidden suffix.
   */
  public static function link(string $value): ?array {
    $safe = LinkField::safe($value);
    if ($safe === NULL) {
      return NULL;
    }
    $attrs = LinkField::attributes($safe);
    return [
      'href' => static::href($safe),
      'attributes' => $attrs['attributes'],
      'suffix' => $attrs['suffix'],
    ];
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
   * Component props.
   */
  public static function props(array $data, string $id, bool $fa): array {
    $cards = [];
    foreach ($data['cards'] as $i => $card) {
      $link = static::link($card['link']);
      if ($link === NULL || $card['title'] === '') {
        continue;
      }
      $ref = $card['color'];
      $hex = IconCardColors::hex($ref);
      if ($hex === NULL || !IconCardColors::passes($hex)) {
        // A color that no longer passes (palette changed): mockup default.
        $ref = IconCardColors::defaultFor($i);
      }
      $cards[] = [
        'title' => $card['title'],
        'description' => $card['description'],
        'icon' => FontAwesome::isValidName($card['icon']) && ($icon = FontAwesome::markup($card['icon'], $card['icon_style'])) !== '' ? Markup::create($icon) : '',
        'link' => $link,
        'style' => '--mic-c: ' . IconCardColors::css($ref),
      ];
    }
    $also = [];
    foreach ($data['also_links'] as $row) {
      $link = $row['text'] !== '' ? static::link($row['link']) : NULL;
      if ($link) {
        $also[] = ['text' => $row['text']] + $link;
      }
    }
    $all = NULL;
    if (!empty($data['show_all']) && $data['all_text'] !== '' && $data['all_link'] !== '') {
      $link = static::link($data['all_link']);
      if ($link) {
        $all = ['text' => $data['all_text']] + $link;
      }
    }
    return [
      'id' => $id,
      'heading' => $data['heading'],
      'heading_level' => 'h' . $data['heading_level'],
      'card_level' => 'h' . IconCardData::cardLevel($data),
      'heading_class' => IconCardData::displayClass(IconCardData::display($data['heading_display'] ?? '')),
      'card_class' => IconCardData::displayClass(IconCardData::display($data['card_display'] ?? '', FALSE)),
      'intro' => $data['intro'],
      'all' => $all,
      // 1.4.1 (#988): no lone card on the last row. Auto (3 per row on
      // desktop) and a set count both step to a count that leaves none
      // (31 cards as 4 per row).
      'columns' => static::columns((string) $data['columns'], count($cards)),
      'cards' => $cards,
      'also_label' => $data['also_label'] !== '' ? $data['also_label'] : 'Also popular:',
      'also' => $also,
      'fa' => $fa,
      'style' => static::style(),
    ];
  }

  /**
   * The cards-per-row class value, balanced for the number of cards.
   */
  public static function columns(string $columns, int $count): string {
    if ($columns === 'auto') {
      $balanced = GridColumns::balanced(3, $count);
      return $balanced === 3 ? 'auto' : (string) $balanced;
    }
    if (!ctype_digit($columns)) {
      return $columns;
    }
    return (string) GridColumns::balanced((int) $columns, $count, 6);
  }

  /**
   * Fixed palette colors as CSS variables.
   *
   * The stylesheet has the same literal fallbacks; this keeps them on the
   * live palette tokens.
   */
  public static function style(): string {
    $out = [];
    foreach (IconCardColors::FIXED as $key => $ref) {
      $css = IconCardColors::css($ref);
      if ($css !== NULL) {
        $out[] = '--mic-' . $key . ': ' . $css;
      }
    }
    return implode('; ', $out);
  }

}
