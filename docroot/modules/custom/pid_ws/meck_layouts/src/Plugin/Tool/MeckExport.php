<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Plugin\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\navigation_plus\Attribute\Tool;

if (!class_exists(MeckToolBase::class) || !class_exists(Tool::class)) {
  return;
}

/**
 * "Export sections": opens the export screen (one, several or all sections
 * of the page to a JSON file; feature 13). Also adds "Export page sections"
 * to the top bar.
 */
#[Tool(
  id: 'meck_export',
  label: new TranslatableMarkup('Export sections'),
  hot_key: NULL,
  weight: 210,
)]
final class MeckExport extends MeckToolBase {

  protected const PERMISSION = 'exchange meck layout sections';

  /**
   * {@inheritdoc}
   */
  public function getIconsPath(): array {
    return ['pack_id' => 'meck_layouts', 'icon_id' => 'export'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildGlobalTopBarButtons(array &$global_top_bar): array {
    $this->addTopBarLink($global_top_bar, 'meck_export', 'meck_layouts.section_export', new TranslatableMarkup('Export page sections'), 'export');
    return [];
  }

}
