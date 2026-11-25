<?php

namespace Drupal\Tests\acquia_dam\Kernel\StreamWrapper;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Plugin\media\Source\Asset;
use Drupal\Core\Extension\ExtensionDiscovery;
use Drupal\crop\CropInterface;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Focal point integration test.
 *
 * @requires module focal_point
 * @requires module crop
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
class FocalPointIntegrationTest extends AcquiadamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'crop',
    'focal_point',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('crop');
    $this->installConfig(['focal_point']);
    $this->grantDamDomain();
    $this->setDamSiteToken();
  }

  /**
   * Tests external url generation with focal point crop and scale effect.
   *
   * Without a stored crop entity the keep anchor falls back to "k=c".
   *
   * @param int $crop_width
   *   Crop width.
   * @param int $crop_height
   *   Crop height.
   * @param string $expected_string
   *   Expected query string.
   *
   * @testWith [200, 200, "?crop=yes&w=200&h=200&k=c"]
   *           [500, 500, "?crop=yes&w=500&h=500&k=c"]
   *           [100, 50, "?crop=yes&w=100&h=50&k=c"]
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testFocalPointCropAndScale(int $crop_width, int $crop_height, string $expected_string): void {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $image_style_id = $image_style->id();

    $effect = [
      'id' => 'focal_point_scale_and_crop',
      'data' => [
        'width' => $crop_width,
        'height' => $crop_height,
        'crop_type' => 'focal_point',
      ],
    ];

    $image_style->addImageEffect($effect);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    self::assertEquals("acquia-dam://styles/$image_style_id/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf", $derivative_uri);

    // Build uri attach the extension given in the image style into the URI.
    self::assertEquals("acquia-dam://styles/$image_style_id/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf", $derivative_uri);
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals("https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai$expected_string", $wrapper->getExternalUrl());

  }

  /**
   * Tests external url generation with focal point crop effect.
   *
   * @param int $x
   *   The "x" value of crop position.
   * @param int $y
   *   The "y" value of crop position.
   * @param string $expected_string
   *   Expected query string.
   * @param int $crop_width
   *   Crop width.
   * @param int $crop_height
   *   Crop height.
   *
   * @dataProvider focalPointDataProvider
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  #[DataProvider('focalPointDataProvider')]
  public function testFocalPointCropEffect(int $x, int $y, string $expected_string, int $crop_width, int $crop_height): void {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $image_style_id = $image_style->id();

    $effect = [
      'id' => 'focal_point_crop',
      'data' => [
        'width' => $crop_width,
        'height' => $crop_height,
        'crop_type' => 'focal_point',
      ],
    ];

    $this->mockCropEntity($x, $y);

    $image_style->addImageEffect($effect);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    self::assertEquals("acquia-dam://styles/$image_style_id/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf", $derivative_uri);

    // Build uri attach the extension given in the image style into the URI.
    self::assertEquals("acquia-dam://styles/$image_style_id/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf", $derivative_uri);
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals("https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai$expected_string", $wrapper->getExternalUrl());
  }

  /**
   * Tests a rotate bgcolor survives a following focal point crop.
   *
   * Regression: applyCropParameters() must clear a stale 'a' from an earlier
   * effect but must not clear 'color' — image_rotate sets it from bgcolor and
   * a valid focal point crop supplies no replacement.
   */
  public function testApplyCropParametersPreservesRotateColor(): void {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $image_style->addImageEffect([
      'id' => 'image_rotate',
      'data' => [
        'degrees' => 90,
        'bgcolor' => '#ff0000',
        'random' => FALSE,
      ],
    ]);
    $this->mockCropEntity(80, 60);
    $image_style->addImageEffect([
      'id' => 'focal_point_crop',
      'data' => [
        'width' => 50,
        'height' => 50,
        'crop_type' => 'focal_point',
      ],
    ]);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      'https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?r=90&color=ff0000&crop=yes&w=50&h=50&a=55,35',
      $wrapper->getExternalUrl()
    );
  }

  /**
   * Tests the scale effect maps a stored focal point to a Widen keep anchor.
   *
   * @param int $x
   *   The "x" value of crop position.
   * @param int $y
   *   The "y" value of crop position.
   * @param string $expected_keep
   *   Expected Widen keep anchor.
   *
   * @dataProvider scaleAndCropCompassDataProvider
   */
  #[DataProvider('scaleAndCropCompassDataProvider')]
  public function testScaleAndCropCompassAnchor(int $x, int $y, string $expected_keep): void {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();

    $effect = [
      'id' => 'focal_point_scale_and_crop',
      'data' => [
        'width' => 200,
        'height' => 200,
        'crop_type' => 'focal_point',
      ],
    ];
    $this->mockCropEntity($x, $y);

    $image_style->addImageEffect($effect);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      "https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=200&h=200&k=$expected_keep",
      $wrapper->getExternalUrl()
    );
  }

  /**
   * Data provider for testScaleAndCropCompassAnchor().
   *
   * Source fixture is 157x120; positions are absolute crop coordinates.
   *
   * @phpstan-return \Generator<string, []>
   */
  public static function scaleAndCropCompassDataProvider(): \Generator {
    yield 'center' => [80, 60, 'c'];
    yield 'north_west' => [20, 20, 'nw'];
    yield 'north_east' => [140, 20, 'ne'];
    yield 'south_east' => [140, 110, 'se'];
    yield 'north' => [78, 10, 'n'];
    yield 'east' => [150, 60, 'e'];
  }

  /**
   * Tests external url generation with the focal point crop by width effect.
   *
   * @param int $x
   *   The "x" value of crop position.
   * @param int $y
   *   The "y" value of crop position.
   * @param string $expected_anchor
   *   Expected "a" query parameter.
   *
   * @testWith [80, 60, "30,22"]
   *           [5, 5, "0,0"]
   *           [150, 115, "57,44"]
   */
  public function testFocalPointCropByWidth(int $x, int $y, string $expected_anchor): void {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();

    // Height derived from 157x120 source: round(120 * 100 / 157) = 76.
    $effect = [
      'id' => 'focal_point_crop_by_width',
      'data' => [
        'width' => 100,
        'crop_type' => 'focal_point',
      ],
    ];
    $this->mockCropEntity($x, $y);

    $image_style->addImageEffect($effect);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      "https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=100&h=76&a=$expected_anchor",
      $wrapper->getExternalUrl()
    );
  }

  /**
   * Tests crop lookup falls back to the plain source URI.
   *
   * Crops are normally stored against the derivative URI, but rows stored
   * against the plain source URI must still be found by both lookup paths:
   * the precise anchor path (focal_point_crop) and the compass path
   * (scale_and_crop).
   */
  public function testCropLookupFallsBackToSourceUri(): void {
    $crop_storage = $this->container->get('entity_type.manager')->getStorage('crop');
    $source_uri = 'acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf';

    $create_crop = static function (int $x, int $y) use ($crop_storage, $source_uri): void {
      $crop = $crop_storage->create([
        'type' => 'focal_point',
        'entity_type' => 'file',
        'uri' => $source_uri,
      ]);
      $crop->setPosition($x, $y);
      $crop->save();
    };
    $delete_crops = static function () use ($crop_storage, $source_uri): void {
      foreach ($crop_storage->loadByProperties(['uri' => $source_uri, 'type' => 'focal_point']) as $crop) {
        $crop->delete();
      }
    };

    // Bare source URI row, precise anchor path.
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $image_style->addImageEffect([
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);
    $image_style->save();
    $create_crop(80, 60);

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      'https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=50&h=50&a=55,35',
      $wrapper->getExternalUrl()
    );

    // Bare source URI row, compass path (k=c fallback would silently pass).
    $delete_crops();
    $style_by_width = ImageStyle::create(['name' => 'test2']);
    $style_by_width->save();
    $style_by_width->addImageEffect([
      'id' => 'focal_point_scale_and_crop',
      'data' => ['width' => 200, 'height' => 200, 'crop_type' => 'focal_point'],
    ]);
    $style_by_width->save();
    $create_crop(20, 20);

    $derivative_uri = $style_by_width->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      'https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=200&h=200&k=nw',
      $wrapper->getExternalUrl()
    );

    // Source URI with .png extension (current buildUriForCrop() form).
    $delete_crops();
    $image_style_ext = ImageStyle::create(['name' => 'test3']);
    $image_style_ext->save();
    $image_style_ext->addImageEffect([
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);
    $image_style_ext->save();

    $crop = $crop_storage->create([
      'type' => 'focal_point',
      'entity_type' => 'file',
      'uri' => $source_uri . '.png',
    ]);
    $crop->setPosition(150, 60);
    $crop->save();

    $derivative_uri = $image_style_ext->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      'https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=50&h=50&a=107,35',
      $wrapper->getExternalUrl()
    );
  }

  /**
   * Tests that a revision inherits existing crop entities.
   */
  public function testCropCreatedForNewRevision() {
    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $effect = [
      'id' => 'focal_point_crop',
      'data' => [
        'width' => 50,
        'height' => 50,
        'crop_type' => 'focal_point',
      ],
    ];
    $image_style->addImageEffect($effect);
    $image_style->save();

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $image_style_helper = $this->container->get('acquia_dam.image_style_support');
    $uri = $image_style_helper->buildUriForCrop(
      $media->get('acquia_dam_asset_id')->asset_id,
      $media->get('acquia_dam_asset_id')->version_id,
      'test',
    );
    $image_style_helper->saveCropEntity(
      80,
      60,
      $media,
      $image_style->id()
    );

    $crop_storage = $this->container->get('entity_type.manager')->getStorage('crop');
    self::assertEquals(
      1,
      $crop_storage->getQuery()
        ->accessCheck(FALSE)
        ->condition('uri', $uri)
        ->count()
        ->execute()
    );

    $this->container->get('cron')->run();

    $media = $this->reloadEntity($media);
    $updated_version_id = $media->get('acquia_dam_asset_id')->version_id;
    self::assertEquals('4f656c07-6a08-47b3-9403-16082d2fcda5', $updated_version_id);

    $new_version_uri = $image_style_helper->buildUriForCrop(
      $media->get('acquia_dam_asset_id')->asset_id,
      $media->get('acquia_dam_asset_id')->version_id,
      'test',
    );
    self::assertEquals(
      1,
      $crop_storage->getQuery()
        ->accessCheck(FALSE)
        ->condition('uri', $new_version_uri)
        ->count()
        ->execute()
    );
  }

  /**
   * Tests the media edit form is altered to include the Focal Point element.
   */
  public function testMediaEditForm(): void {
    $this->installModule('jquery_ui');
    // D9/D10 compatibility check for focal_point.
    $listing = new ExtensionDiscovery($this->root);
    $module_list = $listing->scan('module');
    if (isset($module_list['jquery_ui_draggable'])) {
      $this->installModule('jquery_ui_draggable');
    }

    // Requires date formats and media_library image style.
    $this->installConfig(['system', 'media_library']);

    $image_style = ImageStyle::create([
      'name' => 'test',
      'label' => 'Test image style',
    ]);
    $image_style->save();
    $effect = [
      'id' => 'focal_point_crop',
      'data' => [
        'width' => 50,
        'height' => 50,
        'crop_type' => 'focal_point',
      ],
    ];
    $image_style->addImageEffect($effect);
    $image_style->save();

    $media_type = $this->createImageMediaType();
    // Mirror the production display config. Saved twice: the first save of
    // a new display resets embed_style to "original" (presave hook).
    $display_repository = $this->container->get('entity_display.repository');
    $view_display = $display_repository->getViewDisplay('media', $media_type->id(), 'default');
    $view_display->setComponent('acquia_dam_asset_id', [
      'type' => 'acquia_dam_embed_code',
      'settings' => ['embed_style' => 'test'],
    ]);
    $view_display->save();
    $view_display = $display_repository->getViewDisplay('media', $media_type->id(), 'default');
    $view_display->setComponent('acquia_dam_asset_id', [
      'type' => 'acquia_dam_embed_code',
      'settings' => ['embed_style' => 'test'],
    ]);
    $view_display->save();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    assert($media instanceof MediaInterface);

    $image_style_helper = $this->container->get('acquia_dam.image_style_support');
    $image_style_helper->saveCropEntity(
      80,
      60,
      $media,
      $image_style->id()
    );

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $request = $this->getMockedRequest($media->toUrl('edit-form')->toString(), 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    $this->assertText('Test image style');

    $focal_point_elements = $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]');
    self::assertCount(1, $focal_point_elements);
    $focal_point_element = $focal_point_elements[0];
    self::assertEquals('80,60', $focal_point_element->attributes()->value[0]);
  }

  /**
   * Tests a crop box above the 2048px clamp scales down to fit the source.
   *
   * A 4000x3000 source is clamped to 2048x1536, so a 3000x3000 focal point crop
   * is converted into the rendition's coordinate space and scaled to fit
   * (square aspect preserved), rather than letterboxed. Widen pads a region
   * smaller than the requested canvas, so the emitted box is the region size.
   */
  public function testCropAboveClampScalesToFit(): void {
    $this->overrideAssetFixture('56ff14de-02cd-41b5-9a73-c917eab19abf', 'large');

    $image_style = ImageStyle::create(['name' => 'test']);
    $image_style->save();
    $effect = [
      'id' => 'focal_point_crop',
      'data' => [
        'width' => 3000,
        'height' => 3000,
        'crop_type' => 'focal_point',
      ],
    ];
    $this->mockCropEntity(80, 60);
    $image_style->addImageEffect($effect);
    $image_style->save();

    $derivative_uri = $image_style->buildUri('acquia-dam://56ff14de-02cd-41b5-9a73-c917eab19abf');
    $wrapper = $this->container->get('stream_wrapper_manager')->getViaUri($derivative_uri);
    self::assertEquals(
      'https://laser.widen.net/content/kcnabdscl5/web/Wheel%20Illustration.ai?crop=yes&w=1536&h=1536&a=0,0',
      $wrapper->getExternalUrl()
    );
  }

  /**
   * Tests downloadFile() wires the existing-file branch to the mirror.
   *
   * With a matching version the file is not re-downloaded, so the mirror must
   * run against the already-present managed image file and overwrite the
   * default crop with the embed focal point (true-space 800,600 on 4000x3000).
   */
  public function testDownloadFileMirrorsEmbedFocalPoint(): void {
    [$media, $file] = $this->createMirrorTestMedia(['16_9_crop' => [20, 20]], NULL);

    $helper = $this->container->get('acquia_dam.asset_file_helper');
    $source = $media->getSource();
    $this->assertInstanceOf(Asset::class, $source);
    $helper->downloadFile($media, $source, [
      'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      'external_id' => 'kcnabdscl5',
    ], '56ff14de-02cd-41b5-9a73-c917eab19abf');

    $this->assertSame(
      ['x' => 800, 'y' => 600],
      $this->getFileCrop($file)->position(),
      'downloadFile() must mirror the embed focal point onto the file crop'
    );
  }

  /**
   * Data provider for testFocalPointIntegration().
   *
   * @phpstan-return \Generator<string, []>
   */
  public static function focalPointDataProvider(): \Generator {
    yield 'crop_middle' => [
      80,
      60,
      '?crop=yes&w=50&h=50&a=55,35',
      50,
      50,
    ];
    yield 'crop_middle_different_size' => [
      80,
      60,
      '?crop=yes&w=70&h=30&a=45,45',
      70,
      30,
    ];
    yield 'crop_top_left' => [
      0,
      0,
      '?crop=yes&w=50&h=50&a=0,0',
      50,
      50,
    ];
    yield 'crop_top_right' => [
      157,
      0,
      '?crop=yes&w=50&h=50&a=107,0',
      50,
      50,
    ];
    yield 'crop_bottom_left' => [
      0,
      120,
      '?crop=yes&w=50&h=50&a=0,70',
      50,
      50,
    ];
    yield 'crop_scaled_to_fit' => [
      0,
      0,
      '?crop=yes&w=120&h=120&a=0,0',
      500,
      500,
    ];
  }

  /**
   * Creates a mock crop entity.
   *
   * @param int $x
   *   Crop height.
   * @param int $y
   *   Crop width.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function mockCropEntity(int $x, int $y): void {
    $values = [
      'type' => 'focal_point',
      'entity_type' => 'file',
      'uri' => 'acquia-dam://styles/test/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf',
    ];

    $crop = \Drupal::entityTypeManager()
      ->getStorage('crop')
      ->create($values);
    $crop->setPosition($x, $y);
    $crop->save();
  }

  /**
   * Creates a media entity with a local image file and optional embed crops.
   *
   * @param array $embed_crop_positions
   *   Associative array of style_name => [relative_x, relative_y].
   * @param int[]|null $file_crop_position
   *   Absolute [x, y] to move the file crop to, or NULL to leave it at the
   *   module's default (center) value created by focal_point on save.
   *
   * @return array{MediaInterface, FileInterface}
   *   The media entity and its managed image file.
   */
  private function createMirrorTestMedia(array $embed_crop_positions = [], ?array $file_crop_position = NULL): array {
    $this->drupalSetUpCurrentUser([], [], TRUE);
    $this->overrideAssetFixture('56ff14de-02cd-41b5-9a73-c917eab19abf', 'large');

    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Large image asset',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
        'external_id' => 'kcnabdscl5',
      ],
    ]);
    $media->save();
    $this->assertTrue(
      $media->hasField(ManagedImageField::MANAGED_IMAGE_FIELD_NAME),
      'Managed image field installed'
    );

    $file = File::create([
      'uri' => 'public://large-wheel.png',
      'filename' => 'large-wheel.png',
    ]);
    $file->save();

    $media->set(ManagedImageField::MANAGED_IMAGE_FIELD_NAME, [
      'target_id' => $file->id(),
      'width' => 4000,
      'height' => 3000,
      'alt' => 'test',
    ]);
    $media->save();

    // focal_point created the file crop at the configured default position on
    // save; optionally move it to a user-set position (gate closed).
    if ($file_crop_position !== NULL) {
      $file_crop = $this->getFileCrop($file);
      [$fx, $fy] = $file_crop_position;
      $file_crop->setPosition($fx, $fy);
      $file_crop->save();
    }

    // Embed crops are keyed to the media entity under an acquia-dam://styles/
    // URI and positioned in the embed side's 2048-clamped space.
    $crop_storage = \Drupal::entityTypeManager()->getStorage('crop');
    foreach ($embed_crop_positions as $style_name => $rel_pos) {
      [$rel_x, $rel_y] = $rel_pos;
      $uri = 'acquia-dam://styles/' . $style_name . '/acquia-dam/56ff14de-02cd-41b5-9a73-c917eab19abf/7b67948f-ee7e-405c-a0cd-344a24d8afb2.png';
      $position = $this->container->get('acquia_dam.image_style_support')
        ->relativeToAbsoluteEmbed($rel_x, $rel_y, 4000, 3000);
      $crop = $crop_storage->create([
        'type' => 'focal_point',
        'uri' => $uri,
        'entity_type' => 'media',
        'entity_id' => $media->id(),
      ]);
      $crop->setPosition((int) $position['x'], (int) $position['y']);
      $crop->save();
    }

    return [$media, $file];
  }

  /**
   * Loads the file crop for a managed image file.
   */
  private function getFileCrop(FileInterface $file): ?CropInterface {
    return \Drupal::entityTypeManager()
      ->getStorage('crop')
      ->getCrop($file->getFileUri(), 'focal_point');
  }

  /**
   * Invokes the protected mirror method on the asset file helper.
   */
  private function invokeMirror(MediaInterface $media): void {
    $helper = $this->container->get('acquia_dam.asset_file_helper');
    $method = new \ReflectionMethod($helper, 'mirrorEmbedFocalPointOntoSync');
    $method->setAccessible(TRUE);
    $method->invoke($helper, $media);
  }

  /**
   * Gate tests for mirroring embed crops onto the local file crop.
   *
   * Three cases share one shape: build media with embed crops and an
   * optional pre-existing file crop, invoke the mirror, then assert the
   * resulting file crop position.
   *
   * @param array $embeds
   *   Associative array of style_name => [relative_x, relative_y] for the
   *   embed crops to create.
   * @param int[]|null $existing
   *   Absolute [x, y] to set the file crop to before mirroring, or NULL to
   *   leave it at the focal_point default.
   * @param array $before
   *   The expected absolute [x, y] file crop position before mirroring. This
   *   pins the fixture so a change in the focal_point default cannot make a
   *   negative case pass for the wrong reason.
   * @param array $expected
   *   The expected absolute [x, y] file crop position after mirroring.
   * @param string $message
   *   Assertion message describing why this position is the correct one.
   *
   * @dataProvider mirrorCropScenarios
   */
  #[DataProvider('mirrorCropScenarios')]
  public function testMirrorGate(
    array $embeds,
    ?array $existing,
    array $before,
    array $expected,
    string $message,
  ): void {
    [$media, $file] = $this->createMirrorTestMedia($embeds, $existing);

    $file_crop = $this->getFileCrop($file);
    $this->assertNotNull($file_crop, 'focal_point created a file crop on save');
    $this->assertSame($before, $file_crop->position(), 'File crop starts at the expected position');

    $this->invokeMirror($media);

    $this->assertSame($expected, $this->getFileCrop($file)->position(), $message);
  }

  /**
   * Test data for the embed-crop mirror gate.
   *
   * The negative-control reasoning lives here because it is what makes these
   * cases meaningful:
   *   - 'gate open': the gate opens when the file crop still sits at the
   *     focal_point default. Relative 20,20 on a 4000x3000 asset maps to
   *     true-space (800, 600); the 2048-clamped embed space would instead
   *     yield (410, 307), so this case fails if the crop math regresses.
   *   - 'gate closed': 1200,900 (30%,30%) is deliberately NOT the position
   *     the mirror would write (800, 600), so removing the gate makes this
   *     case fail.
   *   - 'embed disagreement': two styles at different positions have no
   *     single focal point to mirror, so the default must be preserved.
   */
  public static function mirrorCropScenarios(): array {
    return [
      'gate open: file crop at default, mirror applies at true-space coords' => [
        ['16_9_crop' => [20, 20]],
        NULL,
        // focal_point created the file crop in true space:
        // "50,50" of 4000x3000.
        ['x' => 2000, 'y' => 1500],
        ['x' => 800, 'y' => 600],
        'File crop should be written in true (unclamped) space',
      ],
      'gate closed: user-set file crop is preserved' => [
        ['16_9_crop' => [20, 20]],
        [1200, 900],
        ['x' => 1200, 'y' => 900],
        ['x' => 1200, 'y' => 900],
        'Mirror must not overwrite a user-set file crop',
      ],
      'gate closed: embed styles disagree, default is preserved' => [
        [
          'style_a' => [20, 20],
          'style_b' => [40, 40],
        ],
        NULL,
        ['x' => 2000, 'y' => 1500],
        ['x' => 2000, 'y' => 1500],
        'Mirror must skip when embed styles have different focal points',
      ],
    ];
  }

}
