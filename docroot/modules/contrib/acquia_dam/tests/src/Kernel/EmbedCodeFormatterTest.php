<?php

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\EmbedCodeFactory;
use Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests embed code field formatter and dimension methods.
 *
 * @coversDefaultClass \Drupal\acquia_dam\EmbedCodeFactory
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class EmbedCodeFormatterTest extends AcquiaDamKernelTestBase {

  /**
   * Test media type.
   *
   * @var \Drupal\media\Entity\MediaType
   */
  protected MediaType $testMediaType;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'image',
    'file',
    'media',
    'media_library',
    'acquia_dam',
    'acquia_dam_test',
    'views',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Create a test media type.
    $this->testMediaType = $this->createPdfMediaType();
  }

  /**
   * Tests image embed code.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageEmbedCode(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $build = EmbedCodeFactory::renderAsset('original', $media);

    // Verify structure includes the new loading attribute.
    self::assertEquals('image', $build['#theme']);
    self::assertEquals('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf/4f656c07-6a08-47b3-9403-16082d2fcda5', $build['#uri']);
    self::assertEquals('Wheel Illustration', $build['#alt']);
    self::assertEquals(157, $build['#width']);
    self::assertEquals(120, $build['#height']);

    // Verify the loading attribute is present and defaults to 'lazy'.
    self::assertArrayHasKey('#attributes', $build);
    self::assertArrayHasKey('loading', $build['#attributes']);
    self::assertEquals('lazy', $build['#attributes']['loading']);

    $this->render($build);
    $raw_content = $this->getRawContent();
    // Use separate assertions instead of brittle exact HTML match,
    // since attribute order is not guaranteed across Drupal versions.
    $this->assertStringContainsString('loading="lazy"', $raw_content);
    $this->assertStringContainsString('width="157"', $raw_content);
    $this->assertStringContainsString('height="120"', $raw_content);
    $this->assertStringContainsString('alt="Wheel Illustration"', $raw_content);
  }

  /**
   * Tests the plugin tolerates optional display component keys.
   *
   * The field formatter config schema marks 'label' as omittable and
   * 'third_party_settings' as requiredKey: false. A display component that
   * omits them must still instantiate the plugin rather than raise a
   * TypeError on a NULL constructor argument.
   *
   * @covers \Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter::create
   *
   * @dataProvider optionalComponentKeysProvider
   */
  #[DataProvider('optionalComponentKeysProvider')]
  public function testCreateWithOptionalComponentKeys(array $extra): void {
    $component = [
      'type' => 'acquia_dam_embed_code',
      'settings' => ['embed_style' => 'original'],
    ] + $extra;

    $formatter = \Drupal::service('plugin.manager.field.formatter')
      ->createInstance(
        'acquia_dam_embed_code',
        $this->buildComponentConfiguration($component) + [
          'prepare' => FALSE,
        ],
      );

    self::assertInstanceOf(
      EmbedCodeFormatter::class,
      $formatter,
      'Formatter instantiated despite omitted optional component keys.'
    );
  }

  /**
   * Builds a plugin configuration array for a display component.
   *
   * Only the keys the component actually declares are supplied, so a
   * component that omits 'label' or 'third_party_settings' produces a
   * configuration array that genuinely lacks them.
   *
   * @param array $component
   *   The display component, with only the keys it declares.
   *
   * @return array
   *   The configuration array accepted by the field formatter plugin manager.
   */
  private function buildComponentConfiguration(array $component): array {
    $field_name = 'acquia_dam_asset_id';
    $field_definitions = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $this->testMediaType->id());
    self::assertArrayHasKey($field_name, $field_definitions);

    $configuration = [
      'field_definition' => $field_definitions[$field_name],
      'settings' => $component['settings'],
      'view_mode' => 'default',
    ];
    // Only supply the keys the component actually declares.
    if (array_key_exists('label', $component)) {
      $configuration['label'] = $component['label'];
    }
    if (array_key_exists('third_party_settings', $component)) {
      $configuration['third_party_settings'] = $component['third_party_settings'];
    }

    return $configuration;
  }

  /**
   * Test data for optional display component keys.
   */
  public static function optionalComponentKeysProvider(): array {
    return [
      'component omits label and third_party_settings' => [
        [],
      ],
      'component has label only' => [
        ['label' => 'hidden'],
      ],
      'component has third_party_settings only' => [
        ['third_party_settings' => []],
      ],
      'component has both keys' => [
        ['label' => 'hidden', 'third_party_settings' => []],
      ],
    ];
  }

  /**
   * Tests embed formatter.
   *
   * @dataProvider embedFormatterData
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  #[DataProvider('embedFormatterData')]
  public function testEmbedFormatter(string $embed_style, string $embed_key) {
    $embed_data = file_get_contents(__DIR__ . "/../../fixtures/0324b0b2-5293-4aa0-b0aa-c85b003395e2.json");
    $asset_data = json_decode($embed_data, TRUE);
    $media = Media::create([
      'bundle' => $this->testMediaType->id(),
      'name' => 'test',
      'acquia_dam_asset_id' => [
        'asset_id' => '0324b0b2-5293-4aa0-b0aa-c85b003395e2',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
        'external_id' => '8a1ouvfchk',
      ],
      'acquia_dam_embeds' => [
        'value' => $asset_data['embeds'],
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $render_as_field = $this->renderAssetField($media, $embed_style);
    $renderer = \Drupal::service('renderer');

    $rendered_with_factory = EmbedCodeFactory::renderAsset(
      $embed_style,
      $media);
    $this->assertStringContainsString($renderer->renderRoot($rendered_with_factory), $render_as_field);
  }

  /**
   * Tests image style rendering for non-image asset types.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testNonImageAssetWithImageStyle(): void {
    $image_style = ImageStyle::create([
      'name' => 'media_library',
      'label' => 'Media Library (220×220)',
    ]);
    $image_style->addImageEffect([
      'id' => 'image_scale',
      'data' => [
        'width' => 220,
        'height' => 220,
        'upscale' => TRUE,
      ],
    ]);
    $image_style->save();

    $embed_data = file_get_contents(__DIR__ . "/../../fixtures/0324b0b2-5293-4aa0-b0aa-c85b003395e2.json");
    $asset_data = json_decode($embed_data, TRUE);
    $media = Media::create([
      'bundle' => $this->testMediaType->id(),
      'name' => 'test',
      'acquia_dam_asset_id' => [
        'asset_id' => '0324b0b2-5293-4aa0-b0aa-c85b003395e2',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
        'external_id' => '8a1ouvfchk',
      ],
      'acquia_dam_embeds' => [
        'value' => $asset_data['embeds'],
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $build = EmbedCodeFactory::renderAsset('media_library', $media);

    self::assertEquals('image', $build['#theme']);
    self::assertEquals('test', $build['#alt']);
    self::assertArrayHasKey('#attributes', $build);
    self::assertEquals('lazy', $build['#attributes']['loading']);
    self::assertEquals(220, $build['#attributes']['width']);
    self::assertEquals(220, $build['#attributes']['height']);
    self::assertStringContainsString(
      'https://test.widen.net/content/8a1ouvfchk/web/explorer-owners-manual.pdf?v=7b67948f-ee7e-405c-a0cd-344a24d8afb2&w=220',
      $build['#uri']
    );

    $this->render($build);
    $this->assertStringContainsString(
      'src="https://test.widen.net/content/8a1ouvfchk/web/explorer-owners-manual.pdf?v=7b67948f-ee7e-405c-a0cd-344a24d8afb2&amp;w=220"',
      $this->getRawContent()
    );
    $this->assertStringContainsString('width="220" height="220"', $this->getRawContent());
  }

  /**
   * Renders media field with view builder.
   *
   * @param \Drupal\media\Entity\Media $media
   *   Media entity instance.
   * @param string $embed_style
   *   Field formatter config value.
   *
   * @return callable|\Drupal\Component\Render\MarkupInterface|mixed
   *   Rendered field markup.
   *
   * @throws \Exception
   */
  protected function renderAssetField(Media $media, string $embed_style) {
    $view_builder = \Drupal::entityTypeManager()->getViewBuilder('media');
    $render_array = $view_builder->viewField(
      $media->get('acquia_dam_asset_id'),
      [
        'settings' => [
          'embed_style' => $embed_style,
        ],
      ]
    );

    return $this->render($render_array);
  }

  /**
   * Data provider for testEmbedFormatter.
   *
   * @return \string[][]
   *   Data sets for testEmbedFormatter.
   */
  public static function embedFormatterData(): array {
    return [
      [
        'original',
        'original',
      ],
      [
        'inline_view_download',
        'document_viewer_with_download',
      ],
      [
        'inline_view',
        'document_viewer',
      ],
      [
        'link_text_download',
        'document_viewer_with_download',
      ],
      [
        'link_text',
        'document_viewer',
      ],
      [
        'link_thumbnail_download',
        'document_viewer_with_download',
      ],
      [
        'link_thumbnail',
        'document_viewer',
      ],
    ];
  }

  /**
   * Gets a private/protected method for testing.
   *
   * @param string $methodName
   *   The method name to get.
   *
   * @return \ReflectionMethod
   *   The reflection method.
   */
  private function getPrivateMethod(string $methodName): \ReflectionMethod {
    $reflection = new \ReflectionClass(EmbedCodeFactory::class);
    $method = $reflection->getMethod($methodName);
    $method->setAccessible(TRUE);
    return $method;
  }

  /**
   * Data provider for getImageDimensions tests.
   *
   * @return array
   *   Test cases with image properties, format, expected result,
   *   and description.
   */
  public static function getImageDimensionsDataProvider(): array {
    return [
      'valid_properties' => [
        ['width' => 800, 'height' => 600],
        'thumbnail',
        ['width' => 800, 'height' => 600],
        'Should return original dimensions when valid',
    // No image style needed.
        FALSE,
      ],
      'missing_width' => [
        ['height' => 600],
        'thumbnail_missing_w',
        ['width' => 150, 'height' => 150],
        'Should fallback to image style when width missing',
        ['thumbnail_missing_w' => ['width' => 150, 'height' => 150]],
      ],
      'zero_dimensions' => [
        ['width' => 0, 'height' => 0],
        'large',
        ['width' => 480, 'height' => 480],
        'Should fallback to image style when dimensions are zero',
        ['large' => ['width' => 480, 'height' => 480]],
      ],
      'partial_valid_dimensions' => [
        ['width' => 800, 'height' => 0],
        'medium',
        ['width' => 220, 'height' => 220],
        'Should fallback to image style when height is zero',
        ['medium' => ['width' => 220, 'height' => 220]],
      ],
      'original_format_zero_dimensions' => [
        ['width' => 0, 'height' => 0],
        'original',
        ['width' => 0, 'height' => 0],
        'Should return original dimensions even if zero when format is original',
        FALSE,
      ],
      'non_existent_image_style' => [
        ['width' => 0, 'height' => 0],
        'non_existent_style',
        ['width' => 0, 'height' => 0],
        'Should return original dimensions when image style does not exist',
        FALSE,
      ],
      'empty_properties' => [
        [],
        'thumbnail_empty',
        ['width' => 100, 'height' => 100],
        'Should fallback to image style when properties are empty',
        ['thumbnail_empty' => ['width' => 100, 'height' => 100]],
      ],
    ];
  }

  /**
   * Test getImageDimensions with various scenarios.
   *
   * @dataProvider getImageDimensionsDataProvider
   * @covers ::getImageDimensions
   */
  #[DataProvider('getImageDimensionsDataProvider')]
  public function testGetImageDimensions(
    array $image_properties,
    string $format,
    array $expected,
    string $description,
    $image_styles,
  ): void {
    // Create required image styles.
    if ($image_styles) {
      foreach ($image_styles as $style_name => $dimensions) {
        $this->createTestImageStyle($style_name, $dimensions['width'], $dimensions['height']);
      }
    }

    $method = $this->getPrivateMethod('getImageDimensions');
    $result = $method->invokeArgs(NULL, [$format, $image_properties]);

    $this->assertEquals($expected, $result, $description);
  }

  /**
   * Data provider for getImageStyleDimensions tests.
   *
   * @return array
   *   Test cases with image style configuration and expected results.
   */
  public static function getImageStyleDimensionsDataProvider(): array {
    return [
      'scale_effect' => [
        'test_scale',
        [
          ['id' => 'image_scale', 'data' => ['width' => 300, 'height' => 200, 'upscale' => TRUE]],
        ],
        ['width' => 300, 'height' => 200],
        'Should extract dimensions from scale effect',
      ],
      'crop_effect' => [
        'test_crop',
        [
          ['id' => 'image_crop', 'data' => ['width' => 400, 'height' => 300, 'anchor' => 'center-center']],
        ],
        ['width' => 400, 'height' => 300],
        'Should extract dimensions from crop effect',
      ],
      'resize_effect' => [
        'test_resize',
        [
          ['id' => 'image_resize', 'data' => ['width' => 250, 'height' => 180]],
        ],
        ['width' => 250, 'height' => 180],
        'Should extract dimensions from resize effect',
      ],
      'multiple_effects_first_wins' => [
        'test_multiple',
        [
          ['id' => 'image_scale', 'data' => ['width' => 500, 'height' => 400, 'upscale' => TRUE]],
          ['id' => 'image_crop', 'data' => ['width' => 200, 'height' => 150, 'anchor' => 'center-center']],
        ],
        ['width' => 500, 'height' => 400],
        'Should use dimensions from first effect when multiple effects exist',
      ],
      'only_width_specified' => [
        'test_width_only',
        [
          ['id' => 'image_scale', 'data' => ['width' => 350, 'upscale' => FALSE]],
        ],
        ['width' => 350, 'height' => NULL],
        'Should handle effect with only width specified',
      ],
      'only_height_specified' => [
        'test_height_only',
        [
          ['id' => 'image_scale', 'data' => ['height' => 280, 'upscale' => FALSE]],
        ],
        ['width' => NULL, 'height' => 280],
        'Should handle effect with only height specified',
      ],
      'no_dimensional_effects' => [
        'test_no_dimensions',
        [
          ['id' => 'image_desaturate', 'data' => []],
        ],
        ['width' => NULL, 'height' => NULL],
        'Should return NULL dimensions when no dimensional effects exist',
      ],
      'empty_image_style' => [
        'test_empty',
        [],
        ['width' => NULL, 'height' => NULL],
        'Should return NULL dimensions for empty image style',
      ],
      'partial_dimensions_multiple_effects' => [
        'test_partial',
        [
          ['id' => 'image_scale', 'data' => ['width' => 600]],
          ['id' => 'image_crop', 'data' => ['height' => 450, 'anchor' => 'center-center']],
        ],
        ['width' => 600, 'height' => 450],
        'Should combine dimensions from different effects when partially specified',
      ],
    ];
  }

  /**
   * Test getImageStyleDimensions with various image style configurations.
   *
   * @dataProvider getImageStyleDimensionsDataProvider
   * @covers ::getImageStyleDimensions
   */
  #[DataProvider('getImageStyleDimensionsDataProvider')]
  public function testGetImageStyleDimensions(
    string $style_name,
    array $effects,
    array $expected,
    string $description,
  ): void {
    $image_style = ImageStyle::create([
      'name' => $style_name,
      'label' => ucfirst(str_replace('_', ' ', $style_name)),
    ]);

    // Add all effects to the image style.
    foreach ($effects as $effect) {
      $image_style->addImageEffect($effect);
    }

    $image_style->save();

    $method = $this->getPrivateMethod('getImageStyleDimensions');
    $result = $method->invokeArgs(NULL, [$image_style]);

    $this->assertEquals($expected, $result, $description);
  }

  /**
   * Data provider for integration tests.
   *
   * @return array
   *   Integration test scenarios.
   */
  public static function integrationTestDataProvider(): array {
    return [
      'svg_fallback' => [
        [],
        'svg_thumbnail',
        ['width' => 120, 'height' => 120],
        'SVG files without metadata should fallback to image style',
        ['svg_thumbnail' => ['width' => 120, 'height' => 120]],
      ],
      'full_chain_with_style' => [
        ['width' => 0, 'height' => 0],
        'chain_test',
        ['width' => 333, 'height' => 222],
        'Should use image style when properties are invalid',
        ['chain_test' => ['width' => 333, 'height' => 222]],
      ],
      'full_chain_no_style' => [
        ['width' => 0, 'height' => 0],
        'non_existent_chain_test',
        ['width' => 0, 'height' => 0],
        'Should return original dimensions when both properties and style are invalid',
        FALSE,
      ],
    ];
  }

  /**
   * Integration tests for complete dimension resolution chain.
   *
   * @dataProvider integrationTestDataProvider
   * @covers ::getImageDimensions
   * @covers ::getImageStyleDimensions
   */
  #[DataProvider('integrationTestDataProvider')]
  public function testGetImageDimensionsIntegration(
    array $image_properties,
    string $format,
    array $expected,
    string $description,
    $image_styles,
  ): void {
    // Create required image styles.
    if ($image_styles) {
      foreach ($image_styles as $style_name => $dimensions) {
        $this->createTestImageStyle($style_name, $dimensions['width'], $dimensions['height']);
      }
    }

    $method = $this->getPrivateMethod('getImageDimensions');
    $result = $method->invokeArgs(NULL, [$format, $image_properties]);

    $this->assertEquals($expected, $result, $description);
  }

  /**
   * Creates a test image style with scale effect.
   *
   * @param string $name
   *   The image style name.
   * @param int $width
   *   The width.
   * @param int $height
   *   The height.
   *
   * @return \Drupal\image\Entity\ImageStyle
   *   The created image style.
   */
  protected function createTestImageStyle(string $name, int $width, int $height): ImageStyle {
    $style = ImageStyle::create([
      'name' => $name,
      'label' => ucfirst(str_replace('_', ' ', $name)),
    ]);
    $style->addImageEffect([
      'id' => 'image_scale',
      'data' => [
        'width' => $width,
        'height' => $height,
        'upscale' => FALSE,
      ],
    ]);
    $style->save();
    return $style;
  }

  /**
   * Tests that invalid image_loading value falls back to 'lazy'.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageLoadingInvalidValueFallsBackToLazy(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    // Pass an invalid loading value.
    $build = EmbedCodeFactory::renderAsset('original', $media, 150, 'invalid-loading');

    // Should fall back to 'lazy'.
    $this->assertEquals('lazy', $build['#attributes']['loading']);
  }

  /**
   * Tests that NULL image_loading value falls back to 'lazy'.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageLoadingNullValueFallsBackToLazy(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    // Pass NULL as loading value (simulating old config without image_loading).
    $build = EmbedCodeFactory::renderAsset('original', $media, 150, NULL);

    // Should fall back to 'lazy'.
    $this->assertEquals('lazy', $build['#attributes']['loading']);
  }

  /**
   * Tests that 'eager' image_loading value is applied correctly.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageLoadingEagerApplied(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $build = EmbedCodeFactory::renderAsset('original', $media, 150, 'eager');
    $this->assertEquals('eager', $build['#attributes']['loading']);

    $this->render($build);
    $this->assertStringContainsString('loading="eager"', $this->getRawContent());
  }

  /**
   * Tests remotely_referenced_thumbnail_image format has loading attribute.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testThumbnailFormatHasLoadingAttribute(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $build = EmbedCodeFactory::renderAsset('remotely_referenced_thumbnail_image', $media, 150, 'eager');

    // Thumbnail should have loading attribute and other attributes.
    $this->assertArrayHasKey('#attributes', $build);
    $this->assertArrayHasKey('loading', $build['#attributes']);
    $this->assertEquals('eager', $build['#attributes']['loading']);
    $this->assertArrayHasKey('width', $build['#attributes']);
    $this->assertEquals(150, $build['#attributes']['width']);
  }

  /**
   * Tests that image_style format has loading attribute.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageStyleFormatHasLoadingAttribute(): void {
    $this->createTestImageStyle('test_image_style', 200, 200);

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    // Test with 'lazy' loading (default).
    $build = EmbedCodeFactory::renderAsset('test_image_style', $media, 150, 'lazy');

    // Image style format should have loading attribute.
    $this->assertArrayHasKey('#attributes', $build);
    $this->assertArrayHasKey('loading', $build['#attributes']);
    $this->assertEquals('lazy', $build['#attributes']['loading']);

    // Test with 'eager' loading.
    $build = EmbedCodeFactory::renderAsset('test_image_style', $media, 150, 'eager');
    $this->assertEquals('eager', $build['#attributes']['loading']);
  }

  /**
   * Tests that empty string image_loading value falls back to 'lazy'.
   *
   * @covers ::renderAsset
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageLoadingEmptyStringFallsBackToLazy(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    // Pass an empty string as loading value (defensive check).
    $build = EmbedCodeFactory::renderAsset('original', $media, 150, '');

    // Should fall back to 'lazy'.
    $this->assertEquals('lazy', $build['#attributes']['loading']);
  }

  /**
   * Tests that zero dimensions are preserved (not converted to NULL).
   *
   * Tests the fix for the !empty(0) bug where valid zero dimensions were
   * silently converted to NULL, breaking aspect ratio handling.
   *
   * @covers ::getImageDimensions
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testZeroDimensionsArePreserved(): void {
    $method = $this->getPrivateMethod('getImageDimensions');

    // Test case 1: Width is zero (valid for vertical crops).
    $result = $method->invokeArgs(NULL, ['original', ['width' => 0, 'height' => 100]]);
    $this->assertSame(0, $result['width'], 'Zero width should be preserved, not converted to NULL');
    $this->assertSame(100, $result['height']);

    // Test case 2: Height is zero (valid for horizontal crops).
    $result = $method->invokeArgs(NULL, ['original', ['width' => 100, 'height' => 0]]);
    $this->assertSame(100, $result['width']);
    $this->assertSame(0, $result['height'], 'Zero height should be preserved, not converted to NULL');

    // Test case 3: Both dimensions zero (edge case but valid).
    $result = $method->invokeArgs(NULL, ['original', ['width' => 0, 'height' => 0]]);
    $this->assertSame(0, $result['width']);
    $this->assertSame(0, $result['height']);
  }

  /**
   * Tests that empty string dimensions are converted to NULL.
   *
   * Empty strings should be treated as missing/invalid dimensions,
   * unlike zero which is a valid value.
   *
   * @covers ::getImageDimensions
   */
  public function testEmptyStringDimensionsConvertedToNull(): void {
    $method = $this->getPrivateMethod('getImageDimensions');

    // Test case: Width is empty string (invalid).
    $result = $method->invokeArgs(NULL, ['original', ['width' => '', 'height' => 100]]);
    $this->assertNull($result['width'], 'Empty string width should be converted to NULL');
    $this->assertSame(100, $result['height']);
  }

  /**
   * Tests shouldShowImageLoadingAttribute for image type in default view mode.
   *
   * @covers \Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter::shouldShowImageLoadingAttribute
   */
  public function testShouldShowImageLoadingAttributeImageDefaultView(): void {
    $media_type = $this->createImageMediaType();
    $field_definition = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $media_type->id())['acquia_dam_asset_id'];

    $formatter = \Drupal::service('plugin.manager.field.formatter')
      ->getInstance([
        'field_definition' => $field_definition,
        'configuration' => [
          'type' => 'acquia_dam_embed_code',
          'settings' => [
            'embed_style' => 'original',
            'thumbnail_width' => 150,
            'image_loading' => ['attribute' => 'lazy'],
          ],
        ],
        'view_mode' => 'default',
      ]);

    $method = new \ReflectionMethod($formatter, 'shouldShowImageLoadingAttribute');
    $method->setAccessible(TRUE);
    $this->assertTrue($method->invoke($formatter), 'Image type should show in default view mode');
  }

  /**
   * Tests shouldShowImageLoadingAttribute for PDF type in default view mode.
   *
   * @covers \Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter::shouldShowImageLoadingAttribute
   */
  public function testShouldShowImageLoadingAttributePdfDefaultView(): void {
    $field_definition = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $this->testMediaType->id())['acquia_dam_asset_id'];

    $formatter = \Drupal::service('plugin.manager.field.formatter')
      ->getInstance([
        'field_definition' => $field_definition,
        'configuration' => [
          'type' => 'acquia_dam_embed_code',
          'settings' => [
            'embed_style' => 'original',
            'thumbnail_width' => 150,
            'image_loading' => ['attribute' => 'lazy'],
          ],
        ],
        'view_mode' => 'default',
      ]);

    $method = new \ReflectionMethod($formatter, 'shouldShowImageLoadingAttribute');
    $method->setAccessible(TRUE);
    $this->assertFalse($method->invoke($formatter), 'PDF type should NOT show in default view mode');
  }

  /**
   * Tests shouldShowImageLoadingAttribute for PDF in media_library view mode.
   *
   * @covers \Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter::shouldShowImageLoadingAttribute
   */
  public function testShouldShowImageLoadingAttributePdfMediaLibrary(): void {
    $field_definition = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $this->testMediaType->id())['acquia_dam_asset_id'];

    $formatter = \Drupal::service('plugin.manager.field.formatter')
      ->getInstance([
        'field_definition' => $field_definition,
        'configuration' => [
          'type' => 'acquia_dam_embed_code',
          'settings' => [
            'embed_style' => 'original',
            'thumbnail_width' => 150,
            'image_loading' => ['attribute' => 'lazy'],
          ],
        ],
        'view_mode' => 'media_library',
      ]);

    $method = new \ReflectionMethod($formatter, 'shouldShowImageLoadingAttribute');
    $method->setAccessible(TRUE);
    $this->assertTrue($method->invoke($formatter), 'PDF type should show in media_library view mode');
  }

  /**
   * Tests that image_loading setting flows through formatter viewElements().
   *
   * @covers \Drupal\acquia_dam\Plugin\Field\FieldFormatter\EmbedCodeFormatter::viewElements
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testImageLoadingFlowsThroughFormatter(): void {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Formatter test.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $field_definition = \Drupal::service('entity_field.manager')
      ->getFieldDefinitions('media', $media_type->id())['acquia_dam_asset_id'];

    // Test with 'eager' setting.
    $formatter = \Drupal::service('plugin.manager.field.formatter')
      ->getInstance([
        'field_definition' => $field_definition,
        'configuration' => [
          'type' => 'acquia_dam_embed_code',
          'settings' => [
            'embed_style' => 'original',
            'thumbnail_width' => 150,
            'image_loading' => ['attribute' => 'eager'],
          ],
        ],
        'view_mode' => 'default',
      ]);

    $build = $formatter->view($media->get('acquia_dam_asset_id'));
    $this->render($build);
    $this->assertStringContainsString('loading="eager"', $this->getRawContent());
  }

}
