<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Functional\Drush\Commands;

use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\BrowserTestBase;
use Drush\TestTraits\DrushTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests --asset_id / --media_id targeting on acquia-dam:download-assets.
 *
 * @group acquia_dam_functional
 */
#[Group('acquia_dam_functional')]
#[RunTestsInSeparateProcesses]
class AcquiaDamDownloadAssetsDrushCommandsTest extends BrowserTestBase {

  use DrushTestTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $useOneTimeLoginLinks = FALSE;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
  ];

  /**
   * The local file field for the image media type.
   *
   * @var string
   */
  protected string $localField;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Create the image media entity while downloads are disabled so it has no
    // local file yet.
    $media = Media::create([
      'bundle' => 'acquia_dam_image_asset',
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '4f656c07-6a08-47b3-9403-16082d2fcda5',
      ],
    ]);
    $media->save();

    // Enable "Download and Sync Assets" on the image media type.
    $media_type = MediaType::load('acquia_dam_image_asset');
    $source_configuration = $media_type->get('source_configuration');
    $source_configuration['download_assets'] = TRUE;
    $source_configuration['uri_scheme'] = 'public';
    $media_type->set('source_configuration', $source_configuration);
    $media_type->save();

    $this->localField = $media_type->getSource()->getLocalFileAssetField();
  }

  /**
   * Reloads the media item created in setUp().
   */
  private function reloadMedia(int $mid = 1): Media {
    $storage = \Drupal::entityTypeManager()->getStorage('media');
    $storage->resetCache([$mid]);
    return $storage->load($mid);
  }

  /**
   * Tests downloading a specific media item by media ID.
   */
  public function testDownloadByMediaId(): void {
    $this->assertTrue($this->reloadMedia()->get($this->localField)->isEmpty());

    $this->drush('acquia-dam:download-assets', ['acquia_dam_image_asset'], ['media_id' => '1']);

    $this->assertStringNotContainsString('error', strtolower($this->getErrorOutput()));
    $this->assertFalse($this->reloadMedia()->get($this->localField)->isEmpty());
  }

  /**
   * Tests downloading a specific media item by asset ID.
   */
  public function testDownloadByAssetId(): void {
    $this->drush('acquia-dam:download-assets', ['acquia_dam_image_asset'], ['asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf']);

    $this->assertFalse($this->reloadMedia()->get($this->localField)->isEmpty());
  }

  /**
   * Tests that unknown targeted IDs are reported and skipped.
   */
  public function testUnknownMediaIdWarns(): void {
    $this->drush('acquia-dam:download-assets', ['acquia_dam_image_asset'], ['media_id' => '999']);

    $output = $this->getOutput() . $this->getErrorOutput();
    $this->assertStringContainsString('Media ID 999 was not found', $output);
    // Nothing should be downloaded.
    $this->assertTrue($this->reloadMedia()->get($this->localField)->isEmpty());
  }

  /**
   * Tests that --limit/--offset are ignored when targeting specific IDs.
   */
  public function testLimitOffsetIgnoredWhenTargeting(): void {
    $this->drush('acquia-dam:download-assets', ['acquia_dam_image_asset'], [
      'media_id' => '1',
      'limit' => 5,
    ]);

    $output = $this->getOutput() . $this->getErrorOutput();
    $this->assertStringContainsString('The --limit and --offset options are ignored', $output);
  }

}
