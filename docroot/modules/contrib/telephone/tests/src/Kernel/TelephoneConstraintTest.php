<?php

declare(strict_types=1);

namespace Drupal\Tests\telephone\Kernel;

use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\field\Kernel\FieldKernelTestBase;
use libphonenumber\PhoneNumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Telephone constraint (format + country allowlist).
 *
 * The E.164 storage-integrity check is covered by TelephoneItemTest.
 */
#[Group('telephone')]
#[RunTestsInSeparateProcesses]
class TelephoneConstraintTest extends FieldKernelTestBase {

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
        // Turn off the E.164 constraint so this suite exercises only the
        // format/country logic.
        'validate_phone_number' => FALSE,
        'format' => PhoneNumberFormat::NATIONAL->value,
        'country' => ['CA'],
        'default_country' => 'CA',
      ],
    ])->save();
  }

  /**
   * Numbers pass or fail based on format + country allowlist.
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
      'valid Canadian national number' => ['2507638884', 0],
      'invalid national number' => ['999999', 1],
      'US number rejected by CA allowlist' => ['+12025550100', 1],
      'empty value skipped' => ['', 0],
    ];
  }

  /**
   * A valid number passes constraint + save path together.
   *
   * Mirrors telephone_validation's TelephoneItemTest::testTestItem() —
   * plain ::validate() would miss constraint failures that only fire in
   * the entity-save flow.
   */
  public function testValidNumberSaves(): void {
    $entity = EntityTest::create([
      'name' => $this->randomMachineName(),
      'field_phone' => ['value' => '2507638884'],
    ]);
    $this->entityValidateAndSave($entity);
    $this->assertNotNull($entity->id());
  }

  /**
   * The violation message includes the offending value.
   */
  public function testInvalidNumberMessage(): void {
    $entity = EntityTest::create([
      'name' => $this->randomMachineName(),
      'field_phone' => ['value' => '999999'],
    ]);
    $violations = $entity->get('field_phone')->validate();
    $this->assertCount(1, $violations);
    $this->assertEquals(
      'The phone number <em class="placeholder">999999</em> is not a valid phone number.',
      (string) $violations[0]->getMessage(),
    );
  }

  /**
   * With no allowlist and default format the constraint is skipped.
   */
  public function testConstraintSkippedForDefaults(): void {
    $field = FieldConfig::loadByName('entity_test', 'entity_test', 'field_phone');
    $field->setSetting('format', PhoneNumberFormat::E164->value);
    $field->setSetting('country', []);
    $field->save();

    // Bogus input; without either E164 (disabled) or Telephone (skipped),
    // nothing on the field enforces phone validity.
    $entity = EntityTest::create([
      'field_phone' => ['value' => 'not-a-phone'],
    ]);
    $this->assertCount(0, $entity->get('field_phone')->validate());
  }

}
