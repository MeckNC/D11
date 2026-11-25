<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Plugin\QueueWorker;

use Drupal\media\Entity\Media;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Service\AcquiaDamUploadService;
use Drupal\Core\Field\FieldDefinitionListenerInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MediaMigrationQueueWorker.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Plugin\QueueWorker\MediaMigrationQueueWorker
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MediaMigrationQueueWorkerTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * The queue worker plugin.
   *
   * @var \Drupal\acquia_dam_migration_tools\Plugin\QueueWorker\MediaMigrationQueueWorker
   */
  protected $queueWorker;

  /**
   * Mock upload service.
   *
   * @var \Drupal\acquia_dam\Service\AcquiaDamUploadService|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $uploadServiceMock;

  /**
   * The created media type ID.
   *
   * @var string
   */
  protected string $mediaTypeId;

  /**
   * The source field name for the media type.
   *
   * @var string
   */
  protected string $sourceFieldName;

  /**
   * The target media type ID (Acquia DAM bundle).
   *
   * @var string
   */
  protected string $targetMediaTypeId;

  /**
   * The target managed field name.
   *
   * @var string
   */
  protected string $targetManagedField = 'acquia_dam_managed_image';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->uploadServiceMock = $this->createMock(AcquiaDamUploadService::class);

    $this->container->set('acquia_dam.upload_service', $this->uploadServiceMock);

    // Register a mock field_definition.listener service since the proxy class
    // is not available in kernel test environments.
    $field_listener = $this->createMock(FieldDefinitionListenerInterface::class);
    $this->container->set('field_definition.listener', $field_listener);
    $this->container->set('field_definition_listener', $field_listener);

    $manager = $this->container->get('plugin.manager.queue_worker');
    $this->queueWorker = $manager->createInstance('acquia_dam_media_migration');

    $media_type = MediaType::create([
      'id' => 'test_image',
      'label' => 'Test Image',
      'source' => 'file',
    ]);
    $media_type->save();
    $source_field = $media_type->getSource()->createSourceField($media_type);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();
    $media_type
      ->set('source_configuration', [
        'source_field' => $source_field->getName(),
      ])
      ->save();
    $this->mediaTypeId = $media_type->id();
    $this->sourceFieldName = $source_field->getName();

    // Register acquia_dam_asset_id field on the source bundle so the worker
    // can check/set migrated asset data.
    $source_asset_field = MediaSourceField::getFieldDefinition('media', $this->mediaTypeId, 'Asset reference');
    $this->container->get('field_definition_listener')->onFieldDefinitionCreate($source_asset_field);

    // Create a target Acquia DAM media type for the bundle change.
    $source_plugin_id = 'acquia_dam_asset:image';
    $target_media_type = MediaType::create([
      'id' => 'test_dam_target',
      'label' => 'Test DAM Target',
      'source' => $source_plugin_id,
      'source_configuration' => [
        'source_field' => 'acquia_dam_asset_id',
        'uri_scheme' => 'public',
      ],
    ]);
    $target_media_type->save();
    $this->targetMediaTypeId = $target_media_type->id();

    // Register acquia_dam_asset_id field on the target bundle.
    $target_asset_field = MediaSourceField::getFieldDefinition('media', $this->targetMediaTypeId, 'Asset reference');
    $this->container->get('field_definition_listener')->onFieldDefinitionCreate($target_asset_field);

    // Register acquia_dam_managed_image field on the target bundle.
    $managed_image_field = ManagedImageField::getFieldDefinition('media', $this->targetMediaTypeId);
    $this->container->get('field_definition_listener')->onFieldDefinitionCreate($managed_image_field);

    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
  }

  /**
   * Creates a test file entity.
   *
   * @return \Drupal\file\FileInterface
   *   The file entity.
   */
  private function createTestFile(): FileInterface {
    file_put_contents('public://test-image.png', 'fake-png-content');
    $file = File::create([
      'filename' => 'test-image.png',
      'uri' => 'public://test-image.png',
      'filemime' => 'image/png',
      'status' => 1,
    ]);
    $file->save();
    return $file;
  }

  /**
   * Creates a test media entity.
   *
   * @param \Drupal\file\FileInterface $file
   *   The file entity to reference.
   *
   * @return \Drupal\media\Entity\Media
   *   The media entity.
   */
  private function createTestMedia(FileInterface $file): Media {
    $media = Media::create([
      'bundle' => $this->mediaTypeId,
      'name' => 'Test Image Media',
      $this->sourceFieldName => ['target_id' => (int) $file->id()],
    ]);
    $media->save();
    return $media;
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemMissingMediaId(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->queueWorker->processItem(['media_type_id' => $this->mediaTypeId]);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemMissingMediaTypeId(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->queueWorker->processItem(['media_id' => 1]);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemMediaNotFound(): void {
    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Media entity not found');
    $this->queueWorker->processItem([
      'media_id' => 99999,
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => $this->sourceFieldName,
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
    ]);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemFileNotFound(): void {
    $file = $this->createTestFile();
    $media = $this->createTestMedia($file);

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('File not found for media');

    $this->queueWorker->processItem([
      'media_id' => (int) $media->id(),
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => 'nonexistent_field',
      'target_source_type' => 'acquia_dam_asset:image',
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
      'sync_method' => 'sync',
      'profile' => 'public',
    ]);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemSkipsAlreadyMigrated(): void {
    $file = $this->createTestFile();
    $media = $this->createTestMedia($file);

    // Simulate post-migration state: bundle already changed to target.
    $this->container->get('database')->update('media')
      ->fields(['bundle' => $this->targetMediaTypeId])
      ->condition('mid', (int) $media->id())
      ->execute();
    $this->container->get('database')->update('media_field_data')
      ->fields(['bundle' => $this->targetMediaTypeId])
      ->condition('mid', (int) $media->id())
      ->execute();

    // Clear caches so the field table gets the target bundle.
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

    // Reload and set acquia_dam_asset_id with target bundle.
    $media = Media::load($media->id());
    $media->set(MediaSourceField::SOURCE_FIELD_NAME, [
      'asset_id' => 'existing-asset-123',
      'version_id' => '1',
      'external_id' => 'existing-asset-123',
      'profile' => 'public',
    ]);
    $media->save();

    $this->uploadServiceMock->expects($this->never())
      ->method('uploadToDam');

    $this->queueWorker->processItem([
      'media_id' => (int) $media->id(),
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => $this->sourceFieldName,
      'target_source_type' => 'acquia_dam_asset:image',
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
      'sync_method' => 'sync',
      'profile' => 'public',
    ]);

    $progress = $this->container->get('state')->get('acquia_dam.migration_progress', []);
    self::assertArrayHasKey($this->mediaTypeId, $progress);
    self::assertEquals(1, $progress[$this->mediaTypeId]['successful']);
  }

  /**
   * @covers ::processItem
   * @covers ::updateProgress
   */
  public function testProcessItemSuccess(): void {
    $file = $this->createTestFile();
    $media = $this->createTestMedia($file);

    $this->uploadServiceMock->expects($this->once())
      ->method('uploadToDam')
      ->willReturn([
        'id' => 'new-asset-456',
        'version_id' => '1',
        'external_id' => 'new-asset-456',
      ]);

    $this->queueWorker->processItem([
      'media_id' => (int) $media->id(),
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => $this->sourceFieldName,
      'target_source_type' => 'acquia_dam_asset:image',
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
      'sync_method' => 'sync',
      'profile' => 'public',
    ]);

    // Reload and verify the bundle changed to target.
    Media::load($media->id());
    $media = Media::load($media->id());
    self::assertEquals($this->targetMediaTypeId, $media->bundle(), 'Media bundle should be changed to target DAM type');
    $source_value = $media->get(MediaSourceField::SOURCE_FIELD_NAME)->getValue();
    self::assertNotEmpty($source_value[0]['asset_id']);
    self::assertEquals('new-asset-456', $source_value[0]['asset_id']);

    $progress = $this->container->get('state')->get('acquia_dam.migration_progress', []);
    self::assertArrayHasKey($this->mediaTypeId, $progress);
    self::assertEquals(1, $progress[$this->mediaTypeId]['processed']);
    self::assertEquals(1, $progress[$this->mediaTypeId]['successful']);
    self::assertEquals(0, $progress[$this->mediaTypeId]['failed']);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemUploadFailsAndThrows(): void {
    $file = $this->createTestFile();
    $media = $this->createTestMedia($file);

    $this->uploadServiceMock->expects($this->once())
      ->method('uploadToDam')
      ->willReturn(['error' => 'Upload failed']);

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Upload to DAM failed');

    $this->queueWorker->processItem([
      'media_id' => (int) $media->id(),
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => $this->sourceFieldName,
      'target_source_type' => 'acquia_dam_asset:image',
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
      'sync_method' => 'sync',
      'profile' => 'public',
    ]);
  }

  /**
   * @covers ::processItem
   */
  public function testProcessItemSendsMappedMetadataFields(): void {
    $field_storage = FieldStorageConfig::create([
      'field_name' => 'field_keywords',
      'entity_type' => 'media',
      'type' => 'string',
      'cardinality' => -1,
    ]);
    $field_storage->save();
    FieldConfig::create([
      'field_name' => 'field_keywords',
      'entity_type' => 'media',
      'bundle' => $this->mediaTypeId,
      'label' => 'Keywords',
    ])->save();
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

    $file = $this->createTestFile();
    $media = $this->createTestMedia($file);
    $media->set('field_keywords', ['drupal', 'media']);
    $media->save();

    $this->setMigrationConfig([
      'core_media_types' => [
        $this->mediaTypeId => [
          'media_type_label' => 'Test Image',
          'media_source_field' => $this->sourceFieldName,
          'include' => TRUE,
          'metadata_mapping' => [
            'field_keywords' => 'keywords',
            'name' => 'description',
          ],
        ],
      ],
    ]);

    $this->uploadServiceMock->expects($this->once())
      ->method('uploadToDam')
      ->with(
        $this->anything(),
        $this->callback(function (array $metadata): bool {
          return isset($metadata['fields']['keywords'])
            && $metadata['fields']['keywords'] === ['drupal', 'media'];
        }),
      )
      ->willReturn([
        'id' => 'asset-metadata-1',
        'version_id' => '1',
        'external_id' => 'asset-metadata-1',
      ]);

    $this->queueWorker->processItem([
      'media_id' => (int) $media->id(),
      'media_type_id' => $this->mediaTypeId,
      'source_field_name' => $this->sourceFieldName,
      'target_source_type' => 'acquia_dam_asset:image',
      'target_media_type' => $this->targetMediaTypeId,
      'target_managed_field' => $this->targetManagedField,
      'sync_method' => 'sync',
      'profile' => 'public',
    ]);
  }

}
