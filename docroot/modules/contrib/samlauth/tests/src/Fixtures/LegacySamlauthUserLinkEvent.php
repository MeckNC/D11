<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Event\SamlauthUserLinkEvent;
use Drupal\user\UserInterface;

/**
 * Extends SamlauthUserLinkEvent.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacySamlauthUserLinkEvent extends SamlauthUserLinkEvent {

  /**
   * {@inheritdoc}
   */
  public function setLinkedAccount(UserInterface $account) {
    parent::setLinkedAccount($account);
  }

}
