<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the alt and title written to the managed image field.
 *
 * The acquia_dam_managed_image field is a plain core image field, so its alt
 * column is varchar(512) and its title column varchar(1024) - both hardcoded
 * in \Drupal\image\Plugin\Field\FieldType\ImageItem::schema(), neither
 * configurable. DAM descriptions can exceed them, which is what produced the
 * SQLSTATE[22001] "Data too long" failures in issue #3611070.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class ManagedImageAltTitleTest extends AcquiaDamKernelTestBase {

  /**
   * The asset backing every case here; it has a versions fixture and a file.
   */
  private const ASSET_ID = 'f2a9c03d-3664-477c-8013-e84504ed5adc';

  /**
   * The version of self::ASSET_ID to request.
   */
  private const VERSION_ID = 'e43bde3a-be80-418e-a69e-6de9285afbbf';

  /**
   * The filename carried by the asset fixtures.
   */
  private const FILENAME = 'An asset with many versions.png';

  /**
   * Tests the stored alt comes from the mapped attribute (title is separate).
   *
   * The alt text is sourced from whatever the media type maps to
   * acquia_dam_alt_text - never a hardcoded attribute. Mapping 'altText' rather
   * than 'description' yields the 'altText' value, proving the lookup follows
   * the map. The title is always the media name, not a copy of the alt text.
   *
   * @dataProvider mappedAltAttributeProvider
   */
  #[DataProvider('mappedAltAttributeProvider')]
  public function testAltComesFromMappedAttribute(string $attribute, string $expected_alt): void {
    $media = $this->createDownloadedImageMedia($attribute);
    $image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();

    self::assertSame($expected_alt, $image->alt);
    self::assertSame(self::FILENAME, $image->title);
  }

  /**
   * Data provider for testAltComesFromMappedAttribute.
   *
   * @return \Generator
   *   Pairs of mapped DAM attribute and the alt value it should yield.
   */
  public static function mappedAltAttributeProvider(): \Generator {
    yield 'description mapping' => ['description', 'This is the DESCRIPTION field.'];
    yield 'altText mapping' => ['altText', 'This is the ALT TEXT field.'];
  }

  /**
   * Tests nothing is stored to alt when nothing maps to the alt field.
   *
   * Even though the asset carries a 'description', it must not leak into the
   * alt when the media type maps nothing to acquia_dam_alt_text.
   */
  public function testAltEmptyWhenNothingMapped(): void {
    $media = $this->createDownloadedImageMedia(NULL);
    $image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();

    self::assertNull($image->alt);
  }

  /**
   * Tests that an over-long description is truncated instead of throwing.
   *
   * The stored value must stay within core's alt column, and truncation is
   * word-safe, so the result is a prefix of the description that does not end
   * mid-word.
   */
  public function testOverLongDescriptionIsTruncated(): void {
    $this->overrideAssetFixture(self::ASSET_ID, 'long-description');
    $media = $this->createDownloadedImageMedia();
    $image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();

    $description = $this->getFixtureMetadataValue(self::ASSET_ID, 'description', 'long-description');
    self::assertGreaterThan(ManagedImageField::ALT_MAX_LENGTH, mb_strlen($description));
    self::assertLessThanOrEqual(ManagedImageField::ALT_MAX_LENGTH, mb_strlen($image->alt));
    self::assertStringStartsWith($image->alt, $description);
    self::assertNotSame(' ', mb_substr($image->alt, -1));
  }

  /**
   * Tests the render fallback when the asset carries no mapped alt value.
   *
   * When the mapped attribute is empty nothing is persisted to the managed
   * image alt; the fallback is applied at render by getAltText(), which uses
   * the media name without its extension (issue #3582217). The title keeps the
   * full media name as shown elsewhere in the UI.
   */
  public function testFilenameFallbackDropsTheExtension(): void {
    $this->overrideAssetFixture(self::ASSET_ID, 'no-description');
    $media = $this->createDownloadedImageMedia();
    $image = $media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->first();

    // Nothing persisted to the stored alt.
    self::assertNull($image->alt);

    // The fallback surfaces at render time via getAltText().
    $fallback = ImageAltTextField::getAltText($media);
    self::assertSame(pathinfo(self::FILENAME, PATHINFO_FILENAME), $fallback);
    self::assertStringEndsNotWith('.png', $fallback);
    self::assertSame(self::FILENAME, $image->title);
  }

  /**
   * Creates an image media entity with local download enabled.
   *
   * @param string|null $alt_attribute
   *   The DAM metadata attribute to map to acquia_dam_alt_text, or NULL to
   *   leave nothing mapped. Defaults to 'description'.
   *
   * @return \Drupal\media\MediaInterface
   *   The saved and reloaded media entity.
   */
  private function createDownloadedImageMedia(?string $alt_attribute = 'description'): MediaInterface {
    $media_type = $this->createImageMediaType(['download_assets' => TRUE]);
    if ($alt_attribute !== NULL) {
      $this->mapDamAttributeToField($media_type, $alt_attribute, ImageAltTextField::IMAGE_ALT_TEXT_FIELD_NAME);
    }

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => self::FILENAME,
      'acquia_dam_asset_id' => [
        'asset_id' => self::ASSET_ID,
        'version_id' => self::VERSION_ID,
      ],
    ]);
    $media->save();
    $media = $this->reloadEntity($media);
    self::assertInstanceOf(MediaInterface::class, $media);
    self::assertFalse($media->get(ManagedImageField::MANAGED_IMAGE_FIELD_NAME)->isEmpty());

    return $media;
  }

}
