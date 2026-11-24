<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\navigation_plus\Attribute\Tool;

if (!class_exists(MeckToolBase::class) || !class_exists(Tool::class)) {
  return;
}

/**
 * "Move up/down": keeps the Meck section bars (with their Move section up
 * and Move section down buttons) shown on every section (feature 12).
 *
 * The buttons themselves are rendered by LbPlus\SectionToolbar and also show
 * when a section is hovered or has focus, with any tool.
 */
#[Tool(
  id: 'meck_move',
  label: new TranslatableMarkup('Move up/down'),
  hot_key: NULL,
  weight: 200,
)]
final class MeckMove extends MeckToolBase {

  /**
   * {@inheritdoc}
   */
  public function getIconsPath(): array {
    return ['pack_id' => 'meck_layouts', 'icon_id' => 'move-up-down'];
  }

}
