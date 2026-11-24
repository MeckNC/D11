<?php


namespace Drupal\miniorange_oauth_client\EventSubscriber;

use Drupal\miniorange_oauth_client\Service\MOToken;
use Drupal\miniorange_oauth_client\Utilities;
use Drupal\miniorange_oauth_client\Controller\miniorange_oauth_clientController;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Drupal\miniorange_oauth_client\DBQueries;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Drupal\Core\Url;
class InitSubscriber implements EventSubscriberInterface
{
    private $token_service;
    private $controller;
    public function __construct(MOToken $Ev, miniorange_oauth_clientController $AK)
    {
        $this->token_service = $Ev;
        $this->controller = $AK;
    }
    public static function getSubscribedEvents()
    {
        $ft[KernelEvents::REQUEST][] = ["\x63\x68\145\143\153\106\157\162\x52\x65\x64\x69\x72\x65\x63\164\151\x6f\x6e", 30];
        $ft[KernelEvents::REQUEST][] = ["\x63\x68\145\x63\153\x46\x6f\x72\124\x6f\153\x65\156\x45\170\x70\x69\x72\171", 0];
        return $ft;
    }
    public function checkForRedirection(RequestEvent $OC)
    {
        $current_user = \Drupal::currentUser();
        $Bz = \Drupal::request();
        $gD = $Bz->getUri();
        $ZP = \Drupal::request()->getPathInfo();
        $Cr = strpos($gD, "\x3f");
        $qi = $Cr !== false ? substr($gD, 0, $Cr) : $gD;
        $Iy = Url::fromRoute("\145\x6e\x74\x69\x74\x79\56\165\x73\x65\162\56\145\x64\x69\164\137\x66\x6f\162\155", ["\165\163\145\x72" => $current_user->id()])->toString();
        $z1 = \Drupal::config("\x6d\x69\156\x69\x6f\x72\x61\156\x67\145\x5f\157\141\x75\x74\150\x5f\143\154\x69\x65\x6e\164\56\163\x65\164\164\x69\156\147\163")->get("\155\x69\156\x69\157\x72\x61\x6e\147\x65\x5f\157\x61\165\164\x68\137\162\x65\161\x75\151\x72\145\137\x70\x72\157\x66\x69\154\145\137\x66\x69\x65\x6c\x64");
        if (!($z1 == 1 && $current_user->isAuthenticated() && !in_array("\x61\144\x6d\x69\156\151\163\x74\x72\x61\164\157\x72", $current_user->getRoles()))) {
            goto q4;
        }
        if (!(!Utilities::check_for_redirect_to_user_profile_form($current_user->getEmail()) && $gD != $Iy)) {
            goto IY;
        }
        Utilities::redirect_to_profile_form($current_user->id());
        IY:
        q4:
        $CM = \Drupal::config("\155\x69\156\x69\157\162\141\x6e\147\x65\x5f\157\141\x75\164\150\x5f\x63\x6c\x69\145\x6e\x74\x2e\163\x65\x74\x74\151\156\147\163")->get("\141\x75\164\157\x5f\x72\x65\x64\151\162\145\x63\x74\x5f\141\x70\x70\x5f\x6e\141\155\x65");
        $pX = DBQueries::getAllAppNamesWithOauthLoginEnabled() ?? [];
        $NP = in_array($CM, array_keys($pX)) ? DBQueries::getAppValuesFromAppName($CM)->getEnableLoginWithOauth() : 0;
        $cW = \Drupal::config("\155\x69\x6e\151\x6f\x72\x61\156\147\145\137\x6f\141\x75\164\150\x5f\x63\x6c\151\145\x6e\x74\x2e\x73\x65\x74\x74\151\156\147\163")->get("\x6d\x69\156\151\157\162\141\156\x67\145\x5f\x6f\141\x75\x74\x68\x5f\143\154\x69\145\156\164\137\x65\156\141\x62\154\145\x5f\142\x61\143\153\144\x6f\157\162");
        $YU = \Drupal::config("\155\151\x6e\x69\157\162\x61\x6e\147\x65\x5f\x6f\x61\x75\164\150\137\x63\154\x69\x65\x6e\x74\x2e\163\x65\x74\164\x69\x6e\147\x73")->get("\x6d\151\156\x69\x6f\x72\x61\156\x67\x65\137\x6f\x61\165\x74\150\x5f\x63\x6c\x69\x65\x6e\x74\x5f\146\x6f\x72\143\x65\137\x61\x75\164\150");
        $N3 = \Drupal::config("\x6d\x69\x6e\x69\157\x72\141\x6e\x67\x65\137\157\x61\165\x74\150\x5f\x63\154\151\x65\x6e\164\x2e\163\145\x74\x74\x69\156\x67\163")->get("\155\151\156\151\157\x72\x61\156\x67\x65\x5f\157\141\x75\164\x68\137\143\154\151\x65\156\x74\137\154\151\x63\145\x6e\163\x65\x5f\153\x65\x79");
        $TK = strpos($qi, "\x6d\x6f\137\143\141\x6c\154\x62\141\x63\x6b") || strpos($qi, "\x6d\157\114\157\x67\151\x6e") || strpos($qi, "\x75\x73\145\162\57\x72\145\x73\x65\164") || strpos($qi, "\165\163\x65\x72\57\x70\x61\x73\163\x77\157\162\144") || strpos($qi, "\x66\x69\x6c\x65\x73\x2f\x63\x73\163") || strpos($qi, "\x66\x69\154\x65\163\x2f\152\163") ? true : false;
        $NW = \Drupal::config("\155\151\156\151\x6f\162\141\x6e\x67\x65\x5f\x6f\141\x75\x74\150\137\143\x6c\x69\x65\156\x74\x2e\x73\145\164\164\151\156\147\163")->get("\x6d\151\156\x69\x6f\x72\141\156\x67\145\137\x6f\141\165\x74\x68\137\x63\x6c\151\x65\x6e\x74\x5f\145\x6e\141\142\x6c\x65\x5f\x70\x61\147\x65\x5f\141\143\143\145\163\x73");
        if (!$NP) {
            goto m6;
        }
        if (!(!\Drupal::currentUser()->isAuthenticated() && $TK == false && !isset($_POST["\160\141\163\163"]))) {
            goto vC;
        }
        if ($cW && isset($_GET["\157\x61\165\x74\x68\x5f\x63\x6c\x69\x65\156\164\137\154\x6f\147\151\156"]) && $_GET["\157\x61\165\164\x68\x5f\x63\x6c\x69\x65\156\164\x5f\154\x6f\147\151\156"] == "\146\141\154\163\x65") {
            goto Bh;
        }
        if (!$YU) {
            goto qw;
        }
        $DJ = \Drupal::config("\x6d\151\x6e\151\157\x72\141\x6e\147\x65\x5f\157\141\x75\164\150\x5f\143\x6c\x69\145\156\x74\56\x73\145\x74\x74\x69\156\x67\x73")->get("\x6d\x69\x6e\x69\x6f\162\141\x6e\x67\145\x5f\x6f\x61\x75\164\150\137\160\141\x67\145\137\162\x65\163\164\162\151\143\164\151\157\x6e\x5f\x74\171\160\145");
        if ($NW && isset($_GET["\163\164\157\x70\137\162\145\x64\151\162\145\143\164"]) && $_GET["\x73\x74\x6f\x70\x5f\x72\145\144\x69\x72\145\x63\x74"] == "\x74\162\165\x65") {
            goto r8;
        }
        if ($DJ === "\x77\x68\x69\164\x65\154\151\163\164\x5f\160\x61\147\x65\163") {
            goto WI;
        }
        if (!($DJ === "\162\145\x73\x74\x72\151\143\164\137\160\x61\x67\x65\163" && Utilities::is_page_restricted($ZP))) {
            goto fb;
        }
        $this->controller->miniorange_oauth_client_mologin($gD);
        fb:
        goto wW;
        WI:
        if (Utilities::is_page_excluded($ZP)) {
            goto vt;
        }
        $this->controller->miniorange_oauth_client_mologin($gD);
        goto HL;
        vt:
        HL:
        wW:
        goto N3;
        r8:
        N3:
        qw:
        goto Kv;
        Bh:
        Kv:
        vC:
        if (!($N3 == NULL)) {
            goto sB;
        }
        $jL = \Drupal::configFactory()->getEditable("\155\151\156\x69\157\162\141\x6e\147\145\x5f\157\x61\x75\x74\150\x5f\x63\154\151\145\x6e\x74\x2e\163\x65\x74\164\151\156\x67\x73");
        $jL->clear("\x6d\151\156\x69\157\x72\x61\156\147\145\137\x6f\x61\165\x74\x68\x5f\x63\x6c\x69\145\x6e\x74\137\x66\157\x72\x63\145\137\x61\165\164\150")->clear("\155\x69\x6e\151\157\x72\x61\x6e\x67\145\137\x6f\141\165\164\x68\137\143\154\x69\x65\156\x74\137\x61\165\x74\157\137\162\x65\144\151\162\x65\x63\x74\x5f\x74\157\137\x69\144\x70")->save();
        sB:
        m6:
    }
    public function checkForTokenExpiry(RequestEvent $OC)
    {
        $current_user = \Drupal::currentUser();
        if (!(\Drupal::service("\155\x6f\144\165\154\145\x5f\x68\x61\x6e\x64\x6c\145\x72")->moduleExists("\155\x6f\x5f\163\x65\x73\x73\x69\157\156\137\x6d\x61\156\x61\147\x65\x72") && $current_user->isAuthenticated())) {
            goto r2;
        }
        $gp = \Drupal::config("\155\157\x5f\163\145\x73\163\x69\x6f\x6e\x5f\x6d\x61\156\x61\147\x65\x72\x2e\x73\x65\x74\164\151\156\147\163");
        if (!$gp->get("\x61\143\143\145\x73\x73\x5f\x74\157\x6b\145\156\x5f\162\145\x6e\145\167\141\x6c")) {
            goto Wd;
        }
        $G4 = \Drupal::service("\163\x65\x73\163\151\x6f\156\x5f\x6d\x61\x6e\x61\x67\145\162");
        if ($G4->isStarted()) {
            goto QA;
        }
        $G4->start();
        QA:
        $G4 = \Drupal::request()->getSession();
        $lL = $G4->get("\x6d\x6f\137\163\x65\163\x73\x69\x6f\x6e\137\x61\x63\x63\145\x73\163\137\x74\157\x6b\x65\156\137\145\170\x70\151\162\171");
        $Mi = $G4->get("\155\x6f\x5f\x73\145\163\163\x69\x6f\x6e\137\162\x65\x6d\141\x69\x6e\x69\x6e\x67\137\x72\145\x66\x72\145\163\x68\145\x72");
        $KK = isset($Mi) && $Mi > 0;
        $iu = $lL < \Drupal::time()->getCurrentTime() + 120;
        if (!($KK && $iu)) {
            goto hV;
        }
        $YP = $G4->get("\x61\x70\x70\156\x61\155\x65");
        $aK = DBQueries::getAppValuesFromAppName($YP);
        $SC = $G4->get("\155\x6f\137\x73\145\x73\x73\x69\157\156\x5f\162\x65\146\x72\x65\x73\x68\137\x74\157\x6b\145\x6e");
        $aK->enable_grant_type = "\162\x65\146\162\x65\163\x68\x5f\x74\157\x6b\145\156";
        $this->token_service->getToken($aK, '', false, $SC, '');
        hV:
        Wd:
        r2:
    }
}
