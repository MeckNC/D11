<?php
// Run using vendor/bin/drush php:script after installation in disposable site.
use Drupal\property_map\DirectoryData;
function verify($ok, $name) { if (!$ok) { throw new RuntimeException($name); } echo "PASS $name\n"; }
verify(\Drupal::moduleHandler()->moduleExists('property_map'), 'module installed');
$plugin = \Drupal::service('plugin.manager.block')->createInstance('property_map');
verify($plugin->getConfiguration()['data']['locations'] === [], 'empty default dataset');
verify($plugin->getPluginDefinition()['category']->__toString() === 'Mecklenburg Components', 'block category');
verify(!\Drupal::config('property_map.settings')->get('server_key'), 'no exported server key');
$geo = \Drupal::service('property_map.geocoder');
verify(!$geo->saveAddress('Synthetic test address', FALSE), 'no credential no paid request');
verify($geo->coordinates('Synthetic test address') === NULL, 'missing coordinates safe');
$db = \Drupal::database();
$id = hash('sha256', 'expired test');
$db->merge('property_map_geocode')->keys(['id'=>$id])->fields(['latitude'=>0, 'longitude'=>0, 'expires'=>1])->execute();
$geo->purge();
verify(!$db->select('property_map_geocode', 'g')->condition('id',$id)->countQuery()->execute()->fetchField(), 'expired Google data physically deleted');

// All geocoding traffic below is a Guzzle mock; no Google calls are made.
$original=\Drupal\Core\Site\Settings::getAll();
new \Drupal\Core\Site\Settings(['property_map_geocoding_key'=>'synthetic-server-key-not-real'] + $original);
$db->delete('property_map_geocode')->condition('id',hash('sha256','TEST-ONLY-MOCK-ADDRESS'))->execute();
$history=[]; $stack=\GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
 new \GuzzleHttp\Psr7\Response(200, [], '{"status":"OK","results":[{"geometry":{"location":{"lat":0,"lng":0}}}]}'),
 new \GuzzleHttp\Psr7\Response(200, [], '{"status":"OK","results":[{"geometry":{"location":{"lat":1,"lng":2}}}]}'),
 new \GuzzleHttp\Psr7\Response(200, [], '{"status":"ZERO_RESULTS","results":[]}'),
]));
$stack->push(\GuzzleHttp\Middleware::history($history));
$mock=new \Drupal\property_map\Geocoder($db,new \GuzzleHttp\Client(['handler'=>$stack]),\Drupal::time());
\Drupal::getContainer()->set('property_map.geocoder',$mock);
$record=['id'=>\Drupal::service('uuid')->generate(),'name'=>'Synthetic on-save','address'=>'TEST-ONLY-MOCK-ADDRESS','description'=>'','category'=>'','url'=>'','node'=>'','image'=>['target_id'=>''],'latitude'=>'','longitude'=>'','weight'=>0];
$data=DirectoryData::normalize(['locations'=>[$record]]);
$formState=new \Drupal\Core\Form\FormState(); $formState->setValue('data',$data);
$plugin->blockSubmit([],$formState);
verify(count($history)===1,'first address save geocodes exactly once (mock)');
$saved=$plugin->getConfiguration()['data'];
verify(!isset($saved['locations'][0]['lat']) && $saved['locations'][0]['latitude']==='', 'Google coordinates absent from LB configuration');
verify($mock->coordinates($record['address'])===['lat'=>0.0,'lng'=>0.0], 'mock zero coordinates stored transiently');
$expiry=$db->select('property_map_geocode','g')->fields('g',['expires'])->condition('id',hash('sha256',$record['address']))->execute()->fetchField();
verify($expiry<=time()+28*86400+1 && $expiry>time()+27*86400,'Google retention capped at 28 days');
$formState->setValue('data',$data);$plugin->blockSubmit([],$formState);
verify(count($history)===1,'unrelated save does not repeat paid request');
$data['locations'][0]['retry']=1;$formState->setValue('data',$data);$plugin->blockSubmit([],$formState);
verify(count($history)===2,'explicit retry refreshes once');
$data['locations'][0]['retry']=0;$data['locations'][0]['address']='TEST-ONLY-CHANGED-ADDRESS';$formState->setValue('data',$data);$plugin->blockSubmit([],$formState);
verify(count($history)===3 && count($plugin->getConfiguration()['data']['locations'])===1,'changed address failure preserves list record');
$formState->setValue('data',$data);$plugin->blockSubmit([],$formState);
verify(count($history)===3,'failed geocode not repeated on unrelated save');
$data['locations'][0]['latitude']='0';$data['locations'][0]['longitude']='0';$data['locations'][0]['retry']=1;$formState->setValue('data',$data);$plugin->blockSubmit([],$formState);
verify(count($history)===3,'independent manual coordinate override bypasses geocode');
new \Drupal\Core\Site\Settings($original);
// Exercise editor process in a real Drupal Form API context.


$duplicate=$data; $duplicate['locations'][]=$duplicate['locations'][0];
$formState->setValue('data',$duplicate);$plugin->blockSubmit([],$formState);
$ids=array_column($plugin->getConfiguration()['data']['locations'],'id');
verify(count($ids)===count(array_unique($ids)),'duplicate input IDs repaired before persistence');

$build=['#id'=>'synthetic_placement_contract'];
property_map_block_view_alter($build,$plugin);
verify($plugin->runtimeId==='placement-synthetic_placement_contract','standard placement hook type/import contract');
