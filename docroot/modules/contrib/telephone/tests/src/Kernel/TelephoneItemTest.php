<?php

declare(strict_types=1);

namespace Drupal\Tests\telephone\Kernel;

use Drupal\Core\Field\FieldItemInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\Tests\field\Kernel\FieldKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the new entity API for the telephone field type.
 */
#[Group('telephone')]
#[RunTestsInSeparateProcesses]
class TelephoneItemTest extends FieldKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['telephone'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Telephone field with E.164 validation + US default country.
    FieldStorageConfig::create([
      'field_name' => 'field_phone',
      'entity_type' => 'entity_test',
      'type' => 'telephone',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'entity_test',
      'field_name' => 'field_phone',
      'bundle' => 'entity_test',
      'default_value' => [0 => ['value' => '+12025550100']],
      'settings' => [
        'default_country' => 'US',
        'validate_phone_number' => TRUE,
      ],
    ])->save();
  }

  /**
   * Tests using entity fields of the telephone field type.
   */
  public function testTestItem(): void {
    // Verify entity creation.
    $entity = EntityTest::create();
    $value = '+0123456789';
    $entity->field_phone = $value;
    $entity->name->value = $this->randomMachineName();
    $entity->save();

    // Verify entity has been created properly.
    $id = $entity->id();
    $entity = EntityTest::load($id);
    $this->assertInstanceOf(FieldItemListInterface::class, $entity->field_phone);
    $this->assertInstanceOf(FieldItemInterface::class, $entity->field_phone[0]);
    $this->assertEquals($value, $entity->field_phone->value);
    $this->assertEquals($value, $entity->field_phone[0]->value);

    // Verify changing the field value.
    $new_value = '+41' . rand(1000000, 9999999);
    $entity->field_phone->value = $new_value;
    $this->assertEquals($new_value, $entity->field_phone->value);

    // Read changed entity and assert changed values.
    $entity->save();
    $entity = EntityTest::load($id);
    $this->assertEquals($new_value, $entity->field_phone->value);

    // Test sample item generation.
    $entity = EntityTest::create();
    $entity->field_phone->generateSampleItems();
    $this->entityValidateAndSave($entity);
  }

  /**
   * Tests that phone numbers are normalized to E.164 on save.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  #[DataProvider('providerPhoneNormalization')]
  public function testPhoneNormalization(string $input, string $expected_e164): void {
    $entity = EntityTest::create([
      'field_phone' => ['value' => $input],
    ]);
    $entity->save();

    $entity = EntityTest::load($entity->id());
    $this->assertEquals($input, $entity->get('field_phone')->value);
    $this->assertEquals($expected_e164, $entity->get('field_phone')->e164);
  }

  /**
   * Data provider for testPhoneNormalization().
   */
  public static function providerPhoneNormalization(): array {
    return [
      'US national format uses default_country' => [
        '(202) 555-0100',
        '+12025550100',
      ],
      'international format with + prefix' => [
        '+44 20 7946 0958',
        '+442079460958',
      ],
    ];
  }

}
