<?php

declare(strict_types=1);

namespace Drupal\Tests\telephone\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\field\Kernel\FieldKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the TelephoneE164 constraint (storage-integrity check).
 *
 * The format/country policy layer is covered by TelephoneConstraintTest;
 * general field CRUD and preSave normalization live in TelephoneItemTest.
 */
#[Group('telephone')]
#[RunTestsInSeparateProcesses]
class TelephoneE164ConstraintTest extends FieldKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['telephone'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    FieldStorageConfig::create([
      'field_name' => 'field_phone',
      'entity_type' => 'entity_test',
      'type' => 'telephone',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'entity_test',
      'field_name' => 'field_phone',
      'bundle' => 'entity_test',
      'settings' => [
        // Enable E164 validation; leave the format/country policy at defaults
        // so the Telephone constraint stays out of this suite.
        'validate_phone_number' => TRUE,
        'default_country' => 'US',
      ],
    ])->save();
  }

  /**
   * Numbers pass or fail based on whether they normalize to E.164.
   */
  #[DataProvider('providerValidation')]
  public function testValidation(string $input, int $expected_violations): void {
    $entity = EntityTest::create([
      'field_phone' => ['value' => $input],
    ]);
    $violations = $entity->get('field_phone')->validate();
    $this->assertCount($expected_violations, $violations);
  }

  /**
   * Data provider for testValidation().
   */
  public static function providerValidation(): array {
    return [
      'invalid phone number fails validation' => ['not-a-number', 1],
      'empty value is allowed' => ['', 0],
    ];
  }

  /**
   * Disabling validation removes the constraint entirely.
   */
  public function testConstraintSkippedWhenDisabled(): void {
    $field = FieldConfig::loadByName('entity_test', 'entity_test', 'field_phone');
    $field->setSetting('validate_phone_number', FALSE);
    $field->save();

    $entity = EntityTest::create([
      'field_phone' => ['value' => 'not-a-number'],
    ]);
    $this->assertCount(0, $entity->get('field_phone')->validate());
  }

}
