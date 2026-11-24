<?php

declare(strict_types=1);

namespace Drupal\meck_component_base\Ajax;

use Drupal\Core\Ajax\CommandInterface;

/**
 * Tells the alt-text radios next to a picker which image was picked (1.5.6).
 *
 * The picker's refresh only replaces the picker itself, so without this the
 * "Use the image's own alt text" label kept showing the old image (or "none")
 * after a pick. js/alt-text.js finds the shared AltText radios that follow
 * the picker, rewrites that label and remembers the image's alt text (the DAM
 * Alt Text, else the DAM Description) for "Write alt text for this block
 * only". Saved values are not touched.
 */
final class AltPickedCommand implements CommandInterface {

  /**
   * Constructs the command.
   *
   * @param string $selector
   *   The picker wrapper, for example "#mmp-picker-…-wrapper".
   * @param string $alt
   *   The picked image's own alt text ('' when it has none or none is picked).
   * @param string $label
   *   The new "Use the image's own alt text" radio label.
   * @param bool $picked
   *   Whether an image is picked.
   */
  public function __construct(
    private readonly string $selector,
    private readonly string $alt,
    private readonly string $label,
    private readonly bool $picked,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    return [
      'command' => 'meckAltPicked',
      'selector' => $this->selector,
      'alt' => $this->alt,
      'label' => $this->label,
      'picked' => $this->picked,
    ];
  }

}
