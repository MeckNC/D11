<?php

namespace Drupal\park_rec_athletics\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Short Athletics settings URLs that send people to the real settings page.
 *
 * /admin/athletics/settings and /admin/athletics/settings/{section} are admin
 * routes, so the toolbar's "Back to site" link never remembers them as a
 * front-end page.
 */
class SettingsRedirectController extends ControllerBase {

  /**
   * Settings sections that have an anchor on the settings page.
   */
  const SECTIONS = ['regions' => 'edit-regions'];

  /**
   * Redirects to the settings page, at the section when one is given.
   */
  public function redirectToSettings(string $section = ''): RedirectResponse {
    $options = ['absolute' => TRUE];
    if (isset(self::SECTIONS[$section])) {
      $options['fragment'] = self::SECTIONS[$section];
    }
    return new RedirectResponse(Url::fromRoute('park_rec_athletics.settings', [], $options)->toString(), 301);
  }

}
