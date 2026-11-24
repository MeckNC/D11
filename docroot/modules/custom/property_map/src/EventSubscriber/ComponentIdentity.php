<?php

namespace Drupal\property_map\EventSubscriber;

use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\property_map\Plugin\Block\PropertyMapBlock;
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
    if ($plugin instanceof PropertyMapBlock) {
      $plugin->runtimeId = 'component-' . $event->getComponent()->getUuid();
    }
  }

}
