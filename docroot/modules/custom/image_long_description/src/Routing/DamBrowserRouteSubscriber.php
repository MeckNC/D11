<?php

declare(strict_types=1);

namespace Drupal\image_long_description\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\image_long_description\DamBrowserPicker;
use Symfony\Component\Routing\RouteCollection;

/**
 * Shows the DAM image browser's pop-up page in the administration theme.
 *
 * Entity Browser adds one route per browser, "entity_browser.{id}" (path
 * /entity-browser/modal/{id}), and marks it as an admin route only when the
 * browser's display has "use_admin_theme" (newer Entity Browser) or when
 * node.settings:use_admin_theme is on (older releases). Otherwise the iframe
 * in the "Add media" dialog renders in the front-end theme, which has no
 * admin form styles: serif text, a bare "Select image" button, the fieldset
 * legend through its border and plain error messages.
 *
 * This marks the module's own browser route as an admin route, so Gin or
 * Claro styles it for every editor with the "View the administration theme"
 * permission. Nothing happens when Entity Browser or the browser is missing:
 * the route is simply not in the collection.
 */
final class DamBrowserRouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    $route = $collection->get('entity_browser.' . DamBrowserPicker::BROWSER);
    if ($route !== NULL) {
      $route->setOption('_admin_route', TRUE);
    }
  }

}
