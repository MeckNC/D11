<?php

declare(strict_types=1);

namespace Drupal\ravnur_hls_test\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\PageCache\ResponsePolicy\KillSwitch;
use Drupal\Core\Url;
use GuzzleHttp\ClientInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * TEST ONLY: current Ravnur embed next to a native HLS player.
 */
final class HlsTestController implements ContainerInjectionInterface {

  /**
   * Channels on the picker. Only these ids are ever sent to Ravnur.
   */
  public const CHANNELS = [
    'ny1WRe' => [
      'label' => 'Mecklenburg County 24/7',
      'hls' => 'https://mecklenburg-admin.ravnur.com/channels/1-ny1WRe/master.m3u8',
      'live_lookup' => FALSE,
    ],
    'WRkqyx' => [
      'label' => 'BOCC live',
      'hls' => NULL,
      'live_lookup' => TRUE,
    ],
  ];

  public const EMBED = 'https://mecklenburg-embed.ravnur.com/embed/live/';
  public const API = 'https://mecklenburg-embed.ravnur.com/api/v1.0/live/';
  public const MAX_AGE = 15;

  public function __construct(
    protected ClientInterface $httpClient,
    protected CacheBackendInterface $cache,
    protected TimeInterface $time,
    protected KillSwitch $killSwitch,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('http_client'),
      $container->get('cache.default'),
      $container->get('datetime.time'),
      $container->get('page_cache_kill_switch'),
    );
  }

  /**
   * Embed URL for a channel id.
   */
  public static function embedUrl(string $id): string {
    return self::EMBED . rawurlencode($id) . '?autostart=1&mute=1&countdown=1&allowfullscreen=1';
  }

  /**
   * The test page.
   */
  public function page(): array {
    $channels = [];
    foreach (self::CHANNELS as $id => $c) {
      $channels[$id] = [
        'id' => $id,
        'label' => $c['label'],
        'hls' => $c['hls'],
        'embed' => self::embedUrl($id),
        'lookup' => $c['live_lookup'],
      ];
    }
    return [
      '#theme' => 'ravnur_hls_test',
      '#channels' => $channels,
      '#default_channel' => 'ny1WRe',
      '#iframe_src' => self::embedUrl('ny1WRe'),
      '#attached' => [
        'library' => ['ravnur_hls_test/test'],
        'drupalSettings' => [
          'ravnurHlsTest' => [
            'channels' => $channels,
            'liveUrl' => Url::fromRoute('ravnur_hls_test.live', ['channel' => 'CHANNEL'])->toString(),
          ],
        ],
      ],
      '#cache' => ['max-age' => 3600],
    ];
  }

  /**
   * JSON {status, source, transcriptions} for one channel.
   */
  public function live(string $channel): JsonResponse {
    $this->killSwitch->trigger();
    if (!isset(self::CHANNELS[$channel])) {
      return new JsonResponse(['error' => 'Unknown channel'], 404);
    }
    $cid = 'ravnur_hls_test:live:' . $channel;
    $cached = $this->cache->get($cid);
    if ($cached) {
      $data = $cached->data;
      $data['cached'] = TRUE;
    }
    else {
      $data = [
        'channel' => $channel,
        'status' => NULL,
        'source' => NULL,
        'channelSource' => NULL,
        'transcriptions' => NULL,
        'title' => NULL,
        'error' => NULL,
      ];
      try {
        $response = $this->httpClient->request('POST', self::API . rawurlencode($channel), [
          'timeout' => 5,
          'connect_timeout' => 5,
          'json' => new \stdClass(),
          'headers' => ['Accept' => 'application/json'],
          'allow_redirects' => FALSE,
        ]);
        $json = json_decode((string) $response->getBody(), TRUE);
        if (is_array($json)) {
          $data['status'] = $json['status'] ?? NULL;
          $data['source'] = self::httpsUrl($json['source'] ?? NULL);
          $data['channelSource'] = self::httpsUrl($json['channelSource'] ?? NULL);
          $data['transcriptions'] = $json['transcriptions'] ?? NULL;
          $data['title'] = is_string($json['title'] ?? NULL) ? $json['title'] : NULL;
        }
        else {
          $data['error'] = 'Ravnur returned no JSON';
        }
      }
      catch (\Throwable $e) {
        $data['error'] = 'Ravnur could not be reached';
      }
      $this->cache->set($cid, $data, $this->time->getRequestTime() + self::MAX_AGE);
      $data['cached'] = FALSE;
    }
    $response = new JsonResponse($data);
    $response->setPublic();
    $response->setMaxAge(self::MAX_AGE);
    $response->headers->set('X-Robots-Tag', 'noindex');
    return $response;
  }

  /**
   * A string that is an https URL, else NULL.
   */
  protected static function httpsUrl(mixed $url): ?string {
    if (is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)) {
      return $url;
    }
    return NULL;
  }

}
