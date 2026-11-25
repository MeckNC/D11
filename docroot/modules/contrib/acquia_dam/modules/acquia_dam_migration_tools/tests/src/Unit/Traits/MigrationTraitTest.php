<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Unit\Traits;

use Drupal\acquia_dam\Service\MediaTypeFieldOptions;
use Drupal\acquia_dam_migration_tools\Traits\MigrationTrait;
use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaSourceBase;
use Drupal\media\MediaSourceInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests pure-logic methods of the MigrationTrait.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Traits\MigrationTrait
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MigrationTraitTest extends UnitTestCase {

  /**
   * The test class using the trait.
   *
   * @var \Drupal\Tests\acquia_dam_migration_tools\Unit\Traits\MigrationTraitTestClass
   */
  protected MigrationTraitTestClass $traitObject;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->traitObject = new MigrationTraitTestClass();
  }

  /**
   * @covers ::getAcquiaDamMediaTypesAsOptions
   */
  public function testGetAcquiaDamMediaTypesAsOptions(): void {
    $media_type1 = $this->createMock(MediaType::class);
    $media_type1->method('label')->willReturn('Acquia DAM: Image');

    $media_type2 = $this->createMock(MediaType::class);
    $media_type2->method('label')->willReturn('Acquia DAM: Video');

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('loadByProperties')
      ->willReturn([
        'acquia_dam_image_asset' => $media_type1,
        'acquia_dam_video_asset' => $media_type2,
      ]);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    $plugin_manager = $this->createMock(PluginManagerInterface::class);
    $plugin_manager->method('getDefinitions')
      ->willReturn([
        'acquia_dam_asset:image' => ['provider' => 'acquia_dam', 'label' => 'Image'],
        'acquia_dam_asset:video' => ['provider' => 'acquia_dam', 'label' => 'Video'],
      ]);

    $ref = new \ReflectionProperty($this->traitObject, 'mediaSourcePluginManager');
    $ref->setValue($this->traitObject, $plugin_manager);

    $options = $this->traitObject->getAcquiaDamMediaTypesAsOptions();
    self::assertCount(2, $options);
    self::assertEquals('Acquia DAM: Image', $options['acquia_dam_image_asset']);
    self::assertEquals('Acquia DAM: Video', $options['acquia_dam_video_asset']);
  }

  /**
   * @covers ::getAcquiaDamMediaTypesAsOptions
   */
  public function testGetAcquiaDamMediaTypesAsOptionsEmpty(): void {
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('loadByProperties')->willReturn([]);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    $plugin_manager = $this->createMock(PluginManagerInterface::class);
    $plugin_manager->method('getDefinitions')
      ->willReturn([
        'acquia_dam_asset:image' => ['provider' => 'acquia_dam', 'label' => 'Image'],
      ]);

    $ref = new \ReflectionProperty($this->traitObject, 'mediaSourcePluginManager');
    $ref->setValue($this->traitObject, $plugin_manager);

    self::assertSame([], $this->traitObject->getAcquiaDamMediaTypesAsOptions());
  }

  /**
   * @covers ::getSourcePluginIdFromBundle
   */
  public function testGetSourcePluginIdFromBundle(): void {
    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getPluginId')->willReturn('acquia_dam_asset:image');

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('acquia_dam_image_asset')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertEquals('acquia_dam_asset:image', $this->traitObject->getSourcePluginIdFromBundle('acquia_dam_image_asset'));
  }

  /**
   * @covers ::getSourcePluginIdFromBundle
   */
  public function testGetSourcePluginIdFromBundleNotFound(): void {
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('nonexistent')->willReturn(NULL);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertNull($this->traitObject->getSourcePluginIdFromBundle('nonexistent'));
  }

  /**
   * @covers ::getSyncMethodFromBundle
   */
  public function testGetSyncMethodFromBundleReturnsSyncWhenDownloadAssetsTrue(): void {
    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn(['download_assets' => TRUE]);

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('acquia_dam_image_asset')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertEquals('sync', $this->traitObject->getSyncMethodFromBundle('acquia_dam_image_asset'));
  }

  /**
   * @covers ::getSyncMethodFromBundle
   */
  public function testGetSyncMethodFromBundleReturnsEmbedWhenDownloadAssetsFalse(): void {
    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn(['download_assets' => FALSE]);

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('acquia_dam_video_asset')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertEquals('embed', $this->traitObject->getSyncMethodFromBundle('acquia_dam_video_asset'));
  }

  /**
   * @covers ::getSyncMethodFromBundle
   */
  public function testGetSyncMethodFromBundleDefaultsToEmbedWhenBundleNotFound(): void {
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('nonexistent')->willReturn(NULL);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertEquals('embed', $this->traitObject->getSyncMethodFromBundle('nonexistent'));
  }

  /**
   * @covers ::getSyncMethodFromBundle
   */
  public function testGetSyncMethodFromBundleDefaultsToEmbedWhenConfigMissing(): void {
    $source = $this->createMock(MediaSourceInterface::class);
    $source->method('getConfiguration')->willReturn([]);

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('acquia_dam_pdf_asset')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')
      ->with('media_type')
      ->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertEquals('embed', $this->traitObject->getSyncMethodFromBundle('acquia_dam_pdf_asset'));
  }

  /**
   * @covers ::normalizeMetadataMapping
   */
  public function testNormalizeMetadataMappingEmptyInput(): void {
    self::assertSame([], $this->traitObject->normalizeMetadataMapping([]));
  }

  /**
   * @covers ::normalizeMetadataMapping
   */
  public function testNormalizeMetadataMappingDropsEmptyRows(): void {
    $input = [
      'image' => [
        'field_keywords' => ['dam_field' => 'keywords'],
        'field_created' => ['dam_field' => ''],
      ],
      'video' => [
        'field_tags' => ['dam_field' => 'tags'],
      ],
    ];

    $result = $this->traitObject->normalizeMetadataMapping($input);

    self::assertCount(2, $result);
    self::assertEquals([
      'image' => ['field_keywords' => 'keywords'],
      'video' => ['field_tags' => 'tags'],
    ], $result);
  }

  /**
   * @covers ::normalizeMetadataMapping
   */
  public function testNormalizeMetadataMappingSkipsTypeWithoutMappings(): void {
    $input = [
      'image' => [
        'field_keywords' => ['dam_field' => ''],
      ],
    ];

    $result = $this->traitObject->normalizeMetadataMapping($input);
    self::assertSame([], $result);
  }

  /**
   * @covers ::getDrupalMetadataFieldOptions
   */
  public function testGetDrupalMetadataFieldOptionsExcludesSourceAndInternalFields(): void {
    $field_options = $this->buildFieldOptionsService(
      ['name', 'thumbnail', 'path', 'field_media_image', 'field_keywords', 'uid', 'created', 'id'],
      ['name', 'thumbnail', 'path', 'uid', 'created', 'id'],
    );
    $this->injectFieldOptionsService($field_options);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('image')->willReturn(NULL);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    $options = $this->traitObject->getDrupalMetadataFieldOptions('image', 'field_media_image');

    self::assertArrayNotHasKey('name', $options);
    self::assertArrayNotHasKey('thumbnail', $options);
    self::assertArrayNotHasKey('path', $options);
    self::assertArrayHasKey('field_keywords', $options);
    self::assertArrayNotHasKey('field_media_image', $options);
    self::assertArrayNotHasKey('uid', $options);
    self::assertArrayNotHasKey('created', $options);
    self::assertArrayNotHasKey('id', $options);
    self::assertArrayNotHasKey('alt_text', $options);
  }

  /**
   * @covers ::getDrupalMetadataFieldOptions
   */
  public function testGetDrupalMetadataFieldOptionsExcludesReadOnlyFields(): void {
    $field_options = $this->buildFieldOptionsService(
      ['field_keywords', 'field_computed'],
      [],
      ['field_computed'],
    );
    $this->injectFieldOptionsService($field_options);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('image')->willReturn(NULL);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    $options = $this->traitObject->getDrupalMetadataFieldOptions('image', 'field_media_image');

    self::assertArrayHasKey('field_keywords', $options);
    self::assertArrayNotHasKey('field_computed', $options);
  }

  /**
   * @covers ::getDrupalMetadataFieldOptions
   * @covers ::isImageSource
   */
  public function testGetDrupalMetadataFieldOptionsAddsAltTextForImageSource(): void {
    $field_options = $this->buildFieldOptionsService(
      ['name', 'field_media_image', 'field_keywords'],
      ['name'],
    );
    $this->injectFieldOptionsService($field_options);

    $source = $this->getMockBuilder(MediaSourceBase::class)
      ->disableOriginalConstructor()
      ->getMock();
    $source->method('getDerivativeId')->willReturn('image');

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('image')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    $options = $this->traitObject->getDrupalMetadataFieldOptions('image', 'field_media_image');

    self::assertArrayHasKey('alt_text', $options);
    self::assertSame('Alt text', $options['alt_text']);
  }

  /**
   * Builds a real MediaTypeFieldOptions service with mocked field definitions.
   *
   * @param array $field_names
   *   The field machine names returned by the field manager.
   * @param array $base_field_names
   *   Field names treated as base fields.
   * @param array $read_only_names
   *   Field names treated as read-only.
   *
   * @return \Drupal\acquia_dam\Service\MediaTypeFieldOptions
   *   The service under test.
   */
  private function buildFieldOptionsService(array $field_names, array $base_field_names = [], array $read_only_names = []): MediaTypeFieldOptions {
    $definitions = [];
    foreach ($field_names as $field_name) {
      $storage_definition = $this->createMock(FieldStorageDefinitionInterface::class);
      $storage_definition->method('isBaseField')
        ->willReturn(in_array($field_name, $base_field_names, TRUE));

      $definition = $this->createMock(FieldDefinitionInterface::class);
      $definition->method('getLabel')->willReturn('Label ' . $field_name);
      $definition->method('isReadOnly')->willReturn(in_array($field_name, $read_only_names, TRUE));
      $definition->method('getFieldStorageDefinition')->willReturn($storage_definition);
      $definitions[$field_name] = $definition;
    }

    $field_manager = $this->createMock(EntityFieldManagerInterface::class);
    $field_manager->method('getFieldDefinitions')
      ->with('media', 'image')
      ->willReturn($definitions);

    return new MediaTypeFieldOptions($field_manager);
  }

  /**
   * Injects the media type field options service into the trait object.
   *
   * @param \Drupal\acquia_dam\Service\MediaTypeFieldOptions $field_options
   *   The service to inject.
   */
  private function injectFieldOptionsService(MediaTypeFieldOptions $field_options): void {
    $ref = new \ReflectionProperty($this->traitObject, 'mediaTypeFieldOptions');
    $ref->setValue($this->traitObject, $field_options);
  }

  /**
   * @covers ::isImageSource
   */
  public function testIsImageSourceTrueForDerivativeImage(): void {
    $source = $this->getMockBuilder(MediaSourceBase::class)
      ->disableOriginalConstructor()
      ->getMock();
    $source->method('getDerivativeId')->willReturn('image');

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('acquia_dam_image_asset')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertTrue($this->traitObject->isImageSource('acquia_dam_image_asset'));
  }

  /**
   * @covers ::isImageSource
   */
  public function testIsImageSourceTrueForCoreImagePlugin(): void {
    $source = $this->getMockBuilder(MediaSourceBase::class)
      ->disableOriginalConstructor()
      ->getMock();
    $source->method('getDerivativeId')->willReturn(NULL);
    $source->method('getPluginId')->willReturn('image');

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('image')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertTrue($this->traitObject->isImageSource('image'));
  }

  /**
   * @covers ::isImageSource
   */
  public function testIsImageSourceFalseForOtherSource(): void {
    $source = $this->getMockBuilder(MediaSourceBase::class)
      ->disableOriginalConstructor()
      ->getMock();
    $source->method('getDerivativeId')->willReturn(NULL);
    $source->method('getPluginId')->willReturn('video_file');

    $media_type = $this->createMock(MediaType::class);
    $media_type->method('getSource')->willReturn($source);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('video')->willReturn($media_type);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertFalse($this->traitObject->isImageSource('video'));
  }

  /**
   * @covers ::isImageSource
   */
  public function testIsImageSourceFalseWhenMediaTypeMissing(): void {
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('load')->with('missing')->willReturn(NULL);

    $entity_type_manager = $this->createMock(EntityTypeManagerInterface::class);
    $entity_type_manager->method('getStorage')->with('media_type')->willReturn($storage);

    $ref = new \ReflectionProperty($this->traitObject, 'entityTypeManager');
    $ref->setValue($this->traitObject, $entity_type_manager);

    self::assertFalse($this->traitObject->isImageSource('missing'));
  }

}

/**
 * Helper class to expose protected trait methods as public for testing.
 */
class MigrationTraitTestClass {

  use MigrationTrait {
    getAcquiaDamMediaTypesAsOptions as public;
    getSourcePluginIdFromBundle as public;
    getSyncMethodFromBundle as public;
    normalizeMetadataMapping as public;
    getDrupalMetadataFieldOptions as public;
    isImageSource as public;
  }

}
