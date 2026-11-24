<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\EventSubscriber;

use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\layout_builder\LayoutBuilderEvents;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_layouts\BlockStyle;
use Drupal\meck_layouts\SectionSettings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Prints a placement's padding and background on the block root.
 *
 * Runs after core and Layout Builder Plus have built the block (priority
 * 100), on the public page and in the editor preview. A placement with all
 * defaults is left untouched. A background that left the palette or can no
 * longer be read on is dropped (no background rather than unreadable text).
 */
final class BlockStyleSubscriber implements EventSubscriberInterface {

  public static function getSubscribedEvents(): array {
    return [LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY => ['onBuildRender', 50]];
  }

  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    $saved = $event->getComponent()->get(BlockStyle::KEY);
    $build = $event->getBuild();
    if (!is_array($saved) || $build === []) {
      return;
    }
    $s = BlockStyle::normalize($saved);
    $bg_css = $bg_hex = NULL;
    if ($s['bg_color'] !== '') {
      $bg_css = ComponentColors::cssValue($s['bg_color']);
      $bg_hex = ComponentColors::hex($s['bg_color']);
      if ($bg_css === NULL || $bg_hex === NULL || SectionSettings::textOn($bg_hex) === NULL) {
        $s['bg_color'] = '';
      }
    }
    $classes = BlockStyle::classes($s);
    if (!$classes) {
      return;
    }
    $build['#attributes']['class'] = array_merge((array) ($build['#attributes']['class'] ?? []), $classes);
    $style = BlockStyle::style($s, $bg_css, $bg_hex);
    if ($style !== '') {
      $existing = trim((string) (is_array($build['#attributes']['style'] ?? NULL) ? implode('; ', $build['#attributes']['style']) : ($build['#attributes']['style'] ?? '')), " ;");
      $build['#attributes']['style'] = ($existing !== '' ? $existing . '; ' : '') . $style;
    }
    $build['#attached']['library'][] = 'meck_layouts/sections';
    $build['#cache']['tags'][] = 'meck_colors_tokens';
    $event->setBuild($build);
  }

}
