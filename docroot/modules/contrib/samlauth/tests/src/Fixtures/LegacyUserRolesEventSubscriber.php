<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\samlauth_user_roles\EventSubscriber\UserRolesEventSubscriber;

/**
 * Extends UserRolesEventSubscriber.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacyUserRolesEventSubscriber extends UserRolesEventSubscriber {

  /**
   * {@inheritdoc}
   */
  public function onUserSync(SamlauthUserSyncEvent $event) {
    parent::onUserSync($event);
  }

}
