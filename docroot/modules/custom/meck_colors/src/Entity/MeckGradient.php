<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

/**
 * Defines the gradient token config entity (1.1.4).
 *
 * Each one stores the left-side CSS background value from Figma. The right
 * side is derived in code (\Drupal\meck_colors\Gradients::mirror()). The
 * gradients are listed on the MeckNC Colors page; they are edited in config
 * (config/install or a config import), not in a form, because components
 * such as the Gradient Hero check their text contrast against them.
 *
 * @ConfigEntityType(
 *   id = "meck_gradient",
 *   label = @Translation("Gradient"),
 *   label_collection = @Translation("Gradients"),
 *   label_singular = @Translation("gradient"),
 *   label_plural = @Translation("gradients"),
 *   config_prefix = "gradient",
 *   admin_permission = "administer meck colors",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "weight" = "weight",
 *   },
 *   links = {
 *     "collection" = "/admin/config/mecknc/colors",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "css",
 *     "css_mobile",
 *     "weight",
 *     "hidden",
 *     "note",
 *   },
 * )
 */
class MeckGradient extends ConfigEntityBase implements MeckGradientInterface {

  /**
   * Machine name, such as "dark_blue".
   *
   * @var string
   */
  protected $id;

  /**
   * Label, such as "Dark Blue".
   *
   * @var string
   */
  protected $label;

  /**
   * Left-side CSS background value.
   *
   * @var string
   */
  protected $css = '';

  /**
   * The phone CSS background value (1.1.5), laid over the photo.
   *
   * @var string
   */
  protected $css_mobile = '';

  /**
   * Sort weight.
   *
   * @var int
   */
  protected $weight = 0;

  /**
   * Hidden from selects.
   *
   * @var bool
   */
  protected $hidden = FALSE;

  /**
   * Source note.
   *
   * @var string
   */
  protected $note = '';

  /**
   * {@inheritdoc}
   */
  public function getCss(): string {
    return trim((string) $this->css);
  }

  /**
   * {@inheritdoc}
   */
  public function getCssMobile(): string {
    return trim((string) $this->css_mobile);
  }

  /**
   * {@inheritdoc}
   */
  public function isHidden(): bool {
    return (bool) $this->hidden;
  }

  /**
   * {@inheritdoc}
   */
  public function getWeight(): int {
    return (int) $this->weight;
  }

  /**
   * {@inheritdoc}
   */
  public function getNote(): string {
    return (string) $this->note;
  }

  /**
   * Sorts by weight, then label.
   */
  public static function sort($a, $b) {
    return [$a->getWeight(), (string) $a->label()] <=> [$b->getWeight(), (string) $b->label()];
  }

}
