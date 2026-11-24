<?php


namespace Drupal\oauth_server_sso\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\oauth_server_sso\MoLogger;
use Drupal\oauth_server_sso\MiniorangeOAuthServerConstants;
class MoSSOErrorController extends ControllerBase
{
    public static function buildAuthorizationError() : array
    {
        $yg = \Drupal::request();
        $xg = $yg->query->get("\145\x72\x72\x6f\162\x5f\x74\x79\160\x65", '');
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x45\x72\162\157\162\40\x54\x79\160\145\x3a", $xg, __FUNCTION__, "\145\162\162\x6f\162");
        return match ($xg) {
            "\143\157\x6e\x73\145\156\x74" => self::authorizationPromptError($yg),
            "\x63\154\x69\145\156\x74\137\x69\144" => self::authorizationClientIdError(),
        };
    }
    private static function authorizationPromptError($yg) : array
    {
        $ta = $yg->query->get("\x70\x72\157\x6d\x70\x74", '');
        $L9 = $yg->query->get("\163\x65\x72\166\145\x72\137\156\x61\x6d\145", '');
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\111\156\166\141\x6c\x69\144\x20\x70\141\x72\x61\155\145\x74\x65\162\x20\166\141\x6c\165\145\x20\146\157\162\40\x70\x72\x6f\x6d\x70\x74\x3a", $ta, __FUNCTION__, "\145\x72\162\x6f\162");
        return self::buildError("\x34\60\60", "\151\x6e\166\141\154\151\x64\137\x72\x65\161\x75\x65\163\164", "\111\x6e\166\141\x6c\x69\x64\x20\x70\x61\162\x61\155\145\x74\x65\162\40\166\141\x6c\165\x65\40\x66\x6f\x72\x20\x70\x72\x6f\x6d\160\x74\72\x20\111\x6e\166\x61\154\x69\144\x20\160\162\x6f\155\x70\164\72\x20" . $ta, "\x66\x6c\157\x77\40\x6e\x61\x6d\145\72\x20" . $L9);
    }
    private static function authorizationClientIdError() : array
    {
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\103\154\x69\145\x6e\164\x20\x49\104\40\x4d\151\163\155\x61\164\x63\x68", "\x54\x68\x65\x20\x4f\x41\x75\x74\150\40\143\x6c\x69\x65\156\164\x20\167\141\x73\x20\156\x6f\164\x20\x66\x6f\x75\156\144\56", __FUNCTION__, "\156\157\x74\x69\143\x65");
        return self::buildError("\x34\60\61", "\151\x6e\166\x61\154\151\144\137\143\154\x69\145\156\164", "\124\150\145\x20\x4f\101\x75\x74\150\x20\143\x6c\x69\145\x6e\164\x20\x77\x61\163\40\156\x6f\x74\x20\146\157\165\156\144\x2e", "\x49\146\40\171\x6f\165\x20\x61\162\145\x20\164\150\145\x20\141\160\x70\x20\144\x65\x76\145\x6c\157\x70\145\162\x2c\40\155\141\x6b\x65\40\163\x75\162\145\40\164\x68\x61\164\40\x74\150\145\163\145\x20\x72\145\x71\165\x65\x73\164\x20\144\x65\x74\141\151\x6c\x73\40\143\x6f\155\160\154\171\40\x77\151\x74\x68\40\143\157\x6e\146\151\147\165\162\x65\x64\x20\x73\x65\x72\166\x65\x72\56");
    }
    private static function buildError(string $wB, string $QD, string $bg, string $iv) : array
    {
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\105\x72\x72\x6f\162\x20\122\x65\163\160\x6f\156\163\145", ["\x63\157\144\x65" => $wB, "\156\141\155\x65" => $QD, "\x6d\145\x73\x73\141\x67\x65" => $bg, "\x64\145\164\141\x69\x6c\163" => $iv], __FUNCTION__, "\145\x72\x72\x6f\162");
        return ["\x23\x74\150\x65\x6d\x65" => "\141\x75\x74\150\157\162\151\172\141\164\151\157\156\x5f\145\162\x72\157\x72", "\x23\145\x72\162\x6f\x72\x5f\164\151\x74\154\145" => ["\x23\155\141\x72\153\x75\x70" => "\x41\x75\164\150\x6f\162\x69\163\141\x74\x69\157\156\40\x45\x72\x72\x6f\x72"], "\x23\145\162\162\157\x72\137\x63\157\x64\x65" => ["\x23\155\x61\x72\x6b\x75\x70" => $wB], "\43\x65\162\x72\157\162\x5f\x6e\141\x6d\145" => ["\x23\x6d\x61\162\x6b\x75\x70" => $QD], "\x23\x65\162\162\157\162\137\155\145\163\163\141\x67\x65" => ["\43\155\141\x72\x6b\165\160" => $bg], "\x23\145\x72\162\x6f\x72\137\144\145\164\141\x69\x6c\163" => ["\43\x6d\141\162\153\165\160" => $iv], "\x23\x63\141\143\x68\145" => ["\155\x61\170\x2d\x61\x67\145" => 0], "\43\141\164\164\x61\143\x68\145\144" => ["\154\151\x62\x72\141\x72\171" => ["\157\141\x75\164\x68\137\163\145\162\166\145\162\x5f\163\x73\x6f\x2f\x6f\141\x75\164\150\137\x73\145\x72\x76\x65\x72\137\163\x73\157\56\x61\x75\164\x68\x6f\x72\x69\x7a\141\164\151\157\x6e\x5f\160\x72\x6f\x6d\160\164\x5f\145\162\162\157\162"]]];
    }
}
