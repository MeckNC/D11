<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the "Download asset" action plugin.
 *
 * @coversDefaultClass \Drupal\acquia_dam\Plugin\Action\DownloadAssetAction
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class DownloadAssetActionTest extends AcquiaDamKernelTestBase {

  /**
   * The action plugin manager.
   *
   * @var \Drupal\Core\Action\ActionManager
   */
  protected $actionManager;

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
    $this->actionManager = $this->container->get('plugin.manager.action');
    $this->assetRepository = $this->container->get('acquia_dam.asset_repository');
  }

  /**
   * Tests that access is gated by the download_assets setting.
   *
   * @covers ::access
   */
  public function testAccessGatedByDownloadAssets(): void {
    $account = $this->drupalSetUpCurrentUser([], [], TRUE);

    $enabled_type = $this->createImageMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);
    $disabled_type = $this->createPdfMediaType();

    $enabled_media = Media::create([
      'bundle' => $enabled_type->id(),
      'name' => 'Downloadable',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '4f656c07-6a08-47b3-9403-16082d2fcda5',
      ],
    ]);
    $enabled_media->save();

    $disabled_media = Media::create([
      'bundle' => $disabled_type->id(),
      'name' => 'Not downloadable',
      'acquia_dam_asset_id' => [
        'asset_id' => 'a56fb261-8ad5-4e0d-8323-0e8a3659ed38',
        'version_id' => 'a56fb261-8ad5-4e0d-8323-0e8a3659ed38',
      ],
    ]);
    $disabled_media->save();

    $action = $this->actionManager->createInstance('asset_download_action');
    $this->assertTrue($action->access($enabled_media, $account, TRUE)->isAllowed());
    $this->assertFalse($action->access($disabled_media, $account, TRUE)->isAllowed());
  }

  /**
   * Tests that execute() downloads the asset for a media item.
   *
   * @covers ::execute
   */
  public function testExecuteDownloadsAsset(): void {
    $this->drupalSetUpCurrentUser([], [], TRUE);
    $image_type = $this->createImageMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);

    $media = Media::create([
      'bundle' => $image_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '4f656c07-6a08-47b3-9403-16082d2fcda5',
      ],
    ]);
    $media->save();

    // Clear any local file so we can prove execute() re-downloads it.
    $local_field = $image_type->getSource()->getLocalFileAssetField();
    $media->set($local_field, NULL);
    $media->save();
    $this->assertTrue($media->get($local_field)->isEmpty());

    $action = $this->actionManager->createInstance('asset_download_action');
    $action->execute($media);

    $reloaded = $this->container->get('entity_type.manager')
      ->getStorage('media')
      ->loadUnchanged($media->id());
    $this->assertFalse($reloaded->get($local_field)->isEmpty());
    $this->assertEquals(1, $this->assetRepository->countLocalAssets($image_type));
  }

}
