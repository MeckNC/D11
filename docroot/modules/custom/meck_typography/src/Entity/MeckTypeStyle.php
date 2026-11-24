<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\meck_typography\ElementCatalog;

/**
 * Defines the typography style config entity.
 *
 * @ConfigEntityType(
 *   id = "meck_type_style",
 *   label = @Translation("Typography style"),
 *   label_collection = @Translation("Typography styles"),
 *   label_singular = @Translation("style"),
 *   label_plural = @Translation("styles"),
 *   handlers = {
 *     "form" = {
 *       "add" = "Drupal\meck_typography\Form\MeckTypeStyleForm",
 *       "edit" = "Drupal\meck_typography\Form\MeckTypeStyleForm",
 *     },
 *   },
 *   config_prefix = "style",
 *   admin_permission = "administer meck typography",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "weight" = "weight",
 *   },
 *   links = {
 *     "edit-form" = "/admin/config/mecknc/typography/style/{meck_type_style}",
 *     "collection" = "/admin/config/mecknc/typography",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "element",
 *     "font",
 *     "font_weight",
 *     "font_style",
 *     "text_transform",
 *     "text_decoration",
 *     "letter_spacing",
 *     "size_desktop",
 *     "size_mobile",
 *     "line_height_desktop",
 *     "line_height_mobile",
 *     "color",
 *     "color_token",
 *     "spacing_before",
 *     "spacing_after",
 *     "max_width",
 *     "list_indent",
 *     "list_marker",
 *     "border",
 *     "padding",
 *     "focus_outline",
 *     "background",
 *     "text_align",
 *     "weight",
 *     "hidden",
 *     "note",
 *   },
 * )
 */
class MeckTypeStyle extends ConfigEntityBase implements MeckTypeStyleInterface {

  /**
   * Machine name, such as "h1" or "paragraph".
   *
   * @var string
   */
  protected $id;

  /**
   * Label, such as "H1".
   *
   * @var string
   */
  protected $label;

  /**
   * Catalog element id.
   *
   * @var string
   */
  protected $element = '';

  /**
   * Font entity id.
   *
   * @var string
   */
  protected $font = '';

  /**
   * Numeric font weight.
   *
   * @var int
   */
  protected $font_weight = 400;

  /**
   * "normal" or "italic".
   *
   * @var string
   */
  protected $font_style = 'normal';

  /**
   * None, uppercase, lowercase or capitalize.
   *
   * @var string
   */
  protected $text_transform = 'none';

  /**
   * None or underline.
   *
   * @var string
   */
  protected $text_decoration = 'none';

  /**
   * Letter spacing (rem, em or 0).
   *
   * @var string
   */
  protected $letter_spacing = '0';

  /**
   * Desktop size in rem.
   *
   * @var string
   */
  protected $size_desktop = '1rem';

  /**
   * Mobile size in rem.
   *
   * @var string
   */
  protected $size_mobile = '1rem';

  /**
   * Desktop line height.
   *
   * @var string
   */
  protected $line_height_desktop = '1.5';

  /**
   * Mobile line height.
   *
   * @var string
   */
  protected $line_height_mobile = '1.5';

  /**
   * Text color, as #RRGGBB, or empty for inherit.
   *
   * @var string
   */
  protected $color = '';

  /**
   * Optional color token name (documentation / future meck_colors hookup).
   *
   * @var string
   */
  protected $color_token = '';

  /**
   * Spacing above (rem or em).
   *
   * @var string
   */
  protected $spacing_before = '0';

  /**
   * Spacing below (rem or em).
   *
   * @var string
   */
  protected $spacing_after = '0';

  /**
   * Max width, such as "70ch", or "none".
   *
   * @var string
   */
  protected $max_width = 'none';

  /**
   * List indent, such as "3ch".
   *
   * @var string
   */
  protected $list_indent = '';

  /**
   * List marker, such as "disc" or "decimal".
   *
   * @var string
   */
  protected $list_marker = '';

  /**
   * Blockquote or focus border shorthand.
   *
   * @var string
   */
  protected $border = '';

  /**
   * Padding shorthand.
   *
   * @var string
   */
  protected $padding = '';

  /**
   * Focus outline, such as "2px solid #2491FF".
   *
   * @var string
   */
  protected $focus_outline = '';

  /**
   * Background color, used by mark/highlight.
   *
   * @var string
   */
  protected $background = '';

  /**
   * Text align: start, left, center, right. "justify" is warned.
   *
   * @var string
   */
  protected $text_align = 'start';

  /**
   * Sort weight.
   *
   * @var int
   */
  protected $weight = 0;

  /**
   * Hidden from the overview cards.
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
  public function getElement(): string {
    return $this->element !== '' ? (string) $this->element : (string) $this->id();
  }

  /**
   * {@inheritdoc}
   */
  public function getFontId(): string {
    return (string) $this->font;
  }

  /**
   * {@inheritdoc}
   */
  public function getFontWeight(): int {
    return (int) $this->font_weight;
  }

  /**
   * {@inheritdoc}
   */
  public function getFontStyle(): string {
    return (string) $this->font_style;
  }

  /**
   * {@inheritdoc}
   */
  public function getSizeDesktop(): string {
    return (string) $this->size_desktop;
  }

  /**
   * {@inheritdoc}
   */
  public function getSizeMobile(): string {
    return (string) $this->size_mobile;
  }

  /**
   * {@inheritdoc}
   */
  public function getLineHeightDesktop(): string {
    return (string) $this->line_height_desktop;
  }

  /**
   * {@inheritdoc}
   */
  public function getLineHeightMobile(): string {
    return (string) $this->line_height_mobile;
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
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage) {
    parent::preSave($storage);
    if ($this->element === '' && $this->id()) {
      $this->element = $this->id();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    parent::calculateDependencies();
    if ($this->font) {
      $this->addDependency('config', 'meck_typography.font.' . $this->font);
    }
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function toBuilderArray(): array {
    $catalog = ElementCatalog::get($this->getElement());
    return [
      'id' => $this->id(),
      'label' => (string) $this->label(),
      'element' => $this->getElement(),
      'font' => $this->getFontId(),
      'font_weight' => $this->getFontWeight(),
      'font_style' => $this->getFontStyle(),
      'text_transform' => (string) $this->text_transform,
      'text_decoration' => (string) $this->text_decoration,
      'letter_spacing' => (string) $this->letter_spacing,
      'size_desktop' => $this->getSizeDesktop(),
      'size_mobile' => $this->getSizeMobile(),
      'line_height_desktop' => $this->getLineHeightDesktop(),
      'line_height_mobile' => $this->getLineHeightMobile(),
      'color' => (string) $this->color,
      'color_token' => (string) $this->color_token,
      'spacing_before' => (string) $this->spacing_before,
      'spacing_after' => (string) $this->spacing_after,
      'max_width' => (string) $this->max_width,
      'list_indent' => (string) $this->list_indent,
      'list_marker' => (string) $this->list_marker,
      'border' => (string) $this->border,
      'padding' => (string) $this->padding,
      'focus_outline' => (string) $this->focus_outline,
      'background' => (string) $this->background,
      'text_align' => (string) $this->text_align,
      'weight' => $this->getWeight(),
      'hidden' => $this->isHidden(),
      'note' => $this->getNote(),
      'is_body' => !empty($catalog['is_body']),
      'heading_level' => $catalog['heading_level'] ?? NULL,
    ];
  }

}
