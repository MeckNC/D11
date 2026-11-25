<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the description written to the managed file field on download.
 *
 * The description column of acquia_dam_managed_file is populated during
 * download from, in order: the DAM attribute mapped to
 * ManagedFileField::DESCRIPTION_MAP_KEY, then the DAM 'description' metadata
 * (backward-compatible), then the filename with its extension.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class ManagedFileDescriptionTest extends AcquiaDamKernelTestBase {

  /**
   * A downloadable PDF asset fixture with a description.
   */
  private const ASSET_ID = '0324b0b2-5293-4aa0-b0aa-c85b003395e2';

  /**
   * The version of self::ASSET_ID to request.
   */
  private const VERSION_ID = 'bd7a95eb-17a4-48b6-88cf-5443739e3683';

  /**
   * The external id carried by the asset fixture.
   */
  private const EXTERNAL_ID = '8a1ouvfchk';

  /**
   * The media name.
   */
  private const NAME = "Explorer owner's manual.pdf";

  /**
   * The DAM 'description' metadata carried by the base fixture.
   */
  private const DAM_DESCRIPTION = 'Owners manual for all Explorer Bicycles, Clorox. Shaboopie';

  /**
   * Tests the mapped attribute takes precedence over the DAM description.
   */
  public function testDescriptionFromMappedAttribute(): void {
    // 'assettype' ('Other') is distinct from the DAM description, so mapping it
    // proves the mapped attribute wins over the description fallback.
    $media = $this->createDownloadedFileMedia('assettype');
    $file_item = $media->get(ManagedFileField::MANAGED_FILE_FIELD_NAME)->first();

    self::assertSame($this->getFixtureMetadataValue(self::ASSET_ID, 'assettype'), $file_item->description);
    self::assertNotSame(self::DAM_DESCRIPTION, $file_item->description);
  }

  /**
   * Tests the fallback to the DAM 'description' metadata when unmapped.
   *
   * This preserves the behaviour that existed before the description became
   * mappable, so existing sites are unaffected.
   */
  public function testDescriptionFallsBackToDamDescription(): void {
    $media = $this->createDownloadedFileMedia();
    $file_item = $media->get(ManagedFileField::MANAGED_FILE_FIELD_NAME)->first();

    self::assertSame(self::DAM_DESCRIPTION, $file_item->description);
  }

  /**
   * Tests the fallback to the filename (with extension) when both are empty.
   */
  public function testDescriptionFallsBackToFilename(): void {
    $this->overrideAssetFixture(self::ASSET_ID, 'no-description');
    $media = $this->createDownloadedFileMedia();
    $file_item = $media->get(ManagedFileField::MANAGED_FILE_FIELD_NAME)->first();

    $filename = (string) $media->getSource()->getMetadata($media, 'filename');
    self::assertSame($filename, $file_item->description);
    // The file description keeps the extension (unlike image alt).
    self::assertStringEndsWith('.pdf', $file_item->description);
  }

  /**
   * Creates a PDF media entity with local download enabled.
   *
   * @param string|null $description_attribute
   *   The DAM attribute to map to the file description, or NULL to leave
   *   nothing mapped.
   *
   * @return \Drupal\media\MediaInterface
   *   The saved and reloaded media entity.
   */
  private function createDownloadedFileMedia(?string $description_attribute = NULL): MediaInterface {
    $media_type = $this->createPdfMediaType([
      'download_assets' => TRUE,
      'uri_scheme' => 'public',
    ]);
    if ($description_attribute !== NULL) {
      $this->mapDamAttributeToField($media_type, $description_attribute, ManagedFileField::DESCRIPTION_MAP_KEY);
    }

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => self::NAME,
      'acquia_dam_asset_id' => [
        'asset_id' => self::ASSET_ID,
        'version_id' => self::VERSION_ID,
        'external_id' => self::EXTERNAL_ID,
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);
    self::assertInstanceOf(MediaInterface::class, $media);
    self::assertFalse($media->get(ManagedFileField::MANAGED_FILE_FIELD_NAME)->isEmpty());

    return $media;
  }

}
