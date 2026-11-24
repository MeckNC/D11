<?php

namespace Drupal\meck_regions;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Menu\MenuTreeParameters;

/**
 * Builds shared footer regions for both the page and region endpoint.
 */
final class FooterRegions {

  public static function build(string $region): array {
    $source = \Drupal::service('meck_regions.county_source');
    $element = $region === 'footer_social' ? 'social' : 'footer';
    if ($source->role() === 'department' && $source->elementMode($element) === 'inherit') {
      $plugin_id = match ($region) {
        'footer_menu' => 'remote_county_footer_menu',
        'footer_social' => 'remote_county_footer_social',
      };
      $remote = \Drupal::service('plugin.manager.block')->createInstance($plugin_id);
      if ($remote->getMarkup() !== '') {
        return $remote->build();
      }
    }
    if ($region === 'footer_menu') {
      $menu_tree = \Drupal::menuTree();
      $parameters = (new MenuTreeParameters())->onlyEnabledLinks()->setMaxDepth(2);
      $tree = $menu_tree->load('footer', $parameters);
      $tree = $menu_tree->transform($tree, [
        ['callable' => 'menu.default_tree_manipulators:checkAccess'],
        ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
      ]);
      $build = $menu_tree->build($tree);
      $build['#cache']['tags'][] = 'config:system.menu.footer';
    }
    else {
      $links = [];
      $urls = SocialLinks::values();
      foreach (SocialLinks::NETWORKS as $network => $label) {
        $url = $urls[$network] ?? '';
        if (SocialLinks::isHttpsUrl($url)) {
          $links[] = ['network' => $network, 'label' => $label, 'url' => $url];
        }
      }
      $build = [
        '#cache' => [
          'tags' => ['config:' . SocialLinks::CONFIG, 'config:meck_uswds.settings'],
        ],
      ];
      if ($links) {
        $build += [
          '#type' => 'inline_template',
          '#template' => "{% include '@meck_uswds/chrome/social-links.html.twig' with { links: links } only %}",
          '#context' => ['links' => $links],
        ];
      }
    }
    $build['#cache']['tags'] = Cache::mergeTags($build['#cache']['tags'] ?? [], CountySource::ROLE_TAGS);
    return $build;
  }

}
