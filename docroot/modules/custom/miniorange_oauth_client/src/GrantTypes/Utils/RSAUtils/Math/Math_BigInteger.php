<?php


namespace Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Math;

define("\115\x41\124\110\x5f\102\x49\107\111\116\124\105\107\105\122\137\x4d\117\x4e\x54\107\117\x4d\105\x52\x59", 0);
define("\115\101\124\110\x5f\102\x49\x47\111\116\x54\x45\x47\x45\122\137\102\101\122\122\105\x54\124", 1);
define("\x4d\x41\x54\x48\137\x42\x49\107\111\116\x54\105\x47\105\x52\x5f\x50\x4f\x57\x45\x52\x4f\106\x32", 2);
define("\x4d\x41\124\110\x5f\102\111\x47\111\x4e\124\105\107\105\x52\137\103\x4c\x41\x53\x53\x49\103", 3);
define("\115\101\x54\110\x5f\102\111\107\111\x4e\124\x45\x47\105\x52\137\116\117\x4e\x45", 4);
define("\115\x41\124\110\137\102\111\x47\111\x4e\124\x45\107\x45\122\137\126\x41\114\125\105", 0);
define("\115\x41\x54\x48\137\x42\111\x47\x49\x4e\x54\105\107\x45\x52\137\x53\111\107\116", 1);
define("\115\x41\x54\x48\137\102\x49\107\x49\x4e\x54\105\x47\105\x52\x5f\126\101\122\x49\101\x42\114\105", 0);
define("\115\x41\124\x48\x5f\x42\111\x47\x49\x4e\x54\105\107\105\x52\x5f\104\x41\x54\101", 1);
define("\x4d\x41\124\110\x5f\102\111\x47\x49\116\x54\105\107\105\x52\x5f\115\117\104\x45\x5f\x49\116\x54\x45\x52\116\x41\114", 1);
define("\x4d\x41\x54\110\x5f\x42\111\107\111\116\x54\105\x47\x45\122\x5f\115\x4f\104\105\x5f\102\x43\x4d\x41\124\x48", 2);
define("\115\101\x54\x48\137\x42\x49\x47\111\116\124\105\107\105\x52\137\115\x4f\x44\105\x5f\107\x4d\120", 3);
define("\x4d\x41\x54\110\137\x42\111\x47\111\x4e\124\105\x47\105\122\x5f\113\x41\122\101\124\x53\x55\x42\x41\x5f\103\125\x54\117\x46\106", 25);
class Math_BigInteger
{
    var $value;
    var $is_negative = false;
    var $precision = -1;
    var $bitmask = false;
    var $hex;
    function __construct($Vl = 0, $iV = 10)
    {
        if (defined("\115\101\124\x48\137\102\x49\107\111\116\124\x45\x47\105\122\x5f\x4d\117\x44\105")) {
            goto y3;
        }
        switch (true) {
            case extension_loaded("\147\155\x70"):
                define("\115\x41\124\110\x5f\x42\x49\107\111\x4e\x54\x45\107\105\122\x5f\x4d\x4f\x44\105", MATH_BIGINTEGER_MODE_GMP);
                goto W2;
            case extension_loaded("\x62\x63\x6d\141\164\150"):
                define("\115\101\124\110\x5f\x42\x49\x47\x49\116\124\x45\x47\105\122\x5f\115\117\x44\105", MATH_BIGINTEGER_MODE_BCMATH);
                goto W2;
            default:
                define("\115\101\x54\x48\x5f\102\x49\x47\x49\x4e\124\105\107\105\122\x5f\x4d\117\104\x45", MATH_BIGINTEGER_MODE_INTERNAL);
        }
        nI:
        W2:
        y3:
        if (!(extension_loaded("\x6f\x70\145\156\x73\x73\x6c") && !defined("\115\101\124\x48\137\x42\111\107\x49\x4e\124\x45\107\105\x52\x5f\117\120\x45\116\x53\123\114\x5f\x44\x49\x53\101\102\x4c\x45") && !defined("\115\x41\x54\x48\137\x42\x49\107\111\x4e\124\x45\x47\x45\x52\x5f\x4f\120\105\116\123\x53\114\x5f\105\116\x41\102\x4c\105\104"))) {
            goto ld;
        }
        ob_start();
        @phpinfo();
        $Ar = ob_get_contents();
        ob_end_clean();
        preg_match_all("\x23\x4f\160\x65\x6e\123\123\x4c\40\x28\110\145\x61\144\x65\x72\174\114\x69\x62\x72\141\x72\171\51\40\126\145\x72\163\151\x6f\x6e\x28\x2e\x2a\51\x23\151\155", $Ar, $ib);
        $TR = array();
        if (empty($ib[1])) {
            goto fu;
        }
        $YK = 0;
        eg:
        if (!($YK < count($ib[1]))) {
            goto Ol;
        }
        $C9 = trim(str_replace("\x3d\76", '', strip_tags($ib[2][$YK])));
        if (!preg_match("\x2f\x28\134\x64\53\134\x2e\134\144\53\x5c\x2e\x5c\144\53\51\57\151", $C9, $ex)) {
            goto B5;
        }
        $TR[$ib[1][$YK]] = $ex[0];
        goto ly;
        B5:
        $TR[$ib[1][$YK]] = $C9;
        ly:
        Nn:
        $YK++;
        goto eg;
        Ol:
        fu:
        switch (true) {
            case !isset($TR["\110\x65\x61\144\145\162"]):
            case !isset($TR["\x4c\x69\x62\x72\141\x72\x79"]):
            case $TR["\x48\x65\x61\144\145\x72"] == $TR["\x4c\x69\142\x72\x61\x72\171"]:
            case version_compare($TR["\110\145\x61\x64\x65\162"], "\x31\56\x30\56\x30") >= 0 && version_compare($TR["\x4c\151\142\x72\x61\162\x79"], "\61\x2e\x30\56\x30") >= 0:
                define("\x4d\x41\124\x48\137\x42\111\107\111\116\124\105\107\105\122\137\117\x50\x45\x4e\123\123\114\x5f\105\116\101\x42\x4c\x45\104", true);
                goto f3;
            default:
                define("\115\x41\124\x48\137\x42\x49\107\111\x4e\x54\105\x47\105\122\x5f\x4f\x50\105\116\123\123\x4c\137\x44\x49\x53\x41\x42\114\105", true);
        }
        dU:
        f3:
        ld:
        if (defined("\x50\x48\120\x5f\x49\116\x54\137\123\x49\x5a\x45")) {
            goto oT;
        }
        define("\x50\110\x50\137\x49\116\124\x5f\123\111\132\105", 4);
        oT:
        if (!(!defined("\x4d\x41\124\110\x5f\x42\111\x47\111\116\x54\x45\107\x45\x52\137\102\101\x53\105") && MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_INTERNAL)) {
            goto nB;
        }
        switch (PHP_INT_SIZE) {
            case 8:
                define("\x4d\101\x54\110\x5f\102\111\107\x49\116\124\x45\x47\x45\122\137\102\x41\x53\x45", 31);
                define("\x4d\101\x54\x48\137\x42\x49\x47\x49\116\124\x45\107\105\x52\x5f\x42\101\123\x45\137\x46\x55\114\114", 0x80000000);
                define("\115\x41\x54\x48\x5f\102\111\107\111\x4e\x54\x45\x47\105\122\x5f\115\x41\130\x5f\x44\x49\107\x49\124", 0x7fffffff);
                define("\115\x41\124\x48\137\102\111\107\111\116\x54\x45\x47\105\x52\x5f\x4d\x53\x42", 0x40000000);
                define("\x4d\x41\x54\x48\x5f\x42\x49\x47\111\x4e\x54\105\x47\105\x52\137\115\x41\130\61\x30", 1000000000);
                define("\115\x41\x54\110\x5f\102\x49\x47\111\116\x54\x45\x47\105\x52\137\115\x41\130\x31\x30\137\x4c\x45\116", 9);
                define("\115\x41\124\110\137\x42\111\107\x49\116\x54\x45\107\105\122\x5f\x4d\101\x58\137\x44\111\x47\x49\x54\x32", pow(2, 62));
                goto dt;
            default:
                define("\115\x41\124\110\137\102\x49\107\x49\x4e\x54\x45\107\105\x52\137\x42\101\123\105", 26);
                define("\115\x41\124\110\137\x42\x49\x47\111\x4e\124\x45\x47\105\122\137\102\101\123\x45\137\106\x55\x4c\x4c", 0x4000000);
                define("\115\x41\x54\x48\137\102\111\x47\x49\x4e\124\x45\x47\105\122\x5f\x4d\101\130\x5f\104\x49\x47\111\x54", 0x3ffffff);
                define("\115\x41\124\110\x5f\102\111\107\x49\116\x54\105\x47\x45\x52\x5f\x4d\x53\x42", 0x2000000);
                define("\x4d\x41\124\x48\x5f\102\111\107\x49\x4e\x54\x45\107\105\x52\x5f\x4d\x41\130\61\x30", 10000000);
                define("\115\x41\124\110\x5f\102\x49\x47\111\116\124\x45\107\x45\122\x5f\x4d\x41\130\61\60\x5f\114\105\x4e", 7);
                define("\115\x41\x54\110\137\x42\111\107\111\x4e\x54\x45\107\x45\x52\x5f\x4d\101\130\137\104\111\107\111\124\x32", pow(2, 52));
        }
        A1:
        dt:
        nB:
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                switch (true) {
                    case is_resource($Vl) && get_resource_type($Vl) == "\107\115\120\x20\x69\156\164\x65\147\x65\x72":
                    case is_object($Vl) && get_class($Vl) == "\x47\x4d\120":
                        $this->value = $Vl;
                        return;
                }
                Sp:
                Au:
                $this->value = gmp_init(0);
                goto xS;
            case MATH_BIGINTEGER_MODE_BCMATH:
                $this->value = "\60";
                goto xS;
            default:
                $this->value = array();
        }
        ND:
        xS:
        if (!(empty($Vl) && (abs($iV) != 256 || $Vl !== "\x30"))) {
            goto cV;
        }
        return;
        cV:
        switch ($iV) {
            case -256:
                if (!(ord($Vl[0]) & 0x80)) {
                    goto HN;
                }
                $Vl = ~$Vl;
                $this->is_negative = true;
                HN:
            case 256:
                switch (MATH_BIGINTEGER_MODE) {
                    case MATH_BIGINTEGER_MODE_GMP:
                        $this->value = function_exists("\147\155\x70\x5f\151\155\x70\x6f\162\164") ? gmp_import($Vl) : gmp_init("\x30\x78" . bin2hex($Vl));
                        if (!$this->is_negative) {
                            goto dd;
                        }
                        $this->value = gmp_neg($this->value);
                        dd:
                        goto Wh;
                    case MATH_BIGINTEGER_MODE_BCMATH:
                        $on = strlen($Vl) + 3 & 0xfffffffc;
                        $Vl = str_pad($Vl, $on, chr(0), STR_PAD_LEFT);
                        $YK = 0;
                        FX:
                        if (!($YK < $on)) {
                            goto t7;
                        }
                        $this->value = bcmul($this->value, "\x34\x32\x39\x34\x39\66\67\62\71\x36", 0);
                        $this->value = bcadd($this->value, 0x1000000 * ord($Vl[$YK]) + (ord($Vl[$YK + 1]) << 16 | ord($Vl[$YK + 2]) << 8 | ord($Vl[$YK + 3])), 0);
                        Io:
                        $YK += 4;
                        goto FX;
                        t7:
                        if (!$this->is_negative) {
                            goto m3;
                        }
                        $this->value = "\x2d" . $this->value;
                        m3:
                        goto Wh;
                    default:
                        Bl:
                        if (!strlen($Vl)) {
                            goto nK;
                        }
                        $this->value[] = $this->_bytes2int($this->_base256_rshift($Vl, MATH_BIGINTEGER_BASE));
                        goto Bl;
                        nK:
                }
                P2:
                Wh:
                if (!$this->is_negative) {
                    goto yo;
                }
                if (!(MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_INTERNAL)) {
                    goto GO;
                }
                $this->is_negative = false;
                GO:
                $o_ = $this->add(new Math_BigInteger("\x2d\61"));
                $this->value = $o_->value;
                yo:
                goto IA;
            case 16:
            case -16:
                if (!($iV > 0 && $Vl[0] == "\x2d")) {
                    goto Ps;
                }
                $this->is_negative = true;
                $Vl = substr($Vl, 1);
                Ps:
                $Vl = preg_replace("\x23\136\50\x3f\72\60\x78\51\77\50\133\101\55\106\x61\55\146\60\x2d\x39\x5d\x2a\x29\56\x2a\43", "\44\x31", $Vl);
                $nL = false;
                if (!($iV < 0 && hexdec($Vl[0]) >= 8)) {
                    goto D9;
                }
                $this->is_negative = $nL = true;
                $Vl = bin2hex(~pack("\110\x2a", $Vl));
                D9:
                switch (MATH_BIGINTEGER_MODE) {
                    case MATH_BIGINTEGER_MODE_GMP:
                        $o_ = $this->is_negative ? "\x2d\60\x78" . $Vl : "\60\x78" . $Vl;
                        $this->value = gmp_init($o_);
                        $this->is_negative = false;
                        goto qQ;
                    case MATH_BIGINTEGER_MODE_BCMATH:
                        $Vl = strlen($Vl) & 1 ? "\60" . $Vl : $Vl;
                        $o_ = new Math_BigInteger(pack("\110\52", $Vl), 256);
                        $this->value = $this->is_negative ? "\x2d" . $o_->value : $o_->value;
                        $this->is_negative = false;
                        goto qQ;
                    default:
                        $Vl = strlen($Vl) & 1 ? "\x30" . $Vl : $Vl;
                        $o_ = new Math_BigInteger(pack("\110\52", $Vl), 256);
                        $this->value = $o_->value;
                }
                GZ:
                qQ:
                if (!$nL) {
                    goto Fu;
                }
                $o_ = $this->add(new Math_BigInteger("\x2d\x31"));
                $this->value = $o_->value;
                Fu:
                goto IA;
            case 10:
            case -10:
                $Vl = preg_replace("\43\50\x3f\x3c\x21\x5e\x29\x28\77\72\x2d\x29\x2e\52\x7c\50\x3f\x3c\75\x5e\174\x2d\x29\60\x2a\174\133\136\55\x30\55\71\135\x2e\52\x23", '', $Vl);
                switch (MATH_BIGINTEGER_MODE) {
                    case MATH_BIGINTEGER_MODE_GMP:
                        $this->value = gmp_init($Vl);
                        goto xU;
                    case MATH_BIGINTEGER_MODE_BCMATH:
                        $this->value = $Vl === "\55" ? "\x30" : (string) $Vl;
                        goto xU;
                    default:
                        $o_ = new Math_BigInteger();
                        $Qd = new Math_BigInteger();
                        $Qd->value = array(MATH_BIGINTEGER_MAX10);
                        if (!($Vl[0] == "\55")) {
                            goto qG;
                        }
                        $this->is_negative = true;
                        $Vl = substr($Vl, 1);
                        qG:
                        $Vl = str_pad($Vl, strlen($Vl) + (MATH_BIGINTEGER_MAX10_LEN - 1) * strlen($Vl) % MATH_BIGINTEGER_MAX10_LEN, 0, STR_PAD_LEFT);
                        rJ:
                        if (!strlen($Vl)) {
                            goto py;
                        }
                        $o_ = $o_->multiply($Qd);
                        $o_ = $o_->add(new Math_BigInteger($this->_int2bytes(substr($Vl, 0, MATH_BIGINTEGER_MAX10_LEN)), 256));
                        $Vl = substr($Vl, MATH_BIGINTEGER_MAX10_LEN);
                        goto rJ;
                        py:
                        $this->value = $o_->value;
                }
                Ec:
                xU:
                goto IA;
            case 2:
            case -2:
                if (!($iV > 0 && $Vl[0] == "\55")) {
                    goto Jz;
                }
                $this->is_negative = true;
                $Vl = substr($Vl, 1);
                Jz:
                $Vl = preg_replace("\x23\136\50\133\60\61\x5d\52\x29\x2e\x2a\43", "\44\61", $Vl);
                $Vl = str_pad($Vl, strlen($Vl) + 3 * strlen($Vl) % 4, 0, STR_PAD_LEFT);
                $xR = "\60\x78";
                st:
                if (!strlen($Vl)) {
                    goto eG;
                }
                $BB = substr($Vl, 0, 4);
                $xR .= dechex(bindec($BB));
                $Vl = substr($Vl, 4);
                goto st;
                eG:
                if (!$this->is_negative) {
                    goto AC;
                }
                $xR = "\x2d" . $xR;
                AC:
                $o_ = new Math_BigInteger($xR, 8 * $iV);
                $this->value = $o_->value;
                $this->is_negative = $o_->is_negative;
                goto IA;
            default:
        }
        SY:
        IA:
    }
    function Math_BigInteger($Vl = 0, $iV = 10)
    {
        $this->__construct($Vl, $iV);
    }
    function toBytes($Q3 = false)
    {
        if (!$Q3) {
            goto nx;
        }
        $Ek = $this->compare(new Math_BigInteger());
        if (!($Ek == 0)) {
            goto Cj;
        }
        return $this->precision > 0 ? str_repeat(chr(0), $this->precision + 1 >> 3) : '';
        Cj:
        $o_ = $Ek < 0 ? $this->add(new Math_BigInteger(1)) : $this->copy();
        $L1 = $o_->toBytes();
        if (!empty($L1)) {
            goto mQ;
        }
        $L1 = chr(0);
        mQ:
        if (!(ord($L1[0]) & 0x80)) {
            goto Bp;
        }
        $L1 = chr(0) . $L1;
        Bp:
        return $Ek < 0 ? ~$L1 : $L1;
        nx:
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                if (!(gmp_cmp($this->value, gmp_init(0)) == 0)) {
                    goto Mk;
                }
                return $this->precision > 0 ? str_repeat(chr(0), $this->precision + 1 >> 3) : '';
                Mk:
                if (function_exists("\147\155\160\x5f\145\x78\160\157\162\x74")) {
                    goto EW;
                }
                $o_ = gmp_strval(gmp_abs($this->value), 16);
                $o_ = strlen($o_) & 1 ? "\60" . $o_ : $o_;
                $o_ = pack("\x48\52", $o_);
                goto Pt;
                EW:
                $o_ = gmp_export($this->value);
                Pt:
                return $this->precision > 0 ? substr(str_pad($o_, $this->precision >> 3, chr(0), STR_PAD_LEFT), -($this->precision >> 3)) : ltrim($o_, chr(0));
            case MATH_BIGINTEGER_MODE_BCMATH:
                if (!($this->value === "\x30")) {
                    goto P8;
                }
                return $this->precision > 0 ? str_repeat(chr(0), $this->precision + 1 >> 3) : '';
                P8:
                $xj = '';
                $zs = $this->value;
                if (!($zs[0] == "\55")) {
                    goto Xq;
                }
                $zs = substr($zs, 1);
                Xq:
                qO:
                if (!(bccomp($zs, "\x30", 0) > 0)) {
                    goto gc;
                }
                $o_ = bcmod($zs, "\x31\x36\x37\67\67\62\61\x36");
                $xj = chr($o_ >> 16) . chr($o_ >> 8) . chr($o_) . $xj;
                $zs = bcdiv($zs, "\61\x36\67\x37\67\62\61\66", 0);
                goto qO;
                gc:
                return $this->precision > 0 ? substr(str_pad($xj, $this->precision >> 3, chr(0), STR_PAD_LEFT), -($this->precision >> 3)) : ltrim($xj, chr(0));
        }
        Eq:
        IE:
        if (count($this->value)) {
            goto Wm;
        }
        return $this->precision > 0 ? str_repeat(chr(0), $this->precision + 1 >> 3) : '';
        Wm:
        $K8 = $this->_int2bytes($this->value[count($this->value) - 1]);
        $o_ = $this->copy();
        $YK = count($o_->value) - 2;
        AU:
        if (!($YK >= 0)) {
            goto fD;
        }
        $o_->_base256_lshift($K8, MATH_BIGINTEGER_BASE);
        $K8 = $K8 | str_pad($o_->_int2bytes($o_->value[$YK]), strlen($K8), chr(0), STR_PAD_LEFT);
        yH:
        --$YK;
        goto AU;
        fD:
        return $this->precision > 0 ? str_pad(substr($K8, -($this->precision + 7 >> 3)), $this->precision + 7 >> 3, chr(0), STR_PAD_LEFT) : $K8;
    }
    function toHex($Q3 = false)
    {
        return bin2hex($this->toBytes($Q3));
    }
    function toBits($Q3 = false)
    {
        $da = $this->toHex($Q3);
        $bm = '';
        $YK = strlen($da) - 8;
        $Sf = strlen($da) & 7;
        Rq:
        if (!($YK >= $Sf)) {
            goto EM;
        }
        $bm = str_pad(decbin(hexdec(substr($da, $YK, 8))), 32, "\60", STR_PAD_LEFT) . $bm;
        gv:
        $YK -= 8;
        goto Rq;
        EM:
        if (!$Sf) {
            goto El;
        }
        $bm = str_pad(decbin(hexdec(substr($da, 0, $Sf))), 8, "\60", STR_PAD_LEFT) . $bm;
        El:
        $K8 = $this->precision > 0 ? substr($bm, -$this->precision) : ltrim($bm, "\x30");
        if (!($Q3 && $this->compare(new Math_BigInteger()) > 0 && $this->precision <= 0)) {
            goto rg;
        }
        return "\60" . $K8;
        rg:
        return $K8;
    }
    function toString()
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                return gmp_strval($this->value);
            case MATH_BIGINTEGER_MODE_BCMATH:
                if (!($this->value === "\x30")) {
                    goto mL;
                }
                return "\60";
                mL:
                return ltrim($this->value, "\x30");
        }
        v6:
        ft:
        if (count($this->value)) {
            goto Kz;
        }
        return "\x30";
        Kz:
        $o_ = $this->copy();
        $o_->is_negative = false;
        $xF = new Math_BigInteger();
        $xF->value = array(MATH_BIGINTEGER_MAX10);
        $K8 = '';
        LU:
        if (!count($o_->value)) {
            goto kY;
        }
        list($o_, $g1) = $o_->divide($xF);
        $K8 = str_pad(isset($g1->value[0]) ? $g1->value[0] : '', MATH_BIGINTEGER_MAX10_LEN, "\60", STR_PAD_LEFT) . $K8;
        goto LU;
        kY:
        $K8 = ltrim($K8, "\60");
        if (!empty($K8)) {
            goto dm;
        }
        $K8 = "\x30";
        dm:
        if (!$this->is_negative) {
            goto m7;
        }
        $K8 = "\55" . $K8;
        m7:
        return $K8;
    }
    function copy()
    {
        $o_ = new Math_BigInteger();
        $o_->value = $this->value;
        $o_->is_negative = $this->is_negative;
        $o_->precision = $this->precision;
        $o_->bitmask = $this->bitmask;
        return $o_;
    }
    function __toString()
    {
        return $this->toString();
    }
    function __clone()
    {
        return $this->copy();
    }
    function __sleep()
    {
        $this->hex = $this->toHex(true);
        $e3 = array("\150\x65\170");
        if (!($this->precision > 0)) {
            goto h3;
        }
        $e3[] = "\160\x72\x65\143\x69\x73\151\157\156";
        h3:
        return $e3;
    }
    function __wakeup()
    {
        $o_ = new Math_BigInteger($this->hex, -16);
        $this->value = $o_->value;
        $this->is_negative = $o_->is_negative;
        if (!($this->precision > 0)) {
            goto ou;
        }
        $this->setPrecision($this->precision);
        ou:
    }
    function __debugInfo()
    {
        $A7 = array();
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $HQ = "\147\155\x70";
                goto Q9;
            case MATH_BIGINTEGER_MODE_BCMATH:
                $HQ = "\x62\x63\155\x61\x74\x68";
                goto Q9;
            case MATH_BIGINTEGER_MODE_INTERNAL:
                $HQ = "\x69\156\x74\145\162\156\x61\154";
                $A7[] = PHP_INT_SIZE == 8 ? "\x36\x34\x2d\x62\x69\164" : "\63\62\x2d\x62\151\164";
        }
        sH:
        Q9:
        if (!(MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_GMP && defined("\x4d\101\x54\x48\137\102\111\x47\x49\x4e\124\x45\x47\x45\122\x5f\x4f\x50\x45\116\123\x53\x4c\137\105\x4e\x41\x42\114\105\x44"))) {
            goto bQ;
        }
        $A7[] = "\117\160\145\x6e\123\x53\x4c";
        bQ:
        if (empty($A7)) {
            goto dy;
        }
        $HQ .= "\x20\50" . implode($A7, "\x2c\x20") . "\51";
        dy:
        return array("\166\141\154\x75\145" => "\60\x78" . $this->toHex(true), "\145\x6e\x67\151\x6e\145" => $HQ);
    }
    function add($h6)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_add($this->value, $h6->value);
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_ = new Math_BigInteger();
                $o_->value = bcadd($this->value, $h6->value, 0);
                return $this->_normalize($o_);
        }
        fL:
        wF:
        $o_ = $this->_add($this->value, $this->is_negative, $h6->value, $h6->is_negative);
        $K8 = new Math_BigInteger();
        $K8->value = $o_[MATH_BIGINTEGER_VALUE];
        $K8->is_negative = $o_[MATH_BIGINTEGER_SIGN];
        return $this->_normalize($K8);
    }
    function _add($Ox, $jd, $gj, $mb)
    {
        $Zs = count($Ox);
        $F1 = count($gj);
        if ($Zs == 0) {
            goto lF;
        }
        if ($F1 == 0) {
            goto Yq;
        }
        goto s_;
        lF:
        return array(MATH_BIGINTEGER_VALUE => $gj, MATH_BIGINTEGER_SIGN => $mb);
        goto s_;
        Yq:
        return array(MATH_BIGINTEGER_VALUE => $Ox, MATH_BIGINTEGER_SIGN => $jd);
        s_:
        if (!($jd != $mb)) {
            goto pc;
        }
        if (!($Ox == $gj)) {
            goto Ke;
        }
        return array(MATH_BIGINTEGER_VALUE => array(), MATH_BIGINTEGER_SIGN => false);
        Ke:
        $o_ = $this->_subtract($Ox, false, $gj, false);
        $o_[MATH_BIGINTEGER_SIGN] = $this->_compare($Ox, false, $gj, false) > 0 ? $jd : $mb;
        return $o_;
        pc:
        if ($Zs < $F1) {
            goto ON;
        }
        $z0 = $F1;
        $xj = $Ox;
        goto t0;
        ON:
        $z0 = $Zs;
        $xj = $gj;
        t0:
        $xj[count($xj)] = 0;
        $F4 = 0;
        $YK = 0;
        $dh = 1;
        I1:
        if (!($dh < $z0)) {
            goto XJ;
        }
        $s6 = $Ox[$dh] * MATH_BIGINTEGER_BASE_FULL + $Ox[$YK] + $gj[$dh] * MATH_BIGINTEGER_BASE_FULL + $gj[$YK] + $F4;
        $F4 = $s6 >= MATH_BIGINTEGER_MAX_DIGIT2;
        $s6 = $F4 ? $s6 - MATH_BIGINTEGER_MAX_DIGIT2 : $s6;
        $o_ = MATH_BIGINTEGER_BASE === 26 ? intval($s6 / 0x4000000) : $s6 >> 31;
        $xj[$YK] = (int) ($s6 - MATH_BIGINTEGER_BASE_FULL * $o_);
        $xj[$dh] = $o_;
        Ji:
        $YK += 2;
        $dh += 2;
        goto I1;
        XJ:
        if (!($dh == $z0)) {
            goto ez;
        }
        $s6 = $Ox[$YK] + $gj[$YK] + $F4;
        $F4 = $s6 >= MATH_BIGINTEGER_BASE_FULL;
        $xj[$YK] = $F4 ? $s6 - MATH_BIGINTEGER_BASE_FULL : $s6;
        ++$YK;
        ez:
        if (!$F4) {
            goto L1;
        }
        H0:
        if (!($xj[$YK] == MATH_BIGINTEGER_MAX_DIGIT)) {
            goto zx;
        }
        $xj[$YK] = 0;
        BM:
        ++$YK;
        goto H0;
        zx:
        ++$xj[$YK];
        L1:
        return array(MATH_BIGINTEGER_VALUE => $this->_trim($xj), MATH_BIGINTEGER_SIGN => $jd);
    }
    function subtract($h6)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_sub($this->value, $h6->value);
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_ = new Math_BigInteger();
                $o_->value = bcsub($this->value, $h6->value, 0);
                return $this->_normalize($o_);
        }
        r9:
        QX:
        $o_ = $this->_subtract($this->value, $this->is_negative, $h6->value, $h6->is_negative);
        $K8 = new Math_BigInteger();
        $K8->value = $o_[MATH_BIGINTEGER_VALUE];
        $K8->is_negative = $o_[MATH_BIGINTEGER_SIGN];
        return $this->_normalize($K8);
    }
    function _subtract($Ox, $jd, $gj, $mb)
    {
        $Zs = count($Ox);
        $F1 = count($gj);
        if ($Zs == 0) {
            goto OH;
        }
        if ($F1 == 0) {
            goto ch;
        }
        goto wg;
        OH:
        return array(MATH_BIGINTEGER_VALUE => $gj, MATH_BIGINTEGER_SIGN => !$mb);
        goto wg;
        ch:
        return array(MATH_BIGINTEGER_VALUE => $Ox, MATH_BIGINTEGER_SIGN => $jd);
        wg:
        if (!($jd != $mb)) {
            goto CA;
        }
        $o_ = $this->_add($Ox, false, $gj, false);
        $o_[MATH_BIGINTEGER_SIGN] = $jd;
        return $o_;
        CA:
        $pd = $this->_compare($Ox, $jd, $gj, $mb);
        if ($pd) {
            goto So;
        }
        return array(MATH_BIGINTEGER_VALUE => array(), MATH_BIGINTEGER_SIGN => false);
        So:
        if (!(!$jd && $pd < 0 || $jd && $pd > 0)) {
            goto ip;
        }
        $o_ = $Ox;
        $Ox = $gj;
        $gj = $o_;
        $jd = !$jd;
        $Zs = count($Ox);
        $F1 = count($gj);
        ip:
        $F4 = 0;
        $YK = 0;
        $dh = 1;
        BX:
        if (!($dh < $F1)) {
            goto Z8;
        }
        $s6 = $Ox[$dh] * MATH_BIGINTEGER_BASE_FULL + $Ox[$YK] - $gj[$dh] * MATH_BIGINTEGER_BASE_FULL - $gj[$YK] - $F4;
        $F4 = $s6 < 0;
        $s6 = $F4 ? $s6 + MATH_BIGINTEGER_MAX_DIGIT2 : $s6;
        $o_ = MATH_BIGINTEGER_BASE === 26 ? intval($s6 / 0x4000000) : $s6 >> 31;
        $Ox[$YK] = (int) ($s6 - MATH_BIGINTEGER_BASE_FULL * $o_);
        $Ox[$dh] = $o_;
        dV:
        $YK += 2;
        $dh += 2;
        goto BX;
        Z8:
        if (!($dh == $F1)) {
            goto XL;
        }
        $s6 = $Ox[$YK] - $gj[$YK] - $F4;
        $F4 = $s6 < 0;
        $Ox[$YK] = $F4 ? $s6 + MATH_BIGINTEGER_BASE_FULL : $s6;
        ++$YK;
        XL:
        if (!$F4) {
            goto UV;
        }
        Tp:
        if ($Ox[$YK]) {
            goto vE;
        }
        $Ox[$YK] = MATH_BIGINTEGER_MAX_DIGIT;
        ad:
        ++$YK;
        goto Tp;
        vE:
        --$Ox[$YK];
        UV:
        return array(MATH_BIGINTEGER_VALUE => $this->_trim($Ox), MATH_BIGINTEGER_SIGN => $jd);
    }
    function multiply($Vl)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_mul($this->value, $Vl->value);
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_ = new Math_BigInteger();
                $o_->value = bcmul($this->value, $Vl->value, 0);
                return $this->_normalize($o_);
        }
        f6:
        zN:
        $o_ = $this->_multiply($this->value, $this->is_negative, $Vl->value, $Vl->is_negative);
        $Gv = new Math_BigInteger();
        $Gv->value = $o_[MATH_BIGINTEGER_VALUE];
        $Gv->is_negative = $o_[MATH_BIGINTEGER_SIGN];
        return $this->_normalize($Gv);
    }
    function _multiply($Ox, $jd, $gj, $mb)
    {
        $oy = count($Ox);
        $S2 = count($gj);
        if (!(!$oy || !$S2)) {
            goto II;
        }
        return array(MATH_BIGINTEGER_VALUE => array(), MATH_BIGINTEGER_SIGN => false);
        II:
        return array(MATH_BIGINTEGER_VALUE => min($oy, $S2) < 2 * MATH_BIGINTEGER_KARATSUBA_CUTOFF ? $this->_trim($this->_regularMultiply($Ox, $gj)) : $this->_trim($this->_karatsuba($Ox, $gj)), MATH_BIGINTEGER_SIGN => $jd != $mb);
    }
    function _regularMultiply($Ox, $gj)
    {
        $oy = count($Ox);
        $S2 = count($gj);
        if (!(!$oy || !$S2)) {
            goto Gc;
        }
        return array();
        Gc:
        if (!($oy < $S2)) {
            goto jd;
        }
        $o_ = $Ox;
        $Ox = $gj;
        $gj = $o_;
        $oy = count($Ox);
        $S2 = count($gj);
        jd:
        $S9 = $this->_array_repeat(0, $oy + $S2);
        $F4 = 0;
        $dh = 0;
        gg:
        if (!($dh < $oy)) {
            goto im;
        }
        $o_ = $Ox[$dh] * $gj[0] + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $S9[$dh] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        Sd:
        ++$dh;
        goto gg;
        im:
        $S9[$dh] = $F4;
        $YK = 1;
        f9:
        if (!($YK < $S2)) {
            goto BS;
        }
        $F4 = 0;
        $dh = 0;
        $Km = $YK;
        rz:
        if (!($dh < $oy)) {
            goto XU;
        }
        $o_ = $S9[$Km] + $Ox[$dh] * $gj[$YK] + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $S9[$Km] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        OQ:
        ++$dh;
        ++$Km;
        goto rz;
        XU:
        $S9[$Km] = $F4;
        hB:
        ++$YK;
        goto f9;
        BS:
        return $S9;
    }
    function _karatsuba($Ox, $gj)
    {
        $ex = min(count($Ox) >> 1, count($gj) >> 1);
        if (!($ex < MATH_BIGINTEGER_KARATSUBA_CUTOFF)) {
            goto y0;
        }
        return $this->_regularMultiply($Ox, $gj);
        y0:
        $h9 = array_slice($Ox, $ex);
        $w8 = array_slice($Ox, 0, $ex);
        $y9 = array_slice($gj, $ex);
        $jk = array_slice($gj, 0, $ex);
        $lQ = $this->_karatsuba($h9, $y9);
        $bt = $this->_karatsuba($w8, $jk);
        $R3 = $this->_add($h9, false, $w8, false);
        $o_ = $this->_add($y9, false, $jk, false);
        $R3 = $this->_karatsuba($R3[MATH_BIGINTEGER_VALUE], $o_[MATH_BIGINTEGER_VALUE]);
        $o_ = $this->_add($lQ, false, $bt, false);
        $R3 = $this->_subtract($R3, false, $o_[MATH_BIGINTEGER_VALUE], false);
        $lQ = array_merge(array_fill(0, 2 * $ex, 0), $lQ);
        $R3[MATH_BIGINTEGER_VALUE] = array_merge(array_fill(0, $ex, 0), $R3[MATH_BIGINTEGER_VALUE]);
        $VM = $this->_add($lQ, false, $R3[MATH_BIGINTEGER_VALUE], $R3[MATH_BIGINTEGER_SIGN]);
        $VM = $this->_add($VM[MATH_BIGINTEGER_VALUE], $VM[MATH_BIGINTEGER_SIGN], $bt, false);
        return $VM[MATH_BIGINTEGER_VALUE];
    }
    function _square($Vl = false)
    {
        return count($Vl) < 2 * MATH_BIGINTEGER_KARATSUBA_CUTOFF ? $this->_trim($this->_baseSquare($Vl)) : $this->_trim($this->_karatsubaSquare($Vl));
    }
    function _baseSquare($xj)
    {
        if (!empty($xj)) {
            goto c5;
        }
        return array();
        c5:
        $Vz = $this->_array_repeat(0, 2 * count($xj));
        $YK = 0;
        $eg = count($xj) - 1;
        Li:
        if (!($YK <= $eg)) {
            goto sG;
        }
        $CJ = $YK << 1;
        $o_ = $Vz[$CJ] + $xj[$YK] * $xj[$YK];
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $Vz[$CJ] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        $dh = $YK + 1;
        $Km = $CJ + 1;
        hc:
        if (!($dh <= $eg)) {
            goto WA;
        }
        $o_ = $Vz[$Km] + 2 * $xj[$dh] * $xj[$YK] + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $Vz[$Km] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        kI:
        ++$dh;
        ++$Km;
        goto hc;
        WA:
        $Vz[$YK + $eg + 1] = $F4;
        ox:
        ++$YK;
        goto Li;
        sG:
        return $Vz;
    }
    function _karatsubaSquare($xj)
    {
        $ex = count($xj) >> 1;
        if (!($ex < MATH_BIGINTEGER_KARATSUBA_CUTOFF)) {
            goto Nm;
        }
        return $this->_baseSquare($xj);
        Nm:
        $h9 = array_slice($xj, $ex);
        $w8 = array_slice($xj, 0, $ex);
        $lQ = $this->_karatsubaSquare($h9);
        $bt = $this->_karatsubaSquare($w8);
        $R3 = $this->_add($h9, false, $w8, false);
        $R3 = $this->_karatsubaSquare($R3[MATH_BIGINTEGER_VALUE]);
        $o_ = $this->_add($lQ, false, $bt, false);
        $R3 = $this->_subtract($R3, false, $o_[MATH_BIGINTEGER_VALUE], false);
        $lQ = array_merge(array_fill(0, 2 * $ex, 0), $lQ);
        $R3[MATH_BIGINTEGER_VALUE] = array_merge(array_fill(0, $ex, 0), $R3[MATH_BIGINTEGER_VALUE]);
        $aO = $this->_add($lQ, false, $R3[MATH_BIGINTEGER_VALUE], $R3[MATH_BIGINTEGER_SIGN]);
        $aO = $this->_add($aO[MATH_BIGINTEGER_VALUE], $aO[MATH_BIGINTEGER_SIGN], $bt, false);
        return $aO[MATH_BIGINTEGER_VALUE];
    }
    function divide($h6)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $HI = new Math_BigInteger();
                $CD = new Math_BigInteger();
                list($HI->value, $CD->value) = gmp_div_qr($this->value, $h6->value);
                if (!(gmp_sign($CD->value) < 0)) {
                    goto sK;
                }
                $CD->value = gmp_add($CD->value, gmp_abs($h6->value));
                sK:
                return array($this->_normalize($HI), $this->_normalize($CD));
            case MATH_BIGINTEGER_MODE_BCMATH:
                $HI = new Math_BigInteger();
                $CD = new Math_BigInteger();
                $HI->value = bcdiv($this->value, $h6->value, 0);
                $CD->value = bcmod($this->value, $h6->value);
                if (!($CD->value[0] == "\55")) {
                    goto ms;
                }
                $CD->value = bcadd($CD->value, $h6->value[0] == "\x2d" ? substr($h6->value, 1) : $h6->value, 0);
                ms:
                return array($this->_normalize($HI), $this->_normalize($CD));
        }
        pL:
        xk:
        if (!(count($h6->value) == 1)) {
            goto m9;
        }
        list($A5, $B0) = $this->_divide_digit($this->value, $h6->value[0]);
        $HI = new Math_BigInteger();
        $CD = new Math_BigInteger();
        $HI->value = $A5;
        $CD->value = array($B0);
        $HI->is_negative = $this->is_negative != $h6->is_negative;
        return array($this->_normalize($HI), $this->_normalize($CD));
        m9:
        static $L5;
        if (isset($L5)) {
            goto D_;
        }
        $L5 = new Math_BigInteger();
        D_:
        $Vl = $this->copy();
        $h6 = $h6->copy();
        $AH = $Vl->is_negative;
        $zn = $h6->is_negative;
        $Vl->is_negative = $h6->is_negative = false;
        $pd = $Vl->compare($h6);
        if ($pd) {
            goto J9;
        }
        $o_ = new Math_BigInteger();
        $o_->value = array(1);
        $o_->is_negative = $AH != $zn;
        return array($this->_normalize($o_), $this->_normalize(new Math_BigInteger()));
        J9:
        if (!($pd < 0)) {
            goto l7;
        }
        if (!$AH) {
            goto zz;
        }
        $Vl = $h6->subtract($Vl);
        zz:
        return array($this->_normalize(new Math_BigInteger()), $this->_normalize($Vl));
        l7:
        $JC = $h6->value[count($h6->value) - 1];
        $d9 = 0;
        nm:
        if ($JC & MATH_BIGINTEGER_MSB) {
            goto IZ;
        }
        $JC <<= 1;
        Fc:
        ++$d9;
        goto nm;
        IZ:
        $Vl->_lshift($d9);
        $h6->_lshift($d9);
        $gj =& $h6->value;
        $fy = count($Vl->value) - 1;
        $Pj = count($h6->value) - 1;
        $HI = new Math_BigInteger();
        $lo =& $HI->value;
        $lo = $this->_array_repeat(0, $fy - $Pj + 1);
        static $o_, $rD, $DE;
        if (isset($o_)) {
            goto A6;
        }
        $o_ = new Math_BigInteger();
        $rD = new Math_BigInteger();
        $DE = new Math_BigInteger();
        A6:
        $Vf =& $o_->value;
        $uf =& $DE->value;
        $Vf = array_merge($this->_array_repeat(0, $fy - $Pj), $gj);
        Y2:
        if (!($Vl->compare($o_) >= 0)) {
            goto pp;
        }
        ++$lo[$fy - $Pj];
        $Vl = $Vl->subtract($o_);
        $fy = count($Vl->value) - 1;
        goto Y2;
        pp:
        $YK = $fy;
        xY:
        if (!($YK >= $Pj + 1)) {
            goto KG;
        }
        $Ox =& $Vl->value;
        $z7 = array(isset($Ox[$YK]) ? $Ox[$YK] : 0, isset($Ox[$YK - 1]) ? $Ox[$YK - 1] : 0, isset($Ox[$YK - 2]) ? $Ox[$YK - 2] : 0);
        $eB = array($gj[$Pj], $Pj > 0 ? $gj[$Pj - 1] : 0);
        $eI = $YK - $Pj - 1;
        if ($z7[0] == $eB[0]) {
            goto oG;
        }
        $lo[$eI] = $this->_safe_divide($z7[0] * MATH_BIGINTEGER_BASE_FULL + $z7[1], $eB[0]);
        goto Ub;
        oG:
        $lo[$eI] = MATH_BIGINTEGER_MAX_DIGIT;
        Ub:
        $Vf = array($eB[1], $eB[0]);
        $rD->value = array($lo[$eI]);
        $rD = $rD->multiply($o_);
        $uf = array($z7[2], $z7[1], $z7[0]);
        Ow:
        if (!($rD->compare($DE) > 0)) {
            goto k9;
        }
        --$lo[$eI];
        $rD->value = array($lo[$eI]);
        $rD = $rD->multiply($o_);
        goto Ow;
        k9:
        $hT = $this->_array_repeat(0, $eI);
        $Vf = array($lo[$eI]);
        $o_ = $o_->multiply($h6);
        $Vf =& $o_->value;
        $Vf = array_merge($hT, $Vf);
        $Vl = $Vl->subtract($o_);
        if (!($Vl->compare($L5) < 0)) {
            goto hL;
        }
        $Vf = array_merge($hT, $gj);
        $Vl = $Vl->add($o_);
        --$lo[$eI];
        hL:
        $fy = count($Ox) - 1;
        Rn:
        --$YK;
        goto xY;
        KG:
        $Vl->_rshift($d9);
        $HI->is_negative = $AH != $zn;
        if (!$AH) {
            goto XH;
        }
        $h6->_rshift($d9);
        $Vl = $h6->subtract($Vl);
        XH:
        return array($this->_normalize($HI), $this->_normalize($Vl));
    }
    function _divide_digit($yF, $xF)
    {
        $F4 = 0;
        $K8 = array();
        $YK = count($yF) - 1;
        aj:
        if (!($YK >= 0)) {
            goto pn;
        }
        $o_ = MATH_BIGINTEGER_BASE_FULL * $F4 + $yF[$YK];
        $K8[$YK] = $this->_safe_divide($o_, $xF);
        $F4 = (int) ($o_ - $xF * $K8[$YK]);
        iH:
        --$YK;
        goto aj;
        pn:
        return array($K8, $F4);
    }
    function modPow($aV, $rL)
    {
        $rL = $this->bitmask !== false && $this->bitmask->compare($rL) < 0 ? $this->bitmask : $rL->abs();
        if (!($aV->compare(new Math_BigInteger()) < 0)) {
            goto N2;
        }
        $aV = $aV->abs();
        $o_ = $this->modInverse($rL);
        if (!($o_ === false)) {
            goto fK;
        }
        return false;
        fK:
        return $this->_normalize($o_->modPow($aV, $rL));
        N2:
        if (!(MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_GMP)) {
            goto Q7;
        }
        $o_ = new Math_BigInteger();
        $o_->value = gmp_powm($this->value, $aV->value, $rL->value);
        return $this->_normalize($o_);
        Q7:
        if (!($this->compare(new Math_BigInteger()) < 0 || $this->compare($rL) > 0)) {
            goto SK;
        }
        list(, $o_) = $this->divide($rL);
        return $o_->modPow($aV, $rL);
        SK:
        if (!defined("\115\101\124\x48\137\102\x49\107\x49\116\124\105\x47\105\x52\137\x4f\x50\105\x4e\123\123\114\137\x45\116\101\x42\114\105\x44")) {
            goto DR;
        }
        $hf = array("\155\x6f\144\165\154\165\163" => $rL->toBytes(true), "\x70\165\142\154\151\143\x45\170\x70\x6f\156\145\x6e\x74" => $aV->toBytes(true));
        $hf = array("\155\157\144\x75\x6c\165\x73" => pack("\x43\141\52\x61\x2a", 2, $this->_encodeASN1Length(strlen($hf["\155\x6f\x64\x75\x6c\x75\x73"])), $hf["\x6d\157\144\165\154\x75\x73"]), "\160\165\142\154\151\x63\x45\x78\x70\x6f\156\145\156\x74" => pack("\103\x61\52\141\x2a", 2, $this->_encodeASN1Length(strlen($hf["\160\165\142\154\x69\143\105\170\x70\157\x6e\x65\156\164"])), $hf["\160\x75\x62\x6c\151\143\x45\170\x70\x6f\x6e\145\156\164"]));
        $ry = pack("\103\141\52\141\52\141\x2a", 48, $this->_encodeASN1Length(strlen($hf["\155\157\144\x75\154\x75\163"]) + strlen($hf["\x70\165\142\x6c\151\143\105\x78\x70\x6f\156\x65\x6e\x74"])), $hf["\155\x6f\144\x75\154\165\163"], $hf["\160\165\142\x6c\151\x63\x45\x78\x70\157\x6e\x65\156\x74"]);
        $uX = pack("\x48\52", "\x33\x30\x30\144\x30\66\x30\x39\x32\141\70\x36\64\x38\x38\x36\x66\x37\60\x64\x30\x31\60\x31\x30\61\x30\x35\x30\60");
        $ry = chr(0) . $ry;
        $ry = chr(3) . $this->_encodeASN1Length(strlen($ry)) . $ry;
        $Li = pack("\103\141\x2a\141\52", 48, $this->_encodeASN1Length(strlen($uX . $ry)), $uX . $ry);
        $ry = "\55\x2d\x2d\55\55\102\105\x47\111\116\x20\x50\125\x42\114\x49\103\40\x4b\105\131\55\x2d\55\x2d\x2d\15\12" . chunk_split(base64_encode($Li)) . "\x2d\x2d\55\55\55\x45\x4e\x44\x20\120\x55\102\114\x49\x43\x20\113\105\x59\x2d\x2d\55\x2d\55";
        $Eg = str_pad($this->toBytes(), strlen($rL->toBytes(true)) - 1, "\0", STR_PAD_LEFT);
        if (!openssl_public_encrypt($Eg, $K8, $ry, OPENSSL_NO_PADDING)) {
            goto hu;
        }
        return new Math_BigInteger($K8, 256);
        hu:
        DR:
        if (!(MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_BCMATH)) {
            goto SW;
        }
        $o_ = new Math_BigInteger();
        $o_->value = bcpowmod($this->value, $aV->value, $rL->value, 0);
        return $this->_normalize($o_);
        SW:
        if (!empty($aV->value)) {
            goto BT;
        }
        $o_ = new Math_BigInteger();
        $o_->value = array(1);
        return $this->_normalize($o_);
        BT:
        if (!($aV->value == array(1))) {
            goto tI;
        }
        list(, $o_) = $this->divide($rL);
        return $this->_normalize($o_);
        tI:
        if (!($aV->value == array(2))) {
            goto VS;
        }
        $o_ = new Math_BigInteger();
        $o_->value = $this->_square($this->value);
        list(, $o_) = $o_->divide($rL);
        return $this->_normalize($o_);
        VS:
        return $this->_normalize($this->_slidingWindow($aV, $rL, MATH_BIGINTEGER_BARRETT));
        if (!($rL->value[0] & 1)) {
            goto dk;
        }
        return $this->_normalize($this->_slidingWindow($aV, $rL, MATH_BIGINTEGER_MONTGOMERY));
        dk:
        $YK = 0;
        DA:
        if (!($YK < count($rL->value))) {
            goto nt;
        }
        if (!$rL->value[$YK]) {
            goto vQ;
        }
        $o_ = decbin($rL->value[$YK]);
        $dh = strlen($o_) - strrpos($o_, "\61") - 1;
        $dh += 26 * $YK;
        goto nt;
        vQ:
        Jk:
        ++$YK;
        goto DA;
        nt:
        $FO = $rL->copy();
        $FO->_rshift($dh);
        $nE = new Math_BigInteger();
        $nE->value = array(1);
        $nE->_lshift($dh);
        $zH = $FO->value != array(1) ? $this->_slidingWindow($aV, $FO, MATH_BIGINTEGER_MONTGOMERY) : new Math_BigInteger();
        $Nh = $this->_slidingWindow($aV, $nE, MATH_BIGINTEGER_POWEROF2);
        $y9 = $nE->modInverse($FO);
        $bg = $FO->modInverse($nE);
        $K8 = $zH->multiply($nE);
        $K8 = $K8->multiply($y9);
        $o_ = $Nh->multiply($FO);
        $o_ = $o_->multiply($bg);
        $K8 = $K8->add($o_);
        list(, $K8) = $K8->divide($rL);
        return $this->_normalize($K8);
    }
    function powMod($aV, $rL)
    {
        return $this->modPow($aV, $rL);
    }
    function _slidingWindow($aV, $rL, $fj)
    {
        static $Vu = array(7, 25, 81, 241, 673, 1793);
        $rS = $aV->value;
        $L9 = count($rS) - 1;
        $P_ = decbin($rS[$L9]);
        $YK = $L9 - 1;
        kR:
        if (!($YK >= 0)) {
            goto Eo;
        }
        $P_ .= str_pad(decbin($rS[$YK]), MATH_BIGINTEGER_BASE, "\60", STR_PAD_LEFT);
        PM:
        --$YK;
        goto kR;
        Eo:
        $L9 = strlen($P_);
        $YK = 0;
        $UB = 1;
        to:
        if (!($YK < count($Vu) && $L9 > $Vu[$YK])) {
            goto UL;
        }
        s8:
        ++$UB;
        ++$YK;
        goto to;
        UL:
        $vm = $rL->value;
        $iM = array();
        $iM[1] = $this->_prepareReduce($this->value, $vm, $fj);
        $iM[2] = $this->_squareReduce($iM[1], $vm, $fj);
        $o_ = 1 << $UB - 1;
        $YK = 1;
        tL:
        if (!($YK < $o_)) {
            goto Vm;
        }
        $CJ = $YK << 1;
        $iM[$CJ + 1] = $this->_multiplyReduce($iM[$CJ - 1], $iM[2], $vm, $fj);
        VN:
        ++$YK;
        goto tL;
        Vm:
        $K8 = array(1);
        $K8 = $this->_prepareReduce($K8, $vm, $fj);
        $YK = 0;
        X1:
        if (!($YK < $L9)) {
            goto Lx;
        }
        if (!$P_[$YK]) {
            goto zH;
        }
        $dh = $UB - 1;
        Qs:
        if (!($dh > 0)) {
            goto a_;
        }
        if (empty($P_[$YK + $dh])) {
            goto Oz;
        }
        goto a_;
        Oz:
        Cx:
        --$dh;
        goto Qs;
        a_:
        $Km = 0;
        Rl:
        if (!($Km <= $dh)) {
            goto ZO;
        }
        $K8 = $this->_squareReduce($K8, $vm, $fj);
        pG:
        ++$Km;
        goto Rl;
        ZO:
        $K8 = $this->_multiplyReduce($K8, $iM[bindec(substr($P_, $YK, $dh + 1))], $vm, $fj);
        $YK += $dh + 1;
        goto PI;
        zH:
        $K8 = $this->_squareReduce($K8, $vm, $fj);
        ++$YK;
        PI:
        iu:
        goto X1;
        Lx:
        $o_ = new Math_BigInteger();
        $o_->value = $this->_reduce($K8, $vm, $fj);
        return $o_;
    }
    function _reduce($Vl, $rL, $fj)
    {
        switch ($fj) {
            case MATH_BIGINTEGER_MONTGOMERY:
                return $this->_montgomery($Vl, $rL);
            case MATH_BIGINTEGER_BARRETT:
                return $this->_barrett($Vl, $rL);
            case MATH_BIGINTEGER_POWEROF2:
                $rD = new Math_BigInteger();
                $rD->value = $Vl;
                $DE = new Math_BigInteger();
                $DE->value = $rL;
                return $Vl->_mod2($rL);
            case MATH_BIGINTEGER_CLASSIC:
                $rD = new Math_BigInteger();
                $rD->value = $Vl;
                $DE = new Math_BigInteger();
                $DE->value = $rL;
                list(, $o_) = $rD->divide($DE);
                return $o_->value;
            case MATH_BIGINTEGER_NONE:
                return $Vl;
            default:
        }
        XF:
        Kc:
    }
    function _prepareReduce($Vl, $rL, $fj)
    {
        if (!($fj == MATH_BIGINTEGER_MONTGOMERY)) {
            goto Qx;
        }
        return $this->_prepMontgomery($Vl, $rL);
        Qx:
        return $this->_reduce($Vl, $rL, $fj);
    }
    function _multiplyReduce($Vl, $h6, $rL, $fj)
    {
        if (!($fj == MATH_BIGINTEGER_MONTGOMERY)) {
            goto Gv;
        }
        return $this->_montgomeryMultiply($Vl, $h6, $rL);
        Gv:
        $o_ = $this->_multiply($Vl, false, $h6, false);
        return $this->_reduce($o_[MATH_BIGINTEGER_VALUE], $rL, $fj);
    }
    function _squareReduce($Vl, $rL, $fj)
    {
        if (!($fj == MATH_BIGINTEGER_MONTGOMERY)) {
            goto pl;
        }
        return $this->_montgomeryMultiply($Vl, $Vl, $rL);
        pl:
        return $this->_reduce($this->_square($Vl), $rL, $fj);
    }
    function _mod2($rL)
    {
        $o_ = new Math_BigInteger();
        $o_->value = array(1);
        return $this->bitwise_and($rL->subtract($o_));
    }
    function _barrett($rL, $ex)
    {
        static $hQ = array(MATH_BIGINTEGER_VARIABLE => array(), MATH_BIGINTEGER_DATA => array());
        $uA = count($ex);
        if (!(count($rL) > 2 * $uA)) {
            goto vB;
        }
        $rD = new Math_BigInteger();
        $DE = new Math_BigInteger();
        $rD->value = $rL;
        $DE->value = $ex;
        list(, $o_) = $rD->divide($DE);
        return $o_->value;
        vB:
        if (!($uA < 5)) {
            goto lP;
        }
        return $this->_regularBarrett($rL, $ex);
        lP:
        if (($T1 = array_search($ex, $hQ[MATH_BIGINTEGER_VARIABLE])) === false) {
            goto lT;
        }
        extract($hQ[MATH_BIGINTEGER_DATA][$T1]);
        goto M_;
        lT:
        $T1 = count($hQ[MATH_BIGINTEGER_VARIABLE]);
        $hQ[MATH_BIGINTEGER_VARIABLE][] = $ex;
        $rD = new Math_BigInteger();
        $wp =& $rD->value;
        $wp = $this->_array_repeat(0, $uA + ($uA >> 1));
        $wp[] = 1;
        $DE = new Math_BigInteger();
        $DE->value = $ex;
        list($ti, $JI) = $rD->divide($DE);
        $ti = $ti->value;
        $JI = $JI->value;
        $hQ[MATH_BIGINTEGER_DATA][] = array("\x75" => $ti, "\155\61" => $JI);
        M_:
        $sy = $uA + ($uA >> 1);
        $Tb = array_slice($rL, 0, $sy);
        $ru = array_slice($rL, $sy);
        $Tb = $this->_trim($Tb);
        $o_ = $this->_multiply($ru, false, $JI, false);
        $rL = $this->_add($Tb, false, $o_[MATH_BIGINTEGER_VALUE], false);
        if (!($uA & 1)) {
            goto OK;
        }
        return $this->_regularBarrett($rL[MATH_BIGINTEGER_VALUE], $ex);
        OK:
        $o_ = array_slice($rL[MATH_BIGINTEGER_VALUE], $uA - 1);
        $o_ = $this->_multiply($o_, false, $ti, false);
        $o_ = array_slice($o_[MATH_BIGINTEGER_VALUE], ($uA >> 1) + 1);
        $o_ = $this->_multiply($o_, false, $ex, false);
        $K8 = $this->_subtract($rL[MATH_BIGINTEGER_VALUE], false, $o_[MATH_BIGINTEGER_VALUE], false);
        Sr:
        if (!($this->_compare($K8[MATH_BIGINTEGER_VALUE], $K8[MATH_BIGINTEGER_SIGN], $ex, false) >= 0)) {
            goto mS;
        }
        $K8 = $this->_subtract($K8[MATH_BIGINTEGER_VALUE], $K8[MATH_BIGINTEGER_SIGN], $ex, false);
        goto Sr;
        mS:
        return $K8[MATH_BIGINTEGER_VALUE];
    }
    function _regularBarrett($Vl, $rL)
    {
        static $hQ = array(MATH_BIGINTEGER_VARIABLE => array(), MATH_BIGINTEGER_DATA => array());
        $s1 = count($rL);
        if (!(count($Vl) > 2 * $s1)) {
            goto UQ;
        }
        $rD = new Math_BigInteger();
        $DE = new Math_BigInteger();
        $rD->value = $Vl;
        $DE->value = $rL;
        list(, $o_) = $rD->divide($DE);
        return $o_->value;
        UQ:
        if (!(($T1 = array_search($rL, $hQ[MATH_BIGINTEGER_VARIABLE])) === false)) {
            goto gV;
        }
        $T1 = count($hQ[MATH_BIGINTEGER_VARIABLE]);
        $hQ[MATH_BIGINTEGER_VARIABLE][] = $rL;
        $rD = new Math_BigInteger();
        $wp =& $rD->value;
        $wp = $this->_array_repeat(0, 2 * $s1);
        $wp[] = 1;
        $DE = new Math_BigInteger();
        $DE->value = $rL;
        list($o_, ) = $rD->divide($DE);
        $hQ[MATH_BIGINTEGER_DATA][] = $o_->value;
        gV:
        $o_ = array_slice($Vl, $s1 - 1);
        $o_ = $this->_multiply($o_, false, $hQ[MATH_BIGINTEGER_DATA][$T1], false);
        $o_ = array_slice($o_[MATH_BIGINTEGER_VALUE], $s1 + 1);
        $K8 = array_slice($Vl, 0, $s1 + 1);
        $o_ = $this->_multiplyLower($o_, false, $rL, false, $s1 + 1);
        if (!($this->_compare($K8, false, $o_[MATH_BIGINTEGER_VALUE], $o_[MATH_BIGINTEGER_SIGN]) < 0)) {
            goto zM;
        }
        $wE = $this->_array_repeat(0, $s1 + 1);
        $wE[count($wE)] = 1;
        $K8 = $this->_add($K8, false, $wE, false);
        $K8 = $K8[MATH_BIGINTEGER_VALUE];
        zM:
        $K8 = $this->_subtract($K8, false, $o_[MATH_BIGINTEGER_VALUE], $o_[MATH_BIGINTEGER_SIGN]);
        VL:
        if (!($this->_compare($K8[MATH_BIGINTEGER_VALUE], $K8[MATH_BIGINTEGER_SIGN], $rL, false) > 0)) {
            goto eL;
        }
        $K8 = $this->_subtract($K8[MATH_BIGINTEGER_VALUE], $K8[MATH_BIGINTEGER_SIGN], $rL, false);
        goto VL;
        eL:
        return $K8[MATH_BIGINTEGER_VALUE];
    }
    function _multiplyLower($Ox, $jd, $gj, $mb, $Va)
    {
        $oy = count($Ox);
        $S2 = count($gj);
        if (!(!$oy || !$S2)) {
            goto pz;
        }
        return array(MATH_BIGINTEGER_VALUE => array(), MATH_BIGINTEGER_SIGN => false);
        pz:
        if (!($oy < $S2)) {
            goto fd;
        }
        $o_ = $Ox;
        $Ox = $gj;
        $gj = $o_;
        $oy = count($Ox);
        $S2 = count($gj);
        fd:
        $S9 = $this->_array_repeat(0, $oy + $S2);
        $F4 = 0;
        $dh = 0;
        BW:
        if (!($dh < $oy)) {
            goto JX;
        }
        $o_ = $Ox[$dh] * $gj[0] + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $S9[$dh] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        Fk:
        ++$dh;
        goto BW;
        JX:
        if (!($dh < $Va)) {
            goto XY;
        }
        $S9[$dh] = $F4;
        XY:
        $YK = 1;
        sk:
        if (!($YK < $S2)) {
            goto BQ;
        }
        $F4 = 0;
        $dh = 0;
        $Km = $YK;
        P4:
        if (!($dh < $oy && $Km < $Va)) {
            goto Og;
        }
        $o_ = $S9[$Km] + $Ox[$dh] * $gj[$YK] + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $S9[$Km] = (int) ($o_ - MATH_BIGINTEGER_BASE_FULL * $F4);
        dD:
        ++$dh;
        ++$Km;
        goto P4;
        Og:
        if (!($Km < $Va)) {
            goto WT;
        }
        $S9[$Km] = $F4;
        WT:
        Tt:
        ++$YK;
        goto sk;
        BQ:
        return array(MATH_BIGINTEGER_VALUE => $this->_trim($S9), MATH_BIGINTEGER_SIGN => $jd != $mb);
    }
    function _montgomery($Vl, $rL)
    {
        static $hQ = array(MATH_BIGINTEGER_VARIABLE => array(), MATH_BIGINTEGER_DATA => array());
        if (!(($T1 = array_search($rL, $hQ[MATH_BIGINTEGER_VARIABLE])) === false)) {
            goto Uo;
        }
        $T1 = count($hQ[MATH_BIGINTEGER_VARIABLE]);
        $hQ[MATH_BIGINTEGER_VARIABLE][] = $Vl;
        $hQ[MATH_BIGINTEGER_DATA][] = $this->_modInverse67108864($rL);
        Uo:
        $Km = count($rL);
        $K8 = array(MATH_BIGINTEGER_VALUE => $Vl);
        $YK = 0;
        B6:
        if (!($YK < $Km)) {
            goto A0;
        }
        $o_ = $K8[MATH_BIGINTEGER_VALUE][$YK] * $hQ[MATH_BIGINTEGER_DATA][$T1];
        $o_ = $o_ - MATH_BIGINTEGER_BASE_FULL * (MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31);
        $o_ = $this->_regularMultiply(array($o_), $rL);
        $o_ = array_merge($this->_array_repeat(0, $YK), $o_);
        $K8 = $this->_add($K8[MATH_BIGINTEGER_VALUE], false, $o_, false);
        CF:
        ++$YK;
        goto B6;
        A0:
        $K8[MATH_BIGINTEGER_VALUE] = array_slice($K8[MATH_BIGINTEGER_VALUE], $Km);
        if (!($this->_compare($K8, false, $rL, false) >= 0)) {
            goto yC;
        }
        $K8 = $this->_subtract($K8[MATH_BIGINTEGER_VALUE], false, $rL, false);
        yC:
        return $K8[MATH_BIGINTEGER_VALUE];
    }
    function _montgomeryMultiply($Vl, $h6, $ex)
    {
        $o_ = $this->_multiply($Vl, false, $h6, false);
        return $this->_montgomery($o_[MATH_BIGINTEGER_VALUE], $ex);
        static $hQ = array(MATH_BIGINTEGER_VARIABLE => array(), MATH_BIGINTEGER_DATA => array());
        if (!(($T1 = array_search($ex, $hQ[MATH_BIGINTEGER_VARIABLE])) === false)) {
            goto TO;
        }
        $T1 = count($hQ[MATH_BIGINTEGER_VARIABLE]);
        $hQ[MATH_BIGINTEGER_VARIABLE][] = $ex;
        $hQ[MATH_BIGINTEGER_DATA][] = $this->_modInverse67108864($ex);
        TO:
        $rL = max(count($Vl), count($h6), count($ex));
        $Vl = array_pad($Vl, $rL, 0);
        $h6 = array_pad($h6, $rL, 0);
        $ex = array_pad($ex, $rL, 0);
        $Ll = array(MATH_BIGINTEGER_VALUE => $this->_array_repeat(0, $rL + 1));
        $YK = 0;
        dK:
        if (!($YK < $rL)) {
            goto E8;
        }
        $o_ = $Ll[MATH_BIGINTEGER_VALUE][0] + $Vl[$YK] * $h6[0];
        $o_ = $o_ - MATH_BIGINTEGER_BASE_FULL * (MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31);
        $o_ = $o_ * $hQ[MATH_BIGINTEGER_DATA][$T1];
        $o_ = $o_ - MATH_BIGINTEGER_BASE_FULL * (MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31);
        $o_ = $this->_add($this->_regularMultiply(array($Vl[$YK]), $h6), false, $this->_regularMultiply(array($o_), $ex), false);
        $Ll = $this->_add($Ll[MATH_BIGINTEGER_VALUE], false, $o_[MATH_BIGINTEGER_VALUE], false);
        $Ll[MATH_BIGINTEGER_VALUE] = array_slice($Ll[MATH_BIGINTEGER_VALUE], 1);
        dX:
        ++$YK;
        goto dK;
        E8:
        if (!($this->_compare($Ll[MATH_BIGINTEGER_VALUE], false, $ex, false) >= 0)) {
            goto Nc;
        }
        $Ll = $this->_subtract($Ll[MATH_BIGINTEGER_VALUE], false, $ex, false);
        Nc:
        return $Ll[MATH_BIGINTEGER_VALUE];
    }
    function _prepMontgomery($Vl, $rL)
    {
        $rD = new Math_BigInteger();
        $rD->value = array_merge($this->_array_repeat(0, count($rL)), $Vl);
        $DE = new Math_BigInteger();
        $DE->value = $rL;
        list(, $o_) = $rD->divide($DE);
        return $o_->value;
    }
    function _modInverse67108864($Vl)
    {
        $Vl = -$Vl[0];
        $K8 = $Vl & 0x3;
        $K8 = $K8 * (2 - $Vl * $K8) & 0xf;
        $K8 = $K8 * (2 - ($Vl & 0xff) * $K8) & 0xff;
        $K8 = $K8 * (2 - ($Vl & 0xffff) * $K8 & 0xffff) & 0xffff;
        $K8 = fmod($K8 * (2 - fmod($Vl * $K8, MATH_BIGINTEGER_BASE_FULL)), MATH_BIGINTEGER_BASE_FULL);
        return $K8 & MATH_BIGINTEGER_MAX_DIGIT;
    }
    function modInverse($rL)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_invert($this->value, $rL->value);
                return $o_->value === false ? false : $this->_normalize($o_);
        }
        Qz:
        AV:
        static $L5, $Kr;
        if (isset($L5)) {
            goto H3;
        }
        $L5 = new Math_BigInteger();
        $Kr = new Math_BigInteger(1);
        H3:
        $rL = $rL->abs();
        if (!($this->compare($L5) < 0)) {
            goto uY;
        }
        $o_ = $this->abs();
        $o_ = $o_->modInverse($rL);
        return $this->_normalize($rL->subtract($o_));
        uY:
        extract($this->extendedGCD($rL));
        if ($KE->equals($Kr)) {
            goto QT;
        }
        return false;
        QT:
        $Vl = $Vl->compare($L5) < 0 ? $Vl->add($rL) : $Vl;
        return $this->compare($L5) < 0 ? $this->_normalize($rL->subtract($Vl)) : $this->_normalize($Vl);
    }
    function extendedGCD($rL)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                extract(gmp_gcdext($this->value, $rL->value));
                return array("\x67\143\144" => $this->_normalize(new Math_BigInteger($I6)), "\170" => $this->_normalize(new Math_BigInteger($dw)), "\x79" => $this->_normalize(new Math_BigInteger($wW)));
            case MATH_BIGINTEGER_MODE_BCMATH:
                $ti = $this->value;
                $CR = $rL->value;
                $Ll = "\61";
                $g2 = "\x30";
                $gs = "\x30";
                $eT = "\61";
                E5:
                if (!(bccomp($CR, "\x30", 0) != 0)) {
                    goto Jf;
                }
                $A5 = bcdiv($ti, $CR, 0);
                $o_ = $ti;
                $ti = $CR;
                $CR = bcsub($o_, bcmul($CR, $A5, 0), 0);
                $o_ = $Ll;
                $Ll = $gs;
                $gs = bcsub($o_, bcmul($Ll, $A5, 0), 0);
                $o_ = $g2;
                $g2 = $eT;
                $eT = bcsub($o_, bcmul($g2, $A5, 0), 0);
                goto E5;
                Jf:
                return array("\x67\x63\x64" => $this->_normalize(new Math_BigInteger($ti)), "\170" => $this->_normalize(new Math_BigInteger($Ll)), "\x79" => $this->_normalize(new Math_BigInteger($g2)));
        }
        Gx:
        wJ:
        $h6 = $rL->copy();
        $Vl = $this->copy();
        $I6 = new Math_BigInteger();
        $I6->value = array(1);
        gQ:
        if ($Vl->value[0] & 1 || $h6->value[0] & 1) {
            goto uB;
        }
        $Vl->_rshift(1);
        $h6->_rshift(1);
        $I6->_lshift(1);
        goto gQ;
        uB:
        $ti = $Vl->copy();
        $CR = $h6->copy();
        $Ll = new Math_BigInteger();
        $g2 = new Math_BigInteger();
        $gs = new Math_BigInteger();
        $eT = new Math_BigInteger();
        $Ll->value = $eT->value = $I6->value = array(1);
        $g2->value = $gs->value = array();
        Zx:
        if (empty($ti->value)) {
            goto bi;
        }
        zs:
        if ($ti->value[0] & 1) {
            goto jL;
        }
        $ti->_rshift(1);
        if (!(!empty($Ll->value) && $Ll->value[0] & 1 || !empty($g2->value) && $g2->value[0] & 1)) {
            goto WW;
        }
        $Ll = $Ll->add($h6);
        $g2 = $g2->subtract($Vl);
        WW:
        $Ll->_rshift(1);
        $g2->_rshift(1);
        goto zs;
        jL:
        Ey:
        if ($CR->value[0] & 1) {
            goto es;
        }
        $CR->_rshift(1);
        if (!(!empty($eT->value) && $eT->value[0] & 1 || !empty($gs->value) && $gs->value[0] & 1)) {
            goto Jj;
        }
        $gs = $gs->add($h6);
        $eT = $eT->subtract($Vl);
        Jj:
        $gs->_rshift(1);
        $eT->_rshift(1);
        goto Ey;
        es:
        if ($ti->compare($CR) >= 0) {
            goto lm;
        }
        $CR = $CR->subtract($ti);
        $gs = $gs->subtract($Ll);
        $eT = $eT->subtract($g2);
        goto Zd;
        lm:
        $ti = $ti->subtract($CR);
        $Ll = $Ll->subtract($gs);
        $g2 = $g2->subtract($eT);
        Zd:
        goto Zx;
        bi:
        return array("\147\x63\x64" => $this->_normalize($I6->multiply($CR)), "\x78" => $this->_normalize($gs), "\x79" => $this->_normalize($eT));
    }
    function gcd($rL)
    {
        extract($this->extendedGCD($rL));
        return $KE;
    }
    function abs()
    {
        $o_ = new Math_BigInteger();
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_->value = gmp_abs($this->value);
                goto Th;
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_->value = bccomp($this->value, "\60", 0) < 0 ? substr($this->value, 1) : $this->value;
                goto Th;
            default:
                $o_->value = $this->value;
        }
        Mr:
        Th:
        return $o_;
    }
    function compare($h6)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                return gmp_cmp($this->value, $h6->value);
            case MATH_BIGINTEGER_MODE_BCMATH:
                return bccomp($this->value, $h6->value, 0);
        }
        dY:
        nl:
        return $this->_compare($this->value, $this->is_negative, $h6->value, $h6->is_negative);
    }
    function _compare($Ox, $jd, $gj, $mb)
    {
        if (!($jd != $mb)) {
            goto Cb;
        }
        return !$jd && $mb ? 1 : -1;
        Cb:
        $K8 = $jd ? -1 : 1;
        if (!(count($Ox) != count($gj))) {
            goto pF;
        }
        return count($Ox) > count($gj) ? $K8 : -$K8;
        pF:
        $z0 = max(count($Ox), count($gj));
        $Ox = array_pad($Ox, $z0, 0);
        $gj = array_pad($gj, $z0, 0);
        $YK = count($Ox) - 1;
        IP:
        if (!($YK >= 0)) {
            goto Im;
        }
        if (!($Ox[$YK] != $gj[$YK])) {
            goto eQ;
        }
        return $Ox[$YK] > $gj[$YK] ? $K8 : -$K8;
        eQ:
        yp:
        --$YK;
        goto IP;
        Im:
        return 0;
    }
    function equals($Vl)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                return gmp_cmp($this->value, $Vl->value) == 0;
            default:
                return $this->value === $Vl->value && $this->is_negative == $Vl->is_negative;
        }
        L7:
        bG:
    }
    function setPrecision($bm)
    {
        $this->precision = $bm;
        if (MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_BCMATH) {
            goto ng;
        }
        $this->bitmask = new Math_BigInteger(bcpow("\x32", $bm, 0));
        goto NJ;
        ng:
        $this->bitmask = new Math_BigInteger(chr((1 << ($bm & 0x7)) - 1) . str_repeat(chr(0xff), $bm >> 3), 256);
        NJ:
        $o_ = $this->_normalize($this);
        $this->value = $o_->value;
    }
    function bitwise_and($Vl)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_and($this->value, $Vl->value);
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $Eo = $this->toBytes();
                $Uc = $Vl->toBytes();
                $k9 = max(strlen($Eo), strlen($Uc));
                $Eo = str_pad($Eo, $k9, chr(0), STR_PAD_LEFT);
                $Uc = str_pad($Uc, $k9, chr(0), STR_PAD_LEFT);
                return $this->_normalize(new Math_BigInteger($Eo & $Uc, 256));
        }
        oA:
        cA:
        $K8 = $this->copy();
        $k9 = min(count($Vl->value), count($this->value));
        $K8->value = array_slice($K8->value, 0, $k9);
        $YK = 0;
        g_:
        if (!($YK < $k9)) {
            goto HE;
        }
        $K8->value[$YK] &= $Vl->value[$YK];
        ss:
        ++$YK;
        goto g_;
        HE:
        return $this->_normalize($K8);
    }
    function bitwise_or($Vl)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_or($this->value, $Vl->value);
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $Eo = $this->toBytes();
                $Uc = $Vl->toBytes();
                $k9 = max(strlen($Eo), strlen($Uc));
                $Eo = str_pad($Eo, $k9, chr(0), STR_PAD_LEFT);
                $Uc = str_pad($Uc, $k9, chr(0), STR_PAD_LEFT);
                return $this->_normalize(new Math_BigInteger($Eo | $Uc, 256));
        }
        f1:
        pg:
        $k9 = max(count($this->value), count($Vl->value));
        $K8 = $this->copy();
        $K8->value = array_pad($K8->value, $k9, 0);
        $Vl->value = array_pad($Vl->value, $k9, 0);
        $YK = 0;
        z5:
        if (!($YK < $k9)) {
            goto dL;
        }
        $K8->value[$YK] |= $Vl->value[$YK];
        fk:
        ++$YK;
        goto z5;
        dL:
        return $this->_normalize($K8);
    }
    function bitwise_xor($Vl)
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                $o_ = new Math_BigInteger();
                $o_->value = gmp_xor(gmp_abs($this->value), gmp_abs($Vl->value));
                return $this->_normalize($o_);
            case MATH_BIGINTEGER_MODE_BCMATH:
                $Eo = $this->toBytes();
                $Uc = $Vl->toBytes();
                $k9 = max(strlen($Eo), strlen($Uc));
                $Eo = str_pad($Eo, $k9, chr(0), STR_PAD_LEFT);
                $Uc = str_pad($Uc, $k9, chr(0), STR_PAD_LEFT);
                return $this->_normalize(new Math_BigInteger($Eo ^ $Uc, 256));
        }
        jw:
        wu:
        $k9 = max(count($this->value), count($Vl->value));
        $K8 = $this->copy();
        $K8->is_negative = false;
        $K8->value = array_pad($K8->value, $k9, 0);
        $Vl->value = array_pad($Vl->value, $k9, 0);
        $YK = 0;
        IM:
        if (!($YK < $k9)) {
            goto Bg;
        }
        $K8->value[$YK] ^= $Vl->value[$YK];
        q8:
        ++$YK;
        goto IM;
        Bg:
        return $this->_normalize($K8);
    }
    function bitwise_not()
    {
        $o_ = $this->toBytes();
        if (!($o_ == '')) {
            goto dw;
        }
        return $this->_normalize(new Math_BigInteger());
        dw:
        $Vd = decbin(ord($o_[0]));
        $o_ = ~$o_;
        $JC = decbin(ord($o_[0]));
        if (!(strlen($JC) == 8)) {
            goto I2;
        }
        $JC = substr($JC, strpos($JC, "\60"));
        I2:
        $o_[0] = chr(bindec($JC));
        $eJ = strlen($Vd) + 8 * strlen($o_) - 8;
        $Y2 = $this->precision - $eJ;
        if (!($Y2 <= 0)) {
            goto x2;
        }
        return $this->_normalize(new Math_BigInteger($o_, 256));
        x2:
        $yI = chr((1 << ($Y2 & 0x7)) - 1) . str_repeat(chr(0xff), $Y2 >> 3);
        $this->_base256_lshift($yI, $eJ);
        $o_ = str_pad($o_, strlen($yI), chr(0), STR_PAD_LEFT);
        return $this->_normalize(new Math_BigInteger($yI | $o_, 256));
    }
    function bitwise_rightShift($d9)
    {
        $o_ = new Math_BigInteger();
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                static $Wj;
                if (isset($Wj)) {
                    goto uF;
                }
                $Wj = gmp_init("\62");
                uF:
                $o_->value = gmp_div_q($this->value, gmp_pow($Wj, $d9));
                goto V5;
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_->value = bcdiv($this->value, bcpow("\x32", $d9, 0), 0);
                goto V5;
            default:
                $o_->value = $this->value;
                $o_->_rshift($d9);
        }
        sj:
        V5:
        return $this->_normalize($o_);
    }
    function bitwise_leftShift($d9)
    {
        $o_ = new Math_BigInteger();
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                static $Wj;
                if (isset($Wj)) {
                    goto Di;
                }
                $Wj = gmp_init("\x32");
                Di:
                $o_->value = gmp_mul($this->value, gmp_pow($Wj, $d9));
                goto Y9;
            case MATH_BIGINTEGER_MODE_BCMATH:
                $o_->value = bcmul($this->value, bcpow("\62", $d9, 0), 0);
                goto Y9;
            default:
                $o_->value = $this->value;
                $o_->_lshift($d9);
        }
        nE:
        Y9:
        return $this->_normalize($o_);
    }
    function bitwise_leftRotate($d9)
    {
        $bm = $this->toBytes();
        if ($this->precision > 0) {
            goto YI;
        }
        $o_ = ord($bm[0]);
        $YK = 0;
        xB:
        if (!($o_ >> $YK)) {
            goto JV;
        }
        Q2:
        ++$YK;
        goto xB;
        JV:
        $B6 = 8 * strlen($bm) - 8 + $YK;
        $H2 = chr((1 << ($B6 & 0x7)) - 1) . str_repeat(chr(0xff), $B6 >> 3);
        goto wN;
        YI:
        $B6 = $this->precision;
        if (MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_BCMATH) {
            goto R9;
        }
        $H2 = $this->bitmask->toBytes();
        goto mv;
        R9:
        $H2 = $this->bitmask->subtract(new Math_BigInteger(1));
        $H2 = $H2->toBytes();
        mv:
        wN:
        if (!($d9 < 0)) {
            goto a9;
        }
        $d9 += $B6;
        a9:
        $d9 %= $B6;
        if ($d9) {
            goto CO;
        }
        return $this->copy();
        CO:
        $Eo = $this->bitwise_leftShift($d9);
        $Eo = $Eo->bitwise_and(new Math_BigInteger($H2, 256));
        $Uc = $this->bitwise_rightShift($B6 - $d9);
        $K8 = MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_BCMATH ? $Eo->bitwise_or($Uc) : $Eo->add($Uc);
        return $this->_normalize($K8);
    }
    function bitwise_rightRotate($d9)
    {
        return $this->bitwise_leftRotate(-$d9);
    }
    function setRandomGenerator($XM)
    {
    }
    function _random_number_helper($z0)
    {
        if (function_exists("\143\162\x79\160\x74\137\x72\x61\x6e\x64\157\155\x5f\x73\164\162\x69\x6e\147")) {
            goto XA;
        }
        $sC = '';
        if (!($z0 & 1)) {
            goto gY;
        }
        $sC .= chr(mt_rand(0, 255));
        gY:
        $Rz = $z0 >> 1;
        $YK = 0;
        cI:
        if (!($YK < $Rz)) {
            goto kN;
        }
        $sC .= pack("\156", mt_rand(0, 0xffff));
        Ob:
        ++$YK;
        goto cI;
        kN:
        goto RW;
        XA:
        $sC = crypt_random_string($z0);
        RW:
        return new Math_BigInteger($sC, 256);
    }
    function random($mj, $Zc = false)
    {
        if (!($mj === false)) {
            goto YO;
        }
        return false;
        YO:
        if ($Zc === false) {
            goto cL;
        }
        $cq = $mj;
        $fw = $Zc;
        goto Yy;
        cL:
        $fw = $mj;
        $cq = $this;
        Yy:
        $xt = $fw->compare($cq);
        if (!$xt) {
            goto W_;
        }
        if ($xt < 0) {
            goto hk;
        }
        goto xd;
        W_:
        return $this->_normalize($cq);
        goto xd;
        hk:
        $o_ = $fw;
        $fw = $cq;
        $cq = $o_;
        xd:
        static $Kr;
        if (isset($Kr)) {
            goto q9;
        }
        $Kr = new Math_BigInteger(1);
        q9:
        $fw = $fw->subtract($cq->subtract($Kr));
        $z0 = strlen(ltrim($fw->toBytes(), chr(0)));
        $if = new Math_BigInteger(chr(1) . str_repeat("\0", $z0), 256);
        $sC = $this->_random_number_helper($z0);
        list($iK) = $if->divide($fw);
        $iK = $iK->multiply($fw);
        Za:
        if (!($sC->compare($iK) >= 0)) {
            goto KR;
        }
        $sC = $sC->subtract($iK);
        $if = $if->subtract($iK);
        $sC = $sC->bitwise_leftShift(8);
        $sC = $sC->add($this->_random_number_helper(1));
        $if = $if->bitwise_leftShift(8);
        list($iK) = $if->divide($fw);
        $iK = $iK->multiply($fw);
        goto Za;
        KR:
        list(, $sC) = $sC->divide($fw);
        return $this->_normalize($sC->add($cq));
    }
    function randomPrime($mj, $Zc = false, $o4 = false)
    {
        if (!($mj === false)) {
            goto yL;
        }
        return false;
        yL:
        if ($Zc === false) {
            goto eM;
        }
        $cq = $mj;
        $fw = $Zc;
        goto NL;
        eM:
        $fw = $mj;
        $cq = $this;
        NL:
        $xt = $fw->compare($cq);
        if (!$xt) {
            goto Nz;
        }
        if ($xt < 0) {
            goto gI;
        }
        goto nn;
        Nz:
        return $cq->isPrime() ? $cq : false;
        goto nn;
        gI:
        $o_ = $fw;
        $fw = $cq;
        $cq = $o_;
        nn:
        static $Kr, $Wj;
        if (isset($Kr)) {
            goto l5;
        }
        $Kr = new Math_BigInteger(1);
        $Wj = new Math_BigInteger(2);
        l5:
        $Sf = time();
        $Vl = $this->random($cq, $fw);
        if (!(MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_GMP && extension_loaded("\x67\x6d\x70") && version_compare(PHP_VERSION, "\65\x2e\62\x2e\x30", "\76\75"))) {
            goto cp;
        }
        $lU = new Math_BigInteger();
        $lU->value = gmp_nextprime($Vl->value);
        if (!($lU->compare($fw) <= 0)) {
            goto UD;
        }
        return $lU;
        UD:
        if ($cq->equals($Vl)) {
            goto cd;
        }
        $Vl = $Vl->subtract($Kr);
        cd:
        return $Vl->randomPrime($cq, $Vl);
        cp:
        if (!$Vl->equals($Wj)) {
            goto oJ;
        }
        return $Vl;
        oJ:
        $Vl->_make_odd();
        if (!($Vl->compare($fw) > 0)) {
            goto R6;
        }
        if (!$cq->equals($fw)) {
            goto JD;
        }
        return false;
        JD:
        $Vl = $cq->copy();
        $Vl->_make_odd();
        R6:
        $db = $Vl->copy();
        Sw:
        if (!true) {
            goto hh;
        }
        if (!($o4 !== false && time() - $Sf > $o4)) {
            goto bB;
        }
        return false;
        bB:
        if (!$Vl->isPrime()) {
            goto eD;
        }
        return $Vl;
        eD:
        $Vl = $Vl->add($Wj);
        if (!($Vl->compare($fw) > 0)) {
            goto pw;
        }
        $Vl = $cq->copy();
        if (!$Vl->equals($Wj)) {
            goto Rc;
        }
        return $Vl;
        Rc:
        $Vl->_make_odd();
        pw:
        if (!$Vl->equals($db)) {
            goto tU;
        }
        return false;
        tU:
        goto Sw;
        hh:
    }
    function _make_odd()
    {
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                gmp_setbit($this->value, 0);
                goto A3;
            case MATH_BIGINTEGER_MODE_BCMATH:
                if (!($this->value[strlen($this->value) - 1] % 2 == 0)) {
                    goto Tw;
                }
                $this->value = bcadd($this->value, "\x31");
                Tw:
                goto A3;
            default:
                $this->value[0] |= 1;
        }
        aJ:
        A3:
    }
    function isPrime($wW = false)
    {
        $k9 = strlen($this->toBytes());
        if ($wW) {
            goto K5;
        }
        if ($k9 >= 163) {
            goto mB;
        }
        if ($k9 >= 106) {
            goto sm;
        }
        if ($k9 >= 81) {
            goto Cy;
        }
        if ($k9 >= 68) {
            goto Kk;
        }
        if ($k9 >= 56) {
            goto lL;
        }
        if ($k9 >= 50) {
            goto Hj;
        }
        if ($k9 >= 43) {
            goto JK;
        }
        if ($k9 >= 37) {
            goto KO;
        }
        if ($k9 >= 31) {
            goto fS;
        }
        if ($k9 >= 25) {
            goto yO;
        }
        if ($k9 >= 18) {
            goto LR;
        }
        $wW = 27;
        goto r4;
        LR:
        $wW = 18;
        r4:
        goto ut;
        yO:
        $wW = 15;
        ut:
        goto a1;
        fS:
        $wW = 12;
        a1:
        goto mA;
        KO:
        $wW = 9;
        mA:
        goto Nx;
        JK:
        $wW = 8;
        Nx:
        goto Ug;
        Hj:
        $wW = 7;
        Ug:
        goto QZ;
        lL:
        $wW = 6;
        QZ:
        goto PP;
        Kk:
        $wW = 5;
        PP:
        goto t_;
        Cy:
        $wW = 4;
        t_:
        goto X_;
        sm:
        $wW = 3;
        X_:
        goto To;
        mB:
        $wW = 2;
        To:
        K5:
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                return gmp_prob_prime($this->value, $wW) != 0;
            case MATH_BIGINTEGER_MODE_BCMATH:
                if (!($this->value === "\x32")) {
                    goto pi;
                }
                return true;
                pi:
                if (!($this->value[strlen($this->value) - 1] % 2 == 0)) {
                    goto FK;
                }
                return false;
                FK:
                goto AB;
            default:
                if (!($this->value == array(2))) {
                    goto H9;
                }
                return true;
                H9:
                if (!(~$this->value[0] & 1)) {
                    goto Gy;
                }
                return false;
                Gy:
        }
        ha:
        AB:
        static $wH, $L5, $Kr, $Wj;
        if (isset($wH)) {
            goto sq;
        }
        $wH = array(3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71, 73, 79, 83, 89, 97, 101, 103, 107, 109, 113, 127, 131, 137, 139, 149, 151, 157, 163, 167, 173, 179, 181, 191, 193, 197, 199, 211, 223, 227, 229, 233, 239, 241, 251, 257, 263, 269, 271, 277, 281, 283, 293, 307, 311, 313, 317, 331, 337, 347, 349, 353, 359, 367, 373, 379, 383, 389, 397, 401, 409, 419, 421, 431, 433, 439, 443, 449, 457, 461, 463, 467, 479, 487, 491, 499, 503, 509, 521, 523, 541, 547, 557, 563, 569, 571, 577, 587, 593, 599, 601, 607, 613, 617, 619, 631, 641, 643, 647, 653, 659, 661, 673, 677, 683, 691, 701, 709, 719, 727, 733, 739, 743, 751, 757, 761, 769, 773, 787, 797, 809, 811, 821, 823, 827, 829, 839, 853, 857, 859, 863, 877, 881, 883, 887, 907, 911, 919, 929, 937, 941, 947, 953, 967, 971, 977, 983, 991, 997);
        if (!(MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_INTERNAL)) {
            goto HT;
        }
        $YK = 0;
        e2:
        if (!($YK < count($wH))) {
            goto cF;
        }
        $wH[$YK] = new Math_BigInteger($wH[$YK]);
        mf:
        ++$YK;
        goto e2;
        cF:
        HT:
        $L5 = new Math_BigInteger();
        $Kr = new Math_BigInteger(1);
        $Wj = new Math_BigInteger(2);
        sq:
        if (!$this->equals($Kr)) {
            goto MX;
        }
        return false;
        MX:
        if (MATH_BIGINTEGER_MODE != MATH_BIGINTEGER_MODE_INTERNAL) {
            goto MQ;
        }
        $xj = $this->value;
        foreach ($wH as $Ge) {
            list(, $B0) = $this->_divide_digit($xj, $Ge);
            if ($B0) {
                goto rs;
            }
            return count($xj) == 1 && $xj[0] == $Ge;
            rs:
            RQ:
        }
        Vp:
        goto gP;
        MQ:
        foreach ($wH as $Ge) {
            list(, $B0) = $this->divide($Ge);
            if (!$B0->equals($L5)) {
                goto F7;
            }
            return $this->equals($Ge);
            F7:
            EH:
        }
        T4:
        gP:
        $rL = $this->copy();
        $tK = $rL->subtract($Kr);
        $Od = $rL->subtract($Wj);
        $B0 = $tK->copy();
        $wq = $B0->value;
        if (MATH_BIGINTEGER_MODE == MATH_BIGINTEGER_MODE_BCMATH) {
            goto zQ;
        }
        $YK = 0;
        $MW = count($wq);
        e_:
        if (!($YK < $MW)) {
            goto kV;
        }
        $o_ = ~$wq[$YK] & 0xffffff;
        $dh = 1;
        Id:
        if (!($o_ >> $dh & 1)) {
            goto rI;
        }
        L2:
        ++$dh;
        goto Id;
        rI:
        if (!($dh != 25)) {
            goto FG;
        }
        goto kV;
        FG:
        hI:
        ++$YK;
        goto e_;
        kV:
        $dw = 26 * $YK + $dh;
        $B0->_rshift($dw);
        goto OW;
        zQ:
        $dw = 0;
        QL:
        if (!($B0->value[strlen($B0->value) - 1] % 2 == 0)) {
            goto GN;
        }
        $B0->value = bcdiv($B0->value, "\62", 0);
        ++$dw;
        goto QL;
        GN:
        OW:
        $YK = 0;
        OG:
        if (!($YK < $wW)) {
            goto H_;
        }
        $Ll = $this->random($Wj, $Od);
        $h6 = $Ll->modPow($B0, $rL);
        if (!(!$h6->equals($Kr) && !$h6->equals($tK))) {
            goto Vy;
        }
        $dh = 1;
        g4:
        if (!($dh < $dw && !$h6->equals($tK))) {
            goto dC;
        }
        $h6 = $h6->modPow($Wj, $rL);
        if (!$h6->equals($Kr)) {
            goto LB;
        }
        return false;
        LB:
        TU:
        ++$dh;
        goto g4;
        dC:
        if ($h6->equals($tK)) {
            goto Ij;
        }
        return false;
        Ij:
        Vy:
        Qy:
        ++$YK;
        goto OG;
        H_:
        return true;
    }
    function _lshift($d9)
    {
        if (!($d9 == 0)) {
            goto lS;
        }
        return;
        lS:
        $gu = (int) ($d9 / MATH_BIGINTEGER_BASE);
        $d9 %= MATH_BIGINTEGER_BASE;
        $d9 = 1 << $d9;
        $F4 = 0;
        $YK = 0;
        FV:
        if (!($YK < count($this->value))) {
            goto Ws;
        }
        $o_ = $this->value[$YK] * $d9 + $F4;
        $F4 = MATH_BIGINTEGER_BASE === 26 ? intval($o_ / 0x4000000) : $o_ >> 31;
        $this->value[$YK] = (int) ($o_ - $F4 * MATH_BIGINTEGER_BASE_FULL);
        ao:
        ++$YK;
        goto FV;
        Ws:
        if (!$F4) {
            goto TQ;
        }
        $this->value[count($this->value)] = $F4;
        TQ:
        pj:
        if (!$gu--) {
            goto F1;
        }
        array_unshift($this->value, 0);
        goto pj;
        F1:
    }
    function _rshift($d9)
    {
        if (!($d9 == 0)) {
            goto AL;
        }
        return;
        AL:
        $gu = (int) ($d9 / MATH_BIGINTEGER_BASE);
        $d9 %= MATH_BIGINTEGER_BASE;
        $fi = MATH_BIGINTEGER_BASE - $d9;
        $ga = (1 << $d9) - 1;
        if (!$gu) {
            goto GM;
        }
        $this->value = array_slice($this->value, $gu);
        GM:
        $F4 = 0;
        $YK = count($this->value) - 1;
        CZ:
        if (!($YK >= 0)) {
            goto Fr;
        }
        $o_ = $this->value[$YK] >> $d9 | $F4;
        $F4 = ($this->value[$YK] & $ga) << $fi;
        $this->value[$YK] = $o_;
        yJ:
        --$YK;
        goto CZ;
        Fr:
        $this->value = $this->_trim($this->value);
    }
    function _normalize($K8)
    {
        $K8->precision = $this->precision;
        $K8->bitmask = $this->bitmask;
        switch (MATH_BIGINTEGER_MODE) {
            case MATH_BIGINTEGER_MODE_GMP:
                if (!($this->bitmask !== false)) {
                    goto cE;
                }
                $K8->value = gmp_and($K8->value, $K8->bitmask->value);
                cE:
                return $K8;
            case MATH_BIGINTEGER_MODE_BCMATH:
                if (empty($K8->bitmask->value)) {
                    goto qh;
                }
                $K8->value = bcmod($K8->value, $K8->bitmask->value);
                qh:
                return $K8;
        }
        r6:
        TV:
        $xj =& $K8->value;
        if (count($xj)) {
            goto rW;
        }
        return $K8;
        rW:
        $xj = $this->_trim($xj);
        if (empty($K8->bitmask->value)) {
            goto tg;
        }
        $k9 = min(count($xj), count($this->bitmask->value));
        $xj = array_slice($xj, 0, $k9);
        $YK = 0;
        JS:
        if (!($YK < $k9)) {
            goto Am;
        }
        $xj[$YK] = $xj[$YK] & $this->bitmask->value[$YK];
        kC:
        ++$YK;
        goto JS;
        Am:
        tg:
        return $K8;
    }
    function _trim($xj)
    {
        $YK = count($xj) - 1;
        Ce:
        if (!($YK >= 0)) {
            goto C4;
        }
        if (!$xj[$YK]) {
            goto wE;
        }
        goto C4;
        wE:
        unset($xj[$YK]);
        e8:
        --$YK;
        goto Ce;
        C4:
        return $xj;
    }
    function _array_repeat($Lz, $Qd)
    {
        return $Qd ? array_fill(0, $Qd, $Lz) : array();
    }
    function _base256_lshift(&$Vl, $d9)
    {
        if (!($d9 == 0)) {
            goto j8;
        }
        return;
        j8:
        $pv = $d9 >> 3;
        $d9 &= 7;
        $F4 = 0;
        $YK = strlen($Vl) - 1;
        WK:
        if (!($YK >= 0)) {
            goto pX;
        }
        $o_ = ord($Vl[$YK]) << $d9 | $F4;
        $Vl[$YK] = chr($o_);
        $F4 = $o_ >> 8;
        x3:
        --$YK;
        goto WK;
        pX:
        $F4 = $F4 != 0 ? chr($F4) : '';
        $Vl = $F4 . $Vl . str_repeat(chr(0), $pv);
    }
    function _base256_rshift(&$Vl, $d9)
    {
        if (!($d9 == 0)) {
            goto Gp;
        }
        $Vl = ltrim($Vl, chr(0));
        return '';
        Gp:
        $pv = $d9 >> 3;
        $d9 &= 7;
        $CD = '';
        if (!$pv) {
            goto Me;
        }
        $Sf = $pv > strlen($Vl) ? -strlen($Vl) : -$pv;
        $CD = substr($Vl, $Sf);
        $Vl = substr($Vl, 0, -$pv);
        Me:
        $F4 = 0;
        $fi = 8 - $d9;
        $YK = 0;
        YQ:
        if (!($YK < strlen($Vl))) {
            goto CH;
        }
        $o_ = ord($Vl[$YK]) >> $d9 | $F4;
        $F4 = ord($Vl[$YK]) << $fi & 0xff;
        $Vl[$YK] = chr($o_);
        Fi:
        ++$YK;
        goto YQ;
        CH:
        $Vl = ltrim($Vl, chr(0));
        $CD = chr($F4 >> $fi) . $CD;
        return ltrim($CD, chr(0));
    }
    function _int2bytes($Vl)
    {
        return ltrim(pack("\116", $Vl), chr(0));
    }
    function _bytes2int($Vl)
    {
        $o_ = unpack("\116\x69\x6e\x74", str_pad($Vl, 4, chr(0), STR_PAD_LEFT));
        return $o_["\151\x6e\164"];
    }
    function _encodeASN1Length($k9)
    {
        if (!($k9 <= 0x7f)) {
            goto jS;
        }
        return chr($k9);
        jS:
        $o_ = ltrim(pack("\116", $k9), chr(0));
        return pack("\x43\x61\52", 0x80 | strlen($o_), $o_);
    }
    function _safe_divide($Vl, $h6)
    {
        if (!(MATH_BIGINTEGER_BASE === 26)) {
            goto h0;
        }
        return (int) ($Vl / $h6);
        h0:
        return ($Vl - $Vl % $h6) / $h6;
    }
}
