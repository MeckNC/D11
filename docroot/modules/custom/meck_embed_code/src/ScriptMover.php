<?php

declare(strict_types=1);

namespace Drupal\meck_embed_code;

use Drupal\layout_builder\SectionComponent;

/**
 * Moves Meck Text blocks that hold a <script> into Embed code blocks.
 *
 * CKEditor removes scripts when such a Meck Text block is opened and saved;
 * an Embed code block keeps them. Each block keeps its place, label and
 * visibility. Saved layouts (node overrides and content type defaults) are
 * changed; open Layout Builder drafts are left alone. Safe to run again.
 */
final class ScriptMover {

  /**
   * TRUE when a Meck Text component holds a script.
   */
  public static function isScriptText(SectionComponent $component): bool {
    $c = $component->get('configuration');
    return ($c['id'] ?? '') === 'meck_text' && preg_match('/<script\b/i', (string) ($c['data']['text']['value'] ?? '')) === 1;
  }

  /**
   * The Embed code configuration for a Meck Text component.
   */
  public static function convert(array $c): array {
    return [
      'id' => 'meck_embed_code',
      'label' => (string) ($c['label'] ?? 'Embed code') ?: 'Embed code',
      'label_display' => '0',
      'provider' => 'meck_embed_code',
      'code' => (string) ($c['data']['text']['value'] ?? ''),
      'note' => 'Moved from a Meck Text block (Dec. 2026).',
    ] + array_intersect_key($c, array_flip(['context_mapping', 'meck_hide']));
  }

  /**
   * Converts the components in a list of sections. Returns how many.
   *
   * @param \Drupal\layout_builder\Section[] $sections
   */
  public static function sections(array $sections): int {
    $count = 0;
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        if (static::isScriptText($component)) {
          $component->setConfiguration(static::convert($component->get('configuration')));
          $count++;
        }
      }
    }
    return $count;
  }

  /**
   * Every node with a layout override, then every content type default.
   *
   * @return array{nodes: int, blocks: int, defaults: int}
   */
  public static function all(): array {
    $out = ['nodes' => 0, 'blocks' => 0, 'defaults' => 0];
    $db = \Drupal::database();
    if ($db->schema()->tableExists('node__layout_builder__layout')) {
      $ids = $db->select('node__layout_builder__layout', 'l')
        ->fields('l', ['entity_id'])
        ->condition($db->condition('OR')
          ->condition('layout_builder__layout_section', '%<script%', 'LIKE')
          ->condition('layout_builder__layout_section', '%&lt;script%', 'LIKE'))
        ->distinct()
        ->execute()
        ->fetchCol();
      $storage = \Drupal::entityTypeManager()->getStorage('node');
      foreach (array_chunk($ids, 25) as $chunk) {
        foreach ($storage->loadMultiple($chunk) as $node) {
          if (!$node->hasField('layout_builder__layout')) {
            continue;
          }
          $field = $node->get('layout_builder__layout');
          $n = static::sections($field->getSections());
          if ($n) {
            $field->setValue(array_map(static fn($s) => ['section' => $s], $field->getSections()));
            $node->setNewRevision(TRUE);
            $node->setRevisionLogMessage('Scripts moved from Meck Text into Embed code blocks.');
            $node->setSyncing(TRUE);
            $node->save();
            $out['nodes']++;
            $out['blocks'] += $n;
          }
        }
        $storage->resetCache($chunk);
      }
    }
    foreach (\Drupal::entityTypeManager()->getStorage('entity_view_display')->loadMultiple() as $display) {
      if (!$display->getThirdPartySetting('layout_builder', 'enabled')) {
        continue;
      }
      $sections = $display->getThirdPartySetting('layout_builder', 'sections', []);
      if ($sections && ($n = static::sections($sections))) {
        $display->setThirdPartySetting('layout_builder', 'sections', $sections)->save();
        $out['defaults'] += $n;
      }
    }
    return $out;
  }

}
