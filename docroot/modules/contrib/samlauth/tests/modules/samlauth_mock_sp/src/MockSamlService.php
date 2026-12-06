<?php

declare(strict_types=1);

namespace Drupal\samlauth_mock_sp;

use Drupal\Core\Session\AnonymousUserSession;
use Drupal\samlauth\SamlService;

/**
 * SamlService implementation whose ACS/SLS endpoints do nothing.
 *
 * This way, other related (controller) functionality can be tested.
 *
 * Constructor arguments have been kept the same, so need to be kept in sync.
 * Maybe that's not even necessary / could be changed.
 */
class MockSamlService extends SamlService {

  /**
   * Skips ACS processing.
   *
   * Returns TRUE usually; return FALSE (very rarely used in practice) or throws
   * exception 'on request'. Makes sure current_user service matches state.
   */
  public function acs(): bool {
    if ($this->requestStack->getCurrentRequest()->request->has('test')) {
      if ($this->currentUser->isAuthenticated()) {
        $this->currentUser->setAccount(new AnonymousUserSession());
      }
      if ($this->requestStack->getCurrentRequest()->request->get('test') == 'returnfalse') {
        return FALSE;
      }
      throw new \RuntimeException('Mock error during ACS');
    }

    if (!$this->currentUser->isAuthenticated()) {
      // Samluser must be created by test.
      $users = $this->entityTypeManager->getStorage('user')->loadByProperties(['name' => 'samluser']);
      $this->currentUser->setAccount(current($users));
    }
    return TRUE;
  }

  /**
   * Skips SLS processing.
   */
  public function sls(): ?string {
    if ($this->requestStack->getCurrentRequest()->query->has('test')) {
      throw new \RuntimeException('Mock error during SLS');
    }
    // A LogoutRequest would presumably always result in a URL string being
    // returned from here through the SAML Toolkit; nothing to test there.
    //
    // A LogoutResponse (end of logout flow) would presumably always result
    // in... nothing much, upon which the controller's redirect logic kicks in.
    return NULL;
  }

}
