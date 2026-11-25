<?php

declare(strict_types=1);

namespace Drupal\telephone\Service;

use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Formatter service.
 */
class TelephoneFormatter implements TelephoneFormatterInterface {

  /**
   * Phone utils from libphonenumber lib.
   */
  protected PhoneNumberUtil $phoneUtils;

  /**
   * Constructs a new TelephoneFormatter.
   */
  public function __construct(protected LanguageManagerInterface $languageManager) {
    $this->phoneUtils = PhoneNumberUtil::getInstance();
  }

  /**
   * {@inheritdoc}
   */
  public function format(string $input, int $format, ?string $region = NULL): string {
    // Parse to object.
    $number = $this->phoneUtils->parse($input, $region);

    // Ensure number is valid.
    if (!$this->phoneUtils->isValidNumber($number)) {
      throw new \InvalidArgumentException('Number is invalid.');
    }

    // Format phone number.
    return $this->phoneUtils->format($number, PhoneNumberFormat::from($format));
  }

  /**
   * {@inheritdoc}
   */
  public function getAvailableFormats(): array {
    return [
      PhoneNumberFormat::INTERNATIONAL->value => new TranslatableMarkup('International'),
      PhoneNumberFormat::E164->value => new TranslatableMarkup('E164'),
      PhoneNumberFormat::NATIONAL->value => new TranslatableMarkup('National'),
      PhoneNumberFormat::RFC3966->value => new TranslatableMarkup('RFC3966'),
    ];
  }

}
