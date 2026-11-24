<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads Ravnur's public channel list and resolves Live / Recorded.
 *
 * Shared by the status JSON route and optional cron polling. Results are
 * cached for LiveStatus::MAX_AGE seconds. A successful resolve also feeds
 * StatusChangeLogger (baseline once, then flips only).
 */
final class LiveStatus {

  /**
   * Cache id for the channel id => live map.
   */
  public const CACHE_CID = 'ravnur_live_stream:live_status';

  /**
   * Seconds a status is cached (here and by browsers and Varnish).
   */
  public const MAX_AGE = 60;

  /**
   * Default channel list endpoint (MeckTV portal).
   */
  public const DEFAULT_ENDPOINT = 'https://mecklenburg.ravnur.com/api/v1.0/live/channel';

  public function __construct(
    protected ClientInterface $httpClient,
    protected CacheBackendInterface $cache,
    protected ConfigFactoryInterface $configFactory,
    protected TimeInterface $time,
    protected LoggerInterface $logger,
    protected StatusChangeLogger $statusChangeLogger,
  ) {}

  /**
   * Live / Recorded / unknown for one channel id.
   *
   * @return bool|null
   *   TRUE = Live, FALSE = Recorded, NULL = list unreadable or bad id.
   */
  public function isLive(string $channel): ?bool {
    if (!preg_match('/^' . RavnurUrl::ID_PATTERN . '$/', $channel)) {
      return NULL;
    }
    $channels = $this->channels();
    if ($channels === NULL) {
      return NULL;
    }
    // Missing from a readable list = Recorded (idle channels may be omitted).
    $live = $channels[$channel] ?? FALSE;
    $this->statusChangeLogger->observe($channel, $live, StatusChangeLogger::SOURCE_ACTIVE_EVENT);
    return $live;
  }

  /**
   * Resolves every configured cron channel (site status + optional extra).
   *
   * @return array<string, bool|null>
   *   Channel id => live value (NULL when the list could not be read).
   */
  public function pollConfiguredChannels(): array {
    $out = [];
    foreach ($this->cronChannels() as $channel) {
      $out[$channel] = $this->isLive($channel);
    }
    return $out;
  }

  /**
   * Channel ids cron should check (unique, non-empty).
   *
   * @return list<string>
   */
  public function cronChannels(): array {
    $config = $this->configFactory->get('ravnur_live_stream.settings');
    $ids = [
      StreamData::channel((string) $config->get('status_channel')) ?: StreamData::DEFAULT_STATUS_CHANNEL,
      StreamData::channel((string) $config->get('cron_extra_channel')),
    ];
    $unique = [];
    foreach ($ids as $id) {
      if ($id !== '' && !in_array($id, $unique, TRUE)) {
        $unique[] = $id;
      }
    }
    return $unique;
  }

  /**
   * Channel id => live, from the cached channel list.
   *
   * @return array<string, bool>|null
   *   NULL when the list could not be read.
   */
  public function channels(): ?array {
    $cached = $this->cache->get(self::CACHE_CID);
    if ($cached) {
      return $cached->data;
    }
    $data = NULL;
    $endpoint = self::endpoint((string) $this->configFactory->get('ravnur_live_stream.settings')->get('live_status_endpoint'));
    try {
      $response = $this->httpClient->request('GET', $endpoint, [
        'timeout' => 4,
        'connect_timeout' => 3,
        'headers' => ['Accept' => 'application/json'],
        'allow_redirects' => FALSE,
      ]);
      $json = json_decode((string) $response->getBody(), TRUE);
      $items = is_array($json) ? ($json['items'] ?? NULL) : NULL;
      if (is_array($items)) {
        $data = [];
        foreach ($items as $item) {
          if (is_array($item) && isset($item['id']) && is_string($item['id']) && array_key_exists('activeEventId', $item)) {
            $data[$item['id']] = $item['activeEventId'] !== NULL && $item['activeEventId'] !== '';
          }
        }
      }
    }
    catch (\Throwable $e) {
      $this->logger->warning('Ravnur live status could not be read from @url: @message', [
        '@url' => $endpoint,
        '@message' => $e->getMessage(),
      ]);
    }
    // Failures are cached too, so a Ravnur outage costs one request a minute.
    $this->cache->set(self::CACHE_CID, $data, $this->time->getRequestTime() + self::MAX_AGE);
    return $data;
  }

  /**
   * The configured endpoint if it is an https *.ravnur.com URL.
   */
  public static function endpoint(string $url): string {
    $url = trim($url);
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if ($url !== '' && str_starts_with($url, 'https://') && RavnurUrl::isRavnurHost($host) && !preg_match('/[\x00-\x20"\'<>\\\\`]/', $url)) {
      return $url;
    }
    return self::DEFAULT_ENDPOINT;
  }

}
