<?php

namespace Drupal\acquia_dam\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Subscriber for acquia_dam routes.
 *
 * @internal
 *   Tagged services are internal.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Add the media library UI access checks to the widget displays of the
    // media library view.
    if ($route = $collection->get('view.acquia_dam_asset_library.widget')) {
      $route->addRequirements(['_custom_access' => 'media_library.ui_builder:checkAccess']);
    }
    if ($route = $collection->get('view.acquia_dam_asset_library.widget_table')) {
      $route->addRequirements(['_custom_access' => 'media_library.ui_builder:checkAccess']);
    }

    if ($route = $collection->get('view.dam_content_overview.page_1')) {
      $route->addRequirements(['_acquia_dam_site_authenticated_access_check' => 'TRUE']);
    }

    // Override the entity.media.add_form controller so that DAM-backed media
    // types get the full media library UI (with the DAM asset picker) instead
    // of the raw entity field form. Non-DAM types are forwarded back to the
    // default entity form controller inside MediaAddController::addPage().
    if ($route = $collection->get('entity.media.add_form')) {
      $route->setDefault('_controller', '\Drupal\acquia_dam\Controller\MediaAddController::addPage');
      $route->setDefault('_title_callback', '\Drupal\acquia_dam\Controller\MediaAddController::title');
    }
  }

}
