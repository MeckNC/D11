<?php

declare(strict_types=1);

namespace Drupal\views_remote_data_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Config hook implementations for views_remote_data_test.
 */
final class ViewsRemoteDataTestConfigHooks {

  /**
   * Implements hook_config_schema_info_alter().
   *
   * Drupal 11.2 added the table style's "class" option and deprecated
   * updating views that lack it. Define it on older cores so the test view
   * can include it.
   *
   * @todo Remove when Drupal 11.2 is the minimum supported version.
   */
  #[Hook('config_schema_info_alter')]
  public function configSchemaInfoAlter(array &$definitions): void {
    $definitions['views.style.table']['mapping']['class'] ??= [
      'type' => 'string',
      'label' => 'Table class',
    ];
  }

}
