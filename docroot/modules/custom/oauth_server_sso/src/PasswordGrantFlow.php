<?php


namespace Drupal\oauth_server_sso;

use Drupal\oauth_server_sso\handler;
use Drupal\user;
use Drupal\oauth_server_sso\MiniorangeOAuthServerUsers;
use Drupal\oauth_server_sso\MiniorangeOAuthServerScheduler;
class PasswordGrantFlow
{
    static function generateAccesstoken($OY, $Dk, $vo, $fx)
    {
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x53\164\141\x72\164\x65\x64\x20\x74\157\x6b\145\156\40\x67\145\156\x65\162\x61\x74\151\x6f\x6e\40\x66\157\162\40\x75\163\145\162\156\x61\x6d\145", ["\165\163\x65\162\156\141\x6d\145" => $Dk, "\143\154\151\x65\156\x74\x5f\151\144" => $OY], __FUNCTION__, "\x6e\x6f\x74\151\x63\145");
        if (!(empty($Dk) || empty($vo))) {
            goto lg;
        }
        $BJ = array("\145\x72\x72\x6f\x72" => "\x45\155\x70\164\171\40\x75\163\x65\162\x6e\141\x6d\145\x20\x6f\162\40\x70\141\163\163\x77\157\x72\x64", "\x6d\x65\x73\x73\x61\x67\x65" => "\125\x73\145\x72\x6e\141\155\x65\x20\157\162\40\x50\141\163\x73\167\x6f\162\x64\x20\x6e\157\x74\x20\162\x65\143\145\151\x76\x65\x64");
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x45\162\x72\157\162\x3a\40\x45\155\x70\164\171\40\x63\x72\x65\x64\145\x6e\x74\x69\x61\154\163\40\162\x65\x63\x65\151\x76\x65\144", $BJ, __FUNCTION__, "\145\x72\162\157\162");
        echo json_encode($BJ);
        exit;
        lg:
        handler::oauth_server_sso_validate_clientId($OY);
        handler::oauth_server_sso_validate_clientSecret($fx, $OY);
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x43\x6c\x69\145\x6e\164\40\111\x44\40\x61\156\x64\x20\123\145\143\162\x65\x74\40\166\x61\154\151\x64\x61\x74\145\144", ["\143\154\x69\x65\x6e\x74\137\151\144" => $OY], __FUNCTION__, "\x6e\x6f\x74\151\143\145");
        $WS = \Drupal::service("\x75\163\145\x72\x2e\x61\x75\x74\150")->authenticate($Dk, $vo);
        if ($WS == FALSE) {
            goto U8;
        }
        $user = user_load_by_name($Dk);
        $Ol = $user->id();
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\125\x73\x65\x72\x20\141\165\x74\150\145\156\x74\x69\x63\x61\x74\x65\x64", ["\x75\x73\x65\x72\156\141\155\x65" => $Dk, "\165\x73\145\162\137\x69\x64" => $Ol], __FUNCTION__, "\x6e\x6f\x74\151\143\x65");
        goto gi;
        U8:
        $wo = array("\x65\x72\162\x6f\x72" => "\111\x6e\166\x61\x6c\151\144\40\x43\x72\x65\x64\x65\x6e\x74\x69\x61\x6c\x73", "\x6d\145\163\x73\141\x67\x65" => "\x49\x6e\143\x6f\162\162\145\x63\x74\40\125\163\145\162\x6e\x61\x6d\145\40\x6f\162\x20\160\141\163\163\x77\x6f\162\x64\x20\162\145\x63\x65\x69\x76\x65\144");
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\105\x72\x72\157\162\72\x20\111\156\x76\141\154\151\144\40\165\163\145\162\x20\143\162\145\144\145\156\x74\151\141\154\163", ["\165\163\x65\162\156\141\x6d\x65" => $Dk], __FUNCTION__, "\145\x72\x72\x6f\x72");
        echo json_encode($wo);
        exit;
        gi:
        $vL = new ssoTokenTable($OY, $Ol);
        $Zx = ssoTokenTable::getClientNameFromClientId($OY);
        $LG = new MiniorangeOAuthClient($Zx);
        $ed = $LG->getMoTokenExpiryTime();
        if (!empty($ed)) {
            goto OU;
        }
        $ed = 3600;
        OU:
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x54\x6f\x6b\x65\156\x20\x65\x78\160\151\x72\x61\x74\x69\157\156\x20\164\x69\x6d\145\40\162\x65\164\x72\151\145\166\145\144", ["\x65\170\x70\x69\x72\x65\163\137\151\156" => $ed], __FUNCTION__, "\x6e\157\x74\151\x63\x65");
        $i7 = handler::generateRandom(127);
        $vL->insertAccessToken($i7);
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x41\x63\x63\x65\163\x73\x20\164\x6f\x6b\145\x6e\40\x67\x65\156\x65\x72\x61\164\x65\144\x20\x61\x6e\x64\40\x69\156\x73\x65\162\164\x65\x64", ["\x61\143\143\x65\163\163\137\164\157\153\145\x6e" => $i7], __FUNCTION__, "\156\x6f\x74\x69\143\x65");
        $oG = new MiniorangeOAuthServerScheduler();
        $oG->checkUserLimit($user->getEmail(), $Ol);
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x55\163\145\x72\40\x6c\x69\x6d\x69\x74\x20\143\150\145\143\153\40\143\x6f\x6d\x70\154\x65\164\145", ["\165\x73\x65\x72\137\x65\155\141\x69\x6c" => $user->getEmail(), "\x75\x73\145\162\137\x69\144" => $Ol], __FUNCTION__, "\x6e\x6f\164\x69\x63\145");
        $ol = $LG->getMoRefreshToken();
        if ($ol) {
            goto o2;
        }
        $Vl = array("\141\x63\x63\145\163\x73\x5f\164\157\x6b\x65\x6e" => $i7, "\x65\x78\160\x69\162\x65\163\x5f\x69\x6e" => $ed, "\x74\157\x6b\x65\x6e\137\164\x79\x70\145" => "\x42\145\x61\x72\145\x72", "\163\x63\x6f\160\145" => "\x70\x72\x6f\x66\151\x6c\145");
        goto vZ;
        o2:
        $Rc = handler::generateRandom(255);
        $vL->insertRefreshToken($Rc);
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\122\x65\x66\162\x65\163\x68\40\164\157\153\x65\x6e\x20\147\145\156\x65\x72\x61\x74\145\x64\x20\x61\156\144\x20\151\156\163\145\x72\x74\145\144", ["\x72\145\x66\x72\x65\163\x68\x5f\164\x6f\x6b\x65\156" => $Rc], __FUNCTION__, "\x6e\157\164\x69\x63\145");
        $Vl = array("\x72\x65\146\x72\145\163\150\137\164\157\x6b\145\156" => $Rc, "\x61\143\143\x65\163\163\x5f\164\x6f\153\145\156" => $i7, "\x65\170\160\x69\162\145\163\x5f\151\156" => $ed, "\x74\x6f\153\145\x6e\137\164\171\160\x65" => "\x42\x65\x61\x72\145\x72", "\x73\x63\x6f\160\145" => "\x70\162\157\146\x69\154\145");
        vZ:
        $ln = time();
        $vL->insertAccessTokenIssueTime($ln);
        MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x41\143\143\145\x73\x73\x20\x74\x6f\153\145\156\x20\x69\x73\163\x75\145\x20\x74\x69\155\145\40\x69\156\x73\x65\162\x74\145\144", ["\151\163\163\165\145\x5f\164\151\x6d\x65" => $ln], __FUNCTION__, "\x6e\157\x74\151\x63\145");
        echo json_encode($Vl);
        exit;
    }
}
