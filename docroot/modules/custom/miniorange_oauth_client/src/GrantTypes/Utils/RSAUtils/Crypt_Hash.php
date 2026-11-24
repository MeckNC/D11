<?php


namespace Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils;

use Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Math\Math_BigInteger;
define("\x43\x52\131\x50\124\137\x48\101\x53\110\x5f\x4d\117\104\105\x5f\111\x4e\x54\x45\x52\x4e\101\114", 1);
define("\103\122\x59\x50\124\x5f\110\101\x53\110\137\x4d\117\x44\105\x5f\x4d\x48\x41\x53\110", 2);
define("\103\122\131\x50\x54\137\x48\101\123\x48\x5f\x4d\117\104\x45\137\110\101\123\110", 3);
class Crypt_Hash
{
    var $hashParam;
    var $b;
    var $l = false;
    var $hash;
    var $key = false;
    var $opad;
    var $ipad;
    function __construct($VP = "\x73\x68\141\61")
    {
        if (defined("\103\122\131\120\x54\x5f\110\101\123\x48\x5f\115\117\104\105")) {
            goto jD;
        }
        switch (true) {
            case extension_loaded("\150\x61\x73\150"):
                define("\103\x52\131\x50\x54\137\110\x41\x53\110\137\x4d\x4f\104\x45", CRYPT_HASH_MODE_HASH);
                goto bY;
            case extension_loaded("\x6d\150\141\x73\150"):
                define("\103\122\x59\120\x54\137\110\101\123\110\137\x4d\x4f\x44\x45", CRYPT_HASH_MODE_MHASH);
                goto bY;
            default:
                define("\103\x52\x59\x50\124\137\110\101\x53\110\137\x4d\117\x44\x45", CRYPT_HASH_MODE_INTERNAL);
        }
        wT:
        bY:
        jD:
        $this->setHash($VP);
    }
    function Crypt_Hash($VP = "\x73\x68\x61\61")
    {
        $this->__construct($VP);
    }
    function setKey($T1 = false)
    {
        $this->key = $T1;
    }
    function getHash()
    {
        return $this->hashParam;
    }
    function setHash($VP)
    {
        $this->hashParam = $VP = strtolower($VP);
        switch ($VP) {
            case "\x6d\x64\x35\x2d\71\66":
            case "\163\x68\x61\61\55\x39\66":
            case "\x73\150\141\62\x35\x36\x2d\71\66":
            case "\163\150\141\65\61\x32\55\71\66":
                $VP = substr($VP, 0, -3);
                $this->l = 12;
                goto Hf;
            case "\x6d\x64\x32":
            case "\x6d\144\65":
                $this->l = 16;
                goto Hf;
            case "\x73\x68\141\61":
                $this->l = 20;
                goto Hf;
            case "\x73\x68\x61\62\x35\x36":
                $this->l = 32;
                goto Hf;
            case "\x73\x68\141\x33\x38\x34":
                $this->l = 48;
                goto Hf;
            case "\163\150\141\65\x31\x32":
                $this->l = 64;
        }
        HM:
        Hf:
        switch ($VP) {
            case "\x6d\x64\62":
                $fj = CRYPT_HASH_MODE == CRYPT_HASH_MODE_HASH && in_array("\x6d\144\62", hash_algos()) ? CRYPT_HASH_MODE_HASH : CRYPT_HASH_MODE_INTERNAL;
                goto DH;
            case "\163\x68\141\x33\70\64":
            case "\163\150\x61\65\61\x32":
                $fj = CRYPT_HASH_MODE == CRYPT_HASH_MODE_MHASH ? CRYPT_HASH_MODE_INTERNAL : CRYPT_HASH_MODE;
                goto DH;
            default:
                $fj = CRYPT_HASH_MODE;
        }
        NI:
        DH:
        switch ($fj) {
            case CRYPT_HASH_MODE_MHASH:
                switch ($VP) {
                    case "\155\x64\65":
                        $this->hash = MHASH_MD5;
                        goto Df;
                    case "\163\x68\141\x32\65\x36":
                        $this->hash = MHASH_SHA256;
                        goto Df;
                    case "\x73\x68\141\x31":
                    default:
                        $this->hash = MHASH_SHA1;
                }
                ge:
                Df:
                return;
            case CRYPT_HASH_MODE_HASH:
                switch ($VP) {
                    case "\x6d\x64\x35":
                        $this->hash = "\x6d\144\65";
                        return;
                    case "\x6d\144\x32":
                    case "\163\150\141\x32\65\66":
                    case "\x73\x68\x61\63\x38\64":
                    case "\x73\x68\141\x35\61\62":
                        $this->hash = $VP;
                        return;
                    case "\x73\150\x61\61":
                    default:
                        $this->hash = "\163\x68\x61\x31";
                }
                pY:
                PO:
                return;
        }
        Oh:
        tN:
        switch ($VP) {
            case "\x6d\x64\62":
                $this->b = 16;
                $this->hash = array($this, "\137\155\144\x32");
                goto ja;
            case "\155\144\x35":
                $this->b = 64;
                $this->hash = array($this, "\137\155\144\x35");
                goto ja;
            case "\x73\x68\141\62\x35\x36":
                $this->b = 64;
                $this->hash = array($this, "\x5f\x73\150\141\62\x35\66");
                goto ja;
            case "\163\x68\141\63\x38\64":
            case "\x73\x68\x61\x35\x31\62":
                $this->b = 128;
                $this->hash = array($this, "\137\163\150\141\x35\61\62");
                goto ja;
            case "\163\150\x61\61":
            default:
                $this->b = 64;
                $this->hash = array($this, "\137\x73\x68\141\61");
        }
        bm:
        ja:
        $this->ipad = str_repeat(chr(0x36), $this->b);
        $this->opad = str_repeat(chr(0x5c), $this->b);
    }
    function hash($tm)
    {
        $fj = is_array($this->hash) ? CRYPT_HASH_MODE_INTERNAL : CRYPT_HASH_MODE;
        if (!empty($this->key) || is_string($this->key)) {
            goto qS;
        }
        switch ($fj) {
            case CRYPT_HASH_MODE_MHASH:
                $es = hash_hmac($this->hash, $tm, $this->key, true);
                goto Qn;
            case CRYPT_HASH_MODE_HASH:
                $es = hash($this->hash, $tm, true);
                goto Qn;
            case CRYPT_HASH_MODE_INTERNAL:
                $es = call_user_func($this->hash, $tm);
        }
        Bs:
        Qn:
        goto Cv;
        qS:
        switch ($fj) {
            case CRYPT_HASH_MODE_MHASH:
                $es = hash_hmac($this->hash, $tm, $this->key, true);
                goto IL;
            case CRYPT_HASH_MODE_HASH:
                $es = hash($this->hash, $tm, true);
                goto IL;
            case CRYPT_HASH_MODE_INTERNAL:
                $T1 = strlen($this->key) > $this->b ? call_user_func($this->hash, $this->key) : $this->key;
                $T1 = str_pad($T1, $this->b, chr(0));
                $o_ = $this->ipad ^ $T1;
                $o_ .= $tm;
                $o_ = call_user_func($this->hash, $o_);
                $es = $this->opad ^ $T1;
                $es .= $o_;
                $es = call_user_func($this->hash, $es);
        }
        eI:
        IL:
        Cv:
        return substr($es, 0, $this->l);
    }
    function getLength()
    {
        return $this->l;
    }
    function _md5($ex)
    {
        return pack("\110\52", md5($ex));
    }
    function _sha1($ex)
    {
        return pack("\110\52", sha1($ex));
    }
    function _md2($ex)
    {
        static $dw = array(41, 46, 67, 201, 162, 216, 124, 1, 61, 54, 84, 161, 236, 240, 6, 19, 98, 167, 5, 243, 192, 199, 115, 140, 152, 147, 43, 217, 188, 76, 130, 202, 30, 155, 87, 60, 253, 212, 224, 22, 103, 66, 111, 24, 138, 23, 229, 18, 190, 78, 196, 214, 218, 158, 222, 73, 160, 251, 245, 142, 187, 47, 238, 122, 169, 104, 121, 145, 21, 178, 7, 63, 148, 194, 16, 137, 11, 34, 95, 33, 128, 127, 93, 154, 90, 144, 50, 39, 53, 62, 204, 231, 191, 247, 151, 3, 255, 25, 48, 179, 72, 165, 181, 209, 215, 94, 146, 42, 172, 86, 170, 198, 79, 184, 56, 210, 150, 164, 125, 182, 118, 252, 107, 226, 156, 116, 4, 241, 69, 157, 112, 89, 100, 113, 135, 32, 134, 91, 207, 101, 230, 45, 168, 2, 27, 96, 37, 173, 174, 176, 185, 246, 28, 70, 97, 105, 52, 64, 126, 15, 85, 71, 163, 35, 221, 81, 175, 58, 195, 92, 249, 206, 186, 197, 234, 38, 44, 83, 13, 110, 133, 40, 132, 9, 211, 223, 205, 244, 65, 129, 77, 82, 106, 220, 55, 200, 108, 193, 171, 250, 36, 225, 123, 8, 12, 189, 177, 74, 120, 136, 149, 139, 227, 99, 232, 109, 233, 203, 213, 254, 59, 0, 29, 57, 242, 239, 183, 14, 102, 88, 208, 228, 166, 119, 114, 248, 235, 117, 75, 10, 49, 68, 80, 180, 143, 237, 31, 26, 219, 153, 141, 51, 159, 17, 131, 20);
        $E7 = 16 - (strlen($ex) & 0xf);
        $ex .= str_repeat(chr($E7), $E7);
        $k9 = strlen($ex);
        $gs = str_repeat(chr(0), 16);
        $SJ = chr(0);
        $YK = 0;
        IW:
        if (!($YK < $k9)) {
            goto m2;
        }
        $dh = 0;
        Yi:
        if (!($dh < 16)) {
            goto Vf;
        }
        $gs[$dh] = chr($dw[ord($ex[$YK + $dh] ^ $SJ)] ^ ord($gs[$dh]));
        $SJ = $gs[$dh];
        I_:
        $dh++;
        goto Yi;
        Vf:
        iq:
        $YK += 16;
        goto IW;
        m2:
        $ex .= $gs;
        $k9 += 16;
        $Vl = str_repeat(chr(0), 48);
        $YK = 0;
        KS:
        if (!($YK < $k9)) {
            goto Z3;
        }
        $dh = 0;
        kf:
        if (!($dh < 16)) {
            goto M3;
        }
        $Vl[$dh + 16] = $ex[$YK + $dh];
        $Vl[$dh + 32] = $Vl[$dh + 16] ^ $Vl[$dh];
        Jm:
        $dh++;
        goto kf;
        M3:
        $wW = chr(0);
        $dh = 0;
        Sy:
        if (!($dh < 18)) {
            goto ia;
        }
        $Km = 0;
        e6:
        if (!($Km < 48)) {
            goto QN;
        }
        $Vl[$Km] = $wW = $Vl[$Km] ^ chr($dw[ord($wW)]);
        KT:
        $Km++;
        goto e6;
        QN:
        $wW = chr(ord($wW) + $dh);
        FD:
        $dh++;
        goto Sy;
        ia:
        fx:
        $YK += 16;
        goto KS;
        Z3:
        return substr($Vl, 0, 16);
    }
    function _sha256($ex)
    {
        if (!extension_loaded("\x73\165\150\x6f\163\151\156")) {
            goto k7;
        }
        return pack("\x48\52", sha256($ex));
        k7:
        $VP = array(0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19);
        static $Km = array(0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5, 0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174, 0xe49b69c1, 0xefbe4786, 0xfc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da, 0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x6ca6351, 0x14292967, 0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85, 0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070, 0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3, 0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2);
        $k9 = strlen($ex);
        $ex .= str_repeat(chr(0), 64 - ($k9 + 8 & 0x3f));
        $ex[$k9] = chr(0x80);
        $ex .= pack("\x4e\62", 0, $k9 << 3);
        $As = str_split($ex, 64);
        foreach ($As as $cX) {
            $zJ = array();
            $YK = 0;
            gU:
            if (!($YK < 16)) {
                goto JP;
            }
            extract(unpack("\116\x74\x65\x6d\160", $this->_string_shift($cX, 4)));
            $zJ[] = $o_;
            VR:
            $YK++;
            goto gU;
            JP:
            $YK = 16;
            wQ:
            if (!($YK < 64)) {
                goto N8;
            }
            $Mc = $this->_rightRotate($zJ[$YK - 15], 7) ^ $this->_rightRotate($zJ[$YK - 15], 18) ^ $this->_rightShift($zJ[$YK - 15], 3);
            $lH = $this->_rightRotate($zJ[$YK - 2], 17) ^ $this->_rightRotate($zJ[$YK - 2], 19) ^ $this->_rightShift($zJ[$YK - 2], 10);
            $zJ[$YK] = $this->_add($zJ[$YK - 16], $Mc, $zJ[$YK - 7], $lH);
            WD:
            $YK++;
            goto wQ;
            N8:
            list($Ll, $g2, $gs, $eT, $aV, $ct, $I6, $Si) = $VP;
            $YK = 0;
            XR:
            if (!($YK < 64)) {
                goto Ci;
            }
            $Mc = $this->_rightRotate($Ll, 2) ^ $this->_rightRotate($Ll, 13) ^ $this->_rightRotate($Ll, 22);
            $WN = $Ll & $g2 ^ $Ll & $gs ^ $g2 & $gs;
            $Xd = $this->_add($Mc, $WN);
            $lH = $this->_rightRotate($aV, 6) ^ $this->_rightRotate($aV, 11) ^ $this->_rightRotate($aV, 25);
            $WG = $aV & $ct ^ $this->_not($aV) & $I6;
            $uM = $this->_add($Si, $lH, $WG, $Km[$YK], $zJ[$YK]);
            $Si = $I6;
            $I6 = $ct;
            $ct = $aV;
            $aV = $this->_add($eT, $uM);
            $eT = $gs;
            $gs = $g2;
            $g2 = $Ll;
            $Ll = $this->_add($uM, $Xd);
            ua:
            $YK++;
            goto XR;
            Ci:
            $VP = array($this->_add($VP[0], $Ll), $this->_add($VP[1], $g2), $this->_add($VP[2], $gs), $this->_add($VP[3], $eT), $this->_add($VP[4], $aV), $this->_add($VP[5], $ct), $this->_add($VP[6], $I6), $this->_add($VP[7], $Si));
            ax:
        }
        GA:
        return pack("\116\70", $VP[0], $VP[1], $VP[2], $VP[3], $VP[4], $VP[5], $VP[6], $VP[7]);
    }
    function _sha512($ex)
    {
        if (class_exists("\115\x61\x74\150\137\x42\151\147\x49\156\164\145\147\145\162")) {
            goto NR;
        }
        include_once "\115\141\164\x68\137\x42\x69\x67\111\x6e\164\x65\147\145\162\x2e\x70\150\x70";
        NR:
        static $px, $w3, $Km;
        if (isset($Km)) {
            goto Vc;
        }
        $px = array("\143\142\x62\142\71\x64\x35\144\143\61\x30\x35\x39\x65\144\70", "\66\x32\71\141\62\x39\62\x61\x33\66\x37\x63\144\65\x30\67", "\71\x31\65\x39\x30\61\65\141\x33\60\67\60\x64\144\61\x37", "\x31\x35\x32\146\145\x63\144\70\x66\67\x30\x65\65\x39\63\71", "\66\x37\63\x33\62\x36\x36\x37\x66\x66\x63\60\60\x62\x33\x31", "\70\145\142\64\64\x61\70\x37\x36\70\65\70\61\x35\x31\x31", "\x64\142\x30\143\62\x65\x30\144\x36\64\146\x39\70\146\141\x37", "\x34\x37\x62\x35\x34\x38\x31\x64\x62\145\x66\141\x34\146\x61\64");
        $w3 = array("\66\x61\x30\x39\x65\66\x36\x37\146\63\x62\143\143\71\x30\70", "\142\x62\x36\67\x61\x65\70\x35\70\x34\x63\x61\x61\x37\63\142", "\x33\x63\66\x65\146\x33\67\x32\146\145\71\x34\146\x38\62\142", "\141\x35\x34\146\146\x35\x33\x61\x35\x66\x31\144\63\x36\146\x31", "\x35\61\60\x65\x35\x32\67\146\141\144\145\66\x38\62\x64\x31", "\71\x62\60\x35\66\x38\70\x63\x32\x62\x33\x65\66\x63\x31\x66", "\x31\x66\70\x33\144\71\141\x62\x66\x62\x34\61\142\144\x36\142", "\x35\x62\x65\x30\143\144\x31\x39\61\x33\x37\x65\x32\61\x37\x39");
        $YK = 0;
        gb:
        if (!($YK < 8)) {
            goto Vd;
        }
        $px[$YK] = new Math_BigInteger($px[$YK], 16);
        $px[$YK]->setPrecision(64);
        $w3[$YK] = new Math_BigInteger($w3[$YK], 16);
        $w3[$YK]->setPrecision(64);
        Lm:
        $YK++;
        goto gb;
        Vd:
        $Km = array("\64\62\x38\x61\x32\x66\71\70\144\x37\x32\70\x61\145\x32\x32", "\67\x31\63\67\x34\64\x39\61\x32\63\145\146\x36\65\x63\144", "\142\65\143\60\146\x62\143\x66\145\x63\x34\144\63\142\x32\146", "\145\x39\x62\x35\x64\142\x61\65\x38\61\70\x39\144\142\x62\143", "\x33\71\65\x36\143\x32\65\x62\146\x33\x34\70\142\65\63\70", "\65\71\146\x31\x31\x31\x66\x31\142\66\60\x35\x64\x30\61\71", "\x39\x32\63\146\70\x32\x61\64\141\x66\x31\x39\64\x66\x39\142", "\141\142\61\x63\x35\x65\x64\x35\x64\141\x36\144\70\x31\61\x38", "\x64\x38\60\67\141\x61\x39\70\141\x33\60\x33\60\62\x34\x32", "\x31\62\70\x33\65\142\x30\61\x34\65\x37\60\x36\x66\x62\x65", "\x32\x34\x33\61\x38\x35\142\x65\64\x65\145\64\142\x32\x38\x63", "\x35\x35\60\x63\x37\x64\x63\x33\x64\65\146\146\x62\64\x65\62", "\x37\62\142\x65\65\144\x37\x34\146\62\67\x62\x38\71\x36\x66", "\x38\60\x64\x65\142\61\146\x65\x33\142\61\x36\71\x36\142\61", "\71\x62\x64\x63\x30\66\x61\x37\62\x35\143\67\61\62\x33\x35", "\143\61\x39\x62\146\x31\x37\64\143\146\x36\x39\x32\x36\x39\64", "\145\64\71\142\66\71\x63\x31\71\145\x66\61\64\141\144\x32", "\145\146\x62\x65\x34\x37\70\x36\63\70\64\x66\62\x35\x65\63", "\60\x66\x63\61\x39\x64\x63\x36\x38\x62\70\143\x64\65\142\x35", "\62\x34\60\x63\x61\61\143\x63\67\67\141\x63\x39\x63\x36\x35", "\x32\144\x65\71\62\143\66\x66\65\71\62\x62\x30\62\67\x35", "\64\x61\x37\x34\70\64\141\141\66\145\x61\x36\145\64\70\x33", "\65\x63\x62\x30\141\x39\144\143\x62\x64\64\x31\146\142\x64\64", "\67\x36\146\71\70\x38\x64\x61\70\63\x31\x31\65\63\x62\x35", "\71\70\63\145\65\x31\x35\62\145\x65\66\66\144\x66\141\142", "\141\x38\63\x31\143\66\66\144\x32\x64\142\64\x33\62\61\x30", "\x62\60\60\63\62\x37\143\x38\x39\x38\146\142\x32\x31\63\146", "\x62\x66\65\x39\x37\x66\143\67\142\x65\x65\x66\x30\x65\145\64", "\143\66\x65\x30\60\x62\146\63\63\x64\x61\x38\70\146\x63\62", "\x64\x35\141\67\x39\61\64\67\x39\x33\x30\141\x61\67\x32\65", "\x30\66\x63\x61\x36\63\x35\x31\145\x30\60\63\x38\62\66\x66", "\61\64\x32\71\62\71\66\x37\60\141\60\145\x36\145\x37\60", "\62\x37\x62\67\x30\x61\x38\65\64\x36\144\x32\x32\146\x66\143", "\62\x65\61\142\62\x31\x33\x38\65\143\x32\x36\143\x39\x32\x36", "\64\x64\62\143\x36\x64\146\143\65\x61\143\x34\62\x61\145\x64", "\x35\x33\x33\x38\60\x64\61\x33\71\x64\71\x35\x62\x33\x64\x66", "\66\x35\60\x61\x37\63\65\64\70\142\141\146\66\63\144\145", "\x37\x36\x36\141\x30\141\x62\142\63\143\x37\x37\x62\62\141\x38", "\x38\61\143\x32\143\71\62\x65\64\67\x65\144\141\x65\145\x36", "\71\x32\67\62\62\143\70\x35\x31\x34\70\x32\63\x35\63\x62", "\141\x32\142\146\145\x38\141\61\x34\143\146\61\x30\63\66\x34", "\141\70\61\x61\66\x36\64\x62\x62\143\x34\x32\63\60\x30\61", "\143\62\64\142\x38\142\67\x30\x64\60\146\x38\x39\67\71\x31", "\143\x37\x36\143\x35\61\141\x33\60\x36\65\x34\142\145\63\60", "\144\x31\71\62\x65\x38\61\71\x64\x36\x65\146\x35\x32\x31\x38", "\144\x36\71\x39\60\x36\x32\64\65\65\x36\x35\x61\x39\x31\60", "\146\64\60\x65\63\65\x38\x35\65\67\67\x31\x32\60\62\141", "\x31\x30\x36\141\141\x30\67\x30\63\62\x62\x62\144\x31\x62\x38", "\x31\x39\x61\x34\143\x31\61\66\142\70\144\62\144\60\x63\x38", "\61\145\x33\67\66\143\x30\70\65\61\x34\x31\141\x62\65\x33", "\62\x37\64\x38\x37\x37\x34\143\x64\x66\70\x65\x65\142\71\x39", "\63\x34\142\60\x62\143\142\x35\145\61\x39\x62\x34\70\141\70", "\63\x39\61\143\x30\143\142\x33\x63\x35\x63\71\x35\x61\66\63", "\64\145\x64\70\x61\141\x34\x61\x65\x33\64\x31\70\141\x63\142", "\x35\x62\x39\x63\x63\x61\x34\x66\x37\x37\66\x33\x65\63\67\x33", "\x36\70\x32\145\66\x66\x66\x33\144\66\142\x32\x62\x38\x61\63", "\67\64\x38\146\x38\62\145\x65\x35\x64\145\x66\x62\x32\x66\x63", "\67\70\141\x35\x36\63\x36\x66\64\x33\61\67\62\146\x36\60", "\70\x34\x63\x38\x37\70\61\x34\x61\x31\146\x30\x61\x62\x37\62", "\70\143\x63\x37\x30\x32\x30\70\61\x61\x36\x34\x33\x39\x65\143", "\71\60\x62\145\146\146\x66\x61\62\x33\x36\63\x31\145\62\x38", "\141\64\x35\60\66\x63\145\x62\144\145\70\62\142\x64\145\71", "\142\145\146\x39\141\63\146\67\x62\62\143\x36\x37\71\61\65", "\143\x36\x37\61\67\70\146\62\x65\63\x37\x32\65\x33\62\x62", "\143\141\x32\67\63\x65\x63\145\x65\141\x32\x36\66\x31\71\143", "\144\61\x38\66\x62\x38\x63\67\62\x31\143\x30\x63\x32\x30\67", "\145\141\144\x61\x37\x64\144\x36\143\144\x65\60\145\142\x31\145", "\x66\x35\67\x64\64\146\x37\146\145\x65\66\145\144\61\67\x38", "\x30\66\x66\x30\66\x37\x61\x61\67\x32\61\67\x36\146\142\x61", "\x30\141\x36\63\x37\x64\x63\65\x61\62\143\x38\x39\x38\141\x36", "\x31\61\63\146\x39\70\60\64\x62\x65\146\71\60\144\x61\x65", "\x31\x62\x37\61\60\x62\x33\65\x31\63\x31\x63\x34\x37\61\142", "\62\x38\144\x62\x37\x37\146\65\x32\x33\60\64\67\x64\x38\x34", "\x33\x32\143\141\141\142\x37\x62\x34\60\x63\67\62\64\71\x33", "\x33\143\x39\145\x62\145\60\x61\61\x35\143\x39\142\x65\142\143", "\64\63\61\x64\x36\67\x63\x34\x39\x63\61\x30\60\x64\x34\143", "\64\x63\x63\x35\x64\64\x62\x65\143\142\x33\145\64\62\142\x36", "\x35\71\67\146\62\71\x39\143\146\143\x36\65\x37\x65\62\141", "\x35\146\x63\142\66\x66\x61\x62\63\141\x64\66\x66\141\x65\x63", "\x36\143\x34\x34\61\71\70\x63\64\141\64\x37\x35\70\61\x37");
        $YK = 0;
        pQ:
        if (!($YK < 80)) {
            goto RC;
        }
        $Km[$YK] = new Math_BigInteger($Km[$YK], 16);
        XZ:
        $YK++;
        goto pQ;
        RC:
        Vc:
        $VP = $this->l == 48 ? $px : $w3;
        $k9 = strlen($ex);
        $ex .= str_repeat(chr(0), 128 - ($k9 + 16 & 0x7f));
        $ex[$k9] = chr(0x80);
        $ex .= pack("\x4e\x34", 0, 0, 0, $k9 << 3);
        $As = str_split($ex, 128);
        foreach ($As as $cX) {
            $zJ = array();
            $YK = 0;
            I0:
            if (!($YK < 16)) {
                goto eh;
            }
            $o_ = new Math_BigInteger($this->_string_shift($cX, 8), 256);
            $o_->setPrecision(64);
            $zJ[] = $o_;
            dJ:
            $YK++;
            goto I0;
            eh:
            $YK = 16;
            Nl:
            if (!($YK < 80)) {
                goto YD;
            }
            $o_ = array($zJ[$YK - 15]->bitwise_rightRotate(1), $zJ[$YK - 15]->bitwise_rightRotate(8), $zJ[$YK - 15]->bitwise_rightShift(7));
            $Mc = $o_[0]->bitwise_xor($o_[1]);
            $Mc = $Mc->bitwise_xor($o_[2]);
            $o_ = array($zJ[$YK - 2]->bitwise_rightRotate(19), $zJ[$YK - 2]->bitwise_rightRotate(61), $zJ[$YK - 2]->bitwise_rightShift(6));
            $lH = $o_[0]->bitwise_xor($o_[1]);
            $lH = $lH->bitwise_xor($o_[2]);
            $zJ[$YK] = $zJ[$YK - 16]->copy();
            $zJ[$YK] = $zJ[$YK]->add($Mc);
            $zJ[$YK] = $zJ[$YK]->add($zJ[$YK - 7]);
            $zJ[$YK] = $zJ[$YK]->add($lH);
            yB:
            $YK++;
            goto Nl;
            YD:
            $Ll = $VP[0]->copy();
            $g2 = $VP[1]->copy();
            $gs = $VP[2]->copy();
            $eT = $VP[3]->copy();
            $aV = $VP[4]->copy();
            $ct = $VP[5]->copy();
            $I6 = $VP[6]->copy();
            $Si = $VP[7]->copy();
            $YK = 0;
            rX:
            if (!($YK < 80)) {
                goto ta;
            }
            $o_ = array($Ll->bitwise_rightRotate(28), $Ll->bitwise_rightRotate(34), $Ll->bitwise_rightRotate(39));
            $Mc = $o_[0]->bitwise_xor($o_[1]);
            $Mc = $Mc->bitwise_xor($o_[2]);
            $o_ = array($Ll->bitwise_and($g2), $Ll->bitwise_and($gs), $g2->bitwise_and($gs));
            $WN = $o_[0]->bitwise_xor($o_[1]);
            $WN = $WN->bitwise_xor($o_[2]);
            $Xd = $Mc->add($WN);
            $o_ = array($aV->bitwise_rightRotate(14), $aV->bitwise_rightRotate(18), $aV->bitwise_rightRotate(41));
            $lH = $o_[0]->bitwise_xor($o_[1]);
            $lH = $lH->bitwise_xor($o_[2]);
            $o_ = array($aV->bitwise_and($ct), $I6->bitwise_and($aV->bitwise_not()));
            $WG = $o_[0]->bitwise_xor($o_[1]);
            $uM = $Si->add($lH);
            $uM = $uM->add($WG);
            $uM = $uM->add($Km[$YK]);
            $uM = $uM->add($zJ[$YK]);
            $Si = $I6->copy();
            $I6 = $ct->copy();
            $ct = $aV->copy();
            $aV = $eT->add($uM);
            $eT = $gs->copy();
            $gs = $g2->copy();
            $g2 = $Ll->copy();
            $Ll = $uM->add($Xd);
            In:
            $YK++;
            goto rX;
            ta:
            $VP = array($VP[0]->add($Ll), $VP[1]->add($g2), $VP[2]->add($gs), $VP[3]->add($eT), $VP[4]->add($aV), $VP[5]->add($ct), $VP[6]->add($I6), $VP[7]->add($Si));
            Mb:
        }
        ZP:
        $o_ = $VP[0]->toBytes() . $VP[1]->toBytes() . $VP[2]->toBytes() . $VP[3]->toBytes() . $VP[4]->toBytes() . $VP[5]->toBytes();
        if (!($this->l != 48)) {
            goto SJ;
        }
        $o_ .= $VP[6]->toBytes() . $VP[7]->toBytes();
        SJ:
        return $o_;
    }
    function _rightRotate($nH, $WV)
    {
        $V_ = 32 - $WV;
        $H2 = (1 << $V_) - 1;
        return $nH << $V_ & 0xffffffff | $nH >> $WV & $H2;
    }
    function _rightShift($nH, $WV)
    {
        $H2 = (1 << 32 - $WV) - 1;
        return $nH >> $WV & $H2;
    }
    function _not($nH)
    {
        return ~$nH & 0xffffffff;
    }
    function _add()
    {
        static $g1;
        if (isset($g1)) {
            goto Ox;
        }
        $g1 = pow(2, 32);
        Ox:
        $K8 = 0;
        $Sc = func_get_args();
        foreach ($Sc as $vW) {
            $K8 += $vW < 0 ? ($vW & 0x7fffffff) + 0x80000000 : $vW;
            Ex:
        }
        GK:
        switch (true) {
            case is_int($K8):
            case version_compare(PHP_VERSION, "\x35\56\x33\x2e\x30") >= 0 && (php_uname("\x6d") & "\337\337\337") != "\x41\x52\115":
            case (PHP_OS & "\xdf\xdf\337") === "\127\111\x4e":
                return fmod($K8, $g1);
        }
        yS:
        Aw:
        return fmod($K8, 0x80000000) & 0x7fffffff | (fmod(floor($K8 / 0x80000000), 2) & 1) << 31;
    }
    function _string_shift(&$CN, $XW = 1)
    {
        $XE = substr($CN, 0, $XW);
        $CN = substr($CN, $XW);
        return $XE;
    }
}
