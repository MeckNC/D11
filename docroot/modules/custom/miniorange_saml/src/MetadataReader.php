<?php


namespace Drupal\miniorange_saml;

use DOMDocument;
use DOMXPath;
class MetadataReader
{
    private $identityProviders;
    private $serviceProviders;
    public function __construct(\DOMNode $Ne = NULL)
    {
        $this->identityProviders = array();
        $this->serviceProviders = array();
        $ym = Utilities::xpQuery($Ne, "\x2e\57\163\x61\x6d\154\137\155\x65\x74\x61\144\141\x74\x61\72\x45\156\164\x69\164\x79\104\x65\163\143\162\x69\160\x74\x6f\162");
        foreach ($ym as $qk) {
            $Ui = Utilities::xpQuery($qk, "\x2e\x2f\163\x61\155\x6c\137\155\x65\x74\x61\x64\x61\164\x61\x3a\111\x44\x50\x53\x53\x4f\104\145\x73\x63\162\x69\160\164\x6f\162");
            if (!(isset($Ui) && !empty($Ui))) {
                goto B1;
            }
            array_push($this->identityProviders, new IdentityProviders($qk));
            B1:
            vQ:
        }
        u9:
    }
    public function getIdentityProviders()
    {
        return $this->identityProviders;
    }
    public function getServiceProviders()
    {
        return $this->serviceProviders;
    }
}
class IdentityProviders
{
    private $idpName;
    private $entityID;
    private $loginDetails;
    private $logoutDetails;
    private $signingCertificate;
    private $encryptionCertificate;
    private $signedRequest;
    private $nameIdFormat;
    public function __construct(\DOMElement $Ne = NULL)
    {
        $this->idpName = '';
        $this->loginDetails = array();
        $this->logoutDetails = array();
        $this->signingCertificate = array();
        $this->encryptionCertificate = array();
        if (!$Ne->hasAttribute("\x65\x6e\x74\x69\164\171\x49\104")) {
            goto LX;
        }
        $this->entityID = $Ne->getAttribute("\x65\x6e\164\151\164\x79\x49\104");
        LX:
        if (!$Ne->hasAttribute("\x57\x61\156\164\x41\165\x74\x68\x6e\x52\145\161\x75\x65\x73\164\163\x53\x69\147\x6e\x65\x64")) {
            goto y0;
        }
        $this->signedRequest = $Ne->getAttribute("\x57\x61\x6e\164\x41\165\164\x68\156\122\145\x71\x75\x65\x73\164\x73\x53\x69\x67\x6e\145\x64");
        y0:
        $Ui = Utilities::xpQuery($Ne, "\x2e\57\x73\x61\155\x6c\137\155\x65\164\x61\144\x61\x74\x61\72\111\x44\x50\x53\123\x4f\104\145\x73\x63\x72\151\x70\x74\x6f\x72");
        if (count($Ui) > 1) {
            goto ni;
        }
        if (empty($Ui)) {
            goto aa;
        }
        goto zR;
        ni:
        throw new Exception("\x4d\157\x72\x65\40\164\150\x61\x6e\40\157\x6e\x65\40\74\x49\x44\120\x53\x53\x4f\104\x65\163\143\162\151\x70\164\157\x72\x3e\40\x69\156\40\x3c\105\156\164\151\x74\x79\x44\x65\x73\143\x72\151\x70\164\157\162\76\x2e");
        goto zR;
        aa:
        throw new Exception("\x4d\x69\x73\163\x69\156\x67\40\x72\145\161\x75\x69\162\145\144\40\74\x49\x44\x50\x53\123\x4f\x44\145\x73\x63\162\151\x70\x74\157\162\76\x20\151\156\40\74\x45\x6e\164\151\x74\x79\x44\145\x73\143\162\151\160\x74\x6f\162\x3e\x2e");
        zR:
        $gJ = $Ui[0];
        $Di = Utilities::xpQuery($Ne, "\56\x2f\x73\141\x6d\154\x5f\155\x65\164\141\144\141\164\x61\x3a\105\x78\164\145\x6e\163\151\157\x6e\x73");
        if (!$Di) {
            goto zT;
        }
        $this->parseInfo($gJ);
        zT:
        $this->parseSSOService($gJ);
        $this->parseSLOService($gJ);
        $this->parsex509Certificate($gJ);
        $this->parseNameIdFormat($gJ);
    }
    private function parseInfo($Ne)
    {
        $pm = Utilities::xpQuery($Ne, "\x2e\x2f\x6d\144\x75\x69\x3a\125\x49\111\156\146\x6f\57\x6d\144\165\x69\72\x44\151\163\x70\x6c\x61\171\116\x61\x6d\x65");
        foreach ($pm as $HC) {
            if (!($HC->hasAttribute("\x78\155\154\x3a\154\141\156\147") && $HC->getAttribute("\170\155\x6c\x3a\x6c\x61\156\x67") == "\145\x6e")) {
                goto H5;
            }
            $this->idpName = $HC->textContent;
            H5:
            mb:
        }
        Cd:
    }
    private function parseSSOService($Ne)
    {
        $hm = Utilities::xpQuery($Ne, "\x2e\x2f\x73\141\155\154\x5f\x6d\x65\164\x61\x64\x61\x74\x61\72\123\x69\156\147\x6c\x65\123\x69\x67\x6e\x4f\156\123\x65\162\166\x69\143\x65");
        foreach ($hm as $Ez) {
            $B0 = str_replace("\x75\162\x6e\x3a\157\x61\163\151\163\x3a\x6e\141\x6d\x65\163\72\x74\x63\72\123\101\115\114\72\x32\56\60\x3a\x62\151\156\144\x69\x6e\147\x73\72", '', $Ez->getAttribute("\102\x69\156\144\151\x6e\147"));
            $this->loginDetails = array_merge($this->loginDetails, array($B0 => $Ez->getAttribute("\x4c\x6f\x63\x61\x74\x69\157\x6e")));
            iV:
        }
        Je:
    }
    private function parseSLOService($Ne)
    {
        $WX = Utilities::xpQuery($Ne, "\56\x2f\163\x61\x6d\154\x5f\155\x65\164\x61\144\141\x74\141\72\123\151\156\147\154\x65\114\x6f\x67\157\165\164\x53\x65\x72\166\x69\x63\145");
        foreach ($WX as $TI) {
            $B0 = str_replace("\x75\x72\156\x3a\x6f\x61\x73\x69\x73\72\156\x61\x6d\x65\163\x3a\164\143\x3a\x53\101\x4d\x4c\72\62\56\x30\72\x62\x69\156\x64\x69\156\x67\x73\x3a", '', $TI->getAttribute("\x42\x69\x6e\144\151\156\x67"));
            $this->logoutDetails = array_merge($this->logoutDetails, array($B0 => $TI->getAttribute("\x4c\157\143\141\x74\151\x6f\x6e")));
            L1:
        }
        u3:
    }
    private function parsex509Certificate($Ne)
    {
        foreach (Utilities::xpQuery($Ne, "\56\57\163\141\x6d\x6c\137\155\145\164\141\144\x61\x74\141\72\113\x65\171\x44\x65\163\x63\x72\x69\160\164\x6f\162") as $Lj) {
            if ($Lj->hasAttribute("\165\x73\145")) {
                goto vI;
            }
            $this->parseSigningCertificate($Lj);
            goto sJ;
            vI:
            if ($Lj->getAttribute("\165\x73\145") == "\145\x6e\x63\162\171\x70\164\151\x6f\156") {
                goto VG;
            }
            $this->parseSigningCertificate($Lj);
            goto kf;
            VG:
            $this->parseEncryptionCertificate($Lj);
            kf:
            sJ:
            jg:
        }
        FJ:
    }
    private function parseSigningCertificate($Ne)
    {
        $z_ = Utilities::xpQuery($Ne, "\x2e\57\144\163\72\113\145\x79\x49\x6e\146\x6f\57\144\x73\72\x58\65\60\x39\104\141\x74\x61\57\x64\163\x3a\130\x35\x30\x39\x43\145\162\164\x69\x66\x69\x63\x61\164\x65");
        $BE = trim($z_[0]->textContent);
        $BE = str_replace(array("\15", "\xa", "\11", "\x20"), '', $BE);
        if (empty($z_)) {
            goto zc;
        }
        array_push($this->signingCertificate, Utilities::sanitize_certificate($BE));
        zc:
    }
    private function parseEncryptionCertificate($Ne)
    {
        $z_ = Utilities::xpQuery($Ne, "\56\57\144\163\x3a\x4b\145\x79\x49\156\146\x6f\x2f\x64\163\x3a\x58\65\x30\x39\x44\141\164\141\x2f\144\163\72\130\x35\60\x39\103\145\x72\x74\x69\146\151\143\x61\x74\x65");
        $BE = trim($z_[0]->textContent);
        $BE = str_replace(array("\xd", "\12", "\11", "\40"), '', $BE);
        if (empty($z_)) {
            goto ta;
        }
        array_push($this->encryptionCertificate, $BE);
        ta:
    }
    private function parseNameIdFormat($Ne)
    {
        $nU = $Ne->ownerDocument;
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\155\144", "\165\162\156\x3a\157\141\163\x69\x73\x3a\156\141\x6d\x65\163\x3a\x74\143\72\x53\101\115\114\72\62\56\x30\72\155\145\x74\141\144\x61\x74\x61");
        $YB = "\57\x2f\155\x64\72\x4e\141\155\x65\x49\x44\x46\x6f\162\155\x61\x74";
        $s0 = $fl->query($YB);
        if ($s0->length > 0) {
            goto pn;
        }
        $this->nameIdFormat = "\165\162\156\x3a\157\x61\163\151\163\72\156\141\155\145\x73\x3a\x74\143\x3a\123\101\x4d\114\x3a\x31\x2e\x31\72\156\x61\155\145\x69\144\x2d\x66\157\162\x6d\x61\164\x3a\145\x6d\x61\151\154\x41\144\x64\162\x65\163\163";
        goto sk;
        pn:
        $this->nameIdFormat = $s0->item(0)->nodeValue;
        sk:
    }
    public function getIdpName()
    {
        return '';
    }
    public function getEntityID()
    {
        return $this->entityID;
    }
    public function getLoginURL($B0)
    {
        return $this->loginDetails[$B0];
    }
    public function getLogoutURL($B0)
    {
        return isset($this->logoutDetails[$B0]) ? $this->logoutDetails[$B0] : '';
    }
    public function getLoginDetails()
    {
        return $this->loginDetails;
    }
    public function getLogoutDetails()
    {
        return $this->logoutDetails;
    }
    public function getSigningCertificate()
    {
        return $this->signingCertificate;
    }
    public function getEncryptionCertificate()
    {
        return $this->encryptionCertificate[0];
    }
    public function isRequestSigned()
    {
        return $this->signedRequest;
    }
    public function getNameIdFormat()
    {
        return $this->nameIdFormat;
    }
}
class ServiceProviders
{
}
