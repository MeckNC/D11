<?php


if (!function_exists("\x63\162\171\160\164\x5f\162\141\156\x64\x6f\x6d\137\163\x74\162\151\156\x67")) {
    define("\103\x52\x59\x50\x54\137\122\101\x4e\x44\117\115\137\x49\x53\137\127\x49\x4e\104\117\127\123", strtoupper(substr(PHP_OS, 0, 3)) === "\x57\x49\116");
    function crypt_random_string($k9)
    {
        if ($k9) {
            goto Fh;
        }
        return '';
        Fh:
        if (CRYPT_RANDOM_IS_WINDOWS) {
            goto Ag;
        }
        if (!(extension_loaded("\157\x70\145\156\163\x73\x6c") && version_compare(PHP_VERSION, "\65\x2e\x33\x2e\60", "\x3e\75"))) {
            goto OS;
        }
        return openssl_random_pseudo_bytes($k9);
        OS:
        static $qw = true;
        if (!($qw === true)) {
            goto sx;
        }
        $qw = @fopen("\x2f\144\x65\x76\57\x75\x72\x61\156\144\157\155", "\162\x62");
        sx:
        if (!($qw !== true && $qw !== false)) {
            goto ux;
        }
        return fread($qw, $k9);
        ux:
        if (!extension_loaded("\x6d\x63\x72\x79\160\164")) {
            goto rj;
        }
        return @mcrypt_create_iv($k9, MCRYPT_DEV_URANDOM);
        rj:
        goto uE;
        Ag:
        if (!(extension_loaded("\x6d\143\162\171\160\164") && version_compare(PHP_VERSION, "\65\56\x33\x2e\x30", "\76\x3d"))) {
            goto N0;
        }
        return @mcrypt_create_iv($k9);
        N0:
        if (!(extension_loaded("\x6f\x70\145\156\x73\x73\x6c") && version_compare(PHP_VERSION, "\x35\56\63\56\x34", "\x3e\75"))) {
            goto ZR;
        }
        return openssl_random_pseudo_bytes($k9);
        ZR:
        uE:
        static $PT = false, $CR;
        if (!($PT === false)) {
            goto hd;
        }
        $Mr = session_id();
        $Fw = ini_get("\163\x65\x73\163\x69\x6f\x6e\x2e\x75\163\145\137\143\x6f\x6f\153\x69\x65\x73");
        $Rw = session_cache_limiter();
        $zm = isset($_SESSION) ? $_SESSION : false;
        if (!($Mr != '')) {
            goto nq;
        }
        session_write_close();
        nq:
        session_id(1);
        ini_set("\x73\x65\x73\x73\x69\x6f\x6e\56\x75\x73\x65\x5f\143\x6f\157\x6b\x69\x65\163", 0);
        session_cache_limiter('');
        session_start();
        $CR = $Jc = $_SESSION["\163\x65\145\x64"] = pack("\110\52", sha1((isset($_SERVER) ? phpseclib_safe_serialize($_SERVER) : '') . (isset($_POST) ? phpseclib_safe_serialize($_POST) : '') . (isset($_GET) ? phpseclib_safe_serialize($_GET) : '') . (isset($_COOKIE) ? phpseclib_safe_serialize($_COOKIE) : '') . phpseclib_safe_serialize($GLOBALS) . phpseclib_safe_serialize($_SESSION) . phpseclib_safe_serialize($zm)));
        if (isset($_SESSION["\x63\x6f\165\156\164"])) {
            goto eB;
        }
        $_SESSION["\x63\157\x75\x6e\164"] = 0;
        eB:
        $_SESSION["\143\x6f\x75\x6e\x74"]++;
        session_write_close();
        if ($Mr != '') {
            goto jP;
        }
        if ($zm !== false) {
            goto tv;
        }
        unset($_SESSION);
        goto Ye;
        tv:
        $_SESSION = $zm;
        unset($zm);
        Ye:
        goto Ch;
        jP:
        session_id($Mr);
        session_start();
        ini_set("\x73\x65\163\x73\x69\157\x6e\x2e\x75\163\x65\x5f\143\157\157\x6b\151\x65\163", $Fw);
        session_cache_limiter($Rw);
        Ch:
        $T1 = pack("\x48\52", sha1($Jc . "\x41"));
        $Be = pack("\x48\52", sha1($Jc . "\103"));
        switch (true) {
            case phpseclib_resolve_include_path("\103\162\171\x70\164\57\101\x45\123\x2e\160\150\x70"):
                if (class_exists("\x43\x72\171\x70\x74\x5f\x41\x45\x53")) {
                    goto lu;
                }
                include_once "\x41\105\123\x2e\160\150\160";
                lu:
                $PT = new Crypt_AES(CRYPT_AES_MODE_CTR);
                goto Ej;
            case phpseclib_resolve_include_path("\x43\x72\171\160\x74\57\x54\x77\157\146\x69\x73\150\x2e\160\x68\x70"):
                if (class_exists("\x43\162\x79\x70\164\137\124\x77\157\x66\x69\x73\150")) {
                    goto j0;
                }
                include_once "\124\167\x6f\x66\x69\x73\150\x2e\160\x68\160";
                j0:
                $PT = new Crypt_Twofish(CRYPT_TWOFISH_MODE_CTR);
                goto Ej;
            case phpseclib_resolve_include_path("\103\162\x79\x70\x74\57\x42\154\x6f\x77\146\151\163\x68\x2e\x70\x68\x70"):
                if (class_exists("\x43\x72\171\x70\164\137\102\154\157\x77\x66\151\163\150")) {
                    goto fX;
                }
                include_once "\102\x6c\157\167\x66\151\x73\150\56\160\150\x70";
                fX:
                $PT = new Crypt_Blowfish(CRYPT_BLOWFISH_MODE_CTR);
                goto Ej;
            case phpseclib_resolve_include_path("\x43\162\171\x70\164\57\x54\162\x69\x70\x6c\x65\104\x45\x53\56\x70\x68\x70"):
                if (class_exists("\103\162\x79\160\164\x5f\x54\162\x69\160\x6c\x65\x44\x45\123")) {
                    goto xQ;
                }
                include_once "\124\162\151\160\154\145\x44\105\x53\x2e\160\150\x70";
                xQ:
                $PT = new Crypt_TripleDES(CRYPT_DES_MODE_CTR);
                goto Ej;
            case phpseclib_resolve_include_path("\103\162\171\160\164\57\104\105\123\56\160\150\160"):
                if (class_exists("\x43\x72\171\x70\x74\x5f\104\105\x53")) {
                    goto R4;
                }
                include_once "\x44\x45\x53\56\160\150\x70";
                R4:
                $PT = new Crypt_DES(CRYPT_DES_MODE_CTR);
                goto Ej;
            case phpseclib_resolve_include_path("\103\162\x79\160\164\57\x52\103\64\x2e\x70\150\x70"):
                if (class_exists("\x43\162\171\160\x74\137\122\x43\64")) {
                    goto p8;
                }
                include_once "\122\103\x34\56\x70\150\x70";
                p8:
                $PT = new Crypt_RC4();
                goto Ej;
            default:
                user_error("\143\162\x79\x70\x74\137\x72\141\156\x64\157\155\x5f\x73\x74\x72\151\x6e\x67\40\162\x65\161\165\x69\x72\145\163\40\141\164\40\154\x65\x61\163\164\x20\x6f\156\x65\x20\x73\x79\x6d\x6d\145\164\162\x69\x63\x20\143\151\160\x68\145\162\x20\x62\145\40\154\x6f\141\x64\x65\144");
                return false;
        }
        hb:
        Ej:
        $PT->setKey($T1);
        $PT->setIV($Be);
        $PT->enableContinuousBuffer();
        hd:
        $K8 = '';
        qx:
        if (!(strlen($K8) < $k9)) {
            goto iO;
        }
        $YK = $PT->encrypt(microtime());
        $B0 = $PT->encrypt($YK ^ $CR);
        $CR = $PT->encrypt($B0 ^ $YK);
        $K8 .= $B0;
        goto qx;
        iO:
        return substr($K8, 0, $k9);
    }
}
if (!function_exists("\x70\x68\x70\x73\145\x63\154\x69\x62\x5f\163\141\146\145\137\163\x65\162\x69\141\x6c\151\172\x65")) {
    function phpseclib_safe_serialize(&$jw)
    {
        if (!is_object($jw)) {
            goto E2;
        }
        return '';
        E2:
        if (is_array($jw)) {
            goto zS;
        }
        return serialize($jw);
        zS:
        if (!isset($jw["\137\137\x70\150\x70\x73\x65\143\x6c\151\142\x5f\x6d\x61\x72\x6b\145\x72"])) {
            goto ro;
        }
        return '';
        ro:
        $qJ = array();
        $jw["\x5f\137\160\x68\160\x73\145\143\154\151\x62\x5f\x6d\141\162\153\145\162"] = true;
        foreach (array_keys($jw) as $T1) {
            if (!($T1 !== "\137\137\160\150\x70\163\145\143\x6c\x69\x62\137\x6d\x61\162\x6b\x65\162")) {
                goto Q8;
            }
            $qJ[$T1] = phpseclib_safe_serialize($jw[$T1]);
            Q8:
            bN:
        }
        Dw:
        unset($jw["\137\x5f\x70\150\x70\x73\x65\x63\154\151\142\137\155\x61\x72\x6b\x65\x72"]);
        return serialize($qJ);
    }
}
if (!function_exists("\x70\x68\160\x73\x65\143\x6c\151\x62\137\x72\x65\163\157\x6c\166\145\137\x69\156\143\154\x75\x64\x65\x5f\x70\x61\164\x68")) {
    function phpseclib_resolve_include_path($jm)
    {
        if (!function_exists("\163\x74\x72\x65\141\155\137\162\145\x73\x6f\154\166\x65\x5f\x69\156\x63\154\165\144\x65\x5f\x70\141\164\x68")) {
            goto wh;
        }
        return stream_resolve_include_path($jm);
        wh:
        if (!file_exists($jm)) {
            goto fp;
        }
        return realpath($jm);
        fp:
        $sZ = PATH_SEPARATOR == "\72" ? preg_split("\x23\x28\77\x3c\x21\160\150\x61\x72\x29\x3a\x23", get_include_path()) : explode(PATH_SEPARATOR, get_include_path());
        foreach ($sZ as $B9) {
            $RI = substr($B9, -1) == DIRECTORY_SEPARATOR ? '' : DIRECTORY_SEPARATOR;
            $Qc = $B9 . $RI . $jm;
            if (!file_exists($Qc)) {
                goto s3;
            }
            return realpath($Qc);
            s3:
            XT:
        }
        ZW:
        return false;
    }
}
