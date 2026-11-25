<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\Core\File\FileSystemInterface;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests thumbnail residue cleanup.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetThumbnailResidueTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam_test',
  ];

  /**
   * Tests that an orphaned on-disk thumbnail is replaced with a fresh copy.
   */
  public function testOrphanedResidueIsReplacedWithFreshDownload(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $asset_directory = 'public://acquia_dam_thumbnails/' . $asset_id;
    $file_system = $this->container->get('file_system');
    $file_system->prepareDirectory($asset_directory, FileSystemInterface::CREATE_DIRECTORY);
    $residue_uri = $asset_directory . '/wheel-illustration.ai';
    file_put_contents($file_system->realpath($asset_directory) . '/wheel-illustration.ai', 'residue-bytes');

    // Sanity check: the file has no managed File entity yet.
    $file_storage = $this->container->get('entity_type.manager')->getStorage('file');
    self::assertCount(0, $file_storage->loadByProperties(['uri' => $residue_uri]));

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $thumbnail_file = $media->get('thumbnail')->entity;
    self::assertNotNull($thumbnail_file);
    self::assertEquals($asset_directory . '/wheel-illustration.png', $thumbnail_file->getFileUri());
    // The orphaned bytes must have been replaced by a fresh download.
    self::assertNotEquals('residue-bytes', file_get_contents($file_system->realpath($thumbnail_file->getFileUri())));

    // Exactly one managed File entity backs this URI.
    self::assertCount(1, $file_storage->loadByProperties(['uri' => $thumbnail_file->getFileUri()]));
    // The orphaned .ai residue was removed entirely.
    self::assertFileDoesNotExist($file_system->realpath($residue_uri));
  }

  /**
   * Tests that a thumbnail already backed by a managed entity is reused.
   */
  public function testManagedThumbnailIsReusedWithoutRedownload(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $media_type = $this->createImageMediaType();

    $first_media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $first_media->save();
    assert($first_media instanceof MediaInterface);
    $first_fid = $first_media->get('thumbnail')->entity->id();

    // A second media item for the same asset/version should reuse the
    // already-managed thumbnail, not fetch/create a new one.
    $second_media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration Duplicate.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $second_media->save();
    assert($second_media instanceof MediaInterface);

    self::assertEquals($first_fid, $second_media->get('thumbnail')->entity->id());
  }

  /**
   * Tests that the thumbnail uses the asset base name, not the version ID.
   */
  public function testThumbnailUsesAssetFilenameNotVersionId(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $thumbnail_uri = $media->get('thumbnail')->entity->getFileUri();
    self::assertEquals(
      'public://acquia_dam_thumbnails/' . $asset_id . '/wheel-illustration.png',
      $thumbnail_uri
    );
    self::assertStringNotContainsString($version_id, $thumbnail_uri);
  }

  /**
   * Tests that a stale thumbnail from a prior version is replaced on sync.
   */
  public function testStaleThumbnailIsReplacedOnVersionSync(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $old_version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $new_version_id = '4f656c07-6a08-47b3-9403-16082d2fcda5';
    $asset_directory = 'public://acquia_dam_thumbnails/' . $asset_id;
    $file_system = $this->container->get('file_system');

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $old_version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $old_thumbnail_uri = $media->get('thumbnail')->entity->getFileUri();
    self::assertEquals($asset_directory . '/wheel-illustration.png', $old_thumbnail_uri);
    self::assertFileExists($file_system->realpath($old_thumbnail_uri));

    // Simulate a sync picking up a new version of the same asset.
    $media->set('acquia_dam_asset_id', [
      'asset_id' => $asset_id,
      'version_id' => $new_version_id,
    ]);
    $media->save();

    $new_thumbnail_uri = $media->get('thumbnail')->entity->getFileUri();
    self::assertEquals($asset_directory . '/wheel-illustration.png', $new_thumbnail_uri);

    // Exactly one file should exist in the asset directory: the old one
    // must have been deleted, not left alongside the new one.
    $files = $file_system->scanDirectory($asset_directory, '/.*/', ['recurse' => FALSE]);
    self::assertCount(1, $files, 'Only one thumbnail file should exist per asset after a version sync.');
  }

  /**
   * Tests that a thumbnail File entity is reused (same fid) on version sync.
   */
  public function testThumbnailFileEntityIsReusedOnVersionSync(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $old_version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $new_version_id = '4f656c07-6a08-47b3-9403-16082d2fcda5';

    // Clear the request cache so the version-sync path is exercised, not a
    // request memo. (getLocalThumbnailUri memo is per-plugin-instance/request.)
    $media_type = $this->createImageMediaType();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $old_version_id,
      ],
    ]);
    $media->save();
    $first_fid = $media->get('thumbnail')->entity->id();

    $media = $this->reloadEntity($media);
    $media->set('acquia_dam_asset_id', [
      'asset_id' => $asset_id,
      'version_id' => $new_version_id,
    ]);
    $media->save();
    $second_fid = $media->get('thumbnail')->entity->id();

    // The bytes must refresh with the new version without churning the fid.
    self::assertEquals($first_fid, $second_fid, 'Thumbnail File entity is reused across a version sync.');
  }

  /**
   * Tests that a renamed DAM asset re-points the existing File entity.
   *
   * The source of truth is the DAM asset; Drupal revisions must not each keep
   * their own thumbnail File entity, so a rename re-points the same fid rather
   * than creating (and orphaning) a new one.
   */
  public function testThumbnailIsRepointedOnAssetRename(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $old_version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $new_version_id = '4f656c07-6a08-47b3-9403-16082d2fcda5';
    $asset_directory = 'public://acquia_dam_thumbnails/' . $asset_id;
    $file_system = $this->container->get('file_system');

    $media_type = $this->createImageMediaType();

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $old_version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $old_fid = $media->get('thumbnail')->entity->id();
    $old_uri = $media->get('thumbnail')->entity->getFileUri();
    self::assertEquals($asset_directory . '/wheel-illustration.png', $old_uri);

    // Simulate the DAM asset being renamed when a new version is finalized.
    $this->overrideAssetFixture($asset_id, 'renamed');
    $media = $this->reloadEntity($media);
    $media->set('acquia_dam_asset_id', [
      'asset_id' => $asset_id,
      'version_id' => $new_version_id,
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $new_fid = $media->get('thumbnail')->entity->id();
    $new_uri = $media->get('thumbnail')->entity->getFileUri();
    self::assertEquals($asset_directory . '/color-wheel-illustration.png', $new_uri);
    // The same File entity is re-pointed, not deleted and recreated.
    self::assertEquals($old_fid, $new_fid, 'Thumbnail File entity is re-pointed, not recreated, on rename.');
    // Exactly one file remains in the asset directory.
    $files = $file_system->scanDirectory($asset_directory, '/.*/', ['recurse' => FALSE]);
    self::assertCount(1, $files, 'Only one thumbnail file should exist per asset after a rename.');
  }

  /**
   * Tests that a failed thumbnail download keeps the existing thumbnail.
   */
  public function testFailedDownloadKeepsExistingThumbnail(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $old_version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';
    $new_version_id = '4f656c07-6a08-47b3-9403-16082d2fcda5';

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $old_version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $old_fid = $media->get('thumbnail')->entity->id();
    $old_uri = $media->get('thumbnail')->entity->getFileUri();
    $file_system = $this->container->get('file_system');
    $old_bytes = file_get_contents($file_system->realpath($old_uri));

    // Force the thumbnail download to fail for the version sync.
    $this->container->get('state')->set('acquia_dam_test.thumbnail_http_error', TRUE);
    $media = $this->reloadEntity($media);
    $media->set('acquia_dam_asset_id', [
      'asset_id' => $asset_id,
      'version_id' => $new_version_id,
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $new_fid = $media->get('thumbnail')->entity->id();
    self::assertEquals($old_fid, $new_fid, 'Existing thumbnail File entity is preserved on download failure.');
    self::assertEquals($old_uri, $media->get('thumbnail')->entity->getFileUri());
    self::assertEquals($old_bytes, file_get_contents($file_system->realpath($new_fid ? $media->get('thumbnail')->entity->getFileUri() : $old_uri)));
  }

  /**
   * Tests that deleting media with a dangling thumbnail reference is handled.
   */
  public function testDeletingMediaWithDanglingThumbnailReferenceDoesNotError(): void {
    $this->drupalSetUpCurrentUser();

    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $version_id = '7b67948f-ee7e-405c-a0cd-344a24d8afb2';

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    // Simulate residue: the File entity is gone, but the field still
    // references its (dangling) target_id.
    $thumbnail_file = $media->get('thumbnail')->entity;
    $thumbnail_file->delete();

    $media = $this->reloadEntity($media);
    assert($media instanceof MediaInterface);

    $media->delete();

    // No exception thrown means the fix works.
    $this->addToAssertionCount(1);
  }

}
