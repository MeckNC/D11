<?php

/**
 * @file
 * Makes links to this site's own pages node links or relative paths.
 *
 * Usage (a dry run unless --apply is given):
 *   drush php:script scripts/meck-internal-links.php
 *   drush php:script scripts/meck-internal-links.php -- --apply
 *   drush cr
 *
 * A link is changed only when it has a full web address of this same site
 * (its live address or its own Acquia address) and goes to a published page
 * or a file that is here:
 *   - menu links and link fields: entity:node/12
 *   - component links: /node/12, as Meck LinkField saves a picked page
 *   - links and images in text: the page's current path, such as /services
 * A link that goes through a redirect to a page on this site gets that page.
 * ?query and #anchor are kept.
 *
 * Everything else is left as it is and listed with the reason: no such page,
 * unpublished page, redirect to another site, embed code, visible addresses.
 * Never touched: links to other county sites (separate sites, so they need
 * the full address), facility cards (matched by full address), and terms and
 * custom blocks (County's are copied to the other sites).
 *
 * It reads the default revision of nodes and menu links. No new revision is
 * made. Safe to run again. --site=aq picks another site's addresses.
 */

use Drupal\layout_builder\Section;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$site = explode('-', \Drupal::request()->getHost())[0];
foreach ($args as $arg) {
  if (str_starts_with((string) $arg, '--site=')) {
    $site = substr((string) $arg, 7);
  }
}

// This site's own addresses.
$hosts = [
  'county' => ['www.mecknc.gov', 'mecknc.gov', 'home.mecknc.gov', '250.mecknc.gov'],
  'parks' => ['parkandrec.mecknc.gov'],
  'hlc' => ['hl.mecknc.gov'],
  'afm' => ['afm.mecknc.gov'],
][$site] ?? [];
$data = json_decode((string) file_get_contents(DRUPAL_ROOT . '/../scripts/data/meo-sites.json'), TRUE);
foreach ($data['sites'] ?? [] as $row) {
  if ($row['key'] === $site) {
    $hosts[] = (string) parse_url($row['source'], PHP_URL_HOST);
  }
}
if (!$hosts) {
  echo "Nothing to do: no live address known for \"$site\".\n";
  return;
}
$hosts = array_map(static fn(string $h): string => preg_quote($h, '~'), $hosts);
$hosts[] = preg_quote($site, '~') . '-mecklenburgmeo(?:stage|dev|prod)\.prod\.acquia-sites\.com';
$base = '(?:https?:)?//(?:' . implode('|', $hosts) . ')(?::\d+)?';

$aliases = \Drupal::service('path_alias.manager');
$manager = \Drupal::entityTypeManager();
$langcode = \Drupal::languageManager()->getDefaultLanguage()->getId();

// Where a path goes: ['node', id], ['front'], ['file', path] or
// ['left', reason]; third value: the redirect's own ?query#anchor.
$resolve = static function (string $path, int $depth = 0) use (&$resolve, $aliases, $manager, $langcode): array {
  $path = '/' . trim(rawurldecode($path), '/');
  if ($path === '/') {
    return ['front', ''];
  }
  if (str_starts_with($path, '/sites/')) {
    return is_file(DRUPAL_ROOT . $path) ? ['file', $path] : ['left', 'file not on this site'];
  }
  // A redirect wins over the page, as it does for a visitor.
  if ($manager->hasDefinition('redirect')) {
    $storage = $manager->getStorage('redirect');
    $ids = $storage->getQuery()->accessCheck(FALSE)->condition('redirect_source.path', ltrim($path, '/'))->execute();
    foreach ($storage->loadMultiple($ids) as $redirect) {
      if (($redirect->hasField('enabled') && !$redirect->get('enabled')->value) || $redirect->getSource()['query'] ?? []) {
        continue;
      }
      $uri = (string) ($redirect->getRedirect()['uri'] ?? '');
      if ($depth < 5 && preg_match('~^(?:internal:/|entity:)([^?#]*)(.*)$~', $uri, $m)) {
        $to = $resolve('/' . $m[1], $depth + 1);
        return $to[0] === 'left' ? $to : [$to[0], $to[1], $m[2] . ($to[2] ?? '')];
      }
      return ['left', 'redirects to ' . $uri];
    }
  }
  $system = $aliases->getPathByAlias($path, $langcode);
  if (preg_match('~^/node/(\d+)$~', $system, $m)) {
    $node = $manager->getStorage('node')->load($m[1]);
    return match (TRUE) {
      !$node => ['left', 'no such page'],
      !$node->isPublished() => ['left', 'unpublished page (node ' . $m[1] . ')'],
      default => ['node', $m[1]],
    };
  }
  return ['left', 'no such page'];
};

$log = [];
$left = [];
// The new address for a full address, or NULL to leave it.
// $style: 'uri' (link fields), 'node' (component links) or 'path' (text).
$convert = static function (string $url, string $style) use ($base, $resolve, $aliases, $langcode, &$log): ?string {
  if (!preg_match('~^' . $base . '(?<path>/[^?#]*)?(?<tail>(?:[?#].*)?)$~is', $url, $m)) {
    return NULL;
  }
  $to = $resolve($m['path'] !== '' ? $m['path'] : '/');
  if ($to[0] === 'left') {
    return NULL;
  }
  $tail = $m['tail'] !== '' ? $m['tail'] : ($to[2] ?? '');
  $new = match ($to[0]) {
    'front' => $style === 'uri' ? 'internal:/' : '/',
    'file' => ($style === 'uri' ? 'internal:' : '') . $m['path'],
    'node' => match ($style) {
      'uri' => 'entity:node/' . $to[1],
      'node' => '/node/' . $to[1],
      'path' => implode('/', array_map('rawurlencode', explode('/', $aliases->getAliasByPath('/node/' . $to[1], $langcode)))),
    },
  } . $tail;
  $log[] = [$url, $new];
  return $new;
};
// One string: the whole value is an address, or it is HTML with links.
$fix = static function (string $value, string $style) use ($base, $convert): string {
  if (!str_contains($value, '//')) {
    return $value;
  }
  if (preg_match('~^\s*' . $base . '(?:[/?#][^\s<>"\']*)?\s*$~i', $value)) {
    return $convert(trim($value), $style) ?? $value;
  }
  return preg_replace_callback('~(<(?:a|area|img)\b[^>]*?\s(?:href|src)\s*=\s*)(["\'])(.*?)\2~is', static function (array $m) use ($convert): string {
    $new = $convert(trim(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5)), 'path');
    return $new === NULL ? $m[0] : $m[1] . $m[2] . htmlspecialchars($new, ENT_QUOTES | ENT_HTML5) . $m[2];
  }, $value) ?? $value;
};
// Own addresses still in a string, with the reason.
$note = static function (string $value, string $where, ?string $reason = NULL) use ($base, $resolve, &$left): void {
  preg_match_all('~' . $base . '(/[^\s<>"\'?#\\\\]*)?[^\s<>"\'\\\\]*~i', str_replace('\/', '/', $value), $found, PREG_SET_ORDER);
  foreach ($found as $m) {
    $to = $resolve(html_entity_decode($m[1] ?? '/', ENT_QUOTES | ENT_HTML5) ?: '/');
    $left[] = [$where, $m[0], $reason ?? ($to[0] === 'left' ? $to[1] : 'not a link (visible text or code)')];
  }
};
$walk = static function ($item, string $style, string $where, ?string $skip = NULL) use (&$walk, $fix, $note) {
  if (is_string($item)) {
    $new = $skip === NULL ? $fix($item, $style) : $item;
    $note($new, $where, $skip);
    return $new;
  }
  if (is_array($item)) {
    foreach ($item as $key => $child) {
      $item[$key] = $walk($child, $style, $where, $skip);
    }
  }
  return $item;
};
$skips = [
  'meck_facility_cards' => 'facility card (matched by full address)',
  'meck_embed_code' => 'embed code',
];

$items = 0;
foreach (['node', 'menu_link_content'] as $type) {
  if (!$manager->hasDefinition($type)) {
    continue;
  }
  $storage = $manager->getStorage($type);
  foreach (array_chunk($storage->getQuery()->accessCheck(FALSE)->execute(), 50) as $ids) {
    foreach ($storage->loadMultiple($ids) as $entity) {
      $dirty = FALSE;
      $log = [];
      $name_of = "$type " . $entity->id() . ': ' . $entity->label();
      foreach ($entity->getTranslationLanguages() as $code => $language) {
        $translation = $entity->getTranslation($code);
        foreach ($translation->getFieldDefinitions() as $name => $definition) {
          $field_type = $definition->getType();
          if ($definition->isComputed() || $name === 'revision_log' || $name === 'revision_log_message') {
            continue;
          }
          if ($field_type === 'layout_section') {
            $sections = [];
            $touched = FALSE;
            foreach ($translation->get($name)->getSections() as $section) {
              $before = $after = $section->toArray();
              foreach ($after['components'] as $uuid => $component) {
                $plugin = (string) ($component['configuration']['id'] ?? '');
                $after['components'][$uuid]['configuration'] = $walk($component['configuration'], 'node', "$name_of [$plugin]", $skips[$plugin] ?? NULL);
              }
              $touched = $touched || $after !== $before;
              $sections[] = Section::fromArray($after);
            }
            if ($touched) {
              $translation->set($name, $sections);
              $dirty = TRUE;
            }
          }
          elseif (in_array($field_type, ['text', 'text_long', 'text_with_summary', 'link'], TRUE)) {
            $before = $translation->get($name)->getValue();
            $after = $before;
            foreach ($after as $delta => $value) {
              // Only the address or the text, never a link's options.
              foreach ($field_type === 'link' ? ['uri'] : ['value', 'summary'] as $property) {
                if (is_string($value[$property] ?? NULL)) {
                  $after[$delta][$property] = $walk($value[$property], $field_type === 'link' ? 'uri' : 'path', "$name_of [$name]");
                }
              }
            }
            if ($after !== $before) {
              $translation->set($name, $after);
              $dirty = TRUE;
            }
          }
        }
      }
      if ($dirty) {
        $items++;
        $total = ($total ?? 0) + count($log);
        echo ($apply ? 'fixed ' : 'would fix ') . $name_of . ' (' . count($log) . ")\n";
        foreach ($log as [$from, $to]) {
          echo "    $from  =>  $to\n";
        }
        if ($apply) {
          $entity->setNewRevision(FALSE);
          $entity->setSyncing(TRUE);
          $entity->save();
        }
      }
    }
    $storage->resetCache($ids);
  }
}
foreach ($left as [$where, $url, $reason]) {
  echo "left $where: $url ($reason)\n";
}
echo ($apply ? 'Done: ' : 'Dry run, nothing saved: ') . ($total ?? 0) . " link(s) in $items item(s)" . ($apply ? ' fixed' : ' would be fixed') . ', ' . count($left) . " left as is.\n";
