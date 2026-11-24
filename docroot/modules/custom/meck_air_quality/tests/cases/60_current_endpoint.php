<?php
use Drupal\meck_air_quality\Endpoints;
use Drupal\meck_air_quality\Normalizer;
use GuzzleHttp\Psr7\Response;
check('current forecast endpoint and valid parameters (retired endpoint regression)', function () {
  $u = Endpoints::forecastUrl('28202', 'test-key');
  eq(parse_url($u, PHP_URL_PATH), '/aq/forecast/current/');
  parse_str(parse_url($u, PHP_URL_QUERY), $q);
  eq(array_keys($q), ['format', 'zipCode', 'API_KEY']);
  eq($q['zipCode'], '28202'); eq($q['format'], 'application/json');
});
check('actual lowercase schema dates in Eastern, missing ozone never invented', function () {
  $now = new DateTimeImmutable('2026-11-07T14:00:00Z');
  $d = Normalizer::forecast(fx('forecast-current.json'), $now);
  eq(count($d), 2); eq($d[0]['heading'], 'Today · Nov. 7'); eq($d[1]['heading'], 'Tomorrow · Nov. 8');
  eq(array_column($d[0]['items'], 'pollutant'), ['Ozone', 'PM2.5']); eq($d[0]['items'][1]['aqi'], 25);
  eq($d[1]['items'][1]['aqi'], 33); eq($d[1]['items'][1]['category_label'], 'Good');
  $d = Normalizer::forecast(fx('forecast-current.json'), new DateTimeImmutable('2026-11-08T05:01:00Z'));
  eq($d[0]['heading'], 'Today · Nov. 8'); eq($d[1]['heading'], 'Tomorrow · Nov. 9');
});
check('HTTP 410 retirement error is unavailable and backoff applies', function () {
  [$f, $hist] = rig([ok('county-live-2026-11-06.json'), new Response(410, [], '{"WebServiceError":[{"Message":"This web service has been retired as of October 1, 2026."}]}')]);
  $d = $f->get(); eq($d['current']['state'], 'ok'); eq($d['forecast']['state'], 'unavailable');
  $f->get(); eq(count($hist), 2);
});
