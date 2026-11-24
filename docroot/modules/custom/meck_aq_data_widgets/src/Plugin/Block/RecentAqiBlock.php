<?php
namespace Drupal\meck_aq_data_widgets\Plugin\Block;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_aq_data_widgets\RecentBuilder;
#[Block(id: 'maq_recent', admin_label: new TranslatableMarkup('Recent AQI calendar and Highest Daily AQIs'), category: new TranslatableMarkup('AQ Widgets'))]
final class RecentAqiBlock extends AqBlockBase {
 protected RecentBuilder $recent;
 protected \Symfony\Component\HttpFoundation\RequestStack $requests;
 public static function create(ContainerInterface $c,array $configuration,$plugin_id,$plugin_definition):static{
  $b=parent::create($c,$configuration,$plugin_id,$plugin_definition);$b->recent=$c->get('meck_aq_data_widgets.recent_builder');$b->requests=$c->get('request_stack');return $b;
 }
 public function build():array{
  $q=$this->requests->getCurrentRequest()?->query->all()??[];
  return $this->recent->build($this->configuration+($this->runtimeId!==''?['_runtime_id'=>$this->runtimeId]:[]),$q['aqr_date']??NULL,$q['aqr_month']??NULL);
 }
}
