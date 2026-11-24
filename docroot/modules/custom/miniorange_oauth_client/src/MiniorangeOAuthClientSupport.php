<?php


namespace Drupal\miniorange_oauth_client;

use GuzzleHttp\Exception\RequestException;
class MiniorangeOAuthClientSupport
{
    public $email;
    public $phone;
    public $query;
    public function __construct($SS, $vA, $NC)
    {
        $this->email = $SS;
        $this->phone = $vA;
        $this->query = $NC;
    }
    public function sendSupportQuery()
    {
        $fh = \Drupal::service("\145\170\x74\x65\156\163\151\x6f\x6e\x2e\x6c\x69\163\x74\56\x6d\x6f\x64\165\x6c\145")->getExtensionInfo("\x6d\151\156\x69\x6f\162\141\x6e\147\145\x5f\157\x61\165\x74\x68\x5f\x63\154\x69\x65\x6e\164");
        $ln = $fh["\166\x65\x72\163\151\157\156"];
        $MM = phpversion();
        $this->query = "\x5b\x44\x72\x75\x70\x61\154\x20" . \DRUPAL::VERSION . "\40\117\x41\165\x74\x68\x20\x43\154\151\145\x6e\x74\40\x45\x6e\x74\x65\x72\x70\x72\x69\x73\x65\40\x7c\x20" . $ln . "\40\x7c\x20\x50\110\x50\40" . $MM . "\135\40" . $this->query;
        $y4 = array("\143\x6f\x6d\x70\141\x6e\171" => $_SERVER["\123\105\122\126\x45\122\137\116\101\x4d\x45"], "\x65\155\141\151\x6c" => $this->email, "\x70\x68\157\x6e\x65" => $this->phone, "\161\165\x65\x72\171" => $this->query, "\143\143\x45\155\141\151\x6c" => "\144\x72\165\160\x61\154\x73\x75\x70\160\x6f\162\x74\100\170\145\x63\x75\162\151\146\x79\56\x63\x6f\155");
        $Jo = json_encode($y4);
        $JX = MiniorangeOAuthClientConstants::BASE_URL . "\x2f\155\157\x61\163\57\162\145\163\164\57\143\x75\163\x74\x6f\x6d\145\162\57\x63\x6f\x6e\164\x61\x63\x74\x2d\x75\163";
        try {
            $TK = \Drupal::httpClient()->request("\x50\x4f\x53\124", $JX, ["\142\157\x64\171" => $Jo, "\141\154\154\157\x77\137\x72\x65\144\151\162\145\143\164\x73" => TRUE, "\150\164\164\x70\137\145\x72\162\157\x72\163" => FALSE, "\144\x65\x63\157\x64\x65\137\x63\x6f\x6e\x74\x65\156\x74" => true, "\x76\x65\x72\151\146\171" => FALSE, "\150\145\x61\x64\x65\162\x73" => array("\x43\157\156\x74\145\x6e\x74\x2d\124\x79\x70\145" => "\141\160\x70\154\151\143\141\x74\x69\x6f\x6e\x2f\x6a\x73\x6f\x6e", "\143\150\141\x72\x73\145\164" => "\x55\x54\x46\55\70", "\x41\x75\x74\x68\x6f\162\x69\x7a\141\164\151\157\x6e" => "\x42\x61\x73\151\143")]);
        } catch (RequestException $i6) {
            \Drupal::logger("\155\x69\156\x69\157\x72\x61\156\x67\x65\x5f\157\141\165\164\x68\137\143\x6c\x69\145\156\164")->notice("\105\x72\x72\157\x72\x20\x61\164\x20\45\155\x65\164\150\157\x64\40\157\x66\40\x25\x66\x69\x6c\145\72\x20\45\145\162\x72\157\162", array("\45\x6d\145\x74\150\x6f\144" => "\x73\145\156\144\x53\165\160\160\157\162\x74\121\165\145\x72\x79", "\45\x66\x69\154\145" => "\x4d\151\156\x69\x6f\x72\141\156\x67\145\x4f\x41\x75\164\150\103\154\151\x65\x6e\164\123\165\160\160\x6f\162\164\x2e\160\150\x70", "\x25\x65\x72\x72\x6f\162" => $i6->getMessage()));
            return false;
        }
        return $TK->getBody()->getContents() == "\x51\x75\145\162\x79\x20\163\x75\142\155\151\164\x74\x65\144\x2e";
    }
}
