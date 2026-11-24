<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Form;

use Drupal\meck_layouts\Exchange\ExportFormBase;

/**
 * Export tab of Appearance > Meck Layouts: the spacing file.
 */
final class SpacingExportForm extends ExportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_layouts.spacing_exchange';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_layouts_spacing_export';
  }

  /**
   * {@inheritdoc}
   */
  protected function intro(): string {
    return (string) $this->t('Download the section and block spacing (desktop and phone pixels for each size, and the column gaps) as a JSON file. The www address and the automatic pull setting stay on each site and are not in the file.');
  }

  /**
   * {@inheritdoc}
   */
  protected function drushCommand(): string {
    return 'meck-layouts:export';
  }

}
