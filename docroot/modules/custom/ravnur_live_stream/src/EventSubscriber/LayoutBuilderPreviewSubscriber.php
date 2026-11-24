<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\EventSubscriber;

use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\ravnur_live_stream\Plugin\Block\LiveStreamBlock;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows editors caption warnings on the Layout Builder preview.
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
   * Adds the notes above the card in the preview.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    if (!$event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin instanceof LiveStreamBlock) {
      return;
    }
    $notes = $plugin->editorNotes();
    $build = $event->getBuild();
    if (!$notes || empty($build['content'])) {
      return;
    }
    $wrapped = ['#attached' => ['library' => ['ravnur_live_stream/admin']]];
    foreach ($notes as $i => $note) {
      $wrapped['note_' . $i] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['rls-editor-warning']],
        '#value' => $note,
        '#weight' => -100 + $i,
      ];
    }
    $wrapped['stream'] = $build['content'];
    $build['content'] = $wrapped;
    $event->setBuild($build);
  }

}
