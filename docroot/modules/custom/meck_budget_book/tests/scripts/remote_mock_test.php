<?php

/**
 * @file
 * Remote mode with mocked HTTP responses (no network, no remote site).
 *
 * Run on a site with the module enabled:
 *   drush php:script modules/custom/meck_budget_book/tests/scripts/remote_mock_test.php
 *
 * Uses a fixed clock, an in-memory cache and Guzzle's MockHandler. The
 * site's own config, cache and data are not changed.
 */

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\MemoryBackend;
use Drupal\meck_budget_book\RemoteClient;
use Drupal\meck_budget_book\SnapshotStore;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

$feed = \Drupal::service('meck_budget_book.feed');
$years = $feed->years();
$newest = (int) $years['newest'];
$all = $feed->all($newest);
if (!$all) {
  echo "SKIP: no published year on this site.\n";
  return;
}
$slug = $all['departments'][0]['department']['slug'];

$clock = new class implements TimeInterface {
  public int $now = 1800000000;
  public function getRequestTime(): int { return $this->now; }
  public function getRequestMicroTime(): float { return $this->now; }
  public function getCurrentTime(): int { return $this->now; }
  public function getCurrentMicroTime(): float { return $this->now; }
};
$mock = new MockHandler();
$sent = [];
$stack = HandlerStack::create($mock);
$stack->push(function (callable $h) use (&$sent) {
  return function ($req, $o) use ($h, &$sent) {
    $sent[] = (string) $req->getUri();
    return $h($req, $o);
  };
});
$config = \Drupal::configFactory();
$cfg = new class($config) implements \Drupal\Core\Config\ConfigFactoryInterface {
  public function __construct(private $inner) {}
  public function get($name) {
    $c = $this->inner->getEditable($name);
    if ($name === 'meck_budget_book.settings') {
      $c->setData(['source' => 'remote', 'remote_url' => 'https://budget.example.gov']);
    }
    return $c;
  }
  public function __call($m, $a) { return $this->inner->$m(...$a); }
  public function getEditable($name) { return $this->inner->getEditable($name); }
  public function loadMultiple(array $names) { return $this->inner->loadMultiple($names); }
  public function reset($name = NULL) { return $this; }
  public function rename($old_name, $new_name) { return $this; }
  public function getCacheKeys() { return []; }
  public function clearStaticCache() { return $this; }
  public function listAll($prefix = '') { return $this->inner->listAll($prefix); }
  public function addOverride(\Drupal\Core\Config\ConfigFactoryOverrideInterface $o) {}
};
$cache = new MemoryBackend($clock);
$client = new RemoteClient(new Client(['handler' => $stack]), $cache, $cfg, \Drupal::state(), $clock, \Drupal::service('logger.factory'));
$json = fn($d) => new Response(200, ['Content-Type' => 'application/json'], json_encode($d));
$pass = 0;
$fail = 0;
$check = function (string $name, bool $ok) use (&$pass, &$fail) {
  echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
  $ok ? $pass++ : $fail++;
};

// 1. First read: one request for the newest all-departments file.
$mock->append($json($all));
$deps = $client->departments();
$check('departments() reads newest/departments/all once', count($sent) === 1 && str_ends_with($sent[0], '/budget/api/newest/departments/all'));
$check('dropdown has every department (' . count($deps) . ')', count($deps) === count($all['departments']) && isset($deps[$slug]));

// 2. Same file serves every department, no new request.
$d = $client->department($slug);
$client->department($all['departments'][1]['department']['slug'] ?? $slug);
$check('department() filters the cached file locally', count($sent) === 1 && $d['department']['slug'] === $slug);

// 3. Snapshot renders through Builder like local mode.
$mock->append($json($years));
foreach ($years['years'] as $y) {
  if ($y['fy'] !== $newest) {
    $mock->append($json($feed->all($y['fy'])));
  }
}
$snap = $client->snapshot($slug);
$check('snapshot() returns a SnapshotStore with the newest year', $snap instanceof SnapshotStore && $snap->newestPublished() == $newest);

// 4. Within the cache lifetime: no requests.
$n = count($sent);
$clock->now += RemoteClient::TTL - 60;
$client->departments();
$check('fresh copy used for 6 hours (no request)', count($sent) === $n);

// 5. Stale + remote down: old copy kept, warning, retry after 5 minutes.
$clock->now += 120;
$mock->reset();
$mock->append(new ConnectException('down', new Request('GET', 'x')));
$client->fetch('newest/departments/all');
$check('stale copy kept when the remote site is down', count($mock) === 0 && isset($client->departments()[$slug]));

// 6. 302 (sign-in wall) is reported with a hint.
$mock->reset();
$mock->append(new Response(302, ['Location' => 'https://accounts.example.com/login']), new Response(200, ['Content-Type' => 'text/html'], '<html>Sign in</html>'));
$r = $client->test('https://ide.example.gov');
$check('connection test explains a 302 sign-in redirect: ' . ($r['error'] ?? ''), isset($r['error']) && preg_match('/sign|302/i', $r['error']));

// 7. Wrong schema is refused.
$mock->append($json(['schema' => 2]));
$cache->deleteAll();
$check('schema other than 1 is refused (renders nothing)', $client->year() === NULL);

echo "\n$pass passed, $fail failed\n";
