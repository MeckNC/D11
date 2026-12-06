<?php

namespace Drupal\samlauth\RouteProcessor;

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\RouteProcessor\OutboundRouteProcessorInterface;
use Drupal\Core\Session\AccountInterface;
use Symfony\Component\Routing\Route;

/**
 * Adds CSRF requirement to SAML logout for authenticated users.
 *
 * This adds the requirement dynamically, just before RouteProcessorCsrf runs,
 * so 'unauthenticated-user links' do not get the token / are still cacheable.
 *
 * @see \Drupal\Core\Access\RouteProcessorCsrf
 */
class SamlLogoutCsrfRouteProcessor implements OutboundRouteProcessorInterface {

  /**
   * Constructs a SamlLogoutCsrfRouteProcessor object.
   *
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   */
  public function __construct(
    protected AccountInterface $currentUser,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public function processOutbound($route_name, Route $route, array &$parameters, ?BubbleableMetadata $bubbleable_metadata = NULL): void {
    // Restrict the SAML logout route for logged-out users only.
    // @todo in v4: change 'is logged into Drupal' to 'has SAML session'.
    if ($route_name === 'samlauth.saml_controller_logout'
        && !$route->hasRequirement('_csrf_token')
        && $this->currentUser->isAuthenticated()) {
      $route->setRequirement('_csrf_token', 'TRUE');
    }
  }

}
