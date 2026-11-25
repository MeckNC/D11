<?php

namespace Drupal\Tests\depcalc\Kernel\EventSubscriber\DependencyCollector;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\filter\FilterFormatRepositoryInterface;
use Drupal\depcalc\DependencyStack;
use Drupal\depcalc\DependentEntityWrapper;
use Drupal\media\Entity\Media;
use Drupal\Tests\media\Kernel\MediaEmbedFilterTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;

/**
 * Test validates for Drupal media dependency.
 *
 * @requires module media
 *
 * @group depcalc
 *
 * @package Drupal\Tests\depcalc\Kernel\EventSubscriber\DependencyCollector
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
class DrupalMediaEmbedCollectorTest extends MediaEmbedFilterTestBase {

  use NodeCreationTrait, ContentTypeCreationTrait;

  /**
   * The UUID to use for the embedded entity.
   *
   * @var string
   */
  const EMBEDDED_ENTITY_UUID_2 = 'f3548e06-eb82-4c04-8499-3eb886da8f34';

  /**
   * Calculates all the dependencies of a given entity.
   *
   * @var \Drupal\depcalc\DependencyCalculator
   */
  private $calculator;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'node',
    'system',
    'field',
    'filter',
    'text',
    'user',
    'depcalc',
    'media',
    'path_alias',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('node');
    $this->installConfig('node');
    $this->installSchema('node', 'node_access');

    $this->createContentType(
          [
            'type' => 'page',
          ]
      );
    Media::create(
          [
            'uuid' => static::EMBEDDED_ENTITY_UUID_2,
            'bundle' => 'image',
            'name' => 'Another media',
          ]
      )->save();

    $this->calculator = \Drupal::service('entity.dependency.calculator');
  }

  /**
   * Test dependency calculation.
   *
   * Checks the node's dependencies contains embedded media entities.
   *
   * @param array $embed_attributes
   *   Attributes to add for the embedded media entity.
   * @param bool $valid_media_entity
   *   Whether the embedded media entity is valid or not.
   *
   * @dataProvider providerTestExtractEmbeddedMediaEntities
   */
  #[DataProvider('providerTestExtractEmbeddedMediaEntities')]
  public function testExtractEmbeddedMediaEntities(array $embed_attributes, bool $valid_media_entity): void {
    $embed_code = '';
    foreach ($embed_attributes as $embed_attribute) {
      $embed_code .= $this->createEmbedCode($embed_attribute);
    }

    // filter_default_format() is deprecated in drupal:11.4.0.
    if ($this->container->has(FilterFormatRepositoryInterface::class)) {
      $format = $this->container->get(FilterFormatRepositoryInterface::class)->getDefaultFormat()->id();
    }
    else {
      $format = filter_default_format();
    }

    $node = $this->createNode([
      'body' => [
        [
          'value' => $embed_code,
          'format' => $format,
        ],
      ],
    ]);

    try {
      $wrapper = new DependentEntityWrapper($node);
    }
    catch (\Exception $exception) {
      $this->markTestIncomplete($exception->getMessage());
    }

    $dependencies = $this->calculator->calculateDependencies($wrapper, new DependencyStack());

    foreach ($embed_attributes as $embed_attribute) {
      $valid_media_entity ?
        $this->assertArrayHasKey($embed_attribute['data-entity-uuid'], $dependencies) :
        $this->assertArrayNotHasKey($embed_attribute['data-entity-uuid'], $dependencies);
    }

  }

  /**
   * Data provider for testExtractEmbeddedMediaEntities().
   */
  public static function providerTestExtractEmbeddedMediaEntities() {
    return [
      'embed_media' => [
        [
          [
            'data-entity-type' => 'media',
            'data-entity-uuid' => static::EMBEDDED_ENTITY_UUID,
          ],
        ],
        TRUE,
      ],
      'embed_multiple_media' => [
        [
          [
            'data-entity-type' => 'media',
            'data-entity-uuid' => static::EMBEDDED_ENTITY_UUID,
          ],
          [
            'data-entity-type' => 'media',
            'data-entity-uuid' => static::EMBEDDED_ENTITY_UUID_2,
          ],
        ],
        TRUE,
      ],
      'embed_non_existing_media' => [
        [
          [
            'data-entity-type' => 'media',
            'data-entity-uuid' => '00000000-0000-0000-0000-000000000000',
          ],
        ],
        FALSE,
      ],
    ];
  }

}
