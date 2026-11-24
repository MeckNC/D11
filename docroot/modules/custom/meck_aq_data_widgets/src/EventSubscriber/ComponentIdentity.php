<?php

namespace Drupal\meck_aq_data_widgets\EventSubscriber;

use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\meck_aq_data_widgets\Plugin\Block\AqBlockBase;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Supplies only runtime identity, never a host entity ID in reusable config.
 */
final class ComponentIdentity implements EventSubscriberInterface {

  /**
   * Subscribes before the core Layout Builder block renderer.
   */
  public static function getSubscribedEvents(): array {
    return ['section_component.build.render_array' => [
      'identify',
      200,
    ]];
  }

  /**
   * Uses the current component UUID as a transient rendering identity.
   */
  public function identify(SectionComponentBuildRenderArrayEvent $event): void {
    $plugin = $event->getPlugin();
    if ($plugin instanceof AqBlockBase) {
      $plugin->runtimeId = 'component-' . $event->getComponent()->getUuid();
    }
  }

}
