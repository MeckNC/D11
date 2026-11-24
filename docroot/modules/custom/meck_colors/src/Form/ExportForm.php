<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\meck_colors\Exchange\ExportFormBase;

/**
 * Export tab of MeckNC Colors.
 */
class ExportForm extends ExportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_colors.exchange';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_colors_export';
  }

  /**
   * {@inheritdoc}
   */
  protected function intro(): string {
    return (string) $this->t('Download every color group, color, shade, semantic map and site setting as one JSON file.');
  }

  /**
   * {@inheritdoc}
   */
  protected function drushCommand(): string {
    return 'meck-colors:export';
  }

}
