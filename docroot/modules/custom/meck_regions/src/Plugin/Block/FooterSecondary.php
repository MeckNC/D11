<?php

namespace Drupal\meck_regions\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * Provides a 'FooterSecondary' block.
 *
 * @Block(
 *  id = "footer_secondary",
 *  admin_label = @Translation("Footer secondary - layout"),
 * )
 */
class FooterSecondary extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    $build['#theme'] = 'footer_secondary';

    return $build;
  }

}
