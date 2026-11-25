<?php

namespace Drupal\Tests\telephone\Unit;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\telephone\Service\TelephoneFormatter;
use Drupal\telephone\Service\TelephoneFormatterInterface;
use Drupal\Tests\UnitTestCase;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Formatter test.
 */
#[CoversClass(TelephoneFormatter::class)]
#[Group('Telephone')]
class FormatterTest extends UnitTestCase {

  /**
   * Formatter service.
   */
  protected TelephoneFormatterInterface $formatterService;

  /**
   * Language manager.
   */
  protected LanguageManagerInterface $languageManager;

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();
    $this->languageManager = $this->createMock('\Drupal\Core\Language\LanguageManagerInterface');
    $this->formatterService = new TelephoneFormatter($this->languageManager);
  }

  /**
   * Test formatter service.
   */
  public function testFormatterService(): void {
    $test_country = 'NO';
    $test_value = '98765432';

    $this->assertEquals('98 76 54 32', $this->formatterService->format($test_value, PhoneNumberFormat::NATIONAL->value, $test_country));
    $this->assertEquals('+47 98 76 54 32', $this->formatterService->format($test_value, PhoneNumberFormat::INTERNATIONAL->value, $test_country));
    $this->assertEquals('+4798765432', $this->formatterService->format($test_value, PhoneNumberFormat::E164->value, $test_country));
    $this->assertEquals('tel:+47-98-76-54-32', $this->formatterService->format($test_value, PhoneNumberFormat::RFC3966->value, $test_country));
  }

  /**
   * Valid national number but missing region code.
   */
  public function testUnparsableNumber(): void {
    $this->expectException(NumberParseException::class);
    $this->formatterService->format('98765432', PhoneNumberFormat::NATIONAL->value);
  }

  /**
   * Number was successfully parsed but invalid.
   */
  public function testInvalidNumber(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Number is invalid.');
    $this->formatterService->format('987654320', PhoneNumberFormat::NATIONAL->value, 'NO');
  }

}
