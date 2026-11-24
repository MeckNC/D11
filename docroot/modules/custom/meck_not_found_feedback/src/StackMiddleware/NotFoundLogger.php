<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\StackMiddleware;

use Drupal\meck_not_found_feedback\HitRecorder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Saves every 404 the site answers, including ones from the page cache.
 *
 * Runs outside core's internal page cache (page_cache middleware, priority
 * 200), so a 404 page served to an anonymous visitor from the page cache
 * is still counted. Rendering the page not found block is not needed.
 *
 * After saving, it adds a signed marker for the hit in a Server-Timing
 * header ("meck404;desc=…"). The header is added after the page cache has
 * stored the response, so cached copies never carry it. The block's script
 * reads it (Performance API) to confirm the hit and to attach the visitor's
 * optional comment to it.
 */
final class NotFoundLogger implements HttpKernelInterface {

  public function __construct(
    protected HttpKernelInterface $httpKernel,
    protected HitRecorder $recorder,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    $response = $this->httpKernel->handle($request, $type, $catch);
    if ($type === self::MAIN_REQUEST && $response->getStatusCode() === 404 && $request->getMethod() === 'GET') {
      $hit = $this->recorder->recordServerHit($request);
      if ($hit) {
        $response->headers->set('Server-Timing', 'meck404;desc="' . $this->recorder->token($hit[0], $hit[1]) . '"', FALSE);
      }
    }
    return $response;
  }

}
