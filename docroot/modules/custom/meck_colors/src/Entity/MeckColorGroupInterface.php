<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * A color group, such as County 2027, Park and Rec or County 2020.
 */
interface MeckColorGroupInterface extends ConfigEntityInterface {

  /**
   * Site directory names the group is meant for; ["*"] means all sites.
   */
  public function getSites(): array;

  /**
   * Whether pickers offer the 6 darker and 6 lighter shades.
   */
  public function hasShades(): bool;

  /**
   * Hidden groups are left out of pickers; their tokens are still written.
   */
  public function isHidden(): bool;

  /**
   * The semantic map: role => reference.
   */
  public function getSemantic(): array;

  /**
   * Sort weight.
   */
  public function getWeight(): int;

  /**
   * Short help text.
   */
  public function getDescription(): string;

}
