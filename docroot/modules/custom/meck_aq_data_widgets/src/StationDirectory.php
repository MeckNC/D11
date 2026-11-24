<?php
namespace Drupal\meck_aq_data_widgets;
use Drupal\property_map\DirectoryData;
/** Public station metadata and current feed readings, never editor-owned reading values. */
final class StationDirectory {
 public static function data(array $registry,array $rows,array $config):array {
  $locations=[];$categories=[];
  foreach($rows as $r){$id=(string)($r['id']??'');if($id!==''&&!isset($registry[$id]))$registry[$id]=['id'=>$id,'name'=>$id];}
  foreach($registry as $id=>$s){
   $id=(string)$id;$label='Station '.$id;$categories[]=$label;
   $readings=[];foreach($rows as $r)if((string)$r['id']===$id){
    $readings[]=($r['pollutant']??'Pollutant').': '.($r['aqi']!==NULL?'AQI '.$r['aqi'].' · '.$r['label']:'reading unavailable').(!empty($r['observed'])?' · Observed at '.$r['observed']:'');
   }
   $valid=($s['verified']??FALSE)===TRUE&&($s['datum']??'')==='WGS84'&&DirectoryData::coordinatesValid($s['lat']??'', $s['lon']??'');
   $locations[]=['id'=>'aq-'.substr(hash('sha256',$id),0,20),'name'=>(string)($s['name']??$id),'address'=>(string)($s['address']??('Station '.$id)),
    'description'=>$readings?implode('; ',$readings):'Current readings unavailable',
    'map_summary'=>$readings?implode('; ',$readings):'Current readings unavailable',
    'category'=>substr(hash('sha256',$label),0,16),'latitude'=>$valid?(float)$s['lat']:'','longitude'=>$valid?(float)$s['lon']:''];
  }
  return DirectoryData::normalize(['heading'=>trim($config['heading']??'')?:'Air quality station map','heading_level'=>max(2,min(6,(int)($config['heading_level']??2))),
   'map_title'=>'Station locations','categories'=>implode("\n",$categories),'locations'=>$locations,'batch_size'=>100,'independent_only'=>TRUE,'hide_category_filter'=>TRUE,'number_only'=>TRUE,'hide_legend'=>TRUE]);
 }
}
