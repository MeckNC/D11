<?php
if(!class_exists('TimingClock')){class TimingClock implements \Drupal\Component\Datetime\TimeInterface {public function __construct(public int $t=1800000000){}public function getCurrentTime():int{return $this->t;}public function getRequestTime():int{return $this->t;}public function getCurrentMicroTime():float{return $this->t;}public function getRequestMicroTime():float{return $this->t;}}}
if(!class_exists('TimingLock')){class TimingLock extends \Drupal\Core\Lock\NullLockBackend {public bool $allow=true;public int $releases=0;public function acquire($name,$timeout=30.0){return $this->allow;}public function release($name){$this->releases++;}}}
function aqw_render_recent(array $vars):string{
 $loader=new \Twig\Loader\FilesystemLoader(dirname(__DIR__).'/templates');$loader->addPath(dirname(__DIR__).'/templates','meck_aq_data_widgets');
 $tw=new \Twig\Environment($loader,['autoescape'=>'html']);$tw->addFilter(new \Twig\TwigFilter('t',fn($s)=>$s));
 return $tw->render('meck-aq-recent.html.twig',$vars);
}
