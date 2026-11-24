<?php


namespace Drupal\miniorange_oauth_client;

use Drupal\miniorange_oauth_client\Utilities;
class MiniorangeOAuthClientCustomer
{
    public $email;
    public $customerKey;
    public $transactionId;
    public $password;
    private $defaultCustomerId;
    private $defaultCustomerApiKey;
    public function __construct($SS, $Zm)
    {
        $this->email = $SS;
        $this->password = $Zm;
        $this->defaultCustomerId = "\61\66\65\x35\x35";
        $this->defaultCustomerApiKey = "\146\106\x64\x32\130\x63\166\x54\107\104\145\x6d\132\166\142\x77\x31\142\x63\125\145\163\x4e\112\127\105\x71\113\x62\x62\125\161";
    }
    public function checkCustomer()
    {
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\57\155\x6f\x61\163\x2f\x72\x65\163\x74\x2f\x63\165\163\x74\x6f\155\x65\x72\x2f\x63\x68\145\x63\153\55\151\x66\55\x65\x78\x69\x73\x74\163";
        $SS = $this->email;
        $y4 = array("\x65\x6d\x61\151\x6c" => $SS);
        $Jo = json_encode($y4);
        return Utilities::xecurify_callService($this->defaultCustomerId, $this->defaultCustomerApiKey, $JX, $Jo);
    }
    public function getCustomerKeys()
    {
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\57\155\157\141\x73\57\162\x65\x73\x74\x2f\x63\x75\163\164\157\x6d\145\x72\57\153\x65\171";
        $SS = $this->email;
        $Zm = $this->password;
        $y4 = array("\145\155\141\x69\154" => $SS, "\160\x61\x73\163\x77\157\162\x64" => $Zm);
        $Jo = json_encode($y4);
        return Utilities::xecurify_callService($this->defaultCustomerId, $this->defaultCustomerApiKey, $JX, $Jo);
    }
    function check_status($YH)
    {
        $base_url = \Drupal::request()->getSchemeAndHttpHost() . \Drupal::request()->getBasePath();
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\x2f\155\157\141\x73\x2f\x61\x70\x69\57\x62\x61\x63\x6b\165\x70\143\157\144\x65\x2f\166\145\162\151\x66\x79";
        $Ol = \Drupal::config("\155\151\x6e\x69\157\x72\141\156\147\145\137\157\x61\x75\x74\150\137\x63\x6c\x69\145\x6e\164\56\x73\145\164\x74\x69\x6e\x67\163")->get("\155\151\156\x69\x6f\162\x61\156\147\145\137\x6f\141\165\x74\x68\137\143\154\151\145\156\164\137\143\x75\x73\x74\x6f\155\145\x72\137\x69\x64");
        $Vi = \Drupal::config("\x6d\151\x6e\151\157\x72\x61\156\x67\x65\137\157\141\x75\164\150\137\x63\154\151\x65\156\x74\56\163\145\164\x74\151\156\x67\x73")->get("\155\x69\x6e\x69\x6f\x72\x61\x6e\x67\x65\137\157\x61\165\164\x68\137\143\154\x69\x65\156\164\137\143\x75\x73\164\x6f\x6d\145\162\137\141\160\151\137\153\x65\171");
        $y4 = '';
        $y4 = array("\x63\157\144\145" => $YH, "\x63\x75\x73\164\157\x6d\x65\x72\113\x65\x79" => $Ol, "\141\x64\x64\x69\164\x69\x6f\156\x61\154\106\x69\145\154\x64\163" => array("\146\151\145\x6c\x64\x31" => $base_url));
        $Jo = json_encode($y4);
        return Utilities::xecurify_callService($Ol, $Vi, $JX, $Jo);
    }
    function update_status()
    {
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\57\155\x6f\x61\x73\x2f\x61\x70\x69\57\142\141\143\153\x75\160\x63\x6f\144\x65\x2f\165\x70\x64\x61\x74\x65\x73\x74\x61\164\165\x73";
        $Ol = \Drupal::config("\155\151\x6e\151\x6f\x72\x61\156\147\145\x5f\x6f\141\165\x74\150\x5f\x63\154\x69\x65\x6e\164\56\x73\145\164\164\x69\x6e\x67\163")->get("\x6d\x69\x6e\x69\x6f\162\x61\156\x67\145\137\157\x61\165\164\x68\x5f\143\154\x69\x65\156\164\x5f\143\x75\163\x74\x6f\x6d\145\162\137\151\144");
        $Vi = \Drupal::config("\x6d\151\x6e\151\x6f\x72\141\x6e\x67\145\137\x6f\141\165\164\150\x5f\x63\x6c\151\x65\x6e\164\x2e\x73\145\164\x74\x69\156\x67\163")->get("\155\x69\x6e\x69\x6f\x72\141\x6e\x67\145\x5f\157\x61\x75\x74\150\x5f\143\154\x69\x65\x6e\164\x5f\x63\165\x73\x74\x6f\155\145\162\137\141\160\x69\137\x6b\145\x79");
        $T1 = \Drupal::config("\155\151\x6e\151\157\x72\x61\156\147\x65\x5f\157\x61\165\164\150\137\x63\x6c\x69\145\x6e\164\56\163\x65\164\x74\151\x6e\x67\x73")->get("\155\x69\x6e\x69\157\162\141\156\147\x65\x5f\x6f\141\x75\x74\150\x5f\x63\x6c\151\145\x6e\x74\x5f\x63\x75\163\x74\x6f\x6d\145\162\x5f\x61\144\155\x69\x6e\x5f\x74\157\x6b\x65\156");
        $YH = Utilities::decrypt_data(\Drupal::config("\155\151\156\x69\157\x72\x61\x6e\x67\145\x5f\x6f\141\x75\164\150\x5f\x63\x6c\x69\x65\156\x74\x2e\163\x65\164\164\x69\156\x67\x73")->get("\155\151\156\x69\x6f\162\141\156\147\145\137\x6f\x61\165\164\x68\137\143\x6c\151\x65\x6e\164\x5f\154\151\x63\x65\156\163\x65\137\x6b\x65\171"), $T1);
        $y4 = array("\x63\157\x64\145" => $YH, "\143\165\x73\x74\x6f\155\145\162\x4b\x65\171" => $Ol);
        $Jo = json_encode($y4);
        return Utilities::xecurify_callService($Ol, $Vi, $JX, $Jo);
    }
    function ccl()
    {
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\x2f\155\157\x61\163\x2f\162\x65\163\164\57\x63\x75\x73\x74\x6f\x6d\145\162\57\x6c\x69\x63\145\x6e\x73\145";
        $Ol = \Drupal::config("\155\151\x6e\x69\x6f\162\x61\x6e\147\x65\137\157\141\x75\x74\150\137\143\x6c\x69\145\x6e\164\x2e\163\x65\164\x74\x69\156\x67\163")->get("\x6d\x69\156\x69\x6f\162\x61\156\x67\x65\137\157\141\165\x74\150\137\143\x6c\x69\145\156\x74\137\x63\165\163\164\x6f\155\x65\x72\137\x69\x64");
        $Vi = \Drupal::config("\155\151\x6e\151\157\162\141\156\x67\x65\x5f\157\x61\x75\164\x68\x5f\143\x6c\151\x65\x6e\x74\56\163\x65\164\164\151\156\147\x73")->get("\x6d\x69\156\151\x6f\x72\x61\x6e\147\145\137\157\x61\x75\x74\150\137\143\x6c\151\x65\156\x74\137\x63\x75\163\x74\x6f\155\x65\x72\x5f\141\x70\x69\x5f\153\145\171");
        $y4 = array("\x63\x75\x73\164\x6f\x6d\x65\x72\111\x64" => $Ol, "\x61\160\160\154\x69\x63\x61\164\x69\x6f\x6e\116\x61\x6d\x65" => "\x64\x72\x75\x70\x61\154\x38\137\x6f\x61\165\164\x68\x5f\143\154\x69\145\156\x74\137\x65\156\x74\x65\162\160\162\151\163\145\x5f\x70\x6c\x61\x6e");
        $Jo = json_encode($y4);
        return Utilities::xecurify_callService($Ol, $Vi, $JX, $Jo);
    }
}
