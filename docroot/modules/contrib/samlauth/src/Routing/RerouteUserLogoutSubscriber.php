<?php

namespace Drupal\samlauth\Routing;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Makes /user/logout use SAML logout if configured.
 */
class RerouteUserLogoutSubscriber extends RouteSubscriberBase {

  /**
   * The config factory.
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a RerouteUserLogoutSubscriber.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    $this->configFactory = $config_factory;
    $config = $this->configFactory->get('samlauth.authentication');
  }

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Check if logout request should use SAML logout controller.
    $config = $this->configFactory->get('samlauth.authentication');
    if ($config->get('logout_drupal_idp')) {
      if ($route = $collection->get('user.logout')) {
        $route->setDefault('_controller', '\Drupal\samlauth\Controller\SamlController::logout');
      }
    }
  }

}
