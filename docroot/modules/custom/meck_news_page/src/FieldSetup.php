<?php

declare(strict_types=1);

namespace Drupal\meck_news_page;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;

/**
 * Adds the Meck News fields and the Department field (news and events).
 *
 * Safe to run again.
 */
final class FieldSetup {

  public const DEPARTMENT = 'field_department';
  public const BUTTONS = 'field_news_buttons';
  public const IMAGE_TITLE = 'field_image_title';
  public const IMAGE_CAPTION = 'field_image_caption';
  public const DEPARTMENT_BUNDLES = ['meck_news', 'meck_event'];

  /**
   * Creates what is missing. Returns a short report.
   */
  public static function ensure(): string {
    $added = [];
    if (Vocabulary::load('department')) {
      if (!FieldStorageConfig::loadByName('node', self::DEPARTMENT)) {
        FieldStorageConfig::create(['field_name' => self::DEPARTMENT, 'entity_type' => 'node', 'type' => 'entity_reference', 'cardinality' => 1, 'settings' => ['target_type' => 'taxonomy_term']])->save();
      }
      foreach (self::DEPARTMENT_BUNDLES as $bundle) {
        if (NodeType::load($bundle) && !FieldConfig::loadByName('node', $bundle, self::DEPARTMENT)) {
          FieldConfig::create([
            'field_name' => self::DEPARTMENT,
            'entity_type' => 'node',
            'bundle' => $bundle,
            'label' => 'Department',
            'description' => 'The department, or one of its programs, this belongs to. News and event listings can show one department, with or without its programs. New items start with this site\'s department.',
            'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['department' => 'department'], 'sort' => ['field' => 'name', 'direction' => 'asc'], 'auto_create' => FALSE]],
          ])->save();
          static::form($bundle, self::DEPARTMENT, 'options_select', [], 2);
          $added[] = "$bundle Department";
        }
      }
    }
    if (NodeType::load('meck_news')) {
      $news = [
        self::BUTTONS => ['link', 'Banner buttons', 3, [], ['link_type' => 17, 'title' => 2], 'link_default', ['placeholder_title' => 'Sign Up', 'placeholder_url' => 'https://'], 'Optional, up to three. Each needs a label (for example Sign Up, View Flyer, Join Online) and a link. Share is always shown.'],
        self::IMAGE_TITLE => ['string', 'Featured image title', 1, ['max_length' => 120], [], 'string_textfield', [], 'Optional. Shown under the featured image.'],
        self::IMAGE_CAPTION => ['string_long', 'Featured image caption', 1, [], [], 'string_textarea', ['rows' => 2], 'Optional. Shown under the featured image title.'],
      ];
      $weight = 3;
      foreach ($news as $name => [$type, $label, $cardinality, $storage, $settings, $widget, $widget_settings, $description]) {
        if (!FieldStorageConfig::loadByName('node', $name)) {
          FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'type' => $type, 'cardinality' => $cardinality, 'settings' => $storage])->save();
        }
        if (!FieldConfig::loadByName('node', 'meck_news', $name)) {
          FieldConfig::create(['field_name' => $name, 'entity_type' => 'node', 'bundle' => 'meck_news', 'label' => $label, 'description' => $description, 'settings' => $settings])->save();
          static::form('meck_news', $name, $widget, $widget_settings, $weight);
          $added[] = "meck_news $label";
        }
        $weight++;
      }
    }
    return $added ? 'Added: ' . implode(', ', $added) . '.' : 'Nothing to add.';
  }

  /**
   * Puts a field on the default form display.
   */
  protected static function form(string $bundle, string $name, string $widget, array $settings, int $weight): void {
    $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', $bundle, 'default');
    $form->setComponent($name, ['type' => $widget, 'weight' => $weight, 'settings' => $settings])->save();
  }

  /**
   * This site's Department term ID (Meck Regions "This site is"), or NULL.
   */
  public static function siteDepartment(): ?int {
    if (!\Drupal::hasService('meck_regions.site_department')) {
      return NULL;
    }
    $uuid = \Drupal::service('meck_regions.site_department')->value();
    if ($uuid === '' || $uuid === 'county') {
      return NULL;
    }
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['uuid' => $uuid, 'vid' => 'department']);
    return $terms ? (int) reset($terms)->id() : NULL;
  }

  /**
   * Gives existing items without a department this site's department.
   *
   * Skips County (no single department). Returns how many were set.
   */
  public static function backfill(): int {
    $tid = static::siteDepartment();
    if (!$tid) {
      return 0;
    }
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $count = 0;
    foreach (self::DEPARTMENT_BUNDLES as $bundle) {
      if (!FieldConfig::loadByName('node', $bundle, self::DEPARTMENT)) {
        continue;
      }
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', $bundle)->notExists(self::DEPARTMENT)->execute();
      foreach (array_chunk($ids, 50) as $chunk) {
        foreach ($storage->loadMultiple($chunk) as $node) {
          $node->set(self::DEPARTMENT, $tid);
          $node->setNewRevision(TRUE);
          $node->setRevisionLogMessage('Department set to this site\'s department.');
          $node->setSyncing(TRUE);
          $node->save();
          $count++;
        }
        $storage->resetCache($chunk);
      }
    }
    return $count;
  }

}
