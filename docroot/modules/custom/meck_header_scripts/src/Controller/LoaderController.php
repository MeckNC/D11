<?php

declare(strict_types=1);

namespace Drupal\meck_header_scripts\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\meck_header_scripts\SharedStore;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The loader every page includes: /meck-header-scripts/{head|body}.js.
 *
 * It adds the active snippets (Global, then this site's) to the page as if
 * they were written there: <script> tags run in order, other tags
 * (noscript, meta, link) are copied in. Browsers and Varnish keep it for
 * five minutes; Drupal's own page cache never keeps it, so a change saved on
 * any site shows everywhere within five minutes without clearing caches.
 */
final class LoaderController implements ContainerInjectionInterface {

  public function __construct(
    protected SharedStore $store,
    protected KillSwitch $killSwitch,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self($container->get('meck_header_scripts.store'), $container->get('page_cache_kill_switch'));
  }

  /**
   * The loader.
   */
  public function js(string $placement, Request $request): Response {
    $this->killSwitch->trigger();
    $snippets = [];
    foreach ($this->store->active($placement === 'body' ? 'body' : 'head', $request->query->get('admin') === '1') as $code) {
      // Plain JavaScript (no tags) runs as one inline script.
      $snippets[] = preg_match('/^\s*</', $code) ? $code : "<script>\n" . $code . "\n</script>";
    }
    $body = '/* Meck Header Scripts */';
    if ($snippets) {
      $json = json_encode($snippets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
      $target = $placement === 'body' ? 'document.body' : 'document.head';
      $body .= <<<JS

(function (snippets) {
  var target = $target || document.documentElement;
  var after = document.currentScript;
  function place(node) {
    if (after && after.parentNode === target) {
      target.insertBefore(node, after.nextSibling);
      after = node;
    }
    else {
      target.appendChild(node);
    }
  }
  snippets.forEach(function (html) {
    var tpl = document.createElement('template');
    tpl.innerHTML = html;
    Array.prototype.forEach.call(tpl.content.childNodes, function (node) {
      if (node.nodeName === 'SCRIPT') {
        var s = document.createElement('script');
        Array.prototype.forEach.call(node.attributes, function (a) { s.setAttribute(a.name, a.value); });
        if (node.src && !node.hasAttribute('async')) { s.async = false; }
        s.text = node.text;
        place(s);
      }
      else if (node.nodeType === 1) {
        place(document.importNode(node, true));
      }
    });
  });
})($json);
JS;
    }
    return new Response($body . "\n", 200, [
      'Content-Type' => 'application/javascript; charset=utf-8',
      'Cache-Control' => 'public, max-age=300',
      'X-Content-Type-Options' => 'nosniff',
    ]);
  }

}
