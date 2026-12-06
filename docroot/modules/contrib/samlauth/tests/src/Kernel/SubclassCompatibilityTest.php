<?php

declare(strict_types=1);

namespace Drupal\Tests\samlauth\Kernel;

use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\samlauth\Controller\SamlController;
use Drupal\samlauth\Event\SamlauthLibraryConfigAlterEvent;
use Drupal\samlauth\Event\SamlauthUserLinkEvent;
use Drupal\samlauth\Event\SamlauthUserSyncEvent;
use Drupal\samlauth\EventSubscriber\AccessDeniedSubscriber;
use Drupal\samlauth\EventSubscriber\RedirectUserLoginFormSubscriber;
use Drupal\samlauth\Routing\RerouteUserLogoutSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyAccessDeniedSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyLoginLogoutMenuLink;
use Drupal\Tests\samlauth\Fixtures\LegacyRedirectUserLoginFormSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyRerouteUserLogoutSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacySamlauthLibraryConfigAlterEvent;
use Drupal\Tests\samlauth\Fixtures\LegacySamlauthUserLinkEvent;
use Drupal\Tests\samlauth\Fixtures\LegacySamlauthUserSyncEvent;
use Drupal\Tests\samlauth\Fixtures\LegacySamlController;
use Drupal\Tests\samlauth\Fixtures\LegacySamlService;
use Drupal\Tests\samlauth\Fixtures\LegacyUserFieldsEventSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyUserRolesEventSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyUserSyncEventSubscriber;
use Drupal\Tests\samlauth\Fixtures\LegacyUserVisibleException;
use Drupal\Tests\samlauth\SamlTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that classes extending samlauth classes keep working in 8.x-3.x.
 *
 * The fixture classes are written the way custom code could be written
 * against samlauth 8.x-3.14: methods are overridden without return types,
 * properties are redeclared without types, and constructors are called with
 * the arguments that existed in that version.
 *
 * @group samlauth
 *
 * @todo remove '@group' annotations when D11 is minimum Core version.
 */
#[Group('samlauth')]
#[RunTestsInSeparateProcesses]
final class SubclassCompatibilityTest extends KernelTestBase {

  use SamlTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'externalauth',
    'samlauth',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installConfig(['samlauth']);
    $this->setUpSamlConfig(['login_link_title' => 'Log in with SAML']);
  }

  /**
   * Tests subclasses of the service, event subscribers, plugin and exception.
   */
  public function testSubclasses(): void {
    $container = $this->container;
    $config_factory = $container->get('config.factory');
    $entity_type_manager = $container->get('entity_type.manager');
    $typed_data_manager = $container->get('typed_data_manager');
    $logger = $container->get('logger.channel.samlauth');

    $service = new LegacySamlService(
      $container->get('externalauth.externalauth'),
      $container->get('externalauth.authmap'),
      $config_factory,
      $entity_type_manager,
      $logger,
      $container->get('event_dispatcher'),
      $container->get('request_stack'),
      $container->get('tempstore.private'),
      $container->get('flood'),
      $container->get('current_user'),
      $container->get('messenger'),
      $container->get('string_translation'),
      $container->get('path.validator'),
      $container->get('token'),
      $container->get('keyvalue.expirable'),
      $container->get('datetime.time'),
    );
    $this->assertSame('/', $service->getRedirectUrl(TRUE, FALSE)->toString());

    $subscriber = new LegacyUserSyncEventSubscriber(
      $config_factory,
      $entity_type_manager,
      $typed_data_manager,
      $container->get('email.validator'),
      $logger,
      $container->get('messenger'),
      $container->get('string_translation'),
    );
    // The $config property was removed in 3.15 and is restored.
    $this->assertSame('Log in with SAML', $subscriber->getLegacyConfigValue('login_link_title'));

    $this->assertArrayHasKey('samlauth.user_sync', LegacyUserFieldsEventSubscriber::getSubscribedEvents());
    new LegacyUserFieldsEventSubscriber($config_factory, $logger, $typed_data_manager, $entity_type_manager);
    $this->assertArrayHasKey('samlauth.user_sync', LegacyUserRolesEventSubscriber::getSubscribedEvents());
    new LegacyUserRolesEventSubscriber($config_factory, $logger, $entity_type_manager);

    $link = LegacyLoginLogoutMenuLink::create($container, [], 'samlauth.test', ['provider' => 'samlauth']);
    $this->assertSame('samlauth.saml_controller_login', $link->getRouteName());

    // Loading these classes fails if a parent method has gained a return type.
    foreach ([
      LegacyAccessDeniedSubscriber::class => AccessDeniedSubscriber::class,
      LegacyRedirectUserLoginFormSubscriber::class => RedirectUserLoginFormSubscriber::class,
      LegacyRerouteUserLogoutSubscriber::class => RerouteUserLogoutSubscriber::class,
      LegacySamlauthUserSyncEvent::class => SamlauthUserSyncEvent::class,
      LegacySamlauthUserLinkEvent::class => SamlauthUserLinkEvent::class,
      LegacySamlauthLibraryConfigAlterEvent::class => SamlauthLibraryConfigAlterEvent::class,
    ] as $legacy_class => $parent_class) {
      $this->assertTrue(is_subclass_of($legacy_class, $parent_class));
    }

    $exception = new LegacyUserVisibleException('Message @arg', ['@arg' => 'value']);
    $exception->retranslate('en');
    $this->assertSame('Message value', $exception->getMessage());
  }

  /**
   * Tests a SamlController subclass that uses the 3.14 constructor arguments.
   */
  public function testControllerSubclass(): void {
    // Collect deprecations here, instead of using PHPUnit's / Drupal's methods
    // to expect them: those differ between the supported Core versions.
    $deprecations = [];
    set_error_handler(static function (int $errno, string $message) use (&$deprecations): bool {
      $deprecations[] = $message;
      return TRUE;
    }, E_USER_DEPRECATED);
    try {
      $controller = LegacySamlController::create($this->container);
      // The protected method that was removed in 3.15 is available to
      // subclasses again.
      $method = new \ReflectionMethod($controller, 'getUrlFromDestination');
      $this->assertNull($method->invoke($controller));
    }
    finally {
      restore_error_handler();
    }
    $suffix = ' is deprecated in samlauth:8.x-3.17 and it will be required in samlauth:4.0.0. See https://www.drupal.org/project/samlauth/issues/3643387';
    $this->assertSame([
      'Calling ' . SamlController::class . '::__construct() without the $currentUser argument' . $suffix,
      'Calling ' . SamlController::class . '::__construct() without the $csrfAccessCheck argument' . $suffix,
      SamlController::class . '::getUrlFromDestination() is deprecated in samlauth:8.x-3.17 and is removed from samlauth:4.0.0. Use \Drupal\samlauth\SamlService::getRedirectUrl() instead. See https://www.drupal.org/project/samlauth/issues/3643387',
    ], $deprecations);

    // The access check service and current user are still available.
    $route = $this->container->get('router.route_provider')->getRouteByName('samlauth.saml_controller_logout');
    $route_match = $this->container->get('current_route_match');
    $access = $controller->logoutAccess($route, $route_match, $this->container->get('current_user'));
    $this->assertTrue($access->isAllowed());
  }

  /**
   * Tests that the CSRF access check service can be replaced by any class.
   *
   * Other modules can replace the 'access_check.csrf' service by a class that
   * does not extend the Core class.
   */
  public function testReplacedCsrfAccessCheck(): void {
    $container = $this->container;
    $access_check = new class() implements AccessInterface {};
    $controller = new SamlController(
      $container->get('samlauth.saml'),
      $container->get('request_stack'),
      $container->get('config.factory'),
      $container->get('path.validator'),
      $container->get('renderer'),
      $container->get('token'),
      $container->get('messenger'),
      $container->get('logger.channel.samlauth'),
      $container->get('current_user'),
      $access_check,
    );
    $this->assertInstanceOf(SamlController::class, $controller);
  }

}
