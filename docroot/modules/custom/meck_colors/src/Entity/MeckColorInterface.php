<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * One color in a group, with its 6 darker and 6 lighter shades.
 */
interface MeckColorInterface extends ConfigEntityInterface {

  /**
   * The group id.
   */
  public function getGroupId(): string;

  /**
   * The color key inside its group (the token part), such as "teal".
   */
  public function getColorKey(): string;

  /**
   * "#RRGGBB".
   */
  public function getHex(): string;

  /**
   * Hidden colors are not offered in pickers; their tokens still work.
   */
  public function isHidden(): bool;

  /**
   * Sets the hidden flag.
   */
  public function setHidden(bool $hidden): static;

  /**
   * ['dark' => [6 hex], 'light' => [6 hex]].
   */
  public function getShades(): array;

  /**
   * Where the shades came from: figma, generated, edited or none.
   */
  public function getShadeSource(): string;

  /**
   * Sort weight.
   */
  public function getWeight(): int;

  /**
   * Sets the sort weight.
   */
  public function setWeight(int $weight): static;

  /**
   * Source note, such as the Figma variable name.
   */
  public function getNote(): string;

}
