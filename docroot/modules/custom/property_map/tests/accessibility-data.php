<?php

// phpcs:ignoreFile
// Disposable site assertions; no real keys, paid calls or existing content edits.
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
use Drupal\property_map\Element\DirectoryEditor;
use Drupal\Core\Form\FormState;
$GLOBALS['pm_a11y_failures']=[];
function a11yCheck($ok,$label) { echo ($ok ? 'PASS ' : 'FAIL ').$label."\n"; if(!$ok)$GLOBALS['pm_a11y_failures'][]=$label; }
$d=DirectoryData::normalize([]);
a11yCheck(array_key_exists('map_title',$d) && $d['map_title']==='', 'legacy map title has optional empty default');
$d=DirectoryData::normalize(['map_title'=>'  Synthetic map  ']);
a11yCheck(($d['map_title']??'')==='Synthetic map','map title normalized');
foreach ([['heading'=>'Synthetic heading'],['heading'=>'Hidden heading','heading_none'=>TRUE],['heading_none'=>TRUE],['heading'=>'Visible','map_title'=>'Custom map purpose']] as $i=>$input) {
 $d=DirectoryData::normalize($input);$b=DirectoryRenderer::build($d,'a11y-case-'.$i);$view=$b['#directory'];
 $expected=['Map','Map: Hidden heading','Locations map','Custom map purpose'][$i];
 a11yCheck(($view['map_title']??'')===$expected,'map title fallback/custom case '.$i);
}
$d=DirectoryData::normalize(['heading'=>"  \n",'heading_none'=>FALSE]);
$b=DirectoryRenderer::build($d,'blank-heading');
$html=(string) \Drupal::service('renderer')->renderInIsolation($b);
a11yCheck($b['#directory']['heading']==='' && !preg_match('/<h[2-6][^>]*>\s*<\/h[2-6]>/', $html),'whitespace-only heading uses safe labels without an empty heading');
$d=DirectoryData::normalize(['heading_none'=>TRUE,'map_title'=>'<script>literal</script> & title']);
$b=DirectoryRenderer::build($d,'escaped-title');
$html=(string) \Drupal::service('renderer')->renderInIsolation($b);
a11yCheck(!str_contains($html,'<script>literal') && str_contains($html,'&lt;script&gt;literal&lt;/script&gt;'),'custom title escaped in actual Twig output');
a11yCheck(!str_contains($html,'-heading"') && str_contains($html,'role="region"'),'no-heading output has valid independent named region');
$base=['name'=>'Synthetic location','address'=>'Synthetic address','category'=>array_key_first(DirectoryData::categories('Synthetic A')),'url'=>'','node'=>'','image'=>['target_id'=>''],'alt_mode'=>'media','alt'=>'','latitude'=>'','longitude'=>''];
$cases=[['address',''],['name',''],['category','bad'],['url','javascript:alert(1)'],['longitude','']];
foreach($cases as [$field,$value]) {
 $item=$base;$item[$field]=$value;
 if($field==='longitude')$item['latitude']='0';
 $state=new FormState();$state->setValue('data',['categories'=>'Synthetic A','locations'=>[$item]]);
 $row=['#parents'=>['data','locations',0],'pin'=>[]];
 foreach(array_keys($base) as $key) {
  $el=['#parents'=>['data','locations',0,$key],'#title'=>$key];
  if (in_array($key, ['latitude', 'longitude'], TRUE)) {
    $row['pin'][$key]=$el;
  }
  else {
    $row[$key]=$el;
  }
 }
 $element=['#parents'=>['data'],'locations_group'=>['locations'=>[0=>$row]]];$form=[];
 DirectoryEditor::validateEditor($element,$state,$form);
 $path=$field==='longitude' ? 'data][locations][0][longitude' : 'data][locations][0]['.$field;
 a11yCheck(isset($state->getErrors()[$path]),'validation identifies exact '.$field.' input');
}
if($GLOBALS['pm_a11y_failures'])throw new RuntimeException(count($GLOBALS['pm_a11y_failures']).' accessibility data assertions failed');
