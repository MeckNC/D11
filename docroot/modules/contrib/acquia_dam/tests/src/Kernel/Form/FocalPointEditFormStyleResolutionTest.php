<?php

namespace Drupal\Tests\acquia_dam\Kernel\Form;

use Drupal\Core\Extension\ExtensionDiscovery;
use Drupal\crop\Entity\CropType;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\Entity\Media;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Pins the focal point style resolution matrix on the media edit form.
 *
 * Case A: active embed style has a focal point effect - only that style is
 * exposed. Case B: active embed style resolves but has no focal point effect
 * (e.g. a plain scale-and-crop delivery) - the historic multi-style fallback
 * still exposes every allowed focal style. Case C: no active style resolves
 * (shipped default display uses the "original" sentinel) - same fallback.
 *
 * @requires module focal_point
 * @requires module crop
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
class FocalPointEditFormStyleResolutionTest extends AcquiaDamKernelTestBase {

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
    $this->installModule('jquery_ui');
    // D9/D10 compatibility check for focal_point.
    $listing = new ExtensionDiscovery($this->root);
    $module_list = $listing->scan('module');
    if (isset($module_list['jquery_ui_draggable'])) {
      $this->installModule('jquery_ui_draggable');
    }
    // Requires date formats and media_library image style.
    $this->installConfig(['system', 'media_library']);
  }

  /**
   * Creates an image style with the given effects.
   *
   * @param string $name
   *   Style machine name.
   * @param string $label
   *   Style label.
   * @param array $effect
   *   Effect plugin configuration.
   *
   * @return \Drupal\image\Entity\ImageStyle
   *   The saved image style.
   */
  private function createStyle(string $name, string $label, array $effect): ImageStyle {
    $style = ImageStyle::create(['name' => $name, 'label' => $label]);
    $style->save();
    $style->addImageEffect($effect);
    $style->save();
    return $style;
  }

  /**
   * Points the default view display's embed formatter at a style.
   *
   * Mirrors production config handling: the first save of a new display is
   * reset to "original" by a presave hook, so the component is written twice.
   *
   * @param string $media_type_id
   *   Media type id.
   * @param string $embed_style
   *   Embed style id to configure.
   */
  private function setDisplayEmbedStyle(string $media_type_id, string $embed_style): void {
    $display_repository = $this->container->get('entity_display.repository');
    for ($i = 0; $i < 2; $i++) {
      $view_display = $display_repository->getViewDisplay('media', $media_type_id, 'default');
      $view_display->setComponent('acquia_dam_asset_id', [
        'type' => 'acquia_dam_embed_code',
        'settings' => ['embed_style' => $embed_style],
      ]);
      $view_display->save();
    }
  }

  /**
   * Creates DAM image media and seeds a crop at 80,60 for a style.
   *
   * @param string $bundle
   *   Media type id.
   * @param string $style_id
   *   Style id used both for seeding and rendering.
   * @param \Drupal\acquia_dam\ImageStyleHelper $helper
   *   The image style helper.
   *
   * @return \Drupal\media\MediaInterface
   *   The media entity.
   */
  private function createMediaWithCrop(string $bundle, string $style_id, $helper): Media {
    $media = Media::create([
      'bundle' => $bundle,
      'name' => 'Wheel Illustration.ai',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
        'version_id' => '7b67948f-ee7e-405c-a0cd-344a24d8afb2',
      ],
    ]);
    $media->save();
    $helper->saveCropEntity(80, 60, $media, $style_id);
    return $media;
  }

  /**
   * Case A: active style with focal effect shows only that style.
   */
  public function testActiveFocalStyleShowsSingleWidget(): void {
    $this->createStyle('test', 'Test image style', [
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);
    $this->createStyle('other', 'Other focal style', [
      'id' => 'focal_point_crop',
      'data' => ['width' => 100, 'height' => 100, 'crop_type' => 'focal_point'],
    ]);

    $helper = $this->container->get('acquia_dam.image_style_support');
    $media_type = $this->createImageMediaType();
    $this->setDisplayEmbedStyle($media_type->id(), 'test');
    $media = $this->createMediaWithCrop($media_type->id(), 'other', $helper);

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $request = $this->getMockedRequest($media->toUrl('edit-form')->toString(), 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    // Only the active style is exposed. The seeded "other" crop must NOT be
    // adopted or rendered, and the active style has no crop yet, so it shows
    // the default center position.
    self::assertCount(
      1,
      $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')
    );
    self::assertCount(
      0,
      $this->cssSelect('[data-drupal-selector="edit-focal-points-other-focal-point"]')
    );
    $element = $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')[0];
    self::assertEquals('50,50', $element->attributes()->value[0]);
  }

  /**
   * Case B: resolved but non-focal active style still falls back.
   */
  public function testNonFocalActiveStyleFallsBackToAllFocalStyles(): void {
    $this->createStyle('test', 'Test image style', [
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);
    // Active delivery style without any focal point effect.
    $this->createStyle('plain', 'Plain delivery', [
      'id' => 'image_scale_and_crop',
      'data' => ['width' => 200, 'height' => 200],
    ]);

    $helper = $this->container->get('acquia_dam.image_style_support');
    $media_type = $this->createImageMediaType();
    $this->setDisplayEmbedStyle($media_type->id(), 'plain');
    $media = $this->createMediaWithCrop($media_type->id(), 'test', $helper);

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $request = $this->getMockedRequest($media->toUrl('edit-form')->toString(), 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    // The active style resolves ("plain") but carries no focal point effect;
    // the multi-style fallback must still expose the focal style.
    self::assertCount(
      1,
      $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')
    );
    $element = $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')[0];
    self::assertEquals('80,60', $element->attributes()->value[0]);
  }

  /**
   * A foreign-bundle crop cannot shadow the legitimate focal crop.
   *
   * Both crops share the exposed style's URI segment; the focal-bundle crop
   * must win regardless of load order, and the foreign crop stays intact.
   */
  public function testForeignBundleCropIsNotAdopted(): void {
    $this->createStyle('test', 'Test image style', [
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);

    $helper = $this->container->get('acquia_dam.image_style_support');
    $media_type = $this->createImageMediaType();
    $this->setDisplayEmbedStyle($media_type->id(), 'test');
    // Legitimate focal crop at 80,60 for the exposed style.
    $media = $this->createMediaWithCrop($media_type->id(), 'test', $helper);

    // A crop of a DIFFERENT crop type whose URI segment points at the same
    // exposed style. Bundle-aware mapping must prefer the focal crop above.
    CropType::create(['id' => 'free', 'label' => 'Free'])->save();
    $storage = $this->container->get('entity_type.manager')->getStorage('crop');
    $foreign = $storage->create([
      'type' => 'free',
      'uri' => $helper->buildUriForCrop(
        (string) $media->get('acquia_dam_asset_id')->asset_id,
        (string) $media->get('acquia_dam_asset_id')->version_id,
        'test'
      ),
      'entity_type' => 'media',
      'entity_id' => $media->id(),
    ]);
    $foreign->position(['x' => 123, 'y' => 456]);
    $foreign->save();

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $request = $this->getMockedRequest($media->toUrl('edit-form')->toString(), 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    // The legitimate focal position is kept; foreign coordinates never leak
    // in, and the foreign crop entity survives untouched.
    $element = $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')[0];
    self::assertEquals('80,60', $element->attributes()->value[0]);
    self::assertSame(1, (int) $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', 'free')
      ->count()
      ->execute());
  }

  /**
   * Case C: unresolvable active style falls back to all focal styles.
   */
  public function testUnresolvedActiveStyleFallsBackToAllFocalStyles(): void {
    $this->createStyle('test', 'Test image style', [
      'id' => 'focal_point_crop',
      'data' => ['width' => 50, 'height' => 50, 'crop_type' => 'focal_point'],
    ]);

    $helper = $this->container->get('acquia_dam.image_style_support');
    $media_type = $this->createImageMediaType();
    // Shipped default display keeps the "original" sentinel; nothing resolves.
    $media = $this->createMediaWithCrop($media_type->id(), 'test', $helper);

    $this->drupalSetUpCurrentUser([], [], TRUE);
    $request = $this->getMockedRequest($media->toUrl('edit-form')->toString(), 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());

    $this->assertText('Test image style');
    self::assertCount(
      1,
      $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')
    );
    $element = $this->cssSelect('[data-drupal-selector="edit-focal-points-test-focal-point"]')[0];
    self::assertEquals('80,60', $element->attributes()->value[0]);
  }

}
