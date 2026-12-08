<?php

/**
 * @file
 * Puts a live page's embedded code back on the copy of that page here.
 *
 *   drush php:script scripts/meck-embed-restore.php -- --source=https://health.mecknc.gov --only=/FreeLowCostClinics
 *   drush php:script scripts/meck-embed-restore.php -- --source=https://health.mecknc.gov --only=/smile,/support-hope --apply
 *
 * scripts/meck-www-sync.php leaves a live page's scripts, styles and widget
 * placeholders out ("an embedded script or widget (place by hand)"). This
 * reads the live page again and, for each Layout Builder block there that is
 * code, adds a block here holding that block exactly as the live site serves
 * it, one live block to one block here (data parts, styles, component and
 * placeholder each stay a block of their own):
 *
 *   - a block with a script: the whole block;
 *   - a block with only styles and no real text: the whole block;
 *   - a block with styles and text: its <style> elements only (the text is
 *     already here);
 *   - a placeholder (little or no text, an element whose id a script on the
 *     page uses): the whole block.
 *
 * Where the copy left a remnant of a code block here (the placeholder's
 * "Loading..." text, a code block's label, or script source showing as
 * text) the Embed code block replaces that Meck Text block. Otherwise it
 * goes after the block that precedes it on the live page, or at the top of
 * the page when nothing before it is here.
 *
 * --block=text (the default) puts the code in Meck Text blocks in the Full
 * HTML format, the way the components are installed on the live sites. A
 * block that breaks the component rules for a Full HTML field is reported
 * and not placed, and a tag written out in a script (in a string or comment,
 * where the editor would put line breaks around it) has its "<" written as
 * \x3C:
 *
 *   - it loads an outside file (script src, stylesheet link, @import);
 *   - it is over the size a Full HTML field saves (56,000 characters);
 *
 * --block=embed puts the code in Embed code blocks (meck_embed_code)
 * instead, which take any code and which CKEditor never opens. Note: when a
 * Meck Text block holding a script is opened and saved in CKEditor here, the
 * script can be removed; the Embed code block exists for that reason.
 *
 * A dry run unless --apply is given. Run again safely: code already here in
 * a Meck Text or Embed code block is skipped. --only= is required (one or
 * more page addresses); County form embeds (go.mecknc.gov) are left to the
 * sync.
 */

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

$args = $extra ?? [];
$source = '';
$only = [];
$apply = FALSE;
$as = 'text';
foreach ($args as $a) {
  if (str_starts_with($a, '--block=')) {
    $as = substr($a, 8);
  }
  elseif (str_starts_with($a, '--source=')) {
    $source = rtrim(substr($a, 9), '/');
  }
  elseif (str_starts_with($a, '--only=')) {
    $only = array_values(array_filter(array_map('trim', explode(',', substr($a, 7)))));
  }
  elseif ($a === '--apply') {
    $apply = TRUE;
  }
}
if (!preg_match('~^https://[a-z0-9.-]+\.mecknc\.gov$~', $source) || !$only) {
  echo "Give --source=https://<site>.mecknc.gov and --only=/page[,/page].\n";
  return;
}
if (!in_array($as, ['text', 'embed'], TRUE)) {
  echo "--block= is text (Meck Text, Full HTML) or embed (Embed code).\n";
  return;
}
$plugin = $as === 'text' ? 'meck_text' : 'meck_embed_code';
if (!\Drupal::service('plugin.manager.block')->hasDefinition($plugin)) {
  echo "There is no $plugin block on this site. Nothing done.\n";
  return;
}
$name = $as === 'text' ? 'Meck Text (Full HTML)' : 'Embed code';

// The component rules a block has to meet to go in a Full HTML field.
$broken = static function (string $code): array {
  $out = [];
  if (preg_match('~<script\b[^>]*\bsrc\s*=|<link\b[^>]*stylesheet|@import\b~i', $code)) {
    $out[] = 'loads an outside file';
  }
  if (strlen($code) > 56000) {
    $out[] = 'is over 56,000 characters';
  }
  return $out;
};
// A tag written out in a script (in a string or a comment) is rewritten by
// the editor, which breaks the script: its "<" becomes \x3C, the same
// character to JavaScript and no tag to the editor.
$hideTags = static fn(string $code): string => preg_replace_callback('~(<script\b[^>]*>)(.*?)(</script\s*>)~is', static function ($m) {
  $js = preg_replace('~^\s*(?://\s*)?<!--//--><!\[CDATA\[//\s*><!--\s*|\s*//--><!\]\]>\s*$~', "\n", $m[2]);
  return $m[1] . preg_replace('~<(?=/?[a-zA-Z][a-zA-Z0-9-]*(?:\s[^<>]*)?/?>|!--)~', '\\x3C', $js) . $m[3];
}, $code);

$norm = static fn(string $s): string => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5))));
$visible = static fn(string $html): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('~<!--.*?-->|<(script|style|noscript)\b.*?</\1\s*>~is', ' ', $html)), ENT_QUOTES | ENT_HTML5)));

// Cloudflare hides email addresses in the HTML it serves; put them back.
$cfDecode = static function (string $hex): string {
  $k = hexdec(substr($hex, 0, 2));
  $out = '';
  for ($i = 2; $i < strlen($hex); $i += 2) {
    $out .= chr(hexdec(substr($hex, $i, 2)) ^ $k);
  }
  return $out;
};
$uncloak = static function (string $html) use ($cfDecode): string {
  $html = preg_replace_callback('~href="/cdn-cgi/l/email-protection#([0-9a-f]+)"~i', fn($m) => 'href="mailto:' . htmlspecialchars($cfDecode($m[1])) . '"', $html);
  $html = preg_replace_callback('~<(span|a)\b[^>]*\bdata-cfemail="([0-9a-f]+)"[^>]*>.*?</\1>~is', fn($m) => htmlspecialchars($cfDecode($m[2])), $html);
  return preg_replace('~<script\b[^>]*email-decode\.min\.js[^>]*>\s*</script>~i', '', $html);
};

// The live page's Layout Builder blocks (the children of each region), in
// order, as the exact HTML served. Scripts and styles are read as one piece
// so tags inside them are not counted.
$liveBlocks = static function (string $html): array {
  $start = stripos($html, '<main');
  $end = strripos($html, '<footer');
  $main = substr($html, $start === FALSE ? 0 : $start, ($end ?: strlen($html)) - ($start ?: 0));
  $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
  preg_match_all('~<!--.*?-->|<(script|style)\b[^>]*>.*?</\1\s*>|<(/?)([a-zA-Z][a-zA-Z0-9-]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~s', $main, $tokens, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
  $depth = 0;
  $region = NULL;
  $child = NULL;
  $blocks = [];
  foreach ($tokens as $t) {
    [$raw, $pos] = $t[0];
    if (str_starts_with($raw, '<!--')) {
      continue;
    }
    $atomic = ($t[1][0] ?? '') !== '';
    $closing = !$atomic && ($t[2][0] ?? '') === '/';
    $tag = $atomic ? strtolower($t[1][0]) : strtolower($t[3][0]);
    $attrs = $atomic ? '' : ($t[4][0] ?? '');
    $selfclosed = $atomic || in_array($tag, $void, TRUE) || str_ends_with(rtrim($attrs), '/');
    if (!$closing) {
      if ($region !== NULL && $child === NULL && $depth === $region) {
        if ($selfclosed) {
          $blocks[] = $raw;
          continue;
        }
        $child = $pos;
      }
      elseif ($region === NULL && $tag === 'div' && preg_match('~\bclass\s*=\s*"[^"]*\bcolumn-\w+-region\b~', $attrs)) {
        $region = $depth + 1;
      }
      if (!$selfclosed) {
        $depth++;
      }
      continue;
    }
    if (in_array($tag, $void, TRUE)) {
      continue;
    }
    $depth = max(0, $depth - 1);
    if ($child !== NULL && $depth === $region) {
      $blocks[] = substr($main, $child, $pos + strlen($raw) - $child);
      $child = NULL;
    }
    elseif ($region !== NULL && $depth < $region) {
      $region = NULL;
    }
  }
  return $blocks;
};

// Every string in a component's settings, as plain text.
$componentText = static function (SectionComponent $c) use ($norm): string {
  $config = $c->get('configuration');
  unset($config['id'], $config['label'], $config['provider'], $config['label_display'], $config['note']);
  $out = '';
  array_walk_recursive($config, static function ($v, $k) use (&$out) {
    if (is_string($v) && !in_array($k, ['format', 'bg_color', 'text_color'], TRUE)) {
      $out .= ' ' . $v;
    }
  });
  return $norm($out);
};

$http = \Drupal::httpClient();
$aliases = \Drupal::service('path_alias.manager');
$uuid = \Drupal::service('uuid');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$host = preg_replace('~^https?://~', '', $source);
$total = 0;
$skipped = 0;
// A section is saved in one blob field (64 KB in MySQL).
$limit = 60000;

foreach ($only as $path) {
  $path = '/' . ltrim($path, '/');
  echo "\n$path\n";
  $internal = $aliases->getPathByAlias($path);
  if (!preg_match('~^/node/(\d+)$~', $internal, $m) || !($node = $storage->load((int) $m[1]))) {
    echo "  No page at this address here. Skipped.\n";
    continue;
  }
  if (!$node->hasField('layout_builder__layout')) {
    echo "  This page has no layout. Skipped.\n";
    continue;
  }
  try {
    $html = (string) $http->get($source . str_replace('%2F', '/', rawurlencode($path)), ['timeout' => 90])->getBody();
  }
  catch (\Throwable $e) {
    echo "  The live page did not answer (" . $e->getMessage() . "). Skipped.\n";
    continue;
  }
  $blocks = $liveBlocks($html);
  $scripts = '';
  foreach ($blocks as $b) {
    if (preg_match_all('~<script\b[^>]*>(.*?)</script\s*>~is', $b, $sm)) {
      $scripts .= ' ' . implode(' ', $sm[1]);
    }
  }
  $scripts_norm = $norm($scripts);

  // Sort the live blocks into code and content.
  $items = [];
  foreach ($blocks as $b) {
    $b = $uncloak($b);
    $inner = preg_match('~^<div>(.*)</div>$~s', trim($b), $w) ? trim($w[1]) : trim($b);
    $text = $visible($b);
    $has_script = (bool) preg_match('~<script\b(?![^>]*(?:go\.mecknc\.gov|email-decode))~i', $b);
    $has_style = (bool) preg_match('~<style\b~i', $b);
    $code = NULL;
    $kind = '';
    if ($has_script) {
      [$code, $kind] = [$inner, 'script'];
    }
    elseif ($has_style && mb_strlen($text) < 40) {
      [$code, $kind] = [$inner, 'styles'];
    }
    elseif ($has_style) {
      preg_match_all('~<style\b[^>]*>.*?</style\s*>~is', $b, $st);
      [$code, $kind] = [implode("\n", $st[0]), 'styles (text kept as it is here)'];
    }
    elseif (mb_strlen($text) < 40 && preg_match_all('~\bid="([^"]{3,})"~', $b, $ids)) {
      foreach ($ids[1] as $id) {
        if (preg_match('~["\'](?:#|)' . preg_quote($id, '~') . '["\']~', $scripts)) {
          [$code, $kind] = [$inner, 'placeholder #' . $id];
          break;
        }
      }
    }
    $items[] = ['code' => $code, 'kind' => $kind, 'text' => $norm($text), 'whole' => $code !== NULL && !str_starts_with($kind, 'styles ('), 'script' => $has_script];
  }
  if (!array_filter($items, static fn($i) => $i['code'] !== NULL)) {
    echo "  No embedded code on the live page.\n";
    continue;
  }

  $sections = $node->get('layout_builder__layout')->getSections();
  // Every component here, in page order: [section index, component, text].
  $list = static function () use (&$sections, $componentText): array {
    $out = [];
    foreach ($sections as $si => $s) {
      $cs = $s->getComponents();
      uasort($cs, static fn($a, $b) => [$a->getRegion(), $a->getWeight()] <=> [$b->getRegion(), $b->getWeight()]);
      foreach ($cs as $c) {
        $out[] = [$si, $c, $componentText($c)];
      }
    }
    return $out;
  };
  $have = [];
  foreach ($list() as [$si, $c]) {
    $cfg = $c->get('configuration');
    $held = $c->getPluginId() === 'meck_embed_code' ? (string) ($cfg['code'] ?? '') : ($c->getPluginId() === 'meck_text' ? (string) ($cfg['data']['text']['value'] ?? '') : '');
    if (preg_match('~<(?:script|style)\b|\bid="~i', $held)) {
      $have[] = preg_replace('/\s+/', '', $held);
    }
  }
  if (!$sections) {
    echo "  The page here has an empty layout. Skipped.\n";
    continue;
  }

  $changed = 0;
  $last = NULL;
  foreach ($items as $i => $item) {
    if ($item['code'] === NULL) {
      continue;
    }
    $squashed = preg_replace('/\s+/', '', $item['code']);
    $squashed = $as === 'text' ? preg_replace('/\s+/', '', $hideTags($item['code'])) : $squashed;
    $probe = substr($squashed, 0, 300);
    $present = FALSE;
    foreach ($have as $h) {
      $present = $present || $h === $squashed || ($probe !== '' && str_contains($h, $probe));
    }
    if ($present) {
      echo "  = {$item['kind']}: already here.\n";
      continue;
    }
    if ($as === 'text') {
      $hidden = $hideTags($item['code']);
      $item['kind'] .= $hidden === $item['code'] ? '' : ', tags in the script written as \x3C';
      $item['code'] = $hidden;
    }
    if ($as === 'text' && ($why = $broken($item['code']))) {
      echo sprintf("  ! %s (%s characters): not placed, it %s. Fix the component, or use --block=embed.\n", $item['kind'], number_format(strlen($item['code'])), implode(' and ', $why));
      $skipped++;
      continue;
    }
    $new = new SectionComponent($uuid->generate(), 'column_one', [
      'id' => $plugin,
      'label' => mb_substr('Component code: ' . $item['kind'], 0, 120),
      'provider' => $plugin,
      'label_display' => '0',
    ] + ($as === 'text'
      ? ['data' => ['text' => ['value' => $item['code'], 'format' => 'full_html'], 'bg_color' => '', 'text_color' => '', 'use_palette_colors' => FALSE]]
      : ['code' => $item['code'], 'note' => "Copied from $host$path by scripts/meck-embed-restore.php."]));
    $components = $list();

    // 1. A remnant of this block here: replace it.
    $target = NULL;
    $top = FALSE;
    $where = '';
    if ($item['whole']) {
      foreach ($components as [$si, $c, $t]) {
        if ($c->getPluginId() !== 'meck_text' || $t === '' || preg_match('~<(?:script|style)\b~i', (string) ($c->get('configuration')['data']['text']['value'] ?? ''))) {
          continue;
        }
        $same = $item['text'] !== '' && $t === $item['text'];
        $leaked = $item['script'] && strlen($t) >= 40 && str_contains($scripts_norm, substr($t, 0, 120));
        if ($same || $leaked) {
          $target = [$si, $c, TRUE];
          $where = 'replaces the Meck Text block "' . mb_substr($t, 0, 50) . '"';
          break;
        }
      }
    }
    // 2. After the code block placed just before it.
    if (!$target && $last && isset($items[$i - 1]) && $items[$i - 1]['code'] !== NULL) {
      $target = [$last[0], $last[1], FALSE];
      $where = 'after the code block before it';
    }
    // 3. After the block that precedes it on the live page.
    for ($j = $i - 1; !$target && $j >= 0; $j--) {
      $key = substr($items[$j]['text'], 0, 50);
      if ($items[$j]['code'] !== NULL || strlen($key) < 12) {
        continue;
      }
      foreach ($components as [$si, $c, $t]) {
        if (str_contains($t, $key)) {
          $target = [$si, $c, FALSE];
          $where = 'after "' . mb_substr($key, 0, 40) . '"';
        }
      }
    }
    // 4. Nothing before it on the live page is here: at the top of the page.
    if (!$target) {
      if (!$components) {
        echo "  ! {$item['kind']}: nowhere to put it (no blocks here). Skipped.\n";
        continue;
      }
      [$si, $first] = $components[0];
      $target = [$si, $first, FALSE];
      $top = TRUE;
      $where = 'at the top of the page';
    }
    [$si, $anchor, $replace] = $target;
    if (strlen($item['code']) > $limit - 2000) {
      echo sprintf("  ! %s (%s characters): too large for one section here (limit %s). Split it into parts and place it by hand.\n", $item['kind'], number_format(strlen($item['code'])), number_format($limit));
      continue;
    }
    $room = strlen(serialize($sections[$si])) - ($replace ? strlen(serialize($anchor)) : 0) + strlen($item['code']) + 1000 <= $limit;
    if (!$room) {
      // A section is stored in one database field: over its size the page
      // cannot be saved, so the block gets a section of its own.
      $own = new Section('meck_one_column', ['label' => '', 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove']);
      $own->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
      $own->appendComponent($new);
      if ($replace) {
        $sections[$si]->removeComponent($anchor->getUuid());
      }
      $si = $top ? $si : $si + 1;
      array_splice($sections, $si, 0, [$own]);
      $where .= ', in a section of its own';
    }
    else {
      $new->setRegion($anchor->getRegion());
      if ($top) {
        $sections[$si]->appendComponent($new);
        $new->setWeight($anchor->getWeight() - 1);
      }
      else {
        $sections[$si]->insertAfterComponent($anchor->getUuid(), $new);
      }
      if ($replace) {
        $sections[$si]->removeComponent($anchor->getUuid());
      }
    }
    $last = [$si, $new];
    $have[] = $squashed;
    $changed++;
    echo sprintf("  + %s (%s characters): %s.\n", $item['kind'], number_format(strlen($item['code'])), $where);
  }

  if (!$changed) {
    continue;
  }
  $total += $changed;
  if (!$apply) {
    continue;
  }
  $node->set('layout_builder__layout', array_values($sections));
  $node->setNewRevision(TRUE);
  $node->setRevisionUserId(1);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage("Embedded code copied from $host$path by scripts/meck-embed-restore.php");
  $node->save();
  echo "  Saved.\n";
}

echo "\n" . ($apply ? "$total $name blocks added." : "Dry run: $total $name blocks would be added. Add --apply to save.") . ($skipped ? " $skipped not placed (see the lines marked !)." : '') . "\n";
