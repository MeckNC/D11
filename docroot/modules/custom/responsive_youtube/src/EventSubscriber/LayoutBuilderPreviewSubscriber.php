<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\EventSubscriber;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\responsive_youtube\Plugin\Block\YouTubeBlock;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows editors a captions warning on the Layout Builder preview.
 *
 * Only in the Layout Builder UI (never on the published page), and only for
 * videos whose captions the editor has not confirmed. Layout Builder is
 * optional: the event name is a string, and the event class is only
 * loaded when Layout Builder dispatches it.
 */
class LayoutBuilderPreviewSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // \Drupal\layout_builder\LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY,
    // after core's BlockComponentRenderArray (priority 100).
    return ['section_component.build.render_array' => ['onBuildRender', 50]];
  }

  /**
   * Adds the warning above unconfirmed videos in the preview.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    if (!$event->inPreview()) {
      return;
    }
    $plugin = $event->getPlugin();
    if (!$plugin instanceof YouTubeBlock || $plugin->captionsVerified()) {
      return;
    }
    $build = $event->getBuild();
    if (empty($build['content'])) {
      return;
    }
    $build['content'] = [
      'responsive_youtube_warning' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#attributes' => ['class' => ['ryt-editor-warning']],
        '#value' => $this->t('Editor note: captions for this video are not confirmed as accurate (WCAG 1.2.2). Visitors do not see this note.'),
        '#attached' => ['library' => ['responsive_youtube/admin']],
        '#weight' => -100,
      ],
      'video' => $build['content'],
    ];
    $event->setBuild($build);
  }

}
