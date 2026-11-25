<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests AssetRepository::resolveMediaTargets().
 *
 * @coversDefaultClass \Drupal\acquia_dam\AssetRepository
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetRepositoryResolveTargetsTest extends AcquiaDamKernelTestBase {

  /**
   * The asset repository.
   *
   * @var \Drupal\acquia_dam\AssetRepository
   */
  protected $assetRepository;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->assetRepository = $this->container->get('acquia_dam.asset_repository');
  }

  /**
   * @covers ::resolveMediaTargets
   */
  public function testResolveMediaTargets(): void {
    $image_type = $this->createImageMediaType();
    $pdf_type = $this->createPdfMediaType();

    $image_asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $image_media = Media::create([
      'bundle' => $image_type->id(),
      'name' => 'Image asset',
      'acquia_dam_asset_id' => [
        'asset_id' => $image_asset_id,
        'version_id' => '4f656c07-6a08-47b3-9403-16082d2fcda5',
      ],
    ]);
    $image_media->save();
    $image_mid = (int) $image_media->id();

    $pdf_media = Media::create([
      'bundle' => $pdf_type->id(),
      'name' => 'PDF asset',
      'acquia_dam_asset_id' => [
        'asset_id' => 'a56fb261-8ad5-4e0d-8323-0e8a3659ed38',
        'version_id' => 'a56fb261-8ad5-4e0d-8323-0e8a3659ed38',
      ],
    ]);
    $pdf_media->save();
    $pdf_mid = (int) $pdf_media->id();

    // Resolve by asset ID within the image bundle.
    $result = $this->assetRepository->resolveMediaTargets([$image_asset_id], [], $image_type->id());
    $this->assertSame([$image_mid], $result['media_ids']);
    $this->assertSame([], $result['skipped']['unmatched_asset_ids']);

    // Resolve by media ID within the image bundle.
    $result = $this->assetRepository->resolveMediaTargets([], [(string) $image_mid], $image_type->id());
    $this->assertSame([$image_mid], $result['media_ids']);

    // A media ID from another bundle is reported as wrong-bundle.
    $result = $this->assetRepository->resolveMediaTargets([], [(string) $pdf_mid], $image_type->id());
    $this->assertSame([], $result['media_ids']);
    $this->assertSame([$pdf_mid], $result['skipped']['wrong_bundle_media_ids']);

    // With no bundle restriction the same media resolves.
    $result = $this->assetRepository->resolveMediaTargets([], [(string) $pdf_mid], NULL);
    $this->assertSame([$pdf_mid], $result['media_ids']);

    // Non-existent numeric media ID is reported as not found.
    $result = $this->assetRepository->resolveMediaTargets([], ['999999'], $image_type->id());
    $this->assertSame([], $result['media_ids']);
    $this->assertSame([999999], $result['skipped']['not_found_media_ids']);

    // Non-numeric media ID is reported as invalid.
    $result = $this->assetRepository->resolveMediaTargets([], ['not-a-number'], $image_type->id());
    $this->assertSame(['not-a-number'], $result['skipped']['invalid_media_ids']);

    // Unknown asset ID is reported as unmatched.
    $result = $this->assetRepository->resolveMediaTargets(['00000000-0000-0000-0000-000000000000'], [], $image_type->id());
    $this->assertSame([], $result['media_ids']);
    $this->assertSame(['00000000-0000-0000-0000-000000000000'], $result['skipped']['unmatched_asset_ids']);

    // Combined asset + media IDs are merged and de-duplicated.
    $result = $this->assetRepository->resolveMediaTargets([$image_asset_id], [(string) $image_mid], $image_type->id());
    $this->assertSame([$image_mid], $result['media_ids']);
  }

}
