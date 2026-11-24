<?php


namespace Drupal\miniorange_oauth_client\Helper;

class UserMappingHelper
{
    private function extractLeafNodes($P0) : array
    {
        $K8 = array();
        foreach ($P0 as $T1 => $xj) {
            if (is_array($xj)) {
                goto Pz;
            }
            $K8[] = $xj;
            goto s2;
            Pz:
            $K8 = array_merge($K8, $this->extractLeafNodes($xj));
            s2:
            dn:
        }
        NH:
        return $K8;
    }
    protected function getNestedAttribute($EY, $T1) : mixed
    {
        if (isset($T1)) {
            goto X6;
        }
        return '';
        X6:
        $mv = explode("\x3e", $T1);
        $EZ = $mv[0];
        if (sizeof($mv) > 1) {
            goto FW;
        }
        if (isset($EY[$EZ]) && !is_array($EY[$EZ])) {
            goto K4;
        }
        if (!isset($EY[$EZ])) {
            goto zn;
        }
        return $this->extractLeafNodes($EY[$EZ]);
        zn:
        goto cX;
        K4:
        return $EY[$EZ];
        cX:
        goto UO;
        FW:
        if (!isset($EY[$EZ])) {
            goto Ap;
        }
        return $this->getNestedAttribute($EY[$EZ], str_replace($EZ . "\76", '', $T1));
        Ap:
        UO:
        return '';
    }
    protected function mapAttributeFields($yz, $BV, $uk = "\x61\x74\x74\x72") : array
    {
        $Qw = array();
        foreach ($yz as $T1 => $xj) {
            if (!(!empty($xj) && !empty($BV[$T1]))) {
                goto uT;
            }
            if (array_key_exists($xj, $Qw) && $uk == "\x72\x6f\x6c\145") {
                goto Sv;
            }
            $Qw[trim($xj, "\40")] = $BV[$T1];
            goto gS;
            Sv:
            if ($Qw[$xj][-1] != "\x3b") {
                goto z0;
            }
            $Qw[trim($xj, "\x20")] = $Qw[$xj] . $BV[$T1];
            goto Tz;
            z0:
            $Qw[trim($xj, "\x20")] = $Qw[$xj] . "\x3b" . $BV[$T1];
            Tz:
            gS:
            uT:
            uA:
        }
        gG:
        return $Qw;
    }
}
