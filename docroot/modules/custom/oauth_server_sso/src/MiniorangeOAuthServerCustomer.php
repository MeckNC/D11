<?php


namespace Drupal\oauth_server_sso;

use Drupal\oauth_server_sso\Utilities;
use Drupal\oauth_server_sso\MiniorangeOAuthServerConstants;
use GuzzleHttp\Exception\RequestException;
class MiniorangeOAuthServerCustomer
{
    public $email;
    public $phone;
    public $customerKey;
    public $transactionId;
    public $password;
    public $otpToken;
    private $defaultCustomerId;
    private $defaultCustomerApiKey;
    public function __construct($WY, $Gs, $vo, $f8)
    {
        $this->email = $WY;
        $this->phone = $Gs;
        $this->password = $vo;
        $this->otpToken = $f8;
        $this->defaultCustomerId = "\x31\66\x35\x35\65";
        $this->defaultCustomerApiKey = "\146\x46\144\62\130\143\x76\124\x47\x44\145\x6d\x5a\x76\142\167\61\142\x63\125\x65\x73\116\x4a\127\x45\161\x4b\142\142\125\x71";
    }
    public function checkCustomer()
    {
        if (Utilities::isCurlInstalled()) {
            goto Td;
        }
        return json_encode(array("\163\x74\x61\164\165\x73" => "\x43\125\122\x4c\137\x45\122\122\117\x52", "\x73\x74\x61\x74\165\x73\115\x65\x73\163\x61\147\x65" => "\x3c\141\40\x68\162\x65\146\x3d\42\x68\x74\x74\x70\x3a\x2f\57\x70\x68\x70\56\156\145\164\57\x6d\x61\156\x75\141\x6c\x2f\x65\x6e\x2f\x63\x75\x72\x6c\56\151\156\163\x74\141\154\x6c\141\x74\151\157\156\56\160\150\160\x22\x3e\x50\x48\120\x20\x63\x55\122\x4c\x20\145\x78\x74\x65\156\163\x69\157\156\74\57\x61\x3e\40\x69\163\x20\x6e\x6f\164\40\x69\156\x73\x74\x61\154\154\x65\144\40\x6f\162\40\144\151\x73\x61\x62\154\145\144\x2e"));
        Td:
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\57\155\x6f\141\x73\x2f\x72\145\x73\164\57\x63\x75\x73\164\157\x6d\x65\x72\57\x63\150\145\x63\153\55\x69\x66\x2d\x65\x78\151\163\x74\x73";
        $pX = curl_init($kh);
        $WY = $this->email;
        $cx = array("\145\155\x61\151\154" => $WY);
        $Yj = json_encode($cx);
        curl_setopt($pX, CURLOPT_FOLLOWLOCATION, TRUE);
        curl_setopt($pX, CURLOPT_ENCODING, '');
        curl_setopt($pX, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($pX, CURLOPT_AUTOREFERER, TRUE);
        curl_setopt($pX, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($pX, CURLOPT_MAXREDIRS, 10);
        curl_setopt($pX, CURLOPT_HTTPHEADER, array("\103\x6f\x6e\164\x65\x6e\164\55\124\171\x70\x65\x3a\40\x61\x70\x70\x6c\151\143\x61\164\151\157\156\x2f\x6a\x73\157\156", "\143\x68\141\162\x73\x65\164\72\x20\x55\124\106\x20\x2d\x20\x38", "\x41\x75\x74\x68\157\x72\x69\172\141\x74\151\x6f\156\x3a\40\102\141\x73\x69\x63"));
        curl_setopt($pX, CURLOPT_POST, TRUE);
        curl_setopt($pX, CURLOPT_POSTFIELDS, $Yj);
        $pM = curl_exec($pX);
        if (!curl_errno($pX)) {
            goto jw;
        }
        $mk = array("\45\x6d\145\x74\150\x6f\x64" => "\x63\150\x65\143\x6b\103\165\163\164\x6f\155\145\x72", "\45\x66\151\154\145" => "\143\165\x73\164\x6f\155\145\x72\137\163\145\164\x75\160\56\x70\x68\x70", "\45\x65\x72\x72\157\162" => curl_error($pX));
        Utilities::mo_add_loggers("\74\x62\x3e\x63\150\145\143\x6b\x43\165\163\164\x6f\x6d\145\x72\x3a\74\57\x62\x3e\40", json_encode($mk), "\x65\x72\x72\x6f\x72");
        jw:
        curl_close($pX);
        Utilities::mo_add_loggers("\x3c\x62\x3e\x63\x68\x65\143\153\x43\x75\x73\x74\x6f\x6d\145\x72\x3a\74\x2f\142\76\x20", $pM, "\x69\156\x66\157");
        return $pM;
    }
    function check_status($wB)
    {
        global $base_url;
        if (Utilities::isCurlInstalled()) {
            goto Ka;
        }
        return json_encode(array("\x73\x74\x61\164\165\x73" => "\103\x55\x52\x4c\137\105\x52\x52\117\x52", "\x73\164\141\164\165\163\115\145\x73\163\141\147\x65" => "\x3c\141\40\150\x72\145\146\75\42\x68\164\164\x70\72\x2f\57\x70\150\x70\x2e\x6e\x65\x74\x2f\155\141\x6e\x75\x61\154\x2f\145\x6e\57\x63\x75\162\154\56\x69\156\163\164\141\154\x6c\141\x74\x69\157\x6e\56\160\x68\x70\42\x3e\120\110\x50\40\x63\125\x52\114\40\x65\x78\x74\x65\x6e\163\x69\x6f\x6e\74\57\141\76\x20\x69\x73\40\x6e\x6f\x74\x20\151\x6e\x73\x74\x61\x6c\x6c\x65\144\40\x6f\162\x20\x64\151\x73\141\142\154\145\144\56"));
        Ka:
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\x2f\155\157\141\x73\x2f\x61\160\x69\57\142\141\143\x6b\165\x70\143\157\144\145\x2f\x76\145\x72\x69\146\171";
        $GV = \Drupal::config("\x6f\x61\x75\164\150\137\x73\x65\x72\166\x65\162\137\163\x73\157\56\163\145\x74\164\x69\156\x67\163")->get("\157\x61\165\164\150\x5f\163\145\162\166\x65\x72\137\163\163\157\137\143\165\163\164\157\x6d\x65\162\137\151\x64");
        $HO = \Drupal::config("\x6f\x61\165\164\x68\x5f\x73\145\x72\x76\x65\162\x5f\x73\x73\x6f\x2e\x73\x65\x74\164\151\156\147\x73")->get("\157\x61\165\x74\150\x5f\x73\x65\162\166\145\162\137\x73\x73\x6f\137\x63\165\x73\164\157\155\145\162\x5f\141\x70\151\137\x6b\145\171");
        $Ac = round(microtime(TRUE) * 1000);
        $ay = $GV . number_format($Ac, 0, '', '') . $HO;
        $zK = hash("\x73\150\x61\65\x31\x32", $ay);
        $cx = array("\143\157\x64\145" => $wB, "\x63\x75\163\x74\157\x6d\145\x72\113\x65\x79" => $GV, "\141\x64\144\151\164\x69\157\x6e\x61\154\x46\151\145\x6c\x64\x73" => array("\146\151\x65\154\144\x31" => $base_url));
        $qs = json_encode($cx);
        try {
            $vV = \Drupal::httpClient()->request("\120\x4f\123\x54", $kh, ["\x62\x6f\144\x79" => $qs, "\x61\154\x6c\157\x77\137\162\145\144\151\162\145\143\x74\x73" => TRUE, "\x68\164\x74\x70\137\x65\x72\x72\x6f\x72\163" => FALSE, "\144\145\x63\157\144\x65\137\143\x6f\x6e\164\145\156\x74" => true, "\166\145\162\151\146\x79" => FALSE, "\150\x65\141\x64\x65\162\163" => array("\x43\x6f\x6e\164\x65\156\164\x2d\124\171\160\145" => "\141\160\160\154\151\143\141\164\151\x6f\x6e\57\152\x73\x6f\156", "\103\165\163\x74\x6f\x6d\145\162\x2d\x4b\145\171" => $GV, "\x54\151\155\145\x73\x74\141\155\160" => $Ac, "\101\165\164\x68\x6f\162\151\172\141\x74\x69\x6f\156" => $zK)]);
            return $vV->getBody()->getContents();
        } catch (RequestException $Gy) {
            echo "\122\x65\x71\x75\x65\x73\164\x20\105\162\x72\157\x72\x3a" . $Gy->getMessage();
            exit;
        }
    }
    function update_status()
    {
        global $base_url;
        if (Utilities::isCurlInstalled()) {
            goto aE;
        }
        return json_encode(array("\163\164\141\x74\x75\163" => "\103\125\122\x4c\137\x45\x52\122\x4f\x52", "\163\164\141\164\165\163\115\x65\x73\x73\x61\147\x65" => "\x3c\x61\x20\150\162\145\x66\x3d\x22\150\164\164\160\x3a\57\x2f\160\150\160\x2e\156\145\164\57\155\x61\156\165\x61\x6c\57\145\x6e\x2f\x63\165\162\154\x2e\x69\156\163\164\141\x6c\154\141\164\x69\157\156\x2e\160\150\160\42\x3e\x50\x48\x50\x20\x63\125\122\114\40\145\170\164\145\x6e\x73\x69\x6f\156\74\x2f\x61\x3e\40\151\163\40\156\157\x74\x20\151\156\163\164\141\154\x6c\145\144\40\x6f\x72\x20\144\x69\x73\x61\142\x6c\145\x64\x2e"));
        aE:
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\x2f\155\157\x61\163\57\141\x70\x69\x2f\142\x61\x63\x6b\x75\160\143\157\x64\145\57\x75\160\x64\141\164\145\x73\x74\x61\164\x75\163";
        $pX = curl_init($kh);
        $GV = \Drupal::config("\x6f\141\x75\164\x68\x5f\163\x65\162\166\x65\x72\137\x73\x73\x6f\56\x73\x65\x74\164\151\156\147\163")->get("\x6f\x61\x75\x74\x68\137\x73\x65\x72\166\145\x72\137\x73\163\157\137\x63\165\163\164\x6f\155\145\x72\x5f\151\x64");
        $HO = \Drupal::config("\157\141\165\164\x68\x5f\163\x65\162\x76\145\x72\x5f\163\163\157\x2e\163\145\x74\x74\x69\x6e\x67\x73")->get("\157\x61\x75\164\150\x5f\x73\x65\x72\x76\145\162\137\163\163\x6f\137\x63\x75\x73\x74\x6f\x6d\145\x72\x5f\141\x70\x69\x5f\x6b\145\171");
        $Ac = round(microtime(TRUE) * 1000);
        $ay = $GV . number_format($Ac, 0, '', '') . $HO;
        $zK = hash("\x73\150\x61\x35\61\62", $ay);
        $pb = "\x43\165\x73\164\157\155\145\162\55\x4b\x65\x79\72\x20" . $GV;
        $KK = "\x54\x69\x6d\x65\163\x74\141\155\x70\x3a\x20" . number_format($Ac, 0, '', '');
        $UP = "\101\165\x74\150\157\162\x69\172\141\164\x69\x6f\x6e\x3a\x20" . $zK;
        $GC = \Drupal::config("\x6f\x61\x75\x74\150\x5f\x73\x65\162\x76\145\162\x5f\x73\x73\x6f\56\x73\x65\x74\164\151\156\147\163")->get("\x6f\x61\x75\x74\150\137\163\145\162\166\x65\162\137\x73\x73\x6f\137\x63\165\x73\164\157\155\x65\162\x5f\141\144\x6d\151\156\137\164\x6f\x6b\145\x6e");
        $wB = Utilities::decrypt_data(\Drupal::config("\157\141\x75\x74\x68\x5f\163\145\x72\x76\x65\162\x5f\163\163\157\x2e\163\x65\164\164\x69\156\147\163")->get("\x6f\141\165\164\150\x5f\163\x65\x72\x76\145\x72\x5f\163\x73\157\137\x6c\x69\143\145\x6e\x73\x65\x5f\x6b\145\171"), $GC);
        $cx = array("\x63\x6f\x64\x65" => $wB, "\x63\x75\163\x74\x6f\x6d\145\162\113\145\x79" => $GV);
        $Yj = json_encode($cx);
        curl_setopt($pX, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($pX, CURLOPT_ENCODING, '');
        curl_setopt($pX, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($pX, CURLOPT_AUTOREFERER, true);
        curl_setopt($pX, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($pX, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($pX, CURLOPT_MAXREDIRS, 10);
        curl_setopt($pX, CURLOPT_HTTPHEADER, array("\103\x6f\156\x74\x65\156\164\x2d\x54\171\160\145\72\40\x61\160\160\x6c\x69\143\141\x74\151\157\156\57\x6a\163\157\x6e", $pb, $KK, $UP));
        curl_setopt($pX, CURLOPT_POST, true);
        curl_setopt($pX, CURLOPT_POSTFIELDS, $Yj);
        curl_setopt($pX, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($pX, CURLOPT_TIMEOUT, 20);
        $pM = curl_exec($pX);
        if (!curl_errno($pX)) {
            goto u5;
        }
        echo "\x52\x65\161\165\145\x73\164\x20\105\x72\162\157\162\x3a" . curl_error($pX);
        u5:
        curl_close($pX);
        Utilities::mo_add_loggers("\x3c\x62\x3e\165\x70\x64\x61\164\x65\137\163\164\141\x74\165\163\x3a\74\57\142\x3e\x20", $pM, "\x69\x6e\146\x6f");
        return $pM;
    }
    function ccl()
    {
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\57\155\157\141\x73\x2f\162\x65\163\164\x2f\143\165\163\164\x6f\x6d\x65\x72\57\154\x69\143\145\x6e\x73\x65";
        $GV = \Drupal::config("\x6f\141\x75\164\150\x5f\163\145\162\x76\x65\162\137\163\163\157\56\163\145\164\164\x69\156\147\x73")->get("\157\x61\165\x74\150\x5f\x73\x65\162\166\145\x72\x5f\x73\163\157\137\x63\x75\163\x74\x6f\x6d\145\162\137\151\144");
        $HO = \Drupal::config("\157\141\x75\164\150\x5f\163\145\162\166\145\162\x5f\163\x73\157\56\x73\145\164\x74\151\x6e\147\x73")->get("\157\141\165\x74\150\137\163\x65\x72\x76\145\x72\x5f\x73\163\157\137\x63\165\163\164\x6f\x6d\x65\162\137\141\160\151\x5f\x6b\x65\x79");
        $Ac = round(microtime(TRUE) * 1000);
        $ay = $GV . number_format($Ac, 0, '', '') . $HO;
        $zK = hash("\163\150\141\65\x31\x32", $ay);
        $cx = array("\x63\165\163\x74\157\x6d\x65\x72\x49\x64" => $GV, "\x61\x70\x70\154\151\x63\x61\164\x69\157\156\x4e\141\x6d\145" => Utilities::getOauthServerRequestPlanName());
        $qs = json_encode($cx);
        try {
            $vV = \Drupal::httpClient()->request("\x50\117\123\124", $kh, ["\142\x6f\144\171" => $qs, "\x61\154\154\157\x77\137\162\x65\x64\x69\162\145\143\164\163" => TRUE, "\150\x74\164\x70\x5f\x65\162\162\157\x72\163" => FALSE, "\x64\x65\x63\157\144\x65\x5f\143\157\x6e\x74\x65\156\x74" => true, "\x76\145\162\x69\146\x79" => FALSE, "\150\x65\x61\144\x65\x72\163" => array("\x43\157\x6e\164\x65\x6e\x74\55\124\171\160\x65" => "\x61\160\x70\x6c\x69\x63\141\x74\151\157\156\x2f\152\163\x6f\x6e", "\x43\165\163\x74\157\x6d\x65\162\55\113\145\171" => $GV, "\124\151\x6d\x65\x73\x74\141\x6d\160" => $Ac, "\x41\165\164\150\x6f\162\151\172\x61\x74\x69\x6f\x6e" => $zK)]);
            return $vV->getBody()->getContents();
        } catch (RequestException $Gy) {
            echo "\x52\145\x71\165\x65\x73\x74\x20\105\162\x72\157\162\72" . $Gy->getMessage();
        }
    }
    public function getCustomerKeys()
    {
        if (Utilities::isCurlInstalled()) {
            goto u_;
        }
        return json_encode(array("\x61\160\151\x4b\x65\x79" => "\103\125\122\x4c\137\105\x52\122\117\x52", "\x74\157\153\x65\x6e" => "\74\141\40\x68\x72\x65\146\x3d\x22\x68\164\164\x70\x3a\57\57\160\150\160\56\156\145\x74\57\x6d\141\156\x75\141\x6c\57\x65\156\57\x63\165\162\154\x2e\151\x6e\163\x74\x61\154\154\x61\x74\x69\157\156\x2e\160\x68\x70\x22\76\x50\110\120\x20\x63\x55\x52\114\40\x65\170\164\145\156\x73\x69\157\156\74\x2f\x61\x3e\40\151\163\x20\156\x6f\x74\x20\x69\156\163\164\141\x6c\154\145\144\x20\x6f\x72\x20\x64\151\163\x61\x62\x6c\x65\144\x2e"));
        u_:
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\57\155\157\141\163\57\162\145\x73\x74\x2f\143\165\163\x74\x6f\155\x65\162\x2f\x6b\x65\171";
        $pX = curl_init($kh);
        $WY = $this->email;
        $vo = $this->password;
        $cx = array("\x65\155\141\x69\x6c" => $WY, "\160\x61\163\x73\x77\157\162\144" => $vo);
        $Yj = json_encode($cx);
        curl_setopt($pX, CURLOPT_FOLLOWLOCATION, TRUE);
        curl_setopt($pX, CURLOPT_ENCODING, '');
        curl_setopt($pX, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($pX, CURLOPT_AUTOREFERER, TRUE);
        curl_setopt($pX, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($pX, CURLOPT_MAXREDIRS, 10);
        curl_setopt($pX, CURLOPT_HTTPHEADER, array("\x43\x6f\156\x74\145\156\x74\55\x54\171\160\x65\72\40\x61\x70\x70\x6c\151\x63\x61\164\x69\157\156\57\152\163\x6f\156", "\143\150\141\162\x73\x65\164\x3a\40\x55\x54\x46\x20\x2d\x20\70", "\101\165\x74\150\157\162\151\x7a\141\x74\x69\157\156\x3a\40\102\x61\163\x69\143"));
        curl_setopt($pX, CURLOPT_POST, TRUE);
        curl_setopt($pX, CURLOPT_POSTFIELDS, $Yj);
        $pM = curl_exec($pX);
        if (!curl_errno($pX)) {
            goto lH;
        }
        $mk = array("\x25\x6d\145\x74\150\x6f\144" => "\x67\x65\x74\103\x75\x73\164\x6f\155\x65\162\x4b\x65\171\x73", "\45\x66\151\x6c\145" => "\143\x75\x73\164\x6f\x6d\x65\162\x5f\x73\145\x74\x75\x70\56\160\150\x70", "\45\x65\162\162\157\162" => curl_error($pX));
        Utilities::mo_add_loggers("\x3c\142\76\147\x65\164\x43\165\x73\164\157\x6d\145\162\113\145\x79\x73\x3a\x3c\x2f\142\x3e\40", json_encode($mk), "\151\x6e\x66\x6f");
        lH:
        curl_close($pX);
        Utilities::mo_add_loggers("\x3c\x62\x3e\147\145\x74\x43\x75\x73\164\x6f\155\x65\162\x4b\145\171\x73\x3a\x3c\x2f\x62\x3e\40", $pM, "\151\x6e\x66\157");
        return $pM;
    }
}
