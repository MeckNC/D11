<?php

declare(strict_types=1);

namespace Drupal\telephone\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\telephone\Service\TelephoneValidatorInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the Telephone constraint.
 */
class TelephoneConstraintValidator extends ConstraintValidator implements ContainerInjectionInterface {

  /**
   * Constructs a new TelephoneConstraintValidator.
   */
  public function __construct(protected TelephoneValidatorInterface $validator) {
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('telephone.validator'));
  }

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    assert($constraint instanceof TelephoneConstraint);

    /** @var \Drupal\telephone\Plugin\Field\FieldType\TelephoneItem $value */
    if ($value->isEmpty()) {
      return;
    }

    $phone_value = $value->get('value')->getValue();
    if (!$this->validator->isValid($phone_value, $constraint->format, $constraint->country)) {
      $this->context->addViolation($constraint->message, [
        '%value' => $phone_value,
      ]);
    }
  }

}
