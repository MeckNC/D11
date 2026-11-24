<?php

declare(strict_types=1);

namespace Drupal\meck_typography\EventSubscriber;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Config\ConfigRenameEvent;
use Drupal\meck_typography\Typography;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Regenerates typography tokens whenever meck_typography config changes.
 */
class ConfigSubscriber implements EventSubscriberInterface {

  public function __construct(protected Typography $typography) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      ConfigEvents::SAVE => 'onChange',
      ConfigEvents::DELETE => 'onChange',
      ConfigEvents::RENAME => 'onChange',
    ];
  }

  /**
   * Invalidates the token cache tags for meck_typography.* config.
   */
  public function onChange(ConfigCrudEvent|ConfigRenameEvent $event): void {
    if (str_starts_with($event->getConfig()->getName(), 'meck_typography.')) {
      $this->typography->invalidate();
    }
  }

}
