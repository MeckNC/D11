<?php

declare(strict_types=1);

namespace Drupal\views_remote_data_pokeapi\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for views_remote_data_pokeapi.
 */
final class ViewsRemoteDataPokeapiViewsHooks {

  /**
   * Implements hook_views_data().
   */
  #[Hook('views_data')]
  public function viewsData(): array {
    $data = [];
    $data['views_remote_data_pokeapi']['table']['group'] = 'views_remote_data_pokeapi';
    $data['views_remote_data_pokeapi']['table']['entity type'] = 'node';
    $data['views_remote_data_pokeapi']['table']['entity revision'] = FALSE;
    $data['views_remote_data_pokeapi']['table']['base'] = [
      'title' => 'PokeAPI',
      'query_id' => 'views_remote_data_query',
    ];
    return $data;
  }

}
