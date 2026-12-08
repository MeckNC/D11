<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

/**
 * Puts the public content types in the XML sitemap (1.6.7).
 *
 * Mike, Dec. 7, 2026: /sitemap.xml listed only the home page on every MEO
 * site, because no content type was in the Simple XML Sitemap. Stage sites
 * keep their own config (no shared "drush cim"), so a post-update sets the
 * bundle settings on each site and queues the sitemap to be rebuilt. Safe
 * to run again: settings that already match are left as they are.
 */
final class Sitemap {

  /**
   * Content types in the default sitemap: the public Meck page types.
   */
  public const BUNDLES = [
    'meck_page',
    'meck_news',
    'meck_event',
    'meck_service',
    'meck_facility',
    'meck_park',
    'meck_historic_property',
    'meck_global',
  ];

  /**
   * Settings for each of them.
   */
  public const SETTINGS = [
    'index' => TRUE,
    'priority' => '0.5',
    'changefreq' => 'weekly',
    'include_images' => FALSE,
  ];

  /**
   * Sets the bundle settings and queues a rebuild; returns a summary.
   */
  public static function apply(): string {
    if (!\Drupal::moduleHandler()->moduleExists('simple_sitemap') || !\Drupal::hasService('simple_sitemap.entity_manager')) {
      return 'Simple XML Sitemap is not on: nothing to do.';
    }
    $types = \Drupal::entityTypeManager()->getStorage('node_type')->loadMultiple();
    $manager = \Drupal::service('simple_sitemap.entity_manager')->setSitemaps('default');
    if (!in_array('node', (array) \Drupal::config('simple_sitemap.settings')->get('enabled_entity_types'), TRUE)) {
      \Drupal::service('simple_sitemap.entity_manager')->enableEntityType('node');
    }
    $set = [];
    $same = [];
    foreach (self::BUNDLES as $bundle) {
      if (!isset($types[$bundle])) {
        continue;
      }
      $config = \Drupal::config("simple_sitemap.bundle_settings.default.node.$bundle");
      $match = TRUE;
      foreach (self::SETTINGS as $key => $value) {
        $match = $match && $config->get($key) == $value;
      }
      if ($match) {
        $same[] = $bundle;
        continue;
      }
      $manager->setBundleSettings('node', $bundle, self::SETTINGS);
      $set[] = $bundle;
    }
    if ($set) {
      \Drupal::service('simple_sitemap.generator')->setSitemaps('default')->rebuildQueue();
    }
    return sprintf('Sitemap: %s set%s.', $set ? implode(', ', $set) : 'nothing', $same ? '; already set: ' . implode(', ', $same) : '') . ($set ? ' Rebuild queued (cron or drush simple-sitemap:generate).' : '');
  }

}
