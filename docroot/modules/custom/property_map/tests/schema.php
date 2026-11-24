<?php
use Drupal\block\Entity\Block;
$manager=\Drupal::service('config.typed');
foreach(['property_map.settings'=>\Drupal::config('property_map.settings')->getRawData(),'block.block.synthetic_editor'=>Block::load('synthetic_editor')->toArray()] as $name=>$data){
  $violations=$manager->createFromNameAndData($name,$data)->validate();
  if(count($violations)){foreach($violations as $v)echo $v->getPropertyPath().': '.$v->getMessage()."\n";throw new RuntimeException('Config schema validation failed: '.$name);}
  echo 'PASS typed configuration schema '.$name."\n";
}
$parser=new \Symfony\Component\Yaml\Parser();
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__))) as $file){if($file->getExtension()==='yml')$parser->parse(file_get_contents($file->getPathname()));}
echo "PASS every packaged YAML file parses\n";
