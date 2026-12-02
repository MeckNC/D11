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
   * The phone CSS background value (1.1.5), or '' (none).
   *
   * One linear-gradient() over the photo, solid at the lower left.
   */
  public function getCssMobile(): string;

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
