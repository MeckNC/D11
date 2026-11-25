<?php

namespace Drupal\Tests\acquia_dam\Unit;

use Drupal\acquia_dam\AcquiadamAuthService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests single site authentication logic in AcquiadamAuthService.
 *
 * @group acquia_dam_unit
 * @coversDefaultClass \Drupal\acquia_dam\AcquiadamAuthService
 */
#[Group('acquia_dam_unit')]
class AcquiadamAuthServiceSingleSiteAuthTest extends UnitTestCase {

  /**
   * The authentication service.
   *
   * @var \Drupal\acquia_dam\AcquiadamAuthService
   */
  protected $authService;

  /**
   * Mock config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $configFactory;

  /**
   * Mock current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $currentUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->configFactory = $this->createMock('Drupal\Core\Config\ConfigFactoryInterface');
    $this->currentUser = $this->createMock('Drupal\Core\Session\AccountProxyInterface');

    // Create minimal mocks for other dependencies.
    $userData = $this->createMock('Drupal\user\UserData');
    $httpClient = $this->createMock('GuzzleHttp\ClientInterface');
    $state = $this->createMock('Drupal\Core\State\State');
    $moduleHandler = $this->createMock('Drupal\Core\Extension\ModuleHandlerInterface');
    $logger = $this->createMock('Psr\Log\LoggerInterface');
    $cacheTagsInvalidator = $this->createMock('Drupal\Core\Cache\CacheTagsInvalidatorInterface');
    $damLoggerChannel = $this->createMock('Drupal\Core\Logger\LoggerChannelInterface');
    $entityTypeManager = $this->createMock('Drupal\Core\Entity\EntityTypeManagerInterface');

    $this->authService = new AcquiadamAuthService(
      $userData,
      $this->configFactory,
      $httpClient,
      $state,
      $moduleHandler,
      $logger,
      $cacheTagsInvalidator,
      $damLoggerChannel,
      $entityTypeManager,
      $this->currentUser,
      NULL
    );
  }

  /**
   * Data provider for canUseSingleSiteAuth tests.
   *
   * @return array
   *   Test scenarios.
   */
  public static function canUseSingleSiteAuthDataProvider(): array {
    return [
      'feature disabled' => [
        'enabled' => FALSE,
        'roles' => ['administrator'],
        'user_roles' => ['administrator'],
        'expected' => FALSE,
      ],
      'enabled with matching role' => [
        'enabled' => TRUE,
        'roles' => ['administrator', 'content_editor'],
        'user_roles' => ['authenticated', 'content_editor'],
        'expected' => TRUE,
      ],
      'enabled without matching role' => [
        'enabled' => TRUE,
        'roles' => ['administrator'],
        'user_roles' => ['authenticated', 'content_editor'],
        'expected' => FALSE,
      ],
      'enabled with empty roles list' => [
        'enabled' => TRUE,
        'roles' => [],
        'user_roles' => ['administrator'],
        'expected' => FALSE,
      ],
      'enabled with multiple matching roles' => [
        'enabled' => TRUE,
        'roles' => ['administrator', 'content_editor', 'content_author'],
        'user_roles' => ['authenticated', 'administrator', 'content_editor'],
        'expected' => TRUE,
      ],
    ];
  }

  /**
   * Tests canUseSingleSiteAuth method.
   *
   * @dataProvider canUseSingleSiteAuthDataProvider
   *
   * @covers ::canUseSingleSiteAuth
   */
  #[DataProvider('canUseSingleSiteAuthDataProvider')]
  public function testCanUseSingleSiteAuth(
    bool $enabled,
    array $roles,
    array $user_roles,
    bool $expected
  ): void {
    // Mock config.
    $config = $this->createMock('Drupal\Core\Config\ImmutableConfig');
    $config->expects($this->any())
      ->method('get')
      ->willReturnCallback(function ($key, $default = NULL) use ($enabled, $roles) {
        if ($key === 'single_site_auth_enabled') {
          return $enabled;
        }
        if ($key === 'single_site_auth_roles') {
          return $roles;
        }
        return $default;
      });

    $this->configFactory->expects($this->once())
      ->method('get')
      ->with('acquia_dam.settings')
      ->willReturn($config);

    // Mock current user roles.
    if ($enabled && !empty($roles)) {
      $this->currentUser->expects($this->once())
        ->method('getRoles')
        ->willReturn($user_roles);
    }

    $result = $this->authService->canUseSingleSiteAuth();
    $this->assertEquals($expected, $result);
  }

  /**
   * Tests that canUseSingleSiteAuth returns FALSE when user has no roles.
   *
   * @covers ::canUseSingleSiteAuth
   */
  public function testCanUseSingleSiteAuthNoUserRoles(): void {
    // Mock config - enabled with allowed roles.
    $config = $this->createMock('Drupal\Core\Config\ImmutableConfig');
    $config->expects($this->any())
      ->method('get')
      ->willReturnCallback(function ($key, $default = NULL) {
        if ($key === 'single_site_auth_enabled') {
          return TRUE;
        }
        if ($key === 'single_site_auth_roles') {
          return ['administrator'];
        }
        return $default;
      });

    $this->configFactory->expects($this->once())
      ->method('get')
      ->with('acquia_dam.settings')
      ->willReturn($config);

    // User has no roles.
    $this->currentUser->expects($this->once())
      ->method('getRoles')
      ->willReturn([]);

    $result = $this->authService->canUseSingleSiteAuth();
    $this->assertFalse($result);
  }

}
