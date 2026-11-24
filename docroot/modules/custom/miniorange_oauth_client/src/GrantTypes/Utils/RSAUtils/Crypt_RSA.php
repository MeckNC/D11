<?php


namespace Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils;

use Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Math\Math_BigInteger;
use Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Crypt_Hash;
if (!function_exists("\x63\x72\171\160\164\x5f\x72\x61\x6e\x64\x6f\x6d\x5f\163\x74\x72\151\x6e\x67")) {
    include_once "\x52\x61\156\x64\157\x6d\x2e\160\x68\160";
}
if (class_exists("\x43\x72\171\x70\164\137\x48\x61\x73\x68")) {
    goto f2;
}
include_once "\103\x72\x79\160\164\137\110\141\x73\x68\x2e\x70\x68\x70";
f2:
define("\x43\122\131\x50\x54\x5f\122\x53\x41\137\105\116\x43\122\131\120\124\x49\x4f\x4e\x5f\x4f\101\105\120", 1);
define("\x43\122\131\120\124\x5f\x52\123\101\x5f\x45\116\103\122\x59\x50\x54\x49\x4f\116\137\x50\113\x43\x53\x31", 2);
define("\103\122\131\x50\124\137\122\123\101\x5f\105\x4e\x43\x52\x59\x50\x54\x49\117\x4e\x5f\116\117\x4e\x45", 3);
define("\103\x52\131\x50\x54\x5f\x52\123\x41\137\x53\111\107\x4e\x41\124\125\122\105\137\x50\x53\123", 1);
define("\103\122\x59\x50\x54\x5f\122\123\x41\137\x53\111\x47\x4e\x41\124\x55\122\105\137\120\113\103\x53\61", 2);
define("\x43\122\x59\x50\124\137\x52\123\x41\137\x41\x53\116\x31\x5f\x49\x4e\124\105\107\105\x52", 2);
define("\103\x52\131\x50\x54\x5f\122\123\x41\x5f\101\123\x4e\x31\x5f\x42\x49\124\123\x54\122\111\116\107", 3);
define("\103\122\x59\120\x54\137\122\x53\x41\x5f\101\123\116\x31\x5f\x4f\103\x54\x45\124\123\124\x52\111\116\x47", 4);
define("\103\122\x59\x50\124\137\x52\123\x41\x5f\x41\x53\x4e\x31\137\117\102\x4a\105\103\124", 6);
define("\103\122\x59\x50\124\137\122\x53\x41\137\101\123\x4e\x31\137\123\105\x51\x55\105\x4e\103\x45", 48);
define("\103\122\131\120\x54\137\x52\123\101\137\x4d\117\104\x45\x5f\111\x4e\124\105\x52\116\101\114", 1);
define("\x43\122\x59\120\x54\x5f\122\x53\101\137\x4d\117\x44\105\x5f\117\120\105\x4e\x53\x53\x4c", 2);
define("\x43\x52\x59\x50\x54\137\122\123\101\137\x4f\120\105\116\123\x53\114\137\103\117\116\106\111\107", dirname(__FILE__) . "\57\56\56\57\x6f\160\145\x6e\x73\x73\154\x2e\143\x6e\146");
define("\103\x52\131\120\124\137\x52\123\x41\137\120\122\x49\126\101\x54\x45\137\106\117\x52\x4d\x41\124\x5f\120\113\x43\123\61", 0);
define("\x43\x52\131\x50\x54\137\122\123\101\x5f\120\122\111\x56\x41\x54\x45\x5f\x46\117\122\115\x41\124\x5f\120\125\124\x54\x59", 1);
define("\x43\x52\131\120\124\137\x52\123\101\x5f\x50\122\x49\x56\x41\124\105\137\106\117\122\x4d\x41\x54\137\130\x4d\x4c", 2);
define("\103\122\x59\120\x54\x5f\x52\123\x41\x5f\120\x52\111\126\101\x54\105\137\x46\x4f\122\115\101\x54\137\120\113\103\123\x38", 8);
define("\x43\x52\x59\120\124\137\x52\123\101\137\120\125\x42\x4c\x49\103\x5f\106\117\122\115\x41\x54\x5f\x52\101\x57", 3);
define("\x43\x52\131\x50\x54\x5f\x52\123\x41\137\120\x55\102\x4c\111\103\x5f\x46\x4f\122\115\101\124\x5f\x50\x4b\103\x53\x31", 4);
define("\103\122\131\x50\x54\137\122\123\x41\x5f\120\125\x42\114\111\103\x5f\x46\x4f\122\x4d\x41\x54\137\120\113\x43\123\61\137\122\101\127", 4);
define("\103\122\x59\x50\124\137\x52\x53\101\x5f\x50\125\x42\114\111\x43\x5f\x46\x4f\x52\x4d\101\124\x5f\130\x4d\114", 5);
define("\x43\122\x59\x50\124\x5f\x52\x53\101\137\x50\x55\102\114\111\x43\x5f\x46\x4f\x52\x4d\101\124\x5f\x4f\120\105\x4e\123\x53\110", 6);
define("\x43\122\131\120\x54\137\122\123\101\x5f\x50\125\x42\x4c\111\x43\137\x46\x4f\122\115\101\124\x5f\120\113\103\x53\x38", 7);
class Crypt_RSA
{
    var $zero;
    var $one;
    var $privateKeyFormat = CRYPT_RSA_PRIVATE_FORMAT_PKCS1;
    var $publicKeyFormat = CRYPT_RSA_PUBLIC_FORMAT_PKCS8;
    var $modulus;
    var $k;
    var $exponent;
    var $primes;
    var $exponents;
    var $coefficients;
    var $hashName;
    var $hash;
    var $hLen;
    var $sLen;
    var $mgfHash;
    var $mgfHLen;
    var $encryptionMode = CRYPT_RSA_ENCRYPTION_OAEP;
    var $signatureMode = CRYPT_RSA_SIGNATURE_PSS;
    var $publicExponent = false;
    var $password = false;
    var $components = array();
    var $current;
    var $configFile;
    var $comment = "\160\x68\160\163\x65\x63\154\x69\x62\x2d\x67\145\156\145\162\141\x74\145\x64\55\x6b\x65\171";
    function __construct()
    {
        if (class_exists("\115\141\164\150\x5f\x42\x69\147\111\156\x74\x65\147\145\162")) {
            goto vU;
        }
        include_once __DIR__ . "\57\x4d\x61\x74\150\x2f\115\141\x74\150\137\102\151\147\x49\x6e\x74\x65\x67\145\x72\56\160\x68\x70";
        vU:
        $this->configFile = CRYPT_RSA_OPENSSL_CONFIG;
        if (defined("\x43\122\x59\x50\124\x5f\122\x53\x41\137\115\x4f\104\105")) {
            goto gx;
        }
        switch (true) {
            case defined("\115\x41\x54\110\137\102\x49\x47\x49\x4e\124\x45\107\x45\x52\137\x4f\x50\x45\x4e\123\x53\114\137\104\x49\x53\101\102\114\x45"):
                define("\103\122\131\x50\x54\x5f\122\123\x41\x5f\115\x4f\x44\105", CRYPT_RSA_MODE_INTERNAL);
                goto fH;
            case !function_exists("\157\x70\145\x6e\163\163\x6c\x5f\x70\153\145\x79\137\147\145\x74\137\x64\x65\x74\141\151\x6c\163"):
                define("\x43\x52\x59\120\x54\137\122\x53\101\x5f\x4d\117\x44\105", CRYPT_RSA_MODE_INTERNAL);
                goto fH;
            case extension_loaded("\x6f\160\145\x6e\x73\x73\x6c") && version_compare(PHP_VERSION, "\x34\56\62\56\60", "\76\75") && file_exists($this->configFile):
                ob_start();
                @phpinfo();
                $Ar = ob_get_contents();
                ob_end_clean();
                preg_match_all("\x23\x4f\x70\145\x6e\x53\123\x4c\x20\x28\x48\145\x61\144\145\162\x7c\x4c\x69\x62\162\x61\x72\171\51\40\x56\145\162\x73\151\x6f\x6e\50\x2e\x2a\51\x23\151\155", $Ar, $ib);
                $TR = array();
                if (empty($ib[1])) {
                    goto hM;
                }
                $YK = 0;
                nC:
                if (!($YK < count($ib[1]))) {
                    goto ZE;
                }
                $C9 = trim(str_replace("\75\x3e", '', strip_tags($ib[2][$YK])));
                if (!preg_match("\57\x28\134\144\53\134\x2e\x5c\x64\x2b\134\56\134\x64\53\51\x2f\151", $C9, $ex)) {
                    goto HX;
                }
                $TR[$ib[1][$YK]] = $ex[0];
                goto W1;
                HX:
                $TR[$ib[1][$YK]] = $C9;
                W1:
                Qr:
                $YK++;
                goto nC;
                ZE:
                hM:
                switch (true) {
                    case !isset($TR["\x48\145\x61\144\145\x72"]):
                    case !isset($TR["\114\x69\x62\x72\x61\162\x79"]):
                    case $TR["\x48\x65\x61\x64\x65\x72"] == $TR["\x4c\151\x62\162\x61\162\x79"]:
                    case version_compare($TR["\110\x65\141\144\x65\x72"], "\61\x2e\60\x2e\x30") >= 0 && version_compare($TR["\x4c\x69\x62\162\x61\x72\171"], "\x31\x2e\60\56\60") >= 0:
                        define("\x43\122\131\120\x54\137\x52\123\x41\137\115\x4f\104\x45", CRYPT_RSA_MODE_OPENSSL);
                        goto RX;
                    default:
                        define("\x43\122\x59\120\124\137\122\x53\101\x5f\x4d\117\x44\x45", CRYPT_RSA_MODE_INTERNAL);
                        define("\115\x41\124\x48\x5f\x42\111\x47\x49\116\x54\105\x47\105\x52\137\117\120\105\x4e\123\x53\x4c\x5f\x44\111\123\101\102\114\105", true);
                }
                VT:
                RX:
                goto fH;
            default:
                define("\103\122\131\x50\124\x5f\x52\123\x41\137\115\117\x44\105", CRYPT_RSA_MODE_INTERNAL);
        }
        yI:
        fH:
        gx:
        $this->zero = new Math_BigInteger();
        $this->one = new Math_BigInteger(1);
        $this->hash = new Crypt_Hash("\x73\150\x61\x31");
        $this->hLen = $this->hash->getLength();
        $this->hashName = "\163\150\x61\x31";
        $this->mgfHash = new Crypt_Hash("\163\x68\x61\61");
        $this->mgfHLen = $this->mgfHash->getLength();
    }
    function Crypt_RSA()
    {
        $this->__construct();
    }
    function createKey($bm = 1024, $o4 = false, $PX = array())
    {
        if (defined("\103\x52\x59\120\124\x5f\x52\123\x41\x5f\x45\x58\x50\x4f\x4e\x45\116\124")) {
            goto hD;
        }
        define("\103\122\131\120\x54\137\x52\x53\x41\137\x45\x58\120\117\x4e\x45\116\x54", "\x36\x35\x35\63\67");
        hD:
        if (defined("\x43\122\131\120\x54\137\122\x53\x41\137\123\x4d\x41\x4c\x4c\105\x53\x54\x5f\x50\122\111\115\105")) {
            goto tD;
        }
        define("\x43\x52\x59\120\124\x5f\122\x53\101\x5f\x53\115\x41\114\x4c\x45\123\124\x5f\x50\122\111\115\x45", 4096);
        tD:
        if (!(CRYPT_RSA_MODE == CRYPT_RSA_MODE_OPENSSL && $bm >= 384 && CRYPT_RSA_EXPONENT == 65537)) {
            goto vh;
        }
        $jL = array();
        if (!isset($this->configFile)) {
            goto rA;
        }
        $jL["\x63\157\156\x66\x69\x67"] = $this->configFile;
        rA:
        $bV = openssl_pkey_new(array("\160\x72\151\x76\141\x74\x65\x5f\153\x65\x79\137\142\151\164\163" => $bm) + $jL);
        openssl_pkey_export($bV, $fx, null, $jL);
        $qH = openssl_pkey_get_details($bV);
        $qH = $qH["\x6b\145\x79"];
        $fx = call_user_func_array(array($this, "\x5f\x63\157\x6e\x76\145\x72\164\x50\x72\x69\166\x61\164\145\x4b\145\171"), array_values($this->_parseKey($fx, CRYPT_RSA_PRIVATE_FORMAT_PKCS1)));
        $qH = call_user_func_array(array($this, "\x5f\143\x6f\156\x76\145\x72\x74\120\165\142\154\151\x63\113\145\x79"), array_values($this->_parseKey($qH, CRYPT_RSA_PUBLIC_FORMAT_PKCS1)));
        Fx:
        if (!(openssl_error_string() !== false)) {
            goto YN;
        }
        goto Fx;
        YN:
        return array("\x70\162\151\166\x61\164\x65\153\145\171" => $fx, "\x70\x75\x62\x6c\151\x63\153\145\x79" => $qH, "\x70\141\x72\164\151\x61\x6c\153\145\171" => false);
        vh:
        static $aV;
        if (isset($aV)) {
            goto RK;
        }
        $aV = new Math_BigInteger(CRYPT_RSA_EXPONENT);
        RK:
        extract($this->_generateMinMax($bm));
        $Vx = $cq;
        $o_ = $bm >> 1;
        if ($o_ > CRYPT_RSA_SMALLEST_PRIME) {
            goto JT;
        }
        $Uy = 2;
        goto r1;
        JT:
        $Uy = floor($bm / CRYPT_RSA_SMALLEST_PRIME);
        $o_ = CRYPT_RSA_SMALLEST_PRIME;
        r1:
        extract($this->_generateMinMax($o_ + $bm % $o_));
        $gv = $fw;
        extract($this->_generateMinMax($o_));
        $XM = new Math_BigInteger();
        $rL = $this->one->copy();
        if (!empty($PX)) {
            goto y2;
        }
        $sb = $vh = $wH = array();
        $vc = array("\x74\157\x70" => $this->one->copy(), "\x62\x6f\164\164\157\155" => false);
        goto Ck;
        y2:
        extract(unserialize($PX));
        Ck:
        $Sf = time();
        $UX = count($wH) + 1;
        HH:
        $YK = $UX;
        Ew:
        if (!($YK <= $Uy)) {
            goto dZ;
        }
        if (!($o4 !== false)) {
            goto ws;
        }
        $o4 -= time() - $Sf;
        $Sf = time();
        if (!($o4 <= 0)) {
            goto LK;
        }
        return array("\160\x72\151\x76\141\x74\145\x6b\x65\171" => '', "\x70\x75\x62\154\x69\143\153\145\x79" => '', "\x70\141\x72\x74\151\x61\154\x6b\145\171" => serialize(array("\160\162\x69\155\145\163" => $wH, "\143\157\x65\146\x66\151\143\151\x65\156\164\163" => $vh, "\x6c\x63\155" => $vc, "\x65\170\160\157\x6e\145\156\164\x73" => $sb)));
        LK:
        ws:
        if ($YK == $Uy) {
            goto fs;
        }
        $wH[$YK] = $XM->randomPrime($cq, $fw, $o4);
        goto rH;
        fs:
        list($cq, $o_) = $Vx->divide($rL);
        if ($o_->equals($this->zero)) {
            goto xg;
        }
        $cq = $cq->add($this->one);
        xg:
        $wH[$YK] = $XM->randomPrime($cq, $gv, $o4);
        rH:
        if (!($wH[$YK] === false)) {
            goto Eh;
        }
        if (count($wH) > 1) {
            goto aB;
        }
        array_pop($wH);
        $QA = serialize(array("\160\162\151\x6d\145\163" => $wH, "\x63\157\145\x66\146\x69\143\x69\x65\x6e\164\163" => $vh, "\x6c\x63\155" => $vc, "\145\x78\160\157\156\145\156\164\163" => $sb));
        goto hC;
        aB:
        $QA = '';
        hC:
        return array("\x70\162\x69\x76\x61\x74\x65\x6b\145\x79" => '', "\160\165\x62\154\x69\143\153\145\x79" => '', "\160\x61\162\164\x69\141\154\153\x65\171" => $QA);
        Eh:
        if (!($YK > 2)) {
            goto D1;
        }
        $vh[$YK] = $rL->modInverse($wH[$YK]);
        D1:
        $rL = $rL->multiply($wH[$YK]);
        $o_ = $wH[$YK]->subtract($this->one);
        $vc["\x74\157\160"] = $vc["\x74\157\160"]->multiply($o_);
        $vc["\x62\x6f\164\x74\157\155"] = $vc["\142\157\x74\x74\x6f\155"] === false ? $o_ : $vc["\x62\157\x74\164\x6f\155"]->gcd($o_);
        $sb[$YK] = $aV->modInverse($o_);
        S0:
        $YK++;
        goto Ew;
        dZ:
        list($o_) = $vc["\164\157\x70"]->divide($vc["\142\157\164\164\x6f\155"]);
        $KE = $o_->gcd($aV);
        $UX = 1;
        if (!$KE->equals($this->one)) {
            goto HH;
        }
        KH:
        $eT = $aV->modInverse($o_);
        $vh[2] = $wH[2]->modInverse($wH[1]);
        return array("\160\x72\151\166\x61\x74\x65\x6b\145\x79" => $this->_convertPrivateKey($rL, $aV, $eT, $wH, $sb, $vh), "\x70\x75\142\x6c\151\143\153\145\171" => $this->_convertPublicKey($rL, $aV), "\160\141\x72\x74\x69\141\154\x6b\145\x79" => false);
    }
    function _convertPrivateKey($rL, $aV, $eT, $wH, $sb, $vh)
    {
        $G9 = $this->privateKeyFormat != CRYPT_RSA_PRIVATE_FORMAT_XML;
        $Uy = count($wH);
        $Ay = array("\166\145\162\x73\151\157\x6e" => $Uy == 2 ? chr(0) : chr(1), "\155\157\144\165\x6c\x75\163" => $rL->toBytes($G9), "\160\165\x62\154\151\143\x45\x78\x70\157\x6e\145\x6e\164" => $aV->toBytes($G9), "\x70\162\151\x76\141\164\x65\105\x78\160\157\x6e\x65\x6e\x74" => $eT->toBytes($G9), "\x70\162\151\155\145\61" => $wH[1]->toBytes($G9), "\x70\162\x69\x6d\145\62" => $wH[2]->toBytes($G9), "\145\170\160\157\156\145\156\164\61" => $sb[1]->toBytes($G9), "\145\170\x70\157\156\145\x6e\164\62" => $sb[2]->toBytes($G9), "\143\157\145\146\x66\x69\143\x69\x65\x6e\x74" => $vh[2]->toBytes($G9));
        switch ($this->privateKeyFormat) {
            case CRYPT_RSA_PRIVATE_FORMAT_XML:
                if (!($Uy != 2)) {
                    goto sX;
                }
                return false;
                sX:
                return "\x3c\x52\x53\x41\x4b\x65\x79\126\x61\x6c\165\x65\x3e\xd\xa" . "\x20\x20\x3c\x4d\x6f\144\165\x6c\165\163\76" . base64_encode($Ay["\155\157\144\165\x6c\x75\163"]) . "\x3c\57\x4d\x6f\144\165\154\x75\163\76\15\12" . "\x20\x20\74\x45\x78\x70\157\x6e\145\156\x74\x3e" . base64_encode($Ay["\x70\165\x62\154\x69\x63\x45\x78\160\x6f\156\145\x6e\164"]) . "\74\x2f\x45\x78\160\x6f\156\x65\156\x74\x3e\15\12" . "\40\x20\x3c\120\x3e" . base64_encode($Ay["\160\162\x69\x6d\x65\61"]) . "\74\x2f\x50\x3e\xd\xa" . "\40\x20\x3c\121\x3e" . base64_encode($Ay["\160\x72\x69\155\x65\62"]) . "\74\x2f\121\76\xd\12" . "\40\40\74\x44\120\x3e" . base64_encode($Ay["\145\170\x70\157\x6e\x65\156\x74\61"]) . "\74\57\x44\x50\x3e\15\12" . "\x20\40\74\104\121\x3e" . base64_encode($Ay["\145\x78\160\157\x6e\145\x6e\164\x32"]) . "\74\x2f\104\121\76\15\12" . "\x20\40\74\x49\156\166\x65\162\x73\145\x51\x3e" . base64_encode($Ay["\143\157\145\146\146\151\x63\151\x65\x6e\x74"]) . "\74\x2f\111\x6e\x76\x65\x72\x73\145\x51\x3e\15\12" . "\x20\40\74\x44\x3e" . base64_encode($Ay["\x70\x72\x69\x76\x61\164\x65\105\x78\x70\x6f\x6e\145\x6e\164"]) . "\x3c\x2f\104\76\xd\xa" . "\74\57\122\123\x41\x4b\x65\171\126\x61\154\165\x65\x3e";
                goto oy;
            case CRYPT_RSA_PRIVATE_FORMAT_PUTTY:
                if (!($Uy != 2)) {
                    goto Hi;
                }
                return false;
                Hi:
                $T1 = "\x50\x75\124\x54\131\55\x55\x73\x65\162\55\113\145\171\x2d\106\x69\x6c\x65\55\x32\72\40\x73\x73\150\x2d\162\163\141\15\12\105\156\143\x72\x79\x70\164\151\157\156\72\x20";
                $Gg = !empty($this->password) || is_string($this->password) ? "\x61\145\x73\62\x35\x36\55\143\142\143" : "\156\157\156\x65";
                $T1 .= $Gg;
                $T1 .= "\15\xa\x43\x6f\x6d\x6d\145\156\164\x3a\40" . $this->comment . "\15\xa";
                $bD = pack("\116\141\52\116\x61\52\116\x61\52", strlen("\x73\x73\x68\x2d\x72\163\141"), "\163\163\150\x2d\162\x73\x61", strlen($Ay["\160\165\142\x6c\x69\x63\105\170\160\x6f\156\x65\x6e\x74"]), $Ay["\160\x75\x62\x6c\151\x63\x45\x78\160\x6f\x6e\145\x6e\x74"], strlen($Ay["\155\157\x64\x75\x6c\x75\x73"]), $Ay["\x6d\x6f\144\165\154\165\x73"]);
                $FQ = pack("\x4e\x61\52\x4e\x61\52\x4e\x61\x2a\x4e\x61\x2a", strlen("\x73\x73\x68\55\162\x73\141"), "\x73\x73\x68\55\162\163\141", strlen($Gg), $Gg, strlen($this->comment), $this->comment, strlen($bD), $bD);
                $bD = base64_encode($bD);
                $T1 .= "\120\x75\142\x6c\151\143\55\x4c\x69\156\x65\x73\72\x20" . (strlen($bD) + 63 >> 6) . "\15\12";
                $T1 .= chunk_split($bD, 64);
                $k8 = pack("\116\x61\52\x4e\141\52\x4e\x61\x2a\116\x61\x2a", strlen($Ay["\160\162\151\x76\141\x74\x65\x45\x78\x70\x6f\156\x65\156\164"]), $Ay["\x70\162\151\x76\x61\164\x65\x45\x78\x70\157\156\145\x6e\x74"], strlen($Ay["\160\162\151\155\x65\x31"]), $Ay["\160\162\151\155\x65\61"], strlen($Ay["\x70\162\151\155\145\62"]), $Ay["\x70\x72\x69\155\x65\62"], strlen($Ay["\143\x6f\145\146\x66\x69\x63\151\x65\156\x74"]), $Ay["\143\157\145\146\x66\x69\143\151\x65\156\x74"]);
                if (empty($this->password) && !is_string($this->password)) {
                    goto tn;
                }
                $k8 .= crypt_random_string(16 - (strlen($k8) & 15));
                $FQ .= pack("\116\x61\x2a", strlen($k8), $k8);
                if (class_exists("\x43\x72\171\x70\x74\x5f\101\x45\x53")) {
                    goto CL;
                }
                include_once "\x43\162\x79\160\x74\57\101\x45\123\x2e\x70\150\x70";
                CL:
                $VR = 0;
                $tZ = '';
                kU:
                if (!(strlen($tZ) < 32)) {
                    goto nv;
                }
                $o_ = pack("\x4e\141\x2a", $VR++, $this->password);
                $tZ .= pack("\x48\52", sha1($o_));
                goto kU;
                nv:
                $tZ = substr($tZ, 0, 32);
                $PT = new Crypt_AES();
                $PT->setKey($tZ);
                $PT->disablePadding();
                $k8 = $PT->encrypt($k8);
                $Jr = "\160\x75\x74\x74\x79\x2d\x70\x72\151\166\x61\x74\x65\x2d\x6b\145\171\x2d\x66\151\154\145\55\x6d\x61\143\55\153\x65\x79" . $this->password;
                goto AH;
                tn:
                $FQ .= pack("\116\x61\52", strlen($k8), $k8);
                $Jr = "\160\x75\164\164\171\x2d\160\162\x69\x76\x61\x74\x65\x2d\153\x65\x79\55\x66\151\x6c\x65\55\x6d\141\143\x2d\153\145\171";
                AH:
                $k8 = base64_encode($k8);
                $T1 .= "\120\x72\151\166\141\164\x65\x2d\114\151\x6e\x65\x73\x3a\40" . (strlen($k8) + 63 >> 6) . "\xd\xa";
                $T1 .= chunk_split($k8, 64);
                if (class_exists("\103\x72\x79\x70\164\x5f\110\x61\x73\x68")) {
                    goto xN;
                }
                include_once "\103\162\171\160\x74\x5f\110\141\x73\150\x2e\x70\x68\x70";
                xN:
                $VP = new Crypt_Hash("\163\x68\141\x31");
                $VP->setKey(pack("\110\52", sha1($Jr)));
                $T1 .= "\x50\x72\x69\x76\x61\x74\x65\x2d\115\x41\x43\72\40" . bin2hex($VP->hash($FQ)) . "\15\xa";
                return $T1;
            default:
                $hf = array();
                foreach ($Ay as $wC => $xj) {
                    $hf[$wC] = pack("\x43\141\52\141\52", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($xj)), $xj);
                    hg:
                }
                tK:
                $T9 = implode('', $hf);
                if (!($Uy > 2)) {
                    goto vn;
                }
                $g8 = '';
                $YK = 3;
                fr:
                if (!($YK <= $Uy)) {
                    goto a5;
                }
                $hw = pack("\103\x61\52\x61\x2a", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($wH[$YK]->toBytes(true))), $wH[$YK]->toBytes(true));
                $hw .= pack("\103\x61\x2a\141\x2a", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($sb[$YK]->toBytes(true))), $sb[$YK]->toBytes(true));
                $hw .= pack("\103\141\x2a\141\x2a", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($vh[$YK]->toBytes(true))), $vh[$YK]->toBytes(true));
                $g8 .= pack("\103\141\52\141\x2a", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($hw)), $hw);
                pN:
                $YK++;
                goto fr;
                a5:
                $T9 .= pack("\103\141\52\x61\x2a", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($g8)), $g8);
                vn:
                $T9 = pack("\x43\x61\x2a\141\52", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($T9)), $T9);
                if (!($this->privateKeyFormat == CRYPT_RSA_PRIVATE_FORMAT_PKCS8)) {
                    goto CJ;
                }
                $uX = pack("\x48\52", "\x33\60\x30\x64\60\66\x30\71\x32\141\70\66\64\x38\x38\66\146\x37\60\144\x30\x31\x30\x31\x30\61\60\x35\x30\x30");
                $T9 = pack("\103\141\52\x61\x2a\x43\141\52\141\52", CRYPT_RSA_ASN1_INTEGER, "\1\x0", $uX, 4, $this->_encodeLength(strlen($T9)), $T9);
                $T9 = pack("\x43\x61\x2a\x61\x2a", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($T9)), $T9);
                if (!empty($this->password) || is_string($this->password)) {
                    goto vw;
                }
                $T9 = "\55\x2d\55\55\55\x42\x45\107\x49\x4e\40\120\x52\111\x56\101\124\x45\40\x4b\105\x59\55\x2d\55\55\x2d\15\xa" . chunk_split(base64_encode($T9), 64) . "\55\55\x2d\x2d\55\x45\116\104\40\x50\122\x49\x56\101\x54\105\x20\113\105\x59\x2d\x2d\55\x2d\x2d";
                goto GH;
                vw:
                $XX = crypt_random_string(8);
                $bQ = 2048;
                if (class_exists("\x43\162\x79\160\x74\x5f\x44\x45\123")) {
                    goto PT;
                }
                include_once "\x43\162\171\x70\164\x2f\x44\x45\123\x2e\x70\150\160";
                PT:
                $PT = new Crypt_DES();
                $PT->setPassword($this->password, "\160\142\x6b\x64\146\x31", "\155\x64\x35", $XX, $bQ);
                $T9 = $PT->encrypt($T9);
                $gl = pack("\x43\141\52\x61\x2a\x43\x61\52\x4e", CRYPT_RSA_ASN1_OCTETSTRING, $this->_encodeLength(strlen($XX)), $XX, CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(4), $bQ);
                $Yo = "\52\206\110\206\xf7\15\x1\x5\x3";
                $XV = pack("\x43\141\x2a\x61\x2a\x43\x61\x2a\141\52", CRYPT_RSA_ASN1_OBJECT, $this->_encodeLength(strlen($Yo)), $Yo, CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($gl)), $gl);
                $T9 = pack("\103\x61\x2a\141\x2a\x43\x61\x2a\x61\x2a", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($XV)), $XV, CRYPT_RSA_ASN1_OCTETSTRING, $this->_encodeLength(strlen($T9)), $T9);
                $T9 = pack("\103\x61\52\x61\x2a", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($T9)), $T9);
                $T9 = "\x2d\x2d\x2d\x2d\x2d\102\x45\107\111\x4e\40\105\116\103\x52\x59\x50\x54\x45\x44\40\x50\122\x49\126\101\124\105\40\x4b\105\x59\55\x2d\x2d\x2d\55\15\xa" . chunk_split(base64_encode($T9), 64) . "\x2d\55\x2d\x2d\55\105\116\x44\40\105\x4e\x43\x52\x59\120\124\x45\104\40\120\x52\x49\126\x41\x54\x45\40\113\105\x59\55\x2d\55\55\55";
                GH:
                return $T9;
                CJ:
                if (!empty($this->password) || is_string($this->password)) {
                    goto rn;
                }
                $T9 = "\55\55\x2d\x2d\x2d\x42\105\x47\111\116\40\122\123\101\x20\x50\122\111\x56\x41\124\x45\x20\x4b\x45\x59\x2d\55\55\55\x2d\15\xa" . chunk_split(base64_encode($T9), 64) . "\x2d\x2d\x2d\55\55\105\116\104\x20\122\123\101\x20\x50\x52\111\126\x41\x54\105\x20\113\105\x59\55\55\55\55\55";
                goto M4;
                rn:
                $Be = crypt_random_string(8);
                $tZ = pack("\110\52", md5($this->password . $Be));
                $tZ .= substr(pack("\110\52", md5($tZ . $this->password . $Be)), 0, 8);
                if (class_exists("\103\162\x79\x70\164\137\x54\x72\x69\x70\x6c\145\104\x45\x53")) {
                    goto I7;
                }
                include_once "\x43\162\171\160\x74\57\124\x72\x69\160\154\145\104\105\x53\x2e\x70\150\x70";
                I7:
                $En = new Crypt_TripleDES();
                $En->setKey($tZ);
                $En->setIV($Be);
                $Be = strtoupper(bin2hex($Be));
                $T9 = "\55\55\x2d\x2d\x2d\x42\105\107\x49\x4e\40\x52\x53\101\x20\120\122\111\x56\101\x54\105\40\113\105\x59\55\x2d\x2d\x2d\x2d\15\12" . "\120\162\157\x63\55\x54\171\x70\x65\72\x20\64\54\105\116\103\x52\131\x50\x54\x45\104\15\12" . "\104\105\x4b\x2d\111\x6e\146\157\x3a\40\104\105\123\55\x45\x44\105\63\x2d\103\x42\x43\x2c{$Be}\15\12" . "\xd\12" . chunk_split(base64_encode($En->encrypt($T9)), 64) . "\55\x2d\55\55\55\105\116\104\40\122\x53\101\40\x50\x52\111\x56\x41\124\105\40\113\x45\x59\x2d\55\x2d\x2d\x2d";
                M4:
                return $T9;
        }
        xh:
        oy:
    }
    function _convertPublicKey($rL, $aV)
    {
        $G9 = $this->publicKeyFormat != CRYPT_RSA_PUBLIC_FORMAT_XML;
        $x3 = $rL->toBytes($G9);
        $tc = $aV->toBytes($G9);
        switch ($this->publicKeyFormat) {
            case CRYPT_RSA_PUBLIC_FORMAT_RAW:
                return array("\x65" => $aV->copy(), "\156" => $rL->copy());
            case CRYPT_RSA_PUBLIC_FORMAT_XML:
                return "\74\x52\x53\x41\x4b\145\171\126\141\x6c\165\145\76\15\xa" . "\40\40\74\x4d\157\144\165\154\165\x73\x3e" . base64_encode($x3) . "\x3c\57\x4d\x6f\x64\x75\154\165\163\x3e\15\xa" . "\x20\40\74\x45\170\160\157\156\x65\156\x74\x3e" . base64_encode($tc) . "\74\x2f\105\170\160\157\156\145\x6e\x74\76\15\12" . "\74\57\x52\123\x41\x4b\145\171\x56\x61\x6c\x75\145\76";
                goto nG;
            case CRYPT_RSA_PUBLIC_FORMAT_OPENSSH:
                $ry = pack("\116\x61\x2a\x4e\x61\52\116\141\52", strlen("\x73\x73\x68\55\162\163\x61"), "\x73\x73\x68\55\x72\163\141", strlen($tc), $tc, strlen($x3), $x3);
                $ry = "\x73\x73\150\x2d\162\163\x61\x20" . base64_encode($ry) . "\40" . $this->comment;
                return $ry;
            default:
                $hf = array("\155\157\144\x75\x6c\x75\163" => pack("\103\141\52\141\x2a", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($x3)), $x3), "\160\x75\x62\x6c\x69\x63\105\x78\160\x6f\156\x65\156\164" => pack("\x43\141\x2a\x61\52", CRYPT_RSA_ASN1_INTEGER, $this->_encodeLength(strlen($tc)), $tc));
                $ry = pack("\x43\141\52\141\52\x61\52", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($hf["\x6d\157\x64\165\x6c\165\x73"]) + strlen($hf["\160\x75\x62\154\x69\143\x45\x78\x70\157\x6e\145\156\x74"])), $hf["\x6d\157\x64\165\154\165\163"], $hf["\x70\165\x62\x6c\151\x63\105\170\x70\x6f\156\145\156\x74"]);
                if ($this->publicKeyFormat == CRYPT_RSA_PUBLIC_FORMAT_PKCS1_RAW) {
                    goto zy;
                }
                $uX = pack("\x48\x2a", "\63\x30\60\144\x30\66\60\x39\62\x61\x38\x36\x34\70\70\x36\146\67\x30\x64\x30\61\60\61\60\x31\x30\x35\x30\60");
                $ry = chr(0) . $ry;
                $ry = chr(3) . $this->_encodeLength(strlen($ry)) . $ry;
                $ry = pack("\x43\141\x2a\141\52", CRYPT_RSA_ASN1_SEQUENCE, $this->_encodeLength(strlen($uX . $ry)), $uX . $ry);
                $ry = "\55\55\55\x2d\x2d\102\105\107\111\116\x20\x50\125\x42\x4c\111\x43\40\x4b\105\131\x2d\55\55\x2d\55\xd\xa" . chunk_split(base64_encode($ry), 64) . "\x2d\x2d\55\x2d\55\105\116\104\x20\120\125\102\x4c\x49\x43\x20\x4b\x45\x59\55\55\x2d\x2d\x2d";
                goto HV;
                zy:
                $ry = "\x2d\55\55\x2d\55\x42\x45\x47\111\x4e\x20\122\x53\x41\40\x50\x55\x42\114\x49\x43\x20\x4b\x45\x59\55\55\x2d\55\x2d\15\12" . chunk_split(base64_encode($ry), 64) . "\55\x2d\x2d\x2d\x2d\105\x4e\x44\40\x52\123\101\x20\120\125\x42\x4c\x49\x43\40\x4b\105\x59\55\x2d\55\x2d\x2d";
                HV:
                return $ry;
        }
        Z0:
        nG:
    }
    function _parseKey($T1, $uk)
    {
        if (!($uk != CRYPT_RSA_PUBLIC_FORMAT_RAW && !is_string($T1))) {
            goto f8;
        }
        return false;
        f8:
        switch ($uk) {
            case CRYPT_RSA_PUBLIC_FORMAT_RAW:
                if (is_array($T1)) {
                    goto si;
                }
                return false;
                si:
                $hf = array();
                switch (true) {
                    case isset($T1["\145"]):
                        $hf["\x70\x75\x62\x6c\x69\143\105\x78\x70\x6f\x6e\145\156\164"] = $T1["\145"]->copy();
                        goto uu;
                    case isset($T1["\x65\x78\x70\157\x6e\x65\156\x74"]):
                        $hf["\160\165\x62\x6c\x69\x63\105\x78\160\157\x6e\145\x6e\x74"] = $T1["\x65\x78\160\x6f\156\x65\156\x74"]->copy();
                        goto uu;
                    case isset($T1["\x70\x75\x62\154\151\143\105\170\160\x6f\156\x65\x6e\x74"]):
                        $hf["\x70\165\142\154\151\143\105\x78\x70\x6f\x6e\145\x6e\164"] = $T1["\x70\x75\x62\x6c\x69\143\105\170\x70\157\156\x65\156\164"]->copy();
                        goto uu;
                    case isset($T1[0]):
                        $hf["\160\x75\x62\x6c\x69\x63\x45\170\160\157\156\145\x6e\164"] = $T1[0]->copy();
                }
                ri:
                uu:
                switch (true) {
                    case isset($T1["\156"]):
                        $hf["\155\157\x64\165\x6c\165\x73"] = $T1["\156"]->copy();
                        goto y9;
                    case isset($T1["\x6d\x6f\144\x75\x6c\x6f"]):
                        $hf["\155\x6f\144\x75\154\x75\x73"] = $T1["\x6d\x6f\x64\x75\154\x6f"]->copy();
                        goto y9;
                    case isset($T1["\155\x6f\144\x75\154\165\x73"]):
                        $hf["\x6d\157\144\165\154\165\163"] = $T1["\155\x6f\144\x75\x6c\165\x73"]->copy();
                        goto y9;
                    case isset($T1[1]):
                        $hf["\155\x6f\x64\x75\x6c\165\163"] = $T1[1]->copy();
                }
                Bu:
                y9:
                return isset($hf["\x6d\157\144\x75\x6c\165\163"]) && isset($hf["\x70\x75\x62\x6c\151\143\x45\x78\160\x6f\156\145\156\164"]) ? $hf : false;
            case CRYPT_RSA_PRIVATE_FORMAT_PKCS1:
            case CRYPT_RSA_PRIVATE_FORMAT_PKCS8:
            case CRYPT_RSA_PUBLIC_FORMAT_PKCS1:
                if (preg_match("\x23\104\x45\x4b\55\x49\156\146\x6f\x3a\40\50\56\x2b\x29\54\x28\56\53\x29\x23", $T1, $ib)) {
                    goto gz;
                }
                $Le = $this->_extractBER($T1);
                goto uW;
                gz:
                $Be = pack("\x48\52", trim($ib[2]));
                $tZ = pack("\x48\52", md5($this->password . substr($Be, 0, 8)));
                $tZ .= pack("\x48\52", md5($tZ . $this->password . substr($Be, 0, 8)));
                $T1 = preg_replace("\43\136\50\x3f\72\120\x72\x6f\x63\x2d\124\171\x70\145\174\104\x45\113\x2d\x49\x6e\146\x6f\51\x3a\x20\56\52\x23\155", '', $T1);
                $Ld = $this->_extractBER($T1);
                if (!($Ld === false)) {
                    goto Ro;
                }
                $Ld = $T1;
                Ro:
                switch ($ib[1]) {
                    case "\101\x45\123\55\62\x35\66\x2d\x43\x42\x43":
                        if (class_exists("\x43\x72\x79\x70\x74\137\101\105\x53")) {
                            goto PZ;
                        }
                        include_once "\103\162\x79\x70\164\57\101\105\123\56\x70\x68\160";
                        PZ:
                        $PT = new Crypt_AES();
                        goto xm;
                    case "\101\x45\123\55\61\62\x38\55\x43\x42\103":
                        if (class_exists("\103\162\x79\x70\164\x5f\101\105\123")) {
                            goto cT;
                        }
                        include_once "\x43\x72\x79\x70\164\57\101\x45\123\56\160\150\160";
                        cT:
                        $tZ = substr($tZ, 0, 16);
                        $PT = new Crypt_AES();
                        goto xm;
                    case "\104\105\123\55\x45\104\105\x33\x2d\103\106\x42":
                        if (class_exists("\103\162\x79\160\x74\137\124\162\151\x70\x6c\x65\x44\105\x53")) {
                            goto J6;
                        }
                        include_once "\103\x72\x79\160\x74\x2f\124\162\151\x70\x6c\145\x44\x45\x53\x2e\160\150\x70";
                        J6:
                        $PT = new Crypt_TripleDES(CRYPT_DES_MODE_CFB);
                        goto xm;
                    case "\104\x45\x53\55\105\x44\105\63\55\103\102\103":
                        if (class_exists("\x43\162\171\160\164\x5f\x54\162\151\160\154\x65\104\105\x53")) {
                            goto Gw;
                        }
                        include_once "\103\162\x79\x70\x74\x2f\x54\162\151\x70\154\145\x44\x45\x53\x2e\160\x68\160";
                        Gw:
                        $tZ = substr($tZ, 0, 24);
                        $PT = new Crypt_TripleDES();
                        goto xm;
                    case "\104\105\123\x2d\x43\102\103":
                        if (class_exists("\x43\162\x79\x70\x74\137\x44\x45\123")) {
                            goto TD;
                        }
                        include_once "\103\x72\x79\x70\164\x2f\104\x45\123\x2e\160\150\160";
                        TD:
                        $PT = new Crypt_DES();
                        goto xm;
                    default:
                        return false;
                }
                NA:
                xm:
                $PT->setKey($tZ);
                $PT->setIV($Be);
                $Le = $PT->decrypt($Ld);
                uW:
                if (!($Le !== false)) {
                    goto R2;
                }
                $T1 = $Le;
                R2:
                $hf = array();
                if (!(ord($this->_string_shift($T1)) != CRYPT_RSA_ASN1_SEQUENCE)) {
                    goto Yf;
                }
                return false;
                Yf:
                if (!($this->_decodeLength($T1) != strlen($T1))) {
                    goto Wb;
                }
                return false;
                Wb:
                $II = ord($this->_string_shift($T1));
                if (!($II == CRYPT_RSA_ASN1_INTEGER && substr($T1, 0, 3) == "\x1\0\x30")) {
                    goto YV;
                }
                $this->_string_shift($T1, 3);
                $II = CRYPT_RSA_ASN1_SEQUENCE;
                YV:
                if (!($II == CRYPT_RSA_ASN1_SEQUENCE)) {
                    goto ey;
                }
                $o_ = $this->_string_shift($T1, $this->_decodeLength($T1));
                if (!(ord($this->_string_shift($o_)) != CRYPT_RSA_ASN1_OBJECT)) {
                    goto Yw;
                }
                return false;
                Yw:
                $k9 = $this->_decodeLength($o_);
                switch ($this->_string_shift($o_, $k9)) {
                    case "\x2a\206\110\206\367\xd\x1\x1\x1":
                        goto VD;
                    case "\52\x86\110\206\xf7\15\x1\5\x3":
                        if (!(ord($this->_string_shift($o_)) != CRYPT_RSA_ASN1_SEQUENCE)) {
                            goto Zk;
                        }
                        return false;
                        Zk:
                        if (!($this->_decodeLength($o_) != strlen($o_))) {
                            goto BI;
                        }
                        return false;
                        BI:
                        $this->_string_shift($o_);
                        $XX = $this->_string_shift($o_, $this->_decodeLength($o_));
                        if (!(ord($this->_string_shift($o_)) != CRYPT_RSA_ASN1_INTEGER)) {
                            goto cS;
                        }
                        return false;
                        cS:
                        $this->_decodeLength($o_);
                        list(, $bQ) = unpack("\116", str_pad($o_, 4, chr(0), STR_PAD_LEFT));
                        $this->_string_shift($T1);
                        $k9 = $this->_decodeLength($T1);
                        if (!(strlen($T1) != $k9)) {
                            goto bW;
                        }
                        return false;
                        bW:
                        if (class_exists("\x43\x72\171\160\164\137\104\105\123")) {
                            goto QW;
                        }
                        include_once "\x43\162\171\160\x74\57\104\x45\123\x2e\x70\150\160";
                        QW:
                        $PT = new Crypt_DES();
                        $PT->setPassword($this->password, "\160\142\153\x64\146\x31", "\155\x64\x35", $XX, $bQ);
                        $T1 = $PT->decrypt($T1);
                        if (!($T1 === false)) {
                            goto qr;
                        }
                        return false;
                        qr:
                        return $this->_parseKey($T1, CRYPT_RSA_PRIVATE_FORMAT_PKCS1);
                    default:
                        return false;
                }
                bz:
                VD:
                $II = ord($this->_string_shift($T1));
                $this->_decodeLength($T1);
                if (!($II == CRYPT_RSA_ASN1_BITSTRING)) {
                    goto sP;
                }
                $this->_string_shift($T1);
                sP:
                if (!(ord($this->_string_shift($T1)) != CRYPT_RSA_ASN1_SEQUENCE)) {
                    goto XV;
                }
                return false;
                XV:
                if (!($this->_decodeLength($T1) != strlen($T1))) {
                    goto nZ;
                }
                return false;
                nZ:
                $II = ord($this->_string_shift($T1));
                ey:
                if (!($II != CRYPT_RSA_ASN1_INTEGER)) {
                    goto oM;
                }
                return false;
                oM:
                $k9 = $this->_decodeLength($T1);
                $o_ = $this->_string_shift($T1, $k9);
                if (!(strlen($o_) != 1 || ord($o_) > 2)) {
                    goto ep;
                }
                $hf["\x6d\157\x64\x75\x6c\165\x73"] = new Math_BigInteger($o_, 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf[$uk == CRYPT_RSA_PUBLIC_FORMAT_PKCS1 ? "\160\165\142\154\x69\143\105\170\160\157\156\x65\x6e\164" : "\160\162\151\x76\141\x74\145\105\x78\160\157\156\x65\156\x74"] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                return $hf;
                ep:
                if (!(ord($this->_string_shift($T1)) != CRYPT_RSA_ASN1_INTEGER)) {
                    goto Wv;
                }
                return false;
                Wv:
                $k9 = $this->_decodeLength($T1);
                $hf["\x6d\157\x64\x75\154\x75\x73"] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x70\165\x62\154\151\143\x45\x78\160\x6f\x6e\145\156\x74"] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x70\162\151\166\x61\164\x65\x45\170\160\157\x6e\x65\x6e\164"] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\160\x72\x69\x6d\x65\x73"] = array(1 => new Math_BigInteger($this->_string_shift($T1, $k9), 256));
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x70\x72\151\x6d\x65\163"][] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x65\170\160\x6f\x6e\x65\x6e\164\x73"] = array(1 => new Math_BigInteger($this->_string_shift($T1, $k9), 256));
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x65\x78\x70\157\x6e\x65\x6e\x74\163"][] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\143\157\145\x66\146\151\x63\x69\145\x6e\164\x73"] = array(2 => new Math_BigInteger($this->_string_shift($T1, $k9), 256));
                if (empty($T1)) {
                    goto A9;
                }
                if (!(ord($this->_string_shift($T1)) != CRYPT_RSA_ASN1_SEQUENCE)) {
                    goto W9;
                }
                return false;
                W9:
                $this->_decodeLength($T1);
                um:
                if (empty($T1)) {
                    goto Rz;
                }
                if (!(ord($this->_string_shift($T1)) != CRYPT_RSA_ASN1_SEQUENCE)) {
                    goto n9;
                }
                return false;
                n9:
                $this->_decodeLength($T1);
                $T1 = substr($T1, 1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x70\162\151\x6d\x65\163"][] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x65\x78\160\157\156\x65\156\164\163"][] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                $this->_string_shift($T1);
                $k9 = $this->_decodeLength($T1);
                $hf["\x63\x6f\145\x66\x66\x69\143\151\145\156\164\x73"][] = new Math_BigInteger($this->_string_shift($T1, $k9), 256);
                goto um;
                Rz:
                A9:
                return $hf;
            case CRYPT_RSA_PUBLIC_FORMAT_OPENSSH:
                $zv = explode("\40", $T1, 3);
                $T1 = isset($zv[1]) ? base64_decode($zv[1]) : false;
                if (!($T1 === false)) {
                    goto is;
                }
                return false;
                is:
                $Wh = isset($zv[2]) ? $zv[2] : false;
                $jq = substr($T1, 0, 11) == "\x0\x0\x0\7\163\x73\150\x2d\x72\x73\141";
                if (!(strlen($T1) <= 4)) {
                    goto gD;
                }
                return false;
                gD:
                extract(unpack("\x4e\x6c\x65\x6e\x67\164\150", $this->_string_shift($T1, 4)));
                $tc = new Math_BigInteger($this->_string_shift($T1, $k9), -256);
                if (!(strlen($T1) <= 4)) {
                    goto Ei;
                }
                return false;
                Ei:
                extract(unpack("\x4e\154\x65\156\x67\x74\x68", $this->_string_shift($T1, 4)));
                $x3 = new Math_BigInteger($this->_string_shift($T1, $k9), -256);
                if ($jq && strlen($T1)) {
                    goto KN;
                }
                return strlen($T1) ? false : array("\x6d\157\144\165\x6c\x75\x73" => $x3, "\160\165\x62\x6c\x69\143\105\x78\x70\x6f\x6e\145\156\164" => $tc, "\x63\x6f\x6d\x6d\145\x6e\164" => $Wh);
                goto qL;
                KN:
                if (!(strlen($T1) <= 4)) {
                    goto dx;
                }
                return false;
                dx:
                extract(unpack("\116\154\x65\156\x67\164\x68", $this->_string_shift($T1, 4)));
                $ZI = new Math_BigInteger($this->_string_shift($T1, $k9), -256);
                return strlen($T1) ? false : array("\x6d\x6f\x64\165\x6c\x75\x73" => $ZI, "\x70\x75\142\x6c\x69\x63\105\x78\x70\x6f\x6e\145\x6e\x74" => $x3, "\143\x6f\155\x6d\x65\x6e\164" => $Wh);
                qL:
            case CRYPT_RSA_PRIVATE_FORMAT_XML:
            case CRYPT_RSA_PUBLIC_FORMAT_XML:
                $this->components = array();
                $aX = xml_parser_create("\125\124\x46\x2d\70");
                xml_set_object($aX, $this);
                xml_set_element_handler($aX, "\x5f\x73\164\141\162\x74\x5f\x65\x6c\145\155\145\156\164\137\x68\141\x6e\x64\154\145\x72", "\x5f\x73\164\157\x70\137\145\x6c\145\155\145\156\164\137\x68\x61\156\144\x6c\145\x72");
                xml_set_character_data_handler($aX, "\x5f\144\141\164\141\137\150\141\x6e\x64\x6c\145\x72");
                if (xml_parse($aX, "\x3c\x78\x6d\x6c\x3e" . $T1 . "\74\57\x78\x6d\154\x3e")) {
                    goto MD;
                }
                return false;
                MD:
                return isset($this->components["\155\157\x64\165\x6c\165\x73"]) && isset($this->components["\160\165\x62\x6c\x69\x63\x45\170\160\x6f\156\x65\156\164"]) ? $this->components : false;
            case CRYPT_RSA_PRIVATE_FORMAT_PUTTY:
                $hf = array();
                $T1 = preg_split("\x23\x5c\162\134\x6e\x7c\x5c\162\174\134\156\43", $T1);
                $uk = trim(preg_replace("\x23\120\x75\x54\x54\131\x2d\125\x73\145\x72\55\x4b\x65\171\x2d\x46\x69\154\x65\x2d\62\x3a\x20\x28\56\x2b\x29\43", "\x24\61", $T1[0]));
                if (!($uk != "\163\163\150\55\162\x73\x61")) {
                    goto P_;
                }
                return false;
                P_:
                $Gg = trim(preg_replace("\43\x45\156\x63\x72\171\160\164\151\x6f\x6e\72\40\x28\56\x2b\x29\x23", "\x24\61", $T1[1]));
                $Wh = trim(preg_replace("\x23\x43\157\x6d\x6d\145\156\x74\72\x20\50\x2e\x2b\x29\43", "\x24\61", $T1[2]));
                $cJ = trim(preg_replace("\43\x50\x75\142\154\151\x63\x2d\114\151\x6e\x65\x73\x3a\40\x28\x5c\x64\53\51\x23", "\44\61", $T1[3]));
                $bD = base64_decode(implode('', array_map("\164\162\151\155", array_slice($T1, 4, $cJ))));
                $bD = substr($bD, 11);
                extract(unpack("\x4e\x6c\x65\x6e\147\x74\x68", $this->_string_shift($bD, 4)));
                $hf["\160\165\x62\154\151\143\x45\170\x70\x6f\x6e\x65\156\x74"] = new Math_BigInteger($this->_string_shift($bD, $k9), -256);
                extract(unpack("\x4e\154\x65\156\x67\x74\x68", $this->_string_shift($bD, 4)));
                $hf["\x6d\157\x64\x75\154\165\x73"] = new Math_BigInteger($this->_string_shift($bD, $k9), -256);
                $VH = trim(preg_replace("\x23\x50\162\x69\x76\141\164\145\x2d\114\x69\156\145\x73\x3a\x20\50\x5c\144\53\51\x23", "\x24\61", $T1[$cJ + 4]));
                $k8 = base64_decode(implode('', array_map("\164\162\151\x6d", array_slice($T1, $cJ + 5, $VH))));
                switch ($Gg) {
                    case "\x61\x65\x73\x32\65\x36\x2d\143\x62\143":
                        if (class_exists("\x43\x72\171\160\164\x5f\101\x45\x53")) {
                            goto g1;
                        }
                        include_once "\x43\162\171\160\x74\x2f\101\105\123\x2e\x70\x68\160";
                        g1:
                        $tZ = '';
                        $VR = 0;
                        eb:
                        if (!(strlen($tZ) < 32)) {
                            goto g7;
                        }
                        $o_ = pack("\116\141\52", $VR++, $this->password);
                        $tZ .= pack("\110\52", sha1($o_));
                        goto eb;
                        g7:
                        $tZ = substr($tZ, 0, 32);
                        $PT = new Crypt_AES();
                }
                gq:
                nV:
                if (!($Gg != "\x6e\x6f\x6e\x65")) {
                    goto Ya;
                }
                $PT->setKey($tZ);
                $PT->disablePadding();
                $k8 = $PT->decrypt($k8);
                if (!($k8 === false)) {
                    goto N9;
                }
                return false;
                N9:
                Ya:
                extract(unpack("\116\x6c\x65\x6e\147\x74\150", $this->_string_shift($k8, 4)));
                if (!(strlen($k8) < $k9)) {
                    goto DJ;
                }
                return false;
                DJ:
                $hf["\160\162\151\x76\x61\x74\145\105\x78\160\157\x6e\x65\x6e\x74"] = new Math_BigInteger($this->_string_shift($k8, $k9), -256);
                extract(unpack("\x4e\154\x65\156\147\x74\x68", $this->_string_shift($k8, 4)));
                if (!(strlen($k8) < $k9)) {
                    goto bf;
                }
                return false;
                bf:
                $hf["\x70\x72\x69\x6d\145\x73"] = array(1 => new Math_BigInteger($this->_string_shift($k8, $k9), -256));
                extract(unpack("\116\154\145\x6e\x67\x74\x68", $this->_string_shift($k8, 4)));
                if (!(strlen($k8) < $k9)) {
                    goto F0;
                }
                return false;
                F0:
                $hf["\160\x72\151\155\145\163"][] = new Math_BigInteger($this->_string_shift($k8, $k9), -256);
                $o_ = $hf["\160\x72\151\155\x65\163"][1]->subtract($this->one);
                $hf["\x65\170\160\157\156\x65\x6e\x74\163"] = array(1 => $hf["\160\165\142\154\151\x63\105\170\x70\157\156\x65\156\164"]->modInverse($o_));
                $o_ = $hf["\160\162\151\155\145\163"][2]->subtract($this->one);
                $hf["\x65\x78\x70\x6f\156\x65\x6e\x74\163"][] = $hf["\160\x75\x62\x6c\x69\x63\x45\170\160\157\x6e\x65\156\x74"]->modInverse($o_);
                extract(unpack("\x4e\154\145\156\x67\164\x68", $this->_string_shift($k8, 4)));
                if (!(strlen($k8) < $k9)) {
                    goto m5;
                }
                return false;
                m5:
                $hf["\143\157\x65\x66\146\151\143\x69\145\x6e\164\163"] = array(2 => new Math_BigInteger($this->_string_shift($k8, $k9), -256));
                return $hf;
        }
        xF:
        Kr:
    }
    function getSize()
    {
        return !isset($this->modulus) ? 0 : strlen($this->modulus->toBits());
    }
    function _start_element_handler($YS, $wC, $Wu)
    {
        switch ($wC) {
            case "\115\x4f\x44\125\114\125\x53":
                $this->current =& $this->components["\155\157\x64\165\154\x75\163"];
                goto wP;
            case "\105\130\x50\x4f\x4e\105\x4e\x54":
                $this->current =& $this->components["\x70\x75\x62\154\x69\143\105\x78\160\x6f\156\x65\156\164"];
                goto wP;
            case "\120":
                $this->current =& $this->components["\x70\x72\x69\155\145\163"][1];
                goto wP;
            case "\x51":
                $this->current =& $this->components["\x70\162\x69\155\x65\x73"][2];
                goto wP;
            case "\104\120":
                $this->current =& $this->components["\x65\x78\160\x6f\x6e\x65\x6e\164\x73"][1];
                goto wP;
            case "\x44\x51":
                $this->current =& $this->components["\145\170\160\157\x6e\145\156\x74\163"][2];
                goto wP;
            case "\111\116\126\x45\122\123\x45\x51":
                $this->current =& $this->components["\x63\x6f\x65\146\x66\x69\x63\x69\x65\x6e\164\x73"][2];
                goto wP;
            case "\x44":
                $this->current =& $this->components["\160\x72\151\x76\141\x74\145\x45\x78\x70\x6f\156\x65\156\164"];
        }
        qe:
        wP:
        $this->current = '';
    }
    function _stop_element_handler($YS, $wC)
    {
        if (!isset($this->current)) {
            goto cb;
        }
        $this->current = new Math_BigInteger(base64_decode($this->current), 256);
        unset($this->current);
        cb:
    }
    function _data_handler($YS, $nO)
    {
        if (!(!isset($this->current) || is_object($this->current))) {
            goto Pj;
        }
        return;
        Pj:
        $this->current .= trim($nO);
    }
    function loadKey($T1, $uk = false)
    {
        if (!(is_object($T1) && strtolower(get_class($T1)) == "\x63\162\x79\x70\x74\137\x72\163\141")) {
            goto fh;
        }
        $this->privateKeyFormat = $T1->privateKeyFormat;
        $this->publicKeyFormat = $T1->publicKeyFormat;
        $this->k = $T1->k;
        $this->hLen = $T1->hLen;
        $this->sLen = $T1->sLen;
        $this->mgfHLen = $T1->mgfHLen;
        $this->encryptionMode = $T1->encryptionMode;
        $this->signatureMode = $T1->signatureMode;
        $this->password = $T1->password;
        $this->configFile = $T1->configFile;
        $this->comment = $T1->comment;
        if (!is_object($T1->hash)) {
            goto Sg;
        }
        $this->hash = new Crypt_Hash($T1->hash->getHash());
        Sg:
        if (!is_object($T1->mgfHash)) {
            goto up;
        }
        $this->mgfHash = new Crypt_Hash($T1->mgfHash->getHash());
        up:
        if (!is_object($T1->modulus)) {
            goto Jg;
        }
        $this->modulus = $T1->modulus->copy();
        Jg:
        if (!is_object($T1->exponent)) {
            goto xl;
        }
        $this->exponent = $T1->exponent->copy();
        xl:
        if (!is_object($T1->publicExponent)) {
            goto gn;
        }
        $this->publicExponent = $T1->publicExponent->copy();
        gn:
        $this->primes = array();
        $this->exponents = array();
        $this->coefficients = array();
        foreach ($this->primes as $Ge) {
            $this->primes[] = $Ge->copy();
            eT:
        }
        e3:
        foreach ($this->exponents as $KH) {
            $this->exponents[] = $KH->copy();
            sW:
        }
        RO:
        foreach ($this->coefficients as $Fu) {
            $this->coefficients[] = $Fu->copy();
            nL:
        }
        p5:
        return true;
        fh:
        if ($uk === false) {
            goto V0;
        }
        $hf = $this->_parseKey($T1, $uk);
        goto RI;
        V0:
        $jx = array(CRYPT_RSA_PUBLIC_FORMAT_RAW, CRYPT_RSA_PRIVATE_FORMAT_PKCS1, CRYPT_RSA_PRIVATE_FORMAT_XML, CRYPT_RSA_PRIVATE_FORMAT_PUTTY, CRYPT_RSA_PUBLIC_FORMAT_OPENSSH);
        foreach ($jx as $uk) {
            $hf = $this->_parseKey($T1, $uk);
            if (!($hf !== false)) {
                goto Kb;
            }
            goto Mm;
            Kb:
            Pu:
        }
        Mm:
        RI:
        if (!($hf === false)) {
            goto E9;
        }
        $this->comment = null;
        $this->modulus = null;
        $this->k = null;
        $this->exponent = null;
        $this->primes = null;
        $this->exponents = null;
        $this->coefficients = null;
        $this->publicExponent = null;
        return false;
        E9:
        if (!(isset($hf["\x63\x6f\155\x6d\x65\156\x74"]) && $hf["\x63\x6f\x6d\155\145\x6e\164"] !== false)) {
            goto Qh;
        }
        $this->comment = $hf["\x63\x6f\155\155\x65\x6e\164"];
        Qh:
        $this->modulus = $hf["\155\157\144\165\154\165\x73"];
        $this->k = strlen($this->modulus->toBytes());
        $this->exponent = isset($hf["\x70\162\151\166\141\164\145\105\x78\x70\x6f\156\x65\x6e\x74"]) ? $hf["\160\162\x69\x76\141\x74\x65\x45\170\160\157\x6e\145\156\x74"] : $hf["\160\x75\x62\x6c\x69\143\105\x78\160\157\x6e\145\x6e\164"];
        if (isset($hf["\160\162\x69\x6d\x65\x73"])) {
            goto NB;
        }
        $this->primes = array();
        $this->exponents = array();
        $this->coefficients = array();
        $this->publicExponent = false;
        goto iL;
        NB:
        $this->primes = $hf["\160\162\151\155\145\x73"];
        $this->exponents = $hf["\x65\x78\160\x6f\156\x65\x6e\x74\x73"];
        $this->coefficients = $hf["\143\157\x65\146\x66\x69\143\x69\x65\156\x74\163"];
        $this->publicExponent = $hf["\x70\x75\142\x6c\x69\143\105\x78\160\x6f\x6e\x65\x6e\164"];
        iL:
        switch ($uk) {
            case CRYPT_RSA_PUBLIC_FORMAT_OPENSSH:
            case CRYPT_RSA_PUBLIC_FORMAT_RAW:
                $this->setPublicKey();
                goto sv;
            case CRYPT_RSA_PRIVATE_FORMAT_PKCS1:
                switch (true) {
                    case strpos($T1, "\55\102\105\x47\111\x4e\x20\120\x55\x42\x4c\111\103\x20\113\x45\x59\55") !== false:
                    case strpos($T1, "\55\102\105\107\x49\116\x20\122\x53\x41\40\x50\125\x42\x4c\x49\103\40\113\105\x59\x2d") !== false:
                        $this->setPublicKey();
                }
                Un:
                RM:
        }
        sz:
        sv:
        return true;
    }
    function setPassword($Zm = false)
    {
        $this->password = $Zm;
    }
    function setPublicKey($T1 = false, $uk = false)
    {
        if (empty($this->publicExponent)) {
            goto xs;
        }
        return false;
        xs:
        if (!($T1 === false && !empty($this->modulus))) {
            goto yW;
        }
        $this->publicExponent = $this->exponent;
        return true;
        yW:
        if ($uk === false) {
            goto yi;
        }
        $hf = $this->_parseKey($T1, $uk);
        goto Mc;
        yi:
        $jx = array(CRYPT_RSA_PUBLIC_FORMAT_RAW, CRYPT_RSA_PUBLIC_FORMAT_PKCS1, CRYPT_RSA_PUBLIC_FORMAT_XML, CRYPT_RSA_PUBLIC_FORMAT_OPENSSH);
        foreach ($jx as $uk) {
            $hf = $this->_parseKey($T1, $uk);
            if (!($hf !== false)) {
                goto Hh;
            }
            goto Ia;
            Hh:
            KB:
        }
        Ia:
        Mc:
        if (!($hf === false)) {
            goto oS;
        }
        return false;
        oS:
        if (!(empty($this->modulus) || !$this->modulus->equals($hf["\x6d\x6f\x64\x75\154\x75\x73"]))) {
            goto mk;
        }
        $this->modulus = $hf["\x6d\x6f\144\x75\154\165\x73"];
        $this->exponent = $this->publicExponent = $hf["\x70\x75\142\x6c\x69\x63\x45\170\160\x6f\156\145\x6e\164"];
        return true;
        mk:
        $this->publicExponent = $hf["\160\x75\142\154\151\x63\105\x78\160\157\x6e\x65\156\x74"];
        return true;
    }
    function setPrivateKey($T1 = false, $uk = false)
    {
        if (!($T1 === false && !empty($this->publicExponent))) {
            goto Zv;
        }
        $this->publicExponent = false;
        return true;
        Zv:
        $bV = new Crypt_RSA();
        if ($bV->loadKey($T1, $uk)) {
            goto Z9;
        }
        return false;
        Z9:
        $bV->publicExponent = false;
        $this->loadKey($bV);
        return true;
    }
    function getPublicKey($uk = CRYPT_RSA_PUBLIC_FORMAT_PKCS8)
    {
        if (!(empty($this->modulus) || empty($this->publicExponent))) {
            goto LH;
        }
        return false;
        LH:
        $sa = $this->publicKeyFormat;
        $this->publicKeyFormat = $uk;
        $o_ = $this->_convertPublicKey($this->modulus, $this->publicExponent);
        $this->publicKeyFormat = $sa;
        return $o_;
    }
    function getPublicKeyFingerprint($WA = "\155\144\65")
    {
        if (!(empty($this->modulus) || empty($this->publicExponent))) {
            goto PL;
        }
        return false;
        PL:
        $x3 = $this->modulus->toBytes(true);
        $tc = $this->publicExponent->toBytes(true);
        $ry = pack("\116\x61\52\116\x61\52\116\141\x2a", strlen("\163\x73\x68\x2d\x72\x73\141"), "\163\163\150\x2d\162\163\x61", strlen($tc), $tc, strlen($x3), $x3);
        switch ($WA) {
            case "\163\150\x61\62\65\66":
                $VP = new Crypt_Hash("\x73\x68\141\62\x35\66");
                $iV = base64_encode($VP->hash($ry));
                return substr($iV, 0, strlen($iV) - 1);
            case "\155\144\x35":
                return substr(chunk_split(md5($ry), 2, "\x3a"), 0, -1);
            default:
                return false;
        }
        Fl:
        MI:
    }
    function getPrivateKey($uk = CRYPT_RSA_PUBLIC_FORMAT_PKCS1)
    {
        if (!empty($this->primes)) {
            goto xV;
        }
        return false;
        xV:
        $sa = $this->privateKeyFormat;
        $this->privateKeyFormat = $uk;
        $o_ = $this->_convertPrivateKey($this->modulus, $this->publicExponent, $this->exponent, $this->primes, $this->exponents, $this->coefficients);
        $this->privateKeyFormat = $sa;
        return $o_;
    }
    function _getPrivatePublicKey($fj = CRYPT_RSA_PUBLIC_FORMAT_PKCS8)
    {
        if (!(empty($this->modulus) || empty($this->exponent))) {
            goto zX;
        }
        return false;
        zX:
        $sa = $this->publicKeyFormat;
        $this->publicKeyFormat = $fj;
        $o_ = $this->_convertPublicKey($this->modulus, $this->exponent);
        $this->publicKeyFormat = $sa;
        return $o_;
    }
    function __toString()
    {
        $T1 = $this->getPrivateKey($this->privateKeyFormat);
        if (!($T1 !== false)) {
            goto I6;
        }
        return $T1;
        I6:
        $T1 = $this->_getPrivatePublicKey($this->publicKeyFormat);
        return $T1 !== false ? $T1 : '';
    }
    function __clone()
    {
        $T1 = new Crypt_RSA();
        $T1->loadKey($this);
        return $T1;
    }
    function _generateMinMax($bm)
    {
        $L1 = $bm >> 3;
        $cq = str_repeat(chr(0), $L1);
        $fw = str_repeat(chr(0xff), $L1);
        $JC = $bm & 7;
        if ($JC) {
            goto JG;
        }
        $cq[0] = chr(0x80);
        goto Vw;
        JG:
        $cq = chr(1 << $JC - 1) . $cq;
        $fw = chr((1 << $JC) - 1) . $fw;
        Vw:
        return array("\x6d\x69\x6e" => new Math_BigInteger($cq, 256), "\155\x61\x78" => new Math_BigInteger($fw, 256));
    }
    function _decodeLength(&$CN)
    {
        $k9 = ord($this->_string_shift($CN));
        if (!($k9 & 0x80)) {
            goto TT;
        }
        $k9 &= 0x7f;
        $o_ = $this->_string_shift($CN, $k9);
        list(, $k9) = unpack("\x4e", substr(str_pad($o_, 4, chr(0), STR_PAD_LEFT), -4));
        TT:
        return $k9;
    }
    function _encodeLength($k9)
    {
        if (!($k9 <= 0x7f)) {
            goto TC;
        }
        return chr($k9);
        TC:
        $o_ = ltrim(pack("\116", $k9), chr(0));
        return pack("\x43\x61\52", 0x80 | strlen($o_), $o_);
    }
    function _string_shift(&$CN, $XW = 1)
    {
        $XE = substr($CN, 0, $XW);
        $CN = substr($CN, $XW);
        return $XE;
    }
    function setPrivateKeyFormat($RB)
    {
        $this->privateKeyFormat = $RB;
    }
    function setPublicKeyFormat($RB)
    {
        $this->publicKeyFormat = $RB;
    }
    function setHash($VP)
    {
        switch ($VP) {
            case "\x6d\x64\62":
            case "\x6d\x64\x35":
            case "\163\150\x61\x31":
            case "\x73\150\141\62\65\x36":
            case "\x73\x68\x61\63\x38\x34":
            case "\x73\x68\x61\65\61\62":
                $this->hash = new Crypt_Hash($VP);
                $this->hashName = $VP;
                goto G3;
            default:
                $this->hash = new Crypt_Hash("\x73\x68\x61\61");
                $this->hashName = "\x73\150\x61\x31";
        }
        eq:
        G3:
        $this->hLen = $this->hash->getLength();
    }
    function setMGFHash($VP)
    {
        switch ($VP) {
            case "\x6d\144\x32":
            case "\155\x64\x35":
            case "\x73\x68\141\x31":
            case "\163\x68\141\x32\x35\x36":
            case "\163\x68\141\63\70\64":
            case "\163\x68\141\x35\61\x32":
                $this->mgfHash = new Crypt_Hash($VP);
                goto aG;
            default:
                $this->mgfHash = new Crypt_Hash("\163\150\141\x31");
        }
        Ix:
        aG:
        $this->mgfHLen = $this->mgfHash->getLength();
    }
    function setSaltLength($aa)
    {
        $this->sLen = $aa;
    }
    function _i2osp($Vl, $No)
    {
        $Vl = $Vl->toBytes();
        if (!(strlen($Vl) > $No)) {
            goto KE;
        }
        user_error("\111\156\x74\145\x67\x65\x72\x20\164\157\157\x20\x6c\x61\162\x67\145");
        return false;
        KE:
        return str_pad($Vl, $No, chr(0), STR_PAD_LEFT);
    }
    function _os2ip($Vl)
    {
        return new Math_BigInteger($Vl, 256);
    }
    function _exponentiate($Vl)
    {
        switch (true) {
            case empty($this->primes):
            case $this->primes[1]->equals($this->zero):
            case empty($this->coefficients):
            case $this->coefficients[2]->equals($this->zero):
            case empty($this->exponents):
            case $this->exponents[1]->equals($this->zero):
                return $Vl->modPow($this->exponent, $this->modulus);
        }
        ck:
        U0:
        $Uy = count($this->primes);
        if (defined("\x43\122\x59\120\124\x5f\x52\x53\x41\x5f\x44\111\123\101\102\114\105\x5f\x42\114\111\x4e\x44\x49\116\x47")) {
            goto EP;
        }
        $X5 = $this->primes[1];
        $YK = 2;
        eE:
        if (!($YK <= $Uy)) {
            goto t1;
        }
        if (!($X5->compare($this->primes[$YK]) > 0)) {
            goto dG;
        }
        $X5 = $this->primes[$YK];
        dG:
        SU:
        $YK++;
        goto eE;
        t1:
        $Kr = new Math_BigInteger(1);
        $B0 = $Kr->random($Kr, $X5->subtract($Kr));
        $LH = array(1 => $this->_blind($Vl, $B0, 1), 2 => $this->_blind($Vl, $B0, 2));
        $Si = $LH[1]->subtract($LH[2]);
        $Si = $Si->multiply($this->coefficients[2]);
        list(, $Si) = $Si->divide($this->primes[1]);
        $ex = $LH[2]->add($Si->multiply($this->primes[2]));
        $B0 = $this->primes[1];
        $YK = 3;
        sD:
        if (!($YK <= $Uy)) {
            goto p2;
        }
        $LH = $this->_blind($Vl, $B0, $YK);
        $B0 = $B0->multiply($this->primes[$YK - 1]);
        $Si = $LH->subtract($ex);
        $Si = $Si->multiply($this->coefficients[$YK]);
        list(, $Si) = $Si->divide($this->primes[$YK]);
        $ex = $ex->add($B0->multiply($Si));
        Hz:
        $YK++;
        goto sD;
        p2:
        goto BP;
        EP:
        $LH = array(1 => $Vl->modPow($this->exponents[1], $this->primes[1]), 2 => $Vl->modPow($this->exponents[2], $this->primes[2]));
        $Si = $LH[1]->subtract($LH[2]);
        $Si = $Si->multiply($this->coefficients[2]);
        list(, $Si) = $Si->divide($this->primes[1]);
        $ex = $LH[2]->add($Si->multiply($this->primes[2]));
        $B0 = $this->primes[1];
        $YK = 3;
        Hs:
        if (!($YK <= $Uy)) {
            goto Iw;
        }
        $LH = $Vl->modPow($this->exponents[$YK], $this->primes[$YK]);
        $B0 = $B0->multiply($this->primes[$YK - 1]);
        $Si = $LH->subtract($ex);
        $Si = $Si->multiply($this->coefficients[$YK]);
        list(, $Si) = $Si->divide($this->primes[$YK]);
        $ex = $ex->add($B0->multiply($Si));
        ML:
        $YK++;
        goto Hs;
        Iw:
        BP:
        return $ex;
    }
    function _blind($Vl, $B0, $YK)
    {
        $Vl = $Vl->multiply($B0->modPow($this->publicExponent, $this->primes[$YK]));
        $Vl = $Vl->modPow($this->exponents[$YK], $this->primes[$YK]);
        $B0 = $B0->modInverse($this->primes[$YK]);
        $Vl = $Vl->multiply($B0);
        list(, $Vl) = $Vl->divide($this->primes[$YK]);
        return $Vl;
    }
    function _equals($Vl, $h6)
    {
        if (!(strlen($Vl) != strlen($h6))) {
            goto uk;
        }
        return false;
        uk:
        $K8 = 0;
        $YK = 0;
        zO:
        if (!($YK < strlen($Vl))) {
            goto My;
        }
        $K8 |= ord($Vl[$YK]) ^ ord($h6[$YK]);
        j3:
        $YK++;
        goto zO;
        My:
        return $K8 == 0;
    }
    function _rsaep($ex)
    {
        if (!($ex->compare($this->zero) < 0 || $ex->compare($this->modulus) > 0)) {
            goto VI;
        }
        user_error("\115\145\x73\x73\x61\147\145\x20\x72\145\x70\162\x65\x73\145\156\x74\141\x74\151\x76\x65\x20\x6f\x75\x74\40\x6f\x66\40\x72\141\x6e\x67\145");
        return false;
        VI:
        return $this->_exponentiate($ex);
    }
    function _rsadp($gs)
    {
        if (!($gs->compare($this->zero) < 0 || $gs->compare($this->modulus) > 0)) {
            goto p0;
        }
        user_error("\103\x69\x70\150\145\x72\x74\x65\x78\164\40\162\145\x70\162\x65\163\x65\156\164\141\164\151\x76\145\x20\x6f\x75\164\40\157\x66\40\x72\141\x6e\147\145");
        return false;
        p0:
        return $this->_exponentiate($gs);
    }
    function _rsasp1($ex)
    {
        if (!($ex->compare($this->zero) < 0 || $ex->compare($this->modulus) > 0)) {
            goto zo;
        }
        user_error("\115\145\x73\163\141\x67\145\x20\162\x65\x70\162\x65\163\145\156\x74\141\164\x69\x76\x65\x20\157\165\164\x20\157\146\x20\162\141\156\147\145");
        return false;
        zo:
        return $this->_exponentiate($ex);
    }
    function _rsavp1($dw)
    {
        if (!($dw->compare($this->zero) < 0 || $dw->compare($this->modulus) > 0)) {
            goto J8;
        }
        user_error("\x53\151\147\x6e\141\164\x75\162\145\40\x72\x65\160\x72\145\163\x65\x6e\164\141\164\151\166\x65\40\x6f\165\x74\x20\x6f\x66\x20\x72\x61\156\x67\x65");
        return false;
        J8:
        return $this->_exponentiate($dw);
    }
    function _mgf1($vM, $Uq)
    {
        $wW = '';
        $SM = ceil($Uq / $this->mgfHLen);
        $YK = 0;
        JZ:
        if (!($YK < $SM)) {
            goto tz;
        }
        $gs = pack("\x4e", $YK);
        $wW .= $this->mgfHash->hash($vM . $gs);
        OD:
        $YK++;
        goto JZ;
        tz:
        return substr($wW, 0, $Uq);
    }
    function _rsaes_oaep_encrypt($ex, $SJ = '')
    {
        $F0 = strlen($ex);
        if (!($F0 > $this->k - 2 * $this->hLen - 2)) {
            goto df;
        }
        user_error("\115\145\163\x73\x61\x67\145\x20\164\157\x6f\x20\154\157\x6e\x67");
        return false;
        df:
        $He = $this->hash->hash($SJ);
        $wc = str_repeat(chr(0), $this->k - $F0 - 2 * $this->hLen - 2);
        $Za = $He . $wc . chr(1) . $ex;
        $Jc = crypt_random_string($this->hLen);
        $pZ = $this->_mgf1($Jc, $this->k - $this->hLen - 1);
        $ip = $Za ^ $pZ;
        $VT = $this->_mgf1($ip, $this->hLen);
        $TN = $Jc ^ $VT;
        $CA = chr(0) . $TN . $ip;
        $ex = $this->_os2ip($CA);
        $gs = $this->_rsaep($ex);
        $gs = $this->_i2osp($gs, $this->k);
        return $gs;
    }
    function _rsaes_oaep_decrypt($gs, $SJ = '')
    {
        if (!(strlen($gs) != $this->k || $this->k < 2 * $this->hLen + 2)) {
            goto l1;
        }
        user_error("\104\145\143\162\x79\x70\x74\x69\x6f\156\x20\x65\162\162\x6f\162");
        return false;
        l1:
        $gs = $this->_os2ip($gs);
        $ex = $this->_rsadp($gs);
        if (!($ex === false)) {
            goto WE;
        }
        user_error("\104\x65\x63\x72\171\160\164\x69\157\156\x20\145\162\162\x6f\162");
        return false;
        WE:
        $CA = $this->_i2osp($ex, $this->k);
        $He = $this->hash->hash($SJ);
        $h6 = ord($CA[0]);
        $TN = substr($CA, 1, $this->hLen);
        $ip = substr($CA, $this->hLen + 1);
        $VT = $this->_mgf1($ip, $this->hLen);
        $Jc = $TN ^ $VT;
        $pZ = $this->_mgf1($Jc, $this->k - $this->hLen - 1);
        $Za = $ip ^ $pZ;
        $yR = substr($Za, 0, $this->hLen);
        $ex = substr($Za, $this->hLen);
        if ($this->_equals($He, $yR)) {
            goto U1;
        }
        user_error("\104\x65\143\162\171\160\x74\x69\157\156\40\145\x72\x72\157\x72");
        return false;
        U1:
        $ex = ltrim($ex, chr(0));
        if (!(ord($ex[0]) != 1)) {
            goto Rv;
        }
        user_error("\104\145\x63\162\x79\x70\x74\151\x6f\x6e\x20\x65\162\x72\157\162");
        return false;
        Rv:
        return substr($ex, 1);
    }
    function _raw_encrypt($ex)
    {
        $o_ = $this->_os2ip($ex);
        $o_ = $this->_rsaep($o_);
        return $this->_i2osp($o_, $this->k);
    }
    function _rsaes_pkcs1_v1_5_encrypt($ex)
    {
        $F0 = strlen($ex);
        if (!($F0 > $this->k - 11)) {
            goto wv;
        }
        user_error("\115\x65\x73\x73\x61\x67\145\40\x74\157\x6f\x20\154\x6f\x6e\x67");
        return false;
        wv:
        $nB = $this->k - $F0 - 3;
        $wc = '';
        u_:
        if (!(strlen($wc) != $nB)) {
            goto ba;
        }
        $o_ = crypt_random_string($nB - strlen($wc));
        $o_ = str_replace("\0", '', $o_);
        $wc .= $o_;
        goto u_;
        ba:
        $uk = 2;
        if (!(defined("\103\122\x59\x50\124\x5f\x52\x53\101\137\120\x4b\x43\x53\x31\x35\x5f\x43\117\x4d\x50\101\124") && (!isset($this->publicExponent) || $this->exponent !== $this->publicExponent))) {
            goto YF;
        }
        $uk = 1;
        $wc = str_repeat("\377", $nB);
        YF:
        $CA = chr(0) . chr($uk) . $wc . chr(0) . $ex;
        $ex = $this->_os2ip($CA);
        $gs = $this->_rsaep($ex);
        $gs = $this->_i2osp($gs, $this->k);
        return $gs;
    }
    function _rsaes_pkcs1_v1_5_decrypt($gs)
    {
        if (!(strlen($gs) != $this->k)) {
            goto iw;
        }
        user_error("\104\145\143\x72\x79\x70\x74\151\x6f\156\x20\145\162\x72\x6f\x72");
        return false;
        iw:
        $gs = $this->_os2ip($gs);
        $ex = $this->_rsadp($gs);
        if (!($ex === false)) {
            goto Je;
        }
        user_error("\104\x65\x63\162\x79\x70\x74\x69\x6f\156\x20\145\x72\162\x6f\x72");
        return false;
        Je:
        $CA = $this->_i2osp($ex, $this->k);
        if (!(ord($CA[0]) != 0 || ord($CA[1]) > 2)) {
            goto RF;
        }
        user_error("\x44\145\x63\x72\x79\x70\x74\151\x6f\156\40\145\x72\162\157\x72");
        return false;
        RF:
        $wc = substr($CA, 2, strpos($CA, chr(0), 2) - 2);
        $ex = substr($CA, strlen($wc) + 3);
        if (!(strlen($wc) < 8)) {
            goto vq;
        }
        user_error("\x44\145\x63\162\x79\160\164\151\x6f\x6e\40\x65\162\x72\157\162");
        return false;
        vq:
        return $ex;
    }
    function _emsa_pss_encode($ex, $fg)
    {
        $J9 = $fg + 1 >> 3;
        $aa = $this->sLen !== null ? $this->sLen : $this->hLen;
        $eC = $this->hash->hash($ex);
        if (!($J9 < $this->hLen + $aa + 2)) {
            goto w_;
        }
        user_error("\x45\156\x63\157\144\x69\156\147\x20\145\162\162\157\162");
        return false;
        w_:
        $XX = crypt_random_string($aa);
        $rq = "\0\0\x0\x0\0\0\x0\x0" . $eC . $XX;
        $Si = $this->hash->hash($rq);
        $wc = str_repeat(chr(0), $J9 - $aa - $this->hLen - 2);
        $Za = $wc . chr(1) . $XX;
        $pZ = $this->_mgf1($Si, $J9 - $this->hLen - 1);
        $ip = $Za ^ $pZ;
        $ip[0] = ~chr(0xff << ($fg & 7)) & $ip[0];
        $CA = $ip . $Si . chr(0xbc);
        return $CA;
    }
    function _emsa_pss_verify($ex, $CA, $fg)
    {
        $J9 = $fg + 1 >> 3;
        $aa = $this->sLen !== null ? $this->sLen : $this->hLen;
        $eC = $this->hash->hash($ex);
        if (!($J9 < $this->hLen + $aa + 2)) {
            goto Hc;
        }
        return false;
        Hc:
        if (!($CA[strlen($CA) - 1] != chr(0xbc))) {
            goto Us;
        }
        return false;
        Us:
        $ip = substr($CA, 0, -$this->hLen - 1);
        $Si = substr($CA, -$this->hLen - 1, $this->hLen);
        $o_ = chr(0xff << ($fg & 7));
        if (!((~$ip[0] & $o_) != $o_)) {
            goto kn;
        }
        return false;
        kn:
        $pZ = $this->_mgf1($Si, $J9 - $this->hLen - 1);
        $Za = $ip ^ $pZ;
        $Za[0] = ~chr(0xff << ($fg & 7)) & $Za[0];
        $o_ = $J9 - $this->hLen - $aa - 2;
        if (!(substr($Za, 0, $o_) != str_repeat(chr(0), $o_) || ord($Za[$o_]) != 1)) {
            goto s9;
        }
        return false;
        s9:
        $XX = substr($Za, $o_ + 1);
        $rq = "\0\x0\x0\x0\x0\x0\x0\0" . $eC . $XX;
        $ci = $this->hash->hash($rq);
        return $this->_equals($Si, $ci);
    }
    function _rsassa_pss_sign($ex)
    {
        $CA = $this->_emsa_pss_encode($ex, 8 * $this->k - 1);
        $ex = $this->_os2ip($CA);
        $dw = $this->_rsasp1($ex);
        $dw = $this->_i2osp($dw, $this->k);
        return $dw;
    }
    function _rsassa_pss_verify($ex, $dw)
    {
        if (!(strlen($dw) != $this->k)) {
            goto UB;
        }
        user_error("\111\156\166\x61\154\x69\x64\x20\x73\151\147\x6e\141\164\165\x72\145");
        return false;
        UB:
        $oe = 8 * $this->k;
        $y0 = $this->_os2ip($dw);
        $rq = $this->_rsavp1($y0);
        if (!($rq === false)) {
            goto lf;
        }
        user_error("\x49\x6e\x76\x61\154\151\144\x20\x73\x69\x67\156\x61\164\x75\x72\145");
        return false;
        lf:
        $CA = $this->_i2osp($rq, $oe >> 3);
        if (!($CA === false)) {
            goto u8;
        }
        user_error("\111\x6e\166\141\154\151\x64\40\163\151\147\x6e\x61\x74\165\x72\145");
        return false;
        u8:
        return $this->_emsa_pss_verify($ex, $CA, $oe - 1);
    }
    function _emsa_pkcs1_v1_5_encode($ex, $J9)
    {
        $Si = $this->hash->hash($ex);
        if (!($Si === false)) {
            goto Oe;
        }
        return false;
        Oe:
        switch ($this->hashName) {
            case "\x6d\144\62":
                $wW = pack("\110\x2a", "\x33\x30\62\60\x33\x30\60\x63\60\x36\60\x38\x32\x61\x38\x36\64\x38\70\66\146\67\60\x64\60\x32\60\x32\x30\65\60\x30\60\x34\61\60");
                goto ry;
            case "\155\x64\65":
                $wW = pack("\x48\x2a", "\x33\x30\62\x30\63\x30\60\143\x30\x36\60\x38\x32\141\x38\66\64\70\x38\66\146\x37\60\x64\60\62\60\x35\x30\65\x30\60\60\x34\61\x30");
                goto ry;
            case "\x73\x68\141\61":
                $wW = pack("\110\x2a", "\63\60\x32\x31\x33\60\60\71\x30\x36\60\65\62\x62\60\x65\60\63\x30\62\61\x61\60\x35\x30\x30\x30\x34\61\x34");
                goto ry;
            case "\x73\x68\x61\x32\x35\66":
                $wW = pack("\110\x2a", "\x33\60\x33\x31\63\x30\x30\x64\60\66\x30\x39\x36\60\70\66\64\x38\x30\61\x36\65\x30\x33\60\64\60\62\60\x31\60\x35\60\60\x30\x34\x32\x30");
                goto ry;
            case "\163\x68\x61\63\x38\x34":
                $wW = pack("\x48\x2a", "\x33\x30\64\61\63\x30\x30\144\x30\x36\x30\71\x36\60\70\x36\x34\70\x30\61\x36\65\x30\63\x30\x34\x30\x32\x30\x32\60\x35\60\x30\x30\x34\63\x30");
                goto ry;
            case "\163\x68\x61\x35\x31\x32":
                $wW = pack("\x48\52", "\63\60\x35\x31\x33\x30\60\144\60\66\x30\71\x36\x30\x38\x36\x34\70\x30\x31\x36\x35\60\x33\x30\x34\x30\62\x30\63\x30\65\60\60\60\x34\64\60");
        }
        Lo:
        ry:
        $wW .= $Si;
        $xQ = strlen($wW);
        if (!($J9 < $xQ + 11)) {
            goto lj;
        }
        user_error("\x49\156\164\x65\x6e\x64\145\144\x20\x65\156\x63\157\144\145\x64\x20\155\x65\x73\163\x61\x67\145\x20\x6c\x65\x6e\x67\x74\150\40\x74\157\157\x20\163\x68\x6f\x72\x74");
        return false;
        lj:
        $wc = str_repeat(chr(0xff), $J9 - $xQ - 3);
        $CA = "\x0\x1{$wc}\x0{$wW}";
        return $CA;
    }
    function _rsassa_pkcs1_v1_5_sign($ex)
    {
        $CA = $this->_emsa_pkcs1_v1_5_encode($ex, $this->k);
        if (!($CA === false)) {
            goto YK;
        }
        user_error("\x52\x53\101\x20\155\x6f\144\165\x6c\x75\x73\40\164\x6f\157\x20\x73\150\157\162\x74");
        return false;
        YK:
        $ex = $this->_os2ip($CA);
        $dw = $this->_rsasp1($ex);
        $dw = $this->_i2osp($dw, $this->k);
        return $dw;
    }
    function _rsassa_pkcs1_v1_5_verify($ex, $dw)
    {
        if (!(strlen($dw) != $this->k)) {
            goto pD;
        }
        user_error("\111\156\166\141\154\x69\144\40\x73\151\147\156\141\x74\x75\x72\145");
        return false;
        pD:
        $dw = $this->_os2ip($dw);
        $rq = $this->_rsavp1($dw);
        if (!($rq === false)) {
            goto j_;
        }
        user_error("\x49\x6e\x76\141\x6c\x69\144\x20\x73\x69\147\x6e\x61\x74\165\x72\x65");
        return false;
        j_:
        $CA = $this->_i2osp($rq, $this->k);
        if (!($CA === false)) {
            goto lH;
        }
        user_error("\x49\156\x76\x61\x6c\151\144\x20\x73\x69\x67\156\x61\x74\x75\162\x65");
        return false;
        lH:
        $CT = $this->_emsa_pkcs1_v1_5_encode($ex, $this->k);
        if (!($CT === false)) {
            goto Hq;
        }
        user_error("\122\x53\101\x20\155\157\144\165\154\165\x73\x20\x74\x6f\x6f\x20\163\x68\157\162\164");
        return false;
        Hq:
        return $this->_equals($CA, $CT);
    }
    function setEncryptionMode($fj)
    {
        $this->encryptionMode = $fj;
    }
    function setSignatureMode($fj)
    {
        $this->signatureMode = $fj;
    }
    function setComment($Wh)
    {
        $this->comment = $Wh;
    }
    function getComment()
    {
        return $this->comment;
    }
    function encrypt($Eg)
    {
        switch ($this->encryptionMode) {
            case CRYPT_RSA_ENCRYPTION_NONE:
                $Eg = str_split($Eg, $this->k);
                $Ld = '';
                foreach ($Eg as $ex) {
                    $Ld .= $this->_raw_encrypt($ex);
                    yR:
                }
                lE:
                return $Ld;
            case CRYPT_RSA_ENCRYPTION_PKCS1:
                $k9 = $this->k - 11;
                if (!($k9 <= 0)) {
                    goto Cz;
                }
                return false;
                Cz:
                $Eg = str_split($Eg, $k9);
                $Ld = '';
                foreach ($Eg as $ex) {
                    $Ld .= $this->_rsaes_pkcs1_v1_5_encrypt($ex);
                    CY:
                }
                iQ:
                return $Ld;
            default:
                $k9 = $this->k - 2 * $this->hLen - 2;
                if (!($k9 <= 0)) {
                    goto Xt;
                }
                return false;
                Xt:
                $Eg = str_split($Eg, $k9);
                $Ld = '';
                foreach ($Eg as $ex) {
                    $Ld .= $this->_rsaes_oaep_encrypt($ex);
                    DT:
                }
                Rt:
                return $Ld;
        }
        L_:
        bV:
    }
    function decrypt($Ld)
    {
        if (!($this->k <= 0)) {
            goto cx;
        }
        return false;
        cx:
        $Ld = str_split($Ld, $this->k);
        $Ld[count($Ld) - 1] = str_pad($Ld[count($Ld) - 1], $this->k, chr(0), STR_PAD_LEFT);
        $Eg = '';
        switch ($this->encryptionMode) {
            case CRYPT_RSA_ENCRYPTION_NONE:
                $FD = "\x5f\x72\141\x77\137\145\156\x63\162\171\160\164";
                goto jI;
            case CRYPT_RSA_ENCRYPTION_PKCS1:
                $FD = "\x5f\x72\163\x61\145\x73\137\160\x6b\143\163\x31\x5f\166\61\x5f\x35\137\x64\145\143\162\171\160\164";
                goto jI;
            default:
                $FD = "\x5f\x72\x73\x61\145\x73\137\x6f\141\145\x70\x5f\144\x65\x63\x72\171\x70\x74";
        }
        bO:
        jI:
        foreach ($Ld as $gs) {
            $o_ = $this->{$FD}($gs);
            if (!($o_ === false)) {
                goto C_;
            }
            return false;
            C_:
            $Eg .= $o_;
            JL:
        }
        Yk:
        return $Eg;
    }
    function sign($Il)
    {
        if (!(empty($this->modulus) || empty($this->exponent))) {
            goto dF;
        }
        return false;
        dF:
        switch ($this->signatureMode) {
            case CRYPT_RSA_SIGNATURE_PKCS1:
                return $this->_rsassa_pkcs1_v1_5_sign($Il);
            default:
                return $this->_rsassa_pss_sign($Il);
        }
        eS:
        Pf:
    }
    function verify($Il, $iX)
    {
        if (!(empty($this->modulus) || empty($this->exponent))) {
            goto ew;
        }
        return false;
        ew:
        switch ($this->signatureMode) {
            case CRYPT_RSA_SIGNATURE_PKCS1:
                return $this->_rsassa_pkcs1_v1_5_verify($Il, $iX);
            default:
                return $this->_rsassa_pss_verify($Il, $iX);
        }
        c1:
        ap:
    }
    function _extractBER($xR)
    {
        $o_ = preg_replace("\43\x2e\x2a\77\136\x2d\53\x5b\x5e\x2d\x5d\x2b\x2d\53\133\x5c\x72\134\x6e\x20\135\52\44\x23\155\163", '', $xR, 1);
        $o_ = preg_replace("\43\55\53\x5b\136\55\135\53\x2d\x2b\43", '', $o_);
        $o_ = str_replace(array("\15", "\xa", "\40"), '', $o_);
        $o_ = preg_match("\43\x5e\133\x61\55\172\101\55\x5a\134\x64\x2f\53\135\x2a\75\173\60\54\62\175\x24\x23", $o_) ? base64_decode($o_) : false;
        return $o_ != false ? $o_ : $xR;
    }
}
