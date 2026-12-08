<?php
require (getenv('DRUPAL_ROOT') ?: '/workspace/drupal-test/d11').'/vendor/autoload.php';
// #570: ApDate (meck_component_base) for the AP time stamps.
spl_autoload_register(function($c){$p='Drupal\\meck_component_base\\';if(str_starts_with($c,$p)){$f=dirname(__DIR__,2).'/meck_component_base/src/'.str_replace('\\','/',substr($c,strlen($p))).'.php';if(is_file($f))require $f;}});

spl_autoload_register(function($c){$p='Drupal\\meck_aq_data_widgets\\';if(str_starts_with($c,$p)){ $f=dirname(__DIR__).'/src/'.str_replace('\\','/',substr($c,strlen($p))).'.php';if(is_file($f))require $f;}});
$n=0;$fails=0;
function eq($a,$b){if($a!==$b)throw new Exception('expected '.json_encode($b).' got '.json_encode($a));}
function test($name,$f){global $n,$fails;try{$f();$n++;echo "PASS $name\n";}catch(Throwable $e){$fails++;echo "FAIL $name: ".$e->getMessage()."\n";}}
use Drupal\meck_aq_data_widgets\Data;
use Drupal\meck_aq_data_widgets\Aqi;
test('zero, highest, invalid, category and no invented timestamp',function(){
 $r=Data::stations(['rows'=>[['row'=>['site'=>'A','parameter'=>'OZONE','aqi'=>'0']],['row'=>['site'=>'B','parameter'=>'PM2.5','aqi'=>'501']],['row'=>['site'=>'X','parameter'=>'OZONE','aqi'=>'-999']]]]);
 eq(count($r),3);eq($r[2]['aqi'],null);eq($r[0]['aqi'],0);eq($r[1]['category'],6);eq(Data::highest($r)['aqi'],501);eq($r[0]['observed'],null);
 eq(Data::stations(['rows'=>'broken']),[]);eq(Data::highest([]),null);
});
test('all category text contrasts',function(){foreach(Aqi::PALETTE as $p)if(Aqi::contrast($p['badge_bg'],$p['badge_text'])<4.5)throw new Exception('contrast');});
test('style whitelist and per-instance default',function(){eq(Data::style('dial'),'dial');eq(Data::style('bar'),'bar');eq(Data::style('<script>'),'bar');});
test('source timestamp requires zone and validates calendar',function(){eq(Data::observed('2026-11-07 12:00'),null);eq(Data::observed('2026-11-07T17:00:00Z'),'Nov. 7, 2026 · 12:00 p.m. EST');eq(Data::observed('2026-02-30T17:00:00Z'),null);});
test('weather zeros, disabled flag, unknown and source period',function(){
 $w=Data::weather(['rows'=>[['row'=>['ParameterName'=>'PREC','finalvalue'=>'0','RawLoggerFlags'=>'']],['row'=>['ParameterName'=>'TEMPOF','finalvalue'=>'68','RawLoggerFlags'=>'bad']]]]);
 eq($w['Precipitation']['value'],'0 mm');eq($w['Temperature']['value'],'Sensor disabled');eq($w['Humidity']['value'],'Unavailable');
});
test('registry requires confirmed source and valid coordinates',function(){
 eq(Data::registry([['id'=>'A','lat'=>35,'lon'=>-80,'verified'=>false]]),[]);
 $r=Data::registry([['id'=>'A','lat'=>35,'lon'=>-80,'verified'=>true,'source'=>'https://example.gov/sites','datum'=>'WGS84'],['id'=>'B','lat'=>200,'lon'=>1,'verified'=>true,'source'=>'https://example.gov','datum'=>'WGS84']]);eq(count($r),1);
});
test('map coordinates are not inferred from names',function(){eq(Data::registry([['name'=>'Charlotte','verified'=>true]]),[]);});
test('gauge caps at 500, unknown has no position; 6 true-scale bands',function(){
 eq(Data::position(501),100.0);eq(Data::position(0),0.0);eq(Data::position(null),null);eq(count(Data::bands()),6);eq(Data::bands()[0]['end'],10.0);
});
require __DIR__.'/transport.php';
require __DIR__.'/camera-map.php';
require __DIR__.'/layout.php';
require __DIR__.'/copy.php';
require __DIR__.'/map-frame.php';
require __DIR__.'/camera-dup.php';
require_once __DIR__.'/recent-helpers.php';
require __DIR__.'/recent.php';
echo "$n passed, $fails failed\n";exit($fails?1:0);
