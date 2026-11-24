<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery;

use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\Core\Entity\RevisionableInterface;
use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\layout_builder\SectionListInterface;

/**
 * Rewrites saved block and formatter settings in update hooks.
 *
 * Covers block config entities (block layout), Layout Builder defaults
 * (entity view display third-party settings), Layout Builder overrides
 * (the layout_builder__layout field, default and latest revisions) and
 * formatter settings in entity view displays (including Layout Builder
 * field blocks). Unsaved Layout Builder changes in the tempstore are not
 * touched; the plugins read old settings at runtime, so they still work.
 */
final class HeadingUpdater {

  /**
   * Entities processed per batch pass.
   */
  public const BATCH = 25;

  /**
   * Runs one pass. Call from hook_update_N() with its $sandbox.
   *
   * @param array $sandbox
   *   The update sandbox.
   * @param string $block_id
   *   The block plugin id ('' for none).
   * @param callable|null $block
   *   Gets block configuration, returns it changed or NULL when unchanged.
   * @param string[] $formatter_ids
   *   Formatter plugin ids.
   * @param callable|null $formatter
   *   Gets formatter settings, returns them changed or NULL when unchanged.
   *
   * @return string
   *   A message once finished.
   */
  public static function run(array &$sandbox, string $block_id, ?callable $block, array $formatter_ids = [], ?callable $formatter = NULL): string {
    $etm = \Drupal::entityTypeManager();
    if (!isset($sandbox['queue'])) {
      $sandbox['counts'] = ['blocks' => 0, 'displays' => 0, 'overrides' => 0];
      if ($block && $etm->hasDefinition('block')) {
        foreach ($etm->getStorage('block')->loadByProperties(['plugin' => $block_id]) as $entity) {
          $settings = (array) $entity->get('settings');
          $new = $block($settings);
          if ($new !== NULL && $new !== $settings) {
            $entity->set('settings', $new)->save();
            $sandbox['counts']['blocks']++;
          }
        }
      }
      if ($etm->hasDefinition('entity_view_display')) {
        foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
          $changed = FALSE;
          if ($formatter) {
            foreach ($display->getComponents() as $name => $component) {
              if (in_array($component['type'] ?? '', $formatter_ids, TRUE)) {
                $new = $formatter((array) ($component['settings'] ?? []));
                if ($new !== NULL && $new !== ($component['settings'] ?? [])) {
                  $component['settings'] = $new;
                  $display->setComponent($name, $component);
                  $changed = TRUE;
                }
              }
            }
          }
          $sections = $display->getThirdPartySetting('layout_builder', 'sections', []);
          if ($sections && static::updateSections($sections, $block_id, $block, $formatter_ids, $formatter)) {
            $display->setThirdPartySetting('layout_builder', 'sections', $sections);
            $changed = TRUE;
          }
          if ($changed) {
            $display->save();
            $sandbox['counts']['displays']++;
          }
        }
      }
      $sandbox['queue'] = [];
      $map = \Drupal::service('entity_field.manager')->getFieldMapByFieldType('layout_section');
      foreach ($map as $entity_type_id => $fields) {
        if (!isset($fields['layout_builder__layout']) || !$etm->hasDefinition($entity_type_id)) {
          continue;
        }
        $ids = $etm->getStorage($entity_type_id)->getQuery()
          ->accessCheck(FALSE)
          ->exists('layout_builder__layout')
          ->execute();
        foreach ($ids as $id) {
          $sandbox['queue'][] = [$entity_type_id, $id];
        }
      }
      $sandbox['total'] = count($sandbox['queue']);
    }
    foreach (array_splice($sandbox['queue'], 0, static::BATCH) as [$entity_type_id, $id]) {
      $sandbox['counts']['overrides'] += static::updateOverride((string) $entity_type_id, $id, $block_id, $block, $formatter_ids, $formatter);
    }
    $sandbox['#finished'] = empty($sandbox['queue']) ? 1 : 1 - count($sandbox['queue']) / max(1, $sandbox['total']);
    return sprintf('Updated %d block layout block(s), %d entity view display(s) and %d Layout Builder override(s).', $sandbox['counts']['blocks'], $sandbox['counts']['displays'], $sandbox['counts']['overrides']);
  }

  /**
   * Rewrites the Layout Builder override of one entity.
   *
   * The default revision and, when newer, the latest revision are updated in
   * place (no new revision).
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param int|string $id
   *   The entity ID.
   * @param string $block_id
   *   The block plugin ID.
   * @param callable|null $block
   *   Rewrites one block configuration.
   * @param string[] $formatter_ids
   *   Formatter plugin IDs.
   * @param callable|null $formatter
   *   Rewrites one formatter settings array.
   *
   * @return int
   *   The number of revisions saved.
   */
  protected static function updateOverride(string $entity_type_id, int|string $id, string $block_id, ?callable $block, array $formatter_ids, ?callable $formatter): int {
    $storage = \Drupal::entityTypeManager()->getStorage($entity_type_id);
    $default = $storage->load($id);
    if ($default === NULL) {
      return 0;
    }
    $entities = [$default];
    if ($default instanceof RevisionableInterface && $storage instanceof RevisionableStorageInterface) {
      $latest = $storage->getLatestRevisionId($id);
      if ($latest && $latest != $default->getRevisionId()) {
        $entities[] = $storage->loadRevision($latest);
      }
    }
    $saved = 0;
    foreach (array_filter($entities) as $entity) {
      if (!$entity instanceof FieldableEntityInterface || !$entity->hasField('layout_builder__layout')) {
        continue;
      }
      $items = $entity->get('layout_builder__layout');
      if (!$items instanceof SectionListInterface) {
        continue;
      }
      $sections = $items->getSections();
      if (static::updateSections($sections, $block_id, $block, $formatter_ids, $formatter)) {
        $entity->set('layout_builder__layout', $sections);
        if ($entity instanceof RevisionableInterface) {
          $entity->setNewRevision(FALSE);
        }
        if (method_exists($entity, 'setSyncing')) {
          $entity->setSyncing(TRUE);
        }
        $entity->save();
        $saved++;
      }
    }
    return $saved;
  }

  /**
   * Updates the components of a list of sections.
   *
   * @param array $sections
   *   Section objects (\Drupal\layout_builder\Section) or section arrays.
   * @param string $block_id
   *   The block plugin id.
   * @param callable|null $block
   *   Block configuration callback.
   * @param string[] $formatter_ids
   *   Formatter plugin ids.
   * @param callable|null $formatter
   *   Formatter settings callback.
   *
   * @return bool
   *   Whether anything changed.
   */
  public static function updateSections(array &$sections, string $block_id, ?callable $block, array $formatter_ids, ?callable $formatter): bool {
    $changed = FALSE;
    foreach ($sections as &$section) {
      if (is_object($section) && method_exists($section, 'getComponents')) {
        foreach ($section->getComponents() as $component) {
          $configuration = $component->get('configuration');
          $new = static::updateComponent((array) $configuration, $block_id, $block, $formatter_ids, $formatter);
          if ($new !== NULL) {
            $component->setConfiguration($new);
            $changed = TRUE;
          }
        }
        continue;
      }
      foreach ($section['components'] ?? [] as $uuid => $component) {
        $new = static::updateComponent((array) ($component['configuration'] ?? []), $block_id, $block, $formatter_ids, $formatter);
        if ($new !== NULL) {
          $section['components'][$uuid]['configuration'] = $new;
          $changed = TRUE;
        }
      }
    }
    unset($section);
    return $changed;
  }

  /**
   * Updates one Layout Builder component configuration.
   *
   * @return array|null
   *   The new configuration, or NULL when unchanged.
   */
  protected static function updateComponent(array $configuration, string $block_id, ?callable $block, array $formatter_ids, ?callable $formatter): ?array {
    $id = (string) ($configuration['id'] ?? '');
    if ($block && $block_id !== '' && $id === $block_id) {
      $new = $block($configuration);
      return $new !== NULL && $new !== $configuration ? $new : NULL;
    }
    if ($formatter && str_starts_with($id, 'field_block:') && in_array($configuration['formatter']['type'] ?? '', $formatter_ids, TRUE)) {
      $settings = (array) ($configuration['formatter']['settings'] ?? []);
      $new = $formatter($settings);
      if ($new !== NULL && $new !== $settings) {
        $configuration['formatter']['settings'] = $new;
        return $configuration;
      }
    }
    return NULL;
  }

  /**
   * Moves a visible block title into the heading settings.
   *
   * Used for blocks that printed the core block title: the title becomes
   * the component heading (H2, as core printed it) and the core title is
   * hidden, so the page shows the same text once.
   */
  public static function moveBlockLabel(array $configuration, array $heading): array {
    $visible = ($configuration['label_display'] ?? '0') === 'visible' || ($configuration['label_display'] ?? '0') === TRUE;
    $label = trim((string) ($configuration['label'] ?? ''));
    if ($visible && $label !== '' && trim((string) ($heading['heading'] ?? '')) === '') {
      $heading['heading'] = $label;
      $heading['heading_level'] = '2';
      $configuration['label_display'] = '0';
    }
    $configuration['heading'] = HeadingSettings::normalizeHeading($heading);
    return $configuration;
  }

}
