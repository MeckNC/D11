<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\canvas\PropExpressions\StructuredData\StructuredDataPropExpression;
use Drupal\canvas\PropShape\StorablePropShape;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\canvas\Kernel\MediaLibraryHookStoragePropAlterTest;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Yaml\Yaml;

/**
 * @covers \Drupal\acquia_dam\Hook\CanvasHooks::acquiaDamStoragePropShapeAlter
 * @covers \acquia_dam_module_implements_alter()
 *
 * @requires module canvas
 *
 * @group acquia_dam_canvas
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_canvas')]
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AcquiaDamHookStoragePropShapeAlterTest extends MediaLibraryHookStoragePropAlterTest {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
    'canvas',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Set test DAM domain to use middleware.
    $this->config('acquia_dam.settings')
      ->set('domain', 'test.widencollective.com')
      ->save();

    $module_path = $this->container->get('extension.list.module')->getPath('acquia_dam');
    MediaType::create(
      Yaml::parseFile($module_path . '/config/install/media.type.acquia_dam_image_asset.yml')
    )->save();
  }

  /**
   * The expected storable prop shapes for the test.
   *
   * @return \Drupal\canvas\PropShape\StorablePropShape[]
   *   The storable prop shape.
   */
  public static function getExpectedStorablePropShapes(): array {
    $storable_prop_shapes = parent::getExpectedStorablePropShapes();
    $image_shapes = array_intersect_key(
      $storable_prop_shapes,
      array_flip([
        'type=object&$ref=json-schema-definitions://canvas.module/image',
        'type=array&items[$ref]=json-schema-definitions://canvas.module/image&items[type]=object&minItems=1',
        'type=array&items[$ref]=json-schema-definitions://canvas.module/image&items[type]=object&maxItems=2',
      ]),
    );
    foreach ($image_shapes as $k => $image_shape) {
      $storable_prop_shapes[$k] = new StorablePropShape(
        shape: $image_shape->shape,
        // @phpstan-ignore-next-line
        fieldTypeProp: StructuredDataPropExpression::fromString(representation: "ℹ︎entity_reference␟entity␜[␜entity:media:acquia_dam_image_asset␝acquia_dam_image_item␞␟{src↠src_with_alternate_widths,alt↠alt,width↠width,height↠height}][␜entity:media:baby_photos␝field_media_image␞␟{src↠src_with_alternate_widths,alt↠alt,width↠width,height↠height}][␜entity:media:vacation_photos␝field_media_image_1␞␟{src↠src_with_alternate_widths,alt↠alt,width↠width,height↠height}]"),
        fieldWidget: 'media_library_widget',
        cardinality: $image_shape->cardinality,
        fieldStorageSettings: [
          'target_type' => 'media',
        ],
        fieldInstanceSettings: [
          'handler' => 'default:media',
          'handler_settings' => [
            'target_bundles' => [
              'acquia_dam_image_asset' => 'acquia_dam_image_asset',
              'baby_photos' => 'baby_photos',
              'vacation_photos' => 'vacation_photos',
            ],
          ],
        ],
      );
    }

    return $storable_prop_shapes;
  }

}
