<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the media type resolver service.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class MediaTypeResolverTest extends AcquiaDamKernelTestBase {

  /**
   * Tests that standard asset format_types resolve to the correct media type.
   *
   * @dataProvider resolveMediaTypeDataProvider
   */
  #[DataProvider('resolveMediaTypeDataProvider')]
  public function testResolve(array $asset, string $expected_source_plugin_id): void {
    // Create all media types so the resolver has the full set to pick from.
    $this->createArchiveMediaType();
    $this->createAudioMediaType();
    $this->createDocumentMediaType();
    $this->createGenericMediaType();
    $this->createImageMediaType();
    $this->createPdfMediaType();
    $this->createSpinsetMediaType();
    $this->createVideoMediaType();
    $this->createMetadataTestMediaType();

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $resolved = $sut->resolve($asset);

    self::assertNotNull($resolved);
    self::assertEquals(
      $expected_source_plugin_id,
      $resolved->getSource()->getPluginDefinition()['id'],
    );
  }

  /**
   * Data provider for testResolve.
   */
  public static function resolveMediaTypeDataProvider(): \Generator {
    yield 'Audio format_type resolves to archive' => [
      ['file_properties' => ['format_type' => 'compressed_archive']],
      'archive',
    ];

    yield 'Audio format_type resolves to audio' => [
      ['file_properties' => ['format_type' => 'audio']],
      'audio',
    ];

    yield 'Office format_type resolves to documents' => [
      ['file_properties' => ['format_type' => 'office']],
      'documents',
    ];

    yield 'Generic binary format_type resolves to generic' => [
      ['file_properties' => ['format_type' => 'generic_binary']],
      'generic',
    ];

    yield 'Image format_type resolves to image' => [
      ['file_properties' => ['format_type' => 'image']],
      'image',
    ];

    yield 'PDF format_type resolves to pdf' => [
      ['file_properties' => ['format_type' => 'pdf']],
      'pdf',
    ];

    yield 'SpinSet format resolves to spinset' => [
      ['file_properties' => ['format' => 'SpinSet']],
      'spinset',
    ];

    yield 'Video format_type resolves to video' => [
      ['file_properties' => ['format_type' => 'video']],
      'video',
    ];

    yield 'Metadata field match resolves to metadata test type' => [
      [
        'file_properties' => [],
        'metadata' => ['fields' => ['assettype' => 'my value']],
      ],
      'metadataassettestmediasource',
    ];
  }

  /**
   * Tests that assets fall back to generic media type when no specific match.
   *
   * This includes assets with unknown format_types or
   * non-matching metadata fields.
   *
   * @dataProvider resolveGenericFallbackDataProvider
   */
  #[DataProvider('resolveGenericFallbackDataProvider')]
  public function testResolveGenericFallback(array $asset, string $message): void {
    $this->createGenericMediaType();
    $this->createImageMediaType(['download_assets' => TRUE]);
    $this->createVideoMediaType();
    $this->createPdfMediaType();

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $resolved = $sut->resolve($asset);
    self::assertNotNull($resolved);
    self::assertEquals(
      'generic',
      $resolved->getSource()->getPluginDefinition()['id'],
      $message,
    );
  }

  /**
   * Data provider for testResolveGenericFallback.
   */
  public static function resolveGenericFallbackDataProvider(): \Generator {
    yield 'Unknown format_type falls back to generic' => [
      ['file_properties' => ['format_type' => 'generic_binary']],
      'Unknown format_type must fall back to generic media type.',
    ];

    yield 'Completely unknown format falls back to generic' => [
      ['file_properties' => ['format_type' => 'unknown_xyz']],
      'Completely unknown format must fall back to generic media type.',
    ];

    yield 'No matching format field falls back to generic' => [
      ['file_properties' => ['some_field' => 'pdf']],
      'Asset with non-matching format field must fall back to generic media type.',
    ];

    yield 'Metadata field present but no match falls back to generic' => [
      [
        'file_properties' => [],
        'metadata' => ['fields' => ['assettype' => 'not a match']],
      ],
      'Asset with non-matching metadata field must fall back to generic media type.',
    ];
  }

  /**
   * Tests that assets without file_properties return NULL.
   */
  public function testResolveReturnsNull(): void {
    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $resolved = $sut->resolve([]);
    self::assertNull($resolved, 'Empty asset without file_properties must return NULL, not fall back to generic.');
  }

  /**
   * Tests resolving image format_type assets with download_assets enabled.
   *
   * SVG/TIFF assets have format_type = 'image' in the DAM API but their file
   * extensions are not in Drupal's default image field accepted extensions
   * (png gif jpg jpeg webp). Before the fix, these were incorrectly resolved
   * to the generic media type when download_assets was enabled.
   *
   * @dataProvider resolveImageWithDownloadAssetsDataProvider
   *
   * @see \Drupal\acquia_dam\MediaTypeResolver::resolve()
   */
  #[DataProvider('resolveImageWithDownloadAssetsDataProvider')]
  public function testResolveImageFormatTypeWithDownloadAssetsEnabled(
    array $asset,
    bool $download_assets,
    string $expected_source_plugin_id,
    string $message,
  ): void {
    $this->createGenericMediaType();
    $this->createImageMediaType([
      'download_assets' => $download_assets,
      'file_extensions' => 'png gif jpg jpeg webp, svg,tiff,.ai',
    ]);

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $resolved = $sut->resolve($asset);

    self::assertNotNull($resolved);
    self::assertEquals(
      $expected_source_plugin_id,
      $resolved->getSource()->getPluginDefinition()['id'],
      $message,
    );
  }

  /**
   * Data provider for testResolveImageFormatTypeWithDownloadAssetsEnabled.
   */
  public static function resolveImageWithDownloadAssetsDataProvider(): \Generator {
    $make_asset = static function (string $format, string $filename, string $external_id): array {
      return [
        'file_properties' => ['format' => $format, 'format_type' => 'image'],
        'filename' => $filename,
        'external_id' => $external_id,
        'embeds' => [
          'templated' => [
            'url' => "https://embed.widencdn.net/img/acms/$external_id/{{size}}px@{{scale}}x/$filename?q={{quality}}&x.template=y",
          ],
        ],
      ];
    };

    yield 'SVG with download_assets=TRUE resolves to image, not generic' => [
      $make_asset('SVG', 'globe.svg', 'hlpkpsrm9y'),
      TRUE,
      'image',
      'SVG (format_type=image, download_assets=TRUE) must resolve to image media type.',
    ];

    yield 'TIFF with download_assets=TRUE resolves to image, not generic' => [
      $make_asset('TIFF', 'photo.tiff', 'tiffextid1'),
      TRUE,
      'image',
      'TIFF (format_type=image, download_assets=TRUE) must resolve to image media type.',
    ];

    yield 'AI with download_assets=TRUE resolves to image, not generic' => [
      $make_asset('AI', 'logo.ai', 'aiextidabc'),
      TRUE,
      'image',
      'AI (format_type=image, download_assets=TRUE) must resolve to image media type.',
    ];

    yield 'PNG (standard extension) with download_assets=TRUE resolves to image' => [
      $make_asset('PNG', 'photo.png', 'pngextidabc'),
      TRUE,
      'image',
      'PNG (standard extension, download_assets=TRUE) must resolve to image media type.',
    ];

    yield 'JPG (standard extension) with download_assets=TRUE resolves to image' => [
      $make_asset('JPG', 'photo.jpg', 'jpgextidabc'),
      TRUE,
      'image',
      'JPG (standard extension, download_assets=TRUE) must resolve to image media type.',
    ];

    yield 'SVG with download_assets=FALSE (embed mode) resolves to image' => [
      $make_asset('SVG', 'globe.svg', 'hlpkpsrm9y'),
      FALSE,
      'image',
      'SVG (format_type=image, download_assets=FALSE) must resolve to image media type.',
    ];
  }

  /**
   * Tests that getDamMediaTypes() returns only Asset-source media types.
   *
   * @covers ::getDamMediaTypes
   */
  public function testGetDamMediaTypes(): void {
    $image_type = $this->createImageMediaType();
    $pdf_type = $this->createPdfMediaType();

    // A non-DAM media type that must be excluded from the result.
    $non_dam_type = MediaType::create([
      'id' => 'core_image',
      'label' => 'Core image',
      'source' => 'image',
    ]);
    $non_dam_type->save();

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $media_types = $sut->getDamMediaTypes();

    // The result is keyed by media type ID with MediaTypeInterface values.
    self::assertArrayHasKey($image_type->id(), $media_types);
    self::assertArrayHasKey($pdf_type->id(), $media_types);
    self::assertInstanceOf(MediaTypeInterface::class, $media_types[$image_type->id()]);

    // Media types that do not use the DAM Asset source are excluded.
    self::assertArrayNotHasKey($non_dam_type->id(), $media_types);
    self::assertCount(2, $media_types);
  }

  /**
   * Tests getDamMediaTypes() with a valid, unknown, and no filter.
   *
   * @dataProvider getMediaTypesFilterDataProvider
   *
   * @covers ::getDamMediaTypes
   */
  #[DataProvider('getMediaTypesFilterDataProvider')]
  public function testGetDamMediaTypesFilter(?string $filter_type, bool $expect_pdf, int $expect_count): void {
    $image_type = $this->createImageMediaType();
    $pdf_type = $this->createPdfMediaType();

    $filter = $filter_type === 'image' ? $image_type->id() : $filter_type;

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $media_types = $sut->getDamMediaTypes($filter);

    self::assertArrayHasKey($image_type->id(), $media_types, 'Image type should always be present.');
    $expect_pdf
      ? self::assertArrayHasKey($pdf_type->id(), $media_types, 'PDF type should be in the result.')
      : self::assertArrayNotHasKey($pdf_type->id(), $media_types, 'PDF type should NOT be in the result.');
    self::assertCount($expect_count, $media_types);
  }

  /**
   * Data provider for testGetDamMediaTypesFilter.
   */
  public static function getMediaTypesFilterDataProvider(): array {
    return [
      'no filter → all DAM media types returned' => [
        'filter_type' => NULL,
        'expect_pdf' => TRUE,
        'expect_count' => 2,
      ],
      'valid image-type filter → only that type returned' => [
        'filter_type' => 'image',
        'expect_pdf' => FALSE,
        'expect_count' => 1,
      ],
      'unknown filter → falls back to all types' => [
        'filter_type' => 'nonexistent_type_id',
        'expect_pdf' => TRUE,
        'expect_count' => 2,
      ],
    ];
  }

  /**
   * Tests that getDamMediaTypeIds() returns only DAM media type IDs.
   *
   * @covers ::getDamMediaTypeIds
   */
  public function testGetDamMediaTypeIds(): void {
    $image_type = $this->createImageMediaType();
    $pdf_type = $this->createPdfMediaType();

    // A non-DAM media type that must be excluded from the result.
    $non_dam_type = MediaType::create([
      'id' => 'core_image',
      'label' => 'Core image',
      'source' => 'image',
    ]);
    $non_dam_type->save();

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $ids = $sut->getDamMediaTypeIds();

    self::assertContains($image_type->id(), $ids);
    self::assertContains($pdf_type->id(), $ids);
    self::assertNotContains($non_dam_type->id(), $ids);
    self::assertCount(2, $ids);
  }

  /**
   * Tests getDamMediaTypeIds() with a valid, unknown, and no filter.
   *
   * @dataProvider getMediaTypesFilterDataProvider
   *
   * @covers ::getDamMediaTypeIds
   */
  #[DataProvider('getMediaTypesFilterDataProvider')]
  public function testGetDamMediaTypeIdsFilter(?string $filter_type, bool $expect_pdf, int $expect_count): void {
    $image_type = $this->createImageMediaType();
    $pdf_type = $this->createPdfMediaType();

    $filter = $filter_type === 'image' ? $image_type->id() : $filter_type;

    $sut = $this->container->get('acquia_dam.media_type_resolver');
    $ids = $sut->getDamMediaTypeIds($filter);

    self::assertContains($image_type->id(), $ids, 'Image type should always be present.');
    $expect_pdf
      ? self::assertContains($pdf_type->id(), $ids, 'PDF type should be in the result.')
      : self::assertNotContains($pdf_type->id(), $ids, 'PDF type should NOT be in the result.');
    self::assertCount($expect_count, $ids);
  }

}
