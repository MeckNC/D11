<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Routing\RerouteUserLogoutSubscriber;
use Symfony\Component\Routing\RouteCollection;

/**
 * Extends RerouteUserLogoutSubscriber.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacyRerouteUserLogoutSubscriber extends RerouteUserLogoutSubscriber {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    parent::alterRoutes($collection);
  }

}
