<?php

namespace Drupal\Tests\telephone\Unit;

use Drupal\Core\Locale\CountryManagerInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\telephone\Service\TelephoneValidator;
use libphonenumber\PhoneNumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @coversDefaultClass \Drupal\telephone\Service\TelephoneValidator
 * @group Telephone
 */
class ValidatorTest extends UnitTestCase {

  /**
   * Country manager service mock.
   *
   * @var \Drupal\Core\Locale\CountryManagerInterface
   */
  protected $countryManager;

  /**
   * Validator.
   *
   * @var \Drupal\telephone\Service\TelephoneValidator
   */
  protected $validator;

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();

    $mock = $this->createMock(CountryManagerInterface::class);
    $mock->expects($this->any())
      ->method('getList')
      ->withAnyParameters()
      ->willReturn(['NO' => 'Norway', 'CA' => 'Canada', 'US' => 'United States']);
    $this->countryManager = $mock;

    // Instantiate validator.
    $this->validator = new TelephoneValidator($this->countryManager);
  }

  /**
   * Tests get a country list.
   *
   * ::covers getCountryList.
   */
  #[DataProvider('dataCountryList')]
  public function testCountryList($countryCode, $label): void {
    $validator = new TelephoneValidator($this->countryManager);
    $list = $validator->getCountryList();
    self::assertEquals($label, $list[$countryCode]);
  }

  /**
   * Tests phone number validation.
   *
   * ::covers isValid.
   */
  #[DataProvider('dataPhoneNumbers')]
  public function testIsValid($countryCode, $countryPrefix, $number): void {

    // Test if number passes if format is National and number matches allowed
    // country.
    self::assertTrue($this->validator->isValid($number, PhoneNumberFormat::NATIONAL->value, [$countryCode]));

    // Test if number fails if country is not supported.
    self::assertFalse($this->validator->isValid($number, PhoneNumberFormat::NATIONAL->value, ['XYZ']));

    // Test if number fails if country doesn't match.
    self::assertFalse($this->validator->isValid($number, PhoneNumberFormat::NATIONAL->value, ['UA']));

    // Test if number fails if format is wrong.
    self::assertFalse($this->validator->isValid($number, PhoneNumberFormat::INTERNATIONAL->value, [$countryCode]));
    self::assertFalse($this->validator->isValid($number, PhoneNumberFormat::E164->value, [$countryCode]));

    // Test if number passes if we add country prefix.
    self::assertTrue($this->validator->isValid($countryPrefix . $number, PhoneNumberFormat::E164->value, [$countryCode]));

    // Test if number passes if country is not defined.
    self::assertTrue($this->validator->isValid($countryPrefix . $number, PhoneNumberFormat::E164->value, []));

    // Test if number fails if it's prefix doesn't belong to one of the
    // countries from white-list.
    self::assertFalse($this->validator->isValid($countryPrefix . $number, PhoneNumberFormat::E164->value, ['UA']));
  }

  /**
   * Provides test data to testCountryList().
   */
  public static function dataCountryList(): \Generator {
    yield ['NO', 'Norway - +47'];
    yield ['CA', 'Canada - +1'];
    yield ['US', 'United States - +1'];
  }

  /**
   * Provides test data to dataPhoneNumbers().
   */
  public static function dataPhoneNumbers(): \Generator {
    yield ['CA', '+1', '2507638884'];
    yield ['NO', '+47', '98765432'];
    yield ['DK', '+45', '55555555'];
    yield ['PL', '+48', '748111111'];
  }

}
