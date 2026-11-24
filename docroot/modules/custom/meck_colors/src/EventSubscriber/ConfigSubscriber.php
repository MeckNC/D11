<?php

declare(strict_types=1);

namespace Drupal\meck_colors\EventSubscriber;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Config\ConfigRenameEvent;
use Drupal\meck_colors\Palette;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Regenerates the color tokens whenever meck_colors config changes.
 *
 * Covers the admin forms, drush, recipes and config sync alike.
 */
class ConfigSubscriber implements EventSubscriberInterface {

  public function __construct(protected Palette $palette) {}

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
   * Invalidates the token cache tags for meck_colors.* config.
   */
  public function onChange(ConfigCrudEvent|ConfigRenameEvent $event): void {
    if (str_starts_with($event->getConfig()->getName(), 'meck_colors.')) {
      $this->palette->invalidate();
    }
  }

}
