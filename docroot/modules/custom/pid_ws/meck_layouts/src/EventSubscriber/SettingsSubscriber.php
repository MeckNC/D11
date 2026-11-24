<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\EventSubscriber;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\meck_layouts\EditorialSwitch;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Applies meck_layouts.settings:editorial_workflow when it is saved.
 *
 * Not during a config import: there the workflow and form displays come
 * from the sync folder themselves.
 */
final class SettingsSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [ConfigEvents::SAVE => 'onSave'];
  }

  /**
   * Reacts to the setting changing.
   */
  public function onSave(ConfigCrudEvent $event): void {
    $config = $event->getConfig();
    if ($config->getName() !== 'meck_layouts.settings' || !$event->isChanged('editorial_workflow') || \Drupal::isConfigSyncing()) {
      return;
    }
    EditorialSwitch::apply((bool) $config->get('editorial_workflow'));
  }

}
