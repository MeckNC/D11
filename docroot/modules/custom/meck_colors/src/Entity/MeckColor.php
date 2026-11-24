<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\meck_colors\ColorMath;

/**
 * Defines the color config entity.
 *
 * There is no delete form: colors are hidden instead, so blocks and pages
 * that already use one keep working.
 *
 * @ConfigEntityType(
 *   id = "meck_color",
 *   label = @Translation("Color"),
 *   label_collection = @Translation("Colors"),
 *   label_singular = @Translation("color"),
 *   label_plural = @Translation("colors"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\meck_colors\Form\MeckColorForm",
 *       "edit" = "Drupal\meck_colors\Form\MeckColorForm",
 *     },
 *   },
 *   config_prefix = "color",
 *   admin_permission = "administer meck colors",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "weight" = "weight",
 *   },
 *   links = {
 *     "edit-form" = "/admin/config/mecknc/colors/color/{meck_color}",
 *     "collection" = "/admin/config/mecknc/colors",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "group",
 *     "color_key",
 *     "hex",
 *     "weight",
 *     "hidden",
 *     "shades",
 *     "shade_source",
 *     "note",
 *   },
 * )
 */
class MeckColor extends ConfigEntityBase implements MeckColorInterface {

  /**
   * "{group}__{color_key}", such as "county_2027__teal".
   *
   * @var string
   */
  protected $id;

  /**
   * Label, such as "Teal".
   *
   * @var string
   */
  protected $label;

  /**
   * Group id.
   *
   * @var string
   */
  protected $group;

  /**
   * Key inside the group, such as "teal".
   *
   * @var string
   */
  protected $color_key;

  /**
   * "#RRGGBB".
   *
   * @var string
   */
  protected $hex = '#000000';

  /**
   * Sort weight.
   *
   * @var int
   */
  protected $weight = 0;

  /**
   * Hidden from pickers.
   *
   * @var bool
   */
  protected $hidden = FALSE;

  /**
   * Shades: ['dark' => [...], 'light' => [...]].
   *
   * @var array
   */
  protected $shades = ['dark' => [], 'light' => []];

  /**
   * Shade source: figma, generated or edited.
   *
   * @var string
   */
  protected $shade_source = 'generated';

  /**
   * Source note.
   *
   * @var string
   */
  protected $note = '';

  /**
   * {@inheritdoc}
   */
  public function getGroupId(): string {
    return (string) $this->group;
  }

  /**
   * {@inheritdoc}
   */
  public function getColorKey(): string {
    return (string) $this->color_key;
  }

  /**
   * {@inheritdoc}
   */
  public function getHex(): string {
    return ColorMath::normalizeHex((string) $this->hex) ?? '#000000';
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
  public function setHidden(bool $hidden): static {
    $this->hidden = $hidden;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getShades(): array {
    $s = (array) $this->shades;
    return ['dark' => array_values((array) ($s['dark'] ?? [])), 'light' => array_values((array) ($s['light'] ?? []))];
  }

  /**
   * {@inheritdoc}
   */
  public function getShadeSource(): string {
    return (string) $this->shade_source;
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
  public function setWeight(int $weight): static {
    $this->weight = $weight;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getNote(): string {
    return (string) $this->note;
  }

  /**
   * {@inheritdoc}
   */
  public static function preCreate(EntityStorageInterface $storage, array &$values) {
    parent::preCreate($storage, $values);
    if (empty($values['id']) && !empty($values['group']) && !empty($values['color_key'])) {
      $values['id'] = $values['group'] . '__' . $values['color_key'];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage) {
    parent::preSave($storage);
    if ($this->isNew() && !$this->id && $this->group && $this->color_key) {
      $this->id = $this->group . '__' . $this->color_key;
    }
    $this->hex = $this->getHex();
    // Solid-only groups (County 2020) store no shades.
    $group = $this->group ? MeckColorGroup::load($this->group) : NULL;
    if ($group && !$group->hasShades()) {
      $this->shades = ['dark' => [], 'light' => []];
      $this->shade_source = 'none';
      return;
    }
    // Fill any missing shade with the generated value, so every color in a
    // shade group always has all 12 tokens.
    $shades = $this->getShades();
    $generated = ColorMath::shades($this->hex);
    foreach (['dark', 'light'] as $dir) {
      $list = [];
      for ($i = 0; $i < ColorMath::STEPS; $i++) {
        $list[] = ColorMath::normalizeHex($shades[$dir][$i] ?? NULL) ?? $generated[$dir][$i];
      }
      $shades[$dir] = $list;
    }
    $this->shades = $shades;
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    parent::calculateDependencies();
    if ($this->group) {
      $this->addDependency('config', 'meck_colors.group.' . $this->group);
    }
    return $this;
  }

  /**
   * The array TokenBuilder expects.
   */
  public function toBuilderArray(): array {
    $s = $this->getShades();
    return [
      'group' => $this->getGroupId(),
      'key' => $this->getColorKey(),
      'label' => (string) $this->label(),
      'hex' => $this->getHex(),
      'weight' => $this->getWeight(),
      'hidden' => $this->isHidden(),
      'dark' => $s['dark'],
      'light' => $s['light'],
    ];
  }

}
