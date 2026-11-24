<?php

declare(strict_types=1);

namespace Drupal\meck_lb_hide\EventSubscriber;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\layout_builder\LayoutBuilderEvents;
use Drupal\meck_lb_hide\HideSetting;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Omits hidden blocks for visitors and marks them in the editor preview.
 */
final class HiddenComponentSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run after layout_builder's block renderer (priority 100) so the block
    // exists to wrap, then replace that build when the block is hidden.
    return [
      LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY => ['onBuildRender', -100],
    ];
  }

  /**
   * Applies the hide flag to the component build.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    if (!HideSetting::isHidden($event->getComponent())) {
      return;
    }
    // 1.0.1: vary by route; the editor and visitor builds never share a
    // render cache entry.
    $event->getCacheableMetadata()->addCacheContexts(['route']);
    $event->setBuild(HideSetting::alterBuild(
      $event->getBuild(),
      $event->inPreview(),
      (string) $this->t('Hidden'),
      (string) $this->t(': visitors do not see this component'),
    ));
  }

}
