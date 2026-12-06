<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Functional;

use Drupal\Core\Config\FileStorage;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\samlauth\Controller\SamlController;
use Drupal\Tests\BrowserTestBase;
use Drupal\Core\Test\AssertMailTrait;
use Drupal\Core\Url;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests authenticated behavior of logout endpoint, and standard menu items.
 *
 * Unauthenticated access + login behavior are in LoginLogoutResponseTest.
 *
 * @group samlauth
 *
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class SamlLogoutAndMenuTest extends BrowserTestBase {

  use AssertMailTrait {
    getMails as drupalGetMails;
  }
  use StringTranslationTrait;

  /**
   * Test values to reference in multiple functions.
   */
  protected const IDP_SLO_URL = 'https://nonexistent.idp/slo-endpoint';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['samlauth', 'block', 'menu_link_content'];

  /**
   * Theme, to place menu block in, to get a pre-rendered login/logout link.
   *
   * @var string
   */
  protected $defaultTheme = 'stark';

  /**
   * User for testing while logged in.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $webUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->webUser = $this->drupalCreateUser();
  }

  /**
   * Tests standard SAML login/logout menu item + logout redirecting to IdP.
   *
   * Authenticated requests only. Unauthenticated requests (e.g. login) are
   * tested in LoginLogoutResponseTest.
   *
   * For logout to work without redirection to a CSRF protection form, the URL
   * needs a token that is generated in the browser session (not in this test).
   * So: use a menu link (which should have the token appended) for testing.
   * The token generation itself is done by Core, so not tested here.
   */
  public function testMenuLinkAndLogout(): void {
    $login_link_title = 'TestLoginTitle';
    $logout_link_title = 'TestLogoutTitle';
    // IDP URL is set to somewhere on the Drupal site: see submitForm() below.
    $idp_slo_url = $this->container->get('router.request_context')->getCompleteBaseUrl() . "/nonexistent-idp-sso-endpoint";

    // Prep: get the minimal settings for Saml2\Auth to work (certs, entity ID)
    // from file; set the values checked by this test in code.
    $import_dir = $this->container->get('module_handler')
      ->getModule('samlauth')
      ->getPath() . '/tests/fixtures';
    $source = new FileStorage($import_dir);
    $config = array_merge($source->read('samlauth.authentication.min'), [
      'login_menu_item_title' => $login_link_title,
      'logout_menu_item_title' => $logout_link_title,
      'idp_single_log_out_service' => $idp_slo_url,
      'logout_drupal_idp' => TRUE,
    ]);
    $this->container->get('config.storage')
      ->write(SamlController::CONFIG_OBJECT_NAME, $config);

    // Prep: enable SAML login/logout menu link; add user menu block to header.
    $this->container->get('plugin.manager.menu.link')->updateDefinition(
      'samlauth.saml_controller_logout.logout',
      ['enabled' => 1],
    );
    $entity = \Drupal::entityTypeManager()->getStorage('block')->create([
      'id' => 'test_accountmenu',
      'theme' => 'stark',
      'region' => 'header',
      'plugin' => 'system_menu_block:account',
    ]);
    $entity->save();

    // Menu link for login shows (on many screens, including login screen).
    $this->drupalGet(Url::fromRoute('<front>'));
    $webAssert = $this->assertSession();
    $webAssert->elementTextContains(
      'css',
      '#block-test-accountmenu a[data-drupal-link-system-path=saml\/login]',
      $login_link_title,
    );
    $webAssert->elementNotExists(
      'css',
      '#block-test-accountmenu a[data-drupal-link-system-path=saml\/logout]',
    );

    // Test logout menu link: returns redirect response, target is IdP.
    $this->drupalLogin($this->webUser);
    $this->doTestLogoutLink($logout_link_title, '', $idp_slo_url);
    $this->drupalResetSession();

    // user/logout link does the same, when config 'logout_drupal_idp' = TRUE.
    //
    // Rebuild routes for updated logout_drupal_idp config. DEBUG NOTE: needs
    // to be done after above first drupalGet() call, because before that, only
    // samlauth.* routes are available -> user.logout will not be rebuilt and
    // still points to the original controller when we get here. (Likely
    // somehow related to us being in 'the test', not in 'a HTTP request'. If
    // this ever breaks, we might have to install a test module containing the
    // configuration in a file, instead.)
    $this->container->get('router.builder')->rebuild();
    $this->drupalLogin($this->webUser);
    $this->doTestLogoutLink('', '', $idp_slo_url, TRUE);
    $this->drupalResetSession();

    // Test a logout link with a destination parameter. (Only saml/logout;
    // user/logout?destination=X is assumed to also work, if the rest works.)
    // First disable the standard menu link, because there's no CSS selector to
    // distinguish between the two.
    $expected_path = 'fake/path';
    $this->container->get('plugin.manager.menu.link')->updateDefinition(
      'samlauth.saml_controller_logout.logout',
      ['enabled' => 0],
    );
    $menu_link = MenuLinkContent::create([
      'title' => 'Custom menu link test',
      'provider' => 'menu_link_content',
      'menu_name' => 'account',
      // Should we use a 'route:' uri with a parameter here, somehow?
      'link' => ['uri' => "internal:/saml/logout?destination=$expected_path"],
    ]);
    $menu_link->save();
    $this->drupalLogin($this->webUser);
    $this->doTestLogoutLink('Custom menu link test', $expected_path, $idp_slo_url);
    $this->drupalResetSession();

    //
    // Below tests do not depend on the presence of a menu link.
    //
    // Visiting /saml/logout without a valid CSRF token redirects to the
    // confirmation form. The user remains logged in.
    // NOTE: the URL generation code in drupalGet (or anywhere else) always
    // adds/overwrites the 'token' parameter. Since it's not generated in the
    // browser session, the token is invalid and acts the same as 'no token'.
    $logout_url = Url::fromRoute('samlauth.saml_controller_logout');
    $confirm_url = Url::fromRoute('samlauth.saml_controller_logout.confirm');
    $this->drupalLogin($this->webUser);
    $this->drupalGet($logout_url);
    $this->assertTrue($this->drupalUserIsLoggedIn($this->webUser));
    $webAssert = $this->assertSession();
    $webAssert->addressEquals($confirm_url);
    $webAssert->pageTextContains('Are you sure you want to log out?');
    $webAssert->pageTextNotContains('This action cannot be undone.');
    $webAssert->buttonExists('Log out');

    // user/logout link does the same, when config 'logout_drupal_idp' = TRUE.
    $this->drupalGet($logout_url);
    $this->assertTrue($this->drupalUserIsLoggedIn($this->webUser));
    $webAssert = $this->assertSession();
    $webAssert->addressEquals($confirm_url);

    // Submitting the confirmation form correctly logs out / redirects.
    //
    // Ideally, submitForm() would just return the redirect response, but this
    // is impossible, and it's too much code to copy (unlike drupalGet(), whose
    // 2 relevant lines are copied into doTestLogoutLink()). So instead, set
    // the IDP SLO URL to a nonexistent Drupal sub-path, and get a 404.
    $this->submitForm([], 'Log out');
    $session = $this->getSession();
    $base_url = $this->container->get('router.request_context')->getCompleteBaseUrl();
    $this->checkSloUrl($session->getCurrentUrl(), $idp_slo_url, "$base_url/");

    $this->drupalResetSession();

    // The confirmation form propagates any destination parameter to the
    // RelayState. (NOTE: by contrast, saml/logout?destination=PATH without
    // token parameter immediately ends up at PATH instead of the confirm form,
    // not logging out. This is what Core does with user/logout?destination=...
    // Apparently we don't care because this URL is never supposed to be output;
    // URL generation always inserts a token parameter.)
    $this->drupalLogin($this->webUser);
    $this->drupalGet($confirm_url, ['query' => ['destination' => 'some/path']]);
    $this->submitForm([], 'Log out');
    $session = $this->getSession();
    $base_url = $this->container->get('router.request_context')->getCompleteBaseUrl();
    $this->checkSloUrl($session->getCurrentUrl(), $idp_slo_url, "$base_url/some/path");

    // @todo Check (or ignore), minor:
    //   If no SLO URL is configured, the user is logged out and an error from
    //   the PHP-SAML toolkit is logged. (This error log is checked for
    //   unauthenticated users in LoginLogoutResponseTest.) Also, this error
    //   should be shown on screen, but messenger service seems to lose it;
    //   likely because of logout having just happened? Can we move the message
    //   (session contents) over somehow? Or don't we care?
  }

  /**
   * Tests that the logout link in a menu item is correct, and redirects well.
   *
   * User must be logged in. (Login call kept in parent, for test readability.)
   *
   * Checking the response is somewhat duplicate with the lower-level kernel
   * test, but we still want to test here whether things actually work when the
   * user is logged in. (Maybe move testing the actual request, once
   * KernelTests support sessions.)
   */
  private function doTestLogoutLink(
    string $logout_link_title,
    string $expected_destination_attribute,
    string $expected_redirect_url,
    bool $test_core_user_logout = FALSE,
  ): void {
    $path_prefix = $test_core_user_logout ? 'user' : 'saml';
    // After logging in, menu link for logout shows; its link has a CSRF
    // token appended.
    $webAssert = $this->assertSession();
    if (!$test_core_user_logout) {
      $webAssert->elementNotExists(
        'css',
        '#block-test-accountmenu a[data-drupal-link-system-path=saml\/login]',
      );
      $webAssert->elementTextContains(
        'css',
        '#block-test-accountmenu a[data-drupal-link-system-path=saml\/logout]',
        $logout_link_title,
      );
    }
    $webAssert->elementAttributeContains(
      'css',
      "#block-test-accountmenu a[data-drupal-link-system-path=$path_prefix\/logout]",
      'href',
      'token=',
    );
    if ($expected_destination_attribute) {
      $webAssert->elementAttributeContains(
        'css',
        "#block-test-accountmenu a[data-drupal-link-system-path=$path_prefix\/logout]",
        'href',
        "destination=$expected_destination_attribute",
      );
    }

    // Logout menu link works: redirects to IdP (if the user is logged in).
    $element = $this->getSession()->getPage()->find(
      'css',
      "#block-test-accountmenu a[data-drupal-link-system-path=$path_prefix\/logout]",
    );
    // Disable redirects, and perform drupalGet() without the meta-refresh code:
    $session = $this->getSession();
    $session->getDriver()->getClient()->followRedirects(FALSE);
    $this->prepareRequest();
    $session->visit($element->getAttribute('href'));
    $this->assertSame(302, $session->getStatusCode());
    $this->checkSloUrl(
      $session->getResponseHeader('Location'),
      $expected_redirect_url,
      $this->container->get('router.request_context')->getCompleteBaseUrl() . "/$expected_destination_attribute",
    );

    $session->getDriver()->getClient()->followRedirects(TRUE);
  }

  /**
   * Asserts validity of SLO URL which will be / has been redirected to.
   */
  private function checkSloUrl(string $actual_url, string $expected_base_url, string $expected_relay_state): void {
    $this->assertStringStartsWith($expected_base_url, $actual_url);
    $url_parts = parse_url($actual_url);
    parse_str($url_parts['query'], $query);
    // Be strict now, loosen restriction if necessary.
    $this->assertCount(2, $query);
    $this->assertArrayHasKey('SAMLRequest', $query);
    $this->assertArrayHasKey('RelayState', $query);
    $this->assertSame($expected_relay_state, $query['RelayState'], "RelayState should be '$expected_relay_state'");
  }

}
