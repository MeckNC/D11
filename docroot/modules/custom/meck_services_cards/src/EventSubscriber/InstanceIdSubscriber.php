<?php

declare(strict_types=1);

namespace Drupal\meck_services_cards\EventSubscriber;

use Drupal\meck_services_cards\Plugin\Block\MeckServicesCardsBlock;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Gives each Layout Builder placement its own HTML id seed.
 */
final class InstanceIdSubscriber implements EventSubscriberInterface {

  public static function getSubscribedEvents(): array {
    return ['section_component.build.render_array' => ['onBuildRender', 150]];
  }

  public function onBuildRender(object $event): void {
    if (!method_exists($event, 'getPlugin') || !method_exists($event, 'getComponent')) {
      return;
    }
    $plugin = $event->getPlugin();
    if ($plugin instanceof MeckServicesCardsBlock) {
      $plugin->setInstanceId((string) $event->getComponent()->getUuid());
    }
  }

}
