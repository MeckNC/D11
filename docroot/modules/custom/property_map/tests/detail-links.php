<?php
// Render-only standalone/noJS contract. No entity/config writes.
use Drupal\property_map\DirectoryData as D;
use Drupal\property_map\DirectoryRenderer;
use Symfony\Component\HttpFoundation\Request;
function expect_link($ok,$message) {if (!$ok) throw new \RuntimeException($message); echo "PASS $message\n";}
$data=D::normalize(['heading'=>'Synthetic link-policy rendering','categories'=>'Synthetic','batch_size'=>100,'locations'=>[]]);$category=array_key_first(D::categories('Synthetic'));
foreach(['https://elsewhere.test/a','https://example.org/a','/user/login'] as $i=>$url) $data['locations'][]=['id'=>'synthetic-link-'.$i,'name'=>'Synthetic link '.$i,'address'=>'Synthetic address','category'=>$category,'url'=>$url,'latitude'=>'35','longitude'=>'-80'];
\Drupal::requestStack()->push(Request::create('https://example.org/preview'));
try{$build=DirectoryRenderer::build($data,'synthetic-link-policy');$html=(string)\Drupal::service('renderer')->renderRoot($build);}finally{\Drupal::requestStack()->pop();}
$dom=new \DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new \DOMXPath($dom);$links=$xp->query('//a[ancestor::*[contains(@class,"property-map__name")]]');
expect_link($links->length===3,'authorized external/same-origin/local destinations remain reachable');
foreach($links as $i=>$a){expect_link(!$a->hasAttribute('aria-label')&&str_contains($a->textContent,'Synthetic link '.$i),'native visible location name '.$i);expect_link(!$a->hasAttribute('data-extlink')&&!$a->hasAttribute('target')&&!$a->hasAttribute('rel'),'noJS honest same-tab default; native addon may enhance '.$i);}
expect_link($xp->query('//li[@data-external]')->length===0,'no redundant persisted or projected external-policy flag');
expect_link($xp->query('//a//svg')->length===0,'no duplicate component icon or optout');
