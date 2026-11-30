<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback;

use Drupal\views\Entity\View;

/**
 * Adds or removes the "Page feedback" column on the Content page.
 *
 * The Content page (admin/content) is the core "content" view. Sites keep
 * their own copy of it and the Stage deploy never imports config, so the
 * column is added to each site's view by an update hook instead. It goes
 * after "Updated" (before "Operations"), is sortable, and is shown only to
 * users with "View page feedback". Running it again changes nothing.
 */
final class ContentViewColumn {

  /**
   * The column's field ID in the view.
   */
  public const FIELD_ID = 'meck_page_feedback';

  /**
   * Adds the column. Returns a message for drush and update.php.
   */
  public static function add(): string {
    if (!\Drupal::moduleHandler()->moduleExists('views') || !($view = View::load('content'))) {
      return 'No Content view (views.view.content) on this site; nothing added.';
    }
    $displays = $view->get('display');
    if (!isset($displays['default']['display_options']['fields'])) {
      return 'The Content view has no fields; nothing added.';
    }
    $done = [];
    foreach ($displays as $id => &$display) {
      $options = &$display['display_options'];
      // Only the default display, and any display with its own fields.
      if ($id !== 'default' && !isset($options['fields'])) {
        continue;
      }
      if (!isset($options['fields'][self::FIELD_ID])) {
        $options['fields'] = self::insertAfter($options['fields'], ['changed', 'status', 'name'], self::FIELD_ID, self::field());
        $done[] = $id;
      }
      if (isset($options['style']['type']) && $options['style']['type'] === 'table') {
        $style = &$options['style']['options'];
        if (!isset($style['columns'][self::FIELD_ID])) {
          $style['columns'] = self::insertAfter($style['columns'] ?? [], ['changed', 'status', 'name'], self::FIELD_ID, self::FIELD_ID);
        }
        $style['info'][self::FIELD_ID] ??= [
          'sortable' => TRUE,
          'default_sort_order' => 'asc',
          'align' => '',
          'separator' => '',
          'empty_column' => FALSE,
          'responsive' => 'priority-low',
        ];
        unset($style);
      }
      unset($options);
    }
    unset($display);
    if (!$done) {
      return 'The Content view already has the Page feedback column.';
    }
    $view->set('display', $displays);
    $view->save();
    return 'Added the Page feedback column to the Content page (admin/content).';
  }

  /**
   * Removes the column (before this module is uninstalled).
   */
  public static function remove(): void {
    if (!\Drupal::moduleHandler()->moduleExists('views') || !($view = View::load('content'))) {
      return;
    }
    $displays = $view->get('display');
    $changed = FALSE;
    foreach ($displays as &$display) {
      $options = &$display['display_options'];
      if (isset($options['fields'][self::FIELD_ID])) {
        unset($options['fields'][self::FIELD_ID]);
        $changed = TRUE;
      }
      if (isset($options['style']['options'])) {
        unset($options['style']['options']['columns'][self::FIELD_ID], $options['style']['options']['info'][self::FIELD_ID]);
        if (($options['style']['options']['default'] ?? '') === self::FIELD_ID) {
          $options['style']['options']['default'] = '';
        }
      }
      unset($options);
    }
    unset($display);
    if ($changed) {
      $view->set('display', $displays);
      $view->save();
    }
  }

  /**
   * The field definition as stored in the view.
   */
  public static function field(): array {
    return [
      'id' => self::FIELD_ID,
      'table' => 'node_field_data',
      'field' => 'meck_page_feedback',
      'relationship' => 'none',
      'group_type' => 'group',
      'admin_label' => '',
      'entity_type' => 'node',
      'plugin_id' => 'meck_page_feedback_bar',
      'label' => 'Page feedback',
      'exclude' => FALSE,
      'element_class' => '',
      'element_default_classes' => TRUE,
      'empty' => '',
      'hide_empty' => FALSE,
      'empty_zero' => FALSE,
      'hide_alter_empty' => TRUE,
    ];
  }

  /**
   * Inserts $key => $value after the first existing key of $after.
   */
  private static function insertAfter(array $items, array $after, string $key, mixed $value): array {
    foreach ($after as $anchor) {
      if (array_key_exists($anchor, $items)) {
        $out = [];
        foreach ($items as $k => $v) {
          $out[$k] = $v;
          if ($k === $anchor) {
            $out[$key] = $value;
          }
        }
        return $out;
      }
    }
    $items[$key] = $value;
    return $items;
  }

}
