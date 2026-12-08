<?php

/**
 * @file
 * Puts real email addresses back where content has Cloudflare's scrambled ones.
 *
 * Usage:
 *   drush php:script scripts/meck-email-protection-fix.php -- --dry-run
 *   drush php:script scripts/meck-email-protection-fix.php
 *   drush cr
 *
 * The live sites sit behind Cloudflare, which rewrites every email address
 * in a page into a /cdn-cgi/l/email-protection link showing
 * "[email protected]". Content copied from a live page brought that along,
 * and on Stage (and later prod) nothing turns it back, so the link is dead.
 *
 * What it changes, in the default revision of nodes, custom blocks, taxonomy
 * terms and menu links (text, link and Layout Builder fields, block settings
 * inside layouts included) and in placed blocks' settings:
 * - a link to .../cdn-cgi/l/email-protection#<code> becomes mailto:<address>
 *   (the code holds the address), and "[email protected]" inside it becomes
 *   the address;
 * - a Cloudflare span (data-cfemail) becomes the address;
 * - "[email protected]" with no code left gets the address listed for this
 *   site in scripts/data/meck-email-fixes.yml (matched by the text around
 *   it); a coded link is taken off such text.
 * Anything it cannot work out is listed and left as it is.
 *
 * The site is the first part of the address; --site=health picks another.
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
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-email-fixes.yml'));
$known = $data['sites'][$site] ?? [];
$placeholder = '\[email(?:&nbsp;|&\#160;|\x{00A0}|\s)protected\]';
$stats = ['links' => 0, 'text' => 0, 'left' => []];

// Cloudflare's code: hex bytes, the first is the key the rest are XORed with.
$decode = static function (string $hex): string {
  $bytes = @hex2bin($hex);
  if ($bytes === FALSE || strlen($bytes) < 4) {
    return '';
  }
  $out = '';
  for ($i = 1, $n = strlen($bytes); $i < $n; $i++) {
    $out .= chr(ord($bytes[$i]) ^ ord($bytes[0]));
  }
  // An address, with an optional ?subject=... the link carried.
  return preg_match('/^[^\s@<>"\']+@[^\s@<>"\'?]+\.[^\s<>"\']+$/', $out) ? $out : '';
};
$squeeze = static fn (string $text): string => mb_strtolower(preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));

$fix = static function (string $value) use ($decode, $squeeze, $known, $placeholder, &$stats): string {
  if (stripos($value, 'email-protection') === FALSE && stripos($value, 'cfemail') === FALSE && !preg_match("/$placeholder/u", $value)) {
    return $value;
  }
  // 1. Links that still carry the code.
  $value = preg_replace_callback('~(?:https?:)?(?://[^/"\'\s<>]+)?/cdn-cgi/l/email-protection\#([0-9a-f]+)~i', static function (array $m) use ($decode, &$stats): string {
    $address = $decode($m[1]);
    if ($address === '') {
      return $m[0];
    }
    $stats['links']++;
    return 'mailto:' . $address;
  }, $value);
  // 2. Cloudflare's own span or link around the text.
  $value = preg_replace_callback('~<(span|a)\b[^>]*\bdata-cfemail="([0-9a-f]+)"[^>]*>.*?</\1>~is', static function (array $m) use ($decode, &$stats): string {
    $address = $decode($m[2]);
    if ($address === '') {
      return $m[0];
    }
    $stats['text']++;
    return htmlspecialchars(explode('?', $address)[0]);
  }, $value);
  // 3. "[email protected]" as the text of a mailto link: show the address.
  $value = preg_replace_callback("~(<a\b[^>]*\bhref=\"mailto:([^\"?]+)[^\"]*\"[^>]*>\s*(?:<span>)?)$placeholder((?:</span>)?\s*</a>)~iu", static function (array $m) use (&$stats): string {
    $stats['text']++;
    return $m[1] . $m[2] . $m[3];
  }, $value);
  // 4. A link with no code left around the text: take the link off.
  $value = preg_replace("~<a\b[^>]*/cdn-cgi/l/email-protection\"[^>]*>\s*($placeholder)\s*</a>~iu", '$1', $value);
  // 5. Text with no code left: the address listed for this site.
  $offset = 0;
  while (preg_match("/$placeholder/u", $value, $m, PREG_OFFSET_CAPTURE, $offset)) {
    [$found, $at] = $m[0];
    $before = $squeeze(substr($value, 0, $at));
    $after = $squeeze(substr($value, $at + strlen($found)));
    $address = '';
    foreach ($known as $entry) {
      $b = (string) $entry['before'];
      $a = (string) $entry['after'];
      $tail = mb_substr($before, -min(mb_strlen($before), mb_strlen($b)));
      $head = mb_substr($after, 0, min(mb_strlen($after), mb_strlen($a)));
      $before_ok = $tail !== '' && str_ends_with($b, $tail);
      $after_ok = $head !== '' && str_starts_with($a, $head);
      // Both sides agree, or one side is missing in this field and the
      // other matches on at least 12 characters.
      if (($before_ok && $after_ok) || ($before_ok && $head === '' && mb_strlen($tail) >= 12) || ($after_ok && $tail === '' && mb_strlen($head) >= 12)
        || ($before_ok && mb_strlen($tail) >= 20) ) {
        $address = (string) $entry['email'];
        break;
      }
    }
    if ($address === '') {
      $stats['left'][] = trim(mb_substr(html_entity_decode(strip_tags(substr($value, max(0, $at - 80), 80 + strlen($found) + 40)), ENT_QUOTES | ENT_HTML5), 0, 140));
      $offset = $at + strlen($found);
      continue;
    }
    $value = substr($value, 0, $at) . $address . substr($value, $at + strlen($found));
    $stats['text']++;
    $offset = $at + strlen($address);
  }
  if (preg_match('~/cdn-cgi/l/email-protection~i', $value)) {
    $stats['left'][] = 'link with no code: ' . trim(mb_substr(strip_tags($value), 0, 100));
  }
  return $value;
};

$walk = static function ($item) use (&$walk, $fix) {
  if (is_string($item)) {
    return $fix($item);
  }
  if (is_array($item)) {
    foreach ($item as $key => $child) {
      $item[$key] = $walk($child);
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
            $after = $walk($before);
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
foreach (array_unique($stats['left']) as $line) {
  echo "  LEFT (no address known): $line\n";
}
echo ($dry ? 'Dry run: ' : 'Done: ') . count($changed) . ' item(s), ' . $stats['links'] . ' link(s) and ' . $stats['text'] . ' text address(es)' . ($dry ? ' would be fixed' : ' fixed') . '; ' . count(array_unique($stats['left'])) . " left.\n";
