<?php


namespace Drupal\miniorange_saml;

use DOMDocument;
use DOMElement;
use Drupal\miniorange_saml\XMLSecurityKey;
class SAML2_Response
{
    private $assertions;
    private $destination;
    private $certificates;
    private $signatureData;
    public function __construct(DOMElement $Ne = NULL)
    {
        $this->assertions = array();
        $this->certificates = array();
        if (!($Ne === NULL)) {
            goto FD;
        }
        return;
        FD:
        $yd = Utilities::validateElement($Ne);
        if (!($yd !== FALSE)) {
            goto Jq;
        }
        $this->certificates = $yd["\x43\145\x72\x74\x69\146\151\x63\x61\164\145\x73"];
        $this->signatureData = $yd;
        Jq:
        if (!$Ne->hasAttribute("\104\x65\163\x74\x69\156\x61\x74\151\157\156")) {
            goto U3;
        }
        $this->destination = $Ne->getAttribute("\104\145\163\x74\x69\x6e\141\164\151\x6f\x6e");
        U3:
        $bL = $Ne->firstChild;
        cO:
        if (!($bL !== NULL)) {
            goto Xf;
        }
        if (!($bL->namespaceURI !== "\165\162\156\72\157\141\x73\151\163\72\x6e\141\155\145\x73\x3a\164\x63\x3a\x53\101\115\x4c\72\x32\56\60\72\x61\163\163\145\162\164\x69\157\156")) {
            goto yF;
        }
        goto cP;
        yF:
        if (!($bL->localName === "\101\163\x73\145\162\x74\151\x6f\x6e" || $bL->localName === "\x45\156\143\x72\171\160\x74\145\x64\x41\163\x73\145\x72\x74\151\157\x6e")) {
            goto fj;
        }
        $this->assertions[] = new SAML2_Assertion($bL);
        fj:
        cP:
        $bL = $bL->nextSibling;
        goto cO;
        Xf:
    }
    public function getAssertions()
    {
        return $this->assertions;
    }
    public function setAssertions(array $oy)
    {
        $this->assertions = $oy;
    }
    public function getDestination()
    {
        return $this->destination;
    }
    public function getCertificates()
    {
        return $this->certificates;
    }
    public function getSignatureData()
    {
        return $this->signatureData;
    }
}
