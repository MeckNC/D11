<?php


namespace Drupal\oauth_server_sso;

class MoLogger
{
    public static function addLog($ba = '', $mF = '', $nW = '', $iJ = '', $LC = '') : void
    {
        $sQ = \Drupal::config("\157\141\x75\164\x68\x5f\163\x65\162\x76\x65\162\137\x73\x73\x6f\x2e\x73\145\164\x74\x69\x6e\x67\x73")->get("\155\151\156\x69\x6f\x72\141\156\x67\145\x5f\x6f\141\x75\x74\150\137\x65\156\141\142\154\x65\x5f\x6c\157\147\163");
        if (!$sQ) {
            goto ne;
        }
        if (!empty($iJ)) {
            goto sI;
        }
        $Da = '';
        goto Rn;
        sI:
        $Da = "\x49\156\x20\146\165\x6e\x63\x74\x69\157\x6e\40" . $iJ . "\x28\51\40";
        Rn:
        $Hj = "\74\x70\x72\145\76" . print_r($nW, TRUE) . "\x3c\57\160\162\145\x3e";
        $cc = !empty($xg) ? "\105\x72\x72\157\162\x20\124\171\160\x65\72\x20" . $xg . "\74\142\x72\76" : '';
        $bg = strtoupper($LC) . "\40\174\x20" . $ba . "\x20\x2d\40\x3c\x62\x72\76" . $cc . $mF . "\74\x62\162\76" . $Hj . "\74\x62\x72\x3e" . $Da;
        switch ($LC) {
            case "\156\157\x74\x69\x63\x65":
                \Drupal::logger("\x6f\141\165\164\150\x5f\163\x65\162\166\145\162\137\x73\163\157")->notice($bg);
                goto Tx;
            case "\145\162\162\x6f\162":
                \Drupal::logger("\157\141\165\x74\x68\137\163\145\162\166\x65\x72\137\x73\163\x6f")->error($bg);
                goto Tx;
        }
        b6:
        Tx:
        ne:
    }
}
