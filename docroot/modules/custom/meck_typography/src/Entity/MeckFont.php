<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\meck_typography\TokenBuilder;

/**
 * Defines the font family config entity.
 *
 * @ConfigEntityType(
 *   id = "meck_font",
 *   label = @Translation("Font"),
 *   label_collection = @Translation("Fonts"),
 *   label_singular = @Translation("font"),
 *   label_plural = @Translation("fonts"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\meck_typography\Form\MeckFontForm",
 *       "edit" = "Drupal\meck_typography\Form\MeckFontForm",
 *     },
 *   },
 *   config_prefix = "font",
 *   admin_permission = "administer meck typography",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "weight" = "weight",
 *   },
 *   links = {
 *     "edit-form" = "/admin/config/mecknc/typography/font/{meck_font}",
 *     "collection" = "/admin/config/mecknc/typography",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "family",
 *     "stack",
 *     "source",
 *     "google_family",
 *     "font_weights",
 *     "font_styles",
 *     "weight",
 *     "hidden",
 *     "note",
 *   },
 * )
 */
class MeckFont extends ConfigEntityBase implements MeckFontInterface {

  /**
   * Machine name, such as "roboto".
   *
   * @var string
   */
  protected $id;

  /**
   * Label, such as "Roboto".
   *
   * @var string
   */
  protected $label;

  /**
   * CSS family name.
   *
   * @var string
   */
  protected $family = '';

  /**
   * Full CSS stack.
   *
   * @var string
   */
  protected $stack = '';

  /**
   * Source: figma, theme, google or custom.
   *
   * @var string
   */
  protected $source = 'custom';

  /**
   * Google Fonts family name, when it differs from $family.
   *
   * @var string
   */
  protected $google_family = '';

  /**
   * Offered weights.
   *
   * @var array
   */
  protected $font_weights = [400, 700];

  /**
   * Offered styles.
   *
   * @var array
   */
  protected $font_styles = ['normal', 'italic'];

  /**
   * Sort weight.
   *
   * @var int
   */
  protected $weight = 0;

  /**
   * Hidden from style forms.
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
  public function getFamily(): string {
    return (string) $this->family;
  }

  /**
   * {@inheritdoc}
   */
  public function getStack(): string {
    $stack = trim((string) $this->stack);
    return $stack !== '' ? $stack : TokenBuilder::quoteFamily($this->getFamily());
  }

  /**
   * {@inheritdoc}
   */
  public function getSource(): string {
    return (string) $this->source;
  }

  /**
   * {@inheritdoc}
   */
  public function getFontWeights(): array {
    $out = [];
    foreach ((array) $this->font_weights as $w) {
      $out[] = (int) $w;
    }
    $out = array_values(array_unique($out));
    sort($out);
    return $out;
  }

  /**
   * {@inheritdoc}
   */
  public function getFontStyles(): array {
    $out = [];
    foreach ((array) $this->font_styles as $s) {
      $s = strtolower(trim((string) $s));
      if ($s !== '') {
        $out[] = $s;
      }
    }
    return $out ?: ['normal'];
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
   * Google Fonts family, falling back to the CSS family name.
   */
  public function getGoogleFamily(): string {
    $g = trim((string) $this->google_family);
    return $g !== '' ? $g : $this->getFamily();
  }

  /**
   * {@inheritdoc}
   */
  public function toBuilderArray(): array {
    return [
      'id' => $this->id(),
      'label' => (string) $this->label(),
      'family' => $this->getFamily(),
      'stack' => $this->getStack(),
      'weight' => $this->getWeight(),
      'hidden' => $this->isHidden(),
    ];
  }

}
