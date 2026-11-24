<?php

namespace Drupal\meck_regions\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Redirects the former regions settings URL.
 */
final class RegionsSettingsRedirect extends ControllerBase {

  public function redirectToSettings(): RedirectResponse {
    return $this->redirect('meck_regions.settings');
  }

}
