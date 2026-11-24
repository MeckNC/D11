<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Controller;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\ravnur_live_stream\LiveStatus;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Live status of a Ravnur channel, for the optional "Live" / "Recorded" badge.
 *
 * Prototype (1.3.0, off by default per card). The browser cannot ask Ravnur
 * itself (the portal API sends no CORS header), so the card polls this
 * route. One server-side request to the portal's public channel list
 * (GET {endpoint}, the list the MeckTV portal uses) is made per minute at
 * most and cached; a channel is live while its "activeEventId" is set,
 * which is what the portal's own player uses to switch to the live event.
 * The endpoint is not a documented Ravnur API: on any error the answer is
 * "unknown" and the card shows nothing.
 *
 * Only a true, false or null value is returned, never Ravnur data. Status
 * flips are written by StatusChangeLogger (watchdog + text file).
 */
final class LiveStatusController implements ContainerInjectionInterface {

  /**
   * Default channel list endpoint (MeckTV portal).
   */
  public const DEFAULT_ENDPOINT = LiveStatus::DEFAULT_ENDPOINT;

  /**
   * Seconds a status is cached (here and by browsers and Varnish).
   */
  public const MAX_AGE = LiveStatus::MAX_AGE;

  public function __construct(
    protected LiveStatus $liveStatus,
    protected KillSwitch $killSwitch,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('ravnur_live_stream.live_status'),
      $container->get('page_cache_kill_switch'),
    );
  }

  /**
   * Returns {"live": true|false|null} for one channel id.
   */
  public function status(string $channel): JsonResponse {
    // Drupal's internal page cache ignores max-age; keep it out so the
    // answer is never older than a minute. Varnish/CDN still cache 60 s.
    $this->killSwitch->trigger();
    $live = $this->liveStatus->isLive($channel);
    $response = new JsonResponse(['live' => $live]);
    $response->setPublic();
    $response->setMaxAge(self::MAX_AGE);
    $response->headers->set('X-Robots-Tag', 'noindex');
    return $response;
  }

  /**
   * The configured endpoint if it is an https *.ravnur.com URL.
   */
  public static function endpoint(string $url): string {
    return LiveStatus::endpoint($url);
  }

}
