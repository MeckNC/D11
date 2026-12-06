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

  // 1.1.0: several departments per item (its own field; Meck Service keeps
  // its single field_department).
  public const DEPARTMENT = 'field_departments';
  public const OLD_DEPARTMENT = 'field_department';
  public const BUTTONS = 'field_news_buttons';
  public const IMAGE_TITLE = 'field_image_title';
  public const IMAGE_CAPTION = 'field_image_caption';
  // 1.4.0: the optional photo gallery under the story (Figma "News Pg").
  public const GALLERY = 'field_news_gallery';
  public const DEPARTMENT_BUNDLES = ['meck_news', 'meck_event'];

  /**
   * Creates what is missing. Returns a short report.
   */
  public static function ensure(): string {
    $added = [];
    if (Vocabulary::load('department')) {
      if (!FieldStorageConfig::loadByName('node', self::DEPARTMENT)) {
        FieldStorageConfig::create(['field_name' => self::DEPARTMENT, 'entity_type' => 'node', 'type' => 'entity_reference', 'cardinality' => -1, 'settings' => ['target_type' => 'taxonomy_term']])->save();
      }
      foreach (self::DEPARTMENT_BUNDLES as $bundle) {
        if (NodeType::load($bundle) && !FieldConfig::loadByName('node', $bundle, self::DEPARTMENT)) {
          FieldConfig::create([
            'field_name' => self::DEPARTMENT,
            'entity_type' => 'node',
            'bundle' => $bundle,
            'label' => 'Departments',
            'description' => 'The departments, or their programs, this belongs to (one or more). A department\'s news and event listings show everything tagged with it, with or without its programs. New items start with this site\'s department.',
            'settings' => ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['department' => 'department'], 'sort' => ['field' => 'name', 'direction' => 'asc'], 'auto_create' => FALSE]],
          ])->save();
          static::form($bundle, self::DEPARTMENT, 'options_select', [], 2);
          $added[] = "$bundle Departments";
        }
      }
    }
    if (NodeType::load('meck_news')) {
      $news = [
        self::BUTTONS => ['link', 'Banner buttons', 3, [], ['link_type' => 17, 'title' => 2], 'link_default', ['placeholder_title' => 'Sign Up', 'placeholder_url' => 'https://'], 'Optional, up to three. Each needs a label (for example Sign Up, View Flyer, Join Online) and a link. Share is always shown.'],
        self::IMAGE_TITLE => ['string', 'Featured image title', 1, ['max_length' => 120], [], 'string_textfield', [], 'Optional. Shown under the featured image.'],
        self::IMAGE_CAPTION => ['string_long', 'Featured image caption', 1, [], [], 'string_textarea', ['rows' => 2], 'Optional. Shown under the featured image title.'],
      ];
      // 1.4.0: photo gallery (image media, as the featured image uses).
      $bundles = static::imageMediaBundles();
      if ($bundles) {
        $news[self::GALLERY] = ['entity_reference', 'Photo gallery', -1, ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => $bundles, 'sort' => ['field' => '_none', 'direction' => 'ASC'], 'auto_create' => FALSE]], 'media_library_widget', ['media_types' => $bundles], 'Optional. Photos shown as a gallery under the story.'];
      }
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
    // 1.1.0: an event can have several Event categories, like news.
    $categories = FieldStorageConfig::loadByName('node', 'field_event_category');
    if ($categories && $categories->getCardinality() !== -1) {
      $categories->setCardinality(-1)->save();
      $added[] = 'several Event categories per event';
    }
    return $added ? 'Added: ' . implode(', ', $added) . '.' : 'Nothing to add.';
  }

  /**
   * 1.1.0: moves 1.0.0's single Department (news, events) into Departments
   * and removes field_department from those two types (Meck Service keeps
   * it). Returns how many items were moved.
   */
  public static function moveSingle(): int {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $count = 0;
    foreach (self::DEPARTMENT_BUNDLES as $bundle) {
      $old = FieldConfig::loadByName('node', $bundle, self::OLD_DEPARTMENT);
      if (!$old || !FieldConfig::loadByName('node', $bundle, self::DEPARTMENT)) {
        continue;
      }
      $ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', $bundle)->exists(self::OLD_DEPARTMENT)->execute();
      foreach (array_chunk($ids, 50) as $chunk) {
        foreach ($storage->loadMultiple($chunk) as $node) {
          if ($node->get(self::DEPARTMENT)->isEmpty()) {
            $node->set(self::DEPARTMENT, $node->get(self::OLD_DEPARTMENT)->getValue());
            $node->setSyncing(TRUE);
            $node->save();
            $count++;
          }
        }
        $storage->resetCache($chunk);
      }
      $old->delete();
    }
    return $count;
  }

  /**
   * Term IDs plus every parent of each, in order, without repeats.
   *
   * @param int[] $ids
   *
   * @return int[]
   */
  public static function withParents(array $ids): array {
    $out = [];
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    foreach ($ids as $id) {
      if (!$id || in_array($id, $out, TRUE)) {
        continue;
      }
      $out[] = $id;
      foreach ($storage->loadAllParents($id) as $pid => $parent) {
        if ((int) $pid !== $id && !in_array((int) $pid, $out, TRUE)) {
          $out[] = (int) $pid;
        }
      }
    }
    return $out;
  }

  /**
   * Puts a field on the default form display.
   */
  /**
   * Image media types on this site (Acquia DAM first), as id => id.
   *
   * @return array<string, string>
   *   The media type ids.
   */
  public static function imageMediaBundles(): array {
    $out = [];
    if (!\Drupal::entityTypeManager()->hasDefinition('media_type')) {
      return $out;
    }
    foreach (['acquia_dam_image', 'image'] as $id) {
      if (\Drupal::entityTypeManager()->getStorage('media_type')->load($id)) {
        $out[$id] = $id;
      }
    }
    return $out;
  }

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


  /**
   * Adds the items' department IDs to the "content" search index.
   *
   * Field departments_uuid (field_departments' term UUIDs), which news and
   * events listings use to keep County News and Calendar items to a
   * department site's department (meck_search SiteScope, Dec. 2026). News
   * and events are sent back to the index so they carry it.
   *
   * @return string
   *   What was done, in plain words.
   */
  public static function indexDepartments(): string {
    if (!\Drupal::moduleHandler()->moduleExists('search_api')) {
      return 'No search index here.';
    }
    $index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load('content');
    if (!$index || !$index->isValidDatasource('entity:node')) {
      return 'No content index here.';
    }
    if (empty(\Drupal::service('entity_field.manager')->getFieldStorageDefinitions('node')[self::DEPARTMENT])) {
      return 'No Departments field yet.';
    }
    $added = FALSE;
    if (!$index->getField('departments_uuid')) {
      $field = \Drupal::service('search_api.fields_helper')->createField($index, 'departments_uuid', [
        'label' => 'Departments » Taxonomy term » UUID',
        'datasource_id' => 'entity:node',
        'property_path' => self::DEPARTMENT . ':entity:uuid',
        'type' => 'string',
      ]);
      $index->addField($field);
      $index->save();
      $added = TRUE;
    }
    $nids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', self::DEPARTMENT_BUNDLES, 'IN')->execute();
    if ($nids && $index->status() && !$index->isReadOnly()) {
      $languages = array_keys(\Drupal::languageManager()->getLanguages());
      $ids = [];
      foreach ($nids as $nid) {
        foreach ($languages as $langcode) {
          $ids[] = $nid . ':' . $langcode;
        }
      }
      $index->trackItemsUpdated('entity:node', $ids);
    }
    return ($added ? 'Added departments_uuid to the content index' : 'The content index already has departments_uuid') . '; ' . count($nids) . ' news and events queued for indexing.';
  }

  /**
   * The Figma news page as the Meck News default layout (1.4.0).
   *
   * Two full-width sections: the title band (title, date, buttons, Share)
   * and the story (breadcrumb, text, featured image, gallery). Stories that
   * keep their own layout are not changed.
   */
  public static function defaultLayout(): string {
    $display = \Drupal::entityTypeManager()->getStorage('entity_view_display')->load('node.meck_news.default');
    if (!$display || !$display->getThirdPartySetting('layout_builder', 'enabled')) {
      return 'Meck News has no Layout Builder default here.';
    }
    $uuid = \Drupal::service('uuid');
    $layouts = \Drupal::service('plugin.manager.core.layout');
    $meck = $layouts->hasDefinition('meck_full_width');
    $layout_id = $meck ? 'meck_full_width' : 'layout_onecol';
    $region = $meck ? 'column_one' : 'content';
    // The blocks set their own width, padding and background.
    $settings = $meck ? ['label' => '', 'context_mapping' => [], 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove'] : [];
    $sections = [];
    foreach (['meck_news_header', 'meck_news_story'] as $plugin) {
      $section = new \Drupal\layout_builder\Section($layout_id, $settings);
      $section->appendComponent(new \Drupal\layout_builder\SectionComponent($uuid->generate(), $region, [
        'id' => $plugin,
        'label_display' => '0',
        'context_mapping' => ['entity' => 'layout_builder.entity'],
      ]));
      $sections[] = $section;
    }
    if (method_exists($display, 'removeAllSections')) {
      $display->removeAllSections();
      foreach ($sections as $section) {
        $display->appendSection($section);
      }
    }
    else {
      $display->setThirdPartySetting('layout_builder', 'sections', $sections);
    }
    $display->save();
    return 'Meck News default layout: title band and story (Figma).';
  }

}
