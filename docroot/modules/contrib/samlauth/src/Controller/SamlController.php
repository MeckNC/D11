<?php

namespace Drupal\samlauth\Controller;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\Core\Utility\Error;
use Drupal\Core\Utility\Token;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\samlauth\SamlService;
use Drupal\samlauth\UserVisibleException;
use OneLogin\Saml2\Metadata;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Routing\Route;

/**
 * Returns responses for samlauth module routes.
 */
class SamlController extends ControllerBase {

  use ExecuteInRenderContextTrait;
  use StringTranslationTrait;

  /**
   * Name of the configuration object containing the setting used by this class.
   */
  const CONFIG_OBJECT_NAME = 'samlauth.authentication';

  /**
   * The samlauth SAML service.
   *
   * @var \Drupal\samlauth\SamlService
   */
  protected $saml;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The PathValidator service.
   *
   * @var \Drupal\Core\Path\PathValidatorInterface
   */
  protected $pathValidator;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * The token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The CSRF access check service.
   *
   * Other modules can replace the 'access_check.csrf' service by a class that
   * does not extend the Core class, so this is not typed more specifically.
   *
   * @var \Drupal\Core\Routing\Access\AccessInterface
   */
  protected $csrfAccessCheck;

  /**
   * Constructs a SamlController.
   */
  public function __construct(
    SamlService $saml,
    RequestStack $requestStack,
    $configFactory,
    PathValidatorInterface $pathValidator,
    RendererInterface $renderer,
    Token $token,
    $messenger,
    LoggerInterface $logger,
    $currentUser = NULL,
    ?AccessInterface $csrfAccessCheck = NULL,
  ) {
    $this->saml = $saml;
    $this->requestStack = $requestStack;
    $this->pathValidator = $pathValidator;
    $this->renderer = $renderer;
    $this->token = $token;
    $this->logger = $logger;
    // Set dynamically because already defined (without type specifications).
    $this->setMessenger($messenger);
    $this->configFactory = $configFactory;
    if ($currentUser) {
      $this->currentUser = $currentUser;
    }
    else {
      // ControllerBase::currentUser() gets the service when needed.
      @trigger_error('Calling ' . __METHOD__ . '() without the $currentUser argument is deprecated in samlauth:8.x-3.17 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3643387', E_USER_DEPRECATED);
    }
    if (!$csrfAccessCheck) {
      @trigger_error('Calling ' . __METHOD__ . '() without the $csrfAccessCheck argument is deprecated in samlauth:8.x-3.17 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3643387', E_USER_DEPRECATED);
      // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
      $csrfAccessCheck = \Drupal::service('access_check.csrf');
    }
    $this->csrfAccessCheck = $csrfAccessCheck;
  }

  /**
   * {@inheritdoc}
   *
   * @return static
   *   A new instance. (Remove this and add return type in v4.)
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('samlauth.saml'),
      $container->get('request_stack'),
      $container->get('config.factory'),
      $container->get('path.validator'),
      $container->get('renderer'),
      $container->get('token'),
      $container->get('messenger'),
      $container->get('logger.channel.samlauth'),
      $container->get('current_user'),
      $container->get('access_check.csrf'),
    );
  }

  /**
   * Initiates a SAML2 authentication flow.
   *
   * This route does not log us in (yet); it should redirect to the Login
   * service on the IdP, which should be redirecting back to our ACS endpoint
   * after authenticating the user.
   *
   * @param bool $force_auth
   *   (optional) Tell the IdP to force authentication. This should present an
   *   authentication mechanism to the user even if they are logged in already
   *   from the IdP's viewpoint. It's up to the IdP to actually implement this.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response to send back.
   */
  public function login($force_auth = FALSE) {
    $config = $this->configFactory->get('samlauth.authentication');

    // Derive the path to eventually redirect to (from destination parameter or
    // config) here, so that it can depend on the current path's language.
    // That's impossible to do at the ACS route, which has no language prefix.
    $relay_state_to_set = $this->saml->getRedirectUrl(FALSE, FALSE)->setAbsolute()->toString(TRUE)->getGeneratedUrl();
    if ($config->get('idp_http_binding') === 'post') {
      // Use HTTP-POST binding.
      $render_array = $this->saml->postLogin($relay_state_to_set, [], $force_auth);
      return new Response($this->renderer->render($render_array));
    }
    else {
      // Use HTTP-Redirect binding (default behavior).
      // $function returns a string and supposedly never calls 'external' Drupal
      // code... so it wouldn't need to be executed inside a render context. The
      // standard exception handling does, though.
      $function = function () use ($relay_state_to_set, $force_auth) {
        return $this->saml->login($relay_state_to_set, [], $force_auth);
      };
      // This response redirects to an external URL in all/common cases. We
      // count on the routing.yml to specify that it's not cacheable.
      return $this->getShortenedRedirectResponse($function, $force_auth ? $this->t('initiating SAML login with forced authentication') : $this->t('initiating SAML login'), '<front>');
    }
  }

  /**
   * Initiates a SAML2 authentication flow specifying forced (re)authentication.
   *
   * This is likely only useful for testing; regular users with an active SSO
   * session (at the IdP) in their browser do not usually want to
   * reauthenticate. This route is not mentioned anywhere else.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response to send back.
   */
  public function reauth() {
    return $this->login(TRUE);
  }

  /**
   * Access controller for logout route: checks CSRF token for logged-in users.
   *
   * If applicable, AccessDeniedSubscriber will redirect to a confirm form.
   *
   * This is not implemented simply through a '_csrf_token' requirement on the
   * route, because logged-out users are always granted access.
   *
   * @param \Symfony\Component\Routing\Route $route
   *   The route.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match object to be checked.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account being checked.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   Optional, a request. Only supply this parameter when checking the
   *   incoming request.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   *
   * @see \Drupal\samlauth\EventSubscriber\AccessDeniedSubscriber
   *
   * @todo in v4: change 'is logged into Drupal' to 'has SAML session'.
   *   Maybe (add option to) only allow logout + redirection to SAML IdP if
   *   we actually still have a SAML session.
   * @todo or otherwise: change this to deny unauthenticated users? The logout
   *   (unlike the SLO) endpoint does not need unauthenticated access, right?
   * @todo before changing anything: check direction of #2730351 and related?
   */
  public function logoutAccess(Route $route, RouteMatchInterface $route_match, AccountInterface $account, ?Request $request = NULL) {
    // Like the 'access_check.csrf' (service) check, this one must only be
    // performed on the incoming request. If no request passed, grant access
    // (so e.g. menu links can be rendered).
    if (!isset($request)) {
      $accessResult = AccessResult::allowed();
    }
    elseif ($account->isAuthenticated()) {
      // Reuse csrfAccessCheck::access(). This means: rely on its exact method
      // arguments, whose values are more-or-less hardcoded.
      try {
        $accessResult = $this->csrfAccessCheck->access($route, $request, $route_match);
      }
      catch (\Throwable) {
        $accessResult = AccessResult::forbidden('Unexpected error while calling csrfAccessCheck::access().');
      }
    }
    else {
      $accessResult = AccessResult::allowed()->addCacheContexts(['session.exists']);
    }

    return $accessResult;
  }

  /**
   * Initiates a SAML2 logout flow.
   *
   * According to the SAML spec, this route should not log the user out (yet);
   * it should redirect to the SLO service on the IdP, which should redirect
   * back to /saml/sls (possibly first logging out from other systems first).
   * We consider this not predictable enough, so we do usually log out already.
   *
   * @return \Drupal\Core\Routing\TrustedRedirectResponse
   *   The HTTP response to send back.
   */
  public function logout() {
    // Protect against mainly hook_user_logout causing "leaked metadata".
    $function = function () {
      $relay_state_to_set = $this->saml->getRedirectUrl(TRUE, FALSE)->setAbsolute()->toString(TRUE)->getGeneratedUrl();
      return $this->saml->logout($relay_state_to_set);
    };
    // This response redirects to an external URL in all/common cases. We count
    // on the routing.yml to specify that it's not cacheable.
    return $this->getShortenedRedirectResponse($function, $this->t('initiating SAML logout'), '<front>');
  }

  /**
   * Displays service provider metadata XML for iDP autoconfiguration.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response to send back.
   */
  public function metadata() {
    $config = $this->config(self::CONFIG_OBJECT_NAME);
    try {
      // Undocumented except in our warnings: ?check=0 may output invalid XML.
      $check = $this->requestStack->getCurrentRequest()->query->get('check');
      // Things we need to take into account:
      // - The validUntil and cacheDuration properties are optional in the
      //   SAML spec, but the SAML PHP Toolkit always assigns values. (At the
      //   time of checking: "2 days into the future" and "1 week",
      //   respectively. No reason provided for these figures.)
      // - The only info we can find so far is one hint at wiki.shibboleth.net
      //   MetadataManagementBestPractices: "[cacheDuration] is merely a hint
      //   but metadata expiration [validUntil] is absolute". This matches bug
      //   reports: if we send a validUntil in the past, logins stop working.
      // - We want the HTTP response (with XML contents) to be cacheable
      //   (which, hand-wavy, means 2 things: the Drupal render cache which is
      //   controlled by CacheableResponse, and whatever other HTTP proxies
      //   there may be which are controlled by HTTP headers.) Unlike the
      //   SAML validUntil, we can turn this off for testing.
      // - Once a cacheable response is sent, (we'll assume) we cannot purge it.
      //   Once any response is sent, we cannot purge data from the requester
      //   (IdP).
      // So:
      // - We must make sure no validUntil date in a cached response is ever in
      //   the past - i.e. it must be equal/larger than the response 'expires'
      //   value.
      // - For configuration values, let's make the 'validUntil period'
      //   configurable, plus a checkbox for response caching. Let's set the
      //   response expiry to (validUntil - 10 seconds) to sidestep weird
      //   response delays.
      // - For the cacheDuration value, we don't have much of an idea what is a
      //   good value - except, given the above defaults, it apparently doesn't
      //   matter much if it is a lot higher than validUntil. A cached response
      //   on our side could in extreme circumstances indicate a 'validUntil'
      //   of 10 seconds from now, and a 'cacheDuration' of a week. Is that
      //   bad? Apparently not, if "validUntil is absolute".
      $metadata_valid = $config->get('metadata_valid_secs') ?: Metadata::TIME_VALID;
      $metadata = $this->saml->getMetadata(time() + $metadata_valid, NULL, $check === '0');

      // Default is TRUE for existing installs.
      if ($config->get('metadata_cache_http') ?? TRUE) {
        $response = new CacheableResponse($metadata, 200, ['Content-Type' => 'text/xml']);
        $response->setMaxAge($metadata_valid > 10 ? $metadata_valid - 10 : $metadata_valid);
        // Response should be un-cached if the configured validity increases.
        // Setting a dependency on the whole config is a bit crude but will do.
        $response->addCacheableDependency($config);
      }
      else {
        $response = new Response($metadata, 200, ['Content-Type' => 'text/xml']);
      }
    }
    catch (\Exception $e) {
      // This (invoking the exception handling that executes inside a render
      // context) is an awfully convoluted way of handling the exception - but
      // it reuses code and generates the redirect response in a 'protected'
      // way. (Is it even useful to redirect to the front page with an error
      // message? It will not help non-humans requesting the XML document. But
      // humans checking this path will at least see a better hint of what's
      // going on, than if we just return Drupal's plain general exception
      // response. And rendering an error page without redirecting... seems too
      // much effort.)
      // @todo really, though? Why not just output the response either as
      //   a small plain text or fake XML, containing just the exception text?
      $function = function () use ($e) {
        throw $e;
      };
      $response = $this->getTrustedRedirectResponse($function, $this->t('processing SAML SP metadata'), '<front>');
    }

    return $response;
  }

  /**
   * Implements the Attribute Consumer Service of the SAML SP.
   *
   * The IdP's login service should redirect (in practice: send a POST request
   * to) here.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response to send back.
   */
  public function acs() {
    // We don't necessarily need to wrap our code in a render context: because
    // our redirect is always internal, we could work with a plain
    // non-cacheable RedirectResponse which will not cause a "leaked metadata"
    // exception even if some code leaks metadata. But we'll use the same
    // pattern as our other routes, for consistency/code reuse, and to log more
    // possible 'leaky' code. We count on the routing.yml to specify the
    // response is not cacheable.
    $function = function () {
      $ok = $this->saml->acs();
      return $this->getRedirectUrlAfterProcessing(TRUE, !$ok);
    };
    return $this->getTrustedRedirectResponse($function, $this->t('processing SAML authentication response'), '<front>');
  }

  /**
   * Implements the Single Logout endpoint of the SAML SP.
   *
   * The IdP's single logout service should redirect (or send a POST request
   * to) here. This endpoint performs an intermediate step in the logout flow
   * (before redirecting back to the IdP), or the last step in a flow that was
   * started by logout().
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The HTTP response to send back.
   *
   * @todo in v4.0, rename everything (maybe except for config keys) from SLS
   *   to SLO? "SLS" does not seem to be mentioned anywhere / the term
   *   "Service" is somehow only a part of the ACS acronym, not of SLO.
   */
  public function sls() {
    $function = function () {
      return $this->saml->sls() ?: $this->getRedirectUrlAfterProcessing();
    };
    // This response redirects to an external URL in most cases. (Except for
    // SP-initiated logout that was initially started from this SP, i.e.
    // through the logout() route). We count on the routing.yml to specify that
    // it's not cacheable.
    return $this->getShortenedRedirectResponse($function, $this->t('processing SAML single-logout response'), '<front>');
  }

  /**
   * Redirects to a 'Change Password' URL on the IdP.
   *
   * This is not officially SAML functionality. This route is used on the user
   * account edit form. It's kept accessible to only logged-in users so that
   * the redirect URL cannot be discovered by anonymous users.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   The HTTP response to send back.
   */
  public function changepw() {
    $function = function () {
      $url = $this->config(self::CONFIG_OBJECT_NAME)->get('idp_change_password_service');
      if (!$url) {
        throw new UserVisibleException("Change password service is not available.");
      }
      return $url;
    };
    $response = $this->getTrustedRedirectResponse($function, $this->t('redirecting to changepw URL'), '<front>');
    $response->addCacheableDependency($this->config(self::CONFIG_OBJECT_NAME));
    return $response;
  }

  /**
   * Constructs a full URL from the 'destination' parameter.
   *
   * Also unsets the destination parameter. This is only considered suitable
   * for feeding a URL string into php-saml's login() / logout() methods.
   *
   * @return string|null
   *   The full absolute URL (i.e. our hostname plus the path in the destination
   *   parameter), or NULL if no destination parameter was given. This value is
   *   tuned to what login() / logout() expect for an input argument.
   *
   * @throws \Drupal\samlauth\UserVisibleException
   *   If the destination is disallowed.
   *
   * @deprecated in samlauth:8.x-3.17 and is removed from samlauth:4.0.0. Use
   *   \Drupal\samlauth\SamlService::getRedirectUrl() instead.
   *
   * @see https://www.drupal.org/project/samlauth/issues/3643387
   * @see \Drupal\Core\Security\RequestSanitizer::processParameterBag()
   */
  protected function getUrlFromDestination() {
    @trigger_error(__METHOD__ . '() is deprecated in samlauth:8.x-3.17 and is removed from samlauth:4.0.0. Use \Drupal\samlauth\SamlService::getRedirectUrl() instead. See https://www.drupal.org/project/samlauth/issues/3643387', E_USER_DEPRECATED);
    $destination_url = NULL;
    $request_query_parameters = $this->requestStack->getCurrentRequest()->query;
    $destination = $request_query_parameters->get('destination');
    if ($destination) {
      // Drupal immediately redirects to the path set in the 'destination'
      // parameter (for the current URL being handled). Remove it, to properly
      // redirect to the IdP.
      $request_query_parameters->remove('destination');

      if (UrlHelper::isExternal($destination)) {
        // Disallow redirecting to an external URL after we log in.
        throw new UserVisibleException('Destination URL query parameter must not be external: @destination', ['@destination' => $destination]);
      }

      // When a destination is provided with a starting slash, it is assumed to
      // include the base path already.
      $base_path = $this->requestStack->getCurrentRequest()->getBasePath();
      if (str_starts_with($destination, '/')) {
        if (str_starts_with($destination, $base_path)) {
          // Remove base_path from the destination URI.
          $destination = substr($destination, strlen($base_path));
        }
      }
      else {
        $destination = '/' . $destination;
      }
      $destination_url = Url::fromUri('internal:' . $destination)->setAbsolute()->toString(TRUE)->getGeneratedUrl();
    }

    return $destination_url;
  }

  /**
   * Gets the configured redirect URL, if its evaluation was postponed.
   *
   * A configured login / logout redirect URL that contains tokens is not sent
   * to the IdP as RelayState, because tokens (e.g. [current-user:uid]) must be
   * replaced after the login / logout has finished. In that case,
   * SamlService::getRedirectUrl() sent the default destination instead. If
   * that default destination is returned as RelayState, the configured URL
   * is evaluated here.
   *
   * @param string $url_string
   *   The (safe) RelayState value.
   * @param bool $after_acs
   *   TRUE if an ACS request was just processed.
   *
   * @return \Drupal\Core\Url|null
   *   The URL to redirect to, or NULL if the RelayState should be used.
   */
  protected function getDeferredRedirectUrl(string $url_string, bool $after_acs): ?Url {
    $configured_url = $this->config(self::CONFIG_OBJECT_NAME)->get($after_acs ? 'login_redirect_url' : 'logout_redirect_url');
    if (!$configured_url || !$this->token->scan($configured_url)) {
      return NULL;
    }

    // The default destination was generated in the language of the login /
    // logout request, which is unknown here.
    foreach ($this->languageManager()->getLanguages() as $language) {
      $default_url = Url::fromRoute($after_acs ? 'user.page' : '<front>', [], ['language' => $language])
        ->setAbsolute()->toString(TRUE)->getGeneratedUrl();
      if ($url_string === $default_url) {
        $url = $this->saml->getRedirectUrl(!$after_acs, TRUE);
        return $url->isExternal() ? $url : $url->setOption('language', $language);
      }
    }

    return NULL;
  }

  /**
   * Returns a URL to redirect to.
   *
   * This should be called only after processing a LoginResponse/LogoutResponse.
   * (A LogoutRequest would usually contain a RelayState that leads back to the
   * IdP, in which case this method will not be called.)
   *
   * Arriving here after a login attempt failed, is very rare. Usually, failed
   * logins result in an exception, caught in Trait::getTrustedRedirectResponse
   * -> static::handleExceptionInRenderContext().
   *
   * @param bool $after_acs
   *   (Optional) TRUE if an ACS request was just processed.
   * @param bool $ignore_relay_state
   *   (Optional) TRUE if the RelayState parameter in the current request
   *   should not be used.
   *
   * @return \Drupal\Core\Url
   *   The URL to redirect to.
   *
   * @todo in v4: finish refactoring: move this + ensureSafeRelayState() into
   *    SamlService::getRedirectUrl().
   */
  protected function getRedirectUrlAfterProcessing($after_acs = FALSE, $ignore_relay_state = FALSE) {
    $url_object = NULL;
    if (!$ignore_relay_state) {
      // Get RelayState from POST or GET request. (In practice, the ACS always
      // gets a POST request and the SLO endpoint depends on the type of single
      // logout. But there's no harm in looking at either, allowing for strange
      // IdP implementations.)
      $request = $this->requestStack->getCurrentRequest();
      $relay_state = $request->request->get('RelayState') ?? $request->query->get('RelayState');
      if ($relay_state) {
        // Check relay state URL; if it's unsafe (i.e. '' returned) then
        // fall back to the default (in config or hardcoded).
        $url_string = $this->ensureSafeRelayState($relay_state, $after_acs);
        if ($url_string) {
          // If a destination parameter was set by other code in e.g. a login /
          // logout hook, suppress it.
          // @todo when supporting >= D11, inject @redirect_response_subscriber
          //   and call setIgnoreDestination() instead of the below. (#2950883)
          $request_query_parameters = $this->requestStack->getCurrentRequest()->query;
          $destination = $request_query_parameters->get('destination');
          if ($destination) {
            $request_query_parameters->remove('destination');
          }

          if ($deferred_url = $this->getDeferredRedirectUrl($url_string, $after_acs)) {
            $url_object = $deferred_url;
          }
          elseif (
            $after_acs
            && $this->currentUser()->isAuthenticated()
            && $url_string == Url::fromRoute('user.page')->setAbsolute()->toString(TRUE)->getGeneratedUrl()
          ) {
            // Shortcut: redirect to /user/UID instead of /user (which would
            // immediately redirect again). This was/is done in all v3.x, but
            // does not work for non-default language URLs (for simplicity).
            // Maybe this should just be removed, and we should just do the
            // extra redirect always - like the Drupal login form does too.
            $url_object = Url::fromRoute('entity.user.canonical', ['user' => $this->currentUser()->id()]);
          }
          else {
            // For clarity: this call never blocked RelayStates in practice,
            // because they've always been a full URL (which are blocked by
            // ensureSafeRelayState() if invalid). It only blocked/blocks
            // - invalid paths in a config value, which is now done in
            //   getRedirectUrl();
            // - in theory: RelayStates being invalid relative URLs, meaning the
            //   IdP changed/ignored the value passed by the samlauth module.
            // During a refactor, this behavior wasn't changed (yet?), but
            // there's nothing fundamentally wrong with returning an invalid
            // path in the RedirectResponse and letting Drupal respond with a
            // 403, instead of silently redirecting somewhere else.
            $url_object = UrlHelper::isExternal($url_string)
              ? Url::fromUri($url_string)
              : $this->pathValidator->getUrlIfValidWithoutAccessCheck($url_string);
            if (!$url_object) {
              $this->logger->warning('@urltype is not a valid path; falling back to default.', [
                '@urltype' => 'RelayState',
              ]);
            }
          }
        }
      }
    }

    if (!$url_object) {
      // Get default (from config, or just hardcoded default) redirect path.
      $url_object = $this->saml->getRedirectUrl(!$after_acs, TRUE);
    }

    return $url_object;
  }

  /**
   * Checks a relay state URL for safety.
   *
   * A relay state can be unsafe if it was set explicitly (misconfigured?) by
   * the IdP, or if a request from the /saml/login endpoint was intercepted and
   * altered (e.g. by forwarding it in an email).
   *
   * This method should be called when a login/logout process is fully finished.
   * When the IdP redirects back to itself during a multi-site process (i.e.
   * while sending a LogoutRequest to us), the relay state is ignored.
   *
   * Note safety !== existence. Nonexistent URLs / paths are deemed 'safe'
   * if no other logic regards it unsafe.
   *
   * While not 100% guaranteed, this protected method is likely to keep
   * existing over major versions. Systems which need nonstandard checks, can
   * modify the acs / sls routes to a child class that overrides this method.
   * When returning an empty string, the caller just redirects to a default URL
   * instead. If you must, you can throw an exception; see
   * handleExceptionInRenderContext() for how these are handled.
   *
   * @param string $relay_state
   *   The relay state to check.
   * @param bool $after_acs
   *   (Optional) TRUE if an ACS request was just processed.
   *
   * @return string
   *   A safe URL (likely the unchanged input parameter), or empty string to
   *   indicate that the caller should take appropriate action.
   */
  protected function ensureSafeRelayState(string $relay_state, bool $after_acs = FALSE): string {
    $safe_url = '';
    $absolute = UrlHelper::isExternal($relay_state);
    if (!UrlHelper::isValid($relay_state, $absolute)) {
      $this->logger->warning('Invalid RelayState parameter found in request; ignoring: @relaystate', ['@relaystate' => $relay_state]);
    }
    else {
      // Only allow hostnames set as trusted hosts. If no trusted hosts are
      // set (which is unlikely because this prompts an error in the Core status
      // report), then only allow the hostname from the current request.
      // @todo remove the config option in v4.x (always check trusted_host_patterns).
      //   also: replace base_url by router.request_context everywhere.
      $safe = !$absolute || $this->config(self::CONFIG_OBJECT_NAME)->get('bypass_relay_state_check');
      if (!$safe) {
        $trusted_patterns = Settings::get('trusted_host_patterns');
        if ($trusted_patterns) {
          $redirect_host = parse_url($relay_state, PHP_URL_HOST);
          foreach ($trusted_patterns as $pattern) {
            if (preg_match("[$pattern]i", $redirect_host)) {
              $safe = TRUE;
              break;
            }
          }
        }
        else {
          $safe = UrlHelper::externalIsLocal($relay_state, $GLOBALS['base_url']);
        }
        if (!$safe) {
          $this->logger->warning('Untrusted external RelayState parameter found in request; ignoring: @relaystate', ['@relaystate' => $relay_state]);
        }
      }
      if ($safe) {
        $safe_url = $relay_state;
        // Prevent redirection back to a SAML endpoint -> the IdP right after
        // processing. This used to happen, doesn't anymore, but is still kept,
        // to catch possible custom code/IdP misconfiguration of RelayState.
        // Include user/logout because it could have SAML logout behavior
        // attached (depending on config), and also because it's always useless.
        $path = '/' . parse_url($relay_state, PHP_URL_PATH);
        foreach ([
          // Allow redirect to login immediately after logout.
          ['saml/login', TRUE],
          ['saml/reauth', TRUE],
          'saml/logout',
          'user/logout',
        ] as $sub_path) {
          // Assume any first part of $path can be language prefix.
          if (is_array($sub_path)
            ? $after_acs == $sub_path[1] && str_ends_with($path, $sub_path[0])
            : str_ends_with($path, $sub_path)
          ) {
            $safe_url = '';
            break;
          }
        }
      }
    }

    return $safe_url;
  }

  /**
   * Gets a redirect response and modifies it a bit.
   *
   * Split off from getTrustedRedirectResponse() because that's in a trait.
   *
   * @param callable $callable
   *   Callable.
   * @param string $while
   *   Description of when we're doing this, for error logging.
   * @param string $redirect_route_on_exception
   *   Drupal route name to redirect to on exception.
   *
   * @return \Drupal\Core\Routing\TrustedRedirectResponse
   *   A response object.
   */
  protected function getShortenedRedirectResponse(callable $callable, $while, $redirect_route_on_exception) {
    $response = $this->getTrustedRedirectResponse($callable, $while, $redirect_route_on_exception);
    // Symfony RedirectResponses set a HTML document as content, which is going
    // to be ugly with our long URLs. Almost noone sees this content for a
    // HTTP redirect, but still: overwrite it with a similar HTML document that
    // doesn't include the URL parameter blurb in the rendered parts.
    $url = $response->getTargetUrl();
    $pos = strpos($url, '?');
    $shortened_url = $pos ? substr($url, 0, $pos) : $url;
    // Almost literal copy from RedirectResponse::setTargetUrl():
    $response->setContent(
      sprintf('<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8" />
        <meta http-equiv="refresh" content="0;url=%1$s" />

        <title>Redirecting to %2$s</title>
    </head>
    <body>
        Redirecting to <a href="%1$s">%2$s</a>.
    </body>
</html>', htmlspecialchars($url, ENT_QUOTES, 'UTF-8'), $shortened_url));

    return $response;
  }

  /**
   * {@inheritdoc}
   *
   * @return \Drupal\Core\Url|string
   *   URL to redirect to.
   *
   * @todo in 4.x, always throw; move our own error handling into
   *   AccessDeniedSubscriber. This means the situation of error_throw=TRUE
   *   will become standard.
   *   It would be nice to first do some investigation if contrib modules doing
   *   error redirection (customerror / error_redirect?) are mature / have good
   *   code, before doing this. If so, we can safely get rid of the
   *   'error_redirect_url' setting and recommend installing a module if this
   *   functionality is needed. (We should also think about multilanguage
   *   issues, which are not covered yet by this method.)
   */
  protected function handleExceptionInRenderContext(\Exception $exception, $default_redirect_route, $while = '') {
    if ($exception instanceof TooManyRequestsHttpException) {
      // If this ever happens, don't spend time on a RedirectResponse (when the
      // redirected page will need to spend time rendering the page that
      // includes an error message. Throwing an exception here will fall
      // through to the Symfony HttpKernel - and unfortunately for us, Drupal's
      // CustomPageExceptionHtmlSubscriber will intercept the response handling
      // and redirect anyway, unless we intercept it first in our own
      // AccessDeniedSubscriber.)
      throw $exception;
    }

    if ($exception instanceof EntityStorageException) {
      // When creating a new user during login, the USER_SYNC event is
      // dispatched during user save, and SqlContentEntityStorage::save()
      // wraps any exception thrown in a EntityStorageException. Unwrap it.
      $exception = $exception->getPrevious();
    }

    $config = $this->config(self::CONFIG_OBJECT_NAME);
    // This config value (possibly together with 'error_redirect_url') will
    // likely be removed in the 4.x version of the module - and we'll always
    // throw an exception for errors. (This module's default error handling
    // will then be in an event subscriber which can more easily be
    // overridden. For now, explicitly set 'error_throw' if you want to
    // have your own event subscriber catch handle the error on a
    // KernelEvents::EXCEPTION event - see AccessDeniedSubscriber for example.)
    if ($config->get('error_throw')) {
      throw new AccessDeniedHttpException($exception->getMessage(), $exception);
    }
    if ($exception instanceof UserVisibleException || $config->get('debug_display_error_details')) {
      // Show the full error on screen; also log, but with lowered severity.
      // Assume we don't need the "while" part for a user visible error because
      // it's likely to not fully match the detailed message.
      $this->messenger->addError($exception->getMessage());
      if ($exception instanceof UserVisibleException) {
        // Log original data; the backend is meant to translate during output.
        $this->logger->warning($exception->getOriginalMessage(), $exception->getReplacements());
      }
      else {
        // Use same format for logging as Drupal's ExceptionLoggingSubscriber
        // except also specify where the error was encountered.
        $error = Error::decodeException($exception);
        unset($error['severity_level']);
        $error['@while'] = $while;
        $this->logger->warning('%type encountered during @while: @message in %function (line %line of %file).', $error);
      }
    }
    else {
      // Don't expose the error to prevent information leakage; the user likely
      // can't do much with it anyway. But hint that more details are available.
      // There's no perfect solution for a translatable message here:
      // - not translating an English $while will be strange for the UI message,
      //   which will have some English in the middle of a translated message.
      // - interpolating $while in the message to be translated, or having
      //   t($while) as an argument in the addError(), is against Drupal
      //   standards; it means that message-extraction tools will not pick up
      //   the right message to translate.
      // So instead, $while (the argument to getTrustedRedirectResponse() calls)
      // is pre-translated. Mostly equal to the default site language, but
      // might be the logged-in user language for logout/sls.
      $this->messenger->addError($this->t('Error encountered during @while; details have been logged.', ['@while' => $while]));
      $error = Error::decodeException($exception);
      unset($error['severity_level']);
      // Pre-translated string stored as context parameter. There's no good way
      // to handle this.
      $error['@while'] = $while;
      $this->logger->warning('%type encountered during @while: @message in %function (line %line of %file).', $error);
    }

    // Get error URL.
    $url = $config->get('error_redirect_url');
    $url_object = NULL;
    if ($url) {
      $url = $this->token->replace($url);
      $url_object = $this->pathValidator->getUrlIfValidWithoutAccessCheck($url);
      if (empty($url_object)) {
        $this->getLogger('samlauth')->warning("The Error Redirect URL is not a valid path; falling back to provided route @route.", ['@route' => $default_redirect_route]);
      }
    }

    if (empty($url_object)) {
      $url_object = Url::fromRoute($default_redirect_route);
    }
    return $url_object;
  }

}
