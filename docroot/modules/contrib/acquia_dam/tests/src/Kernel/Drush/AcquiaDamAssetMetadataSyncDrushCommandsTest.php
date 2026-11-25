<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel\Drush;

use Drupal\acquia_dam\Drush\Commands\AssetMetadataSyncDrushCommands;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Acquia DAM Drush commands for metadata mapping sync.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamAssetMetadataSyncDrushCommandsTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'datetime',
    'taxonomy',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['system']);
    $this->config('system.date')
      ->set('timezone.default', 'UTC')
      ->save();
  }

  /**
   * Tests getMediaIdsForMetadataSync() query logic.
   */
  public function testGetMediaIdsForMetadataSync(): void {
    $command = $this->createCommand();
    $media_type = $this->createImageMediaType();

    // No media items yet.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id());
    self::assertEmpty($ids);

    // Create media items.
    $media1 = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 1',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media1->save();

    // Should return the media ID.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id());
    self::assertCount(1, $ids);
    self::assertContains((string) $media1->id(), $ids);

    // Filter by non-existent media type.
    $ids = $command->getMediaIdsForMetadataSync('nonexistent');
    self::assertEmpty($ids);

    // Resume mode: skip already-processed IDs.
    \Drupal::state()->set('acquia_dam.metadata_sync.last_processed_id', (string) $media1->id());
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), TRUE);
    self::assertEmpty($ids);

    // Add another media item with higher ID.
    $media2 = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 2',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media2->save();

    // Resume should skip media1 and only return media2.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), TRUE);
    self::assertCount(1, $ids);
    self::assertContains((string) $media2->id(), $ids);

    // Clear state, resume should return all again.
    \Drupal::state()->set('acquia_dam.metadata_sync.last_processed_id', 0);
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), TRUE);
    self::assertCount(2, $ids);
  }

  /**
   * Tests getMediaIdsForMetadataSync() with limit and offset options.
   */
  public function testGetMediaIdsForMetadataSyncLimitAndOffset(): void {
    $command = $this->createCommand();
    $media_type = $this->createImageMediaType();

    // Create 5 media items with sequential asset IDs.
    $media_ids = [];
    for ($i = 0; $i < 5; $i++) {
      $media = Media::create([
        'bundle' => $media_type->id(),
        'name' => 'Test ' . $i,
        'acquia_dam_asset_id' => [
          'asset_id' => sprintf('56ff14de-02cd-41b5-9a73-c917eab19ab%d', $i),
          'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
        ],
      ]);
      $media->save();
      $media_ids[] = $media->id();
    }

    // No limit, no offset — returns all 5.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id());
    self::assertCount(5, $ids);

    // Limit only — returns first 3.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 3);
    self::assertCount(3, $ids);
    self::assertSame((string) $media_ids[0], reset($ids));
    self::assertSame((string) $media_ids[2], end($ids));

    // Offset only — skips first 2, returns remaining 3.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 0, 2);
    self::assertCount(3, $ids);
    self::assertSame((string) $media_ids[2], reset($ids));
    self::assertSame((string) $media_ids[4], end($ids));

    // Offset + limit — skips first 1, returns next 2.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 2, 1);
    self::assertCount(2, $ids);
    self::assertSame((string) $media_ids[1], reset($ids));
    self::assertSame((string) $media_ids[2], end($ids));

    // Offset beyond total — returns empty.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 0, 10);
    self::assertEmpty($ids);

    // Limit exceeds total — returns all 5.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 100);
    self::assertCount(5, $ids);

    // Limit + offset combined, offset at end — returns empty.
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), FALSE, 3, 3);
    self::assertCount(2, $ids);
    self::assertSame((string) $media_ids[3], reset($ids));

    // Resume + offset — resume applies mid> condition, then offset skips
    // within that result.
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 5',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19ab5',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();

    // Set resume to skip media1..media5 (mid > 5).
    \Drupal::state()->set('acquia_dam.metadata_sync.last_processed_id', (string) $media_ids[4]);
    $ids = $command->getMediaIdsForMetadataSync($media_type->id(), TRUE, 1, 0);
    self::assertCount(1, $ids);
    self::assertSame((string) $media->id(), reset($ids));
  }

  /**
   * Tests refreshMetadataMappings() refreshes field values.
   */
  public function testRefreshMetadataMappings(): void {
    $command = $this->createCommand();
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', ['assettype'])
      ->save();

    $media_type = $this->createImageMediaType();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => 'string',
      'settings' => [],
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      'assettype' => 'field_sut',
    ])->save();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);

    // Initial value from getMetadata.
    self::assertEquals([['value' => 'image']], $media->get('field_sut')->getValue());

    // Simulate stale data.
    $media->set('field_sut', 'stale_value');
    $media->save();
    $media = $this->reloadEntity($media);
    self::assertEquals([['value' => 'stale_value']], $media->get('field_sut')->getValue());

    // Refresh metadata mappings.
    $command->refreshMetadataMappings($media);
    $media = $this->reloadEntity($media);

    // Field should be refreshed to correct DAM value.
    self::assertEquals([['value' => 'image']], $media->get('field_sut')->getValue());
  }

  /**
   * Tests refreshMetadataMappings() resolves entity_reference fields.
   */
  public function testRefreshMetadataMappingsWithEntityReference(): void {
    $command = $this->createCommand();
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', ['assettype'])
      ->save();

    $media_type = $this->createImageMediaType();

    // Create vocabulary and term.
    $vocabulary = Vocabulary::create([
      'vid' => 'asset_types',
      'name' => 'asset_types',
    ]);
    $vocabulary->save();
    $term = Term::create([
      'vid' => 'asset_types',
      'name' => 'image',
    ]);
    $term->save();

    // Create entity_reference field.
    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'taxonomy_term'],
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
      'settings' => [
        'handler' => 'default',
        'handler_settings' => [
          'target_bundles' => ['asset_types' => 'asset_types'],
        ],
      ],
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      'assettype' => 'field_sut',
    ])->save();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);

    self::assertEquals([['target_id' => '1']], $media->get('field_sut')->getValue());
    $field_term = Term::load($media->get('field_sut')->target_id);
    self::assertEquals("image", $field_term->getName());

    // Simulate stale data with an invalid target_id.
    $media->set('field_sut', ['target_id' => 99999]);
    $media->save();
    $media = $this->reloadEntity($media);
    self::assertEquals([['target_id' => '99999']], $media->get('field_sut')->getValue());

    // Refresh metadata mappings.
    $command->refreshMetadataMappings($media);
    $media = $this->reloadEntity($media);

    // Entity reference should be resolved to the correct term.
    self::assertEquals([['target_id' => (int) $term->id()]], $media->get('field_sut')->getValue());
  }

  /**
   * Tests processMediaChunk() processes items and tracks state.
   */
  public function testProcessMediaChunk(): void {
    $command = $this->createCommand();
    $this->drupalSetUpCurrentUser();

    $configFactory = $this->container->get('config.factory');
    $configFactory->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', ['assettype'])
      ->save();

    $media_type = $this->createImageMediaType();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_sut',
      'type' => 'string',
      'settings' => [],
    ]);
    FieldConfig::create([
      'field_storage' => $field_storage,
      'bundle' => $media_type->id(),
      'label' => 'field_sut',
    ])->save();
    $field_storage->save();

    $media_type->setFieldMap([
      'assettype' => 'field_sut',
    ])->save();

    // Create two media items.
    $media1 = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 1',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media1->save();

    $media2 = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 2',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media2->save();

    // Corrupt both values.
    $media1->set('field_sut', 'wrong1')->save();
    $media2->set('field_sut', 'wrong2')->save();

    // Process without resume tracking.
    $result = $command->processMediaChunk(
      [(int) $media1->id(), (int) $media2->id()],
      FALSE,
    );

    self::assertSame(2, $result['processed']);
    self::assertSame(0, $result['errors']);
    self::assertSame((int) $media2->id(), $result['last_id']);

    // State should NOT be set when resume is FALSE.
    $state_value = \Drupal::state()->get('acquia_dam.metadata_sync.last_processed_id', 0);
    self::assertSame(0, $state_value);

    // Verify values were refreshed.
    $media1 = $this->reloadEntity($media1);
    $media2 = $this->reloadEntity($media2);
    self::assertEquals([['value' => 'image']], $media1->get('field_sut')->getValue());
    self::assertEquals([['value' => 'image']], $media2->get('field_sut')->getValue());

    // Test with resume tracking enabled.
    $media3 = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test 3',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media3->save();

    $result = $command->processMediaChunk([(int) $media3->id()], TRUE);

    self::assertSame(1, $result['processed']);
    self::assertSame(0, $result['errors']);
    self::assertSame((int) $media3->id(), $result['last_id']);

    // State should be updated when resume is TRUE.
    $state_value = \Drupal::state()->get('acquia_dam.metadata_sync.last_processed_id', 0);
    self::assertSame((int) $media3->id(), $state_value);
  }

  /**
   * Creates a fully-initialized AssetMetadataSyncDrushCommands instance.
   */
  private function createCommand(): AssetMetadataSyncDrushCommands {
    return new AssetMetadataSyncDrushCommands(
      $this->container->get('entity_type.manager'),
      $this->container->get('acquia_dam.media_type_resolver'),
      $this->container->get('state'),
      $this->container->get('cache_tags.invalidator'),
      $this->container->get('datetime.time'),
      $this->container->get('event_dispatcher'),
    );
  }

}
