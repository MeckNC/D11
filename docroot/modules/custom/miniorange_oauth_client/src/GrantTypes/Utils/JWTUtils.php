<?php


namespace Drupal\miniorange_oauth_client\GrantTypes\Utils;

use Drupal\miniorange_oauth_client\GrantTypes\Utils\JWSVerify;
use Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Crypt_RSA;
use Drupal\miniorange_oauth_client\GrantTypes\Utils\RSAUtils\Math\Math_BigInteger;
use Drupal\miniorange_oauth_client\Utilities;
class JWTUtils
{
    const HEADER = "\x48\105\101\104\105\122";
    const PAYLOAD = "\120\x41\131\x4c\117\101\104";
    const SIGN = "\x53\111\107\116";
    private $jwt;
    private $decoded_jwt;
    private $testSSO;
    private $session;
    private $state;
    public function __construct($xH, $L0, $hV = '')
    {
        $this->state = $hV;
        $xH = explode("\56", $xH);
        if (!(3 > count($xH))) {
            goto JM;
        }
        \Drupal::logger("\x6d\151\156\x69\157\x72\x61\156\x67\145\x5f\157\141\165\x74\x68\x5f\143\x6c\x69\x65\x6e\x74")->error("\x54\150\x65\40\x49\x44\40\x54\x6f\153\145\156\x20\x52\145\x63\x65\151\166\145\x64\40\151\163\x20\x6e\157\x74\x20\141\x20\166\x61\154\151\x64\x20\112\127\x54");
        if ($L0) {
            goto MC;
        }
        Utilities::anonymousRedirect('', '', "\x53\x6f\155\x65\x74\150\151\156\x67\40\167\x65\156\x74\x20\x77\162\157\x6e\147\x2c\40\x50\x6c\145\141\x73\145\40\x63\x6f\156\164\141\x63\x74\x20\164\150\145\x20\x73\151\164\145\x20\141\x64\x6d\151\x6e\151\163\164\162\x61\164\157\162\56", $hV);
        goto I9;
        MC:
        Utilities::show_error_message_testconfig("\124\x68\x65\x20\111\104\x20\124\157\x6b\x65\x6e\x20\x52\145\143\x65\151\166\145\144\40\x69\163\40\156\157\x74\40\141\x20\166\141\154\151\x64\40\x4a\x57\124");
        I9:
        JM:
        $this->jwt = $xH;
        $this->testSSO = $L0;
        $this->session = \Drupal::service("\163\145\163\x73\x69\x6f\x6e");
        $TE = $this->get_jwt_claim('', self::HEADER);
        $BO = $this->get_jwt_claim('', self::PAYLOAD);
        $this->decoded_jwt = array("\x68\145\x61\x64\x65\x72" => $TE, "\160\141\171\154\157\141\144" => $BO);
    }
    private function get_jwt_claim($je = '', $BB = '')
    {
        $P6 = '';
        switch ($BB) {
            case self::HEADER:
                $P6 = $this->jwt[0];
                goto jG;
            case self::PAYLOAD:
                $P6 = $this->jwt[1];
                goto jG;
            case self::SIGN:
                return $this->jwt[2];
            default:
                \Drupal::logger("\x6d\x69\x6e\151\x6f\x72\x61\156\x67\x65\137\x6f\x61\x75\x74\x68\137\x63\x6c\151\145\156\164")->error("\103\x61\156\x6e\x6f\164\40\x46\x69\x6e\144\40" . $BB . "\x20\151\156\40\x74\150\x65\x20\112\127\x54");
                if ($this->testSSO) {
                    goto K6;
                }
                Utilities::anonymousRedirect('', '', "\123\x6f\x6d\145\x74\150\x69\156\x67\40\x77\x65\x6e\164\40\x77\162\x6f\x6e\x67\x2c\40\x50\x6c\x65\141\x73\x65\40\143\157\156\x74\141\143\164\x20\164\150\145\40\163\x69\164\145\x20\x61\144\155\x69\x6e\x69\x73\x74\x72\141\164\157\x72\56", $this->state);
                goto zd;
                K6:
                Utilities::show_error_message_testconfig("\103\x61\156\x6e\x6f\x74\40\x46\151\156\144\x20" . $BB . "\40\151\156\40\x74\x68\x65\40\x4a\x57\x54");
                zd:
        }
        uQ:
        jG:
        $P6 = json_decode(Utilities::base64url_decode($P6), true);
        if (!(!$P6 || empty($P6))) {
            goto Ge;
        }
        return null;
        Ge:
        return empty($je) ? $P6 : (isset($P6[$je]) ? $P6[$je] : null);
    }
    public function verify($tj = '')
    {
        if (!empty($tj)) {
            goto RL;
        }
        return false;
        RL:
        $mK = new JWSVerify($this->testSSO, $this->get_jwt_claim("\x61\x6c\x67", self::HEADER), $this->state);
        $jO = $this->get_header() . "\56" . $this->get_payload();
        return $mK->verify($jO, $tj, base64_decode(strtr($this->get_jwt_claim(false, self::SIGN), "\55\x5f", "\x2b\x2f")));
    }
    public function verify_from_jwks($pw = '', $aM = "\122\123\x32\x35\66")
    {
        $MT = Utilities::callService($pw, NULL, NULL, "\107\x45\124", $this->testSSO, $this->state);
        $MT = json_decode($MT, true);
        $lT = false;
        if (!(json_last_error() !== JSON_ERROR_NONE)) {
            goto LF;
        }
        return $lT;
        LF:
        if (isset($MT["\153\145\x79\x73"])) {
            goto a7;
        }
        return $lT;
        a7:
        foreach ($MT["\153\145\171\163"] as $T1 => $xj) {
            if (!(!isset($xj["\153\164\171"]) || "\x52\x53\x41" !== $xj["\153\x74\x79"] || !isset($xj["\x65"]) || !isset($xj["\x6e"]))) {
                goto nh;
            }
            goto OO;
            nh:
            $lT = $lT || $this->verify($this->jwks_to_pem(["\x6e" => new Math_BigInteger(Utilities::base64url_decode($xj["\x6e"]), 256), "\145" => new Math_BigInteger(Utilities::base64url_decode($xj["\145"]), 256)]));
            if (!(true === $lT)) {
                goto JO;
            }
            goto Md;
            JO:
            OO:
        }
        Md:
        return $lT;
    }
    public function verify_exp_and_nonce()
    {
        $y1 = $this->get_jwt_claim("\145\170\160", self::PAYLOAD);
        if (!(is_null($y1) || time() > $y1)) {
            goto wb;
        }
        \Drupal::logger("\155\x69\156\151\157\x72\141\156\x67\x65\137\157\x61\x75\164\x68\137\x63\x6c\151\x65\x6e\x74")->error("\x43\x75\x72\162\x65\156\x74\x20\124\x69\x6d\145\163\164\x61\x6d\x70\x20\75\76\40" . time());
        \Drupal::logger("\x6d\x69\x6e\x69\x6f\162\141\x6e\147\145\x5f\157\141\x75\x74\150\x5f\x63\154\x69\x65\156\164")->error("\x54\151\155\x65\163\164\x61\155\160\x20\151\156\x20\x4a\x57\124\40\145\170\x70\x20\143\154\x61\x69\155\40\x3d\76\40" . $y1);
        \Drupal::logger("\155\151\156\151\x6f\162\x61\156\147\145\x5f\x6f\141\x75\164\150\137\143\x6c\x69\x65\x6e\164")->error("\x4a\127\x54\x20\150\141\x73\40\142\145\x65\156\40\145\x78\160\x69\x72\x65\x64\x2e\x20\x50\x6c\145\x61\163\x65\x20\x74\x72\x79\x20\141\x67\141\151\x6e\56");
        if ($this->testSSO) {
            goto Xw;
        }
        Utilities::anonymousRedirect('', '', "\112\127\124\40\150\x61\163\40\x62\145\x65\156\x20\145\x78\160\151\162\145\144\56\40\x50\154\145\x61\163\x65\x20\x74\162\x79\40\x4c\157\x67\x67\x69\x6e\x67\40\151\156\40\141\x67\141\x69\156\x2e", $this->state);
        goto UM;
        Xw:
        Utilities::show_error_message_testconfig("\112\127\124\40\150\141\x73\x20\x62\x65\145\156\x20\x65\x78\160\151\x72\145\x64\x2e\40\120\x6c\145\141\x73\145\x20\164\162\x79\x20\x61\x67\141\151\156\56");
        UM:
        wb:
        $Cy = $this->get_jwt_claim("\156\x6f\x6e\x63\x65", self::PAYLOAD);
        $P8 = $this->session->get("\156\157\156\143\x65");
        $this->session->remove("\156\x6f\x6e\143\145");
        if (!(is_null($Cy) || $Cy != $P8)) {
            goto Nv;
        }
        \Drupal::logger("\155\151\x6e\x69\157\x72\x61\156\x67\x65\x5f\x6f\141\x75\164\150\x5f\x63\x6c\151\x65\156\x74")->error("\x6e\x6f\x6e\143\145\x20\x73\x74\x6f\162\145\144\40\75\76\40" . $P8);
        \Drupal::logger("\x6d\151\156\151\157\x72\x61\x6e\147\x65\137\157\141\x75\x74\x68\x5f\143\154\x69\145\156\x74")->error("\x6e\157\156\143\145\40\x72\x65\x63\151\145\166\145\144\x20\75\x3e\40" . $Cy);
        \Drupal::logger("\155\x69\x6e\151\x6f\x72\x61\x6e\147\145\137\157\141\165\x74\150\137\x63\154\x69\145\x6e\164")->error("\111\x6e\x76\x61\154\x69\144\x20\156\x6f\x6e\x63\145\40\x63\154\141\x69\155\x2e\40\x50\x6c\145\x61\x73\x65\40\x74\x72\171\40\x61\147\141\x69\156\x2e");
        if ($this->testSSO) {
            goto ps;
        }
        Utilities::anonymousRedirect('', '', "\x4a\127\x54\x20\150\141\x73\40\x62\145\x65\x6e\x20\145\x78\x70\151\x72\145\x64\56\x20\120\154\145\x61\x73\x65\x20\x74\x72\171\x20\114\x6f\147\x67\151\x6e\x67\40\x69\x6e\x20\141\147\141\x69\x6e\x2e", $this->state);
        goto lJ;
        ps:
        Utilities::show_error_message_testconfig("\111\x6e\x76\x61\154\x69\x64\40\156\x6f\x6e\143\x65\40\x63\x6c\141\x69\x6d\x2e\x20\x50\154\x65\141\163\x65\40\x74\x72\171\40\x61\147\141\x69\x6e\x2e");
        lJ:
        Nv:
        $of = $this->session->get("\162\145\x71\x75\145\x73\x74\x5f\x74\151\x6d\x65");
        $this->session->remove("\x72\x65\x71\x75\x65\163\x74\x5f\164\x69\x6d\145");
        if (!($of > time() || $of + 1800 < time())) {
            goto XS;
        }
        \Drupal::logger("\x6d\x69\156\151\157\x72\141\156\x67\x65\x5f\157\141\x75\164\x68\x5f\x63\x6c\x69\x65\156\164")->error("\103\x75\162\162\x65\156\164\x20\x54\151\155\x65\163\x74\x61\x6d\x70\40\75\x3e\40" . time());
        \Drupal::logger("\155\x69\156\x69\157\x72\141\156\147\145\137\x6f\x61\x75\x74\150\137\x63\x6c\x69\x65\x6e\x74")->error("\x54\150\145\x20\162\x65\161\x75\145\163\x74\x20\x77\x61\x73\40\163\x65\x6e\164\40\x61\164\x20\124\151\x6d\x65\163\x74\141\x6d\160\x20\75\76\x20" . $of);
        \Drupal::logger("\x6d\151\x6e\x69\x6f\162\141\x6e\147\x65\x5f\x6f\141\x75\164\150\137\143\x6c\x69\x65\156\x74")->error("\124\x68\x65\40\x72\145\x71\165\145\x73\164\40\150\141\x73\x20\x62\x65\145\x6e\x20\145\170\160\x69\x72\x65\x64\x2e\40\120\x6c\x65\141\x73\145\x20\x74\162\x79\x20\x61\x67\141\x69\156\x2e");
        if ($this->testSSO) {
            goto jm;
        }
        Utilities::anonymousRedirect('', '', "\124\x68\x65\x20\162\x65\x71\165\x65\163\164\40\150\141\x73\40\x62\x65\x65\x6e\40\145\170\x70\x69\162\145\x64\x2e\x20\x50\x6c\145\x61\163\x65\40\164\x72\x79\x20\114\x6f\147\x67\151\156\x67\40\151\156\40\141\x67\141\151\x6e\56", $this->state);
        goto Wp;
        jm:
        Utilities::show_error_message_testconfig("\x54\x68\145\40\162\x65\x71\x75\x65\x73\164\x20\x68\x61\163\40\142\x65\145\156\40\x65\170\160\x69\162\x65\x64\x2e\x20\120\x6c\x65\141\163\145\x20\x74\x72\171\x20\x61\147\141\x69\x6e\56");
        Wp:
        XS:
    }
    private function jwks_to_pem($iP = array())
    {
        $bV = new Crypt_RSA();
        $bV->loadKey($iP);
        return $bV->getPublicKey();
    }
    public function get_decoded_header()
    {
        return $this->decoded_jwt["\x68\x65\x61\144\x65\162"];
    }
    public function get_decoded_payload()
    {
        if (!isset($this->decoded_jwt["\x70\141\171\154\157\x61\x64"])) {
            goto l6;
        }
        return $this->decoded_jwt["\x70\141\x79\154\157\x61\144"];
        l6:
    }
    public function get_header()
    {
        return $this->jwt[0];
    }
    public function get_payload()
    {
        return $this->jwt[1];
    }
}
