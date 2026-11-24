<?php


namespace Drupal\miniorange_oauth_client\GrantTypes;

use Drupal\Core\Url;
use Drupal\miniorange_oauth_client\Entity\ClientConfig;
abstract class GrantTypes
{
    public static abstract function getAuthorizationUrl(ClientConfig $aK, string $hV, string $JN);
    protected static function buildUrl(string $JN, array $Ef)
    {
        return Url::fromUri($JN, ["\x71\x75\145\162\x79" => $Ef])->toString();
    }
}
