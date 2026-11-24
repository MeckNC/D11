<?php


namespace Drupal\miniorange_oauth_client\GrantTypes\Utils;

use Drupal\miniorange_oauth_client\Utilities;
class JWSVerify
{
    public $algo;
    protected $state;
    public function __construct($L0, $ha = '', $hV = '')
    {
        $this->state = $hV;
        if (!empty($ha)) {
            goto zb;
        }
        return;
        zb:
        $ha = explode("\123", $ha);
        if (!(!is_array($ha) || 2 !== count($ha))) {
            goto xt;
        }
        \Drupal::logger("\x6d\x69\156\x69\x6f\162\x61\x6e\147\x65\x5f\x6f\x61\165\164\x68\137\143\x6c\151\x65\x6e\x74")->error("\124\x68\x65\x20\x53\x69\x67\x6e\141\x74\x75\162\145\x20\x73\145\x65\x6d\x73\40\164\157\x20\x62\145\40\x69\156\166\141\x6c\151\x64\x20\157\x72\x20\x75\156\163\x75\x70\160\157\x72\164\x65\x64\56");
        if ($L0) {
            goto Zt;
        }
        Utilities::anonymousRedirect('', '', "\x53\157\x6d\145\164\150\x69\x6e\x67\40\167\x65\156\x74\x20\167\162\157\156\147\x2c\x20\x50\x6c\x65\x61\163\x65\40\x63\x6f\156\164\x61\143\164\x20\164\150\x65\x20\x73\151\x74\x65\x20\141\144\x6d\x69\x6e\x69\163\164\162\141\x74\157\162\x2e", $hV);
        goto Vv;
        Zt:
        Utilities::show_error_message_testconfig("\124\150\145\40\x53\x69\x67\x6e\141\x74\x75\x72\x65\40\x73\x65\145\155\x73\x20\164\157\40\142\145\40\x69\156\x76\x61\x6c\x69\144\40\157\162\x20\x75\156\x73\165\x70\x70\x6f\162\164\x65\x64\56");
        Vv:
        xt:
        if ("\x48" === $ha[0]) {
            goto se;
        }
        if ("\x52" === $ha[0]) {
            goto r7;
        }
        \Drupal::logger("\155\x69\156\151\x6f\162\141\156\147\145\137\x6f\141\165\x74\x68\x5f\x63\154\x69\x65\x6e\x74")->error("\124\x68\145\40\163\x69\147\x6e\x61\x74\165\162\x65\40\141\x6c\147\x6f\x72\151\x74\150\155\x20\163\145\145\x6d\163\x20\164\157\x20\x62\145\40\x75\156\x73\x75\x70\160\x6f\162\x74\x65\x64\40\x6f\162\40\x69\156\x76\x61\x6c\x69\144\x2e");
        if ($L0) {
            goto yZ;
        }
        Utilities::anonymousRedirect('', '', "\123\157\155\145\164\150\151\156\147\40\167\145\156\164\x20\x77\162\x6f\x6e\x67\x2c\x20\120\154\x65\141\x73\x65\x20\143\157\156\x74\141\143\164\x20\164\x68\x65\40\163\151\164\x65\40\141\144\x6d\x69\156\151\163\164\x72\x61\164\157\x72\x2e", $hV);
        goto pq;
        yZ:
        Utilities::show_error_message_testconfig("\x54\x68\x65\x20\x73\151\x67\x6e\x61\x74\x75\x72\x65\x20\x61\154\x67\157\162\151\x74\150\155\40\x73\x65\145\155\x73\x20\x74\x6f\40\x62\x65\x20\165\156\163\165\160\x70\157\162\x74\x65\x64\x20\157\x72\x20\x69\x6e\x76\141\x6c\x69\x64\56");
        pq:
        goto ca;
        se:
        $this->algo["\141\154\147"] = "\x48\x53\x41";
        goto ca;
        r7:
        $this->algo["\x61\x6c\147"] = "\x52\123\101";
        ca:
        $this->algo["\163\150\x61"] = $ha[1];
    }
    private function validate_hmac($jO = '', $tj = '', $y2 = '')
    {
        if (!(empty($jO) || empty($y2))) {
            goto rL;
        }
        return false;
        rL:
        $Oo = $this->algo["\x73\x68\141"];
        $Oo = "\163\150\x61" . $Oo;
        $IS = hash_hmac($Oo, $jO, $tj, true);
        return hash_equals($IS, $y2);
    }
    private function validate_rsa($jO = '', $ek = '', $y2 = '')
    {
        if (!(empty($jO) || empty($y2))) {
            goto O3;
        }
        return false;
        O3:
        $Oo = $this->algo["\163\x68\141"];
        $jW = '';
        $zv = explode("\55\x2d\x2d\x2d\x2d", $ek);
        if (preg_match("\x2f\134\x72\x5c\x6e\x7c\x5c\x72\174\x5c\x6e\57", $zv[2])) {
            goto r_;
        }
        $cO = "\55\55\55\55\55" . $zv[1] . "\x2d\55\55\55\55\xa";
        $Op = 0;
        VC:
        if (!($yh = substr($zv[2], $Op, 64))) {
            goto lU;
        }
        $cO .= $yh . "\xa";
        $Op += 64;
        goto VC;
        lU:
        $cO .= "\55\x2d\x2d\55\55" . $zv[3] . "\55\x2d\x2d\55\x2d\12";
        $jW = $cO;
        goto ar;
        r_:
        $jW = $ek;
        ar:
        $lT = false;
        switch ($Oo) {
            case "\x32\65\66":
                $lT = openssl_verify($jO, $y2, $jW, OPENSSL_ALGO_SHA256);
                goto Mg;
            case "\x33\x38\x34":
                $lT = openssl_verify($jO, $y2, $jW, OPENSSL_ALGO_SHA384);
                goto Mg;
            case "\65\61\x32":
                $lT = openssl_verify($jO, $y2, $jW, OPENSSL_ALGO_SHA512);
                goto Mg;
            default:
                $lT = false;
                goto Mg;
        }
        Yg:
        Mg:
        return $lT;
    }
    public function verify($jO = '', $tj = '', $y2 = '')
    {
        if (!(empty($jO) || empty($y2))) {
            goto Jc;
        }
        return false;
        Jc:
        $ha = $this->algo["\x61\154\x67"];
        switch ($ha) {
            case "\110\x53\x41":
                return $this->validate_hmac($jO, $tj, $y2);
            case "\x52\x53\x41":
                return @$this->validate_rsa($jO, $tj, $y2);
            default:
                return false;
        }
        pM:
        Fy:
    }
}
