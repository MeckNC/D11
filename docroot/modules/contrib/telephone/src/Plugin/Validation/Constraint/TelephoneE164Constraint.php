<?php

declare(strict_types=1);

namespace Drupal\telephone\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Validates that a phone number can be represented in E.164 format.
 */
#[Constraint(
  id: 'TelephoneE164',
  label: new TranslatableMarkup('Telephone E.164', [], ['context' => 'Validation']),
  type: ['item'],
)]
class TelephoneE164Constraint extends SymfonyConstraint {

  /**
   * The error message when the phone number cannot be parsed.
   */
  public string $invalidMessage = 'The phone number %value is not valid.';

  /**
   * The error message when the phone number is not a valid E.164 number.
   */
  public string $notE164Message = 'The phone number %value cannot be represented in E.164 format.';

}
