<?php

namespace Drupal\samlauth;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\Core\Utility\Token;
use Drupal\externalauth\AuthmapInterface;
use Drupal\externalauth\ExternalAuth;
use Drupal\key\KeyRepositoryInterface;
use Drupal\samlauth\Event\SamlauthEvents;
use Drupal\samlauth\Event\SamlauthLibraryConfigAlterEvent;
use Drupal\samlauth\Event\SamlauthUserLinkEvent;
use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\user\LogoutFinalizer;
use Drupal\user\UserInterface;
use OneLogin\Saml2\Auth;
use OneLogin\Saml2\AuthnRequest;
use OneLogin\Saml2\Constants as SamlConstants;
use OneLogin\Saml2\Error as SamlError;
use OneLogin\Saml2\Utils as SamlUtils;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Governs communication between the SAML toolkit and the IdP / login behavior.
 *
 * There's no formal interface here, only a promise to not change things in
 * breaking ways in the 3.x releases. The division in responsibilities between
 * this class and SamlController (which calls most of its public methods) is
 * partly arbitrary. It's roughly:
 * - Controller contains code dealing with redirects, done after processing;
 * - SamlService contains the rest of the logic, plus a global method for
 *   deriving the redirect URLs (because that needs to be called from a confirm
 *   form too).
 * Code will likely be moved around to new classes in 4.x.
 */
class SamlService {
  use StringTranslationTrait;

  const NAMEID_MOCK_ATTRIBUTE_NAME = '!nameid';

  /**
   * The lifetime, in seconds, of a used assertion ID without expiry time.
   *
   * Assertion IDs are stored to detect replayed authentication responses. They
   * are normally kept until the assertion's NotOnOrAfter time; this lifetime
   * is used if the assertion does not specify one.
   */
  const ASSERTION_ID_FALLBACK_LIFETIME = 3600;

  /**
   * Auth objects (usually 0 or 1) representing the current request state.
   *
   * @var \OneLogin\Saml2\Auth[]
   */
  protected $samlAuth;

  /**
   * Private store for SAML session data.
   *
   * @var \Drupal\Core\TempStore\PrivateTempStore
   */
  protected $privateTempStore;

  /**
   * The Key repository service.
   *
   * This is set when the key module is installed. (Not when the key_asymmetric
   * module is installed. The latter is necessary for entering public/private
   * keys but reading them will work fine without it, it seems.)
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected $keyRepository;

  /**
   * The ExternalAuth service.
   *
   * @var \Drupal\externalauth\ExternalAuth
   */
  protected $externalAuth;

  /**
   * The Authmap service.
   *
   * @var \Drupal\externalauth\AuthmapInterface
   */
  protected $authmap;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The EntityTypeManager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * A logger instance.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The event dispatcher.
   *
   * @var \Symfony\Component\EventDispatcher\EventDispatcherInterface
   */
  protected $eventDispatcher;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The flood service.
   *
   * @var \Drupal\Core\Flood\FloodInterface
   */
  protected $flood;

  /**
   * The current user service.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The path validator.
   *
   * @var \Drupal\Core\Path\PathValidatorInterface
   */
  protected $pathValidator;

  /**
   * The token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * The expirable key-value store factory.
   *
   * @var \Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface
   */
  protected $keyValueExpirable;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * Constructs a new SamlService.
   */
  public function __construct(
    ExternalAuth $externalAuth,
    AuthmapInterface $authmap,
    ConfigFactoryInterface $configFactory,
    EntityTypeManagerInterface $entityTypeManager,
    // @todo Fix this apparent antipattern (despite Core doing it too; inject
    //   loggerFactory instead). Also fix privateTempStore vs factory?
    LoggerInterface $logger,
    EventDispatcherInterface $eventDispatcher,
    RequestStack $requestStack,
    PrivateTempStoreFactory $temp_store_factory,
    FloodInterface $flood,
    AccountInterface $currentUser,
    MessengerInterface $messenger,
    TranslationInterface $translation,
    ?PathValidatorInterface $pathValidator = NULL,
    ?Token $token = NULL,
    ?KeyValueExpirableFactoryInterface $keyValueExpirable = NULL,
    ?TimeInterface $time = NULL,
  ) {
    $this->externalAuth = $externalAuth;
    $this->authmap = $authmap;
    $this->configFactory = $configFactory;
    $this->entityTypeManager = $entityTypeManager;
    $this->logger = $logger;
    $this->eventDispatcher = $eventDispatcher;
    $this->requestStack = $requestStack;
    $this->flood = $flood;
    $this->currentUser = $currentUser;
    $this->messenger = $messenger;
    $this->pathValidator = $pathValidator;
    $this->token = $token;
    $this->keyValueExpirable = $keyValueExpirable;
    $this->time = $time;
    if (!$this->pathValidator) {
      @trigger_error('Calling ' . __METHOD__ . '() without the $pathValidator argument is deprecated in samlauth:8.x-3.15 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3413634', E_USER_DEPRECATED);
      // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
      $this->pathValidator = \Drupal::service('path.validator');
    }
    if (!$this->token) {
      @trigger_error('Calling ' . __METHOD__ . '() without the $token argument is deprecated in samlauth:8.x-3.15 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3413634', E_USER_DEPRECATED);
      // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
      $this->token = \Drupal::service('token');
    }
    if (!$this->keyValueExpirable) {
      @trigger_error('Calling ' . __METHOD__ . '() without the $keyValueExpirable argument is deprecated in samlauth:8.x-3.15 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3413634', E_USER_DEPRECATED);
      // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
      $this->keyValueExpirable = \Drupal::service('keyvalue.expirable');
    }
    if (!$this->time) {
      @trigger_error('Calling ' . __METHOD__ . '() without the $time argument is deprecated in samlauth:8.x-3.15 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3413634', E_USER_DEPRECATED);
      // @phpstan-ignore globalDrupalDependencyInjection.useDependencyInjection
      $this->time = \Drupal::service('datetime.time');
    }
    $this->privateTempStore = $temp_store_factory->get('samlauth');
    $this->setStringTranslation($translation);
    $config = $this->configFactory->get('samlauth.authentication');
    // setProxyVars lets the SAML PHP Toolkit use 'X-Forwarded-*' HTTP headers
    // for identifying the SP URL, but we should pass the Drupal/Symfony base
    // URL to into the toolkit instead. That uses headers/trusted values in the
    // same way as the rest of Drupal (as configured in settings.php).
    // @todo remove this in v4.x
    if ($config->get('use_proxy_headers') && !$config->get('use_base_url')) {
      // Use 'X-Forwarded-*' HTTP headers for identifying the SP URL.
      SamlUtils::setProxyVars(TRUE);
    }
  }

  /**
   * Set the Key repository service.
   *
   * This has a separate setter (unlike all other constructor orguments)
   * because it's an optional dependency / the interface may not exist.
   *
   * @param \Drupal\key\KeyRepositoryInterface $key_repository
   *   the Key repository service.
   */
  public function setKeyRepository(KeyRepositoryInterface $key_repository) {
    $this->keyRepository = $key_repository;
  }

  /**
   * Gets a URL to add as RelayState / to redirect to after Drupal login-logout.
   *
   * This is used by both the login/logout endpoints (to get a RelayState value
   * to add to the SAML message, before redirecting to the IdP), and the acs/
   * sls endpoints (to construct a RedirectResponse, likely using the
   * same RelayState value as received back from the IdP).
   *
   * Also unsets the 'destination' parameter in the query, so that the
   * redirect (to the IdP or RelayState-specified URL) happens correctly. (This
   * method is assumed to be by SAML login/logout routes.)
   *
   * Strange method name: the config/defaults were added later, to fix
   * multilanguage issues.
   *
   * @param bool $flow_is_logout
   *   Which flow: FALSE = login flow, TRUE = logout flow.
   * @param bool $returned_from_idp
   *   Which flow state: FALSE = before redirecting to IdP, FALSE = after.
   *
   * @todo in v4: finish refactoring: move the remaining (shortened)
   *   getRedirectUrlAfterProcessing() code into here.
   *
   * @todo Reevaluate the decision to send RelayState always as absolute URL.
   *   (Doesn't seem to have been made consciously - except maybe to follow the
   *   SAML toolkit's default behavior.)
   */
  public function getRedirectUrl(bool $flow_is_logout, bool $returned_from_idp): Url {
    $url = NULL;
    // After return from IdP, IF no RelayState set, keep the 'destination' and
    // let Core act on it. (It's most likely set by hook_user_login, highly
    // unlikely to be set in a GET request to the SLS endpoint.)
    if (!$returned_from_idp) {
      // Assume 'destination' is already sanitized (and not external), enforced
      // by RequestSanitizer::processParameterBag(), called by DrupalKernel.
      $request_query_parameters = $this->requestStack->getCurrentRequest()->query;
      $destination = $request_query_parameters->get('destination');
      if ($destination) {
        // Drupal immediately redirects to the path set in the 'destination'
        // parameter (for the current URL being handled). Remove it, to
        // properly redirect to the IdP.
        // @todo when supporting >= D11, inject @redirect_response_subscriber
        //   and suppress using setIgnoreDestination(). (#2950883)
        $request_query_parameters->remove('destination');

        // Assume destination can include the base path, which therefore must
        // be stripped before processing, ONLY if it has a starting slash.
        // This is unspecified / possibly-changing Core behavior; see also:
        // https://drupal.org/i/2939159 / https://drupal.org/i/2418219.
        if (str_starts_with($destination, '/')) {
          $base_path = $this->requestStack->getCurrentRequest()->getBasePath();
          if (str_starts_with($destination, $base_path)) {
            $destination = substr($destination, strlen($base_path));
          }
        }
        else {
          $destination = '/' . $destination;
        }
        // A reminder: this works for unknown paths too; those don't get path
        // processing applied.
        $url = Url::fromUri('internal:' . $destination);
      }
    }

    // Get URL from config, unless ACS failed to log in.
    if (!$url && !($returned_from_idp && !$flow_is_logout && !$this->currentUser->isAuthenticated())) {
      $destination = $this->configFactory->get('samlauth.authentication')
        ->get($flow_is_logout ? 'logout_redirect_url' : 'login_redirect_url');
      // Tokens (e.g. [current-user:uid]) must be replaced after the login /
      // logout has finished, like was done until v3.14. So before redirecting
      // to the IdP, skip a value containing tokens; the default destination
      // is sent as RelayState, and the configured value is evaluated after
      // returning from the IdP. See SamlController::getDeferredRedirectUrl().
      if ($destination && !$returned_from_idp && $this->token->scan($destination)) {
        $destination = NULL;
      }
      if ($destination) {
        // @todo in v4: remove token replacement. I introduced it in #2670118
        //   (2017), but its usefulness is disputable since I never even fed
        //   'user' context into the call. Its removal has been announced in
        //   README.md for years.
        if (isset($this->token)) {
          $destination = $this->token->replace($destination);
        }
        // Internal inconsistency in this module:
        // - The destination can handle unknown paths. (Comments in controller
        //   code have stated for years that they were disallowed, but the code
        //   didn't work for absolute URLs with the 'destination' parameter.)
        // - Unknown paths in the config value are disallowed. (Check is done
        //   in the config form and in post-ACS processing.)
        // When adding pre-ACS handling of the config value here, this
        // behavior wasn't changed. (Yet? There's nothing against passing an
        // invalid path to the IDP / RedirectResponse and letting Drupal
        // respond with a 403, instead of silently redirecting somewhere else.)
        $url = UrlHelper::isExternal($destination)
          ? Url::fromUri($destination)
          : $this->pathValidator?->getUrlIfValidWithoutAccessCheck($destination);
        if (!$url) {
          $this->logger->warning('@urltype is not a valid path; falling back to default.', [
            // These terms are now not translatable. Oh, well.
            '@urltype' => $flow_is_logout ? 'Logout Redirect URL' : 'Login Redirect URL',
          ]);
        }
      }
    }

    if (!$url) {
      // Default hardcoded route.
      if ($this->currentUser->isAuthenticated() && $returned_from_idp) {
        // This shouldn't happen in practice because the RelayState should
        // always be set in this after-ACS-processing case.
        $url = Url::fromRoute('entity.user.canonical', ['user' => $this->currentUser->id()]);
      }
      else {
        // When redirecting to the IdP login endpoint, set RelayState to /user.
        // We don't know yet if Drupal login will succeed, but it's the only
        // chance to set a language-dependent path.
        $url = Url::fromRoute($flow_is_logout || $returned_from_idp ? '<front>' : 'user.page');
      }
    }

    return $url;
  }

  /**
   * Show metadata about the local sp. Use this to configure your saml2 IdP.
   *
   * @param int|null $validity
   *   (Optional) 'validUntil' property of the metadata (which is a date, not
   *   an interval) will be this many seconds into the future. If left empty,
   *   the SAML PHP Toolkit will assign a value.
   * @param int|null $cache_duration
   *   (Optional) number of seconds used for the 'cacheDuration' property of
   *   the metadata. If left empty, the SAML PHP Toolkit will assign a value.
   * @param bool $allow_invalid
   *   (Optional) also return metadata if it cannot be validated.
   *
   * @return mixed
   *   XML string representing metadata.
   *
   * @throws \OneLogin\Saml2\Error
   *   If the metatdad is invalid.
   */
  public function getMetadata($validity = NULL, $cache_duration = NULL, bool $allow_invalid = FALSE) {
    // It's actually strange how we need to instantiate an Auth object when
    // we only need the Settings object. We may refactor that when refactoring
    // getSamlAuth().
    $settings = $this->getSamlAuth('metadata')->getSettings();
    $metadata = $settings->getSPMetadata(FALSE, $validity, $cache_duration);
    if (!$allow_invalid) {
      $errors = $settings->validateMetadata($metadata);

      if ($errors) {
        // There's usually only one error which is a non-descriptive small
        // string. In some cases, add our own descriptions.
        if (in_array('invalid_xml', $errors, TRUE)) {
          // The library's Utils::validateXML() calls libxml_get_errors() and
          // outputs to syslog. Let's repeat that to our own logger. They may
          // be very long, e.g. contain text contents of an invalid key/cert.
          if (function_exists('libxml_get_errors')) {
            $xml_errors = libxml_get_errors();
            if ($xml_errors) {
              foreach ($xml_errors as $xml_error) {
                $this->logger->error('XML validation error code @code, level @level, line/col @line/@column: @message', [
                  '@code' => $xml_error->code,
                  '@level' => $xml_error->level,
                  '@line' => $xml_error->line,
                  '@column' => $xml_error->column,
                  '@message' => $xml_error->message,
                ]);
              }
              $errors[] = 'detailed XML errors are logged';
            }
            else {
              // Impossible?
              $errors[] = 'no detailed XML errors known';
            }
          }
          else {
            $errors[] = 'unable to get detailed XML errors';
          }
        }
        $errors[] = 'add ?check=0 to see the invalid metadata.';
        throw new SamlError('Invalid SP metadata: ' . implode(', ', $errors), SamlError::METADATA_SP_INVALID);
      }
    }
    return $metadata;
  }

  /**
   * Initiates a SAML2 authentication flow and redirects to the IdP.
   *
   * @param string $return_to
   *   (optional) The path to return the user to after successful processing by
   *   the IdP. Can be an absolute URL or a relative 'actual Drupal path';
   *   should not be a Drupal menu path, because that can contain arbitrary
   *   characters which can be seen as 'invalid'.
   * @param array $parameters
   *   (optional) Extra query parameters to add to the returned redirect URL.
   * @param bool $force_auth
   *   (optional) Tell the IdP to force authentication. This should present an
   *   authentication mechanism to the user even if they are logged in already
   *   from the IdP's viewpoint. It's up to the IdP to actually implement this.
   *
   * @return string
   *   The URL of the single sign-on service to redirect to, including query
   *   parameters.
   *
   * @see \Drupal\Component\Utility\UrlHelper::isValid()
   */
  public function login($return_to = NULL, array $parameters = [], $force_auth = FALSE) {
    $config = $this->configFactory->get('samlauth.authentication');
    $url = $this->getSamlAuth('login')->login($return_to, $parameters, $force_auth, FALSE, TRUE, $config->get('request_set_name_id_policy') ?? TRUE);
    if ($config->get('debug_log_saml_out')) {
      $this->logger->debug('Sending SAML authentication request: <pre>@message</pre>', ['@message' => $this->getSamlAuth('login')->getLastRequestXML()]);
    }
    return $url;
  }

  /**
   * Initiates a SAML2 authentication flow via HTTP-POST binding.
   *
   * @param string $return_to
   *   (optional) The path to return the user to after a successful login. If
   *   not specified, the user will be redirected to the front page.
   * @param array $parameters
   *   (optional) Extra query parameters to add to the returned redirect URL.
   * @param bool $force_auth
   *   (optional) Tell the IdP to force authentication. This should present an
   *   authentication mechanism to the user even if they are logged in already
   *   from the IdP's viewpoint. It's up to the IdP to actually implement this.
   *
   * @return array
   *   The render array for self-posting HTML Form.
   */
  public function postLogin($return_to = NULL, array $parameters = [], $force_auth = FALSE) {
    $config = $this->configFactory->get('samlauth.authentication');
    $auth = $this->getSamlAuth('login');
    $settings = $auth->getSettings();
    $security = $settings->getSecurityData();
    $request = new AuthnRequest($settings, $force_auth, FALSE, $config->get('request_set_name_id_policy') ?? TRUE);

    $requestXML = $request->getXML();
    if (isset($security['authnRequestsSigned']) && $security['authnRequestsSigned']) {
      $requestXML = SamlUtils::addSign($requestXML, $settings->getSPkey(), $settings->getSPcert(), $security['signatureAlgorithm']);
    }

    $samlRequest = base64_encode($requestXML);

    $parameters['SAMLRequest'] = $samlRequest;
    if (!empty($return_to)) {
      $parameters['RelayState'] = $return_to;
    }

    if ($config->get('debug_log_saml_out')) {
      $this->logger->debug('Sending SAML authentication request (HTTP-POST Binding): <pre>@message</pre>', ['@message' => $requestXML]);
    }

    return [
      '#theme' => 'samlauth_http_post_binding',
      '#sso_url' => $auth->getSSOurl(),
      '#inputs' => $parameters,
    ];
  }

  /**
   * Processes a SAML response (Assertion Consumer Service).
   *
   * First checks whether the SAML request is OK, then takes action on the
   * Drupal user (logs in / maps existing / create new) depending on attributes
   * sent in the request and our module configuration.
   *
   * @return bool
   *   TRUE if the response was correctly processed; FALSE if an error was
   *   encountered while processing but there's a currently logged-in user and
   *   we decided not to throw an exception for this case.
   *
   * @throws \Exception
   */
  public function acs() {
    $config = $this->configFactory->get('samlauth.authentication');
    $max_bytes = $config->get('idp_message_max_size');
    if ($max_bytes > 0) {
      $request = $this->requestStack->getCurrentRequest();
      $len = strlen($request->request->get('SAMLResponse') ?? '');
      if ($len > $max_bytes) {
        throw new \RuntimeException("Length of base64-encoded SAML Response ($len) is larger than allowed $max_bytes bytes.");
      }
    }
    if ($config->get('debug_log_in')) {
      if (isset($_POST['SAMLResponse'])) {
        $response = base64_decode($_POST['SAMLResponse']);
        if ($response) {
          $this->logger->debug("ACS received 'SAMLResponse' in POST request (base64 decoded): <pre>@message</pre>", ['@message' => $response]);
        }
        else {
          $this->logger->warning("ACS received 'SAMLResponse' in POST request which could not be base64 decoded: <pre>@message</pre>", ['@message' => $_POST['SAMLResponse']]);
        }
      }
      else {
        // Continue and let Saml2\Auth throw the error after logging. Not sure
        // if we should be more detailed...
        $this->logger->warning("HTTP request to ACS is not a POST request, or contains no 'SAMLResponse' parameter.");
      }
    }

    // Perform flood control. This is not to guard against failed login
    // attempts per se; that is the IdP's job. It's just protection against
    // a flood of bogus (DDoS-like) requests because this route performs
    // computationally expensive operations. So: just IP based flood control,
    // using the limit / window values that Core uses for regular login.
    $flood_config = $this->configFactory->get('user.flood');
    if (!$this->flood->isAllowed('samlauth.failed_login_ip', $flood_config->get('ip_limit'), $flood_config->get('ip_window'))) {
      throw new TooManyRequestsHttpException(NULL, 'Access is blocked because of IP based flood prevention.');
    }

    // Process the ACS response message and check if we can derive a linked
    // account, but don't process errors yet. (The following code is a kludge
    // because we may need the linked account / may ignore errors later.)
    try {
      $this->processLoginResponse();
    }
    catch (\Exception $acs_exception) {
    }
    $account = $unique_id = NULL;
    if (!isset($acs_exception)) {
      $unique_id = $this->getAttributeByConfig('unique_id_attribute');
      if (isset($unique_id)) {
        $account = $this->externalAuth->load($unique_id, 'samlauth') ?: NULL;
      }
    }

    if ($this->currentUser->isAuthenticated()) {
      // Either keep current user and let the caller continue (normally or
      // 'error path', depending on $acs_exception), or log out so that we can
      // log a different user in.
      $continue_logged_in = FALSE;
      if (isset($account) && $account->id() === $this->currentUser->id()) {
        // Telling the user that we were already logged in likely isn't useful.
        // (Core's user/reset link isn't a good comparison: it always logs the
        // user out and presents the "Reset password" form with a login button.
        // 'drush uli' links, at least on D7, display an info message "please
        // reset your password" because they land on the user edit form.)
        $continue_logged_in = TRUE;
      }
      elseif (!$config->get('logout_different_user')) {
        // Message similar to when a user/reset link is followed.
        $this->messenger->addWarning($this->t('Another user (%other_user) is already logged into the site in this browser, but you tried to log in as user %login_user through an external authentication provider. Please <a href=":logout">log out</a> and try again.', [
          '%other_user' => $this->currentUser->getAccountName(),
          '%login_user' => $account ? $account->getAccountName() : '?',
          // Point to /user/logout rather than /saml/logout because we don't
          // want to make people log out from all their logged-in sites.
          ':logout' => Url::fromRoute('user.logout')->toString(),
        ]));
        $continue_logged_in = TRUE;
      }
      if ($continue_logged_in) {
        // The currently authenticated user can stay logged in, even when ACS
        // processing failed; redirect to the regular post-login page. Still,
        // log the error when processing failed.
        if (isset($acs_exception)) {
          $this->logger->notice('ACS failed, while previous user @other_user continues being logged in: @message.', [
            '@other_user' => $this->currentUser->getAccountName(),
            '@message' => $acs_exception->getMessage(),
          ]);
        }
        return !isset($acs_exception);
      }

      if (isset($acs_exception)) {
        // Don't log out of the current account, but clearly indicate that it's
        // still logged in. And throw/redirect to the error page.
        $this->messenger->addWarning($this->t('Another user (%other_user) is already logged into the site in this browser. You tried to log in through an external authentication provider, which failed, so the user is still logged in.', [
          '%other_user' => $this->currentUser->getAccountName(),
        ]));
      }
      else {
        $this->drupalLogoutHelper(TRUE, FALSE, TRUE);
        $this->messenger->addStatus($this->t('Another user (%other_user) was already logged into the site in this browser, and has now been logged out.', [
          '%other_user' => $this->currentUser->getAccountName(),
        ]));
      }
    }

    if (isset($acs_exception)) {
      $this->flood->register('samlauth.failed_login_ip', $flood_config->get('ip_window'));
      throw $acs_exception;
    }
    if (!$unique_id) {
      throw new \RuntimeException('Configured unique ID is not present in SAML response.');
    }

    try {
      $this->doLogin($unique_id, $account);
    }
    catch (UserVisibleException $e) {
      if ($config->get('login_error_keep_session')) {
        $this->saveSamlSession();
      }
      throw $e;
    }

    $this->saveSamlSession();

    return TRUE;
  }

  /**
   * Processes a SAML authentication response; throws an exception if invalid.
   *
   * The mechanics of checking whether there are any errors are not so
   * straightforward, so this helper function hopes to abstract that away.
   *
   * @return void
   *   Nothing. (Remove this and add return type in v4.)
   *
   * @todo should we also check a Response against the ID of the request we
   *   sent earlier? Seems to be not absolutely required on top of the validity
   *   / signature checks which the library already does - but every extra
   *   check is good. Maybe make it optional.
   */
  protected function processLoginResponse() {
    $config = $this->configFactory->get('samlauth.authentication');
    $auth = $this->getSamlAuth('acs');
    // This call can throw various kinds of exceptions if the 'SAMLResponse'
    // request parameter is not present or cannot be decoded into a valid SAML
    // (XML) message, and can also set error conditions instead - if the XML
    // contains data that is not considered valid. We should likely treat all
    // error conditions the same.
    $auth->processResponse();
    if ($config->get('debug_log_saml_in')) {
      $this->logger->debug('ACS received SAML response: <pre>@message</pre>', ['@message' => $auth->getLastResponseXML()]);
    }
    $errors = $auth->getErrors();
    if ($errors) {
      // We have one or multiple error types / short descriptions, and one
      // 'reason' for the last error.
      throw new \RuntimeException('Error(s) encountered during processing of authentication response. Type(s): ' . implode(', ', array_unique($errors)) . '; reason given for last error: ' . $auth->getLastErrorReason());
    }
    if (!$auth->isAuthenticated()) {
      // Looking at the current code, isAuthenticated() just means "response
      // is valid" because it is mutually exclusive with $errors and exceptions
      // being thrown. So we should never get here. We're just checking it in
      // case the library code changes - in which case we should reevaluate.
      throw new \RuntimeException('SAML authentication response was apparently not fully validated even when no error was provided.');
    }
    if ($config->get('security_reject_replayed_assertions') ?? TRUE) {
      $this->checkAssertionReplay($auth->getLastAssertionId() ?? '', $auth->getLastAssertionNotOnOrAfter());
    }
  }

  /**
   * Registers an assertion ID as used; throws an exception if it already was.
   *
   * Check the assertion ID rather than the response ID, because an assertion
   * which is signed by itself can be wrapped in a new response with a
   * different ID. The ID is remembered for as long as the assertion is valid,
   * plus the clock drift allowed by the SAML Toolkit.
   *
   * @param string $assertion_id
   *   The ID of the assertion in the authentication response.
   * @param int|null $not_on_or_after
   *   The timestamp after which the assertion is no longer valid, if known.
   */
  protected function checkAssertionReplay(string $assertion_id, ?int $not_on_or_after): void {
    if (!$assertion_id) {
      // Log spamming can only be prevented by disabling the non-working config,
      // or (better) fixing the SAMLResponses / code that interprets them.
      $this->logger->debug('Replayed assertions check skipped, because no assertion ID found.');
      return;
    }

    $store = $this->keyValueExpirable->get('samlauth_assertion_ids');
    // Expire value is relative to the request time.
    $now = $this->time->getRequestTime();
    $expire = ($not_on_or_after ?? $now + self::ASSERTION_ID_FALLBACK_LIFETIME) - $now;
    // IfNotExists() can be atomic (in theory; default implementation isn't),
    // which could prevent race conditions.
    if (!$store->setWithExpireIfNotExists($assertion_id, TRUE, max($expire, 0) + SamlConstants::ALLOWED_CLOCK_DRIFT)) {
      throw new \RuntimeException('SAML assertion with ID ' . $assertion_id . ' was already used; possible replay attack.');
    }
  }

  /**
   * Logs a user in, creating / linking an account; synchronizes attributes.
   *
   * Split off from acs() to... have at least some kind of split.
   *
   * Detailed errors can be shown to the user, based on login data in the
   * request. This is not considered information disclosure, because a
   * SamlResponse has already been validated.
   *
   * @param string $unique_id
   *   The unique ID (attribute value) contained in the SAML response.
   * @param \Drupal\Core\Session\AccountInterface|null $account
   *   The existing user account derived from the unique ID, if any.
   *
   * @return void
   *   Nothing. (Remove this and add return type in v4.)
   *
   * @todo in v4, replace AccountInterface with UserInterface. Not doing now
   *   because we might break custom child classes - but passing
   *   non-UserInterface AccountInterfaces into here likely never worked.
   */
  protected function doLogin($unique_id, ?AccountInterface $account = NULL) {
    $config = $this->configFactory->get('samlauth.authentication');
    $first_saml_login = FALSE;
    if (!$account) {
      $this->logger->debug('No matching local users found for unique SAML ID @saml_id.', ['@saml_id' => $unique_id]);

      // Try to link an existing user: first through a custom event handler,
      // then by name, then by email.
      if ($config->get('map_users')) {
        $event = new SamlauthUserLinkEvent($this->getAttributes());
        $this->eventDispatcher->dispatch($event, SamlauthEvents::USER_LINK);
        $account = $event->getLinkedAccount();
        if ($account) {
          $this->logger->info('Existing user @name (@uid) was newly matched to SAML login attributes; linking user and logging in.', [
            '@name' => $account->getAccountName(),
            '@uid' => $account->id(),
          ]);
        }
      }
      // Linking by name / email:
      // - Also select accounts if they are blocked (and throw an exception
      //   later on), because
      //   - matching should not depend on the account's current state;
      //   - name is unique and would otherwise lead to another error while
      //     trying to create a new account with duplicate values.
      // - If linking by both name and email is enabled, and both match: link
      //   by name.
      // - If the account-to-be-linked is already linked, or email is
      //   ambiguous: refuse login.
      // - If linking is disabled, refuse login if the name/mail already exists.
      // - Note: when linking by name: whether the email in SAML data gets used
      //   (or vice versa), and/or whether an error gets thrown for a duplicate
      //   value, is decided by different code + config (sync_name/mail).
      $accounts_by_name = $accounts_by_mail = [];
      if (!$account) {
        $name = $this->getAttributeByConfig('user_name_attribute');
        if (isset($name) && $accounts_by_name = $this->entityTypeManager->getStorage('user')->loadByProperties(['name' => $name])) {
          // Accounts were matched based on the database collation, i.e.
          // likely accent-insensitively. Only link an account when the name
          // actually matches (case-insensitively).
          $accounts_by_name = array_filter($accounts_by_name,
            static fn(UserInterface $candidate): bool => strcasecmp($candidate->getAccountName(), $name) === 0);
          if ($accounts_by_name && $config->get('map_users_name')) {
            $account = current($accounts_by_name);
            $this->logger->info('SAML login for name @name (as provided in a SAML attribute) matches existing Drupal account @uid; linking account and logging in.', [
              '@name' => $name,
              '@uid' => $account->id(),
            ]);
          }
        }
      }
      if (!$account) {
        $mail = $this->getAttributeByConfig('user_mail_attribute');
        if (isset($mail) && $accounts_by_mail = $this->entityTypeManager->getStorage('user')->loadByProperties(['mail' => $mail])) {
          // Only link an account when the email actually matches
          // (case-insensitively) a single account.
          $accounts_by_mail = array_filter($accounts_by_mail,
            static fn(UserInterface $candidate): bool => strcasecmp($candidate->getEmail(), $mail) === 0);
          if ($accounts_by_mail && $config->get('map_users_mail')) {
            if (count($accounts_by_mail) === 1) {
              $account = current($accounts_by_mail);
              $this->logger->info('SAML login for email @mail (as provided in a SAML attribute) matches existing Drupal account @uid; linking account and logging in.', [
                '@mail' => $mail,
                '@uid' => $account->id(),
              ]);
            }
            else {
              $this->logger->warning('Denying login: SAML login for unique ID @saml_id matches multiple Drupal accounts with email @mail: @accounts. Linking by email only works for a unique matched account.', [
                '@saml_id' => $unique_id,
                '@mail' => $mail,
                '@accounts' => implode(', ', array_map(static fn(UserInterface $user): string => $user->getAccountName(), $accounts_by_mail)),
              ]);
              throw new UserVisibleException('Multiple existing Drupal accounts match your email.');
            }
          }
        }
      }

      if ($account && !($accounts_by_name && $accounts_by_mail && $accounts_by_mail != $accounts_by_name)) {
        $this->linkExistingAccount($unique_id, $account);
        $first_saml_login = TRUE;
      }
      elseif ($accounts_by_name) {
        $this->logger->warning('Denying login: SAML login for unique ID @saml_id matches existing Drupal account name @name and we are not configured to automatically link accounts.', [
          '@saml_id' => $unique_id,
          '@name' => $name,
        ]);
        throw new UserVisibleException('A local user account with your login name already exists, and the current configuration disallows its use.');
      }
      elseif ($accounts_by_mail) {
        $this->logger->warning('Denying login: SAML login for unique ID @saml_id matches existing Drupal account email @mail and we are not configured to automatically link the account.', [
          '@saml_id' => $unique_id,
          '@mail' => $mail,
        ]);
        throw new UserVisibleException('A local user account with your login email address already exists, and the current configuration disallows its use.');
      }
    }

    // If we haven't found an account to link, create one from the SAML
    // attributes.
    if (!$account) {
      if ($config->get('create_users')) {
        // The register() call will save the account. We want to:
        // - add values from the SAML response into the user account;
        // - not save the account twice (because if the second save fails we do
        //   not want to end up with a user account in an undetermined state);
        // - reuse code (i.e. call synchronizeUserAttributes() with its current
        //   signature, which is also done when an existing user logs in).
        // Because of the third point, we are not passing the necessary SAML
        // attributes into register()'s $account_data parameter, but we want to
        // hook into the save operation of the user account object that is
        // created by register(). It seems we can only do this by implementing
        // hook_user_presave() - which calls our synchronizeUserAttributes().
        $account_data = ['name' => $this->getAttributeByConfig('user_name_attribute')];
        $account = $this->externalAuth->register($unique_id, 'samlauth', $account_data);

        $this->externalAuth->userLoginFinalize($account, $unique_id, 'samlauth');
      }
      else {
        throw new UserVisibleException('No existing user account matches the unique ID in the SAML data. This authentication service does not create new accounts.');
      }
    }
    elseif ($account->isBlocked()) {
      throw new UserVisibleException('Requested account is blocked.');
    }
    else {
      // Synchronize the user account with SAML attributes if needed.
      // @phpstan-ignore-next-line - remove when function definition is changed.
      $this->synchronizeUserAttributes($account, FALSE, $first_saml_login);

      $this->externalAuth->userLoginFinalize($account, $unique_id, 'samlauth');
    }
  }

  /**
   * Link a pre-existing Drupal user to a given authname.
   *
   * @param string $unique_id
   *   The unique ID (attribute value) contained in the SAML response.
   * @param \Drupal\user\UserInterface|null $account
   *   The existing user account derived from the unique ID, if any.
   *
   * @return void
   *   Nothing. (Remove this and add return type in v4.)
   *
   * @throws \Drupal\samlauth\UserVisibleException
   *   If linking fails or is denied.
   */
  protected function linkExistingAccount(string $unique_id, ?UserInterface $account) {
    $allowed_roles = $this->configFactory->get('samlauth.authentication')->get('map_users_roles') ?: [];
    // map_users_roles special value ['anonymous'] means "Allow all roles".
    // Other than that, 'anonymous' and 'authenticated' must not occur in this
    // value. Explicitly ignore 'authenticated' for extra safety.
    if ($allowed_roles !== [AccountInterface::ANONYMOUS_ROLE]) {
      $disallowed_roles = array_diff($account->getRoles(), (array) $allowed_roles, [AccountInterface::AUTHENTICATED_ROLE]);
      if ($disallowed_roles) {
        $this->logger->warning('Denying login: SAML login for unique ID @saml_id matches existing Drupal account @uid which we are not allowed to link because it has roles @roles.', [
          '@saml_id' => $unique_id,
          '@uid' => $account->id(),
          '@roles' => implode(', ', $disallowed_roles),
        ]);
        throw new UserVisibleException('A local user account matching your login already exists, and the current configuration disallows its use.');
      }
    }

    $linked_id = $this->authmap->get($account->id(), 'samlauth');
    if ($linked_id && $linked_id != $unique_id) {
      // With externalauth <2.0.3, linkExistingAccount() silently continues
      // without changing anything if $account is already linked to a different
      // unique ID. This means a user who has the power to change their
      // username / email on the IdP side, potentially has the power to log
      // into different accounts (as long as they only log into accounts that
      // already are linked to a different IdP user; once $unique_id is
      // actually linked to an account, this situation is over.)
      // With externalauth >=2.0.3, linkExistingAccount() overwrites the
      // existing ID, so if accounts somehow have the same [name / email /
      // other field that is allowed for linking], all those accounts can log
      // in as the same Drupal user.
      $this->logger->warning('Denying login: existing Drupal account @uid matches SAML login for unique ID @saml_id, but the account is already linked to SAML login ID @linked_id. If a new account should be created despite the earlier match, temporarily turn off matching. If this login should be linked to user @uid, remove the earlier link.', [
        '@uid' => $account->id(),
        '@saml_id' => $unique_id,
        '@linked_id' => $linked_id,
      ]);
      throw new UserVisibleException('Your login data match an earlier login by a different SAML user.');
    }

    $this->externalAuth->linkExistingAccount($unique_id, 'samlauth', $account);
  }

  /**
   * Stores the SAML session for later use (on logout).
   *
   * @return void
   *   Nothing. (Remove this and add return type in v4.)
   */
  protected function saveSamlSession() {
    // Remember SAML session values that may be necessary for logout.
    // @todo Why are these in SharedTempStorage? There isn't much difference
    //   with keeping them in the session, except in the latter case
    //   - we are surer that their expiry time doesn't differ from the session;
    //   - the session gets destroyed automatically if ours is the only
    //     contained data - whereas the session keeps being active once a
    //     'private temp store key' exists.
    // @todo session_expiration was never used, I'm pretty sure. (This piece of
    //   code is a holdover from another branch that was merged into the main
    //   one in 2017.) Unlike the other 3 properties, it does not get used on
    //   logout. It seems like a good idea to force a maximum session lifetime
    //   if we get it, but:
    //   - that seems like more general functionality which ideally shouldn't
    //     be specific to this module. (If Core does not want to have helper
    //     code for implementing it, then a general contrib module? Add to
    //     externalauth like the other functionality we plan to move?)
    //   - Drupal Core does not implement anything to help with expiring
    //     individual sessions on demand; the 'created' and 'lifetime' values
    //     (stored in session data / MetadataBag) are unused. See
    //     https://symfony.com/doc/current/session.html#session-idle-time-keep-alive
    //     for example - though since those values are not kept the same when a
    //     session gets 'regenerate()d', we may want to keep a separate value
    //     instead.
    $auth = $this->getSamlAuth('acs');
    $values = [
      'session_index' => $auth->getSessionIndex(),
      'session_expiration' => $auth->getSessionExpiration(),
      'name_id' => $auth->getNameId(),
      'name_id_format' => $auth->getNameIdFormat(),
    ];
    foreach ($values as $key => $value) {
      if (isset($value)) {
        $this->privateTempStore->set($key, $value);
      }
      else {
        $this->privateTempStore->delete($key);
      }
    }
  }

  /**
   * Initiates a SAML2 logout flow and redirects to the IdP.
   *
   * @param string $return_to
   *   (optional) The path to return the user to after successful processing by
   *   the IdP. Can be an absolute URL or a relative 'actual Drupal path';
   *   should not be a Drupal menu path, because that can contain arbitrary
   *   characters which can be judged as 'invalid'.
   * @param array $parameters
   *   (optional) Extra query parameters to add to the returned redirect URL.
   *
   * @return string
   *   The URL of the single logout service to redirect to, including query
   *   parameters.
   *
   * @see \Drupal\Component\Utility\UrlHelper::isValid()
   */
  public function logout($return_to = NULL, array $parameters = []) {
    // Log the Drupal user out at the start of the process if they were still
    // logged in. Official SAML documentation usually specifies (as far as it
    // does) that we should log the user out after getting redirected from the
    // IdP instead, at /saml/sls. However
    // - Between calling logout() and all those redirects there is a lot that
    //   could go wrong which would then influence users' ability to log out of
    //   Drupal.
    // - There's no real downside to doing it now, either for the user or for
    //   our code (which already explicitly supports handling users who were
    //   previously logged out of Drupal).
    // - Site administrators may also want this endpoint to work for logging
    //   out non-SAML users. (Otherwise how are they going to display
    //   different login links for different users?) PLEASE NOTE however, that
    //   this is not the primary purpose of this method; it is to enable both
    //   logged-in and already-logged-out Drupal users to start a SAML logout
    //   process - i.e. to be redirected to the IdP. So a side effect is that
    //   non-SAML users are also redirected to the IdP unnecessarily. It may be
    //   possible to prevent this - but that will need to be tested carefully.
    $saml_session_data = $this->drupalLogoutHelper();

    // Start the SAML logout process. If the user was already logged out before
    // this method was called, we won't have any SAML session data so won't be
    // able to tell the IdP which session should be logging out. Even so, the
    // SAML Toolkit is able to create a generic LogoutRequest, and for at least
    // some IdPs that's enough to log the user out from the IdP if applicable
    // (because they have their own browser/cookie based session handling) and
    // return a SAMLResponse indicating success. (Maybe there's some way to
    // modify the Drupal logout process to keep the SAML session data available
    // but we won't explore that until there's a practical situation where
    // that's clearly needed.)
    // @todo include nameId(SP)NameQualifier?
    $url = $this->getSamlAuth('logout')->logout(
      $return_to,
      $parameters,
      $saml_session_data['name_id'] ?? NULL,
      $saml_session_data['session_index'] ?? NULL,
      TRUE,
      $saml_session_data['name_id_format'] ?? NULL
    );
    if ($this->configFactory->get('samlauth.authentication')->get('debug_log_saml_out')) {
      $this->logger->debug('Sending SAML logout request: <pre>@message</pre>', ['@message' => $this->getSamlAuth('logout')->getLastRequestXML()]);
    }
    return $url;
  }

  /**
   * Does processing for the Single Logout endpoint.
   *
   * @return null|string
   *   Usually returns nothing. May return a URL to redirect to.
   */
  public function sls() {
    $config = $this->configFactory->get('samlauth.authentication');
    $max_bytes = $config->get('idp_message_max_size');
    if ($max_bytes > 0) {
      $request = $this->requestStack->getCurrentRequest();
      $len = strlen($request->query->get('SAMLResponse') ?? $request->query->get('SAMLRequest') ?? '');
      if ($len > $max_bytes) {
        throw new \RuntimeException("Length of base64-encoded SAML Response/Request ($len) is larger than allowed $max_bytes bytes.");
      }
    }
    if ($config->get('debug_log_in')) {
      if (!isset($_GET['SAMLResponse']) && !isset($_GET['SAMLRequest'])) {
        // Continue and let Saml2\Auth throw the error after logging. Not sure
        // if we should be more detailed...
        $this->logger->warning("HTTP request to SLS is not a GET request, or contains no 'SAMLResponse'/'SAMLRequest' parameters.");
      }
      else {
        $type = isset($_GET['SAMLResponse']) ? 'SAMLResponse' : 'SAMLRequest';
        $response = base64_decode($_GET[$type]);
        if ($response) {
          $this->logger->debug(
            "SLS received '@type' in GET request (base64 decoded): <pre>@message</pre>",
            ['@type' => $type, '@message' => $response]
          );
        }
        else {
          $this->logger->warning(
            "SLS received '@type' in GET request which could not be base64 decoded: <pre>@message</pre>",
            ['@type' => $type, '@message' => $_GET[$type]]
          );
        }
      }
    }

    // Perform flood control; see acs().
    $flood_config = $this->configFactory->get('user.flood');
    if (!$this->flood->isAllowed('samlauth.failed_logout_ip', $flood_config->get('ip_limit'), $flood_config->get('ip_window'))) {
      throw new TooManyRequestsHttpException(NULL, 'Access is blocked because of IP based flood prevention.');
    }
    try {
      // This line means we're extracting logic previously encapsulated inside
      // the Auth class. That's slightly unfortunate but doesn't compare to all
      // other considerations still needing to be made re. refactoring logic.
      $purpose = isset($_GET['SAMLResponse']) ? 'sls-response' : 'sls-request';
      // Unlike the 'logout()' route, we only log the user out if we have a
      // valid request/response, so first have the SAML Toolkit check things.
      // Don't have it do any session actions, because nothing is needed
      // besides our own logout actions (if any). This call can either set an
      // error condition or throw a \OneLogin_Saml2_Error, depending on whether
      // we are processing a POST request; don't catch anything.
      // @todo should we check a LogoutResponse against the ID of the
      //   LogoutRequest we sent earlier? Seems to be not absolutely required on
      //   top of the validity / signature checks which the library already does
      //   - but every extra check is good. Maybe make it optional.
      $url = $this->getSamlAuth($purpose)->processSLO(TRUE, NULL, (bool) $config->get('security_logout_reuse_sigs'), NULL, TRUE);
    }
    catch (\Exception $e) {
      $this->flood->register('samlauth.failed_logout_ip', $flood_config->get('ip_window'));
      throw $e;
    }

    if ($config->get('debug_log_saml_in')) {
      // There should be no way we can get here if neither GET parameter is set;
      // if nothing gets logged, that's a bug.
      if (isset($_GET['SAMLResponse'])) {
        $this->logger->debug('SLS received SAML response: <pre>@message</pre>', ['@message' => $this->getSamlAuth($purpose)->getLastResponseXML()]);
      }
      elseif (isset($_GET['SAMLRequest'])) {
        $this->logger->debug('SLS received SAML request: <pre>@message</pre>', ['@message' => $this->getSamlAuth($purpose)->getLastRequestXML()]);
      }
    }
    // Now look if there were any errors and also throw.
    $errors = $this->getSamlAuth($purpose)->getErrors();
    if (!empty($errors)) {
      // We have one or multiple error types / short descriptions, and one
      // 'reason' for the last error.
      throw new \RuntimeException('Error(s) encountered during processing of SLS response. Type(s): ' . implode(', ', array_unique($errors)) . '; reason given for last error: ' . $this->getSamlAuth($purpose)->getLastErrorReason());
    }

    // Remove SAML session data, log the user out of Drupal, and return a
    // redirect URL if we got any. Usually,
    // - a LogoutRequest means we need to log out and redirect back to the IdP,
    //   for which the SAML Toolkit returned a URL.
    // - after a LogoutResponse we don't need to log out because we already did
    //   that at the start of the process, in logout() - but there's nothing
    //   against checking. We did not get a URL returned and our caller can
    //   decide what to do next.
    $this->drupalLogoutHelper();

    return $url;
  }

  /**
   * Synchronizes user data with attributes in the SAML request.
   *
   * @param \Drupal\user\UserInterface $account
   *   The Drupal user to synchronize attributes into.
   * @param bool $skip_save
   *   (optional) If TRUE, skip saving the user account.
   * @param bool $first_saml_login
   *   (optional) Indicator of whether the account is newly registered/linked.
   *
   * @return void
   *   Nothing. (Remove this and add return type in v4.)
   */
  public function synchronizeUserAttributes(UserInterface $account, $skip_save = FALSE, $first_saml_login = FALSE) {
    // Dispatch a user_sync event.
    $event = new SamlauthUserSyncEvent($account, $this->getAttributes(), $first_saml_login);
    $this->eventDispatcher->dispatch($event, SamlauthEvents::USER_SYNC);

    if (!$skip_save && $event->isAccountChanged()) {
      $account->save();
    }
  }

  /**
   * Returns all attributes in a SAML response + the nameID.
   *
   * This method will return valid data after a response is processed (i.e.
   * after samlAuth->processResponse() is called).
   *
   * @return array
   *   An array with keys being all known SAML attribute names and values being
   *   the attribute values, which are always arrays. Values can be duplicate
   *   because they are indexed by 'regular' name as well as 'friendly' name.
   *   A special attribute value "!nameid" holds the NameID returned in the
   *   login response.
   *
   * @todo in v4 this should disappear in favor of a value object that does not
   *   double-index the same values, knows the mapping from 'regular' to
   *   friendly name, knows the difference between NameID and attributes...
   *   See https://drupal.org/i/3211529
   */
  public function getAttributes() {
    $auth = $this->getSamlAuth('acs', FALSE);
    if ($auth) {
      return [static::NAMEID_MOCK_ATTRIBUTE_NAME => [$auth->getNameId()]]
        + $auth->getAttributes() + $auth->getAttributesWithFriendlyName();
    }
    return [];
  }

  /**
   * Returns value from a SAML attribute whose name is configured in our module.
   *
   * This method will return valid data after a response is processed (i.e.
   * after samlAuth->processResponse() is called).
   *
   * @param string $config_key
   *   A key in the module's configuration, containing the name of a SAML
   *   attribute.
   *
   * @return mixed|null
   *   The SAML attribute value; NULL if the attribute value, or configuration
   *   key, was not found. Never ''.
   *
   * @todo in v4 we should force people to configure things only by 'regular'
   *   name, not by friendly name, so the equivalent of this method won't
   *   return anything if $config_key was a friendly name. (Maybe we can have
   *   temporary backward compatibility to be nice to people who have to redo
   *   their configuration.) This will be easier and more apparent if we get a
   *   mapping UI where people can select friendly names, which actually saves
   *   the regular names.
   */
  public function getAttributeByConfig(string $config_key) {
    $attribute_name = $this->configFactory->get('samlauth.authentication')->get($config_key);
    // Protect situations which have no config yet (tests).
    if ($attribute_name) {
      $attributes = $this->getAttributes();
    }
    return $attribute_name && isset($attributes[$attribute_name][0]) && $attributes[$attribute_name][0] !== ''
      ? $attributes[$attribute_name][0] : NULL;
  }

  /**
   * Returns an initialized Auth class from the SAML Toolkit.
   *
   * @param string $purpose
   *   (Optional) purpose for the config: 'metadata' / 'login' / 'acs' /
   *   'logout' / 'sls-request' / 'sls-response'. Empty string means 'any', but
   *   likely shouldn't be used anywhere. (The way many callers hardcode this
   *   argument may seem strange, until you realize that _these callers_ only
   *   have one possible purpose too, in practice. This is almost sure to be
   *   refactored away in a future version.)
   * @param bool $initialize
   *   (Optional) If False and if the Auth object was not initialized yet,
   *   return NULL.
   *
   * @return ?\OneLogin\Saml2\Auth
   *   The initialized Auth object, or NULL if not initialized.
   */
  protected function getSamlAuth(string $purpose = '', bool $initialize = TRUE) {
    if ($initialize && !isset($this->samlAuth[$purpose])) {
      $base_url = '';
      $config = $this->configFactory->get('samlauth.authentication');
      if ($config->get('use_base_url')) {
        $request = $this->requestStack->getCurrentRequest();
        // The 'base url' for the SAML Toolkit is apparently 'all except the
        // last part of the endpoint URLs'. (Whoever wants a better explanation
        // can try to extract it from e.g. Utils::getSelfRoutedURLNoQuery().)
        $base_url = $request->getSchemeAndHttpHost() . $request->getBaseUrl() . '/saml';
      }
      $library_config = static::reformatConfig($config, $base_url, $purpose, $this->keyRepository);

      // Dispatch event to allow alteration of the OneLogin SAML configuration.
      $event = new SamlauthLibraryConfigAlterEvent($library_config, $purpose);
      $this->eventDispatcher->dispatch($event, SamlauthEvents::LIBRARY_CONFIG_ALTER);
      $library_config = $event->getConfig();

      $this->samlAuth[$purpose] = new Auth($library_config);
    }

    return $this->samlAuth[$purpose] ?? NULL;
  }

  /**
   * Ensures the user is logged out from Drupal; returns SAML session data.
   *
   * This method's parameters are tedious on purpose, so each call describes
   * exactly what it's doing. A lot of the combinations don't make sense.
   *
   * @param bool $delete_saml_session_data
   *   (optional) Delete SAML session data that we got at login. This was never
   *     a sensible option because, when logging out, the user will lose their
   *     session (and thereby the access to this data) anyway, regardless
   *     whether it's still stored.
   * @param bool $get_saml_session_data
   *   (optional) Get SAML session data that was stored at login. It has one
   *     use: to use in a logout request.
   * @param bool $force_allow_relogin
   *   (optional) Explicitly circumvent Drupal's (as of 9.2) behavior which
   *   makes it impossible to log another user in during the same request.
   *
   * @return array
   *   Array of SAML session' data that was stored at login, if
   *   $get_saml_session_data is TRUE. (The SAML toolkit itself does not store
   *   any data / implement the concept of a session.)
   */
  protected function drupalLogoutHelper($delete_saml_session_data = TRUE, $get_saml_session_data = TRUE, $force_allow_relogin = FALSE) {
    $data = [];

    if (($get_saml_session_data || $delete_saml_session_data)
        && $this->requestStack->getCurrentRequest()->hasSession()) {
      // Get data from our temp store which should ideally be used for
      // constructing a LogoutRequest, and which is only available when the
      // user is still logged in. (Only do this when the user has a session,
      // to prevent get() from starting a new session - which arguably is a
      // Core bug.)
      $keys = [
        'session_index',
        'session_expiration',
        'name_id',
        'name_id_format',
      ];
      foreach ($keys as $key) {
        if ($get_saml_session_data) {
          $data[$key] = $this->privateTempStore->get($key);
        }
        if ($delete_saml_session_data && (!$get_saml_session_data || isset($data[$key]))) {
          $this->privateTempStore->delete($key);
        }
      }
    }

    if ($this->currentUser->isAuthenticated()) {
      if ($force_allow_relogin) {
        // Since D9.2 (#2238561) the SessionManager::destroy() call in
        // user_logout() makes it impossible to log in again, because
        // - SessionManager::destroy() keeps $this->started == TRUE;
        // - SessionManager::regenerate() (called on login) does not sidestep
        //   this fact anymore;
        // which makes it impossible to start a new session. (It looks like
        // calling user_login_finalize() after user_logout() was never really
        // supported; the code path before D9.2 worked but was buggy.)
        // There are two workarounds:
        // - save/close the session first, which is unnecessary but the only
        //   thing that sets $this->started = FALSE. This works, except:
        //   - With the session already being closed, the session_destroy()
        //     call in user_logout() will log a warning;
        //   - If a hook_user_logout implementation does a Session::get(), the
        //     session gets started again, nullifying the fix. (We could hack
        //     the session to be lazy-started instead, but that nullifies the
        //     fix too.)
        // - pick apart user_logout() and do things ourselves. <- Doing this.
        // Code copied from user_logout(), mostly unchanged. Let's take care of
        // dependency injection after user_logout() itself is deprecated.
        $user = $this->currentUser;

        // @phpstan-ignore-next-line
        \Drupal::logger('user')->info('Session closed for %name.', ['%name' => $user->getAccountName()]);

        // @phpstan-ignore-next-line
        \Drupal::moduleHandler()->invokeAll('user_logout', [$user]);

        // Change: call Session::invalidate(), not SessionManager::destroy().
        // The comment in user_logout() about this leaving spurious records is
        // wrong; this was fixed pre-D8.0 in
        // https://www.drupal.org/project/drupal/issues/2228393#comment-9830813
        // @todo file Core issues (likely two separate) to
        // - make logout + login work
        // - replace destroy() by invalidate() -> 2026: already being done in
        //   #3570824, destroy() is being deprecated in D12.
        // and remove this code once committed.
        // @phpstan-ignore-next-line
        \Drupal::service('session')->invalidate();

        $user->setAccount(new AnonymousUserSession());
      }
      // @phpstan-ignore-next-line
      elseif (\Drupal::hasService(LogoutFinalizer::class)) {
        // @todo properly inject this, and remove else{}. when supporting only
        //   Core >= 11.5.
        // @phpstan-ignore-next-line
        \Drupal::service(LogoutFinalizer::class)->finalizeLogout();
      }
      else {
        // @phpstan-ignore-next-line
        user_logout();
      }
    }

    return $data;
  }

  /**
   * Returns a configuration array as used by the external library.
   *
   * Some of these arguments are just added because the method is static (which
   * will change in v4.x).
   *
   * @param \Drupal\Core\Config\ImmutableConfig $config
   *   The module configuration.
   * @param string $base_url
   *   (Optional) base URL to set.
   * @param string $purpose
   *   (Optional) purpose for the config: 'metadata' / 'login' / 'acs' /
   *   'logout' / 'sls-request' / 'sls-response'.
   * @param \Drupal\key\KeyRepositoryInterface $key_repository
   *   (Optional) the service's Key repository.
   *
   * @return array
   *   The library configuration array.
   */
  protected static function reformatConfig(ImmutableConfig $config, $base_url = '', $purpose = '', ?KeyRepositoryInterface $key_repository = NULL) {
    $library_config = [
      'debug' => (bool) $config->get('debug_phpsaml'),
      'sp' => [
        // Only the [site:base-url] 'token' is a valid replacement here.
        'entityId' => str_replace(
          "[site:base-url]",
          \Drupal::service('router.request_context')->getCompleteBaseUrl(),
          ($config->get('sp_entity_id') ?? '')
        ),
        'assertionConsumerService' => [
          // See ExecuteInRenderContextTrait if curious why the long chained
          // call is necessary.
          'url' => Url::fromRoute('samlauth.saml_controller_acs', [], ['absolute' => TRUE])->toString(TRUE)->getGeneratedUrl(),
        ],
        'singleLogoutService' => [
          'url' => Url::fromRoute('samlauth.saml_controller_sls', [], ['absolute' => TRUE])->toString(TRUE)->getGeneratedUrl(),
        ],
        'NameIDFormat' => $config->get('sp_name_id_format') ?: NULL,
      ],
      'idp' => [
        'entityId' => $config->get('idp_entity_id'),
        'singleSignOnService' => [
          'url' => $config->get('idp_single_sign_on_service'),
        ],
        'singleLogoutService' => [
          'url' => $config->get('idp_single_log_out_service'),
        ],
      ],
      'security' => [
        // Used for metadata (adds a whole signature section):
        'signMetadata' => (bool) $config->get('security_metadata_sign'),
        // Used for metadata (value goes into attribute
        // AuthnRequestsSigned="true/false" of SPSSODescriptor) / login(*):
        'authnRequestsSigned' => (bool) $config->get('security_authn_requests_sign'),
        // Used for logout(*):
        'logoutRequestSigned' => (bool) $config->get('security_logout_requests_sign'),
        // Used for SLO response, sent after processing incoming SLO request(*):
        'logoutResponseSigned' => (bool) $config->get('security_logout_responses_sign'),
        // Used for logout; also influences Settings:__construct() checks for
        // presence of IDP cert:
        'nameIdEncrypted' => (bool) $config->get('security_nameid_encrypt'),
        // Used for acs:
        // TRUE by default AND must be TRUE on existing installations that
        // didn't have the setting before.
        'wantNameId' => (bool) ($config->get('security_want_name_id') ?? TRUE),
        // Used for login / acs(*); indirectly influences metadata(**):
        'wantNameIdEncrypted' => (bool) $config->get('security_nameid_encrypted'),
        // Used for acs(*); indirectly influences metadata(**):
        'wantAssertionsEncrypted' => (bool) $config->get('security_assertions_encrypt'),
        // Used for metadata (value goes into attribute
        // WantAssertionsSigned="true/false" of SPSSODescriptor) / acs(*):
        'wantAssertionsSigned' => (bool) $config->get('security_assertions_signed'),
        // Used for acs / sls (processing incoming SLO responses and requests):
        'wantMessagesSigned' => (bool) $config->get('security_messages_sign'),
        // Used for login:
        'requestedAuthnContext' => (bool) $config->get('security_request_authn_context'),
        // Used for login / logout / SLO response, sent after processing
        // incoming SLO request; should be deprecated:
        'lowercaseUrlencoding' => (bool) $config->get('security_lowercase_url_encoding'),
        // Allow duplicated Attribute Names. Used for acs.
        'allowRepeatAttributeName' => (bool) $config->get('security_allow_repeat_attribute_name'),
        // (*): also influences Settings:__construct() checks for SP cert+key.
        // (**): if either of these properties is true, an extra 'encryption'
        // certificate is always included in the metadata. (With the same value
        // as the 'signing' certificate; we don't support different ones - only
        // support including two different 'signing' ccertificates.)
      ],
      'strict' => (bool) $config->get('strict'),
    ];
    // Passing NULL for signatureAlgorithm would be OK, but not ''.
    $sig_alg = $config->get('security_signature_algorithm');
    if ($sig_alg) {
      $library_config['security']['signatureAlgorithm'] = $sig_alg;
    }
    $enc_alg = $config->get('security_encryption_algorithm');
    if ($enc_alg) {
      // Not a typo; this is snake_case in the library too.
      $library_config['security']['encryption_algorithm'] = $enc_alg;
    }
    if ($base_url) {
      $library_config['baseurl'] = $base_url;
    }

    // We want to read cert/key values from whereever they are stored, only
    // when we actually need them. This may lead to us creating a custom
    // \OneLogin\Saml2\Settings child class that contains the logic of 'just in
    // time' reading key/cert values from storage. However (leaving aside the
    // fact that we can't do that in v3.x because it will break compatibility),
    // - the Auth class cannot use Settings subclasses: its constructor only
    //   accepts an array and its $_settings variable is private (so we cannot
    //   get around this by subclassing Auth).
    // - while the design of Settings supports 'just in time reading', (and the
    //   Settings class even does it, in some cases), its setup _in principle_
    //   isn't well suited for handling that. So if we end up doing this, we'll
    //   need to add good comments about e.g. getSPData() not returning
    //   complete data, format*() not working, ... (Basically, my conclusion is
    //   like my conclusion elsewhere about the Auth object: from the design of
    //   the Settings object it isn't clear whether it wants to be a value
    //   object or whether it wants to contain the logic of how to read the
    //   key/cert values. It would be nice if the code was... clearer.)
    // So for now, we are adding logic to this method that 'knows' when the key
    // / certs are used.
    $add_key = $add_cert = $add_idp_cert = $require_idp_data = TRUE;
    $add_new_cert = in_array($purpose, ['metadata', '']);
    $add_idp_encryption_cert = FALSE;
    switch ($purpose) {
      case 'metadata':
        $add_key = !empty($library_config['security']['signMetadata'])
          || !empty($library_config['security']['wantNameIdEncrypted'])
          || !empty($library_config['security']['wantAssertionsEncrypted']);
        $add_idp_cert = $require_idp_data = FALSE;
        break;

      case 'login':
        // We don't need a cert for operation; we just need to set it to a
        // value if certain security settings are set (which need the private
        // key), or otherwise checkSPCerts() will freak out.
        $add_cert = !empty($library_config['security']['authnRequestsSigned'])
          || !empty($library_config['security']['wantNameIdEncrypted'])
          ? 'FAKE' : FALSE;
        $add_idp_cert = FALSE;
        break;

      case 'logout':
        // We don't need a cert for operation; we just need to set it to a
        // value if certain security settings are set (which need the private
        // key), or otherwise checkSPCerts() will freak out.
        $add_cert = !empty($library_config['security']['logoutRequestSigned'])
          ? 'FAKE' : FALSE;
        // If nameIdEncrypted, then read at least one cert for encryption: if
        // the encryption one is not available, take a regular one.
        $add_idp_cert = FALSE;
        $add_idp_encryption_cert = !empty($library_config['security']['nameIdEncrypted']);
        break;

      case 'acs':
        // $add_key depends on the presence of any EncryptedAssertion elements,
        // which is too bothersome for us to check (and which is a reason to
        // have the key reading inside a child Settings object instead) so
        // we'll assume it's TRUE. Same with $add_idp_cert which depends on
        // the presence of various signed elements.
        $add_cert = !empty($library_config['security']['wantAssertionsEncrypted'])
          || !empty($library_config['security']['wantAssertionsSigned'])
          || !empty($library_config['security']['wantNameIdEncrypted'])
          ? 'FAKE' : FALSE;
        break;

      case 'sls-request':
        // We need to both interpret the incoming request and probably create a
        // new outgoing one, so we need key and cert.
        $add_idp_cert = isset($_GET['Signature']);
        break;

      case 'sls-response':
        $add_key = $add_cert = FALSE;
        // We cannot prevent Settings::checkIdPSettings() from being called
        // while using the standard Auth class, so cannot do this:
        $add_idp_cert = isset($_GET['Signature']);
    }
    if (!$add_key || !$add_cert) {
      // If below security settings are set, checkSPCerts() will get called,
      // which requires key + cert presence, so unset them. The $add_*
      // variables are never (should never have been) set to FALSE if any of
      // these security settings are both true and relevant for our $purpose.
      // (The full logic including the switch{} implies the library default is
      // FALSE for all these security settings.)
      unset($library_config['security']['authnRequestsSigned']);
      unset($library_config['security']['logoutRequestSigned']);
      unset($library_config['security']['logoutResponseSigned']);
      unset($library_config['security']['wantAssertionsEncrypted']);
      unset($library_config['security']['wantNameIdEncrypted']);
    }
    if (!$add_idp_cert) {
      // Same for IdP cert: checkIdPSettings() will get called, which requires
      // cert presence. Unsetting would not be necessary here, if we could
      // construct a Settings object with the 2nd parameter ($spValidationOnly)
      // TRUE, and pass that to Auth::__construct() - but it only accept arrays.
      // @todo this is a good enough reason for opening a PR to amend
      //   Auth::construct() (to accept a Settings that was constructed with
      //   (, TRUE)), regardless of considerations outlined in AuthVolatile.
      unset($library_config['security']['nameIdEncrypted']);
      // Additional check requires presence of either cert or fingerprint, so
      // since we don't want to load the cert now:
      $library_config['idp']['certFingerprint'] = 'DUMMY_IDP_CERT_FINGERPRINT';
      if (!$require_idp_data) {
        // Same for IdP data: checkIdPSettings() always gets called and
        // requires some unneeded data, so prevent checks failing.
        if (empty($library_config['idp']['entityId'])) {
          $library_config['idp']['entityId'] = 'DUMMY_IDP_ENTITY_ID';
        }
        if (empty($library_config['idp']['singleSignOnService']['url'])) {
          $library_config['idp']['singleSignOnService']['url'] = 'https://dummy.idp/sso';
        }
      }
    }

    // Check if we want to load the certificates from a folder. Either folder
    // or cert+key settings should be defined. If both are defined, "folder" is
    // the preferred method and we ignore cert/path values; we don't do more
    // complicated validation like checking whether the cert/key files exist.
    // Initializing cert/key properties to '' (rather than not setting them at
    // all) should be fine, because the standard Settings also does that.
    $cert_folder = $config->get('sp_cert_folder');
    if ($cert_folder) {
      // Set the folder so the SAML toolkit knows where to look. This is the
      // old method which only reads key/cert when we actually need it, because
      // the logic for it is inside the Settings class. We're phasing it out in
      // favor of the hardcoded above $add_* logic and reading the key/cert
      // files inside this function, because this old method relies on a
      // specific hardcoded folder name / file names in the Settings class.
      // @todo remove in 4.x: not applicable after samlauth_update_8304().
      if (!defined('ONELOGIN_CUSTOMPATH')) {
        define('ONELOGIN_CUSTOMPATH', "$cert_folder/");
      }
    }
    else {
      if ($add_key) {
        $key = $config->get('sp_private_key');
        if (isset($key) && !is_string($key)) {
          throw new SamlError('SP private key setting is not a string.', SamlError::SETTINGS_INVALID);
        }
        $type = strstr($key ?? '', ':', TRUE);
        if ($type === 'key') {
          if ($key_repository) {
            $key = substr($key, 4);
            $key_entity = $key_repository->getKey($key);
            if (!$key_entity) {
              throw new SamlError("SP private key '$key' not found.", SamlError::SETTINGS_INVALID);
            }
            $key = $key_entity->getKeyValue();
            // @todo it is possible for this to be NULL (if e.g. the file is not readable) (Do we also validate this in config screen?)
          }
          else {
            throw new SamlError('SP private key setting is of type "key" but the Key module is not installed.', SamlError::SETTINGS_INVALID);
          }
        }
        elseif ($type === 'file') {
          $key = file_get_contents(substr($key, 5));
          if ($key === FALSE) {
            throw new SamlError('Could not read SP private key file.', SamlError::PRIVATE_KEY_FILE_NOT_FOUND);
          }
        }
        $library_config['sp']['privateKey'] = $key;
      }
      if ($add_cert) {
        $cert = $add_cert === 'FAKE' ? 'dummy-value-to-subvert-validation' : $config->get('sp_x509_certificate');
        if (isset($cert) && !is_string($cert)) {
          throw new SamlError('SP public cert setting is not a string.', SamlError::SETTINGS_INVALID);
        }
        if ($cert) {
          $type = strstr($cert, ':', TRUE);
          if ($type === 'key') {
            if ($key_repository) {
              $cert = substr($cert, 4);
              $key_entity = $key_repository->getKey($cert);
              if (!$key_entity) {
                throw new SamlError("SP public cert '$cert' not found.", SamlError::SETTINGS_INVALID);
              }
              $cert = $key_entity->getKeyValue();
            }
            else {
              throw new SamlError('SP public cert setting is of type "key" but the Key module is not installed.', SamlError::SETTINGS_INVALID);
            }
          }
          elseif ($type === 'file') {
            $cert = file_get_contents(substr($cert, 5));
            if ($cert === FALSE) {
              throw new SamlError('Could not read SP public cert file.', SamlError::PUBLIC_CERT_FILE_NOT_FOUND);
            }
          }
          $library_config['sp']['x509cert'] = $cert;
        }
      }
      if ($add_new_cert) {
        $cert = $config->get('sp_new_certificate');
        if (isset($cert) && !is_string($cert)) {
          throw new SamlError('SP new public cert setting is not a string.', SamlError::SETTINGS_INVALID);
        }
        if ($cert) {
          $type = strstr($cert, ':', TRUE);
          if ($type === 'key') {
            if ($key_repository) {
              $cert = substr($cert, 4);
              $key_entity = $key_repository->getKey($cert);
              if (!$key_entity) {
                throw new SamlError("SP new public cert '$cert' not found.", SamlError::SETTINGS_INVALID);
              }
              $cert = $key_entity->getKeyValue();
            }
            else {
              throw new SamlError('SP new public cert setting is of type "key" but the Key module is not installed.', SamlError::SETTINGS_INVALID);
            }
          }
          elseif ($type === 'file') {
            $cert = file_get_contents(substr($cert, 5));
            if ($cert === FALSE) {
              throw new SamlError('Could not read SP new public cert file.', SamlError::PUBLIC_CERT_FILE_NOT_FOUND);
            }
          }
          $library_config['sp']['x509certNew'] = $cert;
        }
      }
    }

    $encryption_cert = '';
    $certs = [];
    if ($add_idp_encryption_cert) {
      $encryption_cert = $config->get('idp_cert_encryption');
      if (isset($encryption_cert) && !is_string($encryption_cert)) {
        throw new SamlError('IdP encryption cert setting is not a string.', SamlError::SETTINGS_INVALID);
      }
      $type = strstr($encryption_cert, ':', TRUE);
      if ($type === 'key') {
        if ($key_repository) {
          $encryption_cert = substr($encryption_cert, 4);
          $key_entity = $key_repository->getKey($encryption_cert);
          if (!$key_entity) {
            throw new SamlError("IdP encryption cert '$encryption_cert' not found.", SamlError::SETTINGS_INVALID);
          }
          $encryption_cert = $key_entity->getKeyValue();
        }
        else {
          throw new SamlError('IdP encryption cert setting is of type "key" but the Key module is not installed.', SamlError::SETTINGS_INVALID);
        }
      }
      elseif ($type === 'file') {
        $encryption_cert = file_get_contents(substr($encryption_cert, 5));
        if ($encryption_cert === FALSE) {
          throw new SamlError('Could not read IdP encryption cert file.', SamlError::PRIVATE_KEY_FILE_NOT_FOUND);
        }
      }
    }
    if ($add_idp_cert || ($add_idp_encryption_cert && !$encryption_cert)) {
      $certs = $config->get('idp_certs') ?? [];
      if ($add_idp_encryption_cert && !$add_idp_cert) {
        $certs = array_slice($certs, 0, 1);
      }
      foreach ($certs as $i => $cert) {
        if (isset($certs[$i]) && !is_string($certs[$i])) {
          $nr = ($i ? " $i" : '');
          throw new SamlError("IdP cert setting$nr is not a string.", SamlError::SETTINGS_INVALID);
        }
        $type = strstr($cert, ':', TRUE);
        if ($type === 'key') {
          if ($key_repository) {
            $cert = substr($cert, 4);
            $key_entity = $key_repository->getKey($cert);
            if (!$key_entity) {
              throw new SamlError("IdP cert '$cert' not found.", SamlError::SETTINGS_INVALID);
            }
            $certs[$i] = $key_entity->getKeyValue();
          }
          else {
            $nr = ($i ? " $i" : '');
            throw new SamlError("IdP cert setting$nr is of type \"key\" but the Key module is not installed.", SamlError::SETTINGS_INVALID);
          }
        }
        elseif ($type === 'file') {
          $certs[$i] = file_get_contents(substr($cert, 5));
          if ($certs[$i] === FALSE) {
            $nr = ($i ? " $i" : '');
            throw new SamlError("Could not read IdP cert$nr file.", SamlError::PRIVATE_KEY_FILE_NOT_FOUND);
          }
        }
      }
    }
    // @todo remove in 4.x: not applicable after samlauth_update_8304().
    // @todo at the same time as removing this, uncomment samlauth_update_8400.
    if (!$certs && !$encryption_cert) {
      $old_cert = $config->get('idp_x509_certificate');
      $old_cert_multi = $config->get('idp_x509_certificate_multi');
      if ($old_cert || $old_cert_multi) {
        $certs = $old_cert ? [$old_cert] : [];
        if ($old_cert_multi) {
          if ($config->get('idp_cert_type') === 'encryption') {
            $encryption_cert = $old_cert_multi;
          }
          else {
            $certs[] = $old_cert_multi;
          }
        }
      }
    }
    // If we don't set a separate 'x509certMulti > encryption' cert, the
    // 'main' cert (not 'x509certMulti > signing') is used for encryption so
    // it must be set. If we have a single 'main/signing' cert, we can set it
    // in either 'x509certMulti > signing' or as the main cert - both is not
    // necessary. This can be encoded in several arbitrary ways, e.g.:
    if ($encryption_cert) {
      $library_config['idp']['x509certMulti'] = [
        // This is an array, but the library never uses anything but the
        // first value.
        'encryption' => [$encryption_cert],
        'signing' => $certs,
      ];
    }
    elseif ($certs) {
      if (count($certs) == 1 || $add_idp_encryption_cert) {
        $library_config['idp']['x509cert'] = reset($certs);
      }
      if (count($certs) > 1) {
        $library_config['idp']['x509certMulti']['signing'] = $certs;
      }
    }

    return $library_config;
  }

}
