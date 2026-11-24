<?php

declare(strict_types=1);

namespace Drupal\data_stat_cards\EventSubscriber;

use Drupal\data_stat_cards\Plugin\Block\StatCardsBlock;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows editors heading and spoken-value notes on the Layout Builder preview.
 *
 * Only in the Layout Builder UI, never on the published page. Layout Builder
 * is optional: the event name is a string and the event class is only loaded
 * when Layout Builder dispatches it.
 */
class LayoutBuilderPreviewSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY, after core's
    // BlockComponentRenderArray (priority 100).
    return ['section_component.build.render_array' => ['onBuildRender', 50]];
  }

  /**
   * Adds the notes above the cards in the preview.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    if (!$event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin instanceof StatCardsBlock) {
      return;
    }
    $notes = $plugin->editorNotes();
    $build = $event->getBuild();
    if (!$notes || empty($build['content'])) {
      return;
    }
    $wrapped = ['#attached' => ['library' => ['data_stat_cards/builder']]];
    foreach ($notes as $i => $note) {
      $wrapped['note_' . $i] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['dsc-editor-warning']],
        '#value' => $note,
        '#weight' => -100 + $i,
      ];
    }
    $wrapped['cards'] = $build['content'];
    $build['content'] = $wrapped;
    $event->setBuild($build);
  }

}
