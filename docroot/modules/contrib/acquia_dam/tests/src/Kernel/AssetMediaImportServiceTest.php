<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Service\AssetMediaImportService;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for AssetMediaImportService.
 *
 * @coversDefaultClass \Drupal\acquia_dam\Service\AssetMediaImportService
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetMediaImportServiceTest extends AcquiaDamKernelTestBase {

  /**
   * A reusable asset UUID for tests.
   */
  private const ASSET_UUID = '56ff14de-02cd-41b5-9a73-c917eab19abf';

  /**
   * The service under test.
   */
  private AssetMediaImportService $service;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->service = $this->container->get('acquia_dam.asset_media_import');
  }

  /**
   * Data provider for prepareImportItem null-return scenarios.
   *
   * @return array
   *   Test cases with asset status.
   */
  public static function prepareImportItemNullProvider(): array {
    return [
      'unreleased asset' => [
        'setup' => 'image',
        'released' => FALSE,
        'format_type' => 'image',
        'pre_import' => FALSE,
      ],
      'no matching bundle' => [
        'setup' => 'video',
        'released' => TRUE,
        'format_type' => 'image',
        'pre_import' => FALSE,
      ],
      'already imported asset' => [
        'setup' => 'image',
        'released' => TRUE,
        'format_type' => 'image',
        'pre_import' => TRUE,
      ],
    ];
  }

  /**
   * @covers ::prepareImportItem
   * @dataProvider prepareImportItemNullProvider
   */
  public function testPrepareImportItemReturnsNull(
    string $setup,
    bool $released,
    string $format_type,
    bool $pre_import,
  ): void {
    $media_type = $setup === 'image'
      ? $this->createImageMediaType()
      : $this->createVideoMediaType();

    if ($pre_import) {
      Media::create([
        'bundle' => $media_type->id(),
        'name' => 'Existing import',
        MediaSourceField::SOURCE_FIELD_NAME => [
          'asset_id' => self::ASSET_UUID,
          'version_id' => '',
        ],
      ])->save();
    }

    $asset_data = $this->buildAssetData(self::ASSET_UUID, $released, $format_type);
    $this->assertNull($this->service->prepareImportItem($asset_data));
  }

  /**
   * @covers ::prepareImportItem
   */
  public function testPrepareImportItemReturnsFormattedItemOnSuccess(): void {
    $media_type = $this->createImageMediaType();
    $asset_data = $this->buildAssetData(self::ASSET_UUID, TRUE, 'image');

    $item = $this->service->prepareImportItem($asset_data);

    $this->assertIsArray($item);
    $this->assertSame($media_type->id(), $item['target_bundle']);
    $this->assertSame(self::ASSET_UUID, $item['asset_uuid']);
    $this->assertSame($asset_data['filename'], $item['file_name']);
    $this->assertSame($asset_data['version_id'], $item['version_id']);
    // queuer_uid must NOT be added by the service — that is caller
    // responsibility.
    $this->assertArrayNotHasKey('queuer_uid', $item);
  }

  /**
   * @covers ::createMediaEntity
   */
  public function testCreateMediaEntitySavesAndReturnsEntity(): void {
    $media_type = $this->createImageMediaType();
    $asset_id   = 'create-test-asset-uuid';

    $item = [
      'target_bundle' => $media_type->id(),
      'file_name'     => 'test-asset.jpg',
      'asset_uuid'    => $asset_id,
      'version_id'    => 'version-uuid-001',
    ];

    $media_entity = $this->service->createMediaEntity($item);

    $this->assertInstanceOf(MediaInterface::class, $media_entity);
    $this->assertNotNull($media_entity->id());
    $this->assertSame($media_type->id(), $media_entity->bundle());

    // Verify the source field was set correctly.
    $source_value = $media_entity->get(MediaSourceField::SOURCE_FIELD_NAME)->first()->getValue();
    $this->assertSame($asset_id, $source_value['asset_id']);

    // Verify it is now detectable as already imported.
    $this->assertTrue($this->service->isAlreadyImported($asset_id));
  }

  /**
   * Builds minimal asset data suitable for prepareImportItem().
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   * @param bool $released
   *   Whether the asset is released and not expired.
   * @param string $format_type
   *   The format_type value (e.g. 'image', 'video') used for bundle resolution.
   *
   * @return array
   *   Mock asset data array.
   */
  private function buildAssetData(string $asset_id, bool $released, string $format_type = 'image'): array {
    return [
      'id'                       => $asset_id,
      'version_id'               => 'version-uuid-' . substr($asset_id, 0, 8),
      'filename'                 => 'test-file.jpg',
      'released_and_not_expired' => $released,
      'file_properties'          => [
        'format_type' => $format_type,
        'format'      => 'JPEG',
      ],
      'metadata'                 => ['fields' => []],
    ];
  }

}
