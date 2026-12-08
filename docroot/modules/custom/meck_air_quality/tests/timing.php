<?php
require (getenv('DRUPAL_ROOT')?:'/workspace/location-exchange-100/drupal11').'/vendor/autoload.php';
$base=dirname(__DIR__);$ns=basename($base);
// #570: ApDate (meck_component_base) for the AP time stamps.
spl_autoload_register(function($c){$p='Drupal\\meck_component_base\\';if(str_starts_with($c,$p)){$f=dirname(__DIR__,2).'/meck_component_base/src/'.str_replace('\\','/',substr($c,strlen($p))).'.php';if(is_file($f))require $f;}});

spl_autoload_register(function($c)use($ns,$base){$p='Drupal\\'.$ns.'\\';if(str_starts_with($c,$p))require $base.'/src/'.str_replace('\\','/',substr($c,strlen($p))).'.php';});
class TimingClock implements \Drupal\Component\Datetime\TimeInterface {public function __construct(public int $t=1800000000){}public function getCurrentTime():int{return $this->t;}public function getRequestTime():int{return $this->t;}public function getCurrentMicroTime():float{return $this->t;}public function getRequestMicroTime():float{return $this->t;}}
class TimingLock extends \Drupal\Core\Lock\NullLockBackend {public bool $allow=true;public int $releases=0;public function acquire($name,$timeout=30.0){return $this->allow;}public function release($name){$this->releases++;}}
function check($ok,$message){if(!$ok)throw new Exception($message);}
$c=new TimingClock();$cache=new \Drupal\Core\Cache\MemoryBackend($c);$lock=new TimingLock();
$mock=new \GuzzleHttp\Handler\MockHandler([new \GuzzleHttp\Psr7\Response(200,[],'{"rows":[{"row":{"parameter":"PM2.5","aqi":42}}]}'),new \GuzzleHttp\Psr7\Response(503),new \GuzzleHttp\Psr7\Response(503)]);
$http=new \GuzzleHttp\Client(['handler'=>\GuzzleHttp\HandlerStack::create($mock)]);
if($ns==='meck_aq_data_widgets'){$f=new \Drupal\meck_aq_data_widgets\Feed($http,$cache,$c,$lock);$get=fn()=>$f->get('aqi');}
else{$f=new \Drupal\meck_air_quality\AirQualityFetcher($http,$cache,$c,new \Psr\Log\NullLogger(),fn()=>NULL,'28202',$lock);$get=fn()=>$f->get()['current'];}
$r=$get();check(isset($r['timing']),'missing timing metadata');check($r['timing']['checked']===$c->t,'first source attempt');check($r['timing']['fetched']===$c->t,'first retrieval');$first=$c->t;
$c->t+=899;$r=$get();check($r['timing']['checked']===$first,'cache hit must not change last checked');check($r['timing']['cache_age']===899,'cache age is retrieval age');check($r['timing']['disposition']==='cache','fresh cache outcome');check(count($mock)===2,'no fresh-hit HTTP');
$c->t++;$r=$get();check($r['state']==='stale','expiry failure stale');check($r['timing']['checked']===$c->t,'failure is actual check');check($r['timing']['fetched']===$first,'failure preserves last success');$failed=$c->t;
$c->t+=299;$r=$get();check($r['timing']['checked']===$failed,'backoff must not change last checked');check($r['timing']['disposition']==='backoff','backoff outcome');check(count($mock)===1,'backoff no HTTP');
$c->t+=2;$lock->allow=false;$r=$get();check($r['timing']['disposition']==='busy','concurrent request respects lock');check(count($mock)===1,'locked request no HTTP');$lock->allow=true;
$c->t=$first+21600;$r=$get();check($r['state']==='unavailable','six hour exact cutoff');check(($r['raw']??$r['data']??NULL)===NULL,'expired readings absent');check($r['timing']['fetched']===$first,'last success metadata retained without readings');check($lock->releases===3,'all source attempts release lock');
$prefix='Drupal\\'.$ns.'\\';$timing=$prefix.'Timing';$v=$timing::view('stale',$first,$failed,$first+1200,'backoff');check(str_contains($v['age_text'],'20 minutes'),'explicit retrieval age');check(str_contains($v['note'],'backoff')||str_contains($v['note'],'retry'),'backoff honest');
// A legacy cache has a retrieval timestamp but no known attempt timestamp.
$legacyClock=new TimingClock();$legacy=new \Drupal\Core\Cache\MemoryBackend($legacyClock);$cid=$ns==='meck_aq_data_widgets'?'meck_aq_data_widgets:aqi':'meck_air_quality:current';$legacy->set($cid,['fetched'=>$legacyClock->t-10,'raw'=>['rows'=>[['row'=>['parameter'=>'PM2.5','aqi'=>42]]]]],$legacyClock->t+21600);
if($ns==='meck_aq_data_widgets'){$old=new \Drupal\meck_aq_data_widgets\Feed($http,$legacy,$legacyClock);$oldResult=$old->get('aqi');}else{$old=new \Drupal\meck_air_quality\AirQualityFetcher($http,$legacy,$legacyClock,new \Psr\Log\NullLogger(),fn()=>NULL,'28202');$oldResult=$old->get()['current'];}
check($oldResult['timing']['checked']===NULL,'must not infer last check from legacy retrieval timestamp');
$normalizer=$prefix.($ns==='meck_aq_data_widgets'?'Data':'Normalizer');
if($ns==='meck_aq_data_widgets'){$observation=$normalizer::observed('2026-11-07T12:00:00-05:00');check(str_contains($observation,'12:00 p.m. EST'),'source observation independent of fetch time');check($normalizer::observed('2026-11-07 12:00:00')===NULL,'unverified timezone suppressed');}
$successClock=new TimingClock();$successCache=new \Drupal\Core\Cache\MemoryBackend($successClock);$successMock=new \GuzzleHttp\Handler\MockHandler([new \GuzzleHttp\Psr7\Response(200,[],'{"rows":[{"row":{"parameter":"PM2.5","aqi":42}}]}'),new \GuzzleHttp\Psr7\Response(200,[],'{"rows":[{"row":{"parameter":"PM2.5","aqi":33}}]}')]);$successHttp=new \GuzzleHttp\Client(['handler'=>\GuzzleHttp\HandlerStack::create($successMock)]);
if($ns==='meck_aq_data_widgets'){$successFeed=new \Drupal\meck_aq_data_widgets\Feed($successHttp,$successCache,$successClock,new TimingLock());$read=fn()=>$successFeed->get('aqi');}else{$successFeed=new \Drupal\meck_air_quality\AirQualityFetcher($successHttp,$successCache,$successClock,new \Psr\Log\NullLogger(),fn()=>NULL,'28202',new TimingLock());$read=fn()=>$successFeed->get()['current'];}
$read();$r=$read();check(count($successMock)===1,'multiple blocks share one upstream request');check($r['timing']['disposition']==='source','same request must not falsely claim no source check');$successClock->t+=900;$r=$read();check($r['timing']['checked']===$successClock->t,'successful expiry attempt timestamp');check($r['timing']['fetched']===$successClock->t,'successful expiry retrieval timestamp');check($r['state']==='ok','successful refresh state');check(count($successMock)===0,'exactly one refresh after expiry');$successClock->t++;check($read()['timing']['disposition']==='cache','next request cache hit reported honestly');
echo "PASS $ns first/fresh/expiry/failure/backoff/lock/six-hour/timestamp retention and age semantics\n";
