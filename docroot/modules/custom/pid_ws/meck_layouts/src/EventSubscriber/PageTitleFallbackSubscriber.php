<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\EventSubscriber;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Render\HtmlResponse;
use Drupal\Core\Routing\AdminContext;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Gives a public page its H1 when nothing on the page printed one (2.0.35).
 *
 * Many migrated pages keep their own Layout Builder layout without the
 * "Meck page title (H1)" block: every news story, most facility pages. Their
 * title showed only in the browser tab. Components can print their heading
 * as an H1 too (hero, tabs, banners), so this checks the finished page
 * instead of guessing: only a page with no <h1> at all gets its title (the
 * node title, else the route title, such as "Search Results") as an H1 at
 * the top of main, where the theme's webform fallback (meck-page-title)
 * already puts one. A page never gets a second H1. Admin and Layout Builder
 * screens are left alone.
 */
final class PageTitleFallbackSubscriber implements EventSubscriberInterface {

  /**
   * The skip link target the theme prints first inside <main>.
   */
  public const MARKER = '<a id="main-content" tabindex="-1"></a>';

  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected TitleResolverInterface $titleResolver,
    protected AdminContext $adminContext,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After HtmlResponseSubscriber (0) has filled the render placeholders,
    // before BigPipe (-10000) and before the page cache stores the page.
    return [KernelEvents::RESPONSE => ['onResponse', -5]];
  }

  /**
   * Adds the H1 when the page has none.
   */
  public function onResponse(ResponseEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $response = $event->getResponse();
    // BigPipe streams parts later, so the finished page can't be checked.
    if (!$response instanceof HtmlResponse || get_class($response) !== HtmlResponse::class || $response->getStatusCode() !== 200) {
      return;
    }
    $route = $this->routeMatch->getRouteObject();
    $name = (string) $this->routeMatch->getRouteName();
    if (!$route || $this->adminContext->isAdminRoute($route) || str_starts_with($name, 'layout_builder.')) {
      return;
    }
    $html = (string) $response->getContent();
    // 2.0.36 (#399): embedded players without a title get one.
    if (stripos($html, '<iframe') !== FALSE) {
      $titled = static::titleFrames($html);
      if ($titled !== $html) {
        $html = $titled;
        $response->setContent($html);
      }
    }
    // 2.0.38 (Mike, Dec. 6, 2026): no link opens a new tab.
    if (stripos($html, '_blank') !== FALSE || stripos($html, 'opens in a new') !== FALSE) {
      $same = static::sameTab($html);
      if ($same !== $html) {
        $html = $same;
        $response->setContent($html);
      }
    }
    // 2.0.39 (#402): headings in the main content don't skip levels.
    if (stripos($html, '<main') !== FALSE) {
      $outlined = static::fixOutline($html);
      if ($outlined !== $html) {
        $html = $outlined;
        $response->setContent($html);
      }
    }
    // Cheap check first: most pages have their H1.
    if (preg_match('/<h1[\s>]/i', $html)) {
      return;
    }
    $node = $this->routeMatch->getParameter('node');
    if ($name === 'entity.node.canonical' && $node instanceof NodeInterface) {
      $title = (string) $node->label();
    }
    else {
      try {
        $title = $this->titleResolver->getTitle($event->getRequest(), $route);
      }
      catch (\Throwable) {
        $title = NULL;
      }
      $title = is_array($title) ? (string) \Drupal::service('renderer')->renderInIsolation($title) : (string) $title;
      $title = trim(html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    $response->setContent(static::addTitle($html, $title));
  }

  /**
   * The page with an H1 after the main-content target, if it had none.
   */
  public static function addTitle(string $html, string $title): string {
    $title = trim($title);
    // Parts BigPipe still has to send may hold an H1: leave those pages.
    if ($title === '' || preg_match('/<h1[\s>]/i', $html) || !str_contains($html, self::MARKER) || str_contains($html, 'data-big-pipe-placeholder-id')) {
      return $html;
    }
    $h1 = '<h1 class="meck-page-title">' . Html::escape($title) . '</h1>';
    $pos = strpos($html, self::MARKER) + strlen(self::MARKER);
    return substr($html, 0, $pos) . "\n    " . $h1 . substr($html, $pos);
  }

  /**
   * Gives every iframe without a title one, from where it comes from (#399).
   *
   * Embeds pasted into pages (Ravnur meeting video, Widen galleries, live
   * streams) had no title, so screen readers announced only "frame".
   */
  public static function titleFrames(string $html): string {
    return preg_replace_callback('~<iframe\b([^>]*)>~i', function (array $m): string {
      $attrs = static::stopAutostart($m[1]);
      if (preg_match('~\stitle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $attrs, $t) && trim(($t[1] ?? '') . ($t[2] ?? '')) !== '') {
        return '<iframe' . $attrs . '>';
      }
      // An empty title="" is replaced.
      $attrs = preg_replace('~\stitle\s*=\s*(""|\'\')~i', '', $attrs);
      $src = preg_match('~\ssrc\s*=\s*["\']([^"\']+)~i', $attrs, $s) ? strtolower(html_entity_decode($s[1])) : '';
      $title = match (TRUE) {
        str_contains($src, 'youtube') || str_contains($src, 'youtu.be') => 'YouTube video',
        str_contains($src, 'ravnur') => 'Meeting video',
        str_contains($src, 'widen') => 'Photo gallery',
        str_contains($src, 'google.com/maps') || str_contains($src, 'arcgis') => 'Map',
        str_contains($src, 'recaptcha') => 'reCAPTCHA',
        str_contains($src, 'vimeo') => 'Vimeo video',
        default => 'Embedded content',
      };
      return '<iframe' . $attrs . ' title="' . $title . '">';
    }, $html) ?? $html;
  }

  /**
   * Ravnur players pasted with autostart=1 start on their own: turn it off.
   *
   * A muted video that plays by itself is moving content with no pause
   * before it starts (WCAG 2.2.2, #399). The editor's other settings stay.
   */
  public static function stopAutostart(string $attrs): string {
    return preg_replace_callback('~(\ssrc\s*=\s*["\'])([^"\']*ravnur[^"\']*)~i', static fn (array $s): string => $s[1] . preg_replace('~([?&](?:amp;)?autostart=)(?:1|true)\b~i', '${1}0', $s[2]), $attrs) ?? $attrs;
  }

  /**
   * Links open in the same tab: no target="_blank", no "opens in a new tab".
   *
   * Removes the target attribute from links and forms, and the notices that
   * went with it: "(opens in a new tab/window)" titles, visually hidden
   * spans and plain text. Other attributes and the link text stay.
   */
  public static function sameTab(string $html): string {
    $html = preg_replace_callback('~<(a|area|form)\b([^>]*)>~i', static function (array $m): string {
      $attrs = preg_replace('~\s+target\s*=\s*(?:"_blank"|\'_blank\'|_blank)(?=[\s/>]|$)~i', '', $m[2]);
      $attrs = preg_replace('~\s+title\s*=\s*"\s*\(?\s*opens? in (?:a )?new (?:tab|window)(?: or (?:tab|window))?\s*\)?\.?\s*"~i', '', $attrs);
      if (!preg_match('~\btarget\s*=~i', $attrs)) {
        $attrs = preg_replace('~\s+rel\s*=\s*"\s*(?:noopener|noreferrer|\s)+"~i', '', $attrs);
      }
      return '<' . $m[1] . $attrs . '>';
    }, $html) ?? $html;
    // Notices inside links: hidden spans first, then bare text.
    $html = preg_replace('~<span\b[^>]*>\s*\(?\s*opens? in (?:a )?new (?:tab|window)(?: or (?:tab|window))?\s*\)?\.?\s*</span>~i', '', $html) ?? $html;
    $html = preg_replace('~\s*\((?:opens|open) in (?:a )?new (?:tab|window)(?: or (?:tab|window))?\)~i', '', $html) ?? $html;
    return $html;
  }

  /**
   * Headings in <main> that skip a level move up, keeping their look.
   *
   * H1, H3, H3, H5 becomes H1, H2, H2, H3: each heading sits one level under
   * the nearest earlier heading of a higher original level, and headings of
   * the same original level stay siblings. A heading that changes level and
   * has no meckco-heading-N class gets its original one, so it looks the
   * same. Nothing outside <main> changes.
   */
  public static function fixOutline(string $html): string {
    $start = stripos($html, '<main');
    $end = $start === FALSE ? FALSE : strripos($html, '</main>');
    if ($start === FALSE || $end === FALSE || $end < $start) {
      return $html;
    }
    $main = substr($html, $start, $end - $start);
    $stack = [[1, 1]];
    $changed = FALSE;
    $main = preg_replace_callback('~<h([1-6])\b([^>]*)>(.*?)</h\1\s*>~is', static function (array $m) use (&$stack, &$changed): string {
      $orig = (int) $m[1];
      if ($orig === 1) {
        $stack = [[1, 1]];
        return $m[0];
      }
      while (count($stack) > 1 && end($stack)[0] >= $orig) {
        array_pop($stack);
      }
      $new = min($orig, end($stack)[1] + 1);
      $stack[] = [$orig, $new];
      if ($new === $orig) {
        return $m[0];
      }
      $changed = TRUE;
      $attrs = $m[2];
      if (!preg_match('~\bmeckco-heading-[1-6]\b~', $attrs)) {
        $attrs = preg_match('~\bclass\s*=\s*"~i', $attrs)
          ? preg_replace('~\bclass\s*=\s*"~i', 'class="meckco-heading-' . $orig . ' ', $attrs, 1)
          : $attrs . ' class="meckco-heading-' . $orig . '"';
      }
      return '<h' . $new . $attrs . '>' . $m[3] . '</h' . $new . '>';
    }, $main) ?? $main;
    return $changed ? substr($html, 0, $start) . $main . substr($html, $end) : $html;
  }

}
