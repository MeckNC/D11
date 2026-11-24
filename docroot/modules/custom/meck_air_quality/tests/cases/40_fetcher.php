<?php
use Drupal\meck_air_quality\AirQualityFetcher;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Exception\ConnectException;

if (!class_exists(Client::class)) { check('fetcher tests need Drupal vendor (set DRUPAL_ROOT)', fn() => throw new Exception('vendor missing')); return; }

final class TestClock implements \Drupal\Component\Datetime\TimeInterface {
  public function __construct(public int $t) {}
  public function getRequestTime(): int { return $this->t; }
  public function getRequestMicroTime(): float { return $this->t; }
  public function getCurrentTime(): int { return $this->t; }
  public function getCurrentMicroTime(): float { return $this->t; }
}
final class TestLogger extends \Psr\Log\AbstractLogger {
  public array $lines = [];
  public function log($level, \Stringable|string $message, array $context = []): void {
    $this->lines[] = strtr((string) $message, array_map('strval', array_filter($context, 'is_scalar')));
  }
}
const FAKE_KEY = '11111111-2222-3333-4444-555555555555';
function rig(array $responses, ?string $key = FAKE_KEY, ?TestClock $clock = NULL, ?\Drupal\Core\Cache\MemoryBackend $cache = NULL): array {
  $mock = new MockHandler($responses); $hist = new ArrayObject();
  $stack = HandlerStack::create($mock); $stack->push(Middleware::history($hist));
  $clock ??= new TestClock(strtotime('2026-11-06 20:00 America/New_York'));
  $cache ??= new \Drupal\Core\Cache\MemoryBackend($clock);
  $log = new TestLogger();
  $f = new AirQualityFetcher(new Client(['handler' => $stack]), $cache, $clock, $log, fn() => $key, '28202');
  return [$f, $hist, $log, $clock, $cache, $mock];
}
function ok(string $fixture): Response { return new Response(200, ['Content-Type' => 'application/json'], file_get_contents(__DIR__ . "/../fixtures/$fixture")); }

check('fetcher: both ok', function () {
  [$f, , $log] = rig([ok('county-live-2026-11-06.json'), ok('forecast-normal.json')]);
  $d = $f->get();
  eq($d['current']['state'], 'ok'); eq($d['current']['data']['aqi'], 48);
  eq($d['forecast']['state'], 'ok'); eq($d['forecast']['data'][0]['heading'], 'Today · Nov. 6');
});
check('fetcher: fresh cache means no second request (rate-limit friendly)', function () {
  [$f, $hist] = rig([ok('county-live-2026-11-06.json'), ok('forecast-normal.json')]);
  $f->get(); $f->get(); $f->get();
  eq(count($hist), 2);
});
check('fetcher: missing key -> not_configured, no forecast request', function () {
  [$f, $hist] = rig([ok('county-live-2026-11-06.json')], NULL);
  $d = $f->get(); eq($d['forecast']['state'], 'not_configured'); eq($d['current']['state'], 'ok'); eq(count($hist), 1);
});
check('fetcher: network failure -> unavailable, key redacted in logs, backoff', function () {
  $req = new Request('GET', 'https://www.airnowapi.org/aq/forecast/zipCode/?API_KEY=' . FAKE_KEY);
  [$f, $hist, $log] = rig([new Response(500), new ConnectException('cURL error 28 for https://www.airnowapi.org/?API_KEY=' . FAKE_KEY, $req)]);
  $d = $f->get();
  eq($d['current']['state'], 'unavailable'); eq($d['forecast']['state'], 'unavailable');
  $all = implode("\n", $log->lines);
  if (str_contains($all, FAKE_KEY)) throw new Exception('key leaked: ' . $all);
  if (!str_contains($all, '[redacted]')) throw new Exception('expected redaction marker: ' . $all);
  $f->get(); eq(count($hist), 2, 'backoff prevents retry');
  if (str_contains(json_encode($d), FAKE_KEY)) throw new Exception('key in payload');
});
check('fetcher: stale fallback within 6h, unavailable after', function () {
  $clock = new TestClock(strtotime('2026-11-06 12:00 America/New_York'));
  $cache = new \Drupal\Core\Cache\MemoryBackend($clock);
  [$f] = rig([ok('county-live-2026-11-06.json'), ok('forecast-normal.json')], FAKE_KEY, $clock, $cache); $f->get();
  $clock->t += 3600;
  [$f2] = rig([new Response(503), new Response(503)], FAKE_KEY, $clock, $cache);
  $d = $f2->get(); eq($d['current']['state'], 'stale'); eq($d['current']['data']['aqi'], 48); eq($d['forecast']['state'], 'stale');
  $clock->t += 7 * 3600;
  [$f3] = rig([new Response(503), new Response(503)], FAKE_KEY, $clock, $cache);
  $d = $f3->get(); eq($d['current']['state'], 'unavailable'); eq($d['current']['data'], null);
});
check('fetcher: malformed JSON / oversize / redirect treated as failure', function () {
  [$f] = rig([new Response(200, [], '{not json'), new Response(200, [], str_repeat('[', 10) . str_repeat(' ', 300000))]);
  $d = $f->get(); eq($d['current']['state'], 'unavailable'); eq($d['forecast']['state'], 'unavailable');
  [$f] = rig([new Response(302, ['Location' => 'https://evil.example/']), ok('forecast-normal.json')]);
  eq($f->get()['current']['state'], 'unavailable');
});
check('fetcher: forecast normalized at read time (rollover from cache)', function () {
  $clock = new TestClock(strtotime('2026-11-06 23:50 America/New_York'));
  [$f] = rig([ok('county-live-2026-11-06.json'), ok('forecast-normal.json')], FAKE_KEY, $clock);
  eq($f->get()['forecast']['data'][0]['heading'], 'Today · Nov. 6');
  $clock->t += 20 * 60;
  eq($f->get()['forecast']['data'][0]['heading'], 'Today · Nov. 7');
});
check('fetcher: bad zip config -> not_configured without request', function () {
  $mock = new MockHandler([ok('county-live-2026-11-06.json')]); $clock = new TestClock(time());
  $f = new AirQualityFetcher(new Client(['handler' => HandlerStack::create($mock)]), new \Drupal\Core\Cache\MemoryBackend($clock), $clock, new TestLogger(), fn() => FAKE_KEY, 'x&y=1');
  eq($f->get()['forecast']['state'], 'not_configured');
});
