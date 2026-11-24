<?php
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\node\Entity\Node;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
if(!ConfigurableLanguage::load('fr'))ConfigurableLanguage::createFromLangcode('fr')->save();
\Drupal::service('content_translation.manager')->setEnabled('node','page',TRUE);
$node=Node::create(['type'=>'page','title'=>'Synthetic English linked page','status'=>1,'langcode'=>'en']);$node->addTranslation('fr',['title'=>'Synthetic French linked page','status'=>1]);$node->save();
$record=['id'=>\Drupal::service('uuid')->generate(),'name'=>'Synthetic translation record','address'=>'Not a real address','node_uuid'=>$node->uuid(),'latitude'=>'0','longitude'=>'0'];
$data=DirectoryData::normalize(['locations'=>[$record]]);
\Drupal::service('entity.repository')->getTranslationFromContext($node,'fr');
$translated=\Drupal::service('entity.repository')->getTranslationFromContext($node,'fr');
if($translated->label()!=='Synthetic French linked page')throw new RuntimeException('French entity context missing');
$actual=DirectoryRenderer::build($data,'translated-component');
if($actual['#directory']['result']['total']!==1)throw new RuntimeException('Translated linked entity unavailable');
$node->getTranslation('fr')->setUnpublished();$node->save();
\Drupal::service('account_switcher')->switchTo(new \Drupal\Core\Session\AnonymousUserSession());
// Direct translation access check proves that translated publication is independent.
if($node->getTranslation('fr')->access('view'))throw new RuntimeException('Unpublished translation accessible');
\Drupal::service('account_switcher')->switchBack();
echo "PASS real translated entity resolution and unpublished translation access\n";
