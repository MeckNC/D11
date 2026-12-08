<?php

/**
 * @file
 * Replaces links that are broken on this site with the address that works.
 *
 * Usage:
 *   drush php:script scripts/meck-link-fixes.php -- --dry-run
 *   drush php:script scripts/meck-link-fixes.php
 *   drush cr
 *
 * The list is scripts/data/meck-link-fixes.yml: for this site, broken
 * address => the address to use. The site is the first part of the address
 * (aq-mecklenburgmeostage... is "aq"); --site=aq picks another entry.
 *
 * It reads the default revision of nodes, custom blocks, taxonomy terms and
 * menu links (text, link and Layout Builder fields, block settings inside
 * layouts included) and placed blocks' settings. Only the whole address is
 * replaced (with or without a closing slash), never part of a longer one.
 * No new revision is made. Safe to run again: a second run finds nothing.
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
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-link-fixes.yml'));
$list = $data['sites'][$site] ?? [];
if (!$list) {
  echo "Nothing to do: no link fixes listed for \"$site\".\n";
  return;
}
$patterns = [];
foreach ($list as $from => $to) {
  $from = rtrim((string) $from, '/');
  // The whole address: not after more of an address, not before more of one.
  $patterns[$from] = ['~(?<![\w/.:-])' . preg_quote($from, '~') . '/?(?=["\'\s<>)]|$)~i', (string) $to];
}
$counts = array_fill_keys(array_keys($patterns), 0);

$fix = static function (string $value, bool $link_field) use ($patterns, &$counts): string {
  foreach ($patterns as $from => [$pattern, $to]) {
    if (stripos($value, $from) === FALSE) {
      continue;
    }
    // A link field stores a path on this site as internal:/path.
    $new = ($link_field && str_starts_with($to, '/')) ? 'internal:' . $to : $to;
    $value = preg_replace_callback($pattern, static function () use ($new, $from, &$counts): string {
      $counts[$from]++;
      return $new;
    }, $value);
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
  echo "  $n x $from" . ($n ? '' : ' (not found: already fixed, or only in an unpublished draft)') . "\n";
}
echo ($dry ? 'Dry run: ' : 'Done: ') . count($changed) . ' item(s)' . ($dry ? ' would be fixed.' : ' fixed.') . "\n";
