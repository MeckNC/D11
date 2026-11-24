<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_aq_data_widgets\Builder;
use Drupal\meck_aq_data_widgets\Data;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
/**
 * Shared block configuration.
 *
 * @phpstan-consistent-constructor
 */
abstract class AqBlockBase extends BlockBase implements ContainerFactoryPluginInterface {
 public string $runtimeId = '';
 protected Builder $builder;
 public static function create(ContainerInterface $c,array $configuration,$plugin_id,$plugin_definition):static{
  $b=new static($configuration,$plugin_id,$plugin_definition);$b->builder=$c->get('meck_aq_data_widgets.builder');return $b;
 }
 public function defaultConfiguration():array{return ['heading'=>'','heading_level'=>'2','heading_display'=>'','heading_highlight'=>'','heading_center'=>FALSE,'display_style'=>'bar','intro'=>'','label_display'=>'0'];}
 /**
  * {@inheritdoc}
  *
  * Core adds the Title field before blockForm() and keeps its own copy, so
  * it is relabelled here: it only names the block for editors.
  */
 public function buildConfigurationForm(array $form,FormStateInterface $form_state){
  $form=parent::buildConfigurationForm($form,$form_state);
  // "Admin label (editors only)", and no core "Display title" checkbox.
  Heading::adminLabelField($form);
  return $form;
 }
 public function blockForm($form,FormStateInterface $state):array{
    // "Watch how to update this component", once
    // meck_aq_data_widgets/howto/meck_aq_data_widgets.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'meck_aq_data_widgets', $this->t('Air quality data widgets'));
  // Heading settings grouped like the other Meck components; blockSubmit()
  // reads them back out of the group, so the saved keys are unchanged.
  // The shared heading fields (meck_component_base), H2 to H6. An empty
  // Title shows the widget's usual title, so there is always a heading and
  // no "No heading".
  $form['title_intro']=Heading::formElements($this->configuration,['group'=>TRUE,'min_level'=>2,'maxlength'=>100,'label_fallback'=>FALSE,'title_help'=>(string)$this->t('Empty: the widget’s usual title, for example “Current air quality”.')]);
  unset($form['title_intro']['heading_none']);
  if($this->getPluginId()==='maq_current')$form['title_intro']['intro']=['#type'=>'textarea','#title'=>$this->t('Explanatory text (optional)'),'#description'=>$this->t('Plain text. When filled, shows beside the indicator on wide screens (indicator left, text right) and above it on small screens. Leave empty for the single-column layout.'),'#rows'=>4,'#maxlength'=>1000,'#default_value'=>$this->configuration['intro']??''];
  if($this->getPluginId()==='maq_current')$form['display_style']=['#type'=>'select','#title'=>$this->t('Display style'),'#options'=>['bar'=>$this->t('Bar'),'dial'=>$this->t('Dial')],'#default_value'=>Data::style($this->configuration['display_style'])];
  // A real button with room around it; opens in a new tab so unsaved
  // Layout Builder work is not lost.
  $form['location_json_exchange']=[
    '#type'=>'link',
    '#title'=>$this->t('Import/export saved locations (opens in a new tab; save this block and layout first)'),
    '#url'=>\Drupal\Core\Url::fromRoute('location_exchange.manage'),
    '#attributes'=>['class'=>['button','button--small','usa-button','usa-button--outline','maq-exchange-button'],'target'=>'_blank','rel'=>'noopener'],
    '#attached'=>['library'=>['meck_aq_data_widgets/block_form']],
    '#prefix'=>'<div class="form-item maq-exchange">',
    '#suffix'=>'</div>',
    '#access'=>in_array($this->getPluginId(),['maq_map','maq_recent'],TRUE) && \Drupal::currentUser()->hasPermission('administer location exchange'),
  ];
  return $form;
 }
 public function blockSubmit($form,FormStateInterface $state):void{
  $get=static fn(string $key)=>$state->getValue(['title_intro',$key])??$state->getValue($key);
  $heading=Heading::fromForm((array)$state->getValue('title_intro'));
  unset($heading['heading_none']);
  $heading['heading_level']=(string)max(2,(int)$heading['heading_level']);
  $this->configuration=$heading+$this->configuration;
  if($this->getPluginId()==='maq_current'){$this->configuration['display_style']=Data::style($state->getValue('display_style'));$this->configuration['intro']=mb_substr(trim((string)$get('intro')),0,1000);}
 }
 public function build():array{return $this->builder->build($this->getPluginId(),$this->configuration+($this->runtimeId!==''?['_runtime_id'=>$this->runtimeId]:[]));}
 public function getCacheMaxAge():int{return 0;}
}
