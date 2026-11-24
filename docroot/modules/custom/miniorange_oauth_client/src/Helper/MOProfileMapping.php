<?php


namespace Drupal\miniorange_oauth_client\Helper;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Entity\ProfileMapping;
use Drupal\profile\Entity\Profile;
use Drupal\profile\Entity\ProfileType;
use Symfony\Component\HttpFoundation\Response;
class MOProfileMapping extends UserMappingHelper
{
    private $account;
    private ClientConfig $app_config;
    private $resource_owner;
    private $module_handler;
    public function __construct($WB, $t4, ClientConfig $aK, $yi)
    {
        $this->module_handler = $WB;
        $this->account = $t4;
        $this->app_config = $aK;
        $this->resource_owner = $yi;
        $this->initiateProfileMapping();
    }
    private function initiateProfileMapping()
    {
        $Vo = $this->app_config->getProfileMapping();
        $Vo = !empty($Vo->getProfileMap()) ? $Vo->getProfileMap() : array();
        $Ro = array();
        $Bm = array();
        if (empty($Vo)) {
            goto SR;
        }
        foreach ($Vo as $T1) {
            if (!($T1["\165\x73\x65\x72\x5f\160\x72\x6f\146\151\x6c\x65\137\146\151\x65\154\144\x5f\156\141\x6d\x65"] != '' && $T1["\165\x73\x65\162\x5f\x70\x72\x6f\146\x69\x6c\145\x5f\151\144\x70\137\x61\x74\x74\162\x69\142\165\164\145\137\156\x61\x6d\145"] != '')) {
                goto oz;
            }
            array_push($Ro, $T1["\x75\x73\145\x72\x5f\160\x72\157\146\151\x6c\x65\x5f\146\x69\x65\x6c\144\x5f\156\141\155\145"]);
            array_push($Bm, $T1["\x75\163\x65\162\x5f\x70\162\x6f\x66\x69\x6c\145\137\x69\x64\x70\x5f\x61\x74\x74\x72\151\x62\x75\164\145\x5f\156\141\155\x65"]);
            oz:
            MP:
        }
        yu:
        $dI = $this->mapAttributeFields($Ro, $Bm, "\162\x6f\x6c\x65");
        $m9 = array();
        if (!(isset($dI) && !empty($dI))) {
            goto Ft;
        }
        $dI = $this->sanitizeSemiColon($dI);
        foreach ($dI as $T1 => $lg) {
            $qN = array();
            foreach ($lg as $xj) {
                if (!array_key_exists($xj, $this->resource_owner)) {
                    goto pH;
                }
                array_push($qN, $this->resource_owner[$xj]);
                pH:
                q1:
            }
            a0:
            $m9[$T1] = $qN;
            uC:
        }
        O_:
        $this->createProfile($m9);
        Ft:
        SR:
    }
    private function createProfile($DV)
    {
        if ($this->module_handler->moduleExists("\x70\x72\x6f\146\151\154\145")) {
            goto NF;
        }
        return new Response();
        NF:
        $Vo = $this->app_config->getProfileMapping();
        $oT = $Vo->isEnableProfileMapping();
        if ($oT) {
            goto bU;
        }
        return new Response();
        bU:
        $Ff = $Vo->getProfileEntityType();
        $Nq = isset($this->account->toArray()[$Ff . "\x5f\160\162\x6f\x66\151\x6c\x65\163"][0]) ? $this->account->toArray()[$Ff . "\137\160\162\157\146\x69\x6c\x65\163"][0]["\164\141\162\x67\x65\x74\137\151\x64"] : NULL;
        $lJ = ProfileType::load($Ff);
        $Os = $lJ->toArray()["\x72\157\154\145\x73"];
        $lr = $this->account->getRoles();
        if (!(!empty(array_intersect($Os, $lr)) || empty($Os))) {
            goto Tx;
        }
        if (!is_null($Nq)) {
            goto vr;
        }
        try {
            $aF = Profile::create(["\x74\171\160\x65" => $Ff, "\165\151\144" => $this->account->id(), "\x66\x69\x65\x6c\144\137\x61\x67\162\145\145\137\x74\145\162\155\x73" => 1]);
            $aF->save();
            $Nq = $aF->toArray()["\160\162\157\146\x69\x6c\145\137\x69\144"][0]["\x76\x61\154\165\x65"];
        } catch (EntityStorageException $aV) {
            \Drupal::logger("\x6d\151\156\151\x6f\x72\141\x6e\x67\145\x5f\157\x61\x75\x74\x68\x5f\x63\154\x69\x65\156\x74")->notice("\105\156\x74\x69\x74\x79\x53\164\157\162\141\147\145\105\170\143\145\x70\164\151\157\156\72\x20\105\162\x72\157\x72\x20\167\x68\x69\x6c\x65\40\143\162\145\141\x74\151\156\147\40\141\156\x64\x20\x73\x61\166\x69\x6e\x67\40\x74\150\145\x20\160\x72\x6f\146\x69\154\145\40\164\x79\160\145\56");
        }
        vr:
        if (empty($DV)) {
            goto om;
        }
        foreach ($DV as $T1 => $xj) {
            $aF = Profile::load($Nq);
            $aF->set($T1, $xj);
            Xx:
        }
        BD:
        $aF->save();
        om:
        Tx:
    }
    private function sanitizeSemiColon($nO)
    {
        $f1 = array();
        foreach ($nO as $T1 => $lg) {
            $lg = explode("\x3b", $lg);
            $f1[$T1] = $lg;
            qp:
        }
        cc:
        return $f1;
    }
}
