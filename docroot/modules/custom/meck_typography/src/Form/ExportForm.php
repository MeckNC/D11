<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Form;

use Drupal\meck_typography\Exchange\ExportFormBase;

/**
 * Export tab of MeckNC Typography.
 */
class ExportForm extends ExportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_typography.exchange';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_typography_export';
  }

  /**
   * {@inheritdoc}
   */
  protected function intro(): string {
    return (string) $this->t('Download every font family, type style and site setting as one JSON file.');
  }

  /**
   * {@inheritdoc}
   */
  protected function drushCommand(): string {
    return 'meck-typography:export';
  }

}
