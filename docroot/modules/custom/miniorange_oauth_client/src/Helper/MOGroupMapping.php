<?php


namespace Drupal\miniorange_oauth_client\Helper;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Entity\GroupMapping;
class MOGroupMapping extends UserMappingHelper
{
    private $account;
    private ClientConfig $app_config;
    private $resource_owner;
    public function __construct($t4, ClientConfig $aK, $yi)
    {
        $this->account = $t4;
        $this->app_config = $aK;
        $this->resource_owner = $yi;
        $this->initiateGroupMapping();
    }
    private function initiateGroupMapping()
    {
        $T8 = $this->app_config->getGroupMapping();
        $RD = $T8->isEnableGroupMapping();
        $LF = $T8->isKeepExistingGroups();
        $Fv = $T8->getGroupAttribute();
        $oh = !empty($T8->getGroupMap()) ? $T8->getGroupMap() : [];
        $SE = '';
        if (empty($Fv)) {
            goto NO;
        }
        $SE = $this->getNestedAttribute($this->resource_owner, $Fv);
        NO:
        $DU = [];
        if (!is_array($SE) && !empty($SE)) {
            goto iN;
        }
        $DU = is_array($SE) ? $SE : [];
        goto K8;
        iN:
        $SE = str_replace(["\133", "\135"], '', $SE);
        $SE = explode("\54", $SE);
        foreach ($SE as $T1 => $xj) {
            $DU[] = str_replace("\x22", '', trim($xj));
            aw:
        }
        V_:
        K8:
        $YA = [];
        $gf = [];
        foreach ($oh as $T1) {
            if (empty(trim($T1["\x6f\141\165\x74\x68\137\163\145\x72\166\x65\162\137\x61\x74\164\x72\163"]))) {
                goto Ks;
            }
            array_push($YA, $T1["\x67\x72\x6f\x75\x70\137\x6e\x61\155\145"]);
            array_push($gf, $T1["\157\141\x75\164\x68\x5f\163\x65\162\166\x65\x72\137\141\164\x74\162\163"]);
            Ks:
            xe:
        }
        so:
        $T8 = $this->mapAttributeFields($YA, $gf, "\162\x6f\154\x65");
        if (!($RD && is_array($DU) && !empty($T8) && $this->account)) {
            goto A4;
        }
        foreach ($T8 as $T1 => $xj) {
            $uY = false;
            $ck = \Drupal::entityTypeManager()->getStorage("\147\162\x6f\x75\x70");
            $fR = $ck->load($T1);
            if (!$fR) {
                goto wO;
            }
            if (!$fR->getMember($this->account)) {
                goto nS;
            }
            $uY = true;
            nS:
            $kZ = explode("\73", $xj);
            if (!empty(array_intersect($DU, $kZ))) {
                goto f5;
            }
            if (!($uY && !$LF)) {
                goto yY;
            }
            $fR->removeMember($this->account);
            yY:
            goto pI;
            f5:
            if ($uY) {
                goto Lp;
            }
            $fR->addMember($this->account);
            Lp:
            pI:
            wO:
            qv:
        }
        KI:
        A4:
    }
}
