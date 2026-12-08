<?php

namespace Drupal\meck_search\Plugin\search_api\processor;

use Drupal\search_api\Datasource\DatasourceInterface;
use Drupal\search_api\Item\ItemInterface;
use Drupal\search_api\Processor\ProcessorPluginBase;
use Drupal\search_api\Processor\ProcessorProperty;

/**
 * Adds the department of each page, for the search Department filter.
 *
 * 1.8.0 (Mike, Dec. 7, 2026): only about 1 in 4 pages has a department
 * set, so a page without one gets the department of the site it is on (Meck
 * Regions). In order: the page's Departments, its Department, the site's
 * department; none for a site that is not a department.
 *
 * @SearchApiProcessor(
 *   id = "meck_department",
 *   label = @Translation("Meck department"),
 *   description = @Translation("The page's department, else the department of the site it is on."),
 *   stages = {
 *     "add_properties" = 0,
 *   },
 *   locked = false,
 *   hidden = false,
 * )
 */
class MeckDepartment extends ProcessorPluginBase {

  /**
   * {@inheritdoc}
   */
  public function getPropertyDefinitions(?DatasourceInterface $datasource = NULL) {
    $properties = [];
    if (!$datasource) {
      $properties['meck_department'] = new ProcessorProperty([
        'label' => $this->t('Meck department'),
        'description' => $this->t("The page's department, else the department of the site it is on."),
        'type' => 'string',
        'is_list' => TRUE,
        'processor_id' => $this->getPluginId(),
      ]);
    }
    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function addFieldValues(ItemInterface $item) {
    if ($item->getDatasourceId() !== 'entity:node') {
      return;
    }
    $node = $item->getOriginalObject()->getValue();
    $names = static::namesFor($node);
    if (!$names) {
      return;
    }
    foreach ($this->getFieldsHelper()->filterForPropertyPath($item->getFields(), NULL, 'meck_department') as $field) {
      foreach ($names as $name) {
        $field->addValue($name);
      }
    }
  }

  /**
   * Department names for a node: its own, else its site's.
   *
   * @return string[]
   *   Names.
   */
  public static function namesFor($node): array {
    $names = [];
    foreach (['field_departments', 'field_department'] as $field) {
      if ($node->hasField($field) && !$node->get($field)->isEmpty()) {
        foreach ($node->get($field)->referencedEntities() as $term) {
          $name = trim((string) $term->label());
          if ($name !== '') {
            $names[$name] = $name;
          }
        }
        if ($names) {
          return array_values($names);
        }
      }
    }
    return static::siteDepartment() !== '' ? [static::siteDepartment()] : [];
  }

  /**
   * The department of this site ('' when it is not a department site).
   */
  public static function siteDepartment(): string {
    static $name = NULL;
    if ($name === NULL) {
      $name = '';
      try {
        if (\Drupal::hasService('meck_regions.site_department')) {
          $current = \Drupal::service('meck_regions.site_department')->current();
          $name = is_array($current) ? trim((string) ($current['name'] ?? '')) : '';
        }
      }
      catch (\Throwable) {
        $name = '';
      }
    }
    return $name;
  }

}
