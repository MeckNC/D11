<?php


namespace Drupal\miniorange_oauth_client\Helper;

use Drupal\miniorange_oauth_client\Entity\AttributeMapping;
use Drupal\miniorange_oauth_client\Entity\ClientConfig;
class MOAttributeMapping extends UserMappingHelper
{
    private $account;
    private ClientConfig $app_config;
    private $resource_owner;
    public function __construct($t4, ClientConfig $aK, $yi)
    {
        $this->account = $t4;
        $this->app_config = $aK;
        $this->resource_owner = $yi;
        $this->initiateAttributeMapping();
    }
    private function initiateAttributeMapping()
    {
        $Mv = $this->app_config->getAttributeMapping();
        $Mv = !empty($Mv && $Mv->getCustomAttributes()) ? $Mv->getCustomAttributes() : array();
        $yz = array();
        $BV = array();
        foreach ($Mv as $T1) {
            if (!($T1["\x6d\x61\x63\150\151\156\x65\x5f\156\141\155\x65"] != '' && $T1["\x61\x74\x74\x72\x69\x62\165\x74\x65\137\x6e\141\x6d\x65"] != '')) {
                goto rM;
            }
            array_push($BV, $T1["\x6d\141\x63\150\x69\x6e\145\x5f\156\141\x6d\x65"]);
            array_push($yz, $T1["\x61\164\164\x72\x69\142\x75\x74\x65\x5f\156\x61\x6d\145"]);
            rM:
            bb:
        }
        fi:
        $jP = $this->mapAttributeFields($yz, $BV);
        $vp = array();
        if (!(isset($jP) && !empty($jP))) {
            goto k0;
        }
        foreach ($jP as $jN => $oJ) {
            if (!isset($this->resource_owner[$jN])) {
                goto RG;
            }
            $vp[$oJ] = $this->resource_owner[$jN];
            RG:
            v1:
        }
        Wl:
        foreach ($vp as $T1 => $xj) {
            $this->account->{$T1} = $xj;
            $this->account->save();
            xE:
        }
        OE:
        k0:
    }
}
