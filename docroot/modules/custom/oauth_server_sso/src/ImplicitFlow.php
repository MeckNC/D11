<?php


namespace Drupal\oauth_server_sso;

use Drupal\oauth_server_sso\handler;
class ImplicitFlow
{
    public static function generateAccesstoken($OY, $qe)
    {
        MoLogger::addLog(MiniorangeOAuthServerConstants::IMPLICIT_FLOW, "\123\164\x61\x72\x74\x69\x6e\147\x20\141\143\x63\145\x73\163\40\164\157\x6b\x65\156\40\x67\x65\156\x65\x72\141\x74\151\x6f\156", ["\x63\154\151\145\x6e\x74\x5f\151\x64" => $OY, "\x72\x65\144\x69\162\x65\143\x74\137\x75\x72\154" => $qe], __FUNCTION__, "\156\x6f\x74\151\143\145");
        $user = \Drupal::currentUser();
        $Ol = $user->id();
        $Zx = ssoTokenTable::getClientNameFromClientId($OY);
        $LG = new MiniorangeOAuthClient($Zx);
        $vL = new ssoTokenTable($OY, $Ol);
        $i7 = handler::generateRandom(127);
        $ed = $LG->getMoTokenExpiryTime();
        if (!empty($ed)) {
            goto No;
        }
        $ed = 3600;
        No:
        MoLogger::addLog(MiniorangeOAuthServerConstants::IMPLICIT_FLOW, "\x41\143\143\x65\163\163\40\x74\x6f\x6b\x65\x6e\x20\147\145\156\x65\x72\x61\x74\x65\144\40\x73\165\x63\x63\x65\x73\163\146\165\154\154\171", ["\x61\143\x63\145\163\163\x5f\x74\157\153\x65\x6e" => $i7, "\x65\x78\x70\151\x72\145\163\137\x69\x6e" => $ed, "\x63\x6c\x69\x65\x6e\x74\x5f\x69\x64" => $OY, "\165\x73\145\x72\x5f\x69\144" => $Ol], __FUNCTION__, "\156\157\164\151\x63\x65");
        $vL->insertAccessToken($i7);
        $ol = $LG->getMoRefreshToken();
        if ($ol) {
            goto eR;
        }
        $Vl = array("\x61\143\x63\145\x73\x73\137\164\157\153\x65\x6e" => $i7, "\x65\170\160\x69\x72\145\x73\137\x69\x6e" => $ed, "\x74\x6f\x6b\x65\156\137\x74\171\x70\x65" => "\102\x65\141\x72\x65\x72", "\163\143\157\x70\x65" => "\x70\x72\x6f\146\x69\x6c\x65");
        goto hy;
        eR:
        $Rc = handler::generateRandom(255);
        $vL->insertRefreshToken($Rc);
        MoLogger::addLog(MiniorangeOAuthServerConstants::IMPLICIT_FLOW, "\x52\x65\146\162\x65\x73\x68\x20\x74\157\153\x65\156\x20\147\145\156\x65\x72\141\x74\145\x64\x20\163\x75\143\x63\145\x73\163\x66\165\x6c\154\x79", ["\x72\145\x66\x72\145\x73\150\x5f\x74\157\153\145\x6e" => $Rc, "\x63\154\151\145\x6e\x74\137\x69\x64" => $OY, "\x75\x73\145\162\x5f\x69\144" => $Ol], __FUNCTION__, "\x6e\x6f\x74\151\x63\x65");
        $Vl = array("\x72\x65\x66\162\x65\x73\x68\137\164\157\153\145\x6e" => $Rc, "\141\143\x63\145\x73\163\137\x74\157\153\145\x6e" => $i7, "\x65\x78\x70\151\162\x65\163\137\151\x6e" => $ed, "\x74\157\x6b\145\156\x5f\164\x79\x70\x65" => "\102\145\x61\x72\145\x72", "\163\143\x6f\160\x65" => "\160\x72\x6f\x66\x69\x6c\x65");
        hy:
        $ln = time();
        $vL->insertAccessTokenIssueTime($ln);
        MoLogger::addLog(MiniorangeOAuthServerConstants::IMPLICIT_FLOW, "\101\143\143\145\163\163\x20\164\157\153\145\156\40\151\163\x73\165\x65\40\x74\151\155\145\40\162\x65\x63\157\x72\144\145\x64", ["\x69\163\x73\x75\x65\137\x74\151\x6d\145" => $ln, "\143\154\151\x65\x6e\164\137\x69\x64" => $OY, "\x75\x73\145\162\x5f\x69\x64" => $Ol], __FUNCTION__, "\156\157\164\x69\143\x65");
        return $Vl;
    }
}
