<?php


namespace Drupal\miniorange_saml;

use Drupal\miniorange_saml\MiniorangeSAMLConstants;
class MiniorangeSamlSupport
{
    public $email;
    public $phone;
    public $query;
    public $query_type;
    public function __construct($lB, $Xr, $AY, $MN)
    {
        $this->email = $lB;
        $this->phone = $Xr;
        $this->query = $AY;
        $this->query_type = $MN;
    }
    public function sendSupportQuery()
    {
        $O3 = \Drupal::service("\x65\x78\x74\145\x6e\163\x69\157\156\x2e\154\151\163\x74\56\x6d\x6f\144\x75\154\145")->getExtensionInfo("\x6d\x69\x6e\151\157\162\141\156\147\x65\137\x73\x61\155\154");
        $Fw = $O3["\166\x65\x72\163\151\x6f\156"];
        $SP = phpversion();
        $oz = $this->query_type === "\116\145\x77\x20\106\145\x61\x74\x75\162\x65\x20\x52\145\x71\165\x65\x73\x74" ? "\50\x4e\145\x77\40\106\145\x61\x74\x75\x72\x65\40\x52\145\161\165\145\x73\164\51" : '';
        $this->query = "\x5b\104\x72\x75\x70\x61\x6c\x20" . Utilities::mo_get_drupal_core_version() . "\40\123\101\x4d\114\40\x53\120\40" . ucfirst(strtolower(MiniorangeSAMLConstants::PLUGIN_VERSION)) . "\40" . $oz . "\x20\174\x20" . $Fw . "\x20\x7c\x20\x50\110\x50\40" . $SP . "\40\x5d\x20" . $this->query;
        $v4 = array("\x63\x6f\x6d\x70\141\156\x79" => $_SERVER["\123\105\122\126\x45\x52\137\x4e\101\115\x45"], "\x65\155\141\x69\x6c" => $this->email, "\x63\143\x45\155\x61\x69\154" => "\x64\x72\165\160\x61\x6c\x73\x75\x70\160\x6f\x72\x74\100\x78\x65\143\x75\162\151\x66\x79\x2e\x63\x6f\x6d", "\160\150\x6f\x6e\x65" => $this->query_type != "\104\145\155\157\40\122\x65\x71\x75\x65\x73\164" ? $this->phone : '', "\x71\x75\x65\x72\x79" => $this->query);
        $SS = MiniorangeSAMLConstants::BASE_URL . "\x2f\x6d\157\141\x73\x2f\162\145\163\x74\57\x63\x75\x73\164\x6f\x6d\145\x72\57\x63\x6f\x6e\164\141\x63\164\55\165\x73";
        $wy = Utilities::HttpPostRequest($SS, $v4);
        return $wy;
    }
}
