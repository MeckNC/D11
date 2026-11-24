<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Controller;

use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Sends the old "MeckNC" page (/admin/config/mecknc) to Appearance.
 *
 * Since the Admin > Appearance move (Mike, Nov 15, 2026) the MeckNC Colors
 * and MeckNC Typography links live under Appearance, so the old menu block
 * page would be empty (Drupal answers an empty one with 403). It sends the
 * visitor to Appearance instead.
 */
class MeckncRedirectController {

  /**
   * Redirects to Admin > Appearance.
   */
  public function appearance(): RedirectResponse {
    return new RedirectResponse(Url::fromRoute('system.themes_page')->toString(), 302);
  }

}
