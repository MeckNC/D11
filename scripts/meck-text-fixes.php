<?php

/**
 * @file
 * Content corrections from the GitHub issues list (Dec. 9, 2026): exact
 * text replacements and pages to unpublish, per site.
 *
 * Usage:
 *   drush php:script scripts/meck-text-fixes.php -- --dry-run
 *   drush php:script scripts/meck-text-fixes.php
 *   drush cr
 *
 * The list is scripts/data/meck-text-fixes.yml: for this site, "replace"
 * (exact text => new text, case-sensitive; HTML-encoded copies of the text,
 * such as &#x2019; for ’, are matched too) and "unpublish" (paths). The site
 * is the first part of the address; --site=aq picks another entry.
 *
 * It reads the default revision of nodes, custom blocks, taxonomy terms and
 * menu links (text, link and Layout Builder fields, block settings inside
 * layouts included) and placed blocks' settings. No new revision is made.
 * Safe to run again: a second run finds nothing.
 */

use Drupal\Core\Serialization\Yaml;
use Drupal\layout_builder\Section;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$site = explode('-', \Drupal::request()->getHost())[0];
foreach ($args as $arg) {
  if (str_starts_with((string) $arg, '--site=')) {
    $site = substr((string) $arg, 7);
  }
}
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-text-fixes.yml'));
$entry = $data['sites'][$site] ?? [];
$list = (array) ($entry['replace'] ?? []);
$unpublish = (array) ($entry['unpublish'] ?? []);
if (!$list && !$unpublish) {
  echo "Nothing to do: no text fixes listed for \"$site\".\n";
  return;
}
$counts = array_fill_keys(array_map('strval', array_keys($list)), 0);
$encode = static fn(string $text): string => str_replace(["\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}", "\u{A0}"], ['&#x2019;', '&#x2018;', '&#x201C;', '&#x201D;', '&#x2013;', '&#x2014;', '&#xA0;'], $text);

$fix = static function (string $value, bool $link_field) use ($list, &$counts, $encode): string {
  foreach ($list as $from => $to) {
    $from = (string) $from;
    foreach (array_unique([$from, $encode($from)]) as $variant) {
      if ($variant === '' || !str_contains($value, $variant)) {
        continue;
      }
      $counts[$from] += substr_count($value, $variant);
      $value = str_replace($variant, $variant === $from ? (string) $to : $encode((string) $to), $value);
    }
  }
  return $value;
};
$walk = static function ($item, bool $link_field = FALSE) use (&$walk, $fix) {
  if (is_string($item)) {
    return $fix($item, $link_field);
  }
  if (is_array($item)) {
    foreach ($item as $key => $child) {
      $item[$key] = $walk($child, $link_field && $key === 'uri' || $link_field && is_int($key));
    }
  }
  return $item;
};

$changed = [];
$manager = \Drupal::entityTypeManager();
foreach (['node', 'block_content', 'taxonomy_term', 'menu_link_content'] as $type) {
  if (!$manager->hasDefinition($type)) {
    continue;
  }
  $storage = $manager->getStorage($type);
  foreach (array_chunk($storage->getQuery()->accessCheck(FALSE)->execute(), 50) as $ids) {
    foreach ($storage->loadMultiple($ids) as $entity) {
      $dirty = FALSE;
      foreach ($entity->getTranslationLanguages() as $langcode => $language) {
        $translation = $entity->getTranslation($langcode);
        foreach ($translation->getFieldDefinitions() as $name => $definition) {
          $field_type = $definition->getType();
          if ($field_type === 'layout_section') {
            $sections = [];
            $touched = FALSE;
            foreach ($translation->get($name)->getSections() as $section) {
              $before = $section->toArray();
              $after = $walk($before);
              $touched = $touched || $after !== $before;
              $sections[] = Section::fromArray($after);
            }
            if ($touched) {
              $translation->set($name, $sections);
              $dirty = TRUE;
            }
          }
          elseif (in_array($field_type, ['text', 'text_long', 'text_with_summary', 'string', 'string_long', 'link'], TRUE)) {
            $before = $translation->get($name)->getValue();
            $after = $walk($before, $field_type === 'link');
            if ($after !== $before) {
              $translation->set($name, $after);
              $dirty = TRUE;
            }
          }
        }
      }
      if ($dirty) {
        $changed[] = "$type " . $entity->id() . ': ' . $entity->label();
        if (!$dry) {
          if ($entity instanceof \Drupal\Core\Entity\RevisionableInterface) {
            $entity->setNewRevision(FALSE);
          }
          $entity->setSyncing(TRUE);
          $entity->save();
        }
      }
    }
    $storage->resetCache($ids);
  }
}
foreach ($manager->getStorage('block')->loadMultiple() as $block) {
  $before = $block->get('settings');
  $after = $walk($before);
  if ($after !== $before) {
    $changed[] = 'placed block ' . $block->id();
    if (!$dry) {
      $block->set('settings', $after);
      $block->save();
    }
  }
}

foreach ($changed as $line) {
  echo '  ' . ($dry ? 'would fix ' : 'fixed ') . $line . "\n";
}
foreach ($counts as $from => $n) {
  echo "  $n x " . mb_substr($from, 0, 70) . ($n ? '' : ' (not found: already fixed, or only in an unpublished draft)') . "\n";
}
foreach ($unpublish as $path) {
  $internal = \Drupal::service('path_alias.manager')->getPathByAlias((string) $path);
  $node = preg_match('~^/node/(\d+)$~', $internal, $m) ? \Drupal\node\Entity\Node::load((int) $m[1]) : NULL;
  if (!$node) {
    echo "  unpublish $path: no page at that address\n";
    continue;
  }
  if (!$node->isPublished()) {
    echo "  unpublish $path: already unpublished (node {$node->id()})\n";
    continue;
  }
  echo '  ' . ($dry ? 'would unpublish' : 'unpublished') . " $path (node {$node->id()}: {$node->label()})\n";
  if (!$dry) {
    $node->setUnpublished();
    if ($node->hasField('moderation_state')) {
      $node->set('moderation_state', 'archived');
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Unpublished: test or template page (GitHub content issues, Dec. 9, 2026).');
    $node->save();
  }
}
echo ($dry ? 'Dry run: ' : 'Done: ') . count($changed) . ' item(s)' . ($dry ? ' would be fixed.' : ' fixed.') . "\n";
