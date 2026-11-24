<?php

declare(strict_types=1);

namespace Drupal\meck_typography\EventSubscriber;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\meck_typography\Controller\MeckncRedirectController;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Adds /admin/config/mecknc only when no other MeckNC module has it.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    foreach ($collection as $route) {
      if ($route->getPath() === '/admin/config/mecknc') {
        return;
      }
    }
    $collection->add('meck_typography.admin_mecknc', new Route(
      '/admin/config/mecknc',
      [
        // 1.0.5: redirects to Admin > Appearance, where the link now is.
        '_controller' => MeckncRedirectController::class . '::appearance',
        '_title' => 'MeckNC',
      ],
      ['_permission' => 'access administration pages'],
    ));
  }

}
