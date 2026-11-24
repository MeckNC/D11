<?php

declare(strict_types=1);

namespace Drupal\meck_events_listing\EventSubscriber;

use Drupal\meck_events_listing\Plugin\Block\MeckEventsListingBlock;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Gives each Layout Builder placement its own HTML id seed.
 *
 * Same pattern as meck_ordinance_listing: two listings with the same
 * settings on one page never share ids (WCAG 1.3.1, 4.1.2).
 */
final class InstanceIdSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Before Layout Builder's own subscriber (priority 100) builds the block.
    return ['section_component.build.render_array' => ['onBuildRender', 150]];
  }

  /**
   * Sets the component UUID on our block plugin.
   */
  public function onBuildRender(object $event): void {
    if (!method_exists($event, 'getPlugin') || !method_exists($event, 'getComponent')) {
      return;
    }
    $plugin = $event->getPlugin();
    if ($plugin instanceof MeckEventsListingBlock) {
      $plugin->setInstanceId((string) $event->getComponent()->getUuid());
    }
  }

}
