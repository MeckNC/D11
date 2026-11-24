<?php
// Render-only Twig probes. No entity/config writes; disposable site only.
$description = str_repeat('Complete meaningful description & <literal> safe text. ', 40);
$item = ['id'=>'synthetic-card', 'name'=>'Synthetic & <literal> title', 'address'=>'Synthetic address', 'href'=>'https://example.org/detail', 'category'=>'synthetic', 'type'=>['symbol'=>'1','color'=>0,'label'=>'Descriptive synthetic category'], 'point'=>['lat'=>35,'lng'=>-80], 'image'=>['src'=>'/synthetic.png','alt'=>'Meaningful & <literal> image alternative','width'=>160,'height'=>120], 'description'=>$description];
$build = ['#theme'=>'property_map_card','#item'=>$item,'#instance'=>'synthetic-instance','#level'=>'h3'];
$html = (string) \Drupal::service('renderer')->renderRoot($build);
$dom = new \DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $html); $xp = new \DOMXPath($dom);
function verify($ok, $message) { if (!$ok) throw new \RuntimeException($message); echo "PASS $message\n"; }
$buttons=$xp->query('//li/button');verify($buttons->length===1,'native action is semantic sibling of details');
verify(trim($buttons->item(0)->textContent)==='Show Synthetic & <literal> title on map','exact native action name safely escaped');
verify($xp->query('//button//a|//button//button')->length===0,'no nested interactive content');
$d=$xp->query('//p[@class="property-map__description"]')->item(0);verify($d && $d->textContent===$description,'entire long description escaped and retained');
verify($d->previousSibling!==NULL && $xp->query('//h3/following-sibling::*[1][@class="property-map__description"]')->length===1,'description immediately below title');
verify($xp->query('//p[@class="property-map__description"]/following-sibling::*[1][@class="property-map__address"]')->length===1,'address follows description');
$i=$xp->query('//img')->item(0);verify($i && $i->getAttribute('alt')===$item['image']['alt'] && $i->getAttribute('loading')==='lazy' && $i->getAttribute('width')==='160' && $i->getAttribute('height')==='120','single image meaningful alternative and intrinsic attributes preserved');
verify($xp->query('//script')->length===0,'plain descriptions/names remain safe text');
$item['point']=NULL;$item['image']=NULL;$item['description']='';$build['#item']=$item;unset($build['#printed']);$html=(string)\Drupal::service('renderer')->renderRoot($build);
verify(!str_contains($html,'<button') && str_contains($html,'Map location unavailable'),'no-coordinate card has no dead action');
verify(str_contains($html,'https://example.org/detail') && !str_contains($html,'<img'),'independent details survive missing map and image');
