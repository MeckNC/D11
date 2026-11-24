<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Validation\Constraint;

use Drupal\responsive_google_map\MapData;
use Drupal\responsive_google_map\MapInput;
use Drupal\responsive_google_map\Plugin\Field\FieldType\ResponsiveGoogleMapItem;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the ResponsiveGoogleMap constraint.
 */
class ResponsiveGoogleMapConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    if (!$value instanceof ResponsiveGoogleMapItem || !$constraint instanceof ResponsiveGoogleMapConstraint || $value->isEmpty()) {
      return;
    }
    $map = MapData::normalize($value->toArray());
    $parsed = MapInput::parse($map['source']);
    if (isset($parsed['error'])) {
      $this->context->buildViolation((string) $parsed['error'])
        ->atPath('source')
        ->addViolation();
      return;
    }
    if ($map['title'] === '') {
      $this->context->buildViolation($constraint->missingTitle)
        ->atPath('title')
        ->addViolation();
    }
  }

}
