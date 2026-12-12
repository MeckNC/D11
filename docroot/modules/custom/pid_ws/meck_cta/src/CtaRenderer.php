<?php

declare(strict_types=1);

namespace Drupal\meck_cta;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Render\Markup;
use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\GridColumns;
use Drupal\meck_component_base\LinkField;

/**
 * Builds the CTA render array from normalized block data.
 */
final class CtaRenderer {

  /**
   * The render array (empty when no card can be shown).
   *
   * @param array $data
   *   CtaData::normalize() output.
   * @param string $seed
   *   Seed for the element id (stable per block).
   */
  public static function build(array $data, string $seed): array {
    $cacheability = new CacheableMetadata();
    if (class_exists(Palette::class)) {
      $cacheability->addCacheTags(Palette::TAGS);
    }
    $id = Html::getId('meck-cta-' . substr(hash('sha256', $seed), 0, 8));
    $props = static::props($data, $id);
    if ($props['cards'] === []) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $build = [
      '#type' => 'component',
      '#component' => 'meck_cta:cta',
      '#props' => $props,
    ];
    if ($props['has_icons']) {
      $build['#attached']['library'][] = 'meck_fontawesome/webfont';
    }
    if ($props['heading_class'] !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    // 1.1.1: the card buttons are Meck Buttons.
    $build['#attached']['library'][] = 'meck_buttons/buttons';
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Component props.
   */
  public static function props(array $data, string $id): array {
    $cards = [];
    foreach ($data['cards'] as $card) {
      $href = LinkField::safe($card['link']);
      if ($href === NULL || $card['heading'] === '' || $card['button_text'] === '') {
        continue;
      }
      $card = CtaColors::withFallbacks($card);
      $link = LinkField::attributes($href);
      $icon = FontAwesome::isValidName($card['icon']) ? FontAwesome::markup($card['icon'], $card['icon_style']) : '';
      $cards[] = [
        'heading' => $card['heading'],
        'text' => $card['text'],
        'button' => $card['button_text'],
        'href' => static::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
        'icon' => $icon !== '' ? Markup::create($icon) : '',
        'style' => static::style(CtaColors::resolve($card)),
      ];
    }
    return [
      'id' => $id,
      // 1.2.1 (#988): no lone card on the last row (3 cards in 2 columns
      // make one row of 3).
      'columns' => GridColumns::balanced((int) $data['columns'], count($cards), 3),
      'heading_level' => 'h' . $data['heading_level'],
      'heading_class' => ($data['heading_display'] ?? '') !== '' ? 'meckco-heading-' . $data['heading_display'] : '',
      'cards' => $cards,
      'has_icons' => (bool) array_filter(array_map('strval', array_column($cards, 'icon'))),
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
   * The card's inline style: --mcta-* palette variables.
   */
  public static function style(array $c): string {
    $vars = [
      '--mcta-bg' => $c['bg']['css'],
      '--mcta-text' => $c['bg']['text'] ? CtaColors::textCss($c['bg']['text']) : NULL,
      '--mcta-trim' => $c['trim']['css'],
      '--mcta-btn' => $c['button']['css'],
      '--mcta-btn-text' => $c['button']['text'] ? CtaColors::textCss($c['button']['text']) : NULL,
      '--mcta-btn-edge' => $c['button_edge'],
      '--mcta-badge' => $c['badge'],
      '--mcta-badge-glyph' => $c['badge_glyph'],
      '--mcta-edge' => $c['edge'],
    ];
    $out = [];
    foreach ($vars as $name => $value) {
      if ($value !== NULL) {
        $out[] = $name . ': ' . $value;
      }
    }
    return implode('; ', $out);
  }

}
