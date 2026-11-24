<?php


namespace Drupal\miniorange_saml;

use DOMElement;
use DOMText;
use Exception;
class SAML2_Assertion
{
    private $id;
    private $issueInstant;
    private $issuer;
    private $nameId;
    private $encryptedNameId;
    private $encryptedAttribute;
    private $encryptionKey;
    private $notBefore;
    private $notOnOrAfter;
    private $validAudiences;
    private $sessionNotOnOrAfter;
    private $sessionIndex;
    private $authnInstant;
    private $authnContextClassRef;
    private $authnContextDecl;
    private $authnContextDeclRef;
    private $AuthenticatingAuthority;
    private $attributes;
    private $nameFormat;
    private $signatureKey;
    private $certificates;
    private $signatureData;
    private $requiredEncAttributes;
    private $SubjectConfirmation;
    protected $wasSignedAtConstruction = FALSE;
    public function __construct(DOMElement $Ne = NULL)
    {
        if (!($Ne === NULL)) {
            goto VV;
        }
        return;
        VV:
        $this->initializeDefaults();
        if (!($Ne->localName === "\105\156\x63\x72\171\160\164\145\x64\x41\163\x73\145\x72\x74\151\x6f\156")) {
            goto g1;
        }
        $Ne = $this->decryptEncryptedAssertion($Ne);
        g1:
        $this->validateSAMLAssertion($Ne);
        $this->parseSAMLAssertion($Ne);
    }
    private function initializeDefaults()
    {
        $this->id = Utilities::generateId();
        $this->issueInstant = Utilities::generateTimestamp();
        $this->issuer = '';
        $this->authnInstant = Utilities::generateTimestamp();
        $this->attributes = array();
        $this->nameFormat = "\x75\162\x6e\72\157\141\x73\151\x73\72\156\141\155\x65\x73\72\x74\x63\72\123\x41\x4d\114\72\61\56\61\x3a\x6e\141\x6d\x65\x69\144\x2d\146\x6f\162\x6d\141\164\72\x75\156\163\160\x65\143\x69\x66\151\145\x64";
        $this->certificates = array();
        $this->AuthenticatingAuthority = array();
        $this->SubjectConfirmation = array();
    }
    private function decryptEncryptedAssertion($Ne)
    {
        $dD = Utilities::xpQuery($Ne, "\x2e\x2f\170\x65\156\143\72\105\x6e\143\162\171\x70\x74\145\x64\x44\141\164\141");
        $yj = $this->getEncryptionMethod($Ne);
        $lP = Utilities::getEncryptionAlgorithm($yj);
        if (count($dD) === 0) {
            goto jH;
        }
        if (count($dD) > 1) {
            goto e1;
        }
        goto U6;
        jH:
        throw new Exception("\x4d\x69\163\x73\151\x6e\x67\x20\x65\x6e\x63\x72\x79\160\164\145\x64\x20\144\141\x74\141\x20\151\156\x20\74\163\141\x6d\x6c\x3a\x45\x6e\143\x72\x79\160\x74\145\x64\101\163\163\145\162\164\151\157\156\x3e\56");
        goto U6;
        e1:
        throw new Exception("\x4d\157\x72\145\x20\x74\x68\141\x6e\40\157\156\x65\40\x65\156\143\x72\171\x70\x74\145\x64\40\144\x61\164\141\x20\x65\x6c\145\155\x65\x6e\164\x20\x69\156\x20\74\x73\141\x6d\x6c\x3a\105\156\143\162\171\160\164\x65\144\x41\x73\x73\x65\162\x74\x69\157\156\x3e\x2e");
        U6:
        $wN = \Drupal::config("\155\x69\156\x69\x6f\x72\141\x6e\147\x65\x5f\163\x61\155\154\x2e\x73\145\x74\x74\151\x6e\x67\163")->get("\155\x69\x6e\151\x6f\162\x61\156\x67\145\137\x73\x61\155\154\137\x70\162\x69\x76\x61\164\145\x5f\143\145\162\x74\x69\146\151\x63\x61\x74\145");
        $Bl = new XMLSecurityKey($lP, array("\x74\x79\x70\x65" => "\160\162\x69\166\141\x74\x65"));
        $cy = !empty($wN) ? $wN : MiniorangeSAMLConstants::MINIORANGE_PRIVATE_KEY;
        $Bl->loadKey($cy);
        return Utilities::decryptElement($dD[0], $Bl);
    }
    private function getEncryptionMethod($Ne)
    {
        $BI = '';
        $yj = Utilities::xpQuery($Ne, "\x2f\57\x78\x65\x6e\143\x3a\105\156\x63\x72\171\x70\x74\x65\x64\113\145\171\57\x78\145\x6e\x63\x3a\x45\x6e\x63\162\171\x70\164\151\157\x6e\x4d\x65\164\150\x6f\x64");
        foreach ($yj as $bL) {
            $BI = $bL->getAttribute("\101\x6c\147\157\162\x69\164\150\155");
            dK:
        }
        Yj:
        return $BI;
    }
    private function validateSAMLAssertion($Ne)
    {
        if ($Ne->hasAttribute("\x49\104")) {
            goto aQ;
        }
        throw new Exception("\115\151\163\x73\151\x6e\147\40\111\x44\x20\141\x74\164\x72\151\142\165\164\x65\x20\x6f\156\40\x53\101\115\x4c\x20\x61\163\x73\x65\162\x74\x69\x6f\x6e\56");
        aQ:
        if (!($Ne->getAttribute("\x56\145\x72\163\151\x6f\156") !== "\x32\x2e\x30")) {
            goto d2;
        }
        throw new Exception("\125\x6e\163\165\x70\160\x6f\x72\x74\145\x64\x20\x76\x65\x72\163\x69\157\x6e\72\x20" . $Ne->getAttribute("\126\145\162\163\x69\157\156"));
        d2:
        $nQ = Utilities::xpQuery($Ne, "\x2e\57\x73\141\x6d\154\x5f\141\x73\163\x65\162\164\151\157\156\72\111\x73\163\165\x65\x72");
        if (!empty($nQ)) {
            goto xn;
        }
        throw new Exception("\x4d\x69\163\163\151\x6e\147\40\74\x73\141\x6d\x6c\72\x49\163\163\x75\x65\162\x3e\40\x69\x6e\40\141\x73\x73\x65\x72\164\151\157\156\56");
        xn:
    }
    private function parseSAMLAssertion($Ne)
    {
        $nQ = Utilities::xpQuery($Ne, "\x2e\57\x73\x61\155\154\x5f\141\163\163\145\x72\164\151\157\156\72\x49\163\163\165\145\162");
        $this->id = $Ne->getAttribute("\111\x44");
        $this->issueInstant = Utilities::xsDateTimeToTimestamp($Ne->getAttribute("\x49\163\x73\x75\145\111\156\163\x74\x61\156\x74"));
        $this->issuer = trim($nQ[0]->textContent);
        $this->parseConditions($Ne);
        $this->parseAuthnStatement($Ne);
        $this->parseAttributes($Ne);
        $this->parseEncryptedAttributes($Ne);
        $this->parseSignature($Ne);
        $this->parseSubject($Ne);
        if (!$this->isNameIdEncrypted()) {
            goto us;
        }
        $yi = $this->getEncryptionMethod($Ne);
        $lP = Utilities::getEncryptionAlgorithm($yi);
        $Bl = new XMLSecurityKey($lP, array("\x74\x79\160\145" => "\x70\162\x69\x76\x61\164\145"));
        $wN = \Drupal::config("\155\151\x6e\x69\x6f\x72\141\x6e\147\x65\137\x73\141\155\154\x2e\x73\x65\164\164\x69\x6e\147\163")->get("\155\151\x6e\151\x6f\162\141\x6e\x67\x65\137\x73\141\155\154\137\x70\x72\x69\166\x61\164\145\137\x63\145\162\164\x69\x66\151\x63\x61\x74\x65");
        $Pk = !empty($wN) ? $wN : MiniorangeSAMLConstants::MINIORANGE_PRIVATE_KEY;
        $Bl->loadKey($Pk);
        $this->decryptNameId($Bl);
        us:
    }
    private function parseSubject(DOMElement $Ne)
    {
        $Ly = Utilities::xpQuery($Ne, "\56\x2f\x73\141\155\154\137\141\163\x73\x65\162\164\x69\x6f\156\72\x53\165\142\152\145\x63\x74");
        if (empty($Ly)) {
            goto R_;
        }
        if (count($Ly) > 1) {
            goto cH;
        }
        goto Sy;
        R_:
        return;
        goto Sy;
        cH:
        throw new Exception("\115\x6f\x72\145\x20\164\150\x61\156\x20\157\x6e\x65\40\x3c\x73\x61\155\154\x3a\123\x75\x62\x6a\x65\143\164\x3e\x20\x69\x6e\x20\74\x73\141\155\x6c\72\101\x73\163\145\162\x74\x69\x6f\156\76\56");
        Sy:
        $Ly = $Ly[0];
        $pF = Utilities::xpQuery($Ly, "\x2e\57\x73\x61\x6d\x6c\x5f\x61\x73\x73\145\162\164\151\x6f\156\72\116\x61\155\x65\111\104\40\x7c\x20\x2e\57\163\x61\x6d\154\137\x61\x73\x73\x65\162\164\x69\157\156\72\105\x6e\143\x72\x79\160\x74\x65\144\111\x44\x2f\x78\145\x6e\143\x3a\x45\x6e\x63\x72\x79\160\164\145\144\104\x61\164\141");
        if (empty($pF)) {
            goto lG;
        }
        if (count($pF) > 1) {
            goto Qr;
        }
        goto UO;
        lG:
        throw new Exception("\x4d\151\x73\x73\x69\x6e\x67\40\74\x73\x61\155\x6c\72\x4e\x61\x6d\x65\111\104\x3e\x20\x6f\x72\40\x3c\x73\141\155\154\x3a\105\156\x63\162\171\x70\164\x65\144\x49\x44\76\x20\151\156\40\x3c\163\x61\155\154\x3a\x53\x75\x62\x6a\145\143\164\76\x2e");
        goto UO;
        Qr:
        throw new Exception("\115\157\162\x65\x20\x74\x68\141\156\40\x6f\156\145\40\74\x73\x61\x6d\154\x3a\x4e\x61\155\x65\111\x44\76\40\x6f\162\x20\x3c\163\x61\x6d\154\72\x45\156\x63\162\171\160\164\x65\x64\104\x3e\40\x69\156\x20\x3c\x73\x61\155\154\x3a\x53\x75\x62\x6a\145\143\x74\76\x2e");
        UO:
        $pF = $pF[0];
        if ($pF->localName === "\x45\x6e\x63\162\x79\160\x74\x65\144\x44\141\x74\x61") {
            goto U0;
        }
        $this->nameId = Utilities::parseNameId($pF);
        goto AF;
        U0:
        $this->encryptedNameId = $pF;
        AF:
    }
    private function parseConditions(DOMElement $Ne)
    {
        $UB = Utilities::xpQuery($Ne, "\x2e\57\163\141\x6d\x6c\x5f\x61\163\163\145\162\x74\x69\x6f\156\x3a\x43\x6f\x6e\x64\151\x74\151\x6f\x6e\163");
        if (empty($UB)) {
            goto IQ;
        }
        if (count($UB) > 1) {
            goto rx;
        }
        goto Dm;
        IQ:
        return;
        goto Dm;
        rx:
        throw new Exception("\x4d\157\162\x65\40\164\x68\141\x6e\x20\x6f\156\x65\x20\74\x73\141\x6d\154\x3a\103\157\x6e\x64\x69\164\151\x6f\x6e\163\x3e\x20\x69\x6e\40\x3c\163\x61\155\x6c\x3a\101\163\x73\x65\x72\164\151\157\x6e\76\x2e");
        Dm:
        $UB = $UB[0];
        if (!$UB->hasAttribute("\116\157\x74\102\145\146\x6f\x72\x65")) {
            goto Ka;
        }
        $mu = Utilities::xsDateTimeToTimestamp($UB->getAttribute("\x4e\x6f\164\102\145\146\x6f\162\x65"));
        if (!($this->notBefore === NULL || $this->notBefore < $mu)) {
            goto Bp;
        }
        $this->notBefore = $mu;
        Bp:
        Ka:
        if (!$UB->hasAttribute("\116\x6f\164\117\x6e\x4f\x72\x41\x66\x74\145\x72")) {
            goto PK;
        }
        $B3 = Utilities::xsDateTimeToTimestamp($UB->getAttribute("\x4e\157\164\117\x6e\117\x72\x41\x66\164\145\x72"));
        if (!($this->notOnOrAfter === NULL || $this->notOnOrAfter > $B3)) {
            goto rI;
        }
        $this->notOnOrAfter = $B3;
        rI:
        PK:
        $bL = $UB->firstChild;
        dG:
        if (!($bL !== NULL)) {
            goto ef;
        }
        if (!$bL instanceof DOMText) {
            goto h5;
        }
        goto Hg;
        h5:
        if (!($bL->namespaceURI !== "\165\x72\x6e\x3a\x6f\x61\163\151\x73\72\156\141\155\x65\163\72\x74\x63\x3a\x53\101\115\114\72\x32\x2e\x30\72\141\x73\x73\145\x72\164\151\157\156")) {
            goto Bn;
        }
        throw new Exception("\x55\156\153\156\x6f\167\x6e\x20\156\141\155\145\163\x70\141\x63\145\40\157\146\x20\143\x6f\x6e\144\151\164\x69\x6f\156\72\x20" . var_export($bL->namespaceURI, TRUE));
        Bn:
        switch ($bL->localName) {
            case "\101\x75\x64\151\x65\x6e\x63\145\x52\x65\x73\x74\x72\151\x63\164\151\157\156":
                $r5 = Utilities::extractStrings($bL, "\x75\162\156\72\x6f\141\163\151\163\x3a\156\141\155\x65\x73\x3a\164\143\x3a\x53\x41\115\114\x3a\x32\56\x30\72\141\163\x73\x65\162\164\151\x6f\156", "\101\x75\x64\x69\145\x6e\143\x65");
                if ($this->validAudiences === NULL) {
                    goto BS;
                }
                $this->validAudiences = array_intersect($this->validAudiences, $r5);
                goto tX;
                BS:
                $this->validAudiences = $r5;
                tX:
                goto Jm;
            case "\117\156\x65\x54\x69\155\145\x55\x73\x65":
                goto Jm;
            case "\120\x72\x6f\x78\x79\x52\145\x73\x74\x72\151\143\x74\x69\x6f\x6e":
                goto Jm;
            default:
                throw new Exception("\125\156\x6b\156\157\x77\156\x20\143\x6f\x6e\x64\x69\164\151\x6f\x6e\72\40" . var_export($bL->localName, TRUE));
        }
        F0:
        Jm:
        Hg:
        $bL = $bL->nextSibling;
        goto dG;
        ef:
    }
    private function parseAuthnStatement(DOMElement $Ne)
    {
        $OL = Utilities::xpQuery($Ne, "\x2e\57\x73\x61\155\x6c\137\141\x73\x73\145\x72\x74\x69\x6f\156\72\x41\x75\x74\150\156\123\164\x61\164\x65\x6d\145\x6e\164");
        if (empty($OL)) {
            goto km;
        }
        if (count($OL) > 1) {
            goto TD;
        }
        goto zs;
        km:
        $this->authnInstant = NULL;
        return;
        goto zs;
        TD:
        throw new Exception("\115\157\162\145\x20\164\x68\141\x74\40\157\156\145\40\74\x73\141\155\154\72\101\165\x74\150\156\123\x74\x61\164\x65\x6d\x65\x6e\164\76\x20\x69\156\x20\x3c\163\x61\155\154\x3a\x41\163\x73\x65\162\x74\151\x6f\156\76\40\x6e\x6f\164\40\163\x75\x70\160\157\162\x74\145\x64\56");
        zs:
        $he = $OL[0];
        if ($he->hasAttribute("\x41\x75\164\150\x6e\111\156\x73\x74\141\x6e\x74")) {
            goto nS;
        }
        throw new Exception("\115\151\x73\163\x69\156\x67\x20\x72\145\x71\x75\x69\x72\x65\x64\x20\101\x75\164\150\x6e\111\156\x73\164\x61\156\164\x20\141\x74\x74\x72\151\x62\x75\164\x65\40\157\x6e\40\74\163\x61\155\x6c\x3a\101\165\x74\150\x6e\123\164\x61\164\x65\x6d\145\156\164\x3e\x2e");
        nS:
        $this->authnInstant = Utilities::xsDateTimeToTimestamp($he->getAttribute("\101\x75\164\x68\x6e\x49\x6e\163\164\141\x6e\164"));
        if (!$he->hasAttribute("\x53\x65\163\x73\151\157\156\116\x6f\x74\117\156\x4f\x72\101\x66\x74\x65\162")) {
            goto Kq;
        }
        $this->sessionNotOnOrAfter = Utilities::xsDateTimeToTimestamp($he->getAttribute("\123\x65\163\163\x69\157\156\x4e\x6f\164\x4f\156\117\x72\101\x66\164\x65\162"));
        Kq:
        if (!$he->hasAttribute("\123\x65\x73\x73\151\157\156\x49\x6e\x64\x65\170")) {
            goto pI;
        }
        $this->sessionIndex = $he->getAttribute("\123\x65\163\x73\x69\x6f\156\111\156\144\x65\170");
        pI:
        $this->parseAuthnContext($he);
    }
    private function parseAuthnContext(DOMElement $Qr)
    {
        $OC = Utilities::xpQuery($Qr, "\56\57\163\141\155\x6c\x5f\141\163\x73\145\162\x74\151\157\156\x3a\x41\165\164\x68\x6e\x43\x6f\156\x74\145\170\x74");
        if (count($OC) > 1) {
            goto Qx;
        }
        if (empty($OC)) {
            goto PF;
        }
        goto Ex;
        Qx:
        throw new Exception("\x4d\x6f\x72\x65\40\x74\150\x61\x6e\40\x6f\x6e\x65\x20\74\x73\141\155\x6c\72\101\165\x74\150\156\103\x6f\156\164\145\170\x74\76\x20\x69\156\40\74\x73\x61\155\x6c\72\101\x75\164\150\156\123\164\141\x74\x65\155\145\156\164\x3e\56");
        goto Ex;
        PF:
        throw new Exception("\115\151\x73\x73\x69\x6e\x67\40\x72\x65\x71\x75\151\x72\x65\x64\40\74\163\141\155\154\72\x41\x75\x74\150\x6e\103\x6f\156\164\x65\x78\x74\x3e\x20\151\156\x20\74\163\x61\x6d\154\x3a\101\165\164\x68\156\x53\x74\141\x74\x65\x6d\145\156\x74\76\56");
        Ex:
        $WY = $OC[0];
        $Js = Utilities::xpQuery($WY, "\x2e\57\x73\x61\x6d\154\x5f\x61\163\163\145\162\x74\151\157\x6e\x3a\x41\x75\x74\x68\156\x43\157\x6e\164\x65\x78\x74\104\x65\143\154\x52\145\x66");
        if (count($Js) > 1) {
            goto ZM;
        }
        if (count($Js) === 1) {
            goto BU;
        }
        goto xB;
        ZM:
        throw new Exception("\115\x6f\x72\145\x20\x74\150\141\156\x20\157\x6e\145\40\74\163\x61\x6d\154\x3a\x41\x75\164\150\x6e\x43\157\156\x74\145\x78\x74\x44\145\x63\154\122\x65\x66\76\x20\x66\x6f\x75\x6e\144\77");
        goto xB;
        BU:
        $this->setAuthnContextDeclRef(trim($Js[0]->textContent));
        xB:
        $Hr = Utilities::xpQuery($WY, "\x2e\57\x73\x61\x6d\154\x5f\x61\x73\x73\145\162\x74\x69\x6f\x6e\x3a\x41\165\164\150\x6e\103\x6f\x6e\164\145\170\164\x44\145\143\x6c");
        if (count($Hr) > 1) {
            goto AR;
        }
        if (count($Hr) === 1) {
            goto Ea;
        }
        goto bO;
        AR:
        throw new Exception("\x4d\x6f\162\x65\40\x74\x68\141\x6e\x20\x6f\x6e\x65\40\74\x73\x61\x6d\154\x3a\x41\x75\x74\150\x6e\x43\157\x6e\164\145\170\164\x44\145\143\x6c\x3e\40\x66\157\165\156\x64\77");
        goto bO;
        Ea:
        $this->setAuthnContextDecl(new SAML2_XML_Chunk($Hr[0]));
        bO:
        $Yf = Utilities::xpQuery($WY, "\56\x2f\x73\x61\x6d\x6c\137\141\x73\x73\x65\162\164\x69\157\156\72\x41\x75\x74\150\x6e\103\157\156\x74\145\x78\x74\x43\154\141\x73\x73\x52\145\146");
        if (count($Yf) > 1) {
            goto jx;
        }
        if (count($Yf) === 1) {
            goto ub;
        }
        goto nT;
        jx:
        throw new Exception("\115\157\162\145\40\x74\150\141\x6e\x20\157\156\145\x20\x3c\163\141\155\154\72\101\165\x74\x68\156\103\157\x6e\x74\x65\170\164\x43\154\x61\163\163\122\145\x66\x3e\x20\x69\156\x20\74\163\141\155\154\72\101\165\164\150\156\103\157\x6e\164\x65\x78\x74\76\56");
        goto nT;
        ub:
        $this->setAuthnContextClassRef(trim($Yf[0]->textContent));
        nT:
        if (!(empty($this->authnContextClassRef) && empty($this->authnContextDecl) && empty($this->authnContextDeclRef))) {
            goto Yy;
        }
        throw new Exception("\x4d\x69\163\x73\151\156\x67\40\145\x69\164\x68\145\162\x20\74\163\141\155\154\x3a\101\x75\164\x68\156\103\x6f\156\x74\x65\170\164\103\154\141\x73\163\x52\145\146\x3e\40\157\162\x20\x3c\x73\141\x6d\154\x3a\101\165\x74\150\156\103\x6f\x6e\x74\x65\170\x74\x44\145\x63\154\x52\145\146\76\40\157\162\x20\x3c\163\141\155\x6c\x3a\x41\x75\164\150\156\103\157\156\x74\x65\x78\x74\x44\145\143\154\76");
        Yy:
        $this->AuthenticatingAuthority = Utilities::extractStrings($WY, "\x75\162\156\72\157\x61\163\x69\163\x3a\x6e\x61\x6d\x65\x73\72\x74\x63\72\123\x41\115\x4c\x3a\62\56\60\72\x61\x73\163\145\x72\164\x69\157\156", "\101\x75\164\150\145\x6e\x74\151\143\x61\164\x69\156\x67\101\165\x74\x68\x6f\x72\x69\x74\171");
    }
    private function parseAttributes(DOMElement $Ne)
    {
        $us = TRUE;
        $ur = Utilities::xpQuery($Ne, "\56\57\163\x61\x6d\154\x5f\141\163\x73\145\162\164\151\157\x6e\72\101\x74\x74\162\x69\x62\165\x74\145\x53\164\x61\164\x65\x6d\145\156\x74\57\x73\141\x6d\x6c\x5f\141\163\x73\x65\162\164\151\x6f\156\x3a\101\x74\x74\162\x69\x62\165\x74\145");
        foreach ($ur as $OM) {
            if ($OM->hasAttribute("\116\x61\x6d\145")) {
                goto GM;
            }
            throw new Exception("\x4d\151\163\x73\x69\x6e\147\40\156\x61\x6d\x65\x20\157\156\40\x3c\x73\141\155\x6c\x3a\101\x74\x74\x72\151\x62\165\x74\145\x3e\40\x65\154\x65\x6d\145\x6e\x74\x2e");
            GM:
            $HC = $OM->getAttribute("\x4e\x61\155\145");
            if ($OM->hasAttribute("\116\x61\155\x65\106\157\x72\x6d\141\164")) {
                goto y1;
            }
            $oc = "\165\x72\x6e\x3a\x6f\x61\x73\x69\163\72\156\141\155\x65\x73\72\x74\143\x3a\123\101\x4d\x4c\72\61\x2e\61\72\156\x61\x6d\x65\x69\144\x2d\146\157\162\x6d\x61\164\x3a\x75\x6e\163\160\145\x63\x69\x66\x69\145\144";
            goto fi;
            y1:
            $oc = $OM->getAttribute("\x4e\x61\x6d\145\x46\x6f\162\x6d\x61\164");
            fi:
            if ($us) {
                goto jh;
            }
            if (!($this->nameFormat !== $oc)) {
                goto G9;
            }
            $this->nameFormat = "\165\x72\156\72\x6f\x61\163\151\163\x3a\x6e\x61\155\x65\x73\x3a\164\143\72\123\101\115\114\72\61\56\61\72\156\141\155\145\151\x64\55\146\x6f\x72\x6d\x61\164\x3a\165\156\x73\160\x65\143\151\x66\x69\145\x64";
            G9:
            goto u8;
            jh:
            $this->nameFormat = $oc;
            $us = FALSE;
            u8:
            if (array_key_exists($HC, $this->attributes)) {
                goto MR;
            }
            $this->attributes[$HC] = array();
            MR:
            $Og = Utilities::xpQuery($OM, "\x2e\x2f\x73\x61\155\x6c\137\141\163\163\x65\162\164\151\x6f\156\x3a\101\x74\x74\162\151\142\x75\x74\145\x56\x61\154\x75\145");
            foreach ($Og as $h4) {
                $this->attributes[$HC][] = trim($h4->textContent);
                lV:
            }
            YT:
            Ny:
        }
        mq:
    }
    private function parseEncryptedAttributes(DOMElement $Ne)
    {
        $this->encryptedAttribute = Utilities::xpQuery($Ne, "\x2e\x2f\163\x61\155\x6c\137\x61\163\163\x65\x72\164\x69\157\156\x3a\x41\x74\x74\x72\x69\x62\165\x74\x65\x53\164\141\x74\145\155\145\x6e\x74\57\163\141\155\154\137\141\x73\163\x65\x72\164\151\157\156\x3a\x45\x6e\x63\162\171\x70\x74\145\x64\101\164\164\162\151\x62\165\164\145");
    }
    private function parseSignature(DOMElement $Ne)
    {
        $yd = Utilities::validateElement($Ne);
        if (!($yd !== FALSE)) {
            goto nj;
        }
        $this->wasSignedAtConstruction = TRUE;
        $this->certificates = $yd["\x43\145\x72\164\x69\146\151\143\x61\x74\145\x73"];
        $this->signatureData = $yd;
        nj:
    }
    public function validate(XMLSecurityKey $Bl)
    {
        if (!($this->signatureData === NULL)) {
            goto zg;
        }
        return FALSE;
        zg:
        Utilities::validateSignature($this->signatureData, $Bl);
        return TRUE;
    }
    public function getId()
    {
        return $this->id;
    }
    public function setId($cS)
    {
        $this->id = $cS;
    }
    public function getIssueInstant()
    {
        return $this->issueInstant;
    }
    public function setIssueInstant($uR)
    {
        $this->issueInstant = $uR;
    }
    public function getIssuer()
    {
        return $this->issuer;
    }
    public function setIssuer($nQ)
    {
        $this->issuer = $nQ;
    }
    public function getNameId()
    {
        if (!($this->encryptedNameId !== NULL)) {
            goto v2;
        }
        throw new Exception("\x41\164\164\145\x6d\x70\164\x65\144\x20\164\x6f\x20\162\145\164\x72\x69\145\166\x65\40\x65\x6e\143\x72\x79\x70\164\145\x64\x20\116\141\x6d\x65\111\104\x20\x77\151\x74\x68\157\165\164\x20\x64\145\x63\162\x79\160\164\x69\x6e\x67\40\151\x74\40\146\151\162\163\x74\x2e");
        v2:
        return $this->nameId;
    }
    public function setNameId($pF)
    {
        $this->nameId = $pF;
    }
    public function isNameIdEncrypted()
    {
        if (!($this->encryptedNameId !== NULL)) {
            goto kt;
        }
        return TRUE;
        kt:
        return FALSE;
    }
    public function encryptNameId(XMLSecurityKey $Bl)
    {
        $nU = new DOMDocument();
        $g9 = $nU->createElement("\162\157\x6f\x74");
        $nU->appendChild($g9);
        Utilities::addNameId($g9, $this->nameId);
        $pF = $g9->firstChild;
        Utilities::getContainer()->debugMessage($pF, "\145\x6e\143\162\x79\160\164");
        $kH = new XMLSecEnc();
        $kH->setNode($pF);
        $kH->type = XMLSecEnc::Element;
        $Yh = new XMLSecurityKey(XMLSecurityKey::AES128_CBC);
        $Yh->generateSessionKey();
        $kH->encryptKey($Bl, $Yh);
        $this->encryptedNameId = $kH->encryptNode($Yh);
        $this->nameId = NULL;
    }
    public function decryptNameId(XMLSecurityKey $Bl, array $ls = array())
    {
        if (!($this->encryptedNameId === NULL)) {
            goto hs;
        }
        return;
        hs:
        $pF = Utilities::decryptElement($this->encryptedNameId, $Bl, $ls);
        $this->nameId = Utilities::parseNameId($pF);
        $this->encryptedNameId = NULL;
    }
    public function decryptAttributes(XMLSecurityKey $Bl, array $ls = array())
    {
        if (!($this->encryptedAttribute === NULL)) {
            goto sw;
        }
        return;
        sw:
        $us = TRUE;
        $ur = $this->encryptedAttribute;
        foreach ($ur as $PS) {
            $OM = Utilities::decryptElement($PS->getElementsByTagName("\105\x6e\143\162\x79\x70\x74\x65\x64\x44\x61\x74\141")->item(0), $Bl, $ls);
            if ($OM->hasAttribute("\x4e\141\x6d\x65")) {
                goto s1;
            }
            throw new Exception("\x4d\x69\x73\x73\151\x6e\x67\40\156\141\x6d\145\x20\x6f\156\40\x3c\x73\141\155\154\72\x41\164\x74\162\151\x62\x75\x74\145\x3e\x20\145\154\x65\x6d\145\x6e\164\56");
            s1:
            $HC = $OM->getAttribute("\x4e\x61\x6d\145");
            if ($OM->hasAttribute("\116\141\155\x65\106\157\x72\x6d\141\x74")) {
                goto f8;
            }
            $oc = "\165\x72\156\x3a\x6f\141\x73\151\163\72\x6e\141\155\145\163\x3a\x74\143\72\123\101\x4d\114\x3a\x32\x2e\60\72\141\164\164\x72\x6e\x61\x6d\145\55\146\x6f\162\x6d\141\x74\72\165\x6e\163\x70\x65\143\151\x66\151\145\144";
            goto pW;
            f8:
            $oc = $OM->getAttribute("\x4e\x61\155\145\x46\x6f\162\x6d\x61\x74");
            pW:
            if ($us) {
                goto c_;
            }
            if (!($this->nameFormat !== $oc)) {
                goto BG;
            }
            $this->nameFormat = "\165\x72\156\x3a\x6f\141\163\x69\163\72\156\x61\155\x65\x73\72\164\143\x3a\123\101\115\114\x3a\x32\x2e\x30\x3a\x61\164\x74\x72\156\x61\155\145\x2d\x66\157\x72\155\x61\164\x3a\x75\156\163\160\x65\143\x69\146\151\x65\144";
            BG:
            goto AP;
            c_:
            $this->nameFormat = $oc;
            $us = FALSE;
            AP:
            if (array_key_exists($HC, $this->attributes)) {
                goto pq;
            }
            $this->attributes[$HC] = array();
            pq:
            $Og = Utilities::xpQuery($OM, "\x2e\57\x73\141\155\x6c\137\x61\163\x73\x65\x72\x74\151\x6f\x6e\72\x41\164\x74\162\x69\142\165\x74\x65\x56\141\154\x75\145");
            foreach ($Og as $h4) {
                $this->attributes[$HC][] = trim($h4->textContent);
                dP:
            }
            YY:
            iC:
        }
        Ig:
    }
    public function getNotBefore()
    {
        return $this->notBefore;
    }
    public function setNotBefore($mu)
    {
        $this->notBefore = $mu;
    }
    public function getNotOnOrAfter()
    {
        return $this->notOnOrAfter;
    }
    public function setNotOnOrAfter($B3)
    {
        $this->notOnOrAfter = $B3;
    }
    public function setEncryptedAttributes($Cm)
    {
        $this->requiredEncAttributes = $Cm;
    }
    public function getValidAudiences()
    {
        return $this->validAudiences;
    }
    public function setValidAudiences(array $iN = NULL)
    {
        $this->validAudiences = $iN;
    }
    public function getAuthnInstant()
    {
        return $this->authnInstant;
    }
    public function setAuthnInstant($JZ)
    {
        $this->authnInstant = $JZ;
    }
    public function getSessionNotOnOrAfter()
    {
        return $this->sessionNotOnOrAfter;
    }
    public function setSessionNotOnOrAfter($tz)
    {
        $this->sessionNotOnOrAfter = $tz;
    }
    public function getSessionIndex()
    {
        return $this->sessionIndex;
    }
    public function setSessionIndex($A1)
    {
        $this->sessionIndex = $A1;
    }
    public function getAuthnContext()
    {
        if (empty($this->authnContextClassRef)) {
            goto HU;
        }
        return $this->authnContextClassRef;
        HU:
        if (empty($this->authnContextDeclRef)) {
            goto T7;
        }
        return $this->authnContextDeclRef;
        T7:
        return NULL;
    }
    public function setAuthnContext($c_)
    {
        $this->setAuthnContextClassRef($c_);
    }
    public function getAuthnContextClassRef()
    {
        return $this->authnContextClassRef;
    }
    public function setAuthnContextClassRef($ua)
    {
        $this->authnContextClassRef = $ua;
    }
    public function setAuthnContextDecl(SAML2_XML_Chunk $KA)
    {
        if (empty($this->authnContextDeclRef)) {
            goto M7;
        }
        throw new Exception("\101\165\164\x68\156\103\x6f\156\x74\145\x78\164\104\x65\143\x6c\x52\145\x66\40\x69\x73\x20\141\154\162\145\x61\x64\171\40\x72\x65\147\x69\x73\x74\x65\x72\145\144\x21\x20\x4d\141\x79\40\x6f\156\x6c\171\x20\x68\141\x76\x65\x20\145\151\x74\150\145\x72\x20\x61\40\104\145\x63\154\x20\x6f\x72\x20\141\40\x44\x65\143\x6c\x52\145\146\54\40\156\x6f\164\x20\x62\x6f\164\150\x21");
        M7:
        $this->authnContextDecl = $KA;
    }
    public function getAuthnContextDecl()
    {
        return $this->authnContextDecl;
    }
    public function setAuthnContextDeclRef($n0)
    {
        if (empty($this->authnContextDecl)) {
            goto mT;
        }
        throw new Exception("\101\x75\x74\x68\x6e\x43\157\x6e\164\x65\x78\164\104\145\x63\154\x20\151\x73\40\141\154\162\x65\x61\144\171\40\162\x65\147\x69\163\164\x65\x72\x65\144\x21\40\x4d\141\x79\x20\x6f\156\154\x79\x20\x68\x61\166\145\x20\145\x69\x74\150\x65\x72\x20\x61\x20\x44\145\x63\x6c\40\157\x72\x20\x61\x20\x44\145\x63\x6c\x52\145\146\54\x20\156\x6f\x74\x20\x62\157\164\x68\x21");
        mT:
        $this->authnContextDeclRef = $n0;
    }
    public function getAuthnContextDeclRef()
    {
        return $this->authnContextDeclRef;
    }
    public function getAuthenticatingAuthority()
    {
        return $this->AuthenticatingAuthority;
    }
    public function setAuthenticatingAuthority($yx)
    {
        $this->AuthenticatingAuthority = $yx;
    }
    public function getAttributes()
    {
        return $this->attributes;
    }
    public function setAttributes(array $ur)
    {
        $this->attributes = $ur;
    }
    public function getAttributeNameFormat()
    {
        return $this->nameFormat;
    }
    public function setAttributeNameFormat($oc)
    {
        $this->nameFormat = $oc;
    }
    public function getSubjectConfirmation()
    {
        return $this->SubjectConfirmation;
    }
    public function setSubjectConfirmation(array $oi)
    {
        $this->SubjectConfirmation = $oi;
    }
    public function getSignatureKey()
    {
        return $this->signatureKey;
    }
    public function getSignatureData()
    {
        return $this->signatureData;
    }
    public function setSignatureKey(XMLsecurityKey $uu = NULL)
    {
        $this->signatureKey = $uu;
    }
    public function getEncryptionKey()
    {
        return $this->encryptionKey;
    }
    public function setEncryptionKey(XMLSecurityKey $nD = NULL)
    {
        $this->encryptionKey = $nD;
    }
    public function setCertificates(array $Gr)
    {
        $this->certificates = $Gr;
    }
    public function getCertificates()
    {
        return $this->certificates;
    }
    public function getWasSignedAtConstruction()
    {
        return $this->wasSignedAtConstruction;
    }
    public function toXML(DOMNode $h0 = NULL)
    {
        if ($h0 === NULL) {
            goto HY;
        }
        $Ze = $h0->ownerDocument;
        goto eD;
        HY:
        $Ze = new DOMDocument();
        $h0 = $Ze;
        eD:
        $g9 = $Ze->createElementNS("\165\162\156\x3a\157\x61\x73\x69\163\x3a\156\141\155\145\163\72\164\143\x3a\123\101\115\x4c\x3a\62\x2e\60\72\x61\163\163\x65\x72\164\151\x6f\156", "\163\141\x6d\x6c\72" . "\101\163\163\x65\162\164\x69\x6f\x6e");
        $h0->appendChild($g9);
        $g9->setAttributeNS("\165\x72\x6e\x3a\x6f\141\x73\x69\163\72\x6e\x61\x6d\x65\163\72\x74\143\72\x53\x41\115\x4c\72\62\x2e\x30\72\x70\x72\157\x74\x6f\143\x6f\154", "\163\x61\x6d\x6c\160\72\x74\x6d\160", "\x74\155\160");
        $g9->removeAttributeNS("\x75\x72\x6e\72\x6f\x61\163\151\x73\x3a\x6e\141\155\x65\x73\72\x74\x63\x3a\x53\101\115\114\x3a\62\56\x30\72\160\162\x6f\x74\157\x63\x6f\154", "\x74\155\160");
        $g9->setAttributeNS("\150\164\x74\160\x3a\x2f\x2f\x77\167\x77\56\167\x33\x2e\157\162\x67\x2f\62\x30\60\61\x2f\x58\x4d\x4c\123\x63\150\x65\155\x61\55\151\156\163\164\141\156\143\x65", "\170\163\151\72\164\x6d\x70", "\164\155\x70");
        $g9->removeAttributeNS("\x68\164\x74\160\x3a\57\x2f\x77\x77\x77\56\167\63\x2e\157\162\147\57\62\x30\60\61\57\130\115\x4c\x53\143\150\x65\x6d\141\55\151\x6e\163\x74\141\156\143\145", "\164\x6d\x70");
        $g9->setAttributeNS("\150\164\164\x70\72\x2f\x2f\167\x77\167\x2e\x77\x33\56\x6f\x72\x67\57\x32\x30\x30\x31\57\x58\115\114\x53\143\150\145\x6d\x61", "\x78\x73\72\164\155\160", "\x74\155\x70");
        $g9->removeAttributeNS("\150\x74\x74\160\72\57\x2f\x77\167\167\56\x77\63\x2e\x6f\x72\147\57\x32\x30\x30\61\57\x58\115\x4c\x53\x63\150\145\155\x61", "\164\155\160");
        $g9->setAttribute("\x49\104", $this->id);
        $g9->setAttribute("\x56\145\162\x73\151\157\156", "\62\56\x30");
        $g9->setAttribute("\x49\163\x73\x75\x65\111\x6e\x73\x74\x61\156\164", gmdate("\131\55\x6d\55\144\134\124\x48\x3a\151\72\163\134\132", $this->issueInstant));
        $nQ = Utilities::addString($g9, "\x75\162\156\72\x6f\x61\163\151\x73\72\156\141\x6d\x65\x73\x3a\x74\143\72\x53\101\x4d\x4c\x3a\62\x2e\60\x3a\141\x73\163\x65\x72\164\151\157\156", "\x73\x61\155\x6c\72\x49\163\x73\x75\145\162", $this->issuer);
        $this->addSubject($g9);
        $this->addConditions($g9);
        $this->addAuthnStatement($g9);
        if ($this->requiredEncAttributes == FALSE) {
            goto fZ;
        }
        $this->addEncryptedAttributeStatement($g9);
        goto Y9;
        fZ:
        $this->addAttributeStatement($g9);
        Y9:
        if (!($this->signatureKey !== NULL)) {
            goto aG;
        }
        Utilities::insertSignature($this->signatureKey, $this->certificates, $g9, $nQ->nextSibling);
        aG:
        return $g9;
    }
    private function addSubject(DOMElement $g9)
    {
        if (!($this->nameId === NULL && $this->encryptedNameId === NULL)) {
            goto Ps;
        }
        return;
        Ps:
        $Ly = $g9->ownerDocument->createElementNS("\x75\x72\156\x3a\x6f\x61\163\x69\163\72\156\141\155\x65\163\72\x74\x63\x3a\123\x41\x4d\x4c\72\62\x2e\60\x3a\x61\163\163\x65\x72\164\151\157\x6e", "\163\141\155\x6c\x3a\x53\165\x62\152\145\143\164");
        $g9->appendChild($Ly);
        if ($this->encryptedNameId === NULL) {
            goto NR;
        }
        $W3 = $Ly->ownerDocument->createElementNS("\x75\x72\156\72\x6f\141\x73\x69\x73\72\156\141\x6d\x65\163\x3a\164\x63\x3a\123\101\115\114\x3a\62\56\60\x3a\141\x73\x73\145\x72\x74\151\157\156", "\163\x61\155\154\72" . "\x45\x6e\x63\x72\x79\160\x74\145\144\111\104");
        $Ly->appendChild($W3);
        $W3->appendChild($Ly->ownerDocument->importNode($this->encryptedNameId, TRUE));
        goto Jv;
        NR:
        Utilities::addNameId($Ly, $this->nameId);
        Jv:
        foreach ($this->SubjectConfirmation as $Ng) {
            $Ng->toXML($Ly);
            Re:
        }
        DT:
    }
    private function addConditions(DOMElement $g9)
    {
        $Ze = $g9->ownerDocument;
        $UB = $Ze->createElementNS("\165\x72\x6e\x3a\x6f\141\x73\x69\x73\x3a\156\141\155\x65\x73\x3a\164\143\x3a\123\101\x4d\114\x3a\x32\56\60\72\141\163\163\x65\x72\x74\151\x6f\156", "\163\141\x6d\x6c\72\103\157\156\144\x69\x74\151\x6f\156\163");
        $g9->appendChild($UB);
        if (!($this->notBefore !== NULL)) {
            goto p4;
        }
        $UB->setAttribute("\x4e\x6f\x74\x42\x65\146\x6f\162\145", gmdate("\x59\55\x6d\x2d\144\x5c\124\110\x3a\x69\72\x73\134\132", $this->notBefore));
        p4:
        if (!($this->notOnOrAfter !== NULL)) {
            goto kC;
        }
        $UB->setAttribute("\116\x6f\164\117\156\117\162\101\x66\x74\145\x72", gmdate("\131\55\x6d\55\x64\134\124\x48\x3a\151\72\x73\134\132", $this->notOnOrAfter));
        kC:
        if (!($this->validAudiences !== NULL)) {
            goto ii;
        }
        $kK = $Ze->createElementNS("\165\x72\x6e\x3a\x6f\141\163\x69\x73\x3a\156\x61\155\145\x73\x3a\164\143\72\123\101\115\x4c\72\62\x2e\x30\x3a\x61\163\x73\145\x72\x74\151\157\x6e", "\163\141\155\154\72\101\x75\144\x69\145\x6e\x63\x65\122\145\x73\x74\x72\151\143\x74\x69\157\x6e");
        $UB->appendChild($kK);
        Utilities::addStrings($kK, "\x75\x72\x6e\72\157\x61\163\151\x73\72\x6e\141\155\145\x73\x3a\164\143\x3a\123\101\x4d\x4c\72\62\x2e\x30\72\141\163\163\145\162\x74\151\157\156", "\163\141\x6d\x6c\72\101\x75\144\151\145\x6e\143\x65", FALSE, $this->validAudiences);
        ii:
    }
    private function addAuthnStatement(DOMElement $g9)
    {
        if (!($this->authnInstant === NULL || $this->authnContextClassRef === NULL && $this->authnContextDecl === NULL && $this->authnContextDeclRef === NULL)) {
            goto Eg;
        }
        return;
        Eg:
        $Ze = $g9->ownerDocument;
        $Qr = $Ze->createElementNS("\x75\162\156\72\157\141\163\x69\x73\x3a\x6e\141\x6d\145\x73\72\164\x63\72\123\x41\115\114\x3a\x32\56\x30\72\141\x73\163\145\162\164\151\x6f\x6e", "\163\x61\x6d\154\72\x41\165\164\150\x6e\x53\164\141\164\x65\155\x65\156\164");
        $g9->appendChild($Qr);
        $Qr->setAttribute("\101\165\x74\150\x6e\x49\156\163\164\141\x6e\x74", gmdate("\131\x2d\x6d\55\x64\134\x54\110\72\151\72\x73\134\x5a", $this->authnInstant));
        if (!($this->sessionNotOnOrAfter !== NULL)) {
            goto DR;
        }
        $Qr->setAttribute("\x53\x65\x73\163\151\x6f\156\116\x6f\164\x4f\156\x4f\162\x41\x66\164\x65\162", gmdate("\131\x2d\x6d\x2d\x64\x5c\x54\x48\x3a\151\x3a\x73\134\132", $this->sessionNotOnOrAfter));
        DR:
        if (!($this->sessionIndex !== NULL)) {
            goto Kx;
        }
        $Qr->setAttribute("\123\145\163\163\151\157\156\111\x6e\144\145\x78", $this->sessionIndex);
        Kx:
        $WY = $Ze->createElementNS("\165\162\x6e\72\157\x61\163\151\x73\x3a\156\141\155\x65\163\72\164\x63\x3a\x53\x41\115\114\x3a\x32\x2e\60\x3a\141\x73\163\x65\162\x74\151\x6f\x6e", "\163\141\155\x6c\72\x41\x75\x74\150\156\103\157\x6e\164\145\x78\164");
        $Qr->appendChild($WY);
        if (empty($this->authnContextClassRef)) {
            goto Ah;
        }
        Utilities::addString($WY, "\165\x72\156\x3a\x6f\141\x73\151\163\72\156\x61\155\145\x73\72\x74\143\x3a\x53\x41\115\x4c\72\x32\56\60\x3a\141\163\163\145\162\164\x69\157\x6e", "\163\141\x6d\x6c\72\x41\x75\x74\x68\x6e\103\157\x6e\164\145\x78\164\103\x6c\141\163\x73\x52\145\x66", $this->authnContextClassRef);
        Ah:
        if (empty($this->authnContextDecl)) {
            goto qt;
        }
        $this->authnContextDecl->toXML($WY);
        qt:
        if (empty($this->authnContextDeclRef)) {
            goto Vd;
        }
        Utilities::addString($WY, "\165\x72\156\72\157\x61\x73\151\163\72\156\141\x6d\x65\163\x3a\164\143\72\x53\x41\x4d\114\x3a\62\x2e\x30\x3a\141\163\x73\145\162\x74\x69\157\x6e", "\x73\141\155\154\x3a\x41\x75\x74\150\x6e\103\157\x6e\x74\145\170\164\x44\145\143\x6c\x52\x65\x66", $this->authnContextDeclRef);
        Vd:
        Utilities::addStrings($WY, "\165\x72\x6e\x3a\x6f\141\163\151\x73\x3a\156\x61\155\145\x73\x3a\x74\143\72\x53\101\x4d\x4c\x3a\62\56\x30\x3a\x61\163\163\145\x72\164\x69\157\156", "\x73\x61\x6d\154\72\x41\165\164\150\145\156\164\151\x63\141\164\151\x6e\147\101\x75\164\x68\157\162\x69\164\x79", FALSE, $this->AuthenticatingAuthority);
    }
    private function addAttributeStatement(DOMElement $g9)
    {
        if (!empty($this->attributes)) {
            goto tS;
        }
        return;
        tS:
        $Ze = $g9->ownerDocument;
        $Wp = $Ze->createElementNS("\165\x72\156\72\x6f\x61\x73\x69\x73\72\x6e\141\155\145\x73\72\164\143\72\x53\101\115\x4c\x3a\62\x2e\x30\72\141\x73\x73\x65\162\x74\x69\157\156", "\x73\x61\x6d\x6c\x3a\101\164\x74\162\151\x62\x75\x74\x65\123\164\141\x74\145\x6d\x65\x6e\164");
        $g9->appendChild($Wp);
        foreach ($this->attributes as $HC => $Og) {
            $OM = $Ze->createElementNS("\x75\x72\156\72\x6f\141\163\x69\163\x3a\x6e\x61\155\145\x73\x3a\x74\143\72\123\x41\x4d\x4c\72\62\56\60\72\141\163\163\145\x72\x74\151\x6f\156", "\x73\x61\x6d\x6c\72\101\164\x74\x72\x69\142\165\164\145");
            $Wp->appendChild($OM);
            $OM->setAttribute("\x4e\x61\155\x65", $HC);
            if (!($this->nameFormat !== "\165\x72\x6e\72\157\x61\x73\151\x73\72\156\x61\x6d\145\x73\72\x74\143\72\x53\x41\115\x4c\x3a\x32\56\x30\x3a\x61\164\x74\x72\156\141\155\145\x2d\x66\x6f\x72\x6d\x61\x74\72\165\156\163\160\145\143\x69\x66\151\x65\144")) {
                goto Uj;
            }
            $OM->setAttribute("\x4e\141\x6d\145\106\157\162\x6d\141\x74", $this->nameFormat);
            Uj:
            foreach ($Og as $h4) {
                if (is_string($h4)) {
                    goto e6;
                }
                if (is_int($h4)) {
                    goto CZ;
                }
                $xf = NULL;
                goto ZQ;
                e6:
                $xf = "\170\x73\72\163\x74\162\x69\x6e\147";
                goto ZQ;
                CZ:
                $xf = "\170\x73\x3a\x69\x6e\164\145\147\x65\x72";
                ZQ:
                $FC = $Ze->createElementNS("\x75\x72\156\x3a\x6f\141\163\151\x73\72\156\x61\x6d\x65\x73\72\164\x63\x3a\123\101\115\114\72\62\56\60\72\141\x73\x73\x65\x72\164\x69\157\156", "\163\141\155\154\72\x41\164\x74\x72\x69\142\165\x74\145\126\141\x6c\165\x65");
                $OM->appendChild($FC);
                if (!($xf !== NULL)) {
                    goto Cg;
                }
                $FC->setAttributeNS("\150\164\x74\x70\72\x2f\x2f\x77\x77\x77\x2e\167\63\56\157\162\x67\x2f\62\60\60\x31\x2f\130\115\x4c\x53\x63\150\x65\x6d\x61\x2d\151\156\163\x74\141\156\x63\145", "\x78\163\x69\x3a\164\x79\160\145", $xf);
                Cg:
                if (!is_null($h4)) {
                    goto o8;
                }
                $FC->setAttributeNS("\150\x74\164\x70\72\57\x2f\167\167\x77\x2e\x77\63\56\157\162\x67\57\62\x30\x30\61\x2f\130\115\114\123\143\x68\145\x6d\x61\55\x69\x6e\x73\164\x61\156\x63\x65", "\x78\x73\151\x3a\x6e\151\154", "\x74\162\x75\145");
                o8:
                if ($h4 instanceof DOMNodeList) {
                    goto jG;
                }
                $FC->appendChild($Ze->createTextNode($h4));
                goto Rd;
                jG:
                $FA = 0;
                aw:
                if (!($FA < $h4->length)) {
                    goto yN;
                }
                $bL = $Ze->importNode($h4->item($FA), TRUE);
                $FC->appendChild($bL);
                N6:
                $FA++;
                goto aw;
                yN:
                Rd:
                wr:
            }
            dV:
            gN:
        }
        e7:
    }
    private function addEncryptedAttributeStatement(DOMElement $g9)
    {
        if (!($this->requiredEncAttributes == FALSE)) {
            goto D3;
        }
        return;
        D3:
        $Ze = $g9->ownerDocument;
        $Wp = $Ze->createElementNS("\x75\x72\156\x3a\157\x61\x73\x69\x73\72\156\x61\x6d\145\163\72\164\143\72\123\x41\x4d\x4c\x3a\62\x2e\60\x3a\141\x73\163\145\162\164\151\157\x6e", "\x73\x61\x6d\x6c\72\101\x74\164\162\x69\142\165\164\x65\123\164\141\164\x65\x6d\145\x6e\x74");
        $g9->appendChild($Wp);
        foreach ($this->attributes as $HC => $Og) {
            $db = new DOMDocument();
            $OM = $db->createElementNS("\165\162\x6e\72\157\x61\x73\x69\163\72\x6e\141\155\145\x73\72\164\x63\72\123\101\115\x4c\72\62\x2e\60\72\x61\x73\x73\145\162\x74\x69\x6f\156", "\x73\x61\155\x6c\x3a\101\x74\x74\162\151\x62\165\x74\145");
            $OM->setAttribute("\x4e\141\155\x65", $HC);
            $db->appendChild($OM);
            if (!($this->nameFormat !== "\165\162\x6e\72\x6f\x61\x73\x69\x73\x3a\x6e\141\155\x65\163\72\164\x63\72\123\101\115\x4c\72\62\x2e\x30\72\141\x74\164\162\x6e\x61\155\x65\x2d\x66\x6f\162\155\141\164\x3a\x75\156\x73\x70\x65\143\151\x66\x69\x65\x64")) {
                goto nI;
            }
            $OM->setAttribute("\116\x61\155\x65\x46\x6f\x72\x6d\x61\x74", $this->nameFormat);
            nI:
            foreach ($Og as $h4) {
                if (is_string($h4)) {
                    goto b8;
                }
                if (is_int($h4)) {
                    goto jd;
                }
                $xf = NULL;
                goto Vr;
                b8:
                $xf = "\x78\163\72\163\x74\x72\151\x6e\x67";
                goto Vr;
                jd:
                $xf = "\170\163\72\151\156\x74\x65\x67\145\x72";
                Vr:
                $FC = $db->createElementNS("\x75\162\156\x3a\x6f\x61\x73\x69\x73\72\156\x61\155\145\x73\x3a\x74\143\x3a\x53\101\x4d\x4c\x3a\x32\x2e\x30\72\141\163\x73\145\162\x74\x69\x6f\x6e", "\x73\141\155\154\x3a\101\x74\164\x72\x69\142\x75\164\145\x56\x61\154\x75\145");
                $OM->appendChild($FC);
                if (!($xf !== NULL)) {
                    goto Gk;
                }
                $FC->setAttributeNS("\x68\164\x74\x70\x3a\x2f\x2f\167\167\x77\x2e\x77\63\56\x6f\162\147\x2f\62\60\x30\x31\x2f\x58\115\114\x53\x63\150\145\x6d\141\55\151\156\163\164\x61\156\x63\x65", "\170\163\x69\72\x74\x79\x70\x65", $xf);
                Gk:
                if ($h4 instanceof DOMNodeList) {
                    goto MX;
                }
                $FC->appendChild($db->createTextNode($h4));
                goto J5;
                MX:
                $FA = 0;
                WN:
                if (!($FA < $h4->length)) {
                    goto YC;
                }
                $bL = $db->importNode($h4->item($FA), TRUE);
                $FC->appendChild($bL);
                x0:
                $FA++;
                goto WN;
                YC:
                J5:
                vz:
            }
            L5:
            $P1 = new XMLSecEnc();
            $P1->setNode($db->documentElement);
            $P1->type = "\x68\164\x74\x70\x3a\x2f\57\x77\167\x77\x2e\x77\63\x2e\157\162\x67\x2f\62\x30\x30\x31\57\60\64\57\170\155\x6c\x65\156\143\43\x45\154\x65\155\x65\156\164";
            $Yh = new XMLSecurityKey(XMLSecurityKey::AES256_CBC);
            $Yh->generateSessionKey();
            $P1->encryptKey($this->encryptionKey, $Yh);
            $Oy = $P1->encryptNode($Yh);
            $Ck = $Ze->createElementNS("\x75\162\x6e\x3a\157\x61\163\x69\x73\72\x6e\141\155\x65\x73\x3a\164\x63\72\123\101\x4d\x4c\x3a\x32\x2e\x30\72\141\x73\x73\145\162\x74\151\x6f\x6e", "\163\x61\155\154\72\105\156\x63\162\x79\x70\164\145\144\101\164\x74\162\x69\142\x75\x74\145");
            $Wp->appendChild($Ck);
            $L4 = $Ze->importNode($Oy, TRUE);
            $Ck->appendChild($L4);
            YQ:
        }
        pM:
    }
}
