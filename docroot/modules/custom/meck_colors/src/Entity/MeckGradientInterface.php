<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * One gradient token (1.1.4), such as Dark Blue for the Gradient Hero.
 */
interface MeckGradientInterface extends ConfigEntityInterface {

  /**
   * The left-side CSS background value (one or more linear-gradient()).
   */
  public function getCss(): string;

  /**
   * Hidden gradients are not offered in selects; their tokens still work.
   */
  public function isHidden(): bool;

  /**
   * Sort weight.
   */
  public function getWeight(): int;

  /**
   * Source note.
   */
  public function getNote(): string;

}
