<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * One font family (Roboto, Lato, Merriweather, and so on).
 */
interface MeckFontInterface extends ConfigEntityInterface {

  /**
   * CSS font-family name, such as "Roboto" or "Merriweather Web".
   */
  public function getFamily(): string;

  /**
   * Full CSS font-family stack.
   */
  public function getStack(): string;

  /**
   * Source: figma, theme, google or custom.
   */
  public function getSource(): string;

  /**
   * Offered weights, such as [400, 600, 700].
   *
   * @return list<int>
   */
  public function getFontWeights(): array;

  /**
   * Offered styles, such as ['normal', 'italic'].
   *
   * @return list<string>
   */
  public function getFontStyles(): array;

  /**
   * Hidden fonts are not offered in style forms; their tokens still work.
   */
  public function isHidden(): bool;

  /**
   * Sets the hidden flag.
   */
  public function setHidden(bool $hidden): static;

  /**
   * Sort weight.
   */
  public function getWeight(): int;

  /**
   * Sets the sort weight.
   */
  public function setWeight(int $weight): static;

  /**
   * Source note, such as the Figma file or theme path.
   */
  public function getNote(): string;

  /**
   * The array TokenBuilder expects.
   */
  public function toBuilderArray(): array;

}
