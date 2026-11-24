<?php
use Drupal\meck_air_quality\Aqi;
check('category boundaries', function () {
  foreach ([0=>1,50=>1,51=>2,100=>2,101=>3,150=>3,151=>4,200=>4,201=>5,300=>5,301=>6,500=>6,999=>6] as $a => $c) eq(Aqi::categoryForAqi($a), $c, "aqi $a");
});
check('invalid aqi values', function () {
  foreach ([-1, -5, 'abc', '', null, 1000, 3.7, [], '12x'] as $v) eq(Aqi::parseAqi($v), null, var_export($v, true));
  eq(Aqi::parseAqi('0'), 0); eq(Aqi::parseAqi(42), 42); eq(Aqi::parseAqi(' 48 '), 48);
});
check('labels for all 6', function () {
  eq(Aqi::label(1), 'Good'); eq(Aqi::label(3), 'Unhealthy for Sensitive Groups'); eq(Aqi::label(6), 'Hazardous'); eq(Aqi::label(9), null);
});
check('badge contrast >= 4.5 for all 6 categories', function () {
  foreach (Aqi::PALETTE as $n => $p) { $r = Aqi::contrast($p['badge_text'], $p['badge_bg']); if ($r < 4.5) throw new Exception("cat $n contrast $r"); }
  eq(count(Aqi::PALETTE), 6);
});
check('dot non-text contrast >= 3 vs white card OR has border', function () {
  foreach (Aqi::PALETTE as $n => $p) { $r = Aqi::contrast($p['dot'], '#ffffff'); if ($r < 3 && empty($p['dot_border'])) throw new Exception("cat $n dot $r"); }
});
