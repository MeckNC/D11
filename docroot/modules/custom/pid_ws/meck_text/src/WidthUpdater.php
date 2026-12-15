<?php

declare(strict_types=1);

namespace Drupal\meck_text;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\Core\Entity\SynchronizableInterface;
use Drupal\layout_builder\Entity\LayoutEntityDisplayInterface;

/**
 * Sets saved Meck Text blocks to 100% of their column, except on news (1.3.0).
 *
 * Covers placed blocks, default layouts and every Layout Builder field (the
 * default revision and a newer draft, updated in place). On news a block
 * keeps the width it shows: one saved with no width gets Reading width
 * written down, because the fallback is now 100%. The widths replaced are
 * kept in the RECORD key-value collection, so they can be put back.
 */
final class WidthUpdater {

  /**
   * Entities per batch pass.
   */
  public const BATCH = 25;

  /**
   * Key-value collection: "type:id:revision" => [block uuid => old width].
   *
   * An old width of '' means none was saved (it showed at Reading width).
   */
  public const RECORD = 'meck_text.widths_before_1_3_0';

  /**
   * Runs one batch pass.
   */
  public static function run(array &$sandbox): string {
    $etm = \Drupal::entityTypeManager();
    if (!isset($sandbox['queue'])) {
      $sandbox['count'] = 0;
      $sandbox['queue'] = [];
      static::config($sandbox['count']);
      foreach (\Drupal::service('entity_field.manager')->getFieldMapByFieldType('layout_section') as $type => $fields) {
        foreach (array_keys($fields) as $field) {
          $ids = $etm->getStorage($type)->getQuery()->accessCheck(FALSE)->exists($field)->execute();
          // A draft may have a layout when the published revision has none.
          if ($etm->getDefinition($type)->isRevisionable()) {
            $ids += $etm->getStorage($type)->getQuery()->latestRevision()->accessCheck(FALSE)->exists($field)->execute();
          }
          foreach (array_unique($ids) as $id) {
            $sandbox['queue'][] = [$type, $field, $id];
          }
        }
      }
      $sandbox['total'] = count($sandbox['queue']);
    }
    foreach (array_splice($sandbox['queue'], 0, static::BATCH) as [$type, $field, $id]) {
      $sandbox['count'] += static::entity($type, $field, $id);
    }
    $sandbox['#finished'] = $sandbox['queue'] ? 1 - count($sandbox['queue']) / $sandbox['total'] : 1;
    return sprintf('Meck Text: %d saved block(s) updated (100%% width; blocks on news keep the width they had).', $sandbox['count']);
  }

  /**
   * The new width of a saved block, or NULL when it stays as it is.
   */
  public static function newWidth(array $configuration, bool $news): ?string {
    $saved = (string) ($configuration['data']['width'] ?? '');
    if ($news) {
      return isset(TextData::WIDTHS[$saved]) ? NULL : 'reading';
    }
    return $saved === '100' ? NULL : '100';
  }

  /**
   * Placed blocks and default layouts.
   */
  private static function config(int &$count): void {
    $etm = \Drupal::entityTypeManager();
    foreach ($etm->getStorage('block')->loadByProperties(['plugin' => 'meck_text']) as $block) {
      $settings = $block->get('settings');
      $width = static::newWidth($settings, FALSE);
      if ($width !== NULL) {
        static::record('block:' . $block->id(), ['settings' => (string) ($settings['data']['width'] ?? '')]);
        $settings['data']['width'] = $width;
        $block->set('settings', $settings)->save();
        $count++;
      }
    }
    foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
      if (!$display instanceof LayoutEntityDisplayInterface || !$display->isLayoutBuilderEnabled()) {
        continue;
      }
      $news = $display->getTargetEntityTypeId() === 'node' && TextData::isNews($display->getTargetBundle());
      $old = static::sections($display->getSections(), $news);
      if ($old) {
        static::record('entity_view_display:' . $display->id(), $old);
        $display->save();
        $count += count($old);
      }
    }
  }

  /**
   * One entity: its default revision and a newer draft.
   */
  private static function entity(string $type, string $field, int|string $id): int {
    $storage = \Drupal::entityTypeManager()->getStorage($type);
    $default = $storage->load($id);
    if (!$default instanceof ContentEntityInterface) {
      return 0;
    }
    $revisions = [$default];
    if ($storage instanceof RevisionableStorageInterface && $default->getEntityType()->isRevisionable()) {
      $latest = $storage->getLatestRevisionId($id);
      if ($latest && $latest != $default->getRevisionId()) {
        $revisions[] = $storage->loadRevision($latest);
      }
    }
    $news = $type === 'node' && TextData::isNews($default->bundle());
    $count = 0;
    foreach (array_filter($revisions) as $revision) {
      $old = [];
      foreach (array_keys($revision->getTranslationLanguages()) as $langcode) {
        $translation = $revision->getTranslation($langcode);
        if (!$translation->hasField($field)) {
          continue;
        }
        $sections = $translation->get($field)->getSections();
        $changed = static::sections($sections, $news);
        if ($changed) {
          $translation->set($field, $sections);
          $old += $changed;
        }
      }
      if (!$old) {
        continue;
      }
      static::record("$type:$id:" . ($revision->getRevisionId() ?? 0), $old);
      if ($revision->getEntityType()->isRevisionable()) {
        $revision->setNewRevision(FALSE);
      }
      if ($revision instanceof SynchronizableInterface) {
        $revision->setSyncing(TRUE);
      }
      $revision->save();
      $count += count($old);
    }
    return $count;
  }

  /**
   * Updates the Meck Text blocks of some sections.
   *
   * @return string[]
   *   The old widths of the blocks changed, by component UUID.
   */
  private static function sections(array $sections, bool $news): array {
    $old = [];
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $uuid => $component) {
        $configuration = (array) $component->get('configuration');
        if (($configuration['id'] ?? '') !== 'meck_text') {
          continue;
        }
        $width = static::newWidth($configuration, $news);
        if ($width !== NULL) {
          $old[$uuid] = (string) ($configuration['data']['width'] ?? '');
          $configuration['data']['width'] = $width;
          $component->setConfiguration($configuration);
        }
      }
    }
    return $old;
  }

  /**
   * Keeps the old widths; a second run never overwrites the first record.
   */
  private static function record(string $key, array $old): void {
    $store = \Drupal::keyValue(static::RECORD);
    $store->set($key, $store->get($key, []) + $old);
  }

}
