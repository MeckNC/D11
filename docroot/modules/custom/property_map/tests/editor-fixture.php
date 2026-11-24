<?php
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\property_map\DirectoryData;
$uuid=\Drupal::service('uuid')->generate();$section=new Section('layout_onecol');
$section->appendComponent(new SectionComponent($uuid,'content',['id'=>'property_map','label'=>'Synthetic LB editor','data'=>DirectoryData::normalize([])]));
$n=Node::create(['type'=>'page','title'=>'Synthetic LB editor host','status'=>1,'layout_builder__layout'=>[$section]]);$n->save();echo json_encode(['node'=>$n->id(),'uuid'=>$uuid]);
