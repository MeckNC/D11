<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\ManagedImageField;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the ManagedImageField bundle field definition settings.
 *
 * Verifies that the alt_field and alt_field_required settings are
 * properly configured for the managed image field.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class ManagedImageFieldTest extends AcquiaDamKernelTestBase {

  /**
   * Tests that alt_field is enabled on the managed image field.
   */
  public function testAltFieldSettingIsTrue(): void {
    $media_type = $this->createImageMediaType();
    $field_definitions = $this->container->get('entity_field.manager')->getFieldDefinitions('media', $media_type->id());
    $field_definition = $field_definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME];

    self::assertTrue($field_definition->getSetting('alt_field'));
  }

  /**
   * Tests that alt_field_required is disabled on the managed image field.
   */
  public function testAltFieldRequiredSettingIsFalse(): void {
    $media_type = $this->createImageMediaType();
    $field_definitions = $this->container->get('entity_field.manager')->getFieldDefinitions('media', $media_type->id());
    $field_definition = $field_definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME];

    self::assertFalse($field_definition->getSetting('alt_field_required'));
  }

  /**
   * Tests that the managed image field has the correct provider.
   */
  public function testManagedImageFieldProvider(): void {
    $media_type = $this->createImageMediaType();
    $field_definitions = $this->container->get('entity_field.manager')->getFieldDefinitions('media', $media_type->id());
    $field_definition = $field_definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME];

    self::assertSame('acquia_dam', $field_definition->getProvider());
  }

  /**
   * Tests that the managed image field has a file extensions setting.
   */
  public function testManagedImageFieldFileExtensionsSetting(): void {
    $media_type = $this->createImageMediaType();
    $field_definitions = $this->container->get('entity_field.manager')->getFieldDefinitions('media', $media_type->id());
    $field_definition = $field_definitions[ManagedImageField::MANAGED_IMAGE_FIELD_NAME];

    self::assertNotNull($field_definition->getSetting('file_extensions'));
  }

}
