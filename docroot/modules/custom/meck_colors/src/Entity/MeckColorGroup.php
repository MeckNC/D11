<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

/**
 * Defines the color group config entity.
 *
 * @ConfigEntityType(
 *   id = "meck_color_group",
 *   label = @Translation("Color group"),
 *   label_collection = @Translation("Color groups"),
 *   label_singular = @Translation("color group"),
 *   label_plural = @Translation("color groups"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\meck_colors\Form\MeckColorGroupForm",
 *       "edit" = "Drupal\meck_colors\Form\MeckColorGroupForm",
 *     },
 *   },
 *   config_prefix = "group",
 *   admin_permission = "administer meck colors",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "weight" = "weight",
 *   },
 *   links = {
 *     "edit-form" = "/admin/config/mecknc/colors/group/{meck_color_group}",
 *     "collection" = "/admin/config/mecknc/colors",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "description",
 *     "weight",
 *     "sites",
 *     "shades",
 *     "hidden",
 *     "semantic",
 *   },
 * )
 */
class MeckColorGroup extends ConfigEntityBase implements MeckColorGroupInterface {

  /**
   * Machine name, such as "county_2027".
   *
   * @var string
   */
  protected $id;

  /**
   * Label, such as "County 2027".
   *
   * @var string
   */
  protected $label;

  /**
   * Short help text.
   *
   * @var string
   */
  protected $description = '';

  /**
   * Sort weight.
   *
   * @var int
   */
  protected $weight = 0;

  /**
   * Site directory names, or ["*"] for every site.
   *
   * @var array
   */
  protected $sites = [];

  /**
   * Whether pickers offer shades.
   *
   * @var bool
   */
  protected $shades = TRUE;

  /**
   * Hidden from pickers.
   *
   * @var bool
   */
  protected $hidden = FALSE;

  /**
   * Semantic map: role => reference.
   *
   * @var array
   */
  protected $semantic = [];

  /**
   * {@inheritdoc}
   */
  public function getSites(): array {
    return array_values(array_filter(array_map('trim', (array) $this->sites), 'strlen'));
  }

  /**
   * {@inheritdoc}
   */
  public function hasShades(): bool {
    return (bool) $this->shades;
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
  public function getSemantic(): array {
    return array_map('strval', (array) $this->semantic);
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
  public function getDescription(): string {
    return (string) $this->description;
  }

  /**
   * The array TokenBuilder expects.
   */
  public function toBuilderArray(): array {
    return [
      'id' => (string) $this->id(),
      'label' => (string) $this->label(),
      'weight' => $this->getWeight(),
      'shades' => $this->hasShades(),
      'hidden' => $this->isHidden(),
      'semantic' => $this->getSemantic(),
    ];
  }

}
