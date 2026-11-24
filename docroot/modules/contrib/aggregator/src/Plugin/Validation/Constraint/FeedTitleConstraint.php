<?php

namespace Drupal\aggregator\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\Core\Validation\Plugin\Validation\Constraint\UniqueFieldConstraint;

/**
 * Supports validating feed titles.
 */
#[Constraint(
  id: 'FeedTitle',
  label: new TranslatableMarkup('Feed title', ['context' => 'Validation']),
)]
class FeedTitleConstraint extends UniqueFieldConstraint {

  /**
   * {@inheritdoc}
   */
  public $message = 'A feed named %value already exists. Enter a unique title.';

  // phpcs:disable
  // @codingStandardIgnoreStart
  public function __construct() {
    parent::__construct(...func_get_args());
    $this->message = 'A feed named %value already exists. Enter a unique title.';
  }

}
