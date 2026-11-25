<?php

declare(strict_types=1);

namespace Drupal\telephone\Service;

/**
 * Formatter service interface.
 */
interface TelephoneFormatterInterface {

  /**
   * Formats a telephone number into a massaged one based on predefined format.
   *
   * @param string $input
   *   Input phone number.
   * @param int $format
   *   Format option, the backing value of a libphonenumber PhoneNumberFormat
   *   case (e.g. PhoneNumberFormat::INTERNATIONAL->value).
   * @param string|null $region
   *   Country code.
   *
   * @return string
   *   Formatted string.
   */
  public function format(string $input, int $format, ?string $region = NULL): string;

  /**
   * Returns the list of supported formats keyed by backing value.
   *
   * @return array<int, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Backing value of each PhoneNumberFormat case mapped to its label.
   */
  public function getAvailableFormats(): array;

}
