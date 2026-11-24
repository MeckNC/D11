<?php


namespace Drupal\miniorange_oauth_client\Helper;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Entity\RoleMapping;
class MORoleMapping extends UserMappingHelper
{
    private $account;
    private ClientConfig $app_config;
    private $resource_owner;
    public function __construct($t4, ClientConfig $aK, $yi)
    {
        $this->account = $t4;
        $this->app_config = $aK;
        $this->resource_owner = $yi;
        $this->initiateRoleMapping();
    }
    private function initiateRoleMapping()
    {
        $o3 = $this->app_config->getRoleMapping();
        $QO = $o3->getRoleAttribute();
        if (empty($QO)) {
            goto cQ;
        }
        $nd = $this->getNestedAttribute($this->resource_owner, $QO);
        if (is_null($this->account)) {
            goto eN;
        }
        $this->performRoleMapping($nd);
        eN:
        cQ:
    }
    private function performRoleMapping($nd)
    {
        $o3 = $this->app_config->getRoleMapping();
        $B8 = $o3->getRoleAttribute();
        $Bo = $o3->isEnableRoleMapping();
        $Au = $o3->isDisableRoleUpdate();
        $Pz = $o3->getCustomRoles();
        $Pz = !empty($Pz) ? $Pz : array();
        $W7 = array();
        $EK = array();
        foreach ($Pz as $T1) {
            if (!($T1["\x75\163\x65\x72\137\x73\x70\137\162\157\x6c\x65\x5f\156\x61\155\x65"] != '' && $T1["\x75\x73\145\x72\137\151\144\x70\x5f\162\157\x6c\x65\x5f\x6e\141\x6d\x65"] != '')) {
                goto GP;
            }
            array_push($W7, $T1["\165\x73\145\162\x5f\x73\x70\x5f\x72\157\x6c\x65\137\x6e\141\x6d\x65"]);
            array_push($EK, $T1["\x75\x73\145\162\137\151\144\160\x5f\x72\x6f\154\x65\x5f\x6e\141\x6d\x65"]);
            GP:
            Mx:
        }
        Uk:
        $oZ = $this->mapAttributeFields($W7, $EK, "\162\157\x6c\145");
        $uG = array();
        if (!is_array($nd) && !empty($nd)) {
            goto uU;
        }
        $uG = is_array($nd) ? $nd : [];
        goto cH;
        uU:
        $nd = str_replace(["\133", "\135"], '', $nd);
        $nd = explode("\x2c", $nd);
        foreach ($nd as $T1 => $xj) {
            $uG[] = str_replace("\42", '', trim($xj));
            kk:
        }
        Br:
        cH:
        if (!($Bo && !is_null($B8) && !empty($B8))) {
            goto uO;
        }
        $PL = $this->account->getRoles();
        if ($Au) {
            goto Sz;
        }
        foreach ($PL as $T1 => $xj) {
            if (in_array($xj, array_keys($oZ))) {
                goto JA;
            }
            if (!($xj != $o3->getDefaultRole())) {
                goto uz;
            }
            $this->account->removeRole($xj);
            $this->account->save();
            uz:
            JA:
            hw:
        }
        Xb:
        Sz:
        foreach ($oZ as $T1 => $xj) {
            $SD = FALSE;
            $Fh = explode("\x3b", $xj);
            foreach ($Fh as $jN => $oJ) {
                if (strpos($oJ, "\x26") !== false) {
                    goto SP;
                }
                if (!in_array($oJ, $uG)) {
                    goto xi;
                }
                $SD = TRUE;
                goto iy;
                xi:
                goto vp;
                SP:
                $be = true;
                $q3 = explode("\x26", $oJ);
                foreach ($q3 as $nP => $q8) {
                    if (in_array($q8, $uG)) {
                        goto zG;
                    }
                    $be = false;
                    goto dW;
                    zG:
                    fR:
                }
                dW:
                $SD = $be ? TRUE : FALSE;
                if (!$SD) {
                    goto Ss;
                }
                goto iy;
                Ss:
                vp:
                Ur:
            }
            iy:
            if ($SD && $T1 != "\141\165\164\150\x65\156\x74\151\x63\x61\x74\x65\x64") {
                goto JW;
            }
            $this->account->removeRole($T1);
            $this->account->save();
            goto XC;
            JW:
            $this->account->addRole($T1);
            $this->account->save();
            XC:
            sT:
        }
        Ui:
        uO:
    }
}
