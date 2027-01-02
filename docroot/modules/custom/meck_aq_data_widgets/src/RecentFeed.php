<?php

declare(strict_types=1);

namespace Drupal\meck_aq_data_widgets;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Lock\LockBackendInterface;
use GuzzleHttp\ClientInterface;

/**
 * Fixed public requests used by airquality.mecknc.gov/data/recent.
 *
 * 15-minute cache, six-hour stale fallback, shared five-minute failure backoff.
 */
final class RecentFeed {

  private const BASE = 'https://maps.mecklenburgcountync.gov/rest/v1/';
  private const BACKOFF = 'meck_aq_data_widgets:recent:backoff';

  public function __construct(private ClientInterface $http, private CacheBackendInterface $cache, private TimeInterface $time, private ?LockBackendInterface $lock = NULL) {}

  public function today(): string {
    return (new \DateTimeImmutable('@' . $this->time->getCurrentTime()))->setTimezone(new \DateTimeZone('America/New_York'))->format('Y-m-d');
  }

  public function index(): array {
    return $this->get('meck_aq_data_widgets:recent:index', 'ws_aq_hdv.php', ['format' => 'json'], 4194304);
  }

  public function day(string $date): array {
    $date = Recent::date($date, $this->today());
    if ($date === NULL) {
      return ['state' => 'invalid', 'raw' => NULL, 'timing' => Timing::view('unavailable', NULL, NULL, $this->time->getCurrentTime(), 'none')];
    }
    // $date is validated above; no request value is otherwise interpolated.
    return $this->get('meck_aq_data_widgets:recent:day:' . $date, 'ws_aq_attributequery.php', [
      'format' => 'json', 'table' => 'highestdailyvalue', 'connection' => 'aqconnectionAQdata',
      'fields' => 'date,responsibleaqiprogramname,sitename,responsibleparametername,airqualityindex,parameterconcentration,categorycolorinteger,categorydescription',
      'parameters' => "date='" . $date . "' order by airqualityindex desc",
    ], 262144);
  }

  private function get(string $id, string $path, array $query, int $max): array {
    $entry = $this->cache->get($id)->data ?? NULL;
    $result = function (string $state, string $why) use ($id, &$entry): array {
      $fetched = is_array($entry) ? (int) $entry['fetched'] : NULL;
      $checked = $this->cache->get($id . ':checked')->data ?? NULL;
      return ['state' => $state, 'raw' => in_array($state, ['ok', 'stale'], TRUE) ? ($entry['raw'] ?? NULL) : NULL, 'timing' => Timing::view($state, $fetched, $checked, $this->time->getCurrentTime(), $why)];
    };
    $fresh = fn(): bool => is_array($entry) && $this->time->getCurrentTime() - (int) $entry['fetched'] < 900;
    $fallback = fn(string $why): array => $result(is_array($entry) && $this->time->getCurrentTime() - (int) $entry['fetched'] < 21600 ? 'stale' : 'unavailable', $why);
    if ($fresh()) {
      return $result('ok', 'cache');
    }
    if ($this->cache->get(self::BACKOFF)) {
      return $fallback('backoff');
    }
    if ($this->lock && !$this->lock->acquire($id . ':fetch', 30)) {
      // Another visitor's request is getting it. With nothing earlier to show,
      // wait for it.
      if (is_array($entry) || $this->lock->wait($id . ':fetch', 8) || !$this->lock->acquire($id . ':fetch', 30)) {
        return $fallback('busy');
      }
    }
    try {
      $entry = $this->cache->get($id)->data ?? NULL;
      if ($fresh()) {
        return $result('ok', 'cache');
      }
      $now = $this->time->getCurrentTime();
      $this->cache->set($id . ':checked', $now, $now + 86400);
      try {
        $r = $this->http->request('GET', self::BASE . $path, ['headers' => ['User-Agent' => 'MeckAQWidgets/1.0.11 (+https://airquality.mecknc.gov/data/recent)', 'Accept' => 'application/json'], 'query' => $query, 'timeout' => 5, 'connect_timeout' => 3, 'verify' => TRUE, 'allow_redirects' => FALSE, 'http_errors' => FALSE]);
        if ($r->getStatusCode() !== 200) {
          throw new \RuntimeException('status');
        }
        $body = $r->getBody();
        $s = '';
        while (!$body->eof() && strlen($s) <= $max) {
          $s .= $body->read(65536);
        }
        if (strlen($s) > $max) {
          throw new \RuntimeException('size');
        }
        $raw = json_decode($s, TRUE, 16, JSON_THROW_ON_ERROR);
        if (!is_array($raw) || !is_array($raw['rows'] ?? NULL)) {
          throw new \RuntimeException('shape');
        }
        $done = $this->time->getCurrentTime();
        $entry = ['fetched' => $done, 'raw' => $raw];
        $this->cache->set($id, $entry, $done + 21600);
        return $result('ok', 'source');
      }
      catch (\Throwable) {
        $this->cache->set(self::BACKOFF, TRUE, $this->time->getCurrentTime() + 300);
        return $fallback('failed');
      }
    }
    finally {
      $this->lock?->release($id . ':fetch');
    }
  }

}
