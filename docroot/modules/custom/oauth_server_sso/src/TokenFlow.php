<?php


namespace Drupal\oauth_server_sso;

use Drupal\user\Entity\User;
class TokenFlow
{
    static function generateToken($OY, $fx, $Ol, $zY)
    {
        global $base_url;
        MoLogger::addLog(MiniorangeOAuthServerConstants::TOKEN_FLOW, "\107\145\156\145\x72\141\x74\151\156\x67\x20\x74\157\153\x65\156\40\146\157\162\x20\x75\x73\145\162", ["\x63\154\x69\145\x6e\164\x5f\151\144" => $OY, "\x75\x73\x65\x72\137\151\x64" => $Ol], __FUNCTION__, "\x6e\x6f\164\151\x63\x65");
        $OL = User::load($Ol);
        $WY = $OL->getEmail();
        $QD = $OL->getDisplayName();
        $vL = new ssoTokenTable($OY, $Ol);
        $ed = $vL->getTokenExpiryTimeFromClientId();
        MoLogger::addLog(MiniorangeOAuthServerConstants::TOKEN_FLOW, "\124\157\153\145\156\x20\x65\x78\x70\x69\x72\171\x20\x74\151\x6d\x65\x20\162\145\x74\162\151\145\x76\x65\144", $ed, __FUNCTION__, "\x6e\157\164\x69\143\x65");
        $PN = ["\x61\x6c\x67" => "\122\123\x32\65\66", "\164\171\x70" => "\112\x57\x54", "\153\x69\144" => "\x78\145\x63\165\x72\151\x66\x79\141\156\x6b\x69\x74\162\x69\x73\150\x61\x62\150"];
        $bm = array("\151\x73\163" => $base_url . "\x2f\x6d\157", "\x73\165\142" => $OL->uuid(), "\x69\144" => $Ol, "\x61\x75\x64" => $OY, "\x6e\157\156\x63\145" => $zY, "\151\141\164" => time(), "\x65\170\160" => time() + $ed, "\x6e\x61\x6d\x65" => $QD, "\145\x6d\x61\x69\154" => $WY, "\162\x6f\154\x65\163" => json_encode($OL->getRoles()));
        foreach ($OL->toArray() as $GC => $Xn) {
            if (!isset($Xn[0]["\x76\x61\154\165\x65"])) {
                goto qE;
            }
            $bm[$GC] = $Xn[0]["\x76\141\x6c\165\145"];
            qE:
            R0:
        }
        LX:
        $bm["\x72\x6f\154\145\163"] = $OL->getRoles();
        unset($bm["\x70\141\x73\x73"]);
        unset($bm["\x69\x6e\151\164"]);
        MoLogger::addLog(MiniorangeOAuthServerConstants::TOKEN_FLOW, "\120\141\x79\154\x6f\141\x64\40\x70\x72\145\160\141\x72\x65\144", $bm, __FUNCTION__, "\156\x6f\x74\151\x63\145");
        $wH = self::base64UrlEncode(json_encode($PN));
        $mJ = self::base64UrlEncode(json_encode($bm));
        $RW = $wH . "\56" . $mJ;
        $oI = \Drupal::service("\x65\x78\x74\145\x6e\x73\x69\x6f\x6e\56\154\x69\x73\x74\x2e\x6d\x6f\x64\165\x6c\145")->getPath("\x6f\x61\165\164\150\x5f\163\145\x72\166\145\x72\x5f\163\163\157");
        MoLogger::addLog(MiniorangeOAuthServerConstants::TOKEN_FLOW, "\115\157\144\x75\154\x65\x20\x70\141\x74\x68\40\x72\145\164\x72\151\145\166\145\x64", $oI, __FUNCTION__, "\156\157\x74\151\143\x65");
        $Gc = openssl_pkey_get_private(file_get_contents($oI . "\x2f\151\x6e\143\x6c\165\144\145\163\x2f\153\x65\x79\x73\x2f\x6d\151\x6e\x69\x6f\162\x6e\x61\x67\145\137\157\x61\x75\x74\x68\x5f\x73\145\x72\166\145\x72\x5f\x70\166\164\137\153\145\x79\56\x70\x65\x6d"));
        $kp = '';
        openssl_sign($RW, $kp, $Gc, OPENSSL_ALGO_SHA256);
        $kp = self::base64UrlEncode($kp);
        $fV = $RW . "\56" . $kp;
        MoLogger::addLog(MiniorangeOAuthServerConstants::TOKEN_FLOW, "\x49\104\x20\124\157\153\145\x6e\x20\x73\165\143\143\145\163\163\146\x75\x6c\154\x79\x20\147\x65\156\145\x72\141\164\x65\144", $fV, __FUNCTION__, "\156\157\164\x69\143\x65");
        return $fV;
    }
    public static function base64UrlEncode($ph) : string
    {
        $M9 = base64_encode($ph);
        return str_replace(["\x2b", "\57", "\x3d"], ["\x2d", "\x5f", ''], $M9);
    }
}
