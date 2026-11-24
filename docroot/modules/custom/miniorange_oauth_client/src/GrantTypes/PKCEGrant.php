<?php


namespace Drupal\miniorange_oauth_client\GrantTypes;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Utilities;
class PKCEGrant extends GrantTypes
{
    public static final function getAuthorizationUrl(ClientConfig $aK, string $hV, string $JN)
    {
        $Uz = random_bytes(64);
        $nD = rtrim(strtr(base64_encode($Uz), "\x2b\57", "\55\x5f"), "\75");
        $km = hash("\163\x68\141\62\x35\x36", $nD, true);
        $is = rtrim(strtr(base64_encode($km), "\53\57", "\55\137"), "\75");
        $pI = ["\143\154\151\x65\x6e\x74\137\x69\144" => $aK->getClientId(), "\163\143\x6f\160\x65" => str_replace("\x2b", "\40", $aK->getScope()), "\x72\145\x64\151\x72\145\x63\x74\x5f\165\x72\151" => Utilities::getCallbackUrl($aK->getAppName()), "\x72\145\x73\160\x6f\x6e\x73\145\x5f\x74\x79\160\x65" => "\x63\157\144\145", "\x73\x74\141\x74\145" => $hV, "\x63\x6f\x64\x65\x5f\143\150\x61\154\154\x65\x6e\147\x65" => $is, "\x63\x6f\144\145\x5f\143\x68\141\154\154\145\156\147\145\x5f\155\145\x74\150\157\144" => "\x53\x32\x35\66"];
        return [self::buildUrl($JN, $pI), $nD];
    }
}
