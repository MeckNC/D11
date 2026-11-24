<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color\Cache\Context;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\Context\CacheContextInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Varies title-band rendering by whether the current request is a 404.
 */
final class NotFoundCacheContext implements CacheContextInterface {

  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly RouteMatchInterface $routeMatch,
  ) {}

  public static function getLabel() {
    return t('Page not found');
  }

  public function getContext(): string {
    $request = $this->requestStack->getCurrentRequest();
    $exception = $request?->attributes->get('exception');
    $query = $request?->query->all() ?? [];
    $notFound = $this->routeMatch->getRouteName() === 'system.404'
      || in_array($query['_exception_statuscode'] ?? NULL, [404, '404'], TRUE)
      || in_array($request?->attributes->get('_exception_statuscode'), [404, '404'], TRUE)
      || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 404);
    return $notFound ? '404' : 'other';
  }

  public function getCacheableMetadata(): CacheableMetadata {
    return new CacheableMetadata();
  }

}
