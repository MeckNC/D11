<?php
namespace Drupal\location_exchange;
use Drupal\Core\Site\Settings;
use Drupal\Core\Cache\Cache;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Surgical persistence of saved location datasets, never credentials or live readings. */
final class Repository {
 public function targets():array {
  $out=[];$storage=\Drupal::entityTypeManager()->getStorage('node');$offset=0;
  do{$ids=$storage->getQuery()->accessCheck(TRUE)->sort('nid')->range($offset,100)->execute();foreach($storage->loadMultiple($ids) as $node){
   if(!$node->access('update')||!$node->hasField('layout_builder__layout')||!$this->layoutAccess($node))continue;
   foreach($node->get('layout_builder__layout')->getSections() as $section)foreach($section->getComponents() as $c){$p=$c->get('configuration')['id']??'';if(in_array($p,['property_map','location_map_card'],TRUE))$out['node:'.$node->id().':'.$c->getUuid()]='Node '.$node->id().' · '.$p.' · '.$c->getUuid();}
  }$offset+=100;}while(count($ids)===100);
  foreach(\Drupal::entityTypeManager()->getStorage('block')->loadMultiple() as $b){if(!$b->access('update'))continue;$p=$b->getPluginId();if(in_array($p,['property_map','location_map_card'],TRUE))$out['block:'.$b->id()]='Placed block '.$b->id().' · '.$p;}
  foreach(\Drupal::entityTypeManager()->getStorage('entity_view_display')->loadMultiple() as $display){if(!$display->access('update'))continue;foreach($display->getThirdPartySetting('layout_builder','sections',[]) as $section)foreach($section->getComponents() as $c){$p=$c->get('configuration')['id']??'';if(in_array($p,['property_map','location_map_card'],TRUE))$out['display:'.$display->id().':'.$c->getUuid()]='Default display '.$display->id().' · '.$p.' · '.$c->getUuid();}}
  if(\Drupal::moduleHandler()->moduleExists('meck_aq_data_widgets'))$out['aq']='Shared AQ station registry (not live readings)';
  return $out;
 }
 public function aq():array {
  \Drupal::state()->resetCache();
  $stored=\Drupal::state()->get('location_exchange.aq_registry');
  $rows=$stored!==NULL?Exchange::decode(json_encode($stored,JSON_THROW_ON_ERROR))['locations']:array_values(\Drupal\meck_aq_data_widgets\Geography::registry());
  $out=[];foreach($rows as $r)$out[$r['id']]=$r;
  foreach(\Drupal\meck_aq_data_widgets\Data::registry(Settings::get('meck_aq_data_widgets.stations',[])) as $id=>$r)$out[$id]=array_replace($out[$id]??['id'=>$id,'name'=>$id,'datum'=>'WGS84','verified'=>TRUE],$r);
  return $out;
 }
 public function read(string $target):array {
  $this->access($target);
  if($target==='aq')return ['schema_version'=>1,'dataset'=>'aq_stations','locations'=>array_values($this->aq())];
  [$e,$component,$cfg]=$this->locate($target);
  $d=is_array($cfg['data']??NULL)?$cfg['data']:[];
  if($cfg['id']==='property_map'){
   $cats=[];foreach(\Drupal\property_map\DirectoryData::categories((string)($d['categories']??'')) as $id=>$label)$cats[]=['id'=>$id,'label'=>$label];
   $rows=[];foreach($d['locations']??[] as $i=>$row){$r=array_intersect_key($row,array_flip(Exchange::PROPERTY));
    if(empty($r['id']))$r['id']=$this->stableId($target.':'.$i);
    if(($r['latitude']??'')!==''||($r['longitude']??'')!=='')$r['coordinate_source']=$r['coordinate_source']??'Stored manual override; review independent source before transfer';$rows[]=$r;}
   return ['schema_version'=>1,'dataset'=>'property_map','categories'=>$cats,'locations'=>$rows];
  }
  $d=\Drupal\location_map_card\LocationMapCardData::upgrade($d);
  $r=array_intersect_key($d,array_flip(Exchange::CARD));
  if(!empty($d['map_image'])){$resolved=\Drupal\location_map_card\LocationMapCardData::mediaUuid($d['map_image']);$r['map_image']=$resolved!==''?$resolved:(is_scalar($d['map_image'])?(string)$d['map_image']:'UNRESOLVED_LEGACY_MEDIA_REFERENCE');}$r['id']=$cfg['location_exchange_id']??$this->stableId($target);
  if(empty($r['hours_more_url'])&&!empty($d['hours_url']))$r['hours_more_url']=$d['hours_url'];unset($r['hours_url']);
  return ['schema_version'=>1,'dataset'=>'location_map_card','locations'=>[$r]];
 }
 public function referenceErrors(array $doc):array {
  $errors=[];
  foreach($doc['locations'] as $r){foreach(['node_uuid'=>'node','media_uuid'=>'media','map_image'=>'media'] as $key=>$type){if(empty($r[$key]))continue;$uuid=(string)$r[$key];$e=\Drupal::service('entity.repository')->loadEntityByUuid($type,$uuid);if(!$e||!$e->access('view'))$errors[]='Unresolved or inaccessible '.$key.' for location '.$r['id'].'. Content is not copied by JSON.';}
   if(!empty($r['media_uuid'])&&empty($r['alt']))$errors[]='Image alternative text required for location '.$r['id'];
  }
  return $errors;
 }
 public function apply(string $target,array $doc,string $expectedHash):void {
  $this->access($target);$lock=\Drupal::lock();$lockId='location_exchange:'.hash('sha256',$target);if(!$lock->acquire($lockId,30))throw new \InvalidArgumentException('Target is being edited. Preview again.');
  try{
   $current=$this->read($target);if(!hash_equals($expectedHash,Exchange::hash($current)))throw new \InvalidArgumentException('Locations changed since preview. Preview again; nothing saved.');
   $doc=Exchange::decode(json_encode($doc,JSON_THROW_ON_ERROR));if($doc['dataset']!==$current['dataset'])throw new \InvalidArgumentException('Wrong dataset target.');
   $errors=$this->referenceErrors($doc);if($errors)throw new \InvalidArgumentException(implode(' ',$errors));
   if($target==='aq'){
    if(Settings::get('meck_aq_data_widgets.stations',[]))throw new \InvalidArgumentException('Runtime station overrides are active. An administrator must reconcile them before registry import; nothing saved.');
    \Drupal::state()->set('location_exchange.aq_registry',$doc);
   }else{
    [$e,$component,$cfg,$sections]=$this->locate($target);
    if($doc['dataset']==='property_map'){
     $cfg['data']['categories']=implode("\n",array_column($doc['categories'],'label'));$rows=[];
     foreach($doc['locations'] as $row){$row['geocode_hash']=hash('sha256',trim($row['address']));$rows[]=$row;}
     $cfg['data']['locations']=$rows;
    }else{
     $row=$doc['locations'][0];$cfg['location_exchange_id']=$row['id'];unset($row['id']);$cfg['data']=array_replace(array_diff_key($cfg['data']??[],array_flip(Exchange::CARD)),$row);unset($cfg['data']['hours_url'],$cfg['data']['hours_text']);
    }
    if($component){$component->setConfiguration($cfg);$parts=explode(':',$target,3);if($parts[0]==='node'){$e->get('layout_builder__layout')->setValue($sections);$e->setNewRevision(TRUE);$e->setRevisionLogMessage('Reviewed location JSON import');$e->setRevisionUserId(\Drupal::currentUser()->id());}else $e->setThirdPartySetting('layout_builder','sections',$sections);}
    else $e->set('settings',$cfg);
    $e->save();
   }
   Cache::invalidateTags(['rendered','location_exchange','meck_aq_data_widgets']);
  }finally{$lock->release($lockId);}
 }
 private function layoutAccess($node):bool {
  $storage=\Drupal::service('plugin.manager.layout_builder.section_storage')->load('overrides',['entity'=>\Drupal\Core\Plugin\Context\EntityContext::fromEntity($node)]);
  return $storage && $storage->access('view');
 }
 private function access(string $target):void {
  if(!\Drupal::currentUser()->hasPermission('administer location exchange'))throw new AccessDeniedHttpException();
  if(!isset($this->targets()[$target]))throw new AccessDeniedHttpException('Target missing or not editable.');
 }
 private function locate(string $target):array {
  [$kind,$id,$uuid]=array_pad(explode(':',$target,3),3,NULL);$type=match($kind){'node'=>'node','block'=>'block','display'=>'entity_view_display',default=>throw new \InvalidArgumentException('Invalid target')};
  $storage=\Drupal::entityTypeManager()->getStorage($type);$storage->resetCache([$id]);$e=$storage->load($id);if(!$e||!$e->access('update'))throw new AccessDeniedHttpException();
  if($kind==='block')return [$e,NULL,$e->getPlugin()->getConfiguration(),[]];
  $sections=$kind==='node'?$e->get('layout_builder__layout')->getSections():$e->getThirdPartySetting('layout_builder','sections',[]);
  foreach($sections as $section)foreach($section->getComponents() as $c)if($c->getUuid()===$uuid)return [$e,$c,$c->get('configuration'),$sections];
  throw new \InvalidArgumentException('Block no longer exists.');
 }
 private function stableId(string $s):string {$h=hash('sha256',$s);return substr($h,0,8).'-'.substr($h,8,4).'-4'.substr($h,13,3).'-a'.substr($h,17,3).'-'.substr($h,20,12);}
}
