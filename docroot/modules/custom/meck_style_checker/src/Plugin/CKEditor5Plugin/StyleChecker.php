<?php

namespace Drupal\meck_style_checker\Plugin\CKEditor5Plugin;

use Drupal\ckeditor5\Plugin\CKEditor5PluginDefault;
use Drupal\editor\EditorInterface;
use Drupal\meck_component_base\ApDate;

/**
 * Passes the County rules and AP Style groups to the browser.
 */
class StyleChecker extends CKEditor5PluginDefault {

  /**
   * {@inheritdoc}
   */
  public function getDynamicPluginConfig(array $static_plugin_config, EditorInterface $editor): array {
    $config = \Drupal::config('meck_style_checker.settings');
    $tz = new \DateTimeZone(\Drupal::config('system.date')->get('timezone.default') ?: 'America/New_York');
    $names = class_exists(ApDate::class) ? [
      'monthsWithDay' => ApDate::MONTHS_WITH_DAY,
      'months' => ApDate::MONTHS,
      'days' => ApDate::DAYS,
    ] : [];
    return [
      'meckStyleChecker' => [
        'groups' => (array) $config->get('ap_groups'),
        'rules' => array_values((array) $config->get('rules')),
        'reminder' => (bool) $config->get('save_reminder'),
        'year' => (int) (new \DateTime('now', $tz))->format('Y'),
      ] + $names,
    ];
  }

}
