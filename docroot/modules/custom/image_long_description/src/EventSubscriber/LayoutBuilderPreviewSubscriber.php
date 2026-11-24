<?php

declare(strict_types=1);

namespace Drupal\image_long_description\EventSubscriber;

use Drupal\image_long_description\Plugin\Block\ImageLongDescriptionBlock;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows editor notes on the Layout Builder preview only.
 *
 * Layout Builder is optional: the event name is a string and the event class
 * is only loaded when Layout Builder dispatches it.
 */
class LayoutBuilderPreviewSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return ['section_component.build.render_array' => ['onBuildRender', 50]];
  }

  /**
   * Adds the notes above the block in the preview.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    if (!$event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin instanceof ImageLongDescriptionBlock) {
      return;
    }
    $notes = $plugin->editorNotes();
    $build = $event->getBuild();
    if (!$notes || empty($build['content'])) {
      return;
    }
    $wrapped = ['#attached' => ['library' => ['image_long_description/builder']]];
    foreach ($notes as $i => $note) {
      $wrapped['note_' . $i] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['mk-editor-warning']],
        '#value' => $note,
        '#weight' => -100 + $i,
      ];
    }
    $wrapped['block'] = $build['content'];
    $build['content'] = $wrapped;
    $event->setBuild($build);
  }

}
