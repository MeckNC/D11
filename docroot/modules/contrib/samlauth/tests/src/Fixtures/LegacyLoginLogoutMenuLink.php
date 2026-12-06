<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Fixtures;

// The overriding methods only exist to test signature compatibility.
// phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod.Found

use Drupal\samlauth\Plugin\Menu\LoginLogoutMenuLink;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Extends LoginLogoutMenuLink.
 *
 * Written the way a custom class could be written against samlauth 8.x-3.14.
 * It must keep working in later 8.x-3.x releases.
 */
final class LegacyLoginLogoutMenuLink extends LoginLogoutMenuLink {

  /**
   * {@inheritdoc}
   *
   * @return static
   *   A new instance.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return parent::create($container, $configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   *
   * @return string
   *   The link title.
   */
  public function getTitle() {
    return parent::getTitle();
  }

  /**
   * {@inheritdoc}
   *
   * @return string
   *   The route name.
   */
  public function getRouteName() {
    return parent::getRouteName();
  }

}
