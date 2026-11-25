<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Batch;

use Drupal\file\Entity\File;
use Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MigrationProcessBatch.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MigrationProcessBatchTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['acquia_dam_migration_tools']);
  }

  /**
   * @covers ::getMediaCounts
   */
  public function testGetMediaCountsEmptyInput(): void {
    $result = MigrationProcessBatch::getMediaCounts([]);
    self::assertSame([], $result);
  }

  /**
   * @covers ::getMediaCounts
   */
  public function testGetMediaCountsReturnsCorrectCounts(): void {
    $media_type = $this->createCoreMediaType('image');

    $source_field_name = $media_type->getSource()->getConfiguration()['source_field'];

    $file = File::create([
      'filename' => 'test.png',
      'uri' => 'public://test.png',
      'filemime' => 'image/png',
      'status' => 1,
    ]);
    $file->save();

    $media = $this->createMediaEntity($media_type->id(), $source_field_name, $file);
    $media->save();

    $media = $this->createMediaEntity($media_type->id(), $source_field_name, $file);
    $media->save();

    $result = MigrationProcessBatch::getMediaCounts([$media_type->id()]);
    self::assertArrayHasKey($media_type->id(), $result);
    self::assertSame('2', $result[$media_type->id()]);
  }

  /**
   * @covers ::getMediaCounts
   */
  public function testGetMediaCountsForMultipleBundles(): void {
    $image_type = $this->createCoreMediaType('file');
    $video_type = $this->createCoreMediaType('file');

    $file = File::create([
      'filename' => 'test.png',
      'uri' => 'public://test.png',
      'filemime' => 'image/png',
      'status' => 1,
    ]);
    $file->save();

    $image_source_field = $image_type->getSource()->getConfiguration()['source_field'];
    $video_source_field = $video_type->getSource()->getConfiguration()['source_field'];

    $media = $this->createMediaEntity($image_type->id(), $image_source_field, $file);
    $media->save();

    $media = $this->createMediaEntity($video_type->id(), $video_source_field, $file);
    $media->save();

    $result = MigrationProcessBatch::getMediaCounts([
      $image_type->id(),
      $video_type->id(),
    ]);

    self::assertArrayHasKey($image_type->id(), $result);
    self::assertArrayHasKey($video_type->id(), $result);
    self::assertSame('1', $result[$image_type->id()]);
    self::assertSame('1', $result[$video_type->id()]);
  }

  /**
   * @covers ::getMediaCounts
   */
  public function testGetMediaCountsBundleWithNoMedia(): void {
    $media_type = $this->createCoreMediaType('image');
    $result = MigrationProcessBatch::getMediaCounts([$media_type->id()]);
    self::assertArrayNotHasKey($media_type->id(), $result);
  }

  /**
   * @covers ::validateMigrationCompletion
   */
  public function testValidateMigrationCompletionEmptyResults(): void {
    $this->setMigrationConfig([
      'core_media_types' => [],
    ]);

    $ref = new \ReflectionMethod(MigrationProcessBatch::class, 'validateMigrationCompletion');
    $ref->setAccessible(TRUE);
    $result = $ref->invoke(NULL, ['processed' => 0, 'successful' => 0, 'failed' => 0]);
    self::assertTrue($result);
  }

  /**
   * @covers ::validateMigrationCompletion
   */
  public function testValidateMigrationCompletionWithNoInclude(): void {
    $this->setMigrationConfig([
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'include' => FALSE,
        ],
      ],
    ]);

    $ref = new \ReflectionMethod(MigrationProcessBatch::class, 'validateMigrationCompletion');
    $ref->setAccessible(TRUE);
    $result = $ref->invoke(NULL, [
      'processed' => 0,
      'successful' => 0,
      'failed' => 0,
    ]);
    self::assertTrue($result);
  }

  /**
   * @covers ::getMediaCountsPostMigration
   */
  public function testGetMediaCountsPostMigrationEmpty(): void {
    $ref = new \ReflectionMethod(MigrationProcessBatch::class, 'getMediaCountsPostMigration');
    $ref->setAccessible(TRUE);
    self::assertSame([], $ref->invoke(NULL, ['nonexistent']));
    self::assertSame([], $ref->invoke(NULL, []));
  }

}
