<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the form display widget sync for crop-enabled media types.
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
class CropFormDisplaySyncTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'views_remote_data',
    'token',
    'acquia_dam',
    'acquia_dam_test',
    'datetime',
    'crop',
    'focal_point',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests saving with the managed image field as crop target sets the widget.
   */
  public function testWidgetAppliedOnPresave(): void {
    $media_type = $this->createDownloadableImageMediaType();
    $this->ensureDefaultFormDisplay($media_type);
    $this->assertWidgetIs($media_type, NULL);

    $media_type->setThirdPartySetting('crop', 'image_field', ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
    $media_type->save();

    $this->assertWidgetIs($media_type, ManagedImageField::FOCAL_POINT_WIDGET_ID);
  }

  /**
   * Tests other crop targets and unrelated saves leave the widget untouched.
   */
  public function testWidgetUntouchedForOtherTargets(): void {
    $media_type = $this->createDownloadableImageMediaType();
    $this->ensureDefaultFormDisplay($media_type);

    $media_type->setThirdPartySetting('crop', 'image_field', 'some_other_field');
    $media_type->save();
    $this->assertWidgetIs($media_type, NULL);

    $media_type->unsetThirdPartySetting('crop', 'image_field');
    $media_type->save();
    $this->assertWidgetIs($media_type, NULL);
  }

  /**
   * Tests existing widget settings are preserved when swapping widgets.
   */
  public function testExistingSettingsPreserved(): void {
    $media_type = $this->createDownloadableImageMediaType();
    $this->ensureDefaultFormDisplay($media_type);
    $display = EntityFormDisplay::load("media.{$media_type->id()}.default");
    self::assertInstanceOf(EntityFormDisplay::class, $display);
    $display->setComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME, [
      'type' => 'image_image',
      'settings' => ['preview_image_style' => 'thumbnail'],
    ]);
    $display->save();

    $media_type->setThirdPartySetting('crop', 'image_field', ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
    $media_type->save();

    $display = EntityFormDisplay::load("media.{$media_type->id()}.default");
    self::assertInstanceOf(EntityFormDisplay::class, $display);
    $component = $display->getComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
    self::assertSame(ManagedImageField::FOCAL_POINT_WIDGET_ID, $component['type']);
    self::assertSame('thumbnail', $component['settings']['preview_image_style']);
  }

  /**
   * Creates an image media type with asset downloads enabled.
   *
   * @return \Drupal\media\Entity\MediaType
   *   The media type.
   */
  private function createDownloadableImageMediaType(): MediaType {
    $media_type = $this->createImageMediaType();
    $source = $media_type->getSource();
    $configuration = $source->getConfiguration();
    $configuration['download_assets'] = TRUE;
    $source->setConfiguration($configuration);
    $media_type->save();
    return $media_type;
  }

  /**
   * Asserts the default form display uses the expected widget.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   * @param string|null $expected_widget
   *   The expected widget plugin id, or NULL when no widget is expected.
   */
  private function assertWidgetIs(MediaTypeInterface $media_type, ?string $expected_widget): void {
    $display = EntityFormDisplay::load("media.{$media_type->id()}.default");
    self::assertInstanceOf(EntityFormDisplay::class, $display);
    $component = $display->getComponent(ManagedImageField::MANAGED_IMAGE_FIELD_NAME);
    self::assertSame($expected_widget, $component['type'] ?? NULL);
  }

  /**
   * Creates the default form display for the bundle if it does not exist.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   */
  private function ensureDefaultFormDisplay(MediaTypeInterface $media_type): void {
    if (EntityFormDisplay::load("media.{$media_type->id()}.default") === NULL) {
      EntityFormDisplay::create([
        'targetEntityType' => 'media',
        'bundle' => $media_type->id(),
        'mode' => 'default',
        'status' => TRUE,
      ])->save();
    }
  }

}
