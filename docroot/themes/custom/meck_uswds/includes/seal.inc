<?php

/**
 * @file
 * Header seal helpers: hex validation, WCAG contrast and SVG sanitizing.
 *
 * Plain PHP with no Drupal calls, so tests/seal_test.php can load it alone.
 * The Drupal glue is in meck_uswds.theme and theme-settings.php.
 */

/**
 * Default seal color.
 */
const MECK_USWDS_SEAL_DEFAULT = '#ffffff';

/**
 * Header background fallback: $navy in sass/chrome/_tokens.scss.
 */
const MECK_USWDS_SEAL_HEADER_BG = '#172c58';

/**
 * Largest SVG that is inlined (bytes). Larger files render as an image.
 */
const MECK_USWDS_SEAL_MAX_INLINE = 524288;

/**
 * Normalizes "#rgb" or "#rrggbb" (any case, surrounding spaces) to "#rrggbb".
 *
 * @return string|null
 *   Lowercase "#rrggbb", or NULL when the value is not a hex color.
 */
function meck_uswds_seal_hex($value): ?string {
  if (!is_string($value)) {
    return NULL;
  }
  $value = trim($value);
  if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/iD', $value, $m)) {
    return NULL;
  }
  $hex = strtolower($m[1]);
  if (strlen($hex) === 3) {
    $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
  }
  return '#' . $hex;
}

/**
 * WCAG 2.x relative luminance of a hex color.
 */
function meck_uswds_seal_luminance(string $hex): float {
  $hex = meck_uswds_seal_hex($hex);
  if ($hex === NULL) {
    throw new InvalidArgumentException('Not a hex color.');
  }
  $l = [];
  foreach ([1, 3, 5] as $i) {
    $c = hexdec(substr($hex, $i, 2)) / 255;
    $l[] = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
  }
  return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

/**
 * WCAG contrast ratio of two hex colors (1 to 21).
 */
function meck_uswds_seal_contrast(string $a, string $b): float {
  $la = meck_uswds_seal_luminance($a);
  $lb = meck_uswds_seal_luminance($b);
  return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

/**
 * Normalizes an SVG paint value to "#rrggbb", a keyword or NULL.
 *
 * @return string|null
 *   "#rrggbb", "none", "currentcolor", "inherit", "url" (a paint server) or
 *   NULL when the value is empty or unknown (then it is counted as its own
 *   color, so unknown values keep the image as is).
 */
function meck_uswds_seal_paint(?string $value): ?string {
  if ($value === NULL) {
    return NULL;
  }
  $v = strtolower(trim(preg_replace('/\s*!important\s*$/i', '', $value)));
  if ($v === '') {
    return NULL;
  }
  if (in_array($v, ['none', 'transparent'], TRUE)) {
    return 'none';
  }
  if (in_array($v, ['currentcolor', 'inherit'], TRUE)) {
    return $v;
  }
  if (str_starts_with($v, 'url(')) {
    return 'url';
  }
  if ($hex = meck_uswds_seal_hex($v)) {
    return $hex;
  }
  if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+)\s*)?\)$/', $v, $m)) {
    if (isset($m[4]) && $m[4] !== '' && (float) $m[4] === 0.0) {
      return 'none';
    }
    return sprintf('#%02x%02x%02x', min(255, (int) $m[1]), min(255, (int) $m[2]), min(255, (int) $m[3]));
  }
  $named = [
    'black' => '#000000',
    'white' => '#ffffff',
    'red' => '#ff0000',
    'green' => '#008000',
    'blue' => '#0000ff',
    'navy' => '#000080',
    'gray' => '#808080',
    'grey' => '#808080',
    'silver' => '#c0c0c0',
    'yellow' => '#ffff00',
    'orange' => '#ffa500',
    'purple' => '#800080',
  ];
  return $named[$v] ?? 'other:' . $v;
}

/**
 * Parses a style attribute into [property => value] (lowercase properties).
 */
function meck_uswds_seal_style_parse(string $style): array {
  $out = [];
  foreach (explode(';', $style) as $decl) {
    if (!str_contains($decl, ':')) {
      continue;
    }
    [$prop, $value] = explode(':', $decl, 2);
    $prop = strtolower(trim($prop));
    $value = trim($value);
    if ($prop !== '' && $value !== '') {
      $out[$prop] = $value;
    }
  }
  return $out;
}

/**
 * Whether an attribute or CSS value only references this document.
 *
 * Every url(...) in the value must be url(#id), and there must be no
 * script-like tokens or CSS escapes.
 */
function meck_uswds_seal_value_safe(string $value): bool {
  $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
  // CSS escapes (u\72l, \75rl) could spell url() or expression().
  if (str_contains($value, '\\')) {
    return FALSE;
  }
  $v = strtolower(preg_replace('/[\s\x00-\x1f]+/', '', $value));
  if (preg_match('/javascript:|vbscript:|data:|expression\(|@import|behavior:|-moz-binding/', $v)) {
    return FALSE;
  }
  if (preg_match_all('/url\(([^)]*)\)/', $v, $m)) {
    foreach ($m[1] as $target) {
      if (!preg_match('/^[\'"]?#[a-z0-9_.:-]+[\'"]?$/', $target)) {
        return FALSE;
      }
    }
  }
  return TRUE;
}

/**
 * Sanitizes an SVG for inline output.
 *
 * Keeps an allowlist of SVG elements and presentation attributes. Removes
 * script, style, foreignObject and every element not on the list, on*
 * attributes, href/xlink:href that do not point at "#id", and any url()
 * that is not url(#id), and color (it would override the inherited seal
 * color). IDs get $prefix so two inline SVGs cannot collide,
 * and their references are rewritten to match.
 *
 * @param string $svg
 *   The SVG source.
 * @param string $prefix
 *   ID prefix, [a-z][a-z0-9-]*.
 *
 * @return array|null
 *   NULL when the source is not an SVG that can be inlined (too large, has
 *   a DOCTYPE or entities, does not parse, root is not <svg>). Otherwise:
 *   - markup: the sanitized <svg> string.
 *   - colors: distinct painted colors ("#rrggbb", "url" or "other:...").
 *   - single: TRUE when it paints with at most one color (or currentColor
 *     only), so markup was recolored to currentColor.
 */
function meck_uswds_seal_svg_sanitize(string $svg, string $prefix): ?array {
  if (!preg_match('/^[a-z][a-z0-9-]*$/D', $prefix)) {
    throw new InvalidArgumentException('Invalid ID prefix.');
  }
  if ($svg === '' || strlen($svg) > MECK_USWDS_SEAL_MAX_INLINE) {
    return NULL;
  }
  // No DTDs or entities (XXE, billion laughs).
  if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
    return NULL;
  }
  $previous = libxml_use_internal_errors(TRUE);
  $doc = new DOMDocument();
  $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
  libxml_clear_errors();
  libxml_use_internal_errors($previous);
  $root = $ok ? $doc->documentElement : NULL;
  if (!$root || strtolower($root->localName) !== 'svg' || $doc->doctype) {
    return NULL;
  }

  $svg_ns = 'http://www.w3.org/2000/svg';
  // Colors set by <style> rules are removed with the style element, so the
  // painted colors are unknown: never treat such a file as single color.
  $css_paint = $doc->getElementsByTagName('style')->length > 0;
  $elements = [
    'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc',
    'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
    'text', 'tspan', 'textpath',
    'clippath', 'mask', 'lineargradient', 'radialgradient', 'stop', 'pattern',
  ];
  $attributes = [
    'id', 'class', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y',
    'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'd', 'points',
    'transform', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width',
    'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray',
    'stroke-dashoffset', 'stroke-opacity', 'opacity', 'clip-path', 'clip-rule',
    'clippathunits', 'mask', 'maskunits', 'maskcontentunits', 'mask-type',
    'gradientunits', 'gradienttransform', 'spreadmethod', 'offset', 'stop-color',
    'stop-opacity', 'patternunits', 'patterncontentunits', 'patterntransform',
    'font-family', 'font-size', 'font-weight', 'font-style', 'letter-spacing',
    'text-anchor', 'dominant-baseline', 'dx', 'dy', 'style', 'href', 'version',
    'display', 'visibility', 'vector-effect', 'shape-rendering',
  ];
  $style_props = [
    'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap',
    'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
    'stroke-opacity', 'opacity', 'clip-path', 'clip-rule', 'mask', 'mask-type',
    'stop-color', 'stop-opacity', 'font-family', 'font-size', 'font-weight',
    'font-style', 'letter-spacing', 'text-anchor', 'display', 'visibility',
    'isolation', 'mix-blend-mode',
  ];

  // Pass 1: drop disallowed nodes and attributes (depth first, on a copy of
  // the node list, since removal changes live lists).
  $walk = function (DOMNode $node) use (&$walk, $elements, $attributes, $style_props, $svg_ns): void {
    foreach (iterator_to_array($node->childNodes) as $child) {
      if ($child instanceof DOMElement) {
        $name = strtolower($child->localName);
        if (($child->namespaceURI !== NULL && $child->namespaceURI !== $svg_ns) || !in_array($name, $elements, TRUE)) {
          $node->removeChild($child);
          continue;
        }
        $walk($child);
      }
      elseif ($child instanceof DOMText || $child instanceof DOMCdataSection) {
        $parent = strtolower($node->localName ?? '');
        if (!in_array($parent, ['title', 'desc', 'text', 'tspan', 'textpath'], TRUE)) {
          $node->removeChild($child);
        }
        elseif ($child instanceof DOMCdataSection) {
          $node->replaceChild($node->ownerDocument->createTextNode($child->data), $child);
        }
      }
      else {
        // Comments, processing instructions.
        $node->removeChild($child);
      }
    }
    if (!$node instanceof DOMElement) {
      return;
    }
    foreach (iterator_to_array($node->attributes) as $attr) {
      $name = strtolower($attr->localName);
      $ns = $attr->namespaceURI;
      $is_href = $name === 'href' && ($ns === NULL || $ns === 'http://www.w3.org/1999/xlink');
      if (($ns !== NULL && !$is_href) || str_starts_with($name, 'on') || !in_array($name, $attributes, TRUE)) {
        $node->removeAttributeNode($attr);
        continue;
      }
      $value = $attr->value;
      if ($is_href) {
        $node->removeAttributeNode($attr);
        if (preg_match('/^#[A-Za-z0-9_.:-]+$/D', trim($value))) {
          $node->setAttribute('href', trim($value));
        }
        continue;
      }
      if ($name === 'style') {
        $kept = [];
        foreach (meck_uswds_seal_style_parse($value) as $prop => $v) {
          if (in_array($prop, $style_props, TRUE) && meck_uswds_seal_value_safe($v)) {
            $kept[] = $prop . ':' . $v;
          }
        }
        $node->removeAttributeNode($attr);
        if ($kept) {
          $node->setAttribute('style', implode(';', $kept));
        }
        continue;
      }
      if (!meck_uswds_seal_value_safe($value)) {
        $node->removeAttributeNode($attr);
      }
    }
  };
  $walk($root);

  // Pass 2: prefix IDs and rewrite references.
  $xpath = new DOMXPath($doc);
  $map = [];
  foreach ($xpath->query('//*[@id]') as $el) {
    $id = $el->getAttribute('id');
    if (!isset($map[$id])) {
      $map[$id] = $prefix . '-' . (count($map) + 1);
    }
    $el->setAttribute('id', $map[$id]);
  }
  foreach ($xpath->query('//*') as $el) {
    foreach (iterator_to_array($el->attributes) as $attr) {
      $value = $attr->value;
      if ($attr->localName === 'id') {
        continue;
      }
      if ($attr->localName === 'href') {
        $target = substr($value, 1);
        if (isset($map[$target])) {
          $el->setAttribute('href', '#' . $map[$target]);
        }
        else {
          $el->removeAttribute('href');
        }
        continue;
      }
      if (str_contains($value, 'url(')) {
        $new = preg_replace_callback('/url\(\s*([\'"]?)#([^\'")\s]+)\1\s*\)/', static function ($m) use ($map) {
          return isset($map[$m[2]]) ? 'url(#' . $map[$m[2]] . ')' : 'none';
        }, $value);
        $el->setAttribute($attr->nodeName, $new);
      }
    }
  }

  // Pass 3: collect painted colors. Shapes in clipPath and mask are geometry
  // or luminance, not color, so they are skipped and never recolored.
  $shapes = ['path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textpath', 'use'];
  $in_geometry = static function (DOMElement $el): bool {
    for ($n = $el; $n instanceof DOMElement; $n = $n->parentNode) {
      if (in_array(strtolower($n->localName), ['clippath', 'mask'], TRUE)) {
        return TRUE;
      }
    }
    return FALSE;
  };
  $own = static function (DOMElement $el, string $prop): ?string {
    $style = meck_uswds_seal_style_parse($el->getAttribute('style'));
    if (isset($style[$prop])) {
      return $style[$prop];
    }
    return $el->hasAttribute($prop) ? $el->getAttribute($prop) : NULL;
  };
  $effective = static function (DOMElement $el, string $prop) use ($own): ?string {
    for ($n = $el; $n instanceof DOMElement; $n = $n->parentNode) {
      $v = meck_uswds_seal_paint($own($n, $prop));
      if ($v !== NULL && $v !== 'inherit') {
        return $v;
      }
    }
    return NULL;
  };
  // Paths smaller than 1% of the viewBox are invisible specks.
  $box = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')));
  $speck = count($box) === 4 ? min(abs((float) $box[2]), abs((float) $box[3])) / 100 : 0;
  $colors = [];
  foreach ($xpath->query('//*') as $el) {
    $name = strtolower($el->localName);
    if ($in_geometry($el)) {
      continue;
    }
    if (in_array($name, $shapes, TRUE)) {
      if ($name === 'path' && $speck > 0 && ($extent = meck_uswds_seal_path_extent($el->getAttribute('d'))) && max($extent) < $speck) {
        // A stray speck (exports often leave one unfilled) is not a color.
        continue;
      }
      $fill = $effective($el, 'fill') ?? '#000000';
      $stroke = $effective($el, 'stroke') ?? 'none';
      foreach ([$fill, $stroke] as $paint) {
        if (!in_array($paint, ['none', 'currentcolor'], TRUE)) {
          $colors[$paint] = TRUE;
        }
      }
    }
    if ($name === 'stop') {
      $colors[meck_uswds_seal_paint($own($el, 'stop-color')) ?? '#000000'] = TRUE;
    }
  }
  $colors = array_keys($colors);
  $single = !$css_paint && count($colors) <= 1 && !in_array('url', $colors, TRUE)
    && !array_filter($colors, static fn($c) => str_starts_with($c, 'other:'));

  // Pass 4: recolor a single-color SVG to currentColor.
  if ($single) {
    $color = $colors[0] ?? NULL;
    foreach ($xpath->query('//*') as $el) {
      if ($in_geometry($el)) {
        continue;
      }
      foreach (['fill', 'stroke'] as $prop) {
        if ($el->hasAttribute($prop) && meck_uswds_seal_paint($el->getAttribute($prop)) === $color) {
          $el->setAttribute($prop, 'currentColor');
        }
      }
      if ($el->hasAttribute('style')) {
        $style = meck_uswds_seal_style_parse($el->getAttribute('style'));
        foreach (['fill', 'stroke'] as $prop) {
          if (isset($style[$prop]) && meck_uswds_seal_paint($style[$prop]) === $color) {
            $style[$prop] = 'currentColor';
          }
        }
        $el->setAttribute('style', implode(';', array_map(static fn($k, $v) => "$k:$v", array_keys($style), $style)));
      }
    }
    if (!$root->hasAttribute('fill') && meck_uswds_seal_paint($own($root, 'fill')) === NULL) {
      $root->setAttribute('fill', 'currentColor');
    }
  }

  // Root: CSS sizes it. Keep a viewBox so it scales.
  if (!$root->hasAttribute('viewBox')) {
    $w = (float) $root->getAttribute('width');
    $h = (float) $root->getAttribute('height');
    if ($w > 0 && $h > 0) {
      $root->setAttribute('viewBox', "0 0 $w $h");
    }
  }
  $root->removeAttribute('width');
  $root->removeAttribute('height');
  $root->setAttribute('aria-hidden', 'true');
  $root->setAttribute('focusable', 'false');
  // Titles would be announced or shown as tooltips; the link has the name.
  foreach (iterator_to_array($xpath->query('//*[local-name()="title" or local-name()="desc"]')) as $el) {
    $el->parentNode->removeChild($el);
  }

  $markup = $doc->saveXML($root);
  return ['markup' => $markup, 'colors' => $colors, 'single' => $single];
}

/**
 * Lists what makes an uploaded SVG unsafe to serve (empty when it is fine).
 *
 * Uploaded logos are public files a visitor can open directly, where SVG
 * script runs, so uploads with any of these are rejected. Inline output is
 * still sanitized by meck_uswds_seal_svg_sanitize().
 *
 * @return string[]
 *   Short English reasons.
 */
function meck_uswds_seal_svg_issues(string $svg): array {
  if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
    return ['a DOCTYPE or entity declaration'];
  }
  $previous = libxml_use_internal_errors(TRUE);
  $doc = new DOMDocument();
  $ok = $svg !== '' && $doc->loadXML($svg, LIBXML_NONET);
  libxml_clear_errors();
  libxml_use_internal_errors($previous);
  if (!$ok || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
    return ['it is not a valid SVG file'];
  }
  $issues = [];
  $blocked = ['script', 'foreignobject', 'iframe', 'embed', 'object', 'handler', 'listener', 'audio', 'video', 'animate', 'set', 'animatetransform', 'animatemotion'];
  foreach ((new DOMXPath($doc))->query('//*') as $el) {
    $name = strtolower($el->localName);
    if (in_array($name, $blocked, TRUE)) {
      $issues['element:' . $name] = sprintf('a <%s> element', $el->localName);
    }
    if ($name === 'style' && !meck_uswds_seal_value_safe($el->textContent)) {
      $issues['style'] = 'a style sheet with external references';
    }
    foreach ($el->attributes as $attr) {
      $attr_name = strtolower($attr->localName);
      if (str_starts_with($attr_name, 'on')) {
        $issues['on'] = 'event handler attributes (on...)';
      }
      elseif ($attr_name === 'href' && !preg_match('/^#[A-Za-z0-9_.:-]+$/D', trim($attr->value))) {
        $issues['href'] = 'links or references to other files';
      }
      elseif (!meck_uswds_seal_value_safe($attr->value)) {
        $issues['value'] = 'external, data: or script URLs';
      }
    }
  }
  return array_values($issues);
}

/**
 * Width and height of a path's points and control points, or NULL.
 *
 * Arcs count their end points only. Good enough to spot specks.
 *
 * @return float[]|null
 *   [width, height].
 */
function meck_uswds_seal_path_extent(string $d): ?array {
  if (!preg_match_all('/([MmLlHhVvCcSsQqTtAaZz])|([-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?)/', $d, $m, PREG_SET_ORDER)) {
    return NULL;
  }
  $arity = ['m' => 2, 'l' => 2, 'h' => 1, 'v' => 1, 'c' => 6, 's' => 4, 'q' => 4, 't' => 2, 'a' => 7, 'z' => 0];
  $x = $y = $sx = $sy = 0.0;
  $xs = $ys = [];
  $cmd = NULL;
  $nums = [];
  $run = static function (?string $cmd, array $nums) use (&$x, &$y, &$sx, &$sy, &$xs, &$ys, $arity): void {
    if ($cmd === NULL) {
      return;
    }
    $lower = strtolower($cmd);
    $rel = $cmd === $lower;
    if ($lower === 'z') {
      [$x, $y] = [$sx, $sy];
      return;
    }
    $n = $arity[$lower];
    $first = TRUE;
    for ($i = 0; $i + $n <= count($nums); $i += $n) {
      $a = array_slice($nums, $i, $n);
      [$ox, $oy] = $rel ? [$x, $y] : [0.0, 0.0];
      if ($lower === 'h') {
        $x = $ox + $a[0];
      }
      elseif ($lower === 'v') {
        $y = $oy + $a[0];
      }
      elseif ($lower === 'a') {
        $x = $ox + $a[5];
        $y = $oy + $a[6];
      }
      else {
        for ($k = 0; $k + 2 < $n; $k += 2) {
          $xs[] = $ox + $a[$k];
          $ys[] = $oy + $a[$k + 1];
        }
        $x = $ox + $a[$n - 2];
        $y = $oy + $a[$n - 1];
      }
      $xs[] = $x;
      $ys[] = $y;
      if ($lower === 'm' && $first) {
        [$sx, $sy] = [$x, $y];
      }
      $first = FALSE;
    }
  };
  foreach ($m as $token) {
    if (($token[1] ?? '') !== '') {
      $run($cmd, $nums);
      $cmd = $token[1];
      $nums = [];
    }
    else {
      $nums[] = (float) $token[2];
    }
  }
  $run($cmd, $nums);
  if (!$xs) {
    return NULL;
  }
  return [max($xs) - min($xs), max($ys) - min($ys)];
}
