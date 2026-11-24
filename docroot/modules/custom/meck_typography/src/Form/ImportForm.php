<?php

declare(strict_types=1);

namespace Drupal\meck_typography\Form;

use Drupal\meck_typography\Exchange\ImportFormBase;

/**
 * Import tab of MeckNC Typography.
 */
class ImportForm extends ImportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_typography.exchange';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_typography_import';
  }

  /**
   * {@inheritdoc}
   */
  protected function itemWords(): string {
    return (string) $this->t('fonts and styles');
  }

}
