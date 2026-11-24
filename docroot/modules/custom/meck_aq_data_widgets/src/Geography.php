<?php
namespace Drupal\meck_aq_data_widgets;
/** Bundled official station and county geography; no keys, tiles or guessed positions. */
final class Geography {
 public static function registry():array {
  $rows=json_decode(file_get_contents(dirname(__DIR__).'/data/stations.json'),TRUE);
  $valid=Data::registry($rows);$out=[];
  foreach($rows as $r)if(isset($valid[$r['id']]))$out[$r['id']]=$valid[$r['id']]+$r;
  return $out;
 }
 public static function map(array $registry):array {
  $g=json_decode(file_get_contents(dirname(__DIR__).'/data/mecklenburg.json'),TRUE);
  $polygons=$g['type']==='Polygon'?[$g['coordinates']]:$g['coordinates'];$coords=[];
  foreach($polygons as $poly)foreach($poly as $ring)foreach($ring as $p)$coords[]=$p;
  $minx=min(array_column($coords,0));$maxx=max(array_column($coords,0));$miny=min(array_column($coords,1));$maxy=max(array_column($coords,1));
  $cos=cos(deg2rad(($miny+$maxy)/2));$scale=min(540/(($maxx-$minx)*$cos),300/($maxy-$miny));
  $offsetx=(600-($maxx-$minx)*$cos*$scale)/2;$offsety=(360-($maxy-$miny)*$scale)/2;
  $project=static fn($lon,$lat)=>[round($offsetx+($lon-$minx)*$cos*$scale,2),round($offsety+($maxy-$lat)*$scale,2)];
  $path='';foreach($polygons as $poly)foreach($poly as $ring){foreach($ring as $i=>$p){[$x,$y]=$project($p[0],$p[1]);$path.=($i===0?'M':'L').$x.' '.$y.' ';}$path.='Z ';}
  $points=[];foreach($registry as $id=>$r){[$x,$y]=$project($r['lon'],$r['lat']);$points[]=$r+['id'=>$id,'name'=>$r['name']??$id,'marker'=>count($points)+1,'x'=>$x,'y'=>$y];}
  return ['boundary'=>$path,'points'=>$points];
 }
}
