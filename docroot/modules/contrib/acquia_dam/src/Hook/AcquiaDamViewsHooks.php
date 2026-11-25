<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Hook;

use Drupal\acquia_dam\Plugin\views\field\MediaLibrarySelectForm;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\media_library\MediaLibraryState;
use Drupal\views\Plugin\views\cache\CachePluginBase;
use Drupal\views\ViewExecutable;

/**
 * Views hook implementations for the Acquia DAM module.
 */
class AcquiaDamViewsHooks {

  /**
   * Implements hook_views_pre_render().
   *
   * This will take care of necessary classes which is added by the
   * media_library to its view is extended to `acquia_dam_asset_library`
   * as well.
   */
  #[Hook('views_pre_render')]
  public function viewsPreRender(ViewExecutable $view): void {
    $add_classes = function (&$option, array $classes_to_add) {
      $classes = $option ? preg_split('/\s+/', trim($option)) : [];
      $classes = array_filter($classes);
      $classes = array_merge($classes, $classes_to_add);
      $option = implode(' ', array_unique($classes));
    };

    if ($view->id() === 'acquia_dam_asset_library') {
      if (isset($view->display_handler->options['defaults']['css_class']) &&
        $view->display_handler->options['defaults']['css_class']) {
        $add_classes($view->displayHandlers->get('default')->options['css_class'], ['media-library-view']);
      }
      else {
        $add_classes($view->display_handler->options['css_class'], ['media-library-view']);
      }

      if (strpos($view->current_display, 'widget') === 0) {
        // Logic from claro.theme preprocess all of this will be removed once we
        // can make the view id configurable.
        if (array_key_exists('thumbnail', $view->field)) {
          $add_classes($view->field['thumbnail']->options['element_class'], ['media-library-item__content']);
        }
        if (array_key_exists('media_library_select_form', $view->field)) {
          $add_classes($view->field['media_library_select_form']->options['element_wrapper_class'], ['media-library-item__click-to-select-checkbox']);
        }

        if ($view->display_handler->options['defaults']['css_class']) {
          $add_classes($view->displayHandlers->get('default')->options['css_class'], ['media-library-view--widget']);
        }
        else {
          $add_classes($view->display_handler->options['css_class'], ['media-library-view--widget']);
        }

        if (array_key_exists('media_library_select_form', $view->field)) {
          $add_classes($view->field['media_library_select_form']->options['element_wrapper_class'], ['js-click-to-select-checkbox']);
        }
        $add_classes($view->display_handler->options['css_class'], ['js-media-library-view']);
      }

      $add_classes(
        $view->style_plugin->options['row_class'],
        ['js-media-library-item', 'js-click-to-select']
      );

      // NOTE: modified from core to bypass undefined offset in our View.
      if (!empty($view->display_handler->options['defaults']['css_class'])) {
        $add_classes($view->displayHandlers->get('default')->options['css_class'], ['js-media-library-view']);
      }
      else {
        $add_classes($view->display_handler->options['css_class'], ['js-media-library-view']);
      }
    }
  }

  /**
   * Implements hook_views_post_render().
   *
   * Media Library comes with few preprocess that takes care of adding necessary
   * libraries into the page. Unfortunately it is only applicable for
   * media_library view, this will take extending to acquia_dam_assest_library
   * as well.
   */
  #[Hook('views_post_render')]
  public function viewsPostRender(ViewExecutable $view, array &$output, CachePluginBase $cache): void {
    if ($view->id() === 'acquia_dam_asset_library') {
      $output['#attached']['library'][] = 'media_library/view';
      $output['#attached']['library'][] = 'acquia_dam/acquia_dam.views';
      if (strpos($view->current_display, 'widget') === 0) {
        try {
          $query = MediaLibraryState::fromRequest($view->getRequest())->all();
        }
        catch (\InvalidArgumentException $e) {
          // MediaLibraryState::fromRequest() will throw an exception if the
          // view is being previewed, since not all required query parameters
          // will be present. In a preview, however, this can be omitted since
          // we're merely previewing.
          // @todo Use the views API for checking for the preview mode when it
          //   lands. https://www.drupal.org/project/drupal/issues/3060855
          if (empty($view->preview) && empty($view->live_preview)) {
            throw $e;
          }
        }
        // If the current query contains any parameters we use to contextually
        // filter the view, ensure they persist across AJAX rebuilds.
        // The ajax_path is shared for all AJAX views on the page, but our
        // query parameters are prefixed and should not interfere with any
        // other views.
        // @todo Rework or remove this in https://www.drupal.org/node/2983451
        if (!empty($query)) {
          $ajax_path = &$output['#attached']['drupalSettings']['views']['ajax_path'];
          $parsed_url = UrlHelper::parse($ajax_path);
          $query = array_merge($query, $parsed_url['query']);
          $ajax_path = $parsed_url['path'] . '?' . UrlHelper::buildQuery($query);
        }
      }
    }
  }

  /**
   * Implements hook_views_plugins_field_alter().
   */
  #[Hook('views_plugins_field_alter')]
  public function viewsPluginsFieldAlter(array &$plugins): void {
    if (isset($plugins['media_library_select_form'])) {
      $plugins['media_library_select_form']['class'] = MediaLibrarySelectForm::class;
    }
  }

}
