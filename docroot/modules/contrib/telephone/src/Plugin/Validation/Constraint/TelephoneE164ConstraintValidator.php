<?php

declare(strict_types=1);

namespace Drupal\telephone\Plugin\Validation\Constraint;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the TelephoneE164 constraint.
 */
class TelephoneE164ConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    assert($constraint instanceof TelephoneE164Constraint);

    /** @var \Drupal\telephone\Plugin\Field\FieldType\TelephoneItem $value */
    if ($value->isEmpty()) {
      return;
    }

    $phone_value = $value->get('value')->getValue();
    $default_country = $value->getFieldDefinition()->getSetting('default_country') ?: NULL;
    $phone_util = PhoneNumberUtil::getInstance();

    try {
      $number = $phone_util->parse($phone_value, $default_country);
    }
    catch (NumberParseException) {
      $this->context->addViolation($constraint->invalidMessage, [
        '%value' => $phone_value,
      ]);
      return;
    }

    if (!$phone_util->isValidNumber($number)) {
      $this->context->addViolation($constraint->notE164Message, [
        '%value' => $phone_value,
      ]);
      return;
    }

    $e164 = $phone_util->format($number, PhoneNumberFormat::E164);
    if (empty($e164)) {
      $this->context->addViolation($constraint->notE164Message, [
        '%value' => $phone_value,
      ]);
    }
  }

}
