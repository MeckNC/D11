<?php

/**
 * @file
 * Compares each page built by meck-www-sync.php with the live www page.
 *
 * Usage: drush php:script scripts/meck-www-check.php [-- --only=/About]
 *
 * For every page, reports live text, links and images that are missing from
 * this site's rendered page (read-only on both sides).
 */

$args = (array) ($extra ?? []);
$only = [];
foreach ($args as $a) {
  if (str_starts_with($a, '--only=')) {
    $only = array_map(fn($p) => strtolower('/' . trim($p, ' /')), explode(',', substr($a, 7)));
  }
}
$www = 'https://www.mecknc.gov';
$kernel = \Drupal::service('http_kernel');
// This site's page, rendered in-process as an anonymous visitor.
$render = static function (string $path) use ($kernel): string {
  $request = \Symfony\Component\HttpFoundation\Request::create($path);
  $response = $kernel->handle($request, \Symfony\Component\HttpKernel\HttpKernelInterface::SUB_REQUEST);
  return (string) $response->getContent();
};
$http = \Drupal::httpClient();

$paths = \Drupal::database()->query("SELECT a.alias FROM {path_alias} a JOIN {node_revision} r ON a.path = CONCAT('/node/', r.nid) WHERE r.revision_log LIKE 'Built from www.mecknc.gov%' GROUP BY a.alias ORDER BY a.alias")->fetchCol();

$norm = static fn(string $s): string => trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(html_entity_decode($s, ENT_QUOTES | ENT_HTML5))));
$main = static function (string $html): ?\DOMXPath {
  $dom = new \DOMDocument();
  libxml_use_internal_errors(TRUE);
  $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
  libxml_clear_errors();
  $xp = new \DOMXPath($dom);
  foreach (iterator_to_array($xp->query('//script|//style|//noscript|//nav|//header|//footer')) as $n) {
    $n->parentNode?->removeChild($n);
  }
  return $xp;
};
$root = static fn(\DOMXPath $xp) => $xp->query('//main')->item(0) ?? $xp->document->documentElement;

// The kind of live block an element sits in, for the summary.
$kind = static function (\DOMNode $n): string {
  $map = ['page-title' => 'title band', 'image-text' => 'image and text', 'meckco-card' => 'card', 'views-element-container' => 'listing', 'text-banner' => 'text banner', 'text-cta' => 'text CTA', 'meckco-quick-link-button' => 'quick links', 'yt_container' => 'video', 'usa-accordion' => 'accordion', 'usa-table' => 'table'];
  for ($e = $n; $e instanceof \DOMElement; $e = $e->parentNode) {
    foreach ($map as $c => $label) {
      if (str_contains(' ' . $e->getAttribute('class') . ' ', $c)) {
        return $label;
      }
    }
  }
  return 'text';
};
$kinds = [];
$total = 0;
foreach ($paths as $path) {
  if ($only && !in_array(strtolower($path), $only, TRUE)) {
    continue;
  }
  try {
    $live = $main((string) $http->get($www . $path, ['timeout' => 60])->getBody());
    $ide = $main($render($path));
  }
  catch (\Throwable $e) {
    echo "$path: could not fetch (" . $e->getMessage() . ")\n";
    continue;
  }
  $lr = $root($live);
  $ir = $root($ide);
  $ide_text = ' ' . $norm($ir->textContent) . ' ';

  // Text: each live text block (paragraph, list item, heading, cell...).
  $missing_text = [];
  foreach ($live->query('.//p|.//li|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//td|.//th|.//dt|.//dd|.//figcaption|.//blockquote', $lr) as $el) {
    // Leaf-ish blocks only, so a list is not checked as one string.
    if ($live->query('.//p|.//li|.//h2|.//h3|.//h4|.//td', $el)->length) {
      continue;
    }
    $t = $norm($el->textContent);
    if (str_word_count($t) < 2 || str_contains($ide_text, " $t ")) {
      continue;
    }
    $k = $kind($el);
    $kinds["text in $k"] = ($kinds["text in $k"] ?? 0) + 1;
    $missing_text[$t] = "[$k] " . mb_substr(trim(preg_replace('/\s+/u', ' ', $el->textContent)), 0, 110);
  }

  // Links: compared by path (www host and relative are the same).
  $key = static function (string $href) use ($www): string {
    $href = preg_replace('~^' . preg_quote($www, '~') . '~i', '', trim($href));
    $href = preg_replace('~^https?://[^/]+\.ahdev\.cloud~i', '', $href);
    return strtolower(rtrim(strtok($href, '#') ?: '', '/'));
  };
  $ide_links = [];
  foreach ($ide->query('.//a[@href]', $ir) as $a) {
    $ide_links[$key($a->getAttribute('href'))] = TRUE;
  }
  $missing_links = [];
  foreach ($live->query('.//a[@href]', $lr) as $a) {
    $k = $key($a->getAttribute('href'));
    if ($k === '' || str_starts_with($k, '#') || isset($ide_links[$k])) {
      continue;
    }
    $kk = $kind($a);
    $kinds["link in $kk"] = ($kinds["link in $kk"] ?? 0) + 1;
    $missing_links[$k] = "[$kk] " . trim(preg_replace('/\s+/u', ' ', $a->textContent)) . ' -> ' . $k;
  }

  // Images: widen embed code or file name.
  $img_key = static function (string $src): string {
    if (preg_match('~widen\.net/content/([a-z0-9]+)~i', $src, $m)) {
      return strtolower($m[1]);
    }
    return strtolower(basename(strtok($src, '?')));
  };
  $ide_imgs = [];
  foreach ($ide->query('.//img[@src]|.//source[@srcset]', $ir) as $i) {
    $ide_imgs[$img_key($i->getAttribute('src') ?: $i->getAttribute('srcset'))] = TRUE;
  }
  $ide_html = $ide->document->saveHTML($ir);
  $missing_imgs = [];
  foreach ($live->query('.//img[@src]', $lr) as $i) {
    $k = $img_key($i->getAttribute('src'));
    if (!isset($ide_imgs[$k]) && !str_contains(strtolower($ide_html), $k)) {
      $kk = $kind($i);
      $kinds["image in $kk"] = ($kinds["image in $kk"] ?? 0) + 1;
      $missing_imgs[$k] = "[$kk] " . ($i->getAttribute('alt') ?: '(no alt)') . ' [' . $k . ']';
    }
  }

  $n = count($missing_text) + count($missing_links) + count($missing_imgs);
  $total += $n;
  echo ($n ? 'X ' : 'OK ') . $path . ($n ? sprintf(' - %d text, %d links, %d images missing', count($missing_text), count($missing_links), count($missing_imgs)) : '') . "\n";
  foreach ($missing_text as $t) {
    echo "    text: $t\n";
  }
  foreach ($missing_links as $l) {
    echo "    link: $l\n";
  }
  foreach ($missing_imgs as $i) {
    echo "    img:  $i\n";
  }
}
arsort($kinds);
echo "By kind:\n";
foreach ($kinds as $k => $n) {
  echo "  $n $k\n";
}
echo "Total missing items: $total\n";
