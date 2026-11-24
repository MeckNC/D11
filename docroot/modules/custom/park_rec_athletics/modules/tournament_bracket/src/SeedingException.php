<?php

declare(strict_types=1);

namespace Drupal\tournament_bracket;

/**
 * Thrown when seeding from standings is not allowed or not valid.
 *
 * The code says why: ACCESS, NOT_FOUND, LOCKED or INVALID.
 */
class SeedingException extends \RuntimeException {

  public const ACCESS = 1;
  public const NOT_FOUND = 2;
  public const LOCKED = 3;
  public const INVALID = 4;

}
