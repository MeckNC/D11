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

}
