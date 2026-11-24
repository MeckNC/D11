<?php
use Drupal\meck_air_quality\Endpoints;
use Drupal\meck_air_quality\Redactor;
check('redactor removes key and API_KEY params', function () {
  $k = 'ABCDEF12-3456-7890-ABCD-EF1234567890';
  $s = Redactor::redact("GET https://www.airnowapi.org/aq/forecast/zipCode/?zipCode=28202&API_KEY=$k failed ($k)", $k);
  if (str_contains($s, $k)) throw new Exception($s);
  if (!str_contains($s, 'API_KEY=[redacted]')) throw new Exception($s);
  eq(Redactor::redact('api_key=zzz&x=1', null), 'api_key=[redacted]&x=1');
});
check('forecast URL fixed host, validated zip', function () {
  $u = Endpoints::forecastUrl('28202', 'k');
  eq(parse_url($u, PHP_URL_HOST), 'www.airnowapi.org'); eq(parse_url($u, PHP_URL_SCHEME), 'https');
  foreach (['2820', '28202&x=1', 'abcde', '../x', ''] as $z) { try { Endpoints::forecastUrl($z, 'k'); throw new Exception("accepted $z"); } catch (InvalidArgumentException $e) {} }
});
check('county URL is exact fixed read-only query', function () {
  $u = Endpoints::countyUrl();
  eq(parse_url($u, PHP_URL_HOST), 'maps.mecklenburgcountync.gov');
  parse_str(parse_url($u, PHP_URL_QUERY), $q);
  eq($q['fields'], 'top 1 site,parameter,aqi,category');
  eq($q['table'], 'AirNowData');
});
check('allowlist', function () {
  eq(Endpoints::isAllowed('https://www.airnowapi.org/aq/x'), true);
  eq(Endpoints::isAllowed('http://www.airnowapi.org/aq/x'), false);
  eq(Endpoints::isAllowed('https://evil.example/aq'), false);
  eq(Endpoints::isAllowed('https://www.airnowapi.org.evil.example/'), false);
});
check('legacy publicly exposed key never present in module (hash comparison only)', function () {
  $root = dirname(__DIR__, 2);
  $legacyHash = '51d9121b5e4ac6a9fc86f368e1619060dfc3e95f060c7654e417b79052bc74fd';
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    preg_match_all('/[A-F0-9]{8}-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{12}/i', file_get_contents((string) $f), $m);
    foreach ($m[0] as $g) if (hash('sha256', strtoupper($g)) === $legacyHash) throw new Exception("legacy key in $f");
  }
});
