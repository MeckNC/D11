<?php


namespace Drupal\miniorange_saml;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Exception;
class XMLSecEnc
{
    const template = "\x3c\170\x65\x6e\x63\72\105\156\143\x72\171\160\164\145\x64\104\141\164\141\x20\x78\155\x6c\x6e\x73\72\x78\145\x6e\143\75\x27\150\164\x74\160\72\57\x2f\167\167\167\56\167\63\56\x6f\162\x67\57\62\x30\60\x31\57\x30\64\x2f\170\155\154\145\x6e\143\x23\x27\76\xd\12\x20\x20\x20\74\170\x65\x6e\143\x3a\x43\151\x70\x68\x65\x72\x44\x61\x74\x61\76\xd\12\40\40\x20\x20\40\40\x3c\x78\x65\156\143\72\103\x69\160\150\x65\x72\126\141\x6c\165\145\76\x3c\57\170\145\156\x63\72\x43\x69\160\x68\x65\x72\x56\141\154\x75\x65\x3e\15\xa\x20\40\40\x3c\x2f\x78\145\156\143\72\103\151\x70\x68\x65\x72\104\x61\x74\x61\x3e\15\xa\x3c\x2f\x78\145\x6e\143\72\x45\x6e\143\162\171\160\164\145\x64\104\141\164\141\x3e";
    const Element = "\150\164\164\x70\x3a\57\57\x77\167\167\56\167\x33\56\157\x72\147\57\62\60\x30\61\x2f\60\64\57\170\x6d\x6c\x65\x6e\143\43\105\x6c\145\155\145\x6e\x74";
    const Content = "\x68\x74\164\160\x3a\x2f\x2f\x77\x77\167\56\x77\63\x2e\157\162\147\x2f\62\x30\x30\61\x2f\60\64\57\x78\155\154\145\x6e\x63\43\103\157\156\x74\x65\156\x74";
    const URI = 3;
    const XMLENCNS = "\x68\164\x74\x70\x3a\57\x2f\x77\167\167\56\167\x33\x2e\x6f\162\x67\57\62\x30\60\x31\57\x30\x34\57\170\x6d\x6c\145\x6e\x63\43";
    private $encdoc = null;
    private $rawNode = null;
    public $type = null;
    public $encKey = null;
    private $references = array();
    public function __construct()
    {
        $this->_resetTemplate();
    }
    private function _resetTemplate()
    {
        $this->encdoc = new DOMDocument();
        $this->encdoc->loadXML(self::template);
    }
    public function addReference($HC, $bL, $xf)
    {
        if ($bL instanceof DOMNode) {
            goto lg;
        }
        throw new Exception("\44\156\157\144\145\x20\151\x73\40\x6e\157\x74\40\x6f\x66\40\164\171\160\145\x20\104\117\115\116\157\x64\145");
        lg:
        $Xp = $this->encdoc;
        $this->_resetTemplate();
        $D5 = $this->encdoc;
        $this->encdoc = $Xp;
        $pr = XMLSecurityDSig::generateGUID();
        $MZ = $D5->documentElement;
        $MZ->setAttribute("\x49\144", $pr);
        $this->references[$HC] = array("\x6e\157\x64\x65" => $bL, "\164\171\160\x65" => $xf, "\x65\x6e\143\x6e\157\x64\145" => $D5, "\x72\145\x66\x75\162\151" => $pr);
    }
    public function setNode($bL)
    {
        $this->rawNode = $bL;
    }
    public function encryptNode($Zg, $on = true)
    {
        $dD = '';
        if (!empty($this->rawNode)) {
            goto J6;
        }
        throw new Exception("\116\x6f\x64\x65\x20\164\157\40\x65\x6e\143\x72\x79\x70\164\x20\x68\141\x73\x20\x6e\157\164\40\142\x65\145\x6e\40\x73\x65\x74");
        J6:
        if ($Zg instanceof XMLSecurityKey) {
            goto CB;
        }
        throw new Exception("\x49\156\166\141\154\151\x64\40\113\x65\x79");
        CB:
        $nU = $this->rawNode->ownerDocument;
        $ih = new DOMXPath($this->encdoc);
        $lt = $ih->query("\57\x78\x65\x6e\x63\72\105\156\x63\x72\x79\x70\164\145\144\104\x61\x74\141\x2f\170\145\156\x63\x3a\103\151\x70\x68\145\x72\104\x61\x74\x61\x2f\170\x65\x6e\143\x3a\x43\x69\160\x68\x65\162\x56\x61\154\165\145");
        $vL = $lt->item(0);
        if (!($vL == null)) {
            goto Q7;
        }
        throw new Exception("\105\x72\162\157\162\40\x6c\157\143\141\164\151\x6e\147\x20\103\151\x70\150\145\x72\126\x61\154\x75\145\x20\145\154\x65\x6d\145\x6e\x74\x20\x77\x69\x74\150\x69\x6e\40\164\145\x6d\160\x6c\x61\x74\x65");
        Q7:
        switch ($this->type) {
            case self::Element:
                $dD = $nU->saveXML($this->rawNode);
                $this->encdoc->documentElement->setAttribute("\x54\171\x70\x65", self::Element);
                goto zi;
            case self::Content:
                $gD = $this->rawNode->childNodes;
                foreach ($gD as $GJ) {
                    $dD .= $nU->saveXML($GJ);
                    s7:
                }
                D4:
                $this->encdoc->documentElement->setAttribute("\x54\x79\x70\x65", self::Content);
                goto zi;
            default:
                throw new Exception("\x54\171\160\x65\x20\x69\x73\x20\x63\165\x72\162\145\156\164\x6c\171\40\x6e\x6f\164\40\x73\x75\160\160\157\x72\x74\145\x64");
        }
        Gy:
        zi:
        $K_ = $this->encdoc->documentElement->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\170\x65\156\143\72\105\156\143\162\x79\160\x74\151\x6f\156\115\145\x74\150\157\x64"));
        $K_->setAttribute("\x41\154\x67\x6f\x72\x69\x74\x68\x6d", $Zg->getAlgorithm());
        $vL->parentNode->parentNode->insertBefore($K_, $vL->parentNode->parentNode->firstChild);
        $Y_ = base64_encode($Zg->encryptData($dD));
        $h4 = $this->encdoc->createTextNode($Y_);
        $vL->appendChild($h4);
        if ($on) {
            goto yi;
        }
        return $this->encdoc->documentElement;
        goto Y_;
        yi:
        switch ($this->type) {
            case self::Element:
                if (!($this->rawNode->nodeType == XML_DOCUMENT_NODE)) {
                    goto ma;
                }
                return $this->encdoc;
                ma:
                $RG = $this->rawNode->ownerDocument->importNode($this->encdoc->documentElement, true);
                $this->rawNode->parentNode->replaceChild($RG, $this->rawNode);
                return $RG;
            case self::Content:
                $RG = $this->rawNode->ownerDocument->importNode($this->encdoc->documentElement, true);
                sU:
                if (!$this->rawNode->firstChild) {
                    goto Gc;
                }
                $this->rawNode->removeChild($this->rawNode->firstChild);
                goto sU;
                Gc:
                $this->rawNode->appendChild($RG);
                return $RG;
        }
        p9:
        n8:
        Y_:
    }
    public function encryptReferences($Zg)
    {
        $Aj = $this->rawNode;
        $lT = $this->type;
        foreach ($this->references as $HC => $PZ) {
            $this->encdoc = $PZ["\x65\156\x63\x6e\x6f\x64\145"];
            $this->rawNode = $PZ["\x6e\x6f\x64\x65"];
            $this->type = $PZ["\x74\171\160\145"];
            try {
                $y5 = $this->encryptNode($Zg);
                $this->references[$HC]["\145\x6e\143\x6e\x6f\144\x65"] = $y5;
            } catch (Exception $uv) {
                $this->rawNode = $Aj;
                $this->type = $lT;
                throw $uv;
            }
            pF:
        }
        yZ:
        $this->rawNode = $Aj;
        $this->type = $lT;
    }
    public function getCipherValue()
    {
        if (!empty($this->rawNode)) {
            goto db;
        }
        throw new Exception("\116\x6f\x64\145\x20\164\157\40\x64\145\143\162\x79\160\x74\x20\150\x61\163\40\x6e\x6f\164\x20\x62\145\145\156\x20\x73\145\x74");
        db:
        $nU = $this->rawNode->ownerDocument;
        $ih = new DOMXPath($nU);
        $ih->registerNamespace("\170\155\x6c\x65\156\x63\162", self::XMLENCNS);
        $AY = "\x2e\57\170\155\154\x65\156\x63\x72\72\103\x69\x70\150\145\162\104\x61\164\141\x2f\x78\155\154\x65\x6e\143\x72\x3a\x43\151\160\150\145\162\x56\141\154\x75\145";
        $ey = $ih->query($AY, $this->rawNode);
        $bL = $ey->item(0);
        if ($bL) {
            goto r8;
        }
        return null;
        r8:
        return base64_decode($bL->nodeValue);
    }
    public function decryptNode($Zg, $on = true)
    {
        if ($Zg instanceof XMLSecurityKey) {
            goto uA;
        }
        throw new Exception("\111\x6e\x76\141\x6c\151\x64\40\x4b\x65\171");
        uA:
        $gK = $this->getCipherValue();
        if ($gK) {
            goto bN;
        }
        throw new Exception("\x43\x61\x6e\x6e\157\164\x20\154\157\143\141\164\145\x20\x65\156\143\162\x79\x70\x74\x65\x64\x20\144\x61\x74\141");
        goto uv;
        bN:
        $Xc = $Zg->decryptData($gK);
        if ($on) {
            goto Ic;
        }
        return $Xc;
        goto zF;
        Ic:
        switch ($this->type) {
            case self::Element:
                $Wd = new DOMDocument();
                $Wd->loadXML($Xc);
                if (!($this->rawNode->nodeType == XML_DOCUMENT_NODE)) {
                    goto XC;
                }
                return $Wd;
                XC:
                $RG = $this->rawNode->ownerDocument->importNode($Wd->documentElement, true);
                $this->rawNode->parentNode->replaceChild($RG, $this->rawNode);
                return $RG;
            case self::Content:
                if ($this->rawNode->nodeType == XML_DOCUMENT_NODE) {
                    goto X7;
                }
                $nU = $this->rawNode->ownerDocument;
                goto RA;
                X7:
                $nU = $this->rawNode;
                RA:
                $g8 = $nU->createDocumentFragment();
                $g8->appendXML($Xc);
                $zG = $this->rawNode->parentNode;
                $zG->replaceChild($g8, $this->rawNode);
                return $zG;
            default:
                return $Xc;
        }
        GE:
        Ew:
        zF:
        uv:
    }
    public function encryptKey($oa, $xy, $YQ = true)
    {
        if (!(!$oa instanceof XMLSecurityKey || !$xy instanceof XMLSecurityKey)) {
            goto sC;
        }
        throw new Exception("\111\x6e\166\x61\x6c\x69\x64\x20\x4b\145\x79");
        sC:
        $L6 = base64_encode($oa->encryptData($xy->key));
        $g9 = $this->encdoc->documentElement;
        $oA = $this->encdoc->createElementNS(self::XMLENCNS, "\170\145\156\143\x3a\105\x6e\143\162\x79\160\x74\145\144\113\x65\171");
        if ($YQ) {
            goto DE;
        }
        $this->encKey = $oA;
        goto RL;
        DE:
        $cQ = $g9->insertBefore($this->encdoc->createElementNS("\150\164\164\x70\72\57\57\x77\x77\167\56\x77\63\56\x6f\162\x67\57\x32\60\x30\60\57\x30\x39\57\x78\155\x6c\x64\x73\x69\x67\43", "\x64\x73\x69\147\72\113\x65\171\111\x6e\146\157"), $g9->firstChild);
        $cQ->appendChild($oA);
        RL:
        $K_ = $oA->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\170\x65\156\x63\x3a\x45\156\143\x72\171\x70\164\151\157\x6e\115\x65\x74\150\157\x64"));
        $K_->setAttribute("\x41\154\147\157\x72\x69\164\150\x6d", $oa->getAlgorithm());
        if (empty($oa->name)) {
            goto gx;
        }
        $cQ = $oA->appendChild($this->encdoc->createElementNS("\x68\x74\164\160\72\x2f\57\167\x77\167\56\167\63\56\x6f\162\147\x2f\x32\60\60\x30\57\x30\x39\57\x78\155\x6c\x64\163\151\x67\x23", "\x64\x73\x69\x67\x3a\x4b\x65\171\x49\156\x66\157"));
        $cQ->appendChild($this->encdoc->createElementNS("\150\164\x74\160\72\x2f\x2f\167\x77\x77\x2e\167\x33\56\x6f\162\x67\57\62\x30\x30\x30\x2f\x30\71\57\170\x6d\x6c\x64\x73\151\147\x23", "\x64\163\151\147\x3a\113\x65\x79\x4e\141\x6d\145", $oa->name));
        gx:
        $IQ = $oA->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\x78\145\156\x63\x3a\x43\x69\x70\x68\x65\x72\104\x61\164\141"));
        $IQ->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\170\145\156\x63\72\103\151\x70\x68\x65\162\x56\141\x6c\165\x65", $L6));
        if (!(is_array($this->references) && count($this->references) > 0)) {
            goto MD;
        }
        $DZ = $oA->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\170\x65\x6e\143\x3a\122\145\x66\145\162\145\156\143\145\x4c\151\x73\164"));
        foreach ($this->references as $HC => $PZ) {
            $pr = $PZ["\x72\145\x66\x75\x72\151"];
            $X8 = $DZ->appendChild($this->encdoc->createElementNS(self::XMLENCNS, "\x78\x65\x6e\143\72\x44\141\x74\141\122\145\146\x65\162\x65\x6e\x63\145"));
            $X8->setAttribute("\x55\122\111", "\43" . $pr);
            oD:
        }
        W3:
        MD:
        return;
    }
    public function decryptKey($oA)
    {
        if ($oA->isEncrypted) {
            goto qv;
        }
        throw new Exception("\113\x65\171\40\151\x73\40\156\157\x74\x20\105\x6e\x63\162\171\x70\x74\145\144");
        qv:
        if (!empty($oA->key)) {
            goto L3;
        }
        throw new Exception("\113\145\171\x20\x69\163\x20\x6d\151\163\x73\x69\156\x67\x20\x64\141\x74\141\x20\x74\157\x20\160\x65\x72\146\x6f\x72\155\x20\164\150\x65\40\x64\145\143\162\171\x70\x74\x69\x6f\156");
        L3:
        return $this->decryptNode($oA, false);
    }
    public function locateEncryptedData($MZ)
    {
        if ($MZ instanceof DOMDocument) {
            goto hl;
        }
        $nU = $MZ->ownerDocument;
        goto pU;
        hl:
        $nU = $MZ;
        pU:
        if (!$nU) {
            goto ml;
        }
        $fl = new DOMXPath($nU);
        $AY = "\57\x2f\52\133\x6c\x6f\143\141\154\55\x6e\x61\155\145\x28\x29\75\47\x45\156\x63\162\x79\x70\164\x65\144\104\141\164\141\x27\40\141\x6e\x64\x20\156\141\155\145\163\x70\141\143\x65\55\165\x72\151\x28\x29\75\x27" . self::XMLENCNS . "\x27\x5d";
        $ey = $fl->query($AY);
        return $ey->item(0);
        ml:
        return null;
    }
    public function locateKey($bL = null)
    {
        if (!empty($bL)) {
            goto Kb;
        }
        $bL = $this->rawNode;
        Kb:
        if ($bL instanceof DOMNode) {
            goto WD;
        }
        return null;
        WD:
        if (!($nU = $bL->ownerDocument)) {
            goto rC;
        }
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\170\155\x6c\163\145\x63\145\156\143", self::XMLENCNS);
        $AY = "\56\x2f\x2f\x78\155\x6c\x73\145\143\145\156\x63\72\105\156\x63\162\171\x70\164\151\157\156\115\x65\164\x68\x6f\x64";
        $ey = $fl->query($AY, $bL);
        if (!($dn = $ey->item(0))) {
            goto SI;
        }
        $LQ = $dn->getAttribute("\101\x6c\x67\157\x72\151\164\x68\x6d");
        try {
            $Zg = new XMLSecurityKey($LQ, array("\164\171\x70\145" => "\x70\162\151\166\x61\x74\145"));
        } catch (Exception $uv) {
            return null;
        }
        return $Zg;
        SI:
        rC:
        return null;
    }
    public static function staticLocateKeyInfo($CF = null, $bL = null)
    {
        if (!(empty($bL) || !$bL instanceof DOMNode)) {
            goto Su;
        }
        return null;
        Su:
        $nU = $bL->ownerDocument;
        if ($nU) {
            goto pm;
        }
        return null;
        pm:
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\x78\x6d\x6c\x73\145\143\x65\156\143", self::XMLENCNS);
        $fl->registerNamespace("\x78\x6d\154\163\145\143\x64\163\151\147", XMLSecurityDSig::XMLDSIGNS);
        $AY = "\56\57\170\x6d\154\x73\x65\x63\x64\163\x69\147\72\113\x65\171\x49\156\x66\157";
        $ey = $fl->query($AY, $bL);
        $dn = $ey->item(0);
        if ($dn) {
            goto Xg;
        }
        return $CF;
        Xg:
        foreach ($dn->childNodes as $GJ) {
            switch ($GJ->localName) {
                case "\113\x65\171\116\x61\x6d\145":
                    if (empty($CF)) {
                        goto ZG;
                    }
                    $CF->name = $GJ->nodeValue;
                    ZG:
                    goto C0;
                case "\x4b\145\x79\126\141\154\x75\x65":
                    foreach ($GJ->childNodes as $qx) {
                        switch ($qx->localName) {
                            case "\104\x53\101\113\x65\x79\x56\x61\x6c\165\145":
                                throw new Exception("\104\x53\x41\x4b\x65\x79\126\x61\154\165\145\x20\x63\165\162\162\x65\x6e\x74\x6c\171\40\x6e\157\x74\40\x73\165\160\160\157\162\164\145\x64");
                            case "\122\123\x41\113\145\171\126\x61\x6c\165\145":
                                $qr = null;
                                $Mq = null;
                                if (!($af = $qx->getElementsByTagName("\115\x6f\x64\165\x6c\x75\x73")->item(0))) {
                                    goto CI;
                                }
                                $qr = base64_decode($af->nodeValue);
                                CI:
                                if (!($qE = $qx->getElementsByTagName("\x45\x78\160\x6f\156\x65\156\x74")->item(0))) {
                                    goto cX;
                                }
                                $Mq = base64_decode($qE->nodeValue);
                                cX:
                                if (!(empty($qr) || empty($Mq))) {
                                    goto Nt;
                                }
                                throw new Exception("\115\151\163\x73\x69\156\147\40\x4d\x6f\x64\x75\x6c\x75\163\40\157\x72\40\x45\x78\x70\157\x6e\145\x6e\164");
                                Nt:
                                $sT = XMLSecurityKey::convertRSA($qr, $Mq);
                                $CF->loadKey($sT);
                                goto cb;
                        }
                        CG:
                        cb:
                        JG:
                    }
                    zN:
                    goto C0;
                case "\x52\145\164\162\x69\145\166\141\154\115\145\x74\150\157\x64":
                    $xf = $GJ->getAttribute("\x54\x79\160\x65");
                    if (!($xf !== "\150\164\x74\160\x3a\57\57\167\167\x77\x2e\167\63\56\x6f\x72\147\57\62\60\x30\61\x2f\60\64\57\x78\x6d\x6c\145\x6e\x63\43\x45\x6e\x63\162\171\160\x74\x65\144\x4b\x65\171")) {
                        goto q3;
                    }
                    goto C0;
                    q3:
                    $t8 = $GJ->getAttribute("\x55\122\x49");
                    if (!($t8[0] !== "\x23")) {
                        goto Rz;
                    }
                    goto C0;
                    Rz:
                    $cS = substr($t8, 1);
                    $AY = "\x2f\57\170\155\x6c\163\145\x63\145\x6e\x63\x3a\x45\156\x63\x72\171\160\164\145\x64\113\x65\x79\133\x40\x49\x64\x3d\42" . XPath::filterAttrValue($cS, XPath::DOUBLE_QUOTE) . "\42\x5d";
                    $K1 = $fl->query($AY)->item(0);
                    if ($K1) {
                        goto WI;
                    }
                    throw new Exception("\x55\156\141\x62\154\x65\x20\x74\x6f\40\x6c\x6f\143\141\x74\x65\x20\x45\156\x63\162\x79\x70\x74\x65\x64\x4b\145\171\40\167\151\164\150\40\x40\111\x64\75\x27{$cS}\x27\x2e");
                    WI:
                    return XMLSecurityKey::fromEncryptedKeyElement($K1);
                case "\105\x6e\143\x72\171\x70\164\145\144\x4b\145\x79":
                    return XMLSecurityKey::fromEncryptedKeyElement($GJ);
                case "\x58\x35\x30\x39\104\x61\164\x61":
                    if (!($bF = $GJ->getElementsByTagName("\x58\65\60\x39\103\x65\162\164\151\146\151\143\141\164\145"))) {
                        goto Fp;
                    }
                    if (!($bF->length > 0)) {
                        goto Nz;
                    }
                    $uf = $bF->item(0)->textContent;
                    $uf = str_replace(array("\15", "\xa", "\x20"), '', $uf);
                    $uf = "\x2d\55\x2d\55\55\102\x45\107\111\116\40\x43\x45\122\x54\x49\106\x49\103\101\124\105\x2d\x2d\x2d\x2d\x2d\xa" . chunk_split($uf, 64, "\12") . "\55\55\x2d\55\x2d\x45\x4e\104\x20\x43\x45\x52\124\111\x46\x49\x43\x41\124\x45\x2d\55\x2d\x2d\55\xa";
                    $CF->loadKey($uf, false, true);
                    Nz:
                    Fp:
                    goto C0;
            }
            UM:
            C0:
            rw:
        }
        Tf:
        return $CF;
    }
    public function locateKeyInfo($CF = null, $bL = null)
    {
        if (!empty($bL)) {
            goto Qe;
        }
        $bL = $this->rawNode;
        Qe:
        return self::staticLocateKeyInfo($CF, $bL);
    }
}
