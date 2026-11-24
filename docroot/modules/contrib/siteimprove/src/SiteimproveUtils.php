<?php

namespace Drupal\siteimprove;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\RfcLogLevel;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\Core\Utility\Error;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Language\LanguageInterface;
use Drupal\siteimprove\Plugin\SiteimproveDomainManager;
use GuzzleHttp\Client;

/**
 * Utility functions for Siteimprove.ai.
 */
class SiteimproveUtils {

  use StringTranslationTrait;

  const TOKEN_REQUEST_URL = 'https://my2.siteimprove.com/auth/token';

  /**
   * Current user service.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Drupal Configuration storage service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * HTTP Client.
   *
   * @var \GuzzleHttp\Client
   */
  protected $httpClient;

  /**
   * Drupal RouteMatch service.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * Drupal PatchMatcher service.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * Siteimprove.ai Domain Manager.
   *
   * @var \Drupal\siteimprove\Plugin\SiteimproveDomainManager
   */
  protected $siteimproveDomainManager;

  /**
   * Drupal logging service.
   *
   * Using the 'Siteimprove.ai' channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * Drupal language manger service.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   *  Drupal entity repository.
   *
   * @var \Drupal\Core\Entity\EntityRepositoryInterface
   */
  protected $entityRepository;

  /**
   * SiteimproveUtils constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   Drupal Configuration storage service.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   Current user service.
   * @param \GuzzleHttp\Client $http_client
   *   HTTP Client.
   * @param \Drupal\Core\Routing\RouteMatchInterface $routeMatch
   *   Drupal RouteMatch service.
   * @param \Drupal\Core\Path\PathMatcherInterface $pathMatcher
   *   Drupal PatchMatcher service.
   * @param \Drupal\siteimprove\Plugin\SiteimproveDomainManager $siteimproveDomainManager
   *   Siteimprove.ai Domain Manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannelFactory
   *   Logger channel factory.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   Drupal language manager service.
   * @param \Drupal\Core\Entity\EntityRepositoryInterface $entity_repository
   *   The entity repository.
   */
  public function __construct(ConfigFactoryInterface $config_factory, AccountInterface $current_user, Client $http_client, RouteMatchInterface $routeMatch, PathMatcherInterface $pathMatcher, SiteimproveDomainManager $siteimproveDomainManager, LoggerChannelFactoryInterface $loggerChannelFactory, LanguageManagerInterface $language_manager, EntityRepositoryInterface $entity_repository) {
    $this->configFactory = $config_factory;
    $this->currentUser = $current_user;
    $this->httpClient = $http_client;
    $this->routeMatch = $routeMatch;
    $this->pathMatcher = $pathMatcher;
    $this->siteimproveDomainManager = $siteimproveDomainManager;
    $this->logger = $loggerChannelFactory->get('Siteimprove');
    $this->languageManager = $language_manager;
    $this->entityRepository = $entity_repository;
  }

  /**
   * Return Siteimprove.ai token.
   */
  public function requestToken() {

    try {
      // Request new token.
      $response = $this->httpClient->get(self::getTokenRequestUrl(),
        ['headers' => ['Accept' => 'application/json']]);

      $data = (string) $response->getBody();
      if (!empty($data)) {
        $json = json_decode($data);
        if (!empty($json->token)) {
          return $json->token;
        }
        else {
          throw new \Exception();
        }
      }
      else {
        throw new \Exception();
      }
    }
    catch (\Exception $e) {
      $this->logger->log(RfcLogLevel::ERROR, 'There was an error requesting a new token. %type: @message in %function (line %line of %file).', Error::decodeException($e));
    }

    return FALSE;
  }

  /**
   * Prepare the token request URL.
   *
   * @return string
   *   The prepared token request URL.
   */
  public static function getTokenRequestUrl() {
    return self::TOKEN_REQUEST_URL . '?cms=Drupal-' . \Drupal::VERSION;
  }

  /**
   * Return Siteimprove.ai js library.
   *
   * @param bool $use_latest_experience
   *   Use latest version of overlay when set to true.
   *
   * @return string
   *   Siteimprove.ai js library.
   */
  public function getSiteimproveOverlayLibrary($use_latest_experience) {
    if ($use_latest_experience) {
      return 'siteimprove/siteimprove.overlay_latest';
    }
    else {
      return 'siteimprove/siteimprove.overlay';
    }
  }

  /**
   * Return siteimprove js library.
   */
  public function getSiteimproveLibrary() {
    return 'siteimprove/siteimprove';
  }

  /**
   * Return siteimprove js settings.
   *
   * @param array $url
   *   Urls to input or recheck.
   * @param string $type
   *   Action: recheck_url|input_url.
   * @param bool $auto
   *   Automatic calling to the defined method.
   *
   * @return array
   *   JS settings.
   */
  public function getSiteimproveSettings(array $url, $type, $auto = TRUE) {
    return [
      'url' => $url,
      'auto' => $auto,
    ];
  }

  /**
   * Return siteimprove token.
   *
   * @return array|mixed|null
   *   Siteimprove.ai Token.
   */
  public function getSiteimproveToken() {
    return $this->configFactory->get('siteimprove.settings')->get('token');
  }

  /**
   * Return frontend urls for given entity.
   *
   * @param \Drupal\Core\Entity\EntityInterface|null $entity
   *   Entity to get frontend urls for.
   *
   * @return array
   *   Returns an array of frontend urls for entity.
   *
   * @throws \Drupal\Core\Entity\EntityMalformedException
   */
  public function getEntityUrls(?EntityInterface $entity) {
    if (is_null($entity) || !$entity->hasLinkTemplate('canonical')) {
      return [];
    }

    $domains = $this->getEntityDomains($entity);
    $urls = [];

    // If entity is frontpage, add base URL to domains.
    if ($this->pathMatcher->isFrontPage()) {
      $front = Url::fromRoute('<front>')->toString(TRUE);
      $fallback_language = $this->isCurrentLanguageSelectedFallback();
      $base_path = \Drupal::request()->getBasePath();

      foreach ($domains as $domain) {
        $domain = $this->ensureScheme($domain);

        // Add the base path/root when language is set as fallback.
        if ($fallback_language) {
          $urls[] = $domain . $base_path;
          // Siteimprove internally uses base path / root with a leading slash.
          if (substr($base_path, -1) !== '/') {
            $urls[] = $domain . $base_path . '/';
          }
        }
        $urls[] = $domain . $front->getGeneratedUrl();
      }
    }

    // Prepare entity URLs.
    try {
      /** @var \Drupal\Core\Entity\EntityInterface $entity */
      $entity = $this->entityRepository->getTranslationFromContext($entity);
      $url_relative = $entity->toUrl('canonical', ['absolute' => FALSE])->toString(TRUE);

      foreach ($domains as $domain) {
        // Ensure that the domain includes a scheme.
        $domain = $this->ensureScheme($domain);

        // Ensure that the URL is relative.
        // Domain Access sometimes returns the absolute URL.
        $url_generated = parse_url($url_relative->getGeneratedUrl(), PHP_URL_PATH);

        $urls[] = $domain . $url_generated;
      }
    }
    catch (\Exception $e) {
      // Do nothing.
    }

    return array_unique($urls);
  }

  /**
   * Return frontend urls for the current route.
   *
   * @param \Drupal\Core\Entity\EntityInterface|null $entity
   *   Entity to get frontend urls for.
   *
   * @return array
   *   Returns an array of frontend urls.
   */
  public function getUrls(?EntityInterface $entity = NULL) {
    $urls = [];

    if (is_object($entity) && $entity->hasLinkTemplate('canonical')) {
      $urls = $this->getEntityUrls($entity);
    }
    else {
      $domains = $this->getEntityDomains();
      $current_url = Url::fromRoute('<current>');

      // Create urls for active frontend domains.
      foreach ($domains as $domain) {
        $urls[] = $domain . $current_url->toString();
      }
    }

    return $urls;
  }

  /**
   * Get active domain names for entity.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   Entity to get domain names for.
   *
   * @return array
   *   Array of domain names without trailing slash.
   */
  public function getEntityDomains(?EntityInterface $entity = NULL) {
    // Get the active frontend domain plugin.
    $config = $this->configFactory->get('siteimprove.settings');
    /** @var \Drupal\siteimprove\Plugin\SiteimproveDomainBase $plugin */
    $plugin = $this->siteimproveDomainManager->createInstance($config->get('domain_plugin_id'));

    // Get active domains.
    return $plugin->getUrls($entity);
  }

  /**
   * Check if the current language is the select fallback language.
   *
   * @return bool
   */
  private function isCurrentLanguageSelectedFallback(): bool {
    $config = $this->configFactory->get('language.negotiation');
    $selected = $config->get('selected_langcode');

    $selected_langcode = ($selected === 'site_default')
      ? $this->languageManager->getDefaultLanguage()->getId()
      : $selected;

    $current_langcode = $this->languageManager
      ->getCurrentLanguage(LanguageInterface::TYPE_CONTENT)
      ->getId();

    return $current_langcode === $selected_langcode;
  }

  /**
   * Ensure a URL has a scheme, otherwise prepend current request scheme.
   *
   * @param string $url
   *   The $url to be checked for a scheme.
   * @param bool $reset
   *  Reset internal cache.
   *
   * @return string
   */
  private function ensureScheme(string $url, $reset = FALSE): string {
    static $cache = [];

    if (isset($cache[$url]) || $reset) {
      return $cache[$url];
    }

    if (parse_url($url, PHP_URL_SCHEME)) {
      return $cache[$url] = $url;
    }

    $request = \Drupal::request();
    $scheme = $request->getScheme();

    if (str_starts_with($url, '//')) {
      return $cache[$url] = $scheme . ':' . $url;
    }

    return $cache[$url] = $scheme . '://' . ltrim($url, '/');

  }
}
