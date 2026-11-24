<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Plugin\Validation\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the stored title color, including values submitted outside forms.
 */
final class PageTitleColorValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $items, Constraint $constraint): void {
    $ref = (string) $items->first()?->value;
    if ($ref === '') {
      return;
    }
    $colors = \Drupal::service('meck_page_title_color.colors');
    if (!$colors->resolve($ref)) {
      $this->context->buildViolation(PageTitleColor::MESSAGE)
        ->atPath('0.value')
        ->addViolation();
    }
  }

}
