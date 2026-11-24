<?php


namespace Drupal\oauth_server_sso;

use Drupal\Core\Render\Element\MachineName;
use Drupal\oauth_server_sso\ImplicitFlow;
use Drupal\oauth_server_sso\PasswordGrantFlow;
use Drupal\oauth_server_sso\TokenFlow;
use Drupal\oauth_server_sso\ssoTokenTable;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\oauth_server_sso\MiniorangeOAuthServerScheduler;
class handler
{
    public static function generateRandom($DZ = 30)
    {
        $wl = "\x61\x62\x63\x64\x65\146\x67\x68\151\x6a\x6b\154\x6d\156\x6f\x70\x71\x72\163\164\x75\166\167\x78\x79\172\101\102\103\x44\x45\106\x47\110\x49\112\113\114\x4d\x4e\117\x50\121\x52\x53\x54\125\126\127\130\131\x5a\60\61\62\x33\x34\65\x36\67\70\71";
        $xT = strlen($wl);
        $O3 = '';
        $z0 = 0;
        R2:
        if (!($z0 < $DZ)) {
            goto Qg;
        }
        $O3 .= $wl[rand(0, $xT - 1)];
        NE:
        $z0++;
        goto R2;
        Qg:
        MoLogger::addLog(MiniorangeOAuthServerConstants::RANDOM_STRING, "\x47\x65\156\145\x72\x61\164\x65\x64\40\x72\x61\x6e\x64\157\155\40\163\164\x72\151\156\147", ["\154\x65\x6e\x67\x74\x68" => $DZ, "\162\x61\156\144\157\x6d\x5f\163\164\x72\151\x6e\x67" => $O3], __FUNCTION__, "\156\x6f\164\x69\x63\145");
        return $O3;
    }
    static function oauth_server_sso_validate_code($wB, $ap, $ax, $qe)
    {
        $Gm = time();
        MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_CODE, "\x53\164\141\x72\164\145\144\x20\x76\x61\154\151\x64\141\x74\x69\157\x6e\40\x6f\x66\40\141\x75\164\150\157\162\x69\172\141\164\151\x6f\x6e\x20\x63\x6f\144\145", ["\x63\157\144\x65" => $wB, "\162\145\161\x75\145\x73\x74\x5f\143\157\x64\145" => $ap, "\x72\145\x71\165\x65\163\164\x5f\x74\x69\155\x65" => $ax, "\162\x65\x64\151\162\x65\143\164\137\165\162\x6c" => $qe], __FUNCTION__, "\156\157\164\151\x63\145");
        if (!($Gm - $ax >= 400)) {
            goto Vi;
        }
        $Vl = array("\145\x72\x72\157\x72" => "\x49\156\x63\157\x72\x72\145\x63\164\x20\x41\165\x74\x68\157\162\x69\172\141\164\151\x6f\156\40\x43\157\144\x65", "\x65\x72\x72\x6f\162\x5f\144\x65\x73\143\x72\x69\x70\x74\151\x6f\x6e" => "\101\165\x74\x68\157\162\151\x7a\141\164\x69\157\x6e\x20\x63\157\x64\145\x20\150\x61\163\40\145\x78\160\x69\162\145\144");
        MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_CODE, "\101\x75\164\150\157\x72\151\x7a\141\164\x69\x6f\156\x20\x63\x6f\x64\x65\x20\x68\x61\163\40\145\x78\160\x69\x72\x65\144", ["\x63\x6f\x64\x65" => $wB, "\162\x65\x71\165\x65\x73\164\137\x63\x6f\x64\x65" => $ap, "\145\x78\160\x69\162\145\x64\137\x74\x69\155\x65" => $Gm - $ax], __FUNCTION__, "\145\162\162\x6f\x72");
        echo json_encode($Vl);
        exit;
        Vi:
        if ($wB == $ap) {
            goto Iq;
        }
        $Vl = array("\x65\162\x72\157\x72" => "\x49\x6e\143\157\162\162\145\143\x74\x20\x41\165\164\x68\x6f\162\151\172\x61\x74\151\x6f\156\x20\x43\x6f\x64\145", "\x65\162\162\157\162\137\144\145\163\x63\162\151\160\164\151\157\156" => "\101\x75\164\x68\157\162\x69\x7a\x61\164\x69\x6f\156\40\x63\157\x64\x65\40\151\x73\40\x69\156\x76\x61\x6c\151\x64");
        MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_CODE, "\x41\165\164\x68\157\162\151\x7a\x61\164\x69\157\156\x20\143\x6f\x64\145\x20\151\163\40\151\156\166\x61\x6c\151\144", ["\x63\x6f\144\x65" => $wB, "\162\x65\x71\165\x65\163\164\x5f\x63\157\144\x65" => $ap], __FUNCTION__, "\145\x72\162\x6f\x72");
        echo json_encode($Vl);
        exit;
        goto rJ;
        Iq:
        \Drupal::configFactory()->getEditable("\157\141\165\x74\150\x5f\163\x65\162\166\x65\x72\x5f\163\163\x6f\x2e\163\145\x74\164\151\156\147\163")->set("\157\x61\165\x74\150\137\163\145\162\166\x65\x72\137\163\x73\x6f\137\143\157\144\145", '')->save();
        MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_CODE, "\101\165\x74\x68\157\x72\x69\x7a\141\x74\x69\157\156\x20\143\x6f\144\x65\40\x73\x75\x63\143\x65\x73\x73\x66\165\x6c\x6c\171\40\166\x61\154\151\144\141\164\145\x64", ["\x63\157\144\x65" => $wB], __FUNCTION__, "\156\157\x74\x69\143\x65");
        rJ:
    }
    static function ValidateAccessToken($Jv, $Nh, $fK)
    {
        $LG = new MiniorangeOAuthClient();
        $kh = $LG->getMoRedirectURl();
        $Gm = time();
        MoLogger::addLog(MiniorangeOAuthServerConstants::ACCESS_TOKEN, "\x53\164\x61\162\x74\x65\144\x20\x76\x61\x6c\x69\144\141\x74\x69\156\x67\40\x74\x68\x65\x20\x61\143\x63\145\163\163\x20\x74\157\153\x65\x6e", ["\x61\143\143\145\x73\x73\x5f\x74\157\x6b\x65\x6e" => $Jv, "\x69\163\163\165\145\137\x74\151\155\145" => $Nh, "\145\170\x70\x69\x72\x79\x5f\x74\151\155\x65" => $fK], __FUNCTION__, "\x6e\x6f\x74\x69\x63\x65");
        if (!($Gm - (int) $Nh >= (int) $fK)) {
            goto df;
        }
        $Vl = array("\145\x72\162\x6f\x72" => "\x49\x6e\x63\157\162\x72\145\143\x74\40\x41\x63\143\145\x73\163\40\x74\157\153\x65\x6e", "\x65\x72\162\157\162\137\144\x65\163\x63\x72\151\x70\x74\151\x6f\x6e" => "\131\157\165\x72\40\x61\x63\143\145\x73\x73\x20\164\157\153\x65\x6e\40\150\x61\x73\40\x65\170\x70\151\162\145\x64\56");
        MoLogger::addLog(MiniorangeOAuthServerConstants::ACCESS_TOKEN, "\101\x63\x63\145\163\163\40\164\157\x6b\145\156\x20\150\x61\163\x20\x65\x78\x70\x69\x72\x65\x64", ["\x61\143\143\x65\x73\x73\x5f\164\x6f\x6b\145\156" => $Jv, "\145\x78\x70\x69\162\x79\x5f\164\151\155\x65" => $Gm - $Nh], __FUNCTION__, "\145\x72\x72\x6f\162");
        echo json_encode($Vl);
        exit;
        df:
        MoLogger::addLog(MiniorangeOAuthServerConstants::ACCESS_TOKEN, "\x41\143\x63\145\163\163\40\x74\157\153\145\x6e\40\151\x73\40\x76\x61\154\151\144\x20\x61\156\x64\x20\x68\x61\x73\40\156\x6f\164\x20\x65\170\x70\151\162\x65\x64", ["\x61\x63\143\145\x73\163\137\164\x6f\x6b\x65\156" => $Jv], __FUNCTION__, "\x6e\x6f\164\x69\143\x65");
    }
    static function oauth_server_sso_validate_clientSecret($fx, $OY, $qe = '')
    {
        $kh = $qe;
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_SECRET, "\123\164\x61\162\164\145\x64\40\166\x61\154\x69\x64\141\164\151\156\x67\40\x74\150\145\40\x63\x6c\151\145\x6e\164\x20\x73\x65\143\162\145\164", ["\143\154\x69\x65\156\x74\x5f\151\144" => $OY, "\x72\x65\144\x69\162\x65\x63\x74\x5f\x75\x72\x6c" => $qe], __FUNCTION__, "\156\157\164\x69\143\x65");
        if (!empty($fx)) {
            goto lq;
        }
        $Vl = array("\145\162\162\x6f\x72\137\144\145\163\x63\x72\x69\x70\x74\151\x6f\156" => "\103\x6c\x69\145\x6e\164\40\x53\x65\143\x72\x65\x74\x20\155\x69\163\x73\151\x6e\147\x2e\40\124\x6f\x20\x66\x69\x78\40\164\150\x65\40\151\x73\163\x75\x65\54\40\160\154\145\141\x73\x65\40\x73\145\156\144\x20\x43\x6c\x69\145\x6e\x74\x20\123\145\x63\x72\145\164\40\x66\x72\x6f\x6d\40\x79\157\x75\162\40\x4f\101\x75\x74\x68\40\x43\x6c\x69\x65\156\164\x2e");
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_SECRET, "\103\154\x69\145\x6e\164\40\x73\x65\143\x72\x65\164\40\151\x73\40\155\151\x73\x73\151\156\147", ["\x63\x6c\151\x65\156\164\137\x69\144" => $OY], __FUNCTION__, "\x65\x72\x72\157\x72");
        echo json_encode($Vl);
        exit;
        goto QA;
        lq:
        $LG = new MiniorangeOAuthClient();
        $Z0 = $LG->sqlQueryWithWhereClause("\143\154\151\x65\x6e\x74\x5f\163\145\x63\162\145\164", "\143\x6c\151\x65\x6e\x74\x5f\151\x64", $OY)[0]->client_secret;
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_SECRET, "\x43\x6f\x6d\160\141\162\x69\156\x67\x20\160\x72\157\166\x69\x64\145\144\x20\x63\154\x69\x65\x6e\164\x20\x73\x65\143\162\x65\164\40\x77\x69\164\x68\x20\x73\164\x6f\162\x65\x64\x20\166\141\154\x75\145", ["\160\x72\157\x76\151\x64\145\x64\x5f\163\x65\143\x72\x65\x74" => $fx, "\x73\164\157\x72\145\144\137\x73\145\x63\x72\x65\x74" => $Z0], __FUNCTION__, "\156\x6f\x74\151\x63\x65");
        if (!($fx != $Z0)) {
            goto ws;
        }
        $Vl = array("\x65\x72\x72\x6f\162" => "\111\x6e\x63\x6f\162\162\x65\x63\164\40\x43\x6c\x69\x65\x6e\164\40\123\x65\143\x72\145\164", "\x65\162\x72\x6f\x72\137\x64\145\163\143\162\x69\x70\164\151\x6f\x6e" => "\x43\154\151\145\x6e\x74\40\x53\x65\x63\162\145\164\x20\115\x69\x73\155\141\x74\x63\150");
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_SECRET, "\103\x6c\151\145\x6e\x74\40\x73\145\143\x72\x65\164\x20\155\x69\163\x6d\x61\x74\x63\x68\x20\145\162\x72\157\x72", ["\143\154\x69\x65\x6e\164\137\x69\144" => $OY], __FUNCTION__, "\x65\x72\162\157\x72");
        echo json_encode($Vl);
        exit;
        ws:
        QA:
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_SECRET, "\103\154\151\x65\x6e\x74\x20\x73\145\143\x72\x65\x74\x20\x68\141\x73\x20\x62\145\145\x6e\x20\163\165\x63\x63\145\x73\x73\x66\165\154\154\x79\40\166\x61\154\151\144\141\x74\145\144", ["\x63\154\151\x65\156\164\137\x69\144" => $OY], __FUNCTION__, "\x6e\x6f\164\151\143\x65");
    }
    static function oauth_server_sso_validate_grant($OY, $Bj)
    {
        $On = self::getGrantTypesEnabledInApplication($OY);
        MoLogger::addLog(MiniorangeOAuthServerConstants::GRANT_TYPES, "\120\141\163\x73\40\147\162\141\x6e\x74\x20\164\171\160\145\40\151\x73\40\72", $Bj, __FUNCTION__);
        MoLogger::addLog(MiniorangeOAuthServerConstants::GRANT_TYPES, "\x47\162\x61\x6e\x74\40\x74\171\160\145\40\x65\x6e\141\142\x6c\145\40\151\x73\40\x3a", $On[0], __FUNCTION__);
        return in_array($Bj, $On);
    }
    static function oauth_server_sso_validate_clientId($OY)
    {
        if (!empty($OY)) {
            goto o_;
        }
        $mk = "\x43\x6c\151\x65\x6e\164\40\x49\x44\40\155\151\163\x73\x69\x6e\x67";
        $l2 = "\x43\x6c\x69\145\x6e\x74\40\111\x44\40\155\151\163\x73\x69\156\147\56\x20\x54\x6f\x20\146\x69\x78\x20\164\150\x65\40\x69\163\163\165\x65\54\x20\x70\x6c\145\141\163\145\x20\x73\x65\x6e\144\x20\x43\x6c\151\145\156\x74\40\111\104\x20\x66\x72\x6f\155\40\171\157\x75\x72\40\x4f\101\x75\x74\150\x20\103\154\x69\145\156\164\x2e";
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_ID, "\x43\x6c\x69\145\x6e\x74\40\111\x44\40\x69\x73\x20\x6d\x69\163\163\x69\x6e\147", [], __FUNCTION__, "\x65\162\x72\157\x72");
        Utilities::showAuthorizationError($mk, $l2);
        goto Vn;
        o_:
        $LG = new MiniorangeOAuthClient();
        $Gi = $LG->checkIfClientIdExist($OY);
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_ID, "\103\x6c\151\145\156\164\x20\x49\x44\40\151\x73\x20\156\157\164\40\x65\x6d\x70\x74\171", '', __FUNCTION__, "\156\157\x74\x69\143\145");
        if ($Gi) {
            goto g4;
        }
        $mk = "\111\x6e\x63\157\x72\x72\x65\143\x74\40\103\x6c\x69\145\156\164\x20\x49\x44";
        $l2 = "\x43\x6c\x69\145\156\x74\40\x49\x44\40\x6d\151\x73\x6d\141\x74\x63\150";
        MoLogger::addLog(MiniorangeOAuthServerConstants::CLIENT_ID, "\x43\154\x69\x65\156\164\x20\111\104\x20\x6d\x69\x73\155\141\164\143\150\x20\x65\x72\162\157\x72", ["\143\154\151\x65\x6e\x74\137\x69\144" => $OY], __FUNCTION__, "\x65\162\162\157\162");
        Utilities::showAuthorizationError($mk, $l2);
        g4:
        Vn:
    }
    public static function validateCodeVerifier($Ed, $OY, $Ol)
    {
        $vL = new ssoTokenTable($OY, $Ol);
        $R8 = $vL->getCodeChallenge()[0];
        $ZL = $vL->getCodeChallengeMethod()[0];
        MoLogger::addLog(MiniorangeOAuthServerConstants::CODE_VERIFIER, "\126\x61\x6c\151\144\x61\164\x69\x6e\x67\40\x74\x68\x65\x20\x63\157\x64\145\40\166\145\x72\151\x66\151\145\x72", ["\143\154\x69\145\x6e\164\x5f\x69\x64" => $OY, "\165\163\x65\162\x5f\151\144" => $Ol, "\x63\x6f\144\x65\x5f\x63\x68\141\154\154\145\156\147\x65" => $R8, "\143\x6f\144\x65\137\143\x68\x61\154\x6c\145\156\x67\145\137\x6d\x65\164\150\x6f\144" => $ZL], __FUNCTION__, "\156\x6f\x74\x69\143\x65");
        $tb = $ZL != "\160\x6c\141\151\156" ? rtrim(strtr(base64_encode(hash("\x73\150\x61\62\x35\x36", $Ed, true)), "\53\x2f", "\55\137"), "\75") : $Ed;
        if (!($tb != $R8)) {
            goto SY;
        }
        $mk = ["\145\162\x72\157\x72" => "\x69\x6e\x76\141\x6c\x69\144\137\x67\162\x61\156\164", "\x65\x72\x72\x6f\x72\137\144\x65\163\x63\x72\x69\160\x74\x69\157\156" => "\111\x6e\x76\x61\154\151\144\40\143\x6f\144\145\137\x76\x65\x72\151\146\x69\145\x72\40\162\x65\143\x65\151\166\x65\x64\x2e"];
        MoLogger::addLog(MiniorangeOAuthServerConstants::CODE_VERIFIER, "\103\x6f\144\145\x20\166\x65\162\151\146\151\x65\x72\x20\x64\x6f\145\163\40\x6e\x6f\x74\40\155\x61\164\143\x68\40\164\150\145\x20\164\x72\x61\x6e\163\x66\157\x72\155\x65\144\40\x63\x6f\x64\x65\x20\143\150\x61\154\x6c\x65\x6e\x67\145", ["\143\154\151\145\156\x74\x5f\151\x64" => $OY, "\x75\163\x65\162\137\x69\x64" => $Ol, "\x63\157\144\145\x5f\166\145\162\151\x66\x69\145\x72" => $Ed], __FUNCTION__, "\x65\162\x72\x6f\x72");
        echo json_encode($mk);
        exit;
        SY:
        MoLogger::addLog(MiniorangeOAuthServerConstants::CODE_VERIFIER, "\x43\157\x64\145\40\x76\145\x72\x69\x66\151\145\x72\40\x73\165\143\143\x65\x73\163\146\165\154\154\171\x20\x76\141\154\x69\144\x61\x74\x65\x64", ["\143\154\x69\x65\156\164\x5f\151\x64" => $OY, "\165\163\145\162\x5f\151\x64" => $Ol], __FUNCTION__, "\x6e\x6f\x74\x69\x63\x65");
    }
    public static function oauth_server_sso_handle_flow($Bj, $Z1, $OY, $qe, $Dk, $vo, $fx, $Ol, $zY = null, $sa = null, $t1 = '')
    {
        global $base_url;
        \Drupal::logger("\157\x61\x75\164\x68\x5f\x73\145\162\166\145\x72\137\x73\x73\x6f")->info("\74\x70\162\145\x3e\x3c\143\x6f\144\x65\x3e" . print_r("\x72\145\x73\x70\157\x6e\163\145\137\x74\x79\160\x65\x20\x69\x6e\40\150\x61\156\x64\154\145\x72\40\x63\154\141\x73\163\40" . $Z1, TRUE) . "\74\x2f\143\x6f\144\x65\x3e\x3c\x2f\160\162\x65\76");
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\122\145\x63\x65\x69\166\x65\x64\40\147\162\x61\156\x74\40\164\x79\x70\x65\40\x61\156\x64\x20\x72\x65\163\x70\x6f\156\163\145\x20\164\x79\x70\145", ["\147\x72\141\156\164\137\164\171\160\x65" => $Bj, "\162\145\163\x70\157\156\x73\x65\x5f\x74\x79\160\145" => $Z1], __FUNCTION__, "\156\x6f\164\151\x63\x65");
        if (!(empty($Bj) && empty($Z1))) {
            goto FF;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\122\x65\x63\x65\151\x76\145\x64\x20\x65\x6d\160\164\x79\40\x47\x72\x61\156\x74\x20\x61\x6e\144\x20\x52\145\x73\160\x6f\156\x73\145\40\x54\171\160\x65", [], __FUNCTION__, "\156\x6f\164\151\143\x65");
        print_r("\x52\145\x63\x65\151\x76\145\x64\x20\x65\155\x70\164\171\40\x47\x72\x61\156\x74\x20\x61\x6e\144\40\x52\145\x73\x70\x6f\156\163\145\40\x54\171\160\x65\x2e\40\120\x6c\x65\x61\163\x65\40\143\157\x6e\164\x61\143\164\40\x74\150\x65\x20\x73\x69\x74\145\40\x61\144\155\151\156\151\x73\164\x72\x61\x74\157\162");
        exit;
        FF:
        if (!empty($Bj)) {
            goto dx;
        }
        if (empty($Z1)) {
            goto mq;
        }
        if (in_array("\164\x6f\x6b\145\156", array($Z1)) && in_array("\x69\144\x5f\x74\157\x6b\x65\156", array($Z1))) {
            goto BZ;
        }
        if ($Z1 == "\x74\x6f\x6b\145\156") {
            goto Dg;
        }
        if (!($Z1 == "\151\144\x5f\x74\157\x6b\x65\156")) {
            goto C_;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\117\160\x65\156\111\104\x20\146\x6c\x6f\167\x20\163\164\x61\162\x74\x65\144\40\x66\x6f\162\x20\147\x65\x6e\x65\162\141\164\151\x6e\147\x20\x49\104\x20\164\x6f\153\145\156", ["\x63\154\151\145\156\x74\x5f\x69\144" => $OY, "\x72\145\144\x69\x72\145\143\x74\137\165\162\x6c" => $qe], __FUNCTION__, "\x6e\x6f\x74\151\x63\x65");
        $fV = TokenFlow::generateToken($OY, $fx, $Ol, $zY);
        $kh = $qe;
        $RS = "\x73\164\141\164\x65\75" . $sa . "\46\151\x64\x5f\164\x6f\x6b\145\x6e\75" . $fV . "\46\164\157\153\x65\x6e\137\x74\171\x70\x65\x3d\102\x65\141\x72\145\162";
        $kh = strpos($kh, "\x3f") !== false ? $kh . "\x26" . $RS : $kh . "\77" . $RS;
        \Drupal::logger("\x6f\x61\x75\164\x68\137\x73\x65\x72\x76\x65\x72\x5f\163\163\x6f")->info("\x49\x44\40\x74\x6f\x6b\x65\x6e\x20\x73\x65\156\164");
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\111\x44\x20\164\157\x6b\x65\x6e\x20\x73\x65\x6e\164\x20\x77\x69\164\x68\x20\162\x65\144\x69\162\145\x63\x74\151\x6f\x6e", ["\x69\x64\137\x74\157\153\145\156" => $fV, "\x72\145\x64\151\x72\145\143\x74\137\x75\162\x6c" => $kh], __FUNCTION__, "\156\157\x74\x69\x63\x65");
        $vV = new RedirectResponse($kh);
        $vV->send();
        exit;
        C_:
        goto g6;
        Dg:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\x49\155\x70\x6c\151\x63\151\164\x20\146\x6c\157\x77\x20\163\x74\141\x72\x74\x65\x64\x20\x66\157\162\x20\x61\x63\x63\145\x73\163\40\164\157\x6b\145\156\x20\x67\145\156\145\162\141\x74\x69\x6f\156", ["\143\154\x69\x65\x6e\x74\x5f\151\144" => $OY, "\x72\145\144\x69\162\145\x63\164\x5f\165\x72\154" => $qe], __FUNCTION__, "\156\x6f\164\151\143\145");
        $Nb = ImplicitFlow::generateAccesstoken($OY, $qe);
        $kh = $qe;
        if (strpos($kh, "\x3f") !== false) {
            goto dG;
        }
        $kh = $kh . "\77\163\x74\x61\164\x65\75" . $sa . "\46\163\143\x6f\x70\x65\75" . $Nb["\163\x63\157\160\x65"] . "\x26\141\143\143\145\163\163\x5f\x74\157\153\145\156\75" . $Nb["\x61\143\x63\x65\x73\x73\x5f\x74\157\153\145\x6e"] . "\46\145\x78\160\x69\162\145\163\137\x69\156\x3d" . $Nb["\145\170\160\151\162\x65\163\137\151\x6e"] . "\x26\164\157\x6b\x65\156\137\164\x79\160\x65\75" . $Nb["\164\157\153\145\156\x5f\164\171\160\145"];
        goto RP;
        dG:
        $kh = $kh . "\46\141\x63\x63\x65\163\163\x5f\x74\x6f\x6b\145\156\x3d" . $Nb["\141\x63\x63\x65\x73\x73\137\x74\157\153\145\156"] . "\x26\x73\x74\x61\x74\x65\75" . $sa . "\46\145\x78\x70\151\162\x65\x73\137\151\x6e\75" . $Nb["\145\170\160\151\162\145\x73\137\151\156"] . "\46\164\x6f\153\x65\x6e\x5f\x74\171\x70\x65\75" . $Nb["\x74\157\x6b\145\156\137\164\171\160\x65"];
        RP:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\101\x63\143\145\163\163\x20\164\x6f\153\145\x6e\40\147\145\156\145\162\141\164\145\144\x20\146\157\162\40\x69\155\160\154\x69\143\x69\x74\x20\x66\154\x6f\167", ["\141\143\x63\145\x73\163\137\x74\157\153\145\156" => $Nb["\x61\143\143\145\163\163\x5f\164\x6f\x6b\145\156"]], __FUNCTION__, "\x6e\157\164\x69\143\145");
        $user = \Drupal::currentUser();
        $oG = new MiniorangeOAuthServerScheduler();
        $oG->checkUserLimit($user->getEmail(), '', true);
        \Drupal::logger("\157\141\x75\164\150\x5f\163\x65\x72\x76\145\x72\137\163\x73\x6f")->info("\74\160\x72\145\76\74\x63\157\x64\x65\76" . print_r("\141\143\x63\145\163\163\x20\164\x6f\x6b\x65\x6e\x20\163\145\156\164\40" . $Nb["\141\143\x63\145\x73\163\137\164\x6f\x6b\x65\156"], TRUE) . "\74\x2f\143\x6f\x64\145\76\74\57\160\x72\x65\x3e");
        $vV = new RedirectResponse($kh);
        $vV->send();
        exit;
        g6:
        goto gI;
        BZ:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\x48\141\x6e\x64\154\151\156\x67\x20\117\x70\x65\156\111\104\40\x61\x6e\x64\40\124\157\153\145\156\40\146\x6c\157\x77\40\164\x6f\x67\x65\x74\150\x65\x72", ["\x72\x65\x73\160\157\156\163\x65\x5f\x74\x79\x70\x65" => $Z1], __FUNCTION__, "\x6e\157\164\151\143\x65");
        gI:
        mq:
        goto Jr;
        dx:
        if ($Bj == "\143\154\x69\145\x6e\164\137\143\x72\x65\144\x65\x6e\x74\x69\141\x6c\163") {
            goto lQ;
        }
        if ($Bj == "\x70\x61\x73\x73\x77\157\x72\x64") {
            goto vz;
        }
        if (!($Bj != "\x41\x75\x74\150\157\x72\151\x7a\141\164\151\x6f\x6e\40\x43\x6f\144\145")) {
            goto eZ;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\x49\x6e\143\157\162\162\145\x63\164\40\x67\162\x61\156\x74\x20\164\x79\x70\x65\40\162\145\x63\x65\151\166\x65\144", ["\147\x72\141\x6e\164\x5f\x74\x79\160\x65" => $Bj], __FUNCTION__, "\145\x72\x72\x6f\162");
        echo "\111\156\x63\157\x72\162\145\x63\164\40\107\x72\x61\x6e\x74\40\x54\171\x70\x65\56";
        exit;
        eZ:
        goto tK;
        vz:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\120\x61\x73\163\x77\157\x72\144\x20\x67\162\141\x6e\164\40\146\154\x6f\x77\40\163\164\141\x72\x74\x65\144", ["\x63\x6c\x69\x65\x6e\164\x5f\x69\x64" => $OY, "\165\x73\145\x72\156\141\x6d\145" => $Dk], __FUNCTION__, "\x6e\157\x74\x69\x63\x65");
        PasswordGrantFlow::generateAccessToken($OY, $Dk, $vo, $fx);
        tK:
        goto ft;
        lQ:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_HANDLE_FLOW, "\x43\154\151\x65\156\x74\40\143\x72\x65\x64\145\156\164\x69\x61\x6c\x73\40\146\x6c\157\167\x20\156\x6f\x74\x20\x73\x75\x70\160\157\162\164\145\x64", [], __FUNCTION__, "\x65\162\162\x6f\162");
        $gY = array("\x65\162\x72\x6f\162" => "\116\157\x74\40\x53\165\x70\x70\x6f\162\164\145\144", "\x6d\x65\163\163\x61\147\x65" => "\x54\157\40\x70\x65\162\146\x6f\162\155\x20\123\123\117\x20\165\163\x69\156\x67\x20\x63\x6c\x69\145\156\x74\x20\x63\x72\145\x64\145\x6e\164\151\141\x6c\x73\54\x20\144\162\x6f\160\x20\165\163\40\x61\x6e\40\x65\155\x61\x69\x6c\x20\141\164\x20\x64\162\165\160\x61\154\163\x75\x70\x70\x6f\162\164\100\170\x65\143\x75\162\x69\146\171\x2e\143\x6f\x6d\56");
        echo json_encode($gY);
        exit;
        ft:
        Jr:
    }
    static function oauth_server_sso_validate_redirectUrl($VT, $OY)
    {
        if ($VT != '') {
            goto N4;
        }
        $mk = "\111\156\166\141\154\x69\x64\x20\x52\x65\144\x69\x72\145\143\x74\40\x55\122\114";
        $l2 = "\x52\145\144\151\x72\145\143\164\x20\x55\122\114\x20\x69\x73\x20\156\x6f\164\40\143\x6f\156\x66\151\147\165\x72\x65\144";
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_REDIRECT_URL, '', ["\x65\x72\162\x6f\x72" => $mk, "\145\x72\162\x6f\x72\x5f\x64\145\x73\143\x72\151\x70\164\151\x6f\156" => $l2], __FUNCTION__, "\145\x72\x72\157\162");
        Utilities::showAuthorizationError($mk, $l2);
        goto Lv;
        N4:
        $LG = new MiniorangeOAuthClient();
        $KY = $LG->sqlQueryWithWhereClause("\162\x65\144\x69\162\x65\x63\x74\137\165\162\x6c", "\x63\x6c\151\145\x6e\164\x5f\x69\144", $OY)[0]->redirect_url;
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_REDIRECT_URL, "\122\x65\144\151\162\145\143\x74\x20\165\162\x6c\40\163\164\157\162\145\x64\x20\72", $KY, __FUNCTION__, "\156\157\x74\151\143\145");
        $KY = !empty($KY) ? json_decode($KY, true) : [];
        $EZ = [];
        foreach ($KY as $GC => $Xn) {
            $EZ[] = $Xn["\x63\x61\x6c\x6c\x62\141\143\x6b\137\x75\x72\x6c"];
            P7:
        }
        eV:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_REDIRECT_URL, '', ["\162\x65\144\x69\x72\x65\x63\x74\x5f\x75\x72\154" => $VT, "\143\157\x6e\x66\x69\x67\x75\162\x65\144\x5f\143\141\x6c\x6c\142\141\143\153\x5f\165\x72\x6c\163" => $EZ], __FUNCTION__, "\156\157\x74\151\x63\x65");
        if (in_array($VT, $EZ)) {
            goto HD;
        }
        $mk = "\x49\x6e\x76\141\x6c\151\144\40\x52\x65\x64\x69\162\145\143\x74\40\125\122\x4c";
        $l2 = "\x52\145\144\151\162\145\x63\164\40\x55\122\x4c\40\x4d\151\163\x6d\141\164\143\x68";
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_REDIRECT_URL, '', ["\145\162\x72\157\162" => $mk, "\145\x72\162\157\162\137\144\145\x73\x63\x72\x69\160\x74\x69\x6f\156" => $l2], __FUNCTION__, "\x65\x72\162\x6f\162");
        Utilities::showAuthorizationError($mk, $l2);
        HD:
        Lv:
    }
    public static function getGrantTypesEnabledInApplication($OY)
    {
        $LG = new MiniorangeOAuthClient();
        $K7 = $LG->sqlQueryWithWhereClause("\147\162\x61\156\x74\137\x74\x79\x70\145", "\x63\x6c\151\145\x6e\x74\x5f\151\144", $OY)[0]->grant_type;
        $K7 = !empty($K7) ? json_decode($K7, true) : [];
        $On = [];
        foreach ($K7 as $GC => $Xn) {
            if (!($Xn != "\60")) {
                goto z5;
            }
            $On[] = $Xn;
            z5:
            Oh:
        }
        zm:
        MoLogger::addLog(MiniorangeOAuthServerConstants::GRANT_TYPES, "\107\x72\x61\156\x74\x20\164\171\160\x65\x73\x20\x65\x6e\x61\142\154\x65\x20\x3a", $On, __FUNCTION__, "\156\157\164\151\143\145");
        return $On;
    }
}
