<?php
// 1.0.10 candidate C (t1044u): reference scene paragraph rendered once; landmark image still described by it.
test('camera: scene paragraph once, both images resolve describedby, other copy intact',function(){
 $c=\Drupal\meck_aq_data_widgets\Camera::defaults();
 $v=['type'=>'maq_camera','id'=>'aqw-9','tag'=>'h2','child'=>'h3','title'=>'Visibility camera','data'=>$c];
 $h=aqw_render($v);
 $scene='The reference photograph shows the Charlotte skyline beyond a broad band of trees. Low office buildings and trees occupy the foreground, with a larger building partly visible at the left edge and open sky above the skyline.';
 eq(substr_count($h,$scene),1);
 preg_match_all('/<img[^>]*aria-describedby="([^"]+)"/',$h,$m);eq(count($m[1]),2);
 foreach($m[1] as $ids)foreach(explode(' ',$ids) as $id)if(!str_contains($h,'id="'.$id.'"'))throw new Exception("unresolved $id");
 if(!str_contains($m[1][1],'aqw-9-reference-scene'))throw new Exception('landmark image lost scene');
 foreach(['good_description','landmark_intro','reference_purpose','reference_overlay'] as $k)if(!str_contains($h,htmlspecialchars($c[$k],ENT_QUOTES)))throw new Exception("lost $k");
 foreach($c['landmark_details'] as $d)if(!str_contains($h,htmlspecialchars($d,ENT_QUOTES)))throw new Exception('lost landmark detail');
 foreach(['data-camera-image','data-camera-fallback','data-camera-refresh','Landmark diagram — long description','Reference photograph — long description'] as $k)if(!str_contains($h,$k))throw new Exception("lost $k");
});
