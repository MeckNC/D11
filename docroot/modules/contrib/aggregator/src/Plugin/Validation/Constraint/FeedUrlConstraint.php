<?php

namespace Drupal\aggregator\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\Core\Validation\Plugin\Validation\Constraint\UniqueFieldConstraint;

/**
 * Supports validating feed URLs.
 */
#[Constraint(
  id: 'FeedUrl',
  label: new TranslatableMarkup('Feed URL', ['context' => 'Validation']),
)]
class FeedUrlConstraint extends UniqueFieldConstraint {

  /**
   * {@inheritdoc}
   */
  public $message = 'A feed with this URL %value already exists. Enter a unique URL.';

  // phpcs:disable
  // @codingStandardIgnoreStart
  public function __construct() {
    parent::__construct(...func_get_args());
    $this->message = 'A feed with this URL %value already exists. Enter a unique URL.';
  }

}
