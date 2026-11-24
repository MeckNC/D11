<?php

declare(strict_types=1);

namespace Drupal\league_schedule\Routing;

use Drupal\Core\ParamConverter\ParamConverterInterface;
use Drupal\league_schedule\LeagueStorage;
use Symfony\Component\Routing\Route;

/**
 * Loads a league array for {league_schedule_league} route parameters.
 */
class LeagueParamConverter implements ParamConverterInterface {

  public function __construct(protected LeagueStorage $storage) {}

  /**
   * {@inheritdoc}
   */
  public function convert($value, $definition, $name, array $defaults) {
    return ctype_digit((string) $value) ? $this->storage->load((int) $value) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function applies($definition, $name, Route $route) {
    return ($definition['type'] ?? '') === 'league_schedule_league';
  }

}
