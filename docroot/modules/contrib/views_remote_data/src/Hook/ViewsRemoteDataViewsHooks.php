<?php

declare(strict_types=1);

namespace Drupal\views_remote_data\Hook;

use Drupal\views\Views;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Hook implementations for views_remote_data.
 */
final class ViewsRemoteDataViewsHooks {
  use StringTranslationTrait;

  /**
   * Implements hook_views_data_alter().
   *
   * Adds the `property` field to views data which uses the remote data query.
   */
  #[Hook('views_data_alter')]
  public function viewsDataAlter(array &$data): void {
    foreach ($data as $key => $item) {
      $query_id = $item['table']['base']['query_id'] ?? '';
      if ($query_id !== 'views_remote_data_query') {
        continue;
      }
      $data[$key]['table']['wizard_id'] = 'views_remote_data';
      $data[$key]['property'] = [
        'title' => $this->t('Property value'),
        'help' => $this->t('A property value in the remote data object.'),
        'argument' => [
          'id' => 'views_remote_data_property',
        ],
        'field' => [
          'id' => 'views_remote_data_property',
        ],
        'filter' => [
          'id' => 'views_remote_data_property',
        ],
        'sort' => [
          'id' => 'views_remote_data_property',
        ],
      ];
      if (!empty($item['table']['entity type'])) {
        $data[$key]['rendered_entity'] = [
          'field' => [
            'title' => $this->t('Rendered entity'),
            'help' => $this->t('Renders an entity in a view mode.'),
            'id' => 'rendered_entity',
          ],
        ];
      }
    }
  }

  /**
   * Implements hook_views_plugins_cache_alter().
   */
  #[Hook('views_plugins_cache_alter')]
  public function viewsPluginsCacheAlter(array &$plugins): void {
    $views_data = Views::viewsData();
    $valid_bases = array_keys(array_filter($views_data->getAll(), static function (array $data): bool {
      $query_id = $data['table']['base']['query_id'] ?? '';
      return $query_id === 'views_remote_data_query';
    }));
    $plugins['views_remote_data_tag']['base'] = $valid_bases;
    $plugins['views_remote_data_time']['base'] = $valid_bases;
  }

}
