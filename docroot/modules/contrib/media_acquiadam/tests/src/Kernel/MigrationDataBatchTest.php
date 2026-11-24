<?php

namespace Drupal\Tests\media_acquiadam\Kernel;

use Drupal\Core\File\FileSystemInterface;
use Drupal\media\Entity\Media;
use Drupal\media_acquiadam\Form\AcquiadamMigration;

/**
 * @coversDefaultClass \Drupal\media_acquiadam\Form\AcquiadamMigration::prepareMigrationBatch
 * @coversClass \Drupal\media_acquiadam\Batch\MediaTypeProcessBatch
 *
 * @group media_acquiadam
 */
class MigrationDataBatchTest extends AcquiadamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'fallback_formatter',
    'file',
    'image',
    'media',
    'media_library',
    'media_acquiadam',
    'media_acquiadam_test',
    'media_acquiadam_example',
    'acquia_dam',
    'views',
    'views_remote_data',
    'token',
  ];


  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The media type id.
   *
   * @var string
   */
  protected $mediaTypeId = 'acquia_dam_image';

  /**
   * For some reason fallback_formatter's config schema fails in our tests.
   *
   * Disable it for now, because this module is deprecated.
   *
   * @var bool
   */
  //phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('media');
    $this->installEntitySchema('user');
    $this->installConfig(['media_acquiadam_example']);

    $this->asset = $this->getAssetData();

    // Create file with same name as asset file to make sure asset file
    // replacement happens as expected.
    $dir_path = 'public://acquiadam/';
    $contents = 'test';
    $this->container->get('file_system')->prepareDirectory($dir_path, FileSystemInterface::CREATE_DIRECTORY);
    $this->container->get('file_system')->saveData($contents, $dir_path . $this->asset->filename);

    $this->testClient->addAsset($this->asset);
    $this->entityTypeManager = $this->container->get('entity_type.manager');
  }

  /**
   * Test that the migration batch is prepared correctly for data migration only.
   *
   * This test verifies that when media type migration is marked as
   * completed (FALSE), the batch is still prepared with
   * data migration operations, and that executing the batch correctly migrates
   * media entities without altering media type configuration.
   * This ensures that the migration process can be run in stages,
   * allowing for data migration to occur independently of media type
   * configuration migration, which is important for large sites or complex
   * migrations where configuration and data migration may need to be decoupled.
   *
   * @covers ::prepareMigrationBatch
   */
  public function testDataMigrationBatchOnly(): void {
    // Create legacy media.
    $media_image = $this->createMedia($this->asset->id, $this->mediaTypeId);

    // Verify legacy data.
    $this->assertEquals($this->asset->id, $media_image->get('field_acquiadam_asset_id')->value);
    $media_type_before = $this->entityTypeManager->getStorage('media_type')->load($this->mediaTypeId);
    $this->assertEquals('field_acquiadam_asset_id', $media_type_before->get('source_configuration')['source_field'], 'Media type source field is legacy field before migration.');
    $this->assertEquals('acquiadam_asset', $media_type_before->get('source'), 'Media type source is legacy before migration.');

    // Set config with media_type_migration = TRUE.
    $config = $this->config('media_acquiadam.migration_preferences');
    $config->set('stored_values', [
      'legacy_dam_media_types' => [
        [
          'media_type_id' => $this->mediaTypeId,
          'media_type_label' => 'Acquia DAM Image',
          'sync_method' => 'sync',
          'target_source_type' => 'acquia_dam_asset:image',
        ],
      ],
      'media_type_migration' => [
        $this->mediaTypeId => true,
      ],
    ])->save();

    // Update media type configuration to simulate config migration step.
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($this->mediaTypeId);
    $media_type->set('source', 'acquia_dam_asset:image');
    $media_type->set('source_configuration', [
      'source_field' => 'acquia_dam_asset_id',
      'download_assets' => FALSE,
    ]);
    $media_type->save();

    // Get batch with FALSE (data migration only).
    $batch = AcquiadamMigration::prepareMigrationBatch(FALSE);

    // Validate batch structure.
    $this->assertNotEmpty($batch['operations'], 'Batch contains operations');
    $this->assertCount(1, $batch['operations'], 'Exactly 1 data_migration operations');

    // EXECUTE batch to validate data migration.
    batch_set($batch);
    $this->executeBatch();

    // Verify migration results.
    $media_type_after = $this->entityTypeManager->getStorage('media_type')->load($this->mediaTypeId);
    $this->assertEquals('acquia_dam_asset_id', $media_type_after->get('source_configuration')['source_field'], 'Media type source field changed.');
    $this->assertEquals('acquia_dam_asset:image', $media_type_after->load($this->mediaTypeId)->get('source'), 'Media type source changed.');
    $media_image_after = Media::load($media_image->id());

    // Legacy field cleared.
    $this->assertTrue($media_image_after->get('field_acquiadam_asset_id')->isEmpty());

    // New field populated.
    $this->assertEquals($this->asset->id, $media_image_after->get('acquia_dam_asset_id')->asset_id);
  }

  /**
   * Provides test cases for migration batch preparation.
   *
   * @return array
   *   Test cases with different migration configurations.
   */
  public static function migrationBatchDataProvider(): array {
    return [
      'no migration enabled' => [
        'legacy_types' => [
          [
            'media_type_id' => 'acquia_dam_image',
            'media_type_label' => 'Acquia DAM Image',
            'sync_method' => 'sync',
            'target_source_type' => 'acquia_dam_asset:image',
          ],
        ],
        'migration_flags' => [],
        'expected_count' => 0,
        'expected_types' => [],
      ],
      'single type migration' => [
        'legacy_types' => [
          [
            'media_type_id' => 'acquia_dam_image',
            'media_type_label' => 'Acquia DAM Image',
            'sync_method' => 'sync',
            'target_source_type' => 'acquia_dam_asset:image',
          ],
        ],
        'migration_flags' => [
          'acquia_dam_image' => TRUE,
        ],
        'expected_count' => 1,
        'expected_types' => ['acquia_dam_image'],
      ],
      'migration completed (FALSE flag)' => [
        'legacy_types' => [
          [
            'media_type_id' => 'acquia_dam_image',
            'media_type_label' => 'Acquia DAM Image',
            'sync_method' => 'sync',
            'target_source_type' => 'acquia_dam_asset:image',
          ],
        ],
        'migration_flags' => [
          'acquia_dam_image' => FALSE,
        ],
        'expected_count' => 0,
        'expected_types' => [],
      ],
      'partial migration' => [
        'legacy_types' => [
          [
            'media_type_id' => 'acquia_dam_image',
            'media_type_label' => 'Acquia DAM Image',
            'sync_method' => 'sync',
            'target_source_type' => 'acquia_dam_asset:image',
          ],
          [
            'media_type_id' => 'acquia_dam_video',
            'media_type_label' => 'Acquia DAM Video',
            'sync_method' => 'embed',
            'target_source_type' => 'acquia_dam_asset:video',
          ],
        ],
        'migration_flags' => [
          'acquia_dam_image' => TRUE,
          'acquia_dam_video' => FALSE,
        ],
        'expected_count' => 1,
        'expected_types' => ['acquia_dam_image'],
      ],
    ];
  }

  /**
   * Test batch preparation with various migration configurations.
   *
   * @param array $legacy_types
   *   The legacy media types configuration.
   * @param array $migration_flags
   *   The migration status flags for each media type.
   * @param int $expected_count
   *   The expected number of batch operations.
   * @param array $expected_types
   *   The expected media types to be included in the batch operations.
   *
   * @covers ::prepareMigrationBatch
   * @dataProvider migrationBatchDataProvider
   */
  public function testDataMigrationBatchScenarios(array $legacy_types, array $migration_flags, int $expected_count, array $expected_types): void {
    // Set config based on test scenario.
    $config = $this->config('media_acquiadam.migration_preferences');
    $config->set('stored_values', [
      'legacy_dam_media_types' => $legacy_types,
      'media_type_migration' => $migration_flags,
    ])->save();

    $batch = AcquiadamMigration::prepareMigrationBatch(FALSE);

    // Verify expected operation count.
    $this->assertCount($expected_count, $batch['operations']);

    // Verify expected media types are present.
    $actual_types = array_map(function ($operation) {
      return $operation[1][1];
    }, $batch['operations']);

    $this->assertEquals($expected_types, $actual_types);
  }

  /**
   * Execute batch operations without UI context.
   */
  private function executeBatch(): void {
    $batch = batch_get();
    foreach ($batch['sets'] as $batch_set) {
      $operations = &$batch_set['operations']; // Reference!

      while ($operations) {
        // Batch operation format: [[Class, 'method'], [$op_type, $media_type_id, $bundle_data]]
        $batch_operation = array_shift($operations);

        [$callable, $args] = $batch_operation;

        // Add context as last param (required by batch API).
        $context = [];
        $args[] = &$context;

        call_user_func_array($callable, $args);
      }
    }
  }

}
