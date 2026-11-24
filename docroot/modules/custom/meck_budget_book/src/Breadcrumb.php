<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Core\Breadcrumb\Breadcrumb as CoreBreadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;

/**
 * Admin breadcrumbs: Home › Administration › Annual budget [› Manage years
 * › FY…]. The year screens still live under /admin/content/budget-book/,
 * so the path-based trail would point at the old dashboard.
 */
final class Breadcrumb implements BreadcrumbBuilderInterface {

  public function __construct(private readonly Store $store) {}

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, $cacheable_metadata = NULL): bool {
    $r = (string) $route_match->getRouteName();
    return str_starts_with($r, 'meck_budget_book.') && $route_match->getRouteObject()?->getOption('_admin_route');
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match): CoreBreadcrumb {
    $b = new CoreBreadcrumb();
    $b->addCacheContexts(['route']);
    $b->addCacheTags([Store::TAG]);
    $r = (string) $route_match->getRouteName();
    $links = [
      Link::createFromRoute('Home', '<front>'),
      Link::createFromRoute('Administration', 'system.admin'),
    ];
    if ($r !== 'meck_budget_book.admin') {
      $links[] = Link::createFromRoute('Annual budget', 'meck_budget_book.admin');
    }
    $fy = $route_match->getRawParameter('fy');
    if (!str_starts_with($r, 'meck_budget_book.admin') && $r !== 'meck_budget_book.dashboard') {
      $links[] = Link::createFromRoute('Manage years', 'meck_budget_book.admin.years');
      if ($fy && $r !== 'meck_budget_book.wizard' && ($y = $this->store->year((int) $fy))) {
        $links[] = Link::createFromRoute('FY' . $fy . ' ' . $y['stage'], 'meck_budget_book.wizard', ['fy' => $fy]);
      }
    }
    return $b->setLinks($links);
  }

}
