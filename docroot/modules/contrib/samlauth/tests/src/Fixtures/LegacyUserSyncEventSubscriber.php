<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\samlauth\EventSubscriber\UserSyncEventSubscriber;

/**
 * Extends UserSyncEventSubscriber.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacyUserSyncEventSubscriber extends UserSyncEventSubscriber {

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * {@inheritdoc}
   */
  public function onUserSync(SamlauthUserSyncEvent $event) {
    parent::onUserSync($event);
  }

  /**
   * Reads a value through the $config property.
   *
   * @param string $key
   *   The configuration key.
   *
   * @return mixed
   *   The configuration value.
   */
  public function getLegacyConfigValue(string $key) {
    return $this->config->get($key);
  }

}
