<?php


namespace Drupal\oauth_server_sso;

use Drupal\Component\Serialization\Json;
use GuzzleHttp\Exception\RequestException;
class MiniorangeOAuthServerSupport
{
    public $email;
    public $phone;
    public $query;
    public function __construct($WY, $Gs, $h0)
    {
        $this->email = $WY;
        $this->phone = $Gs;
        $this->query = $h0;
    }
    public function sendSupportQuery()
    {
        $this->query = "\133\x44\162\165\160\141\x6c\x20" . \DRUPAL::VERSION . "\40\117\101\x75\164\150\x20\x53\145\162\x76\x65\x72\40\120\x72\145\x6d\x69\165\x6d\x20\x4d\x6f\x64\165\x6c\x65" . "\40\x7c\40\120\x48\120\x20" . phpversion() . "\135\40" . $this->query;
        $cx = array("\x63\x6f\155\160\x61\x6e\171" => $_SERVER["\x53\105\122\126\105\x52\x5f\116\x41\x4d\x45"], "\x65\x6d\x61\x69\x6c" => $this->email, "\160\150\x6f\x6e\x65" => $this->phone, "\143\x63\x45\155\x61\x69\154" => "\x64\x72\x75\160\x61\x6c\163\x75\x70\160\157\x72\164\x40\x78\145\143\x75\162\x69\x66\x79\56\x63\x6f\155", "\x71\x75\x65\x72\x79" => $this->query);
        $Yj = json_encode($cx);
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\57\x6d\157\141\x73\57\162\x65\x73\164\57\143\165\163\164\157\155\x65\x72\57\x63\157\x6e\x74\x61\x63\x74\55\x75\163";
        MoLogger::addLog(MiniorangeOAuthServerConstants::SUPPORT_QUERY, "\x53\x75\x70\160\157\162\164\x20\x71\x75\145\162\x79\x20\x66\151\145\x6c\x64\x73", $cx, __FUNCTION__, "\x6e\x6f\164\151\143\145");
        $pX = curl_init($kh);
        curl_setopt($pX, CURLOPT_FOLLOWLOCATION, TRUE);
        curl_setopt($pX, CURLOPT_ENCODING, '');
        curl_setopt($pX, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($pX, CURLOPT_AUTOREFERER, TRUE);
        curl_setopt($pX, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($pX, CURLOPT_MAXREDIRS, 10);
        curl_setopt($pX, CURLOPT_HTTPHEADER, array("\x43\x6f\156\164\145\156\x74\x2d\x54\171\x70\145\x3a\x20\141\160\160\x6c\x69\x63\141\x74\151\x6f\156\57\152\x73\x6f\x6e", "\x63\150\141\162\163\x65\164\72\40\x55\x54\106\55\70", "\101\165\x74\x68\157\162\151\x7a\x61\164\x69\157\156\72\40\x42\141\x73\x69\x63"));
        curl_setopt($pX, CURLOPT_POST, TRUE);
        curl_setopt($pX, CURLOPT_POSTFIELDS, $Yj);
        $pM = curl_exec($pX);
        if (!curl_errno($pX)) {
            goto xQ;
        }
        $mk = array("\x25\155\145\x74\x68\x6f\x64" => "\163\145\x6e\144\123\x75\x70\160\157\x72\x74\x51\x75\145\162\x79", "\45\x66\x69\154\x65" => "\x6f\x61\x75\164\150\x5f\163\x65\162\166\x65\x72\137\x73\163\x6f\x5f\163\165\160\x70\157\162\164\x2e\160\150\160", "\45\145\x72\162\x6f\162" => curl_error($pX));
        MoLogger::addLog(MiniorangeOAuthServerConstants::SUPPORT_QUERY, "\x63\125\122\x4c\x20\105\162\162\x6f\x72\40\x64\x75\x72\x69\156\x67\40\x73\x75\x70\160\157\x72\x74\40\x71\x75\145\162\171", $mk, __FUNCTION__, "\145\162\x72\x6f\162");
        return FALSE;
        xQ:
        MoLogger::addLog(MiniorangeOAuthServerConstants::SUPPORT_QUERY, "\x53\x75\160\x70\x6f\162\164\40\x71\x75\x65\x72\x79\x20\x73\x75\x63\143\x65\163\163\146\x75\x6c\154\171\x20\x73\x65\x6e\164", ["\x72\145\163\160\157\x6e\163\145" => $pM], __FUNCTION__, "\156\x6f\x74\x69\x63\x65");
        curl_close($pX);
        return TRUE;
    }
    public static function LicenseExpiry($WY, $h0)
    {
        MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_EXPIRY, "\x49\156\x69\x74\151\x61\x74\x69\x6e\147\x20\154\x69\143\x65\x6e\163\145\40\145\x78\160\151\x72\171\x20\156\x6f\x74\x69\146\x69\143\141\164\151\x6f\x6e", ["\145\x6d\141\x69\x6c" => $WY, "\161\x75\145\162\171" => $h0], __FUNCTION__, "\156\x6f\164\x69\x63\145");
        $kh = MiniorangeOAuthServerConstants::BASE_URL . "\x2f\x6d\x6f\x61\163\x2f\x61\x70\x69\57\156\x6f\x74\151\146\171\x2f\x73\145\x6e\x64";
        $pX = curl_init($kh);
        global $base_url;
        $GV = "\x31\66\65\x35\65";
        $HO = "\x66\106\x64\62\130\x63\166\124\x47\x44\x65\155\x5a\166\x62\167\61\x62\143\x55\x65\163\116\112\x57\105\161\113\142\142\x55\161";
        $Ac = round(microtime(true) * 1000);
        $ay = $GV . number_format($Ac, 0, '', '') . $HO;
        $zK = hash("\x73\150\x61\65\x31\x32", $ay);
        $pb = "\x43\165\163\x74\157\x6d\145\x72\55\x4b\145\x79\x3a\40" . $GV;
        $KK = "\x54\151\x6d\x65\x73\164\141\x6d\160\x3a\x20" . number_format($Ac, 0, '', '');
        $UP = "\x41\x75\x74\150\x6f\162\151\x7a\141\164\151\x6f\x6e\72\x20" . $zK;
        $dC = $WY;
        $d_ = "\114\x69\143\145\x6e\x73\x65\x20\145\x78\160\151\x72\x79\x20\141\x6c\x65\x72\x74\40\146\157\162\x20\x44\162\165\160\141\154\x20\70\x20\117\101\x75\164\x68\40\123\145\162\x76\145\x72\40\x50\162\145\x6d\x69\x75\x6d\x20\x6d\157\144\x75\x6c\x65\40\x2d\x20" . $base_url;
        $pM = $h0;
        $cx = array("\143\165\163\x74\x6f\x6d\x65\162\x4b\x65\171" => $GV, "\163\x65\156\144\x45\x6d\x61\151\x6c" => true, "\145\155\x61\151\x6c" => array("\x63\165\163\x74\157\155\x65\162\113\x65\171" => $GV, "\x66\x72\157\155\x45\155\141\x69\x6c" => $dC, "\146\162\157\155\x4e\x61\155\145" => "\x6d\151\x6e\151\x4f\x72\x61\x6e\147\x65", "\x74\157\105\155\141\151\x6c" => $WY, "\x62\143\143\x45\x6d\x61\151\x6c" => "\x64\x72\x75\160\141\154\x73\165\160\x70\157\162\164\x40\170\145\143\x75\162\x69\x66\171\56\143\157\x6d", "\x74\157\x4e\141\x6d\x65" => $WY, "\163\165\142\152\145\x63\164" => $d_, "\x63\x6f\x6e\164\x65\x6e\x74" => $pM));
        $Yj = JSON::encode($cx);
        MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_EXPIRY, "\x4c\151\x63\145\156\163\x65\40\x65\170\x70\x69\162\x79\x20\x6e\x6f\164\151\146\x69\x63\141\x74\151\x6f\156\x20\x66\x69\145\x6c\144\x73", $cx, __FUNCTION__, "\156\x6f\164\151\x63\x65");
        try {
            $vV = \Drupal::httpClient()->request("\120\x4f\123\124", $kh, ["\x62\x6f\x64\171" => $Yj, "\x61\154\x6c\157\167\x5f\x72\x65\x64\x69\x72\x65\143\164\x73" => TRUE, "\x68\164\x74\x70\x5f\x65\162\162\157\x72\x73" => FALSE, "\x64\145\x63\157\144\x65\x5f\143\157\x6e\164\145\x6e\x74" => true, "\x76\x65\162\151\146\x79" => FALSE, "\150\145\x61\x64\x65\162\163" => array("\103\157\156\164\x65\x6e\x74\55\x54\x79\x70\x65" => "\x61\160\x70\x6c\x69\x63\141\x74\x69\157\156\x2f\x6a\163\x6f\x6e", "\103\x75\163\164\157\155\145\162\55\x4b\145\171" => $GV, "\124\151\155\145\163\x74\141\155\160" => $Ac, "\101\x75\164\x68\x6f\x72\151\172\x61\164\151\x6f\156" => $zK)]);
            $pM = $vV->getBody()->getContents();
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_EXPIRY, "\114\151\x63\145\156\163\145\x20\x65\170\160\151\x72\x79\x20\x6e\157\x74\151\146\151\143\141\x74\151\157\x6e\x20\x72\x65\x73\160\x6f\156\x73\x65", $pM, __FUNCTION__, "\156\x6f\164\151\143\145");
        } catch (RequestException $Gy) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_EXPIRY, "\122\145\x71\165\145\163\x74\x45\x78\x63\x65\160\164\x69\157\x6e\x20\x64\165\162\x69\156\x67\40\154\151\143\145\x6e\x73\145\x20\x65\170\x70\x69\x72\x79\x20\156\157\164\x69\146\x69\143\141\x74\151\157\156", ["\155\x65\x73\163\x61\147\145" => $Gy->getMessage()], __FUNCTION__, "\145\x72\162\157\x72");
            return JSON::encode(array("\163\x74\x61\164\165\x73" => "\x45\x52\122\x4f\122", "\163\x74\x61\x74\165\163\115\145\x73\163\x61\x67\145" => $Gy->getMessage()));
        }
        return;
    }
}
