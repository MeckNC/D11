<?php


namespace Drupal\miniorange_oauth_client\GrantTypes;

use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\GrantTypes\Utils\JWTUtils;
use Drupal\miniorange_oauth_client\Utilities;
class HandleJWT
{
    private $Id_token;
    private $appConfig;
    private $testSSO;
    public function __construct($Db, $QG, $L0)
    {
        $this->Id_token = $QG;
        $this->appConfig = $Db;
        $this->testSSO = $L0;
    }
    public function getUserAttributesFromIDToken($hV = '')
    {
        $xH = new JWTUtils($this->Id_token, $this->testSSO, $hV);
        $VN = $this->appConfig->getEnableGrantType();
        $pw = $this->appConfig->getJkwsUri();
        $MR = $this->appConfig->getClientSecret();
        $lT = false;
        if (!($VN === "\x69\x6d\160\154\151\143\151\164")) {
            goto NX;
        }
        $lT = $xH->verify_exp_and_nonce();
        NX:
        if (empty($pw)) {
            goto fI;
        }
        $lT = $xH->verify_from_jwks($pw);
        goto Ou;
        fI:
        if ($VN === "\x69\155\x70\x6c\x69\x63\151\164" && !empty($MR)) {
            goto Fm;
        }
        $lT = true;
        goto Ip;
        Fm:
        $lT = $xH->verify($MR);
        Ip:
        Ou:
        if ($lT) {
            goto cy;
        }
        \Drupal::logger("\x6d\x69\156\151\157\x72\141\156\x67\145\x5f\157\x61\165\164\150\137\143\x6c\151\x65\x6e\x74")->error("\x53\x6f\155\x74\150\151\156\x67\40\167\x65\x6e\164\40\x77\x72\x6f\156\x67\40\x77\150\151\154\x65\x20\166\x61\154\151\x64\x61\164\x69\156\147\x20\x4a\127\x54\56\40\105\x69\164\150\145\162\x20\112\x57\x4b\x53\40\125\122\x49\40\157\x72\x20\x43\x6c\151\145\156\164\40\x53\x65\x63\162\x65\164\x20\x69\x73\40\x69\156\143\157\x72\162\x65\x63\x74\x2e");
        if ($this->testSSO) {
            goto Fp;
        }
        Utilities::anonymousRedirect('', '', "\x53\x6f\155\x65\164\x68\x69\156\x67\40\167\145\156\164\40\167\162\x6f\x6e\147\54\x20\x50\x6c\x65\x61\x73\145\40\143\157\x6e\x74\x61\143\x74\x20\164\x68\x65\40\163\x69\164\145\40\x61\x64\x6d\x69\156\x69\163\164\x72\141\x74\x6f\162\x2e", $hV);
        goto kZ;
        Fp:
        Utilities::show_error_message_testconfig("\x53\x6f\x6d\164\x68\x69\156\x67\x20\x77\x65\x6e\x74\40\167\162\x6f\x6e\x67\40\167\x68\x69\154\145\x20\x76\141\154\151\x64\141\x74\151\x6e\147\x20\x4a\x57\x54\x2e\x20\105\x69\164\x68\145\x72\40\x4a\127\x4b\123\40\x55\122\x49\40\157\x72\40\103\x6c\x69\x65\x6e\x74\x20\123\145\x63\162\x65\164\40\151\x73\x20\151\x6e\143\157\x72\162\x65\x63\x74\x2e");
        kZ:
        cy:
        return $xH->get_decoded_payload();
    }
}
