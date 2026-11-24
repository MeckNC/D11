<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * One typography style (H1, paragraph, button, and so on).
 */
interface MeckTypeStyleInterface extends ConfigEntityInterface {

  /**
   * Catalog element id, such as "h1" or "paragraph".
   */
  public function getElement(): string;

  /**
   * Font entity id, or empty.
   */
  public function getFontId(): string;

  /**
   * Numeric font weight, such as 400 or 700.
   */
  public function getFontWeight(): int;

  /**
   * "normal" or "italic".
   */
  public function getFontStyle(): string;

  /**
   * Desktop font size, in rem.
   */
  public function getSizeDesktop(): string;

  /**
   * Mobile font size, in rem.
   */
  public function getSizeMobile(): string;

  /**
   * Desktop line height (unitless or rem).
   */
  public function getLineHeightDesktop(): string;

  /**
   * Mobile line height (unitless or rem).
   */
  public function getLineHeightMobile(): string;

  /**
   * Hidden styles stay in the token file but are not shown as cards.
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
   * Source note.
   */
  public function getNote(): string;

  /**
   * The array TokenBuilder and Accessibility expect.
   */
  public function toBuilderArray(): array;

}
