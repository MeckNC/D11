<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\MediaTypeResolver;
use Drupal\media\MediaTypeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that image media types are detected by source plugin, not bundle ID.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MediaTypeResolverCustomerTypeTest extends AcquiaDamKernelTestBase {

  /**
   * The media type resolver service.
   *
   * @var \Drupal\acquia_dam\MediaTypeResolver
   */
  protected MediaTypeResolver $mediaTypeResolver;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->mediaTypeResolver = $this->container->get('acquia_dam.media_type_resolver');
  }

  /**
   * Tests a customer-defined image bundle resolves for a supported extension.
   */
  public function testCustomerNamedImageMediaTypeIsResolved(): void {
    $image = $this->createImageMediaType([
      'download_assets' => TRUE,
      'file_extensions' => 'png gif jpg jpeg',
    ]);

    // The fixture creates a random bundle ID, which proves the resolver does
    // not depend on the shipped 'acquia_dam_image_asset' bundle.
    $this->assertNotSame('acquia_dam_image_asset', $image->id());

    $resolved = $this->mediaTypeResolver->resolve([
      'filename' => 'customer-image.jpg',
      'file_properties' => [
        'format_type' => 'image',
        'format' => 'jpg',
      ],
    ]);

    $this->assertInstanceOf(MediaTypeInterface::class, $resolved);
    $this->assertSame($image->id(), $resolved->id());
    $this->assertSame('image', $resolved->getSource()->getDerivativeId());
  }

  /**
   * Tests an unsupported extension falls back to the generic media type.
   */
  public function testUnsupportedExtensionFallsBackToGeneric(): void {
    $image = $this->createImageMediaType([
      'download_assets' => TRUE,
      'file_extensions' => 'png gif jpg jpeg',
    ]);
    $generic = $this->createGenericMediaType();

    $resolved = $this->mediaTypeResolver->resolve([
      'filename' => 'customer-logo.svg',
      'file_properties' => [
        'format_type' => 'image',
        'format' => 'svg',
      ],
    ]);

    $this->assertInstanceOf(MediaTypeInterface::class, $resolved);
    $this->assertSame($generic->id(), $resolved->id());
    $this->assertNotSame($image->id(), $resolved->id());
  }

  /**
   * Tests configured extensions are normalised before matching.
   *
   * The extension compared against the configured list is derived with
   * strtolower(pathinfo()), so entries carrying a leading dot or upper-case
   * characters must still match.
   *
   * @dataProvider extensionNotationProvider
   */
  #[DataProvider('extensionNotationProvider')]
  public function testConfiguredExtensionNotationIsNormalised(string $configured): void {
    $image = $this->createImageMediaType([
      'download_assets' => TRUE,
      'file_extensions' => 'png gif, ' . $configured,
    ]);
    $this->createGenericMediaType();

    $resolved = $this->mediaTypeResolver->resolve([
      'filename' => 'customer-logo.ai',
      'file_properties' => [
        'format_type' => 'image',
        'format' => 'ai',
      ],
    ]);

    $this->assertInstanceOf(MediaTypeInterface::class, $resolved);
    $this->assertSame($image->id(), $resolved->id());
  }

  /**
   * Provides extension notations that must all normalise to 'ai'.
   */
  public static function extensionNotationProvider(): array {
    return [
      'plain' => ['ai'],
      'leading dot' => ['.ai'],
      'upper case' => ['AI'],
      'upper case with dot' => ['.AI'],
    ];
  }

  /**
   * Tests the image media type helper tolerates a NULL media type.
   */
  public function testIsImageMediaTypeWithNull(): void {
    $this->assertFalse($this->mediaTypeResolver->isImageMediaType(NULL));
  }

}
