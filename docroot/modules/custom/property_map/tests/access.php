<?php
// Real entity/field access tests. Run in disposable fixture site after enabling property_map_test.
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
function expectAccess($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$types=\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple();$type=NULL;
foreach($types as $candidate){if($candidate->getSource()->getPluginId()==='image'){$type=$candidate;break;}}
expectAccess($type!==NULL,'core image media bundle available');
$sourceField=$type->getSource()->getSourceFieldDefinition($type)->getName();
$uri='public://synthetic-access-test.png';
$image=imagecreatetruecolor(2,2);ob_start();imagepng($image);$data=ob_get_clean();imagedestroy($image);
\Drupal::service('file_system')->saveData($data,$uri,\Drupal\Core\File\FileExists::Replace);
$file=\Drupal\file\Entity\File::create(['uri'=>$uri,'status'=>1]);$file->save();
$media=\Drupal\media\Entity\Media::create(['bundle'=>$type->id(),'name'=>'Synthetic accessible image','status'=>1,$sourceField=>['target_id'=>$file->id(),'alt'=>'Synthetic source alt']]);$media->save();
$node=\Drupal\node\Entity\Node::create(['type'=>'page','title'=>'Synthetic linked access','status'=>1]);$node->save();
$record=['id'=>\Drupal::service('uuid')->generate(),'name'=>'Synthetic field access record','address'=>'Not a real address','category'=>'','description'=>'','node_uuid'=>$node->uuid(),'media_uuid'=>$media->uuid(),'alt'=>'Synthetic override alt','url'=>'','latitude'=>'0','longitude'=>'0'];
$d=DirectoryData::normalize(['locations'=>[$record]]);
\Drupal::service('account_switcher')->switchTo(new AnonymousUserSession());
$build=DirectoryRenderer::build($d,'access-test');
expectAccess($build['#directory']['result']['total']===1,'published linked node counted');
expectAccess(!empty($build['#directory']['cards'][0]['#item']['image']['src']),'accessible core image rendered');
\Drupal::state()->set('property_map_test.deny_fields',[$sourceField]);
\Drupal::entityTypeManager()->getAccessControlHandler('media')->resetCache();
$build=DirectoryRenderer::build($d,'access-test');
expectAccess(empty($build['#directory']['cards'][0]['#item']['image']),'denied media source field omitted');
\Drupal::state()->set('property_map_test.deny_fields',['title']);
\Drupal::entityTypeManager()->getAccessControlHandler('node')->resetCache();
$build=DirectoryRenderer::build($d,'access-test');
expectAccess($build['#directory']['result']['total']===0,'denied linked title excludes record/count/marker');
\Drupal::state()->set('property_map_test.deny_fields',[]);
\Drupal::entityTypeManager()->getAccessControlHandler('node')->resetCache();
\Drupal::entityTypeManager()->getAccessControlHandler('media')->resetCache();
\Drupal::service('account_switcher')->switchBack();
expectAccess($build['#cache']['max-age']===0,'coordinate-bearing render not cached');
