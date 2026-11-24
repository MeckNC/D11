<?php
// Synthetic fixtures only. Never run on an existing/customer site.
use Drupal\node\Entity\Node;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\block\Entity\Block;
use Drupal\property_map\DirectoryData;
if (!\Drupal\node\Entity\NodeType::load('page')) { \Drupal\node\Entity\NodeType::create(['type'=>'page','name'=>'Synthetic page'])->save(); }
$display=EntityViewDisplay::load('node.page.default') ?: EntityViewDisplay::create(['targetEntityType'=>'node','bundle'=>'page','mode'=>'default','status'=>TRUE]);
$display->enableLayoutBuilder()->setOverridable()->save();
$categories=DirectoryData::categories("Synthetic A\nSynthetic B"); $keys=array_keys($categories);
$data=DirectoryData::normalize(['heading'=>'Synthetic directory','categories'=>"Synthetic A\nSynthetic B"]);
for ($i=0;$i<23;$i++) { $data['locations'][]=['id'=>\Drupal::service('uuid')->generate(),'name'=>'Synthetic test ' . sprintf('%02d',$i),'address'=>'Not a real address ' . $i,'description'=>$i===22 ? 'needle & <script>alert(1)</script>' : 'Test-only record','category'=>$keys[$i%2],'url'=>'https://example.org/fixture/'.$i,'node_uuid'=>'','media_uuid'=>'','alt'=>'','latitude'=>$i===21 ? '' : '35.'.sprintf('%04d',2200+$i),'longitude'=>$i===21 ? '' : '-80.84','weight'=>$i,'geocode_hash'=>'test']; }
$restricted=Node::create(['type'=>'page','title'=>'Synthetic restricted detail','status'=>0]); $restricted->save();
$private=$data['locations'][0]; $private['id']=\Drupal::service('uuid')->generate(); $private['name']='RESTRICTED RECORD NEVER ANON'; $private['node_uuid']=$restricted->uuid(); $data['locations'][]=$private;
$uuid1=\Drupal::service('uuid')->generate(); $uuid2=\Drupal::service('uuid')->generate();
$section=new Section('layout_onecol');
foreach ([$uuid1,$uuid2] as $i=>$uuid) { $d=$data; $d['heading']='Synthetic directory '.($i+1); $component=new SectionComponent($uuid,'content',['id'=>'property_map','label'=>'Synthetic directory','label_display'=>'0','instance'=>\Drupal::service('uuid')->generate(),'data'=>$d]); $section->appendComponent($component); }
$node=Node::create(['type'=>'page','title'=>'Synthetic LB host','status'=>1,'layout_builder__layout'=>[$section]]); $node->save();
$hidden=Node::create(['type'=>'page','title'=>'Synthetic unpublished host','status'=>0,'layout_builder__layout'=>[$section]]); $hidden->save();
$defaultRevision=$node->getRevisionId();
$draft=Node::load($node->id()); $draft->setNewRevision(TRUE); $draft->isDefaultRevision(FALSE); $draft->setUnpublished();
$draftData=$data; $draftData['locations'][0]['name']='DRAFT ONLY PRIVATE MARKER';
$draftSection=new Section('layout_onecol'); $draftSection->appendComponent(new SectionComponent(\Drupal::service('uuid')->generate(),'content',['id'=>'property_map','label'=>'Draft','data'=>$draftData]));
$draft->set('layout_builder__layout',[$draftSection]); $draft->save();
foreach (['synthetic_pm_a','synthetic_pm_b'] as $i=>$bid) { Block::create(['id'=>$bid,'theme'=>'olivero','region'=>'content','plugin'=>'property_map','settings'=>['id'=>'property_map','label'=>'Synthetic placement','label_display'=>'0','instance'=>'same-synthetic-instance','data'=>$data], 'visibility'=>['request_path'=>['id'=>'request_path','negate'=>FALSE,'pages'=>'/synthetic-placement']], 'weight'=>$i])->save(); }
// A standard placement host with no LB override.
$placement=Node::create(['type'=>'page','title'=>'Synthetic standard placement host','status'=>1,'path'=>['alias'=>'/synthetic-placement']]); $placement->save();
\Drupal::service('cache_tags.invalidator')->invalidateTags(['rendered']);
echo json_encode(['node'=>$node->id(),'hidden'=>$hidden->id(),'revision'=>$draft->getRevisionId(),'default_revision'=>$defaultRevision,'placement'=>$placement->id(),'uuids'=>[$uuid1,$uuid2],'category'=>$keys[0]],JSON_PRETTY_PRINT);
