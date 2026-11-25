<?php

declare(strict_types=1);

namespace Drupal\telephone\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use libphonenumber\PhoneNumberFormat;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Validates a phone number against a format and optional country allowlist.
 */
#[Constraint(
  id: 'Telephone',
  label: new TranslatableMarkup('Telephone', [], ['context' => 'Validation']),
  type: ['item'],
)]
class TelephoneConstraint extends SymfonyConstraint {

  /**
   * Backing value of the libphonenumber PhoneNumberFormat to validate against.
   *
   * Defaults to E.164. NATIONAL requires a parse region — either the field's
   * default_country setting or the first entry of $country.
   */
  public int $format = PhoneNumberFormat::E164->value;

  /**
   * Allowed ISO 3166-1 alpha-2 country codes. Empty means "any country".
   *
   * @var string[]
   */
  public array $country = [];

  /**
   * Error message when the value cannot be validated as a phone number.
   */
  public string $message = 'The phone number %value is not a valid phone number.';

}
