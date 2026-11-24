<?php


namespace Drupal\miniorange_saml;

use DOMElement;
use Symfony\Component\HttpFoundation\RedirectResponse;
class MiniOrangeAuthnRequest
{
    public function initiateLogin($ZR, $PM, $nQ, $vr, $b8, $N1, $C4, $lU)
    {
        $ca = Utilities::createAuthnRequest($ZR, $nQ, $b8, $PM, $N1, "\146\141\154\x73\145");
        $this->sendSamlRequestByBindingType($ca, $N1, $vr, $PM, $C4, $lU);
    }
    function sendSamlRequestByBindingType($DX, $N1, $eC, $bn, $C4, $lU)
    {
        if (empty($N1) || $N1 == "\x48\x54\124\x50\55\122\145\144\x69\162\145\x63\x74") {
            goto KO;
        }
        if ($C4) {
            goto il;
        }
        $T6 = base64_encode($DX);
        Utilities::postSAMLRequest($bn, $T6, $eC);
        exit;
        il:
        $T6 = Utilities::signXML($DX, Utilities::getPublicCertificate(), Utilities::getPrivateKey(), $lU, "\x4e\x61\x6d\x65\111\x44\x50\x6f\x6c\151\x63\171");
        Utilities::postSAMLRequest($bn, $T6, $eC);
        goto nu;
        KO:
        $Op = $bn;
        if (strpos($bn, "\x3f") !== false) {
            goto AE;
        }
        $Op .= "\x3f";
        goto tf;
        AE:
        $Op .= "\x26";
        tf:
        $DX = "\x53\x41\x4d\114\122\x65\161\x75\145\x73\x74\x3d" . $DX . "\46\122\145\x6c\141\x79\123\x74\x61\x74\x65\75" . urlencode($eC);
        if (!$C4) {
            goto Sa;
        }
        $by = array("\x74\171\160\x65" => "\160\162\151\166\141\x74\145");
        if ($lU == "\x52\123\x41\137\123\x48\x41\62\x35\66") {
            goto BL;
        }
        if ($lU == "\x52\x53\101\x5f\123\110\x41\x33\x38\64") {
            goto U4;
        }
        if ($lU == "\122\123\101\137\x53\x48\101\65\x31\62") {
            goto A6;
        }
        if ($lU == "\122\x53\x41\x5f\x53\x48\101\x31") {
            goto AQ;
        }
        goto Zf;
        BL:
        $DX .= "\x26\x53\151\x67\101\154\x67\75" . urlencode(XMLSecurityKey::RSA_SHA256);
        $Bl = new XMLSecurityKey(XMLSecurityKey::RSA_SHA256, $by);
        goto Zf;
        U4:
        $DX .= "\x26\x53\x69\147\x41\154\147\75" . urlencode(XMLSecurityKey::RSA_SHA384);
        $Bl = new XMLSecurityKey(XMLSecurityKey::RSA_SHA384, $by);
        goto Zf;
        A6:
        $DX .= "\x26\x53\x69\x67\x41\x6c\x67\75" . urlencode(XMLSecurityKey::RSA_SHA512);
        $Bl = new XMLSecurityKey(XMLSecurityKey::RSA_SHA512, $by);
        goto Zf;
        AQ:
        $DX .= "\46\123\151\147\x41\154\x67\x3d" . urlencode(XMLSecurityKey::RSA_SHA1);
        $Bl = new XMLSecurityKey(XMLSecurityKey::RSA_SHA1, $by);
        Zf:
        $Bl->loadKey(Utilities::getPrivateKey(), FALSE);
        $sb = new XMLSecurityDSig();
        $Lg = $Bl->signData($DX);
        $Lg = base64_encode($Lg);
        $DX .= "\x26\x53\x69\x67\x6e\141\x74\x75\162\x65\75" . urlencode($Lg);
        Sa:
        $Op .= $DX;
        $wy = new RedirectResponse($Op);
        $wy->send();
        nu:
    }
}
