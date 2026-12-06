<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\samlauth_user_fields\EventSubscriber\UserFieldsEventSubscriber;

/**
 * Extends UserFieldsEventSubscriber.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacyUserFieldsEventSubscriber extends UserFieldsEventSubscriber {

  /**
   * The configuration factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * {@inheritdoc}
   */
  public function onUserSync(SamlauthUserSyncEvent $event) {
    parent::onUserSync($event);
  }

}
