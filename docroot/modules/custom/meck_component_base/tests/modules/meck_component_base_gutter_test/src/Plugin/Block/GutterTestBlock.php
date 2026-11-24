<?php

declare(strict_types=1);

namespace Drupal\meck_component_base_gutter_test\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * A component block from a module that depends on meck_component_base.
 *
 * @Block(
 *   id = "meck_gutter_test",
 *   admin_label = @Translation("Gutter test"),
 * )
 */
class GutterTestBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return ['#markup' => '<section class="gtest">Gutter test</section>'];
  }

}
