<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam\Kernel;

use Drupal\image\Entity\ImageStyle;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The phone image style update.
 *
 * @group meck_dam
 */
#[Group('meck_dam')]
#[RunTestsInSeparateProcesses]
class PhoneImageStylesTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file', 'image'];

  /**
   * Old sizes change; a size changed on the site stays; twice is harmless.
   */
  public function testUpdate(): void {
    require_once __DIR__ . '/../../../meck_dam.post_update.php';
    foreach (['376x500' => [1000, 400], 'mobile_banner' => [400, 600]] as $name => [$width, $height]) {
      $style = ImageStyle::create(['name' => $name, 'label' => $name]);
      $style->addImageEffect(['id' => 'image_convert', 'weight' => -9, 'data' => ['extension' => 'webp']]);
      $style->addImageEffect([
        'id' => 'image_scale_and_crop',
        'weight' => -10,
        'data' => ['width' => $width, 'height' => $height],
      ]);
      $style->save();
    }
    $size = static function (string $name): array {
      $dimensions = ['width' => 3000, 'height' => 2000];
      ImageStyle::load($name)->transformDimensions($dimensions, 'public://x.jpg');
      return array_values($dimensions);
    };
    $this->assertStringContainsString('376x500', meck_dam_post_update_phone_image_styles());
    $this->assertSame([752, 1000], $size('376x500'));
    $this->assertSame([400, 600], $size('mobile_banner'));
    $this->assertSame('No phone image styles to update.', meck_dam_post_update_phone_image_styles());
  }

}
