<?php

declare(strict_types=1);

namespace Drupal\meck_colors\Form;

use Drupal\meck_colors\Exchange\ImportFormBase;

/**
 * Import tab of MeckNC Colors.
 */
class ImportForm extends ImportFormBase {

  /**
   * {@inheritdoc}
   */
  const EXCHANGE_SERVICE = 'meck_colors.exchange';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'meck_colors_import';
  }

  /**
   * {@inheritdoc}
   */
  protected function itemWords(): string {
    return (string) $this->t('groups and colors');
  }

}
