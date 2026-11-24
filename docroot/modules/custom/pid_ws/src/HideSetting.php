<?php

declare(strict_types=1);

namespace Drupal\meck_lb_hide;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\layout_builder\SectionComponent;

/**
 * Reads and writes the per-block hide flag.
 *
 * Drupal 10.6 stores extra per-block data on the component "additional"
 * array (there is no third-party-settings API on SectionComponent). This
 * class keeps that value in additional.third_party_settings, the same shape
 * sections use, so the flag travels with the block placement.
 */
final class HideSetting {

  public const PROVIDER = 'meck_lb_hide';

  public const KEY = 'hidden';

  /**
   * Whether visitors should not see this block.
   */
  public static function isHidden(SectionComponent $component): bool {
    $settings = $component->get('third_party_settings');
    if (!is_array($settings)) {
      return FALSE;
    }
    $value = $settings[self::PROVIDER][self::KEY] ?? 0;
    return $value === 1 || $value === '1' || $value === TRUE;
  }

  /**
   * Stores the yes/no flag (1 or 0) without dropping other modules' data.
   */
  public static function setHidden(SectionComponent $component, bool $hidden): void {
    $settings = $component->get('third_party_settings');
    if (!is_array($settings)) {
      $settings = [];
    }
    if (!isset($settings[self::PROVIDER]) || !is_array($settings[self::PROVIDER])) {
      $settings[self::PROVIDER] = [];
    }
    $settings[self::PROVIDER][self::KEY] = $hidden ? 1 : 0;
    $component->set('third_party_settings', $settings);
  }

  /**
   * Returns the visitor or editor build for a hidden component.
   *
   * Visitors get no markup. In the Layout Builder editor the block keeps its
   * own block build (1.0.1): Layout Builder puts the Configure / Move /
   * Remove pencil (#contextual_links) and data-layout-block-uuid on the top
   * of the component build, and only a themed block prints the pencil. 1.0.0
   * wrapped the block in a container, so the pencil was lost. Now the block
   * gets the preview class and the "Hidden" label goes inside it, before the
   * content. Both builds vary by route, so the editor preview and the visitor
   * page are never served from each other's render cache.
   *
   * @param array $build
   *   The build produced by earlier subscribers.
   * @param bool $in_preview
   *   TRUE in the Layout Builder editor.
   * @param string $badge
   *   The editor badge label.
   * @param string $badge_hint
   *   Extra words for screen readers after the badge (visually hidden).
   *
   * @return array
   *   A build with no markup for visitors, or the hidden preview.
   */
  public static function alterBuild(array $build, bool $in_preview, string $badge = 'Hidden', string $badge_hint = ''): array {
    $cacheability = CacheableMetadata::createFromRenderArray($build)->addCacheContexts(['route']);
    if (!$in_preview) {
      $out = [];
      $cacheability->applyTo($out);
      return $out;
    }
    $label = [
      '#type' => 'html_tag',
      '#tag' => 'span',
      '#value' => Html::escape($badge),
      '#attributes' => ['class' => ['meck-lb-hide-preview__badge']],
    ];
    if ($badge_hint !== '') {
      $label['#value'] .= '<span class="visually-hidden">' . Html::escape($badge_hint) . '</span>';
    }
    if (isset($build['#theme'])) {
      // The block itself: keep its wrapper, attributes and pencil.
      $build['#attributes']['class'][] = 'meck-lb-hide-preview';
      $build['#attached']['library'][] = 'meck_lb_hide/preview';
      $content = $build['content'] ?? [];
      $build['content'] = [
        'meck_lb_hide_badge' => $label,
        'meck_lb_hide_content' => [
          '#type' => 'container',
          '#attributes' => ['class' => ['meck-lb-hide-preview__content']],
          'content' => $content,
        ],
      ];
      $cacheability->applyTo($build);
      return $build;
    }
    // Not a themed block (an empty build): the 1.0.0 wrapper.
    $out = [
      '#type' => 'container',
      '#attributes' => ['class' => ['meck-lb-hide-preview']],
      '#attached' => ['library' => ['meck_lb_hide/preview']],
      'badge' => $label,
      'content' => $build,
    ];
    $cacheability->applyTo($out);
    return $out;
  }

}
