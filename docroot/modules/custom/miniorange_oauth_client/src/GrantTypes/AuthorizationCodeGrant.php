<?php


namespace Drupal\miniorange_oauth_client\GrantTypes;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Utilities;
class AuthorizationCodeGrant extends GrantTypes
{
    public static final function getAuthorizationUrl(ClientConfig $aK, string $hV, string $JN)
    {
        $pI = ["\143\x6c\x69\x65\156\164\137\151\x64" => $aK->getClientId(), "\x73\143\x6f\x70\x65" => str_replace("\x2b", "\40", $aK->getScope()), "\162\145\144\x69\x72\145\143\x74\137\x75\162\151" => Utilities::getCallbackUrl($aK->getAppName()), "\162\x65\x73\x70\157\x6e\163\145\137\x74\x79\x70\x65" => "\143\x6f\x64\x65", "\x73\164\x61\164\x65" => $hV];
        return self::buildUrl($JN, $pI);
    }
}
