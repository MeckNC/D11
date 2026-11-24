<?php
use Drupal\meck_air_quality\Normalizer;
$tz = new DateTimeZone('America/New_York');
check('current: live fixture', function () use ($tz) {
  $c = Normalizer::current(fx('county-live-2026-11-06.json'), $tz);
  eq($c['aqi'], 48); eq($c['category'], 1); eq($c['category_label'], 'Good'); eq($c['pollutant'], 'PM2.5'); eq($c['observed'], null);
});
check('current: AQI 0 is valid', function () use ($tz) { eq(Normalizer::current(fx('county-zero.json'), $tz)['aqi'], 0); });
check('current: highest wins, category from AQI', function () use ($tz) {
  $c = Normalizer::current(fx('county-mixed.json'), $tz); eq($c['aqi'], 153); eq($c['category'], 4); eq($c['pollutant'], 'PM2.5');
});
check('current: malformed/negative/other pollutants -> null', function () use ($tz) {
  eq(Normalizer::current(fx('county-malformed.json'), $tz), null);
  foreach ([null, 'x', [], ['rows' => 'x'], ['rows' => []]] as $v) eq(Normalizer::current($v, $tz), null);
});
check('current: observed only with explicit zone, shown in Eastern', function () use ($tz) {
  $d = ['rows' => [['row' => ['parameter' => 'OZONE', 'aqi' => '35', 'datetime' => '2026-11-06T20:00:00Z']]]];
  eq(Normalizer::current($d, $tz)['observed'], 'Nov. 6, 2026 · 3:00 p.m. EST');
  $d['rows'][0]['row']['datetime'] = '2026-07-04T16:00:00Z';
  eq(Normalizer::current($d, $tz)['observed'], 'July 4, 2026 · 12:00 p.m. EDT');
  $d['rows'][0]['row']['datetime'] = '2026-11-06 15:00:00';
  eq(Normalizer::current($d, $tz)['observed'], null, 'zoneless');
});
check('forecast: today/tomorrow, PM10 ignored, -1 AQI keeps category', function () use ($tz) {
  $now = new DateTimeImmutable('2026-11-06 20:40', $tz);
  $f = Normalizer::forecast(fx('forecast-normal.json'), $now);
  eq(count($f), 2);
  eq($f[0]['heading'], 'Today · Nov. 6'); eq($f[1]['heading'], 'Tomorrow · Nov. 7');
  eq(array_column($f[0]['items'], 'pollutant'), ['Ozone', 'PM2.5']);
  eq($f[0]['items'][0]['aqi'], 35);
  eq($f[1]['items'][0]['category_label'], 'Moderate');
  eq($f[1]['items'][1]['aqi'], null); eq($f[1]['items'][1]['category_label'], 'Good');
});
check('forecast: after midnight Eastern, yesterday dropped (UTC server clock irrelevant)', function () use ($tz) {
  $now = (new DateTimeImmutable('2026-11-07 04:30', new DateTimeZone('UTC')));
  $f = Normalizer::forecast(fx('forecast-normal.json'), $now);
  eq($f[0]['heading'], 'Today · Nov. 6', 'still Nov 6 in Eastern at 23:30');
  $now = new DateTimeImmutable('2026-11-07 00:30', $tz);
  $f = Normalizer::forecast(fx('forecast-normal.json'), $now);
  eq($f[0]['heading'], 'Today · Nov. 7'); eq($f[1]['heading'], 'Tomorrow · Nov. 8');
  $f = Normalizer::forecast(fx('forecast-normal.json'), new DateTimeImmutable('2026-11-04 12:00', $tz));
  eq($f[0]['heading'], 'Friday · Nov. 6', 'non-adjacent uses weekday');
  eq(Normalizer::forecast(fx('forecast-normal.json'), new DateTimeImmutable('2026-11-20', $tz)), []);
});
check('forecast: malformed rows skipped', function () use ($tz) {
  eq(Normalizer::forecast(fx('forecast-malformed.json'), new DateTimeImmutable('2026-11-06', $tz)), []);
  foreach ([null, 'x', 5, ['a' => 1]] as $v) eq(Normalizer::forecast($v, new DateTimeImmutable('2026-11-06', $tz)), []);
});
check('forecast: legacy lowercase shape accepted', function () use ($tz) {
  $d = [['dateValid' => '2026-11-06', 'parameterName' => 'OZONE', 'aqi' => '20', 'categoryNumber' => '1']];
  eq(Normalizer::forecast($d, new DateTimeImmutable('2026-11-06 09:00', $tz))[0]['items'][0]['aqi'], 20);
});
check('AP month style', function () {
  eq(Normalizer::apDate(new DateTimeImmutable('2026-09-03')), 'Sept. 3');
  eq(Normalizer::apDate(new DateTimeImmutable('2026-03-03')), 'March 3');
});
