<?php

declare(strict_types=1);
namespace Drupal\meck_aq_data_widgets;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Component\Datetime\TimeInterface;
use GuzzleHttp\ClientInterface;

/** Fixed public feed requests; gated weather contract, bounded and cached. */
final class Feed {
 private array $requestAttempts=[];
 public function __construct(private ClientInterface $http,private CacheBackendInterface $cache,private TimeInterface $time,private ?\Drupal\Core\Lock\LockBackendInterface $lock=NULL){}
 public function get(string $source):array {
  $q=NULL;
  if($source==='aqi')$q=['format'=>'json','connection'=>'aqconnectionAQdata','table'=>'AirNowData','fields'=>'date,site,parameter,aqi,category','parameters'=>'1=1 order by aqi desc'];
  if($source==='weather'){
   $summer=(new \DateTimeImmutable('@'.$this->time->getCurrentTime()))->setTimezone(new \DateTimeZone('America/New_York'))->format('I')==='1';
   $offset=$summer ? 2 : 1;
   $q=['format'=>'json','connection'=>'aqconnectionAVdata','table'=>'Reporting.ReadingAverageDataFull','fields'=>'SiteName, ParameterName, finalvalue, hour, RawLoggerFlags, Date','parameters'=>"(SiteName = '23_Garinger') AND ParameterName in ('TEMPOF', 'BP', 'PREC', 'RH', 'WSVMPH', 'WD', 'SRAD') AND (date =  dateadd(hour, datediff(hour, '20000101', GETDATE()) - $offset, '20000101')) AND IntervalName = '001H' ORDER BY CASE when ParameterName = '40_TEMPOF' THEN 1 when ParameterName = 'PREC' THEN 3 when ParameterName = 'WSVMPH' THEN 5 when ParameterName = 'WD' THEN 6 when ParameterName = 'BP' THEN 2 when ParameterName = 'RH' THEN 4 when ParameterName = 'SRAD' THEN 7 END"];
  }
  if($q===NULL)return ['state'=>'unconfigured','raw'=>NULL];
  $now=$this->time->getCurrentTime();$id='meck_aq_data_widgets:'.$source;$e=$this->cache->get($id)->data??NULL;
  $result=function(string $state,string $disposition)use($id,&$e):array{
   $now=$this->time->getCurrentTime();$fetched=is_array($e)?(int)$e['fetched']:($this->cache->get($id.':retrieved')->data??NULL);
   $checked=$this->cache->get($id.':checked')->data??NULL;
   $attempt=$this->requestAttempts[$id]??NULL;if($attempt && $attempt['request']===$this->time->getRequestTime())$disposition=$attempt['disposition'];
   return ['state'=>$state,'raw'=>in_array($state,['ok','stale'],TRUE)?($e['raw']??NULL):NULL,'timing'=>Timing::view($state,$fetched,$checked,$now,$disposition)];
  };
  $age=is_array($e)?$now-$e['fetched']:PHP_INT_MAX;
  if($age<900)return $result('ok','cache');
  $fallback=fn(string $why)=>$result(is_array($e)&&$this->time->getCurrentTime()-(int)$e['fetched']<21600?'stale':'unavailable',$why);
  if($this->cache->get($id.':backoff'))return $fallback('backoff');
  if($this->lock && !$this->lock->acquire($id.':fetch',30)){
   // Another visitor's request is getting it. With nothing earlier to show, wait for it.
   if(is_array($e)||$this->lock->wait($id.':fetch',8)||!$this->lock->acquire($id.':fetch',30))return $fallback('busy');
  }
  try {
   // A competing request may have completed while this request acquired the lock.
   $e=$this->cache->get($id)->data??NULL;
   if(is_array($e)&&$this->time->getCurrentTime()-(int)$e['fetched']<900)return $result('ok','cache');
   if($this->cache->get($id.':backoff'))return $fallback('backoff');
   $now=$this->time->getCurrentTime();$this->cache->set($id.':checked',$now,$now+86400);
   try{
    $r=$this->http->request('GET','https://maps.mecklenburgcountync.gov/rest/v1/ws_aq_attributequery.php',['headers'=>['User-Agent'=>'MeckAQWidgets/1.0.1 (+https://airquality.mecknc.gov/data)','Accept'=>'application/json'],'query'=>$q,'timeout'=>5,'connect_timeout'=>3,'verify'=>TRUE,'allow_redirects'=>FALSE,'http_errors'=>FALSE]);
    if($r->getStatusCode()!==200)throw new \RuntimeException();
    $s=$r->getBody()->read(262145);if(strlen($s)>262144)throw new \RuntimeException();
    $raw=json_decode($s,TRUE,16,JSON_THROW_ON_ERROR);if(!is_array($raw)||!is_array($raw['rows']??NULL))throw new \RuntimeException();
    $done=$this->time->getCurrentTime();$e=['fetched'=>$done,'raw'=>$raw];
    $this->cache->set($id,$e,$done+21600);$this->cache->set($id.':retrieved',$done,$done+86400);
    $this->requestAttempts[$id]=['request'=>$this->time->getRequestTime(),'disposition'=>'source'];return $result('ok','source');
   }catch(\Throwable){$this->cache->set($id.':backoff',TRUE,$this->time->getCurrentTime()+300);$this->requestAttempts[$id]=['request'=>$this->time->getRequestTime(),'disposition'=>'failed'];return $fallback('failed');}
  }finally{$this->lock?->release($id.':fetch');}
 }
}
