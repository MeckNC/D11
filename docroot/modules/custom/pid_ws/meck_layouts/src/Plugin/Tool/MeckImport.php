<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\navigation_plus\Attribute\Tool;

if (!class_exists(MeckToolBase::class) || !class_exists(Tool::class)) {
  return;
}

/**
 * "Import from file": opens the import screen with its preview (feature
 * 13). Also adds "Import sections from file" to the top bar.
 */
#[Tool(
  id: 'meck_import',
  label: new TranslatableMarkup('Import from file'),
  hot_key: NULL,
  weight: 220,
)]
final class MeckImport extends MeckToolBase {

  protected const PERMISSION = 'exchange meck layout sections';

  /**
   * {@inheritdoc}
   */
  public function getIconsPath(): array {
    return ['pack_id' => 'meck_layouts', 'icon_id' => 'import'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildGlobalTopBarButtons(array &$global_top_bar): array {
    $this->addTopBarLink($global_top_bar, 'meck_import', 'meck_layouts.section_import', new TranslatableMarkup('Import sections from file'), 'import');
    return [];
  }

}
