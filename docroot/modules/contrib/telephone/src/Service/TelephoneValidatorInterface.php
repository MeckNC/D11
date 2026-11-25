<?php

declare(strict_types=1);

namespace Drupal\telephone\Service;

/**
 * Validator service interface.
 */
interface TelephoneValidatorInterface {

  /**
   * Checks whether a phone number is valid for the given format + region set.
   *
   * @param string $value
   *   Raw phone number as entered.
   * @param int|null $format
   *   Backing value of a libphonenumber PhoneNumberFormat case
   *   (e.g. PhoneNumberFormat::E164->value). Defaults to E164 when NULL.
   * @param string[] $country
   *   Optional list of allowed ISO 3166-1 alpha-2 country codes. When the
   *   format is NATIONAL the first entry is used as the parse region.
   *
   * @return bool
   *   TRUE if the number parses, is a valid phone number, and — when
   *   $country is non-empty — belongs to one of the listed regions.
   */
  public function isValid(string $value, ?int $format = NULL, array $country = []): bool;

  /**
   * Returns country options keyed by ISO 3166-1 alpha-2 code.
   *
   * Suitable as a form select's #options — each label combines the country
   * name with its dialing country code, e.g. "United States - +1".
   *
   * @return array<string, string>
   *   ISO code => "Name - +CountryCode" label.
   */
  public function getCountryList(): array;

}
