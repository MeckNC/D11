<?php

declare(strict_types=1);

namespace Drupal\telephone\Service;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Locale\CountryManagerInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Validator service — parses and checks phone numbers via libphonenumber.
 */
class TelephoneValidator implements TelephoneValidatorInterface {

  /**
   * Phone utils from libphonenumber lib.
   */
  protected PhoneNumberUtil $phoneUtils;

  /**
   * Constructs a new TelephoneValidator.
   */
  public function __construct(protected CountryManagerInterface $countryManager) {
    $this->phoneUtils = PhoneNumberUtil::getInstance();
  }

  /**
   * {@inheritdoc}
   */
  public function isValid(string $value, ?int $format = NULL, array $country = []): bool {
    $format ??= PhoneNumberFormat::E164->value;

    try {
      // NATIONAL input has no country prefix, so libphonenumber needs a
      // default region. Take the first entry of $country when available.
      $default_region = $format === PhoneNumberFormat::NATIONAL->value
        ? (reset($country) ?: NULL)
        : NULL;
      $number = $this->phoneUtils->parse($value, $default_region);
    }
    catch (NumberParseException) {
      return FALSE;
    }

    if (!$this->phoneUtils->isValidNumber($number)) {
      return FALSE;
    }

    // Enforce the country allowlist when one was supplied. Skipped otherwise
    // so callers can validate "any valid number" without listing every ISO
    // code on earth.
    if ($country !== []) {
      $region = $this->phoneUtils->getRegionCodeForNumber($number);
      if ($region === NULL || !in_array($region, $country, TRUE)) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function getCountryList(): array {
    $regions = [];
    foreach ($this->countryManager->getList() as $region => $name) {
      $meta = $this->phoneUtils->getMetadataForRegion($region);
      if (is_object($meta)) {
        $regions[$region] = (string) new FormattableMarkup('@country - +@code', [
          '@country' => $name,
          '@code' => $meta->getCountryCode(),
        ]);
      }
    }
    return $regions;
  }

}
