<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\meck_search_suggest\Autosuggest;
use Drupal\meck_search_suggest\Env;
use Drupal\meck_search_suggest\SuggestSettings;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * GET /meck-search/suggest?q=<text>: {"q": "...", "suggestions": [...]}.
 *
 * Open to everyone, JSON only, never starts a session, noindex. Cached by
 * q (page cache, dynamic page cache, Varnish), so only cache misses reach
 * PHP; those are flood limited per client IP (lock 3.2).
 */
final class SuggestController implements ContainerInjectionInterface {

  /**
   * Flood event name.
   */
  public const FLOOD_EVENT = 'meck_search_suggest.suggest';

  /**
   * Requests allowed per window per IP (searchstax.settings search_limit).
   */
  public const FLOOD_LIMIT = 15;

  /**
   * Flood window in seconds (searchstax.settings search_window).
   */
  public const FLOOD_WINDOW = 10;

  /**
   * Max-age of a list with suggestions, and of the "no endpoint" answer.
   */
  public const MAX_AGE_OK = 900;

  /**
   * Max-age of an empty upstream answer or a failure.
   */
  public const MAX_AGE_EMPTY = 60;

  public function __construct(
    protected Autosuggest $autosuggest,
    protected FloodInterface $flood,
    protected Env $env,
    protected TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_search_suggest.autosuggest'),
      $container->get('flood'),
      $container->get('meck_search_suggest.env'),
      $container->get('datetime.time'),
    );
  }

  /**
   * The route callback.
   */
  public function suggest(Request $request): JsonResponse {
    $raw = $request->query->get('q', '');
    $q = Autosuggest::clean(is_string($raw) ? $raw : '');
    $usable = $this->autosuggest->usable();
    $short = mb_strlen($q) < Autosuggest::MIN_INPUT;

    if ($usable && !$short && $this->env->floodOn()) {
      $ip = (string) $request->getClientIp();
      if (!$this->flood->isAllowed(self::FLOOD_EVENT, self::FLOOD_LIMIT, self::FLOOD_WINDOW, $ip)) {
        // Not cacheable (plain JsonResponse): never stored by any cache.
        $response = new JsonResponse(['q' => $q, 'suggestions' => []], 429);
        $response->headers->set('Retry-After', (string) self::FLOOD_WINDOW);
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex');
        return $response;
      }
      $this->flood->register(self::FLOOD_EVENT, self::FLOOD_WINDOW, $ip);
    }

    $result = $this->autosuggest->suggest($q);
    $max_age = in_array($result['status'], ['empty', 'failed'], TRUE) ? self::MAX_AGE_EMPTY : self::MAX_AGE_OK;
    $response = new CacheableJsonResponse(['q' => $q, 'suggestions' => $result['suggestions']]);
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheContexts(['url.query_args:q'])
      ->setCacheTags([SuggestSettings::TAG_AUTOSUGGEST])
      ->setCacheMaxAge($max_age));
    $response->setPublic();
    $response->setMaxAge($max_age);
    $response->setSharedMaxAge($max_age);
    // The internal page cache ignores max-age and reads Expires instead.
    $response->setExpires(new \DateTimeImmutable('@' . ($this->time->getRequestTime() + $max_age)));
    $response->headers->set('X-Robots-Tag', 'noindex');
    return $response;
  }

}
