<?php

declare(strict_types=1);

namespace Drupal\Tests\views_remote_data\Kernel\Plugin\views\field;

use Drupal\Tests\views_remote_data\Kernel\Plugin\views\ViewsPluginTestBase;
use Drupal\views\Plugin\views\display\Embed;
use Drupal\views\ResultRow;
use Drupal\views_remote_data\Plugin\views\field\PropertyField;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the property field plugin.
 *
 * @group views_remote_data
 */
#[Group('views_remote_data')]
#[RunTestsInSeparateProcesses]
final class PropertyFieldTest extends ViewsPluginTestBase {

  /**
   * Tests the plugin.
   */
  public function testPlugin(): void {
    $view = $this->createViewExecutable();

    $instance = $this->container
      ->get('plugin.manager.views.field')
      ->createInstance('views_remote_data_property');
    self::assertInstanceOf(PropertyField::class, $instance);

    $result = new ResultRow([
      'name' => 'foobar',
      'baz' => [
        'raz' => 'matazz',
      ],
    ]);

    $options = [
      'property_path' => 'name',
    ];
    $instance->init($view, $this->prophesize(Embed::class)->reveal(), $options);
    self::assertEquals('foobar', $instance->getValue($result));

    $options = [
      'property_path' => 'baz.raz',
    ];
    $instance->init($view, $this->prophesize(Embed::class)->reveal(), $options);
    self::assertEquals('matazz', $instance->getValue($result));

    $options = [
      'property_path' => 'name.raz',
    ];
    $instance->init($view, $this->prophesize(Embed::class)->reveal(), $options);
    self::assertNull($instance->getValue($result));

    $options = [
      'property_path' => 'baz.0.raz',
    ];
    $instance->init($view, $this->prophesize(Embed::class)->reveal(), $options);
    self::assertNull($instance->getValue($result));
  }

  /**
   * Tests property paths through nested generic objects.
   *
   * Remote data decoded with json_decode() is made of stdClass objects at
   * every level, not only the top one.
   */
  public function testNestedObjects(): void {
    $view = $this->createViewExecutable();

    $instance = $this->container
      ->get('plugin.manager.views.field')
      ->createInstance('views_remote_data_property');
    self::assertInstanceOf(PropertyField::class, $instance);

    $result = new ResultRow((array) json_decode('{
      "metadata": {
        "fields": {"altText": "A red barn", "tags": ["barn", "farm"]},
        "renditions": [{"url": "https://example.com/small.jpg"}]
      }
    }', FALSE, 512, JSON_THROW_ON_ERROR));

    $expectations = [
      'metadata.fields.altText' => 'A red barn',
      'metadata.fields.tags' => ['barn', 'farm'],
      'metadata.fields.tags.1' => 'farm',
      'metadata.renditions.0.url' => 'https://example.com/small.jpg',
      'metadata.fields.missing' => NULL,
      'metadata.fields.altText.nope' => NULL,
    ];
    foreach ($expectations as $property_path => $expected) {
      $options = ['property_path' => $property_path];
      $instance->init($view, $this->prophesize(Embed::class)->reveal(), $options);
      self::assertSame($expected, $instance->getValue($result), $property_path);
    }
  }

}
