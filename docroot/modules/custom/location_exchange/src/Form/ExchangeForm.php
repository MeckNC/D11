<?php
namespace Drupal\location_exchange\Form;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\location_exchange\Exchange;
use Drupal\location_exchange\Repository;
use Symfony\Component\HttpFoundation\Response;

/** Form API handles authenticated CSRF/session binding; preview never mutates targets. */
final class ExchangeForm extends FormBase {
 public function getFormId():string{return 'location_exchange_manage';}
 private function repo():Repository{return \Drupal::service('location_exchange.repository');}
 public function buildForm(array $form,FormStateInterface $form_state):array {
  $form['#attributes']['enctype']='multipart/form-data';$form['#cache']['max-age']=0;
  $form['help']=['#markup'=>'<p>'.$this->t('Select a saved location dataset. Save block/layout edits first. Export excludes API keys and cached Google coordinates. Preview never changes content; Apply explicitly saves the reviewed target only. Page/media references are not copied.').'</p>'];
  $targets=$this->repo()->targets();$form['target']=['#type'=>'select','#title'=>$this->t('Saved block or shared dataset'),'#options'=>$targets,'#empty_option'=>$this->t('- Select dataset -'),'#required'=>FALSE];
  $form['download']=['#type'=>'submit','#name'=>'download','#value'=>$this->t('Download current JSON')];
  $form['download_all']=['#type'=>'submit','#name'=>'download_all','#value'=>$this->t('Download all editable location datasets')];
  $form['collection_index']=['#type'=>'number','#title'=>$this->t('Dataset index if importing an export collection (0-based)'),'#default_value'=>0,'#min'=>0,'#step'=>1,'#description'=>$this->t('Each collection entry identifies its original node/block. Choose one entry and the exact destination; no pages are silently created.')];
  $form['json']=['#type'=>'textarea','#title'=>$this->t('Paste location JSON'),'#rows'=>12,'#description'=>$this->t('Version 1; maximum 1 MB and 1000 records. Choose either pasted JSON or a file. Single location cards accept one record.')];
  $form['import_file']=['#type'=>'file','#title'=>$this->t('Or upload JSON'),'#attributes'=>['accept'=>'.json,application/json']];
  $form['mode']=['#type'=>'radios','#title'=>$this->t('Import mode'),'#options'=>['merge'=>$this->t('Merge by stable ID (preserve omitted records and optional fields)'),'replace'=>$this->t('Replace this dataset (remove omitted records)')],'#default_value'=>'merge'];
  $form['replace_confirm']=['#type'=>'checkbox','#title'=>$this->t('I explicitly authorize replacement/removal of omitted records if Replace is selected.')];
  $form['preview']=['#type'=>'submit','#name'=>'preview','#value'=>$this->t('Validate and preview')];
  if($preview=$form_state->get('preview')){
   $form['review']=['#type'=>'details','#title'=>$this->t('Review before applying'),'#open'=>TRUE];
   $form['review']['summary']=['#type'=>'item','#title'=>$this->t('Changes'),'#plain_text'=>'Target: '.$preview['target'].' · '.json_encode($preview['counts']).' · errors: 0'];
   $form['review']['deleted']=['#type'=>'item','#title'=>$this->t('Deleted IDs (Replace only)'),'#plain_text'=>implode(', ',$preview['deleted_ids'])?:$this->t('None')];
   $form['review']['diff']=['#type'=>'textarea','#title'=>$this->t('Reviewed resulting dataset (read only)'),'#value'=>json_encode($preview['result'],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),'#attributes'=>['readonly'=>'readonly'],'#rows'=>10];
   $form['apply_confirm']=['#type'=>'checkbox','#title'=>$this->t('I reviewed this result and authorize saving it to the selected target.')];
   $form['apply']=['#type'=>'submit','#name'=>'apply','#value'=>$this->t('Apply reviewed import')];
  }
  return $form;
 }
 public function validateForm(array &$form,FormStateInterface $form_state):void {
  $action=$form_state->getTriggeringElement()['#name']??'';$target=(string)$form_state->getValue('target');
  try{
   if($action==='download_all'){
    $all=[];foreach($this->repo()->targets() as $key=>$label){$doc=Exchange::decode(json_encode($this->repo()->read($key),JSON_THROW_ON_ERROR));$doc['provenance']=['target'=>$key];$all[]=$doc;}
    $form_state->set('download',['export_format'=>'location_exchange_collection','schema_version'=>1,'datasets'=>$all]);return;
   }
   if($target==='')throw new \InvalidArgumentException('Select a saved dataset.');
   $old=$this->repo()->read($target);
   if($action==='download'){$form_state->set('download',Exchange::decode(json_encode($old,JSON_THROW_ON_ERROR)));return;}
   $text=trim((string)$form_state->getValue('json'));
   $files=$this->getRequest()->files->get('files');$file=is_array($files)?($files['import_file']??NULL):NULL;
   if($file&&$file->getError()!==UPLOAD_ERR_NO_FILE){
    if(!$file->isValid()||$file->getSize()>1048576)throw new \InvalidArgumentException('Invalid upload or file exceeds 1 MB.');
    if($text!=='')throw new \InvalidArgumentException('Use either upload or pasted JSON, not both.');
    $text=(string)file_get_contents($file->getPathname());$form_state->set('uploaded_source',$text);
   }elseif($text==='')$text=(string)$form_state->get('uploaded_source');
   $selected=$text;$index=(int)$form_state->getValue('collection_index');
   if(strlen($text)<=1048576){$collection=json_decode($text,TRUE,16);if(is_array($collection)&&($collection['export_format']??'')==='location_exchange_collection'){
    if(($collection['schema_version']??NULL)!==1||!is_array($collection['datasets']??NULL)||!array_is_list($collection['datasets'])||!isset($collection['datasets'][$index]))throw new \InvalidArgumentException('Invalid collection or dataset index.');
    $selected=json_encode($collection['datasets'][$index],JSON_THROW_ON_ERROR);
   }}
   $new=Exchange::decode($selected);$mode=(string)$form_state->getValue('mode');$replace=(bool)$form_state->getValue('replace_confirm');
   $p=Exchange::preview($old,$new,$mode,$replace);$errors=$this->repo()->referenceErrors($p['result']);if($errors)throw new \InvalidArgumentException(implode(' ',$errors));
   if($action==='apply'){
    $review=$form_state->get('preview');
    if(!$review||$review['target']!==$target||$review['mode']!==$mode||$review['collection_index']!==$index||$review['replace_confirm']!==$replace||!hash_equals($review['source_hash'],hash('sha256',$text)))throw new \InvalidArgumentException('Import input, mode or target changed. Preview again.');
    if(!hash_equals($review['target_hash'],Exchange::hash($old)))throw new \InvalidArgumentException('Locations changed after preview. Preview again; nothing saved.');
    if(!$form_state->getValue('apply_confirm'))throw new \InvalidArgumentException('Confirm you reviewed and authorize this import.');
   }
   $form_state->set('validated_preview',$p+['target'=>$target,'mode'=>$mode,'collection_index'=>$index,'replace_confirm'=>$replace,'source_hash'=>hash('sha256',$text),'target_hash'=>Exchange::hash($old)]);
  }catch(\InvalidArgumentException $e){$form_state->setErrorByName('json',$e->getMessage());}
 }
 public function submitForm(array &$form,FormStateInterface $form_state):void {
  $action=$form_state->getTriggeringElement()['#name']??'';
  if(in_array($action,['download','download_all'],TRUE)){
   $d=$form_state->get('download');$response=new Response(json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),200,['Content-Type'=>'application/json; charset=UTF-8','Content-Disposition'=>'attachment; filename="'.($d['dataset']??'all-datasets').'-locations.json"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);$form_state->setResponse($response);return;
  }
  if($action==='preview'){$form_state->set('preview',$form_state->get('validated_preview'));$form_state->setRebuild();$this->messenger()->addStatus($this->t('Preview ready. No content changed.'));return;}
  if($action==='apply'){
   $p=$form_state->get('preview');
   try{$this->repo()->apply($p['target'],$p['result'],$p['target_hash']);$form_state->set('preview',NULL);$form_state->set('uploaded_source',NULL);$this->messenger()->addStatus($this->t('Reviewed location import saved. Other block settings and live readings were not changed.'));$form_state->setRedirect('location_exchange.manage');}
   catch(\InvalidArgumentException $e){$this->messenger()->addError($e->getMessage());$form_state->setRebuild();}
  }
 }
}
