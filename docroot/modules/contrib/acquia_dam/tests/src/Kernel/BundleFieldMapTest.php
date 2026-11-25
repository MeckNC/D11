<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\jsonapi\ResourceType\ResourceType;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests bundle field map registration for JSON:API support.
 *
 * @group acquia_dam_kernel
 * @group jsonapi
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class BundleFieldMapTest extends AcquiaDamKernelTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   *
   * The canvas module ships incomplete config schema (no schema for
   * editor.editor.canvas_html_block), which is unrelated to acquia_dam.
   */
  // phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'serialization',
    'jsonapi',
  ];

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The bundle field map service.
   *
   * @var \Drupal\acquia_dam\BundleFieldMapService
   */
  protected $bundleFieldMapService;

  /**
   * The JSON:API resource type repository.
   *
   * @var \Drupal\jsonapi\ResourceType\ResourceTypeRepositoryInterface
   */
  protected $resourceTypeRepository;

  /**
   * The JSON:API serializer.
   *
   * @var \Drupal\jsonapi\Serializer\Serializer
   */
  protected $serializer;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->entityFieldManager     = $this->container->get('entity_field.manager');
    $this->bundleFieldMapService  = $this->container->get('acquia_dam.bundle_field_map');
    $this->resourceTypeRepository = $this->container->get('jsonapi.resource_type.repository');
    $this->serializer             = $this->container->get('jsonapi.serializer');
  }

  /**
   * Creates a DAM media type and registers its bundle fields.
   *
   * Centralises the repeated "create a DAM bundle, register fields" pattern.
   * Tests that deliberately skip registerBundleFields() (e.g. the hook and
   * idempotency tests) should call the individual factory methods directly.
   *
   * @param string $creator_method
   *   AcquiaDamKernelTestBase factory method name, e.g. 'createImageMediaType'.
   *
   * @return \Drupal\media\Entity\MediaType
   *   The created media type, with bundle fields already registered.
   */
  private function createRegisteredDamMediaType(string $creator_method = 'createImageMediaType'): MediaType {
    $media_type = $this->$creator_method();
    $this->bundleFieldMapService->registerBundleFields();
    return $media_type;
  }

  /**
   * Returns the JSON:API resource type for a media bundle.
   *
   * @param \Drupal\media\Entity\MediaType $media_type
   *   The media type to look up.
   *
   * @return \Drupal\jsonapi\ResourceType\ResourceType
   *   The resource type.
   */
  private function getMediaResourceType(MediaType $media_type): ResourceType {
    return $this->resourceTypeRepository->get('media', $media_type->id());
  }

  /**
   * Tests that DAM bundle fields are registered in field map.
   */
  public function testBundleFieldsRegisteredInFieldMap(): void {
    $media_type = $this->createRegisteredDamMediaType();

    $field_map = $this->entityFieldManager->getFieldMap()['media'];
    $this->assertArrayHasKey('acquia_dam_asset_id', $field_map);
    $this->assertContains($media_type->id(), $field_map['acquia_dam_asset_id']['bundles']);
  }

  /**
   * Tests that JSON:API recognizes DAM bundle fields.
   */
  public function testJsonApiRecognizesDamFields(): void {
    $resource_type = $this->getMediaResourceType($this->createRegisteredDamMediaType());

    $this->assertTrue($resource_type->hasField('acquia_dam_asset_id'));
    $this->assertTrue($resource_type->hasField('acquia_dam_expiry_date'));
    $this->assertTrue($resource_type->hasField('acquia_dam_embed_codes'));
  }

  /**
   * Tests JSON:API can denormalize DAM media with mocked POST data.
   *
   * This tests the core issue: creating DAM media via JSON:API POST.
   */
  public function testJsonApiDenormalizationWithMockedPostData(): void {
    $resource_type = $this->getMediaResourceType($this->createRegisteredDamMediaType());

    $entity = $this->serializer->denormalize(
      [
        'name' => 'Test Asset from JSON:API',
        'acquia_dam_asset_id' => ['asset_id' => 'mock-asset-12345'],
      ],
      Media::class,
      'api_json',
      ['resource_type' => $resource_type]
    );

    $this->assertInstanceOf(Media::class, $entity);
    $this->assertEquals('Test Asset from JSON:API', $entity->label());
    $this->assertEquals('mock-asset-12345', $entity->get('acquia_dam_asset_id')->asset_id);
  }

  /**
   * Tests JSON:API serialization includes DAM fields.
   */
  public function testJsonApiSerializationIncludesDamFields(): void {
    $media_type    = $this->createRegisteredDamMediaType();
    $resource_type = $this->getMediaResourceType($media_type);

    $media = Media::create([
      'bundle'             => $media_type->id(),
      'name'               => 'Test Serialization',
      'acquia_dam_asset_id' => ['asset_id' => 'serialize-test-789'],
    ]);
    $media->save();

    $normalized = $this->serializer->normalize($media, 'api_json', [
      'resource_type' => $resource_type,
    ]);

    // Normalizing a raw content entity falls through to the core serialization
    // fallback, yielding a field-keyed array. The JSON:API resource-object
    // 'data' wrapper is only added by the top-level document normalizer in the
    // real request path.
    $this->assertArrayHasKey('acquia_dam_asset_id', $normalized);
    $this->assertSame('serialize-test-789', $normalized['acquia_dam_asset_id'][0]['asset_id']);
  }

  /**
   * Tests hook_entity_bundle_create registers fields automatically.
   *
   * Does NOT call registerBundleFields() explicitly — the point here is to
   * verify the hook fires it automatically on bundle creation.
   */
  public function testBundleCreationHookAutoRegistersFields(): void {
    $this->entityFieldManager->clearCachedFieldDefinitions();

    // Creating the media type triggers hook_entity_bundle_create, which should
    // call registerBundleFields() without any explicit invocation here.
    $resource_type = $this->getMediaResourceType($this->createVideoMediaType());

    $this->assertTrue($resource_type->hasField('acquia_dam_asset_id'));
  }

  /**
   * Tests non-DAM bundles don't get DAM fields.
   */
  public function testNonDamBundlesExcluded(): void {
    $this->createMediaType('image', ['id' => 'regular_image', 'label' => 'Regular Image']);
    $dam_resource = $this->getMediaResourceType($this->createRegisteredDamMediaType());

    $this->assertFalse(
      $this->resourceTypeRepository->get('media', 'regular_image')->hasField('acquia_dam_asset_id')
    );
    $this->assertTrue($dam_resource->hasField('acquia_dam_asset_id'));
  }

  /**
   * Tests multiple DAM bundles all get fields registered.
   */
  public function testMultipleDamBundlesRegistered(): void {
    $bundles = ['image', 'video', 'document'];
    $media_types = [];
    foreach ($bundles as $type) {
      $media_types[$type] = $this->{'create' . ucfirst($type) . 'MediaType'}();
    }

    // Register once for all bundles created above.
    $this->bundleFieldMapService->registerBundleFields();

    // Verify each bundle has fields in JSON:API.
    foreach ($bundles as $type) {
      $this->assertTrue(
        $this->getMediaResourceType($media_types[$type])->hasField('acquia_dam_asset_id'),
        "Expected 'acquia_dam_asset_id' to be registered for the '$type' bundle."
      );
    }
  }

  /**
   * Tests field registration is idempotent.
   *
   * Does NOT use createRegisteredDamMediaType() because the test needs to call
   * registerBundleFields() a specific number of times itself to verify
   * idempotency — using the helper would add an implicit extra call.
   */
  public function testFieldRegistrationIsIdempotent(): void {
    $media_type = $this->createImageMediaType();

    // Register multiple times.
    $this->bundleFieldMapService->registerBundleFields();
    $this->bundleFieldMapService->registerBundleFields();
    $this->bundleFieldMapService->registerBundleFields();

    $this->assertTrue($this->getMediaResourceType($media_type)->hasField('acquia_dam_asset_id'));

    $field_map = $this->entityFieldManager->getFieldMap()['media'];
    $this->assertSame(
      1,
      count(array_keys($field_map['acquia_dam_asset_id']['bundles'], $media_type->id())),
      'Bundle ID should appear exactly once in the field map after repeated registration.'
    );
  }

}
