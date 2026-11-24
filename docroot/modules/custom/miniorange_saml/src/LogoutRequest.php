<?php


namespace Drupal\miniorange_saml;

use DOMElement;
use DOMDocument;
class LogoutRequest
{
    private $tagName;
    private $id;
    private $issuer;
    private $destination;
    private $issueInstant;
    private $certificates;
    private $validators;
    private $notOnOrAfter;
    private $encryptedNameId;
    private $nameId;
    private $sessionIndexes;
    public function __construct(DOMElement $Ne = NULL)
    {
        $this->tagName = "\114\x6f\x67\x6f\x75\164\x52\x65\161\165\x65\x73\164";
        $this->id = Utilities::generateID();
        $this->issueInstant = time();
        $this->certificates = array();
        $this->validators = array();
        if (!($Ne === NULL)) {
            goto jp;
        }
        return;
        jp:
        if ($Ne->hasAttribute("\111\x44")) {
            goto M_;
        }
        throw new Exception("\x4d\151\x73\163\151\x6e\x67\x20\111\x44\x20\x61\x74\164\x72\151\x62\165\164\x65\40\x6f\x6e\40\123\x41\115\114\40\x6d\145\163\163\x61\147\x65\56");
        M_:
        $this->id = $Ne->getAttribute("\111\104");
        if (!($Ne->getAttribute("\126\x65\x72\x73\151\x6f\156") !== "\62\56\60")) {
            goto Ko;
        }
        throw new Exception("\x55\156\x73\165\160\x70\157\162\x74\145\144\x20\x76\x65\x72\x73\x69\x6f\156\72\x20" . $Ne->getAttribute("\126\145\x72\x73\x69\x6f\156"));
        Ko:
        $this->issueInstant = Utilities::xsDateTimeToTimestamp($Ne->getAttribute("\111\163\163\x75\x65\x49\x6e\163\164\x61\156\164"));
        if (!$Ne->hasAttribute("\x44\x65\x73\164\x69\x6e\x61\x74\x69\157\156")) {
            goto F_;
        }
        $this->destination = $Ne->getAttribute("\104\x65\163\164\x69\156\x61\164\x69\157\156");
        F_:
        $nQ = Utilities::xpQuery($Ne, "\56\x2f\x73\x61\155\154\x5f\x61\163\163\145\162\164\x69\157\x6e\x3a\111\163\x73\x75\x65\x72");
        if (empty($nQ)) {
            goto J2;
        }
        $this->issuer = trim($nQ[0]->textContent);
        J2:
        try {
            $yd = Utilities::validateElement($Ne);
            if (!($yd !== FALSE)) {
                goto Th;
            }
            $this->certificates = $yd["\103\x65\x72\164\x69\x66\151\x63\x61\164\145\163"];
            $this->validators[] = array("\x46\165\156\143\164\x69\x6f\x6e" => array("\125\164\x69\154\x69\x74\151\145\x73", "\166\x61\x6c\x69\x64\x61\x74\x65\x53\151\x67\x6e\141\164\x75\162\x65"), "\104\141\x74\141" => $yd);
            Th:
        } catch (\Exception $uv) {
        }
        $this->sessionIndexes = array();
        if (!$Ne->hasAttribute("\116\x6f\x74\x4f\x6e\x4f\x72\x41\x66\x74\x65\x72")) {
            goto fB;
        }
        $this->notOnOrAfter = Utilities::xsDateTimeToTimestamp($Ne->getAttribute("\x4e\x6f\x74\117\156\x4f\x72\x41\146\x74\145\162"));
        fB:
        $pF = Utilities::xpQuery($Ne, "\x2e\x2f\163\141\x6d\154\137\141\x73\163\145\162\x74\151\x6f\x6e\72\x4e\141\x6d\x65\111\x44\40\x7c\40\56\x2f\163\141\x6d\154\137\x61\163\x73\x65\x72\x74\x69\x6f\156\x3a\x45\x6e\x63\x72\x79\160\x74\x65\x64\111\x44\x2f\x78\x65\x6e\143\x3a\x45\x6e\x63\162\171\160\x74\x65\x64\x44\141\x74\x61");
        if (empty($pF)) {
            goto tY;
        }
        if (count($pF) > 1) {
            goto Lr;
        }
        goto Pc;
        tY:
        throw new Exception("\115\151\163\163\x69\156\x67\40\x3c\x73\x61\x6d\154\x3a\116\141\x6d\x65\111\104\76\x20\x6f\162\x20\x3c\x73\x61\155\154\x3a\x45\x6e\x63\x72\x79\160\164\145\x64\x49\104\x3e\40\151\x6e\x20\x3c\163\x61\155\154\160\72\x4c\x6f\x67\x6f\165\x74\x52\x65\161\165\x65\x73\x74\76\x2e");
        goto Pc;
        Lr:
        throw new Exception("\x4d\x6f\x72\145\x20\164\x68\x61\156\x20\x6f\156\145\x20\74\163\141\x6d\x6c\x3a\x4e\x61\155\x65\111\x44\x3e\x20\x6f\x72\x20\x3c\x73\141\x6d\154\72\105\156\143\162\171\x70\x74\145\x64\104\76\40\151\x6e\40\74\163\x61\x6d\154\160\x3a\114\x6f\147\157\165\164\x52\145\161\165\145\x73\x74\x3e\x2e");
        Pc:
        $pF = $pF[0];
        if ($pF->localName === "\105\156\143\x72\171\160\164\145\x64\104\141\x74\141") {
            goto sV;
        }
        $this->nameId = Utilities::parseNameId($pF);
        goto hF;
        sV:
        $this->encryptedNameId = $pF;
        hF:
        $r7 = Utilities::xpQuery($Ne, "\x2e\57\163\x61\x6d\x6c\137\x70\x72\x6f\x74\x6f\143\157\x6c\72\x53\x65\x73\163\x69\157\156\111\156\144\145\170");
        foreach ($r7 as $A1) {
            $this->sessionIndexes[] = trim($A1->textContent);
            eP:
        }
        VQ:
    }
    public function getNotOnOrAfter()
    {
        return $this->notOnOrAfter;
    }
    public function setNotOnOrAfter($B3)
    {
        assert("\151\x73\x5f\x69\x6e\x74\50\44\156\157\164\117\x6e\x4f\162\x41\x66\x74\145\162\x29\x20\174\174\40\x69\163\x5f\x6e\x75\x6c\x6c\50\x24\x6e\157\x74\117\156\x4f\x72\x41\x66\164\x65\162\51");
        $this->notOnOrAfter = $B3;
    }
    public function isNameIdEncrypted()
    {
        if (!($this->encryptedNameId !== NULL)) {
            goto KM;
        }
        return TRUE;
        KM:
        return FALSE;
    }
    public function encryptNameId(XMLSecurityKey $Bl)
    {
        $nU = new DOMDocument();
        $g9 = $nU->createElement("\162\x6f\x6f\x74");
        $nU->appendChild($g9);
        SAML2_Utils::addNameId($g9, $this->nameId);
        $pF = $g9->firstChild;
        SAML2_Utils::getContainer()->debugMessage($pF, "\145\x6e\x63\x72\171\160\x74");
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
            goto kO;
        }
        return;
        kO:
        $pF = SAML2_Utils::decryptElement($this->encryptedNameId, $Bl, $ls);
        SAML2_Utils::getContainer()->debugMessage($pF, "\144\145\143\162\171\x70\x74");
        $this->nameId = SAML2_Utils::parseNameId($pF);
        $this->encryptedNameId = NULL;
    }
    public function getNameId()
    {
        if (!($this->encryptedNameId !== NULL)) {
            goto pJ;
        }
        throw new Exception("\101\164\x74\145\155\160\x74\x65\144\x20\x74\157\x20\162\145\164\x72\x69\x65\166\145\x20\145\x6e\143\x72\x79\160\x74\x65\144\x20\116\141\x6d\145\x49\x44\x20\x77\x69\x74\150\157\165\x74\x20\144\x65\143\x72\x79\160\x74\151\156\147\x20\x69\164\40\x66\x69\162\x73\x74\x2e");
        pJ:
        return $this->nameId;
    }
    public function setNameId($pF)
    {
        assert("\151\x73\137\141\x72\x72\141\x79\50\44\156\141\x6d\145\x49\x64\x29");
        $this->nameId = $pF;
    }
    public function getSessionIndexes()
    {
        return $this->sessionIndexes;
    }
    public function setSessionIndexes(array $r7)
    {
        $this->sessionIndexes = $r7;
    }
    public function getSessionIndex()
    {
        if (!empty($this->sessionIndexes)) {
            goto n2;
        }
        return NULL;
        n2:
        return $this->sessionIndexes[0];
    }
    public function setSessionIndex($A1)
    {
        assert("\x69\163\137\163\x74\162\x69\x6e\x67\x28\x24\x73\x65\x73\163\x69\x6f\x6e\x49\156\144\145\170\51\x20\174\x7c\40\x69\163\x5f\x6e\x75\154\154\50\x24\x73\x65\x73\163\x69\x6f\156\x49\x6e\144\145\x78\51");
        if (is_null($A1)) {
            goto F8;
        }
        $this->sessionIndexes = array($A1);
        goto El;
        F8:
        $this->sessionIndexes = array();
        El:
    }
    public function getId()
    {
        return $this->id;
    }
    public function setId($cS)
    {
        assert("\x69\163\137\163\164\162\151\x6e\x67\50\x24\x69\144\x29");
        $this->id = $cS;
    }
    public function getIssueInstant()
    {
        return $this->issueInstant;
    }
    public function setIssueInstant($uR)
    {
        assert("\151\x73\137\x69\156\164\50\44\151\x73\163\165\x65\x49\156\163\164\x61\x6e\164\51");
        $this->issueInstant = $uR;
    }
    public function getDestination()
    {
        return $this->destination;
    }
    public function setDestination($kN)
    {
        assert("\x69\x73\137\x73\164\x72\151\x6e\x67\x28\x24\x64\x65\163\x74\151\x6e\x61\x74\x69\x6f\x6e\51\40\x7c\174\x20\151\163\137\156\x75\154\154\50\44\144\145\163\x74\x69\156\141\164\x69\157\156\51");
        $this->destination = $kN;
    }
    public function getIssuer()
    {
        return $this->issuer;
    }
    public function setIssuer($nQ)
    {
        assert("\x69\x73\x5f\163\164\162\x69\156\x67\50\x24\151\163\x73\165\x65\x72\x29\x20\174\x7c\x20\x69\163\137\x6e\165\154\154\x28\x24\x69\163\163\165\x65\x72\51");
        $this->issuer = $nQ;
    }
}
