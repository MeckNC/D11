<?php


namespace Drupal\miniorange_oauth_client\GrantTypes;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Utilities;
class ImplicitGrant extends GrantTypes
{
    public static final function getAuthorizationUrl(ClientConfig $aK, string $hV, string $JN)
    {
        $pI = ["\x63\x6c\x69\x65\x6e\x74\137\151\x64" => $aK->getClientId(), "\x73\x63\x6f\x70\x65" => str_replace("\x2b", "\x20", $aK->getScope()), "\x72\145\x64\x69\x72\145\x63\164\137\x75\x72\151" => Utilities::getCallbackUrl($aK->getAppName()), "\162\x65\x73\160\x6f\x6e\x73\145\137\x74\171\x70\145" => $aK->getLoginFlowType() == "\x4f\160\145\156\111\x44" ? "\x69\144\x5f\x74\x6f\x6b\x65\156" : "\x74\x6f\153\145\x6e", "\x73\164\x61\x74\145" => $hV];
        if (!(strtolower($aK->getClientApp()) !== "\147\x6f\x6f\x67\x6c\145")) {
            goto hq;
        }
        $pI["\x6e\x6f\156\x63\145"] = Utilities::base64url_encode(random_bytes(12));
        hq:
        return self::buildUrl($JN, $pI);
    }
    public static function validateToken(ClientConfig $aK, $JP, $l0)
    {
        if ($aK->getLoginFlowType() === "\x4f\160\145\x6e\x49\x44") {
            goto jh;
        }
        $QL = $JP["\x61\x63\143\145\163\163\x5f\x74\x6f\153\x65\x6e"] ?? '';
        goto E_;
        jh:
        $QL = $JP["\x69\x64\x5f\164\157\153\145\156"] ?? '';
        E_:
        if (!empty($QL)) {
            goto ow;
        }
        $QL = $JP["\x74\x6f\x6b\x65\x6e"] ?? '';
        ow:
        if (!empty($QL)) {
            goto aD;
        }
        \Drupal::logger("\x6d\x69\x6e\x69\x6f\x72\141\x6e\x67\x65\137\x6f\x61\165\x74\150\137\x63\x6c\151\145\x6e\164")->error("\x49\156\x76\141\x6c\x69\x64\40\122\145\163\160\x6f\x6e\x73\x65\x20\x3c\160\162\x65\76\74\x63\x6f\x64\x65\76" . print_r($JP, true) . "\74\x70\162\x65\76\x3c\143\157\144\x65\76");
        if ($l0) {
            goto h4;
        }
        Utilities::anonymousRedirect();
        goto G7;
        h4:
        Utilities::show_error_message_testconfig("\111\156\166\x61\154\x69\144\x20\122\x65\x73\160\157\156\163\145\40\74\x70\162\145\76\74\143\x6f\144\145\x3e" . print_r($JP, true) . "\x3c\160\x72\145\x3e\x3c\x63\157\x64\145\76");
        G7:
        aD:
        return $QL;
    }
}
