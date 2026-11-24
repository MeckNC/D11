<?php


namespace Drupal\miniorange_oauth_client\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\miniorange_oauth_client\MiniorangeOAuthClientCustomer;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Drupal\Core\Extension\ModuleHandlerInterface;
class MOManageLicense
{
    protected ConfigFactoryInterface $config_factory;
    protected LoggerChannelFactoryInterface $logger_factory;
    protected MessengerInterface $messenger;
    protected StateInterface $state;
    protected ModuleHandlerInterface $module_handler;
    public final function __construct(ConfigFactoryInterface $iI, LoggerChannelFactoryInterface $t0, MessengerInterface $aE, StateInterface $hV, ModuleHandlerInterface $WB)
    {
        $this->config_factory = $iI;
        $this->logger_factory = $t0;
        $this->messenger = $aE;
        $this->state = $hV;
        $this->module_handler = $WB;
    }
    private function getOauthConfig()
    {
        return $this->config_factory->getEditable("\x6d\x69\x6e\151\x6f\162\141\x6e\x67\145\137\157\141\x75\164\x68\x5f\143\x6c\x69\x65\x6e\164\x2e\163\x65\164\x74\x69\x6e\x67\163");
    }
    private function isIntranetModuleEnabled()
    {
        return $this->module_handler->moduleExists("\155\151\156\x69\x6f\x72\141\x6e\x67\x65\137\157\141\x75\x74\150\137\x69\156\164\x72\x61\156\x65\164");
    }
    private function fetchLicenseData($bk)
    {
        $QI = new MiniorangeOAuthClientCustomer($bk, null);
        $IL = $QI->ccl();
        return !empty($IL) ? json_decode($IL, true) : null;
    }
    private function updateLicenseConfig($A2, $IL)
    {
        $A2->set("\155\157\x5f\x6c\141\x73\x74\x5f\154\151\x63\x65\x6e\x73\x65\137\146\x65\164\143\150\x5f\164\151\155\145", time())->save();
        $A2->set("\155\x69\x6e\151\x6f\x72\x61\156\147\x65\137\x6f\141\x75\164\150\x5f\154\151\x63\145\x6e\x73\x65\x45\170\x70\x69\162\171", $IL["\x6c\x69\x63\145\x6e\163\x65\105\x78\x70\151\162\x79"])->save();
        $A2->set("\x6d\151\x6e\x69\x6f\162\141\156\147\x65\137\157\x61\x75\x74\x68\x5f\163\x75\x70\x70\x6f\162\164\x45\x78\160\151\162\171", $IL["\x73\165\x70\160\157\x72\164\105\x78\x70\151\x72\x79"])->save();
        $A2->set("\x6d\151\156\151\x6f\162\x61\x6e\147\x65\137\x6f\x61\x75\x74\150\x5f\x69\163\x4d\x75\154\x74\151\123\x69\164\x65\120\154\165\x67\151\x6e\122\x65\x71\165\x65\x73\164\145\x64", isset($IL["\x69\x73\115\165\154\x74\x69\x53\x69\164\x65\120\x6c\x75\147\x69\156\122\x65\x71\x75\145\x73\x74\x65\144"]) ? $IL["\151\x73\x4d\165\x6c\164\x69\123\151\164\145\x50\154\x75\147\x69\156\122\145\161\165\x65\163\x74\145\x64"] : false)->save();
        $U8 = isset($IL["\156\x6f\x4f\146\123\120"]) ? $IL["\x6e\157\x4f\146\x53\120"] : 1;
        $A2->set("\x6d\151\156\x69\157\x72\141\156\x67\145\137\x6f\141\165\x74\150\x5f\x6e\157\117\146\x53\120", $U8)->save();
        $Ri = isset($IL["\164\x72\151\141\154"]) ? $IL["\164\x72\151\x61\154"] : false;
        $this->state->set("\x6d\151\x6e\x69\x6f\x72\x61\156\147\x65\x5f\157\x61\165\164\150\137\151\x73\x5f\164\162\151\141\x6c", $Ri);
    }
    private function logMessage($BW, $gh)
    {
        $gh == "\163\164\141\x74\x75\163" ? $this->logger_factory->get("\x6d\x69\x6e\151\157\x72\141\156\147\145\137\157\141\165\x74\150\137\x63\x6c\151\145\x6e\164")->notice($BW) : $this->logger_factory->get("\x6d\x69\x6e\x69\157\162\141\x6e\147\145\x5f\157\x61\x75\164\x68\137\143\x6c\151\145\x6e\164")->warning($BW);
    }
    private function displayMessage($BW, $gh) : void
    {
        $gh == "\x73\164\x61\164\165\163" ? $this->messenger->addStatus($BW) : $this->messenger->addError($BW);
    }
    private function moOAuthLicenseFetch($eq = FALSE)
    {
        if (!$this->isIntranetModuleEnabled()) {
            goto dT;
        }
        return new Response();
        dT:
        $A2 = $this->getOauthConfig();
        $Rn = $A2->get("\x6d\151\156\x69\157\x72\141\156\x67\145\137\x6f\141\165\164\150\137\x63\x6c\151\x65\156\164\x5f\143\165\163\x74\x6f\x6d\x65\x72\137\141\144\155\151\x6e\x5f\x65\x6d\141\151\x6c");
        $IL = $this->fetchLicenseData($Rn);
        if (isset($IL["\163\x74\x61\164\x75\163"]) && $IL["\163\x74\x61\164\165\163"] == "\123\x55\x43\x43\105\x53\123") {
            goto cr;
        }
        $BW = t("\106\x61\x69\x6c\145\144\x20\x74\157\40\x66\x65\x74\x63\150\40\x6c\x69\143\145\156\163\151\156\x67\x20\165\160\x64\x61\x74\x65");
        $gh = "\145\x72\x72\157\x72";
        goto z2;
        cr:
        $this->updateLicenseConfig($A2, $IL);
        $BW = t("\x53\165\x63\143\145\x73\163\x66\165\154\154\171\x20\x66\145\164\143\x68\x65\x64\40\x74\x68\x65\x20\154\x69\x63\145\x6e\163\151\156\x67\x20\x75\x70\144\x61\x74\145");
        $gh = "\163\164\141\164\x75\x73";
        z2:
        $this->logMessage($BW, $gh);
        if ($eq) {
            goto K9;
        }
        $this->displayMessage($BW, $gh);
        return new RedirectResponse(Url::fromRoute("\155\151\156\151\x6f\162\141\156\147\x65\x5f\157\141\x75\x74\150\137\143\x6c\x69\145\x6e\164\x2e\143\x75\163\164\157\155\x65\162\x5f\163\x65\x74\165\x70")->toString());
        K9:
        return new Response();
    }
    public final function licenseFetch($lV = false, $Mk = FALSE)
    {
        $gm = $this->getOauthConfig()->get("\155\157\137\x6c\x61\x73\x74\x5f\x6c\151\x63\145\156\163\145\137\x66\145\x74\x63\x68\137\164\x69\x6d\145");
        $wy = time();
        if (!($wy - $gm > 604800 || $lV)) {
            goto GW;
        }
        return $this->moOAuthLicenseFetch($Mk);
        GW:
        return new Response();
    }
}
