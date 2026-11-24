<?php

declare(strict_types=1);

namespace Drupal\meck_fontawesome;

use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\field\Entity\FieldStorageConfig;

/**
 * Visits every saved copy of a block plugin's settings, for update hooks.
 *
 * Places: Block layout blocks (block config entities), Layout Builder
 * defaults (entity view displays) and Layout Builder overrides (the current
 * revision of each entity with its own layout; no new revision is made and
 * no older revision is touched). Runs in batches through $sandbox.
 *
 * $map(array $configuration): [?array $new_configuration, array $pairs]
 * returns the new settings to save (NULL = leave as is) and the icons it saw
 * as [name, style] pairs. Nothing is ever deleted.
 */
final class Usage {

  /**
   * Entities per pass.
   */
  public const PER_PASS = 25;

  /**
   * One batch step. Sets $sandbox['#finished'].
   */
  public static function walk(string $plugin, callable $map, array &$sandbox): void {
    $etm = \Drupal::entityTypeManager();
    if (!isset($sandbox['queue'])) {
      $sandbox['pairs'] = [];
      $sandbox['counts'] = ['blocks' => 0, 'defaults' => 0, 'overrides' => 0, 'changed' => 0];
      $sandbox['queue'] = [];
      foreach ($etm->getStorage('block')->getQuery()->accessCheck(FALSE)->condition('plugin', $plugin)->execute() as $id) {
        $sandbox['queue'][] = ['block', (string) $id];
      }
      if (\Drupal::moduleHandler()->moduleExists('layout_builder')) {
        foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
          if ($display->getThirdPartySetting('layout_builder', 'sections')) {
            $sandbox['queue'][] = ['display', (string) $display->id()];
          }
        }
        foreach ($etm->getDefinitions() as $type => $def) {
          if (!$def->entityClassImplements(FieldableEntityInterface::class) || !FieldStorageConfig::loadByName($type, 'layout_builder__layout')) {
            continue;
          }
          $ids = $etm->getStorage($type)->getQuery()->accessCheck(FALSE)->exists('layout_builder__layout')->execute();
          foreach ($ids as $id) {
            $sandbox['queue'][] = [$type, (string) $id];
          }
        }
      }
      $sandbox['total'] = count($sandbox['queue']);
      $sandbox['done'] = 0;
    }
    $batch = array_splice($sandbox['queue'], 0, self::PER_PASS);
    foreach ($batch as [$kind, $id]) {
      if ($kind === 'block') {
        $block = $etm->getStorage('block')->load($id);
        if ($block) {
          $sandbox['counts']['blocks']++;
          [$new, $pairs] = $map((array) $block->get('settings'));
          array_push($sandbox['pairs'], ...$pairs);
          if ($new !== NULL) {
            $block->set('settings', $new)->save();
            $sandbox['counts']['changed']++;
          }
        }
      }
      elseif ($kind === 'display') {
        $display = $etm->getStorage('entity_view_display')->load($id);
        if ($display && static::sections($display->getThirdPartySetting('layout_builder', 'sections') ?: [], $plugin, $map, $sandbox, 'defaults')) {
          $display->save();
          $sandbox['counts']['changed']++;
        }
      }
      else {
        $entity = $etm->getStorage($kind)->load($id);
        if ($entity instanceof FieldableEntityInterface && $entity->hasField('layout_builder__layout') && !$entity->get('layout_builder__layout')->isEmpty()) {
          $sections = $entity->get('layout_builder__layout')->getSections();
          if (static::sections($sections, $plugin, $map, $sandbox, 'overrides')) {
            $entity->get('layout_builder__layout')->setValue($sections);
            if (method_exists($entity, 'setNewRevision')) {
              $entity->setNewRevision(FALSE);
            }
            if (method_exists($entity, 'setSyncing')) {
              $entity->setSyncing(TRUE);
            }
            $entity->save();
            $sandbox['counts']['changed']++;
          }
        }
      }
      $sandbox['done']++;
    }
    $sandbox['#finished'] = $sandbox['total'] ? $sandbox['done'] / $sandbox['total'] : 1;
    if ($sandbox['queue'] === []) {
      $sandbox['#finished'] = 1;
    }
  }

  /**
   * Maps the plugin's components in a list of sections (objects, in place).
   *
   * @return bool
   *   TRUE when a component's settings changed.
   */
  protected static function sections(array $sections, string $plugin, callable $map, array &$sandbox, string $count): bool {
    $changed = FALSE;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() !== $plugin) {
          continue;
        }
        $sandbox['counts'][$count]++;
        [$new, $pairs] = $map($component->get('configuration'));
        array_push($sandbox['pairs'], ...$pairs);
        if ($new !== NULL) {
          $component->setConfiguration($new);
          $changed = TRUE;
        }
      }
    }
    return $changed;
  }

  /**
   * The update message once the walk is done; adopts the icons on www.
   */
  public static function finish(string $component, array &$sandbox): string {
    $pairs = [];
    foreach ($sandbox['pairs'] as [$name, $style]) {
      $pairs[$name . '|' . $style] = [$name, $style];
    }
    /** @var \Drupal\meck_fontawesome\AllowedList $allowed */
    $allowed = \Drupal::service('meck_fontawesome.allowed');
    $catalog = \Drupal::service('meck_fontawesome.catalog');
    $result = $allowed->adopt(array_values($pairs));
    $missing = array_values(array_unique(array_filter(array_column($pairs, 0), static fn(string $n): bool => $catalog->icon($n) === NULL)));
    $c = $sandbox['counts'];
    $msg = sprintf('%s: %d Block layout block(s), %d Layout Builder default(s), %d override(s) checked; %d saved with mapped values (nothing deleted); %d icon(s) in use.', $component, $c['blocks'], $c['defaults'], $c['overrides'], $c['changed'], count($pairs));
    if ($allowed->isSource()) {
      $msg .= sprintf(' Added to www\'s allowed list: %d.', count($result));
    }
    elseif ($result) {
      $msg .= sprintf(' Not on www\'s list yet (kept and still shown): %s.', implode(', ', array_map(static fn(array $p): string => $p[0] . ' (' . $p[1] . ')', $result)));
    }
    if ($missing) {
      $msg .= ' Not in the installed font files (kept as saved, shown once the files have them): ' . implode(', ', $missing) . '.';
    }
    \Drupal::logger('meck_fontawesome')->notice($msg);
    return $msg;
  }

}
