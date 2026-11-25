<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MediaTypeFieldOptions service.
 *
 * @group acquia_dam_kernel
 *
 * @coversDefaultClass \Drupal\acquia_dam\Service\MediaTypeFieldOptions
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class MediaTypeFieldOptionsTest extends AcquiaDamKernelTestBase {

  /**
   * The media type field options service.
   *
   * @var \Drupal\acquia_dam\Service\MediaTypeFieldOptions
   */
  protected $fieldOptions;

  /**
   * The media type ID.
   *
   * @var string
   */
  protected string $mediaTypeId;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);

    $media_type = $this->createImageMediaType();
    $this->mediaTypeId = $media_type->id();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_keywords',
      'type' => 'string',
    ]);
    $field_storage->save();
    $field_config = FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => $this->mediaTypeId,
      'field_name' => 'field_keywords',
      'label' => 'Keywords',
    ]);
    $field_config->save();

    $this->fieldOptions = $this->container->get('acquia_dam.media_type_field_options');
  }

  /**
   * Tests that base fields and the media label are excluded by default.
   *
   * @covers ::getEligibleFields
   */
  public function testExcludesBaseFieldsByDefault(): void {
    $fields = $this->fieldOptions->getEligibleFields($this->mediaTypeId);

    $this->assertArrayNotHasKey('id', $fields);
    $this->assertArrayNotHasKey('uuid', $fields);
    $this->assertArrayNotHasKey('thumbnail', $fields);
    $this->assertArrayNotHasKey('status', $fields);
    $this->assertArrayNotHasKey('name', $fields);
    $this->assertArrayHasKey('field_keywords', $fields);
  }

  /**
   * Tests that the media label is included when requested.
   *
   * @covers ::getEligibleFields
   */
  public function testIncludesNameWhenRequested(): void {
    $fields = $this->fieldOptions->getEligibleFields($this->mediaTypeId, TRUE);

    $this->assertArrayHasKey('name', $fields);
    $this->assertArrayHasKey('field_keywords', $fields);
  }

}
