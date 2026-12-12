<?php
namespace Drupal\location_exchange;
/** Pure, bounded, versioned schema validation and non-destructive merge. */
final class Exchange {
 const PROPERTY=['id','name','address','phone','description','category','node_uuid','url','media_uuid','alt','latitude','longitude','weight','coordinate_source'];
 const AQ=['id','name','lat','lon','datum','verified','source','aqs_id','source_datum','source_name','address'];
 const CARD=['id','name','street','city','destination','directions_text','directions_new_tab','hours','hours_notes','hours_more_url','hours_url','phone','email','contact_more_text','contact_more_url','map_type','map_from','map_zoom','map_click_to_load','map_image','map_alt','map_description','parking','routes','transit','transit_link_text','transit_link_url','accessibility'];
 public static function decode(string $text):array {
  if(strlen($text)>1048576)throw new \InvalidArgumentException('JSON exceeds 1 MB.');
  try{$d=json_decode($text,TRUE,16,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new \InvalidArgumentException('Invalid JSON (maximum nesting 16).');}
  if(!is_array($d)||($d['schema_version']??NULL)!==1||!in_array($d['dataset']??NULL,['property_map','aq_stations','location_map_card'],TRUE))throw new \InvalidArgumentException('Expected schema_version 1 and a supported dataset.');
  self::keys($d,['schema_version','dataset','categories','locations','provenance','count']);
  if(!is_array($d['locations']??NULL)||!array_is_list($d['locations'])||count($d['locations'])>1000)throw new \InvalidArgumentException('locations must be a list of at most 1000 records.');
  if($d['dataset']==='location_map_card'&&count($d['locations'])!==1)throw new \InvalidArgumentException('One Location Map Card target accepts exactly one location. Select the correct card record.');
  $out=['schema_version'=>1,'dataset'=>$d['dataset']];$cats=[];
  if($d['dataset']==='property_map'){
   if(!is_array($d['categories']??NULL)||!array_is_list($d['categories'])||count($d['categories'])>1000)throw new \InvalidArgumentException('categories must be a list.');
   foreach($d['categories'] as $c){if(!is_array($c))throw new \InvalidArgumentException('Invalid category.');self::keys($c,['id','label']);$label=self::str($c['label']??NULL,'category label',200);$id=substr(hash('sha256',$label),0,16);if(($c['id']??'')!==$id||isset($cats[$id]))throw new \InvalidArgumentException('Invalid/duplicate category ID (must be SHA256(label) first 16 characters).');$cats[$id]=['id'=>$id,'label'=>$label];}
   $out['categories']=array_values($cats);
  }
  $out['locations']=[];$seen=[];
  foreach($d['locations'] as $i=>$r){
   if(!is_array($r))throw new \InvalidArgumentException('Invalid location record.');
   self::keys($r,match($d['dataset']){'property_map'=>self::PROPERTY,'aq_stations'=>self::AQ,default=>self::CARD});
   $id=self::str($r['id']??NULL,'location id',128);
   if(isset($seen[$id]))throw new \InvalidArgumentException("Duplicate location ID at row ".($i+1));$seen[$id]=TRUE;
   if($d['dataset']==='property_map'&&!self::uuid($id))throw new \InvalidArgumentException('Property Map location IDs must be UUIDs.');
   foreach($r as $k=>$v){if(in_array($k,['hours'],TRUE))continue;if(!is_scalar($v)&&$v!==NULL)throw new \InvalidArgumentException("Invalid field type: $k");if(is_string($v)&&(strlen($v)>4000||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/',$v)))throw new \InvalidArgumentException("Invalid/oversized text: $k");}
   foreach($r as $k=>$v){
    if(in_array($k,['latitude','longitude','lat','lon','weight','verified','directions_new_tab','map_click_to_load','hours'],TRUE))continue;
    if($v===NULL){$r[$k]='';continue;}if(!is_string($v))throw new \InvalidArgumentException('Text field must be a string: '.$k);
   }
   if($d['dataset']==='property_map'){
    self::str($r['name']??NULL,'name',500);self::str($r['address']??NULL,'address',500);
    if(!isset($cats[$r['category']??'']))throw new \InvalidArgumentException('Location category is not in this document.');
    foreach(['node_uuid','media_uuid'] as $k)if(!empty($r[$k])&&!self::uuid((string)$r[$k]))throw new \InvalidArgumentException("Invalid $k");
    $has=(isset($r['latitude'])&&$r['latitude']!=='')||(isset($r['longitude'])&&$r['longitude']!=='');
    if($has){self::coords($r['latitude']??NULL,$r['longitude']??NULL);$src=self::str($r['coordinate_source']??NULL,'independent coordinate provenance',1000);if(preg_match('/google|geocod/i',$src))throw new \InvalidArgumentException('Google-derived/cache coordinates cannot be imported.');}
    if(isset($r['weight'])&&(!is_int($r['weight'])||abs($r['weight'])>10000))throw new \InvalidArgumentException('Invalid weight.');
   }elseif($d['dataset']==='aq_stations'){
    self::str($r['name']??NULL,'station name',500);if(!preg_match('/^[\pL\pN _.-]+$/uD',$id))throw new \InvalidArgumentException('Invalid station ID.');
    self::coords($r['lat']??NULL,$r['lon']??NULL);
    if(($r['verified']??FALSE)!==TRUE||($r['datum']??'')!=='WGS84')throw new \InvalidArgumentException('AQ coordinates require verified=true and WGS84 datum.');
    self::url(self::str($r['source']??NULL,'coordinate source',1000),FALSE);
    if(isset($r['aqs_id'])&&!preg_match('/^\d{2}-\d{3}-\d{4}$/D',(string)$r['aqs_id']))throw new \InvalidArgumentException('Invalid AQS identifier.');
   }else{
    if(empty($r['street'])&&empty($r['destination']))throw new \InvalidArgumentException('Location card requires street or directions destination.');
    if(isset($r['hours_url'])&&!isset($r['hours_more_url']))$r['hours_more_url']=$r['hours_url'];unset($r['hours_url']);
    if(!empty($r['map_image'])&&!self::uuid((string)$r['map_image']))throw new \InvalidArgumentException('map_image must be an existing media UUID, not a remote URL.');
    if(isset($r['email'])&&$r['email']!==''&&!filter_var($r['email'],FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Invalid location email.');
    foreach(['directions_new_tab','map_click_to_load'] as $k)if(isset($r[$k])&&!is_bool($r[$k]))throw new \InvalidArgumentException("$k must be boolean");
    foreach(['map_type'=>['','none','image','google'],'map_from'=>['','address','destination'],'map_zoom'=>['','12','14','16','17','18'],'map_alt'=>['','media','name']] as $k=>$allowed)if(isset($r[$k])&&!in_array((string)$r[$k],$allowed,TRUE))throw new \InvalidArgumentException('Invalid '.$k.' option.');
    if(isset($r['hours'])){
     if(!is_array($r['hours'])||!array_is_list($r['hours'])||count($r['hours'])>14)throw new \InvalidArgumentException('Invalid hours list.');
     foreach($r['hours'] as $h){if(!is_array($h))throw new \InvalidArgumentException('Invalid hours row.');self::keys($h,['first_day','last_day','opens','closes','closed']);foreach($h as $k=>$v){if($k==='closed'){if(!is_bool($v))throw new \InvalidArgumentException('closed must be boolean');}elseif(!is_string($v)||strlen($v)>40)throw new \InvalidArgumentException('Invalid hours field');}
      foreach(['first_day','last_day'] as $k)if(isset($h[$k])&&!in_array($h[$k],['','mon','tue','wed','thu','fri','sat','sun'],TRUE))throw new \InvalidArgumentException('Invalid hours day.');
      foreach(['opens','closes'] as $k)if(isset($h[$k])&&$h[$k]!==''&&!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$h[$k]))throw new \InvalidArgumentException('Invalid hours time.');
      if(empty($h['closed'])&&!empty($h['opens'])&&!empty($h['closes'])&&$h['opens']>=$h['closes'])throw new \InvalidArgumentException('Hours close must follow opening time.');
     }
    }
   }
   foreach($r as $k=>$v)if(is_string($v)&&$v!==''&&($k==='url'||str_ends_with($k,'_url')))self::url($v,TRUE);
   $out['locations'][]=$r;
  }
  return $out;
 }
 public static function preview(array $old,array $new,string $mode='merge',bool $confirm=FALSE):array {
  $old=self::decode(json_encode($old,JSON_THROW_ON_ERROR));$new=self::decode(json_encode($new,JSON_THROW_ON_ERROR));
  if($old['dataset']!==$new['dataset'])throw new \InvalidArgumentException('Dataset does not match target.');
  if(!in_array($mode,['merge','replace'],TRUE))throw new \InvalidArgumentException('Invalid mode.');
  if($mode==='replace'&&!$confirm)throw new \InvalidArgumentException('Explicit replace/delete confirmation is required.');
  $a=[];foreach($old['locations'] as $r)$a[$r['id']]=$r;$result=$mode==='merge'?$a:[];$counts=['added'=>0,'changed'=>0,'skipped'=>0,'deleted'=>0];$deleted=[];
  foreach($new['locations'] as $r){if($mode==='merge'&&isset($a[$r['id']]))$r=array_replace($a[$r['id']],$r);if(!isset($a[$r['id']]))$counts['added']++;elseif(self::hash($a[$r['id']])===self::hash($r))$counts['skipped']++;else $counts['changed']++;$result[$r['id']]=$r;}
  if($mode==='replace'){foreach($a as $id=>$r)if(!isset($result[$id]))$deleted[]=$id;$counts['deleted']=count($deleted);}
  if($old['dataset']==='location_map_card'&&count($result)!==1)throw new \InvalidArgumentException('Single-card target ID mismatch. Use the exported ID, or explicitly replace.');
  $doc=$new;$doc['locations']=array_values($result);
  if($old['dataset']==='property_map'&&$mode==='merge'){$cats=[];foreach(array_merge($old['categories'],$new['categories']) as $c)$cats[$c['id']]=$c;$doc['categories']=array_values($cats);}
  return ['result'=>self::decode(json_encode($doc,JSON_THROW_ON_ERROR)),'counts'=>$counts,'deleted_ids'=>$deleted];
 }
 public static function hash(array $a):string { $sort=static function(&$v)use(&$sort){if(is_array($v)){if(!array_is_list($v))ksort($v);foreach($v as &$x)$sort($x);}};$sort($a);return hash('sha256',json_encode($a,JSON_THROW_ON_ERROR)); }
 public static function uuid(string $s):bool{return (bool)preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD',$s);}
 private static function keys(array $a,array $allowed):void {foreach($a as $k=>$v)if(!in_array($k,$allowed,TRUE))throw new \InvalidArgumentException('Unsupported field: '.substr((string)$k,0,60).'. Credentials/readings are never accepted.');}
 private static function str(mixed $v,string $label,int $max):string {if(!is_string($v)||trim($v)===''||strlen($v)>$max)throw new \InvalidArgumentException("Missing/invalid $label");return trim($v);}
 private static function coords(mixed $lat,mixed $lon):void {if(!is_numeric($lat)||!is_numeric($lon)||!is_finite((float)$lat)||!is_finite((float)$lon)||abs((float)$lat)>90||abs((float)$lon)>180)throw new \InvalidArgumentException('Invalid latitude/longitude pair.');}
 public static function url(string $u,bool $local=TRUE):void {if(preg_match('/[\x00-\x20]/',$u)||str_contains($u,'\\')||preg_match('/(?:[?&#]|%26)(?:api[_-]?key|key|token|access_token|password|secret)=/i',rawurldecode($u)))throw new \InvalidArgumentException('Unsafe/credential-bearing URL.');if($local&&str_starts_with($u,'/')&&!str_starts_with($u,'//'))return;$p=parse_url($u);if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass']))throw new \InvalidArgumentException('Use a safe HTTPS or local path URL.');}
}
