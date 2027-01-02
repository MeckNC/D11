<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Server-side, cached, rate-limit-friendly retrieval of both feeds.
 *
 * Raw (bounded) JSON is cached; normalization runs on every read so forecast
 * "Today/Tomorrow" labels roll over correctly even from cache.
 */
final class AirQualityFetcher {
 private array $requestAttempts=[];

  public const FRESH_SECONDS = 900;
  public const MAX_STALE_SECONDS = 21600;
  public const BACKOFF_SECONDS = 300;
  public const MAX_BYTES = 262144;
  public const MAX_FILE_BYTES = 8388608;

  /**
   * Returns the API key or NULL.
   *
   * @var \Closure
   */
  private \Closure $key;

  public function __construct(
    private readonly ClientInterface $client,
    private readonly CacheBackendInterface $cache,
    private readonly TimeInterface $time,
    private readonly LoggerInterface $logger,
    callable $key,
    private readonly string $zip,
    private readonly ?\Drupal\Core\Lock\LockBackendInterface $lock = NULL,
  ) {
    $this->key = \Closure::fromCallable($key);
  }

  /**
   * Service factory.
   */
  public static function create(ContainerInterface $c): self {
    return new self(
      $c->get('http_client'),
      $c->get('cache.default'),
      $c->get('datetime.time'),
      $c->get('logger.factory')->get('meck_air_quality'),
      $c->get('meck_air_quality.key_provider'),
      (string) ($c->get('config.factory')->get('meck_air_quality.settings')->get('zip') ?? ''),
      $c->get('lock'),
    );
  }

  /**
   * Both panels: ['state' => ok|stale|unavailable|not_configured, 'data'].
   */
  public function get(): array {
    $now = (new \DateTimeImmutable('@' . $this->time->getCurrentTime()));
    $current = $this->load('current', fn() => Endpoints::countyUrl());
    $current['data'] = $current['raw'] !== NULL ? Normalizer::current($current['raw']) : NULL;

    $key = ($this->key)();
    if (!is_string($key) || $key === '' || !preg_match('/^\d{5}$/', $this->zip)) {
      // Without a key: AirNow's public file, which has the same forecast.
      $forecast = $this->load('forecast:area', fn() => Endpoints::PUBLIC_FORECASTS);
    }
    else {
      $forecast = $this->load('forecast:' . $this->zip, fn() => Endpoints::forecastUrl($this->zip, $key), $key);
    }
    $forecast['data'] = $forecast['raw'] !== NULL ? Normalizer::forecast($forecast['raw'], $now) : [];

    foreach ([&$current, &$forecast] as &$panel) {
      if ($panel['state'] !== 'not_configured' && ($panel['data'] === NULL || $panel['data'] === [])) {
        $panel['state'] = 'unavailable';
        $panel['data'] = $panel['data'] === [] ? [] : NULL;
      }
      unset($panel['raw']);
    }
    return ['current' => $current, 'forecast' => $forecast];
  }

  /**
   * Cache-first load with stale fallback and failure backoff.
   */
  private function load(string $source, callable $url, ?string $key = NULL): array {
    $cid = 'meck_air_quality:' . $source;
    $now=$this->time->getCurrentTime();$entry=$this->cache->get($cid)->data??NULL;
    $result=function(string $state,string $disposition)use($cid,&$entry):array{
      $fetched=is_array($entry)?(int)$entry['fetched']:($this->cache->get($cid.':retrieved')->data??NULL);
      $checked=$this->cache->get($cid.':checked')->data??NULL;
   $attempt=$this->requestAttempts[$cid]??NULL;if($attempt && $attempt['request']===$this->time->getRequestTime())$disposition=$attempt['disposition'];
      return ['state'=>$state,'raw'=>in_array($state,['ok','stale'],TRUE)?($entry['raw']??NULL):NULL,'timing'=>Timing::view($state,$fetched,$checked,$this->time->getCurrentTime(),$disposition)];
    };
    $age=is_array($entry)?$now-(int)$entry['fetched']:PHP_INT_MAX;
    if($age<self::FRESH_SECONDS)return $result('ok','cache');
    $fallback=fn(string $why)=>$result(is_array($entry)&&$this->time->getCurrentTime()-(int)$entry['fetched']<self::MAX_STALE_SECONDS?'stale':'unavailable',$why);
    if($this->cache->get($cid.':backoff'))return $fallback('backoff');
    if($this->lock&&!$this->lock->acquire($cid.':fetch',30)){
      // Another visitor's request is getting it. With nothing earlier to show, wait for it.
      if(is_array($entry)||$this->lock->wait($cid.':fetch',8)||!$this->lock->acquire($cid.':fetch',30))return $fallback('busy');
    }
    try {
      $entry=$this->cache->get($cid)->data??NULL;
      if(is_array($entry)&&$this->time->getCurrentTime()-(int)$entry['fetched']<self::FRESH_SECONDS)return $result('ok','cache');
      if($this->cache->get($cid.':backoff'))return $fallback('backoff');
      $now=$this->time->getCurrentTime();$this->cache->set($cid.':checked',$now,$now+86400);
      try {
        $raw=$this->fetch($url());$done=$this->time->getCurrentTime();$entry=['raw'=>$raw,'fetched'=>$done];
        $this->cache->set($cid,$entry,$done+self::MAX_STALE_SECONDS);$this->cache->set($cid.':retrieved',$done,$done+86400);
        $this->requestAttempts[$cid]=['request'=>$this->time->getRequestTime(),'disposition'=>'source'];return $result('ok','source');
      }catch(\Throwable $e){
        $this->logger->warning('Air quality @source request failed: @msg',['@source'=>$source,'@msg'=>Redactor::redact($e->getMessage(),$key)]);
        $this->cache->set($cid.':backoff',TRUE,$this->time->getCurrentTime()+self::BACKOFF_SECONDS);
        $this->requestAttempts[$cid]=['request'=>$this->time->getRequestTime(),'disposition'=>'failed'];return $fallback('failed');
      }
    }finally{$this->lock?->release($cid.':fetch');}
  }

  /**
   * Bounded HTTPS GET of an allowlisted URL, decoded JSON.
   */
  private function fetch(string $url): mixed {
    if (!Endpoints::isAllowed($url)) {
      throw new \RuntimeException('Endpoint not allowed.');
    }
    $response = $this->client->request('GET', $url, [
      'timeout' => $url === Endpoints::PUBLIC_FORECASTS ? 10 : 5,
      'connect_timeout' => 3,
      'allow_redirects' => FALSE,
      'verify' => TRUE,
      'http_errors' => TRUE,
      'headers' => ['Accept' => 'application/json'],
    ]);
    if ($response->getStatusCode() !== 200) {
      throw new \RuntimeException('Unexpected HTTP status ' . $response->getStatusCode());
    }
    if ($url === Endpoints::PUBLIC_FORECASTS) {
      return self::area($response->getBody());
    }
    $body = $response->getBody()->read(self::MAX_BYTES + 1);
    if (strlen($body) > self::MAX_BYTES) {
      throw new \RuntimeException('Response too large.');
    }
    return json_decode($body, TRUE, 16, JSON_THROW_ON_ERROR);
  }

  /**
   * The County's forecasts in AirNow's public file, as its API gives them.
   *
   * Each line: issued, valid, time, zone, day, kind (F: forecast), primary,
   * area, state, latitude, longitude, pollutant, AQI, category, ...
   */
  private static function area(\Psr\Http\Message\StreamInterface $body): array {
    $text = '';
    while (!$body->eof() && strlen($text) <= self::MAX_FILE_BYTES) {
      $text .= $body->read(65536);
    }
    if (strlen($text) > self::MAX_FILE_BYTES) {
      throw new \RuntimeException('Response too large.');
    }
    $rows = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
      if (!str_contains($line, '|F|') || !str_contains($line, '|' . Endpoints::AREA . '|')) {
        continue;
      }
      $c = explode('|', $line);
      if (count($c) < 14 || $c[5] !== 'F' || !preg_match('~^(\d{2})/(\d{2})/(\d{2})$~', $c[1], $m)) {
        continue;
      }
      $rows[] = ['DateForecast' => "20$m[3]-$m[1]-$m[2]", 'ParameterName' => $c[11], 'AQI' => $c[12]];
    }
    if ($rows === []) {
      throw new \RuntimeException('The file has no forecast for the County.');
    }
    return $rows;
  }

}
