<?php
use Drupal\meck_air_quality\Normalizer;
check('absent ozone gets explicit unavailable row without fake AQI/category', function () {
 $d=Normalizer::forecast(fx('forecast-current.json'),new DateTimeImmutable('2026-11-07T14:00:00Z'));
 eq(count($d[0]['items']),2);eq($d[0]['items'][0]['pollutant'],'Ozone');
 eq($d[0]['items'][0]['missing'],true);eq($d[0]['items'][0]['aqi'],null);eq($d[0]['items'][0]['category'],null);
 eq($d[0]['items'][1]['aqi'],25);
});
check('absent PM2.5 gets explicit row; whole unavailable feed stays empty', function () {
 $d=Normalizer::forecast([['dateValid'=>'2026-11-07','parameterName'=>'OZONE','aqi'=>54]],new DateTimeImmutable('2026-11-07T14:00:00Z'));
 eq($d[0]['items'][0]['aqi'],54);eq($d[0]['items'][1]['pollutant'],'PM2.5');eq($d[0]['items'][1]['missing'],true);
 eq(Normalizer::forecast([],new DateTimeImmutable('now')),[]);
});
check('complete forecasts have no missing rows', function () {
 $d=Normalizer::forecast(fx('forecast-normal.json'),new DateTimeImmutable('2026-11-06T14:00:00Z'));
 foreach($d as $day)foreach($day['items'] as $row)eq($row['missing'],false);
});
