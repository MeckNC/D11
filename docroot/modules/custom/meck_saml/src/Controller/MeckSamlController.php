<?php

namespace Drupal\meck_saml\Controller;

use Drupal\Core\Controller\ControllerBase;
use \Symfony\Component\HttpFoundation\RedirectResponse;
use \Drupal\Core\Url;
use Drupal\Core\Routing\TrustedRedirectResponse;

/**
 * Returns responses for meck_saml routes.
 */
class MeckSamlController extends ControllerBase {
  
  /**
   * Allow message to be set after session terminated for logout
   */
  public function redirectLogout() {
    \Drupal::messenger()->addMessage('You have successfully signed out', "status");
    return $this->redirect('<front>');
  }

}
