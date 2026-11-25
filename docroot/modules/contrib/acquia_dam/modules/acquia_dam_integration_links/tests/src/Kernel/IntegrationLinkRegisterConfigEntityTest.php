<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_integration_links\Kernel;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\IntegrationLinkRegister;
use Drupal\Core\Config\Entity\ConfigEntityInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\media\MediaInterface;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\user\Entity\Role;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests config entity support in the integration link register.
 *
 * Canvas content templates and page variants are config entities. These tests
 * cover the eligibility allowlist, the description label for entities without
 * bundles, and the URL and tracking row written when one is registered. A core
 * config entity with an edit form route (user role) stands in for the Canvas
 * entities, so the tests do not need Canvas installed.
 *
 * @group acquia_dam
 * @group acquia_dam_integration_links
 * @group orca_ignore
 */
#[Group('acquia_dam')]
#[Group('acquia_dam_integration_links')]
#[Group('orca_ignore')]
#[RunTestsInSeparateProcesses]
class IntegrationLinkRegisterConfigEntityTest extends AcquiaDamKernelTestBase {

  use ContentTypeCreationTrait;

  /**
   * The DAM asset UUID used across tests.
   */
  const ASSET_UUID = '0324b0b2-5293-4aa0-b0aa-c85b003395e2';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'node',
    'acquia_dam',
    'acquia_dam_integration_links',
    'acquia_dam_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig('node');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->setDamSiteToken();
  }

  /**
   * Builds an IntegrationLinkRegister with the DAM client mocked.
   *
   * Everything else is real (database, queue, bundle info), so the URL and
   * tracking code paths under test are the production ones.
   *
   * @param \Drupal\Core\Entity\EntityInterface|null $loaded_entity
   *   The entity the entity repository returns for loadEntityByUuid().
   *
   * @return array
   *   The register and the DAM client mock.
   */
  protected function buildRegister(?EntityInterface $loaded_entity): array {
    $client = $this->createMock(AcquiaDamClient::class);
    $client->method('registerIntegrationLink')->willReturn([
      'uuid' => 'ae93661e-bc39-4997-8f7d-c957aaade231',
    ]);

    $client_factory = $this->createMock(AcquiaDamClientFactory::class);
    $client_factory->method('getSiteClient')->willReturn($client);

    $entity_repository = $this->createMock(EntityRepositoryInterface::class);
    $entity_repository->method('loadEntityByUuid')->willReturn($loaded_entity);

    $register = new IntegrationLinkRegister(
      $client_factory,
      $this->container->get('database'),
      $this->createMock(LoggerChannelInterface::class),
      $this->container->get('entity_type.bundle.info'),
      $this->container->get('queue'),
      $entity_repository
    );

    return [$register, $client];
  }

  /**
   * Invokes a protected method of the register.
   */
  protected function invokeProtected(object $object, string $method, mixed ...$arguments): mixed {
    $reflection = new \ReflectionMethod($object, $method);
    return $reflection->invoke($object, ...$arguments);
  }

  /**
   * Tests the config entity allowlist in isEntityEligible().
   */
  public function testIsEntityEligibleForCanvasConfigEntities(): void {
    $enhanced = $this->container->get('acquia_dam_integration_links.enhanced_register');
    $config_entity = function (string $type_id): ConfigEntityInterface {
      $entity = $this->createMock(ConfigEntityInterface::class);
      $entity->method('getEntityTypeId')->willReturn($type_id);
      return $entity;
    };

    // The allowlist accepts the two Canvas config entity types.
    $this->assertTrue($this->invokeProtected($enhanced, 'isEntityEligible', $config_entity('content_template')));
    $this->assertTrue($this->invokeProtected($enhanced, 'isEntityEligible', $config_entity('page_variant')));
    // Any other config entity stays ineligible.
    $this->assertFalse($this->invokeProtected($enhanced, 'isEntityEligible', $config_entity('user_role')));
    $this->assertFalse($this->invokeProtected($enhanced, 'isEntityEligible', $config_entity('media_type')));

    // Media remains excluded: it is tracked by the main module.
    $this->assertFalse($this->invokeProtected($enhanced, 'isEntityEligible', $this->createMock(MediaInterface::class)));
  }

  /**
   * Tests the description for config entities and label truncation.
   */
  public function testGenerateIntegrationLinkDescription(): void {
    [$register] = $this->buildRegister(NULL);

    // Config entities have no bundles: the entity type id is used.
    $role = Role::create(['id' => 'editor_test', 'label' => 'Editor test']);
    $this->assertSame(
      'user_role titled "Editor test"',
      $this->invokeProtected($register, 'generateIntegrationLinkDescription', $role)
    );

    // Config entity labels longer than 195 chars are truncated.
    $role = Role::create(['id' => 'long_label', 'label' => str_repeat('x', 200)]);
    $this->assertSame(
      'user_role titled "' . str_repeat('x', 192) . '..."',
      $this->invokeProtected($register, 'generateIntegrationLinkDescription', $role)
    );

    // Content entities keep the bundle label, truncated to 50 chars.
    $this->createContentType([
      'type' => 'page',
      'name' => str_repeat('y', 60),
    ]);
    $node = $this->createMock(ContentEntityInterface::class);
    $node->method('getEntityTypeId')->willReturn('node');
    $node->method('bundle')->willReturn('page');
    $node->method('label')->willReturn('A node');
    $this->assertSame(
      str_repeat('y', 47) . '... titled "A node"',
      $this->invokeProtected($register, 'generateIntegrationLinkDescription', $node)
    );
  }

  /**
   * Tests the URL generated for a config entity with an edit form.
   */
  public function testGetIntegrationLinkUrlForConfigEntity(): void {
    $role = Role::create(['id' => 'editor_test', 'label' => 'Editor test']);
    [$register] = $this->buildRegister(NULL);

    // Without a request (cron, Drush) the URL is still absolute.
    $url = $this->invokeProtected($register, 'getIntegrationLinkUrl', $role);
    $this->assertStringStartsWith('http', $url);
    $this->assertStringEndsWith('/admin/people/roles/manage/editor_test', $url);

    // On a web request the URL generator uses the request's scheme and host,
    // so no request needs to be injected into the register.
    $request = Request::create('https://dam-test.example/');
    $this->container->get('router.request_context')->fromRequest($request);
    $this->assertSame(
      'https://dam-test.example/admin/people/roles/manage/editor_test',
      $this->invokeProtected($register, 'getIntegrationLinkUrl', $role)
    );
  }

  /**
   * Tests that a config entity with no routable page has no URL.
   */
  public function testGetIntegrationLinkUrlWithoutRoute(): void {
    $config_entity = $this->createMock(ConfigEntityInterface::class);
    $config_entity->method('getEntityTypeId')->willReturn('entity_without_route');
    $config_entity->method('id')->willReturn('foo');

    [$register] = $this->buildRegister(NULL);
    $this->assertNull($this->invokeProtected($register, 'getIntegrationLinkUrl', $config_entity));
  }

  /**
   * Tests that registering a config entity sends its URL and tracks it.
   */
  public function testRegisterIntegrationLinkForConfigEntity(): void {
    $role = Role::create(['id' => 'editor_test', 'label' => 'Editor test']);
    $uuid = $role->uuid();
    [$register, $client] = $this->buildRegister($role);

    $client->expects($this->once())
      ->method('registerIntegrationLink')
      ->with(
        self::ASSET_UUID,
        $this->stringEndsWith('/admin/people/roles/manage/editor_test'),
        'user_role titled "Editor test"'
      );

    $register->registerIntegrationLink(self::ASSET_UUID, 'user_role', $uuid);

    $row = $this->container->get('database')
      ->select('acquia_dam_integration_link_tracking', 't')
      ->fields('t', ['entity_uuid', 'entity_type', 'asset_uuid', 'path'])
      ->condition('entity_uuid', $uuid)
      ->execute()
      ->fetchAssoc();

    $this->assertNotEmpty($row, 'The config entity was not tracked.');
    $this->assertSame('user_role', $row['entity_type']);
    $this->assertSame(self::ASSET_UUID, $row['asset_uuid']);
    $this->assertStringStartsWith('http', $row['path']);
  }

  /**
   * Tests that nothing is registered when no URL can be generated.
   */
  public function testRegisterIntegrationLinkSkippedWithoutUrl(): void {
    $uuid = 'd3e93333-d0e6-42dc-8d78-8b05c5f8e7c2';
    $config_entity = $this->createMock(ConfigEntityInterface::class);
    $config_entity->method('getEntityTypeId')->willReturn('entity_without_route');
    $config_entity->method('uuid')->willReturn($uuid);
    $config_entity->method('id')->willReturn('foo');

    [$register, $client] = $this->buildRegister($config_entity);
    $client->expects($this->never())->method('registerIntegrationLink');

    $register->registerIntegrationLink(self::ASSET_UUID, 'entity_without_route', $uuid);

    $count = (int) $this->container->get('database')
      ->select('acquia_dam_integration_link_tracking', 't')
      ->condition('entity_uuid', $uuid)
      ->countQuery()
      ->execute()
      ->fetchField();
    $this->assertSame(0, $count);
  }

}
