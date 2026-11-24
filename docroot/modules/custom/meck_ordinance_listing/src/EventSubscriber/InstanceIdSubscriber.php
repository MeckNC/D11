<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance_listing\EventSubscriber;

use Drupal\meck_ordinance_listing\Plugin\Block\OrdinanceListingBlock;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Gives each Layout Builder placement its own HTML ids (1.0.13, 1.0.14).
 *
 * Runs before Layout Builder builds the block (core's subscriber is at
 * priority 100) and hands the component UUID to the block. The event name
 * is a string so the module still loads when Layout Builder is off.
 *
 * 1.0.14: never fatals if the loaded block class has no setInstanceId()
 * (stale web PHP opcache of an older class). The UUID is also written to
 * the runtime block configuration key instance_id, which build() reads.
 */
final class InstanceIdSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return ['section_component.build.render_array' => ['onBuildRender', 150]];
  }

  /**
   * Passes a per-placement id to a listing block without fatalling (1.0.14).
   *
   * Writes instance_id into the runtime block configuration (not saved)
   * and calls setInstanceId() only when that method exists on the loaded
   * class.
   *
   * @param object $plugin
   *   The block plugin.
   * @param string $instance_id
   *   The Layout Builder component UUID or the block config entity id.
   */
  public static function apply(object $plugin, string $instance_id): void {
    if (method_exists($plugin, 'setConfigurationValue')) {
      $plugin->setConfigurationValue('instance_id', $instance_id);
    }
    elseif (method_exists($plugin, 'getConfiguration') && method_exists($plugin, 'setConfiguration')) {
      $configuration = $plugin->getConfiguration();
      $configuration['instance_id'] = $instance_id;
      $plugin->setConfiguration($configuration);
    }
    if (method_exists($plugin, 'setInstanceId')) {
      $plugin->setInstanceId($instance_id);
    }
  }

  /**
   * Passes the component UUID to an Ordinance listing block.
   *
   * @param object $event
   *   The Layout Builder SectionComponentBuildRenderArrayEvent.
   */
  public function onBuildRender(object $event): void {
    if (!method_exists($event, 'getPlugin') || !method_exists($event, 'getComponent')) {
      return;
    }
    $plugin = $event->getPlugin();
    if ($plugin instanceof OrdinanceListingBlock) {
      self::apply($plugin, (string) $event->getComponent()->getUuid());
    }
  }

}
