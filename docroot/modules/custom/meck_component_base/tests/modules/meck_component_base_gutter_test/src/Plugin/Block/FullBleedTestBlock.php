<?php

declare(strict_types=1);

namespace Drupal\meck_component_base_gutter_test\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * A component block that asks to run to the screen edge.
 *
 * @Block(
 *   id = "meck_gutter_test_full_bleed",
 *   admin_label = @Translation("Gutter test, full bleed"),
 * )
 */
class FullBleedTestBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return ['#markup' => '<section class="gtest-bleed">Full bleed</section>', '#meck_full_bleed' => TRUE];
  }

}
