<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\language\ConfigurableLanguageInterface;
use Drupal\Tests\language\Traits\LanguageTestTrait;
use Drupal\Tests\samlauth\SamlTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests properties of responses to unauthenticated SAML related requests.
 *
 * Checks properties _except_ the validity/contents of SAML messages (for which
 * IdP functionality is needed).
 *
 * Responses for authenticated users are in functional tests. Let's see about
 * possibly converting them to KernelTest drupalGet() after dropping D11
 * support.
 *
 * @group samlauth
 *
 * @todo remove '@group' above when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
class SamlLoginLogoutResponseTest extends KernelTestBase {

  use LanguageTestTrait;
  use SamlTestTrait;
  use UserCreationTrait;

  /**
   * Modules to install.
   *
   * @var string[]
   */
  protected static $modules = [
    'system',
    'user',
    'language',
    'externalauth',
    'samlauth',
    'samlauth_mock_sp',
  ];

  /**
   * Test logger.
   */
  protected TestLogger $testLogger;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['language']);
    $this->installEntitySchema('user');
    $this->installSchema('externalauth', 'authmap');
  }

  /**
   * Tests response from unauthenticated login / acs / logout / sls endpoints.
   *
   * Basically: checks correct redirection by all endpoints, contents of the
   * RelayState parameter for login/logout and presence (not contents) of
   * SAML messages.
   *
   * The logout endpoint needs to be publicly accessible, to enable logout from
   * a possibly still existing IdP session, after the user logged out from
   * Drupal locally.
   *
   * The same is not true for /user/logout, so its SAML behavior (when config
   * 'logout_drupal_idp' = TRUE) is not tested here.
   *
   * Behavior related to Drupal logout actually happening (while authenticated)
   * is in browser test: SamlLogoutAndMenuTest.
   *
   * @todo authenticated behavior of ACS / SLS / login?
   */
  public function testUnauthenticatedEndpoints(): void {
    $this->testLogger = new TestLogger();
    $this->container->get('logger.factory')->addLogger($this->testLogger);
    $this->setUpSamlConfig();
    $user = $this->createUser([], 'samluser');

    // Login (HTTP-Redirect binding) + logout:
    $this->checkLoginLogoutRelayState('login');
    $this->checkLoginLogoutRelayState('logout');
    // Also check reauth endpoint. (Re-checking everything is duplicated
    // effort, but keeps this test method clean.)
    $this->checkLoginLogoutRelayState('reauth');

    //
    // HTTP-POST binding for login (checks not duplicating above logic):
    //
    $config = $this->config('samlauth.authentication');
    $config->set('idp_http_binding', 'post')->save();
    $idp_sso_url = $config->get('idp_single_sign_on_service');
    $login_url = $this->urlFrom('samlauth.saml_controller_login');

    $response = $this->checkResponse($login_url, ['destination' => 'admin'], '200');
    $response_body = $response->getContent();
    // Check values in HTML, as rendered through the included twig template.
    $this->assertStringContainsString("<form method=\"post\" action=\"$idp_sso_url\"", $response_body);
    $sub_html = '<input type="hidden" name="SAMLRequest" value="';
    $this->assertStringContainsString($sub_html, $response_body);
    // Verify SAMLRequest is base64 encoded.
    $start = strpos($response_body, $sub_html) + strlen($sub_html);
    $saml_request = substr($response_body, $start, strpos($response_body, '"', $start));
    $this->assertStringContainsString('AuthnRequest', base64_decode($saml_request));

    // Check RelayState. (This is not technically a required field in the
    // response, but it is always provided by our login/logout endpoints. So
    // we can't test its absence, at least until we stop using OneLogin\Auth,
    // per https://drupal.org/i/3211529.)
    $fullurl_admin = $this->urlFrom('system.admin');
    $this->assertStringContainsString("<input type=\"hidden\" name=\"RelayState\" value=\"$fullurl_admin\"", $response_body);
    // The form propagates URL arguments, like HTTP-Redirect.
    $login_url = $this->urlFrom('samlauth.saml_controller_login');
    $response = $this->checkResponse($login_url, ['destination' => '/admin?q=r&a=b'], '200');
    $response_body = $response->getContent();
    $this->assertStringContainsString("<input type=\"hidden\" name=\"RelayState\" value=\"$fullurl_admin?q=r&amp;a=b\"", $response_body);

    //
    // Add language; test behavior of language specific login path.
    //
    $language = $this->createLanguageFromLangcode('de');
    // $this->rebuildContainer() does not exist until ~D11.5
    \Drupal::service('kernel')->rebuildContainer();
    $this->container = \Drupal::getContainer();
    $this->container->get('logger.factory')->addLogger($this->testLogger);
    $this->assertNotEquals($this->urlFrom('user.page', ['language' => $language]), $this->urlFrom('user.page'));
    $config = $this->config('samlauth.authentication');

    // Re-check URLS without language prefix; language should have no effect.
    $this->config('samlauth.authentication')->set('idp_http_binding', 'redirect')->save();
    $this->checkLoginLogoutRelayState('login');
    $this->checkLoginLogoutRelayState('logout');
    // Check that RelayState has the language prefix propagated.
    $this->checkLoginLogoutRelayState('login', $language);
    $this->checkLoginLogoutRelayState('logout', $language);

    // HTTP-POST binding: no need to re-check all here too, just that
    // RelayState also propagates the language from the login endpoint URL.
    $config->set('idp_http_binding', 'post')->save();
    $login_url = $this->urlFrom('samlauth.saml_controller_login', ['language' => $language]);
    $fullurl_admin = $this->urlFrom('system.admin', ['language' => $language]);
    $response = $this->checkResponse($login_url, ['destination' => '/admin'], '200');
    $response_body = $response->getContent();
    $this->assertStringContainsString("<input type=\"hidden\" name=\"RelayState\" value=\"$fullurl_admin\"", $response_body);

    //
    // Misc logout:
    //
    $idp_slo_url = $config->get('idp_single_log_out_service');
    $logout_url = $this->urlFrom('samlauth.saml_controller_logout');
    // Token is ignored (for unauthenticated access): there's no redirect to
    // confirm form or access denied.
    $this->checkResponse($logout_url, ['token' => 'invalid'], $idp_slo_url, $this->urlFrom('<front>'));
    // Logout confirmation form is inaccessible for unauthenticated users;
    // redirects to front page, like Core's confirmation form.
    $logout_confirm_url = $this->urlFrom('samlauth.saml_controller_logout.confirm');
    $this->checkResponse($logout_confirm_url, [], $this->urlFrom('<front>'));
    $logout_confirm_url = $this->urlFrom('samlauth.saml_controller_logout.confirm', ['language' => $language]);
    $this->checkResponse($logout_confirm_url, [], $this->urlFrom('<front>', ['language' => $language]));

    //
    // ACS and 'SLS' endpoint:
    //
    // RelayState is properly propagated into HTTP redirect.
    $this->checkAcsSlsRedirect('acs', $user, $language);
    // MockSamlService could have fake-logged-in a user; reset. SLS will assume
    // user is always logged out.
    $this->container->get('current_user')->setAccount(new AnonymousUserSession());
    $this->checkAcsSlsRedirect('sls', $user, $language);
    //
    // Further testing on real SAML service:
    $this->disableModules(['samlauth_mock_sp']);
    $this->container->get('logger.factory')->addLogger($this->testLogger);
    // idp_message_max_size is checked.
    $config->set('idp_message_max_size', 50)->save();
    $path_error_redirect = $this->urlFrom('<front>', ['absolute' => FALSE]);
    $this->checkResponse(
      $this->urlFrom('samlauth.saml_controller_acs'),
      ['SAMLResponse' => '123456789012345678901234567890123456789012345678901'],
      $path_error_redirect,
      '',
      'Length of base64-encoded SAML Response (51) is larger than allowed 50 bytes.',
      -1,
    );
    $this->checkResponse(
      $this->urlFrom('samlauth.saml_controller_sls'),
      ['SAMLResponse' => '123456789012345678901234567890123456789012345678901'],
      $path_error_redirect,
      '',
      'Length of base64-encoded SAML Response/Request (51) is larger than allowed 50 bytes.',
      -1,
    );
    $this->checkResponse(
      $this->urlFrom('samlauth.saml_controller_sls'),
      ['SAMLRequest' => '123456789012345678901234567890123456789012345678901'],
      $path_error_redirect,
      '',
      'Length of base64-encoded SAML Response/Request (51) is larger than allowed 50 bytes.',
      -1,
    );
  }

  /**
   * Tests some saml/logout behavior under different module configuration.
   *
   * This is in a separate function from the `above, because
   * SamlService::getSamlAuth() cannot be reinitialized after changing config.
   */
  public function testLogoutDifferentConfig(): void {
    $this->testLogger = new TestLogger();
    $this->container->get('logger.factory')->addLogger($this->testLogger);
    $this->setUpSamlConfig([
      'idp_single_log_out_service' => NULL,
      'logout_drupal_idp' => TRUE,
    ]);

    // If no IDP SLO endpoint configured, logout logs a warning.
    // The message is not strictly true. ("SP not configured" would be truer.)
    $logout_url = $this->urlFrom('samlauth.saml_controller_logout');
    $this->checkResponse($logout_url, [], '/', '', 'The IdP does not support Single Log Out', -1);

    // Config 'logout_drupal_idp' = TRUE does not affect user/logout for
    // unauthenticated requests, i.e. does not redirect to the confirm form.
    $this->checkResponse($this->urlFrom('user.logout'), [], $this->urlFrom('<front>'));
  }

  /**
   * Checks if login/logout route (redirects and) sets RelayState as expected.
   */
  private function checkLoginLogoutRelayState(string $route_type, ?ConfigurableLanguageInterface $language = NULL): void {
    $is_logout = $route_type == 'logout';
    $config_label = $is_logout ? 'Logout' : 'Login';
    $redirect_url_config_key = strtolower($config_label) . '_redirect_url';
    $url_options = $language ? ['language' => $language] : [];
    $test_route = $this->urlFrom("samlauth.saml_controller_$route_type", $url_options);
    $config = $this->config('samlauth.authentication');
    $idp_url = $config->get($is_logout ? 'idp_single_log_out_service' : 'idp_single_sign_on_service');

    // Test result values for RelayState; must all have the language prefix
    // propagated.
    $fullurl_default = $this->urlFrom($is_logout ? '<front>' : 'user.page', $url_options);
    // This could be any existing page, for testing.
    $fullurl_admin = $this->urlFrom('system.admin', $url_options);
    $fullurl_unknown = $this->urlFrom('unknown/path', $url_options);
    // Just making Core behavior explicit: unknown path does not apply options.
    $this->assertSame($this->urlFrom('unknown/path'), $fullurl_unknown);
    $fullurl_external = 'https://unknown.host/home';

    // Login/logout request with standard config.
    $this->checkResponse($test_route, [], $idp_url, $fullurl_default);

    // Configuration is propagated into RelayState. (No access checks are done.)
    $config->set($redirect_url_config_key, '/admin')->save();
    $this->checkResponse($test_route, [], $idp_url, $fullurl_admin);
    // Support destination without slash (despite not specifying that in the
    // config screen), for parity with destination parameter.
    $config->set($redirect_url_config_key, 'admin')->save();
    $this->checkResponse($test_route, [], $idp_url, $fullurl_admin);
    // Query arguments are propagated into RelayState (including 'destination',
    // which should still be part of the redirected URL after ACS processing).
    $config->set($redirect_url_config_key, '/admin?q=r&destination=/delayed/second/redirect&a=b')->save();
    $this->checkResponse($test_route, [], $idp_url, "$fullurl_admin?q=r&destination=/delayed/second/redirect&a=b");
    // Unknown path is unsupported / falls back to default. (There was no super
    // conscious decision about this; things just ended up this way.
    // Inconsistent with destination; see below.)
    $config->set($redirect_url_config_key, '/unknown/path')->save();
    $this->checkResponse(
      $test_route,
      [],
      $idp_url,
      $fullurl_default,
      "$config_label Redirect URL is not a valid path; falling back to default.",
     );
    // Full URL is propagated. (This is a description of current behavior,
    // NOT a requirement/promise to keep it.)
    $config->set($redirect_url_config_key, $fullurl_admin)->save();
    $this->checkResponse($test_route, [], $idp_url, $fullurl_admin);
    // External path is propagated; the ACS endpoint will deny it upon return
    // (depending on bypass_relay_state_check config, which should be
    // deprecated at some point - and after that, we should still propagate it,
    // so that custom code can treat it as they wish).
    $config->set($redirect_url_config_key, $fullurl_external)->save();
    $this->checkResponse($test_route, [], $idp_url, $fullurl_external);

    // Destination parameter is propagated into RelayState. Works the same
    // except destination does not support full URLs.
    $this->checkResponse($test_route, ['destination' => '/admin'], $idp_url, $fullurl_admin);
    // Destination without slash is not supported everywhere in Core, but we do.
    $this->checkResponse($test_route, ['destination' => 'admin'], $idp_url, $fullurl_admin);
    // Query arg. (Encode &, otherwise it's an arg to $test_route.)
    $this->checkResponse($test_route, ['destination' => '/admin?q=r&destination=/delayed/second/redirect&a=b'], $idp_url, "$fullurl_admin?q=r&destination=/delayed/second/redirect&a=b");
    // Unknown path is propagated (and should result in a 403 after login/out).
    // This is inconsistent with the config value above (and wasn't spotted
    // until these tests were written).
    $this->checkResponse($test_route, ['destination' => '/unknown/path'], $idp_url, $fullurl_unknown);

    // A configured URL containing tokens is not propagated, because tokens
    // must be replaced after returning from the IdP. The default is sent.
    $config->set($redirect_url_config_key, '/admin?t=[date:custom:Y]')->save();
    $this->checkResponse($test_route, [], $idp_url, $fullurl_default);
    $config->clear($redirect_url_config_key)->save();
  }

  /**
   * Checks if acs/sls route redirects as expected.
   */
  private function checkAcsSlsRedirect(string $route_type, UserInterface $user, ConfigurableLanguageInterface $language): void {
    $is_acs = $route_type == 'acs';
    $redirect_url_config_key = ($is_acs ? 'login' : 'logout') . '_redirect_url';
    $config = $this->config('samlauth.authentication');

    $test_route = $this->urlFrom("samlauth.saml_controller_$route_type");
    $path_front = $this->urlFrom('<front>', ['absolute' => FALSE]);
    $path_default = $is_acs
      ? $this->urlFrom('entity.user.canonical', ['absolute' => FALSE], ['user' => $user->id()])
      : $path_front;
    $path_custom = $this->urlFrom('system.admin', ['absolute' => FALSE]);
    $fullurl_custom = $this->urlFrom('system.admin');

    // Without RelayState, redirect to default destination.
    // Locations in redirect responses are host-less by default.
    $this->checkResponse($test_route, [], $path_default);
    $config->set($redirect_url_config_key, $path_custom)->save();
    $this->checkResponse($test_route, [], $path_custom);
    $config->clear($redirect_url_config_key)->save();

    // A configured URL containing tokens was not sent to the IdP; the default
    // destination was. When that is returned, the configured URL is used, with
    // tokens replaced for the user that is now logged in / out.
    $token = $is_acs ? '[current-user:uid]' : '[date:custom:Y]';
    $token_value = $is_acs ? $user->id() : date('Y');
    $default_route = $is_acs ? 'user.page' : '<front>';
    $config->set($redirect_url_config_key, "$path_custom?t=$token")->save();
    $this->checkResponse($test_route, ['RelayState' => $this->urlFrom($default_route)], "$path_custom?t=$token_value");
    // The language of the default destination is kept.
    $path_custom_language = $this->urlFrom('system.admin', ['absolute' => FALSE, 'language' => $language]);
    $this->checkResponse($test_route, ['RelayState' => $this->urlFrom($default_route, ['language' => $language])], "$path_custom_language?t=$token_value");
    // Another RelayState still takes precedence.
    $this->checkResponse($test_route, ['RelayState' => $fullurl_custom], $fullurl_custom);
    // Without RelayState (login initiated at the IdP), the configured URL is
    // used, as before.
    $this->checkResponse($test_route, [], "$path_custom?t=$token_value");
    $config->clear($redirect_url_config_key)->save();

    // RelayState is propagated (if known hostname, as absolute URL)
    $this->checkResponse($test_route, ['RelayState' => $fullurl_custom], $fullurl_custom);
    // Language-specific URLs are not processed differently. The endpoint is
    // not language aware.
    $relay_state = $this->urlFrom('system.admin', ['language' => $language]);
    $test_route = $this->urlFrom("samlauth.saml_controller_$route_type");
    $this->checkResponse($test_route, ['RelayState' => $relay_state], $relay_state);
    if ($is_acs) {
      // Exception: FULL url pointing to /user is changed to /user/UID. (This is
      // description of current behavior, NOT a requirement/promise to keep it.)
      $this->checkResponse($test_route, ['RelayState' => $this->urlFrom('user.page')], $path_default);
      // Only works for full / default language.
      $url = $this->urlFrom('user.page', ['language' => $language]);
      $this->checkResponse($test_route, ['RelayState' => $url], $url);
      $url = $this->urlFrom('user.page', ['absolute' => FALSE]);
      $this->checkResponse($test_route, ['RelayState' => $url], $url);
    }
    else {
      $url = $this->urlFrom('user.page');
      $this->checkResponse($test_route, ['RelayState' => $url], $url);
    }

    // Host-less paths are propagated as such, IF known.
    $this->checkResponse($test_route, ['RelayState' => '/admin'], '/admin');
    $this->checkResponse($test_route, ['RelayState' => 'admin'], '/admin');
    // URL arguments are kept (including 'destination', which does not cause an
    // immediate redirect, but stays part of the response URL so Drupal sees it
    // during processing of the redirected request).
    $relay_state = $this->urlFrom(
      'system.admin',
      ['query' => ['q' => 'r', 'destination' => '/delayed/second/redirect', 'a' => 'v']]
    );
    $this->checkResponse($test_route, ['RelayState' => $relay_state], $relay_state);
    $this->checkResponse($test_route, ['RelayState' => 'admin?q=r&destination=/delayed/second/redirect&a=q'], '/admin?q=r&destination=/delayed/second/redirect&a=q');
    // Nonexistent FULL URLs are fine too. (Next request should return a 403.)
    $drupal_base_url = $this->container->get('router.request_context')->getCompleteBaseUrl();
    $this->checkResponse($test_route, ['RelayState' => "$drupal_base_url/unknown/path"], "$drupal_base_url/unknown/path");
    // Nonexistent paths are redirected to the default destination. (This is a
    // description of current behavior, NOT a requirement/promise to keep it.)
    $this->checkResponse(
      $test_route,
      ['RelayState' => '/unknown/path'],
      $path_default,
      '',
      'RelayState is not a valid path; falling back to default.',
    );
    // External paths are redirected to the default destination.
    $this->checkResponse(
      $test_route,
      ['RelayState' => 'https://unknown.host/home'],
      $path_default,
      '',
      'Untrusted external RelayState parameter found in request; ignoring: https://unknown.host/home',
    );
    $config->set($redirect_url_config_key, $path_custom)->save();
    $this->checkResponse(
      $test_route,
      ['RelayState' => 'https://unknown.host/home'],
      $path_custom,
      '',
      'Untrusted external RelayState parameter found in request; ignoring: https://unknown.host/home',
    );

    // There's a (temporary?) config to let untrusted paths through.
    $config->set('bypass_relay_state_check', TRUE)->save();
    $this->checkResponse($test_route, ['RelayState' => 'https://unknown.host/home'], 'https://unknown.host/home');
    $config->clear('bypass_relay_state_check')->clear($redirect_url_config_key)->save();
    // Specific hardcoded paths are silently rerouted to not cause redirect
    // loops.
    $login_url = $this->urlFrom('samlauth.saml_controller_login');
    $logout_url = $this->urlFrom('samlauth.saml_controller_logout');
    if ($is_acs) {
      $this->checkResponse($test_route, ['RelayState' => $login_url], $path_default);
      $this->checkResponse($test_route, ['RelayState' => 'saml/login'], $path_default);
      $this->checkResponse($test_route, ['RelayState' => '/saml/login'], $path_default);
      $this->checkResponse($test_route, ['RelayState' => '/de/saml/login'], $path_default);
      $this->checkResponse($test_route, ['RelayState' => '/saml/reauth'], $path_default);
    }
    else {
      // SLS -> immediate relogin is not an eternal loop, because user input.
      $this->checkResponse($test_route, ['RelayState' => '/saml/login'], '/saml/login');
    }
    $this->checkResponse($test_route, ['RelayState' => $logout_url], $path_default);
    // Regular user logout is also included in this list because 1) it COULD
    // have SAML functionality, depending on config; 2) it's always useless.
    $this->checkResponse($test_route, ['RelayState' => '/user/logout'], $path_default);

    // Errors are redirected to the default or 'error_redirect_url'.
    $this->checkResponse(
      $test_route,
      ['RelayState' => '/admin?q=r', 'test' => 1],
      $path_front,
      '',
      'Mock error during ' . strtoupper($route_type),
      -1,
    );
    $config->set('error_redirect_url', $path_custom)->save();
    $this->checkResponse(
      $test_route,
      ['RelayState' => '/admin', 'test' => 1],
      $path_custom,
      '',
      'Mock error during ' . strtoupper($route_type),
      -1,
    );
    if ($is_acs) {
      // Returning FALSE from ACS (which almost never happens) redirects to the
      // default (front page, not user page).
      $this->checkResponse(
        $test_route,
        ['RelayState' => '/admin', 'test' => 'returnfalse'],
        $path_front,
      );
      $config->set($redirect_url_config_key, $path_custom)->save();
      $this->checkResponse(
        $test_route,
        ['RelayState' => '/admin', 'test' => 'returnfalse'],
        $path_front,
      );
    }
    $config->clear($redirect_url_config_key)->clear('error_redirect_url')->save();
  }

  /**
   * Returns a full URL string for a path.
   *
   * Note: array options have switched order from fromRoute().
   */
  protected function urlFrom(string $route_or_absolute_url, array $options = [], array $route_params = []): string {
    // 'absolute' = FALSE returns path (without scheme), which is fine as a
    // request() argument, but wrong as a value to check RelayState.
    return str_contains($route_or_absolute_url, '/')
      ? Url::fromUri(
        'internal:' . (str_starts_with($route_or_absolute_url, '/') ? $route_or_absolute_url : '/' . $route_or_absolute_url),
        $options + ['absolute' => TRUE]
      )->toString(TRUE)->getGeneratedUrl()
      : Url::fromRoute($route_or_absolute_url, $route_params, $options + ['absolute' => TRUE])->toString(TRUE)->getGeneratedUrl();
  }

  /**
   * Performs a request; checks response status, and contents (if status==302).
   */
  private function checkResponse(
    string $request_path,
    array $parameters,
    // Pass numeric status code IF NOT 302 expected.
    string $expected_redirect_target_or_status,
    // Pas relaystate for login/logout.
    string $expected_relay_state = '',
    string $expected_error_message = '',
    int $expected_error_level = RfcLogLevel::WARNING,
  ): Response {
    $this->testLogger->reset();
    $method = str_contains($request_path, '/acs') ? 'POST' : 'GET';
    $response = $this->request($request_path, $parameters, $method);

    $this->checkLoggedMesssages($expected_error_message, $expected_error_level);
    if (!$expected_error_message) {
      // Be strict now, loosen restriction if necessary.
      $this->assertFalse($this->testLogger->hasRecords(), 'No messages should be logged. Found: ' . json_encode($this->testLogger->records));
    }

    if (is_numeric($expected_redirect_target_or_status)) {
      // Only check response code.
      $this->assertSame((int) $expected_redirect_target_or_status, $response->getStatusCode());
    }
    else {
      // Check response code plus (for login/logout) RelayState.
      $this->assertSame(302, $response->getStatusCode());
      if (!$expected_relay_state) {
        $this->assertSame($expected_redirect_target_or_status, $response->getTargetUrl());
      }
      elseif (!str_contains($request_path, '/acs') && !str_contains($request_path, '/sls')) {
        $this->assertStringStartsWith($expected_redirect_target_or_status, $response->getTargetUrl());
        $url_parts = parse_url($response->getTargetUrl());
        parse_str($url_parts['query'], $query);
        // Be strict now, loosen restriction if necessary.
        $this->assertCount(2, $query);
        $this->assertArrayHasKey('SAMLRequest', $query, "HTTP redirect location must contain SAMLRequest parameter.");
        $this->assertArrayHasKey('RelayState', $query, "HTTP redirect location must contain RelayState parameter.");
        $this->assertSame($expected_relay_state, $query['RelayState'], "RelayState must be '$expected_relay_state'.");
      }
    }

    return $response;
  }

}
