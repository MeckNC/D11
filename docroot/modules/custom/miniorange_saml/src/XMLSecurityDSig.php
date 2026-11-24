<?php


namespace Drupal\miniorange_saml;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Exception;
class XMLSecurityDSig
{
    const XMLDSIGNS = "\x68\x74\x74\160\72\x2f\x2f\x77\167\167\56\167\63\56\157\162\147\57\62\x30\x30\60\x2f\x30\x39\x2f\170\155\154\144\x73\x69\x67\43";
    const SHA1 = "\x68\164\x74\x70\x3a\57\57\x77\167\167\56\x77\x33\56\x6f\x72\x67\57\x32\60\60\60\x2f\60\71\x2f\170\155\x6c\144\x73\151\x67\x23\163\150\x61\61";
    const SHA256 = "\150\x74\x74\160\x3a\57\x2f\167\x77\167\56\x77\x33\56\x6f\162\x67\x2f\x32\60\60\x31\57\60\x34\57\x78\x6d\154\x65\x6e\143\x23\x73\150\x61\62\x35\66";
    const SHA384 = "\150\x74\164\x70\72\57\57\x77\x77\167\56\167\63\x2e\157\162\147\57\62\x30\60\x31\57\60\64\57\170\x6d\x6c\144\163\151\147\x2d\x6d\157\162\x65\x23\x73\150\x61\63\x38\x34";
    const SHA512 = "\150\164\x74\x70\72\x2f\57\167\167\x77\x2e\x77\x33\56\157\x72\x67\x2f\x32\60\60\61\x2f\60\x34\x2f\x78\155\154\145\156\x63\43\x73\150\141\65\x31\x32";
    const RIPEMD160 = "\150\x74\164\160\72\x2f\57\167\167\167\56\x77\63\56\157\162\147\57\62\60\60\x31\57\x30\x34\x2f\x78\x6d\x6c\145\x6e\143\x23\162\151\x70\145\x6d\144\x31\66\60";
    const C14N = "\x68\x74\x74\x70\x3a\x2f\x2f\167\167\167\x2e\x77\63\x2e\157\x72\147\57\124\122\57\x32\60\60\61\x2f\x52\x45\103\x2d\170\155\154\55\x63\61\64\x6e\x2d\x32\x30\60\61\60\x33\x31\x35";
    const C14N_COMMENTS = "\x68\164\164\x70\72\x2f\57\x77\x77\167\x2e\x77\x33\x2e\x6f\162\x67\x2f\124\122\57\x32\x30\60\x31\57\122\105\103\x2d\x78\155\154\x2d\143\61\64\x6e\55\62\60\60\x31\x30\63\x31\x35\43\x57\x69\x74\x68\103\x6f\x6d\x6d\x65\x6e\164\163";
    const EXC_C14N = "\x68\x74\164\160\72\57\57\167\x77\167\x2e\x77\x33\56\157\162\x67\57\62\x30\60\x31\57\61\60\x2f\x78\x6d\x6c\x2d\x65\170\x63\55\143\x31\64\156\43";
    const EXC_C14N_COMMENTS = "\150\x74\164\x70\x3a\57\x2f\167\167\x77\x2e\167\63\x2e\157\162\147\57\62\60\x30\61\x2f\61\x30\57\x78\155\x6c\x2d\x65\170\x63\x2d\x63\61\x34\x6e\43\127\151\x74\x68\103\x6f\x6d\x6d\x65\156\x74\x73";
    const template = "\x3c\x64\x73\72\123\x69\147\156\x61\x74\165\x72\x65\40\170\x6d\x6c\156\163\72\144\x73\x3d\x22\x68\x74\164\x70\x3a\x2f\x2f\x77\x77\x77\56\x77\x33\x2e\157\162\147\57\x32\60\60\x30\57\60\71\57\170\155\154\144\x73\x69\x67\x23\42\x3e\xd\12\40\40\x3c\144\163\x3a\123\151\x67\x6e\145\x64\111\156\146\x6f\76\15\xa\x20\x20\40\40\74\x64\163\72\x53\x69\147\x6e\x61\164\165\162\145\x4d\x65\164\150\157\144\x20\57\76\xd\xa\x20\40\74\57\144\x73\72\123\151\147\x6e\x65\144\x49\x6e\146\157\76\15\xa\74\57\x64\163\72\x53\x69\147\156\x61\164\x75\x72\x65\76";
    const BASE_TEMPLATE = "\x3c\x53\x69\147\156\141\164\x75\x72\145\x20\x78\x6d\x6c\x6e\x73\x3d\42\150\x74\x74\160\72\x2f\57\x77\x77\x77\x2e\167\x33\x2e\157\x72\147\57\x32\x30\x30\x30\x2f\60\x39\x2f\x78\x6d\154\144\x73\151\147\43\x22\x3e\15\12\x20\x20\x3c\123\151\x67\x6e\x65\x64\111\x6e\x66\x6f\x3e\xd\xa\x20\x20\40\x20\x3c\123\151\x67\x6e\141\x74\165\x72\x65\x4d\145\x74\150\157\144\40\57\76\15\xa\x20\x20\74\x2f\123\151\x67\156\x65\144\111\156\146\157\76\xd\xa\x3c\57\123\151\147\156\141\x74\x75\162\x65\76";
    public $sigNode = null;
    public $idKeys = array();
    public $idNS = array();
    private $signedInfo = null;
    private $xPathCtx = null;
    private $canonicalMethod = null;
    private $prefix = '';
    private $searchpfx = "\x73\x65\x63\144\x73\151\x67";
    private $validatedNodes = null;
    public function __construct($uP = "\144\163")
    {
        $yZ = self::BASE_TEMPLATE;
        if (empty($uP)) {
            goto r9;
        }
        $this->prefix = $uP . "\72";
        $gk = array("\74\123", "\x3c\57\123", "\170\x6d\154\156\x73\x3d");
        $on = array("\74{$uP}\x3a\123", "\x3c\57{$uP}\72\x53", "\x78\x6d\154\x6e\163\72{$uP}\x3d");
        $yZ = str_replace($gk, $on, $yZ);
        r9:
        $kD = new DOMDocument();
        $kD->loadXML($yZ);
        $this->sigNode = $kD->documentElement;
    }
    private function resetXPathObj()
    {
        $this->xPathCtx = null;
    }
    private function getXPathObj()
    {
        if (!(empty($this->xPathCtx) && !empty($this->sigNode))) {
            goto Cu;
        }
        $fl = new DOMXPath($this->sigNode->ownerDocument);
        $fl->registerNamespace("\x73\x65\x63\x64\163\151\147", self::XMLDSIGNS);
        $this->xPathCtx = $fl;
        Cu:
        return $this->xPathCtx;
    }
    public static function generateGUID($uP = "\x70\x66\170")
    {
        $Vc = md5(uniqid(mt_rand(), true));
        $Db = $uP . substr($Vc, 0, 8) . "\x2d" . substr($Vc, 8, 4) . "\55" . substr($Vc, 12, 4) . "\55" . substr($Vc, 16, 4) . "\x2d" . substr($Vc, 20, 12);
        return $Db;
    }
    public static function generate_GUID($uP = "\160\146\170")
    {
        return self::generateGUID($uP);
    }
    public function locateSignature($sv, $Qj = 0)
    {
        if ($sv instanceof DOMDocument) {
            goto XK;
        }
        $nU = $sv->ownerDocument;
        goto QU;
        XK:
        $nU = $sv;
        QU:
        if (!$nU) {
            goto zh;
        }
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\x73\145\143\x64\x73\x69\x67", self::XMLDSIGNS);
        $AY = "\56\x2f\57\x73\145\x63\144\163\151\x67\x3a\123\151\147\156\x61\164\x75\x72\x65";
        $ey = $fl->query($AY, $sv);
        $this->sigNode = $ey->item($Qj);
        $AY = "\56\x2f\163\x65\x63\144\x73\151\x67\72\123\151\x67\x6e\145\144\x49\x6e\x66\x6f";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($ey->length > 1)) {
            goto p_;
        }
        throw new Exception("\x49\x6e\166\x61\154\x69\x64\40\163\164\x72\x75\x63\164\x75\x72\145\x20\x2d\x20\x54\x6f\x6f\x20\155\141\x6e\x79\x20\x53\x69\x67\156\145\x64\111\156\x66\x6f\40\145\154\145\x6d\145\156\164\163\40\x66\157\165\156\x64");
        p_:
        return $this->sigNode;
        zh:
        return null;
    }
    public function createNewSignNode($HC, $h4 = null)
    {
        $nU = $this->sigNode->ownerDocument;
        if (!is_null($h4)) {
            goto ie;
        }
        $bL = $nU->createElementNS(self::XMLDSIGNS, $this->prefix . $HC);
        goto SV;
        ie:
        $bL = $nU->createElementNS(self::XMLDSIGNS, $this->prefix . $HC, $h4);
        SV:
        return $bL;
    }
    public function setCanonicalMethod($BI)
    {
        switch ($BI) {
            case "\150\164\x74\160\72\57\x2f\x77\x77\x77\56\167\x33\56\x6f\x72\x67\57\124\x52\x2f\62\x30\x30\61\57\122\105\103\55\170\155\154\55\x63\x31\64\x6e\x2d\62\60\60\61\60\x33\x31\65":
            case "\150\x74\164\160\x3a\57\57\x77\167\x77\x2e\x77\x33\x2e\x6f\x72\x67\x2f\x54\122\57\x32\60\60\61\57\x52\105\x43\x2d\x78\155\x6c\55\x63\61\x34\x6e\x2d\x32\x30\x30\x31\x30\x33\x31\65\x23\127\151\x74\150\x43\157\x6d\155\145\x6e\x74\x73":
            case "\x68\x74\x74\160\72\57\x2f\167\x77\x77\56\x77\x33\x2e\157\x72\x67\57\62\x30\60\61\57\61\60\x2f\x78\x6d\154\x2d\x65\x78\143\55\143\61\x34\x6e\x23":
            case "\150\164\164\x70\x3a\x2f\57\167\167\x77\x2e\167\63\56\x6f\x72\147\57\62\60\60\x31\57\61\x30\57\x78\x6d\x6c\55\145\170\143\x2d\x63\61\64\x6e\43\x57\x69\x74\x68\103\x6f\155\x6d\x65\156\x74\x73":
                $this->canonicalMethod = $BI;
                goto di;
            default:
                throw new Exception("\111\x6e\166\141\x6c\151\144\x20\103\141\x6e\x6f\x6e\151\x63\x61\x6c\40\x4d\x65\164\150\x6f\x64");
        }
        f_:
        di:
        if (!($fl = $this->getXPathObj())) {
            goto Vh;
        }
        $AY = "\56\57" . $this->searchpfx . "\72\x53\x69\147\x6e\145\144\x49\156\x66\x6f";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($gn = $ey->item(0))) {
            goto pS;
        }
        $AY = "\x2e\57" . $this->searchpfx . "\x43\x61\x6e\157\156\151\143\x61\x6c\151\172\x61\164\151\x6f\x6e\x4d\145\164\150\x6f\144";
        $ey = $fl->query($AY, $gn);
        if ($kb = $ey->item(0)) {
            goto dU;
        }
        $kb = $this->createNewSignNode("\x43\x61\156\x6f\156\x69\x63\x61\154\151\x7a\x61\164\x69\157\x6e\115\145\x74\150\x6f\144");
        $gn->insertBefore($kb, $gn->firstChild);
        dU:
        $kb->setAttribute("\101\154\x67\x6f\162\x69\164\150\x6d", $this->canonicalMethod);
        pS:
        Vh:
    }
    private function canonicalizeData($bL, $PB, $T4 = null, $Tb = null)
    {
        $Ci = false;
        $J4 = false;
        switch ($PB) {
            case "\x68\164\164\x70\x3a\57\57\x77\x77\167\56\167\x33\56\157\162\147\x2f\124\x52\x2f\62\x30\x30\61\57\122\105\x43\x2d\x78\x6d\x6c\x2d\143\x31\64\x6e\x2d\x32\x30\x30\x31\x30\63\61\x35":
                $Ci = false;
                $J4 = false;
                goto II;
            case "\150\x74\x74\160\x3a\57\57\x77\167\167\56\x77\x33\x2e\x6f\x72\x67\57\x54\x52\x2f\62\60\x30\61\57\x52\105\103\55\170\x6d\x6c\55\x63\x31\64\x6e\x2d\x32\60\60\61\60\x33\61\x35\43\x57\151\x74\x68\x43\x6f\x6d\x6d\145\x6e\x74\x73":
                $J4 = true;
                goto II;
            case "\150\x74\x74\160\72\57\x2f\x77\x77\x77\56\x77\63\x2e\x6f\x72\x67\x2f\62\x30\60\61\57\61\60\x2f\x78\x6d\x6c\x2d\x65\x78\x63\x2d\x63\x31\x34\x6e\x23":
                $Ci = true;
                goto II;
            case "\x68\164\x74\x70\72\57\x2f\167\x77\167\56\x77\x33\56\157\x72\x67\57\62\x30\60\x31\x2f\61\60\57\170\155\154\55\145\170\143\55\143\x31\x34\156\x23\x57\151\x74\x68\x43\157\x6d\155\145\x6e\x74\163":
                $Ci = true;
                $J4 = true;
                goto II;
        }
        g2:
        II:
        if (!(is_null($T4) && $bL instanceof DOMNode && $bL->ownerDocument !== null && $bL->isSameNode($bL->ownerDocument->documentElement))) {
            goto BN;
        }
        $MZ = $bL;
        zI:
        if (!($Nr = $MZ->previousSibling)) {
            goto JR;
        }
        if (!($Nr->nodeType == XML_PI_NODE || $Nr->nodeType == XML_COMMENT_NODE && $J4)) {
            goto p5;
        }
        goto JR;
        p5:
        $MZ = $Nr;
        goto zI;
        JR:
        if (!($Nr == null)) {
            goto e3;
        }
        $bL = $bL->ownerDocument;
        e3:
        BN:
        return $bL->C14N($Ci, $J4, $T4, $Tb);
    }
    public function canonicalizeSignedInfo()
    {
        $nU = $this->sigNode->ownerDocument;
        $PB = null;
        if (!$nU) {
            goto JE;
        }
        $fl = $this->getXPathObj();
        $AY = "\56\x2f\163\145\x63\144\x73\x69\147\72\123\x69\147\156\x65\x64\x49\x6e\x66\157";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($ey->length > 1)) {
            goto Wo;
        }
        throw new Exception("\x49\156\x76\141\x6c\x69\144\40\163\x74\162\x75\143\x74\165\x72\145\x20\x2d\x20\124\157\x6f\40\155\x61\156\171\40\123\151\x67\x6e\145\144\111\x6e\146\157\40\145\x6c\x65\155\x65\x6e\x74\x73\x20\146\157\x75\x6e\144");
        Wo:
        if (!($K3 = $ey->item(0))) {
            goto fg;
        }
        $AY = "\x2e\x2f\163\145\x63\x64\163\x69\x67\x3a\103\141\156\157\x6e\x69\143\x61\x6c\151\x7a\x61\164\x69\x6f\x6e\115\x65\164\x68\x6f\144";
        $ey = $fl->query($AY, $K3);
        $Tb = null;
        if (!($kb = $ey->item(0))) {
            goto QN;
        }
        $PB = $kb->getAttribute("\x41\x6c\x67\x6f\x72\x69\164\x68\155");
        foreach ($kb->childNodes as $bL) {
            if (!($bL->localName == "\x49\x6e\x63\x6c\x75\163\x69\166\x65\x4e\141\x6d\x65\x73\x70\141\143\x65\x73")) {
                goto E0;
            }
            if (!($Kg = $bL->getAttribute("\120\162\x65\146\151\x78\114\x69\163\164"))) {
                goto uL;
            }
            $TP = array_filter(explode("\40", $Kg));
            if (!(count($TP) > 0)) {
                goto SK;
            }
            $Tb = array_merge($Tb ? $Tb : array(), $TP);
            SK:
            uL:
            E0:
            sc:
        }
        ff:
        QN:
        $this->signedInfo = $this->canonicalizeData($K3, $PB, null, $Tb);
        return $this->signedInfo;
        fg:
        JE:
        return null;
    }
    public function calculateDigest($O2, $dD, $bW = true)
    {
        switch ($O2) {
            case self::SHA1:
                $Qi = "\163\150\x61\61";
                goto CP;
            case self::SHA256:
                $Qi = "\x73\150\141\x32\x35\x36";
                goto CP;
            case self::SHA384:
                $Qi = "\x73\x68\x61\63\70\64";
                goto CP;
            case self::SHA512:
                $Qi = "\163\x68\x61\x35\61\62";
                goto CP;
            case self::RIPEMD160:
                $Qi = "\x72\151\160\145\155\144\61\x36\x30";
                goto CP;
            default:
                throw new Exception("\103\x61\156\156\157\164\x20\166\x61\154\x69\x64\x61\164\145\x20\144\151\x67\145\x73\164\x3a\x20\x55\156\x73\x75\x70\x70\157\162\164\x65\x64\40\101\154\x67\157\x72\151\164\150\155\x20\x3c{$O2}\76");
        }
        HI:
        CP:
        $HY = hash($Qi, $dD, true);
        if (!$bW) {
            goto xc;
        }
        $HY = base64_encode($HY);
        xc:
        return $HY;
    }
    public function validateDigest($AI, $dD)
    {
        $fl = new DOMXPath($AI->ownerDocument);
        $fl->registerNamespace("\x73\145\143\x64\x73\x69\147", self::XMLDSIGNS);
        $AY = "\163\164\162\x69\x6e\x67\50\x2e\x2f\x73\x65\x63\144\x73\x69\x67\72\104\151\147\x65\163\164\115\145\164\150\x6f\x64\57\100\101\154\147\157\x72\x69\x74\x68\x6d\x29";
        $O2 = $fl->evaluate($AY, $AI);
        $GG = $this->calculateDigest($O2, $dD, false);
        $AY = "\x73\x74\162\151\x6e\x67\x28\x2e\57\x73\x65\x63\144\163\x69\x67\72\104\x69\x67\145\x73\x74\x56\x61\x6c\165\x65\51";
        $cH = $fl->evaluate($AY, $AI);
        return $GG === base64_decode($cH);
    }
    public function processTransforms($AI, $Qh, $zD = true)
    {
        $dD = $Qh;
        $fl = new DOMXPath($AI->ownerDocument);
        $fl->registerNamespace("\163\145\x63\x64\163\151\x67", self::XMLDSIGNS);
        $AY = "\x2e\57\x73\145\x63\144\x73\151\147\72\124\162\141\x6e\163\x66\x6f\x72\x6d\163\57\x73\145\143\x64\x73\x69\147\x3a\x54\x72\x61\156\x73\146\x6f\x72\x6d";
        $o6 = $fl->query($AY, $AI);
        $mG = "\x68\x74\164\x70\x3a\x2f\x2f\x77\167\x77\56\x77\x33\x2e\157\162\x67\x2f\124\122\x2f\x32\60\x30\x31\57\122\x45\x43\x2d\x78\155\154\55\x63\x31\64\x6e\x2d\62\x30\60\61\60\63\61\65";
        $T4 = null;
        $Tb = null;
        foreach ($o6 as $KU) {
            $ho = $KU->getAttribute("\101\x6c\x67\x6f\x72\x69\x74\150\155");
            switch ($ho) {
                case "\x68\x74\x74\160\x3a\57\57\x77\167\x77\x2e\167\x33\56\x6f\x72\x67\x2f\x32\60\x30\x31\57\x31\x30\x2f\170\x6d\154\x2d\x65\x78\143\55\x63\61\x34\x6e\x23":
                case "\x68\x74\x74\160\x3a\57\57\x77\167\167\56\167\63\x2e\157\162\147\57\x32\x30\x30\x31\x2f\x31\60\x2f\170\x6d\154\55\x65\170\x63\55\x63\61\64\156\x23\127\x69\164\150\103\x6f\x6d\155\145\156\164\x73":
                    if (!$zD) {
                        goto S2;
                    }
                    $mG = $ho;
                    goto W2;
                    S2:
                    $mG = "\150\x74\x74\160\x3a\x2f\x2f\167\x77\167\x2e\x77\63\56\x6f\162\147\x2f\x32\x30\x30\x31\x2f\x31\60\57\x78\x6d\x6c\x2d\145\170\143\55\x63\x31\x34\156\43";
                    W2:
                    $bL = $KU->firstChild;
                    Et:
                    if (!$bL) {
                        goto re;
                    }
                    if (!($bL->localName == "\x49\156\143\x6c\x75\x73\151\x76\145\x4e\141\155\145\x73\160\x61\x63\x65\x73")) {
                        goto Qn;
                    }
                    if (!($Kg = $bL->getAttribute("\120\x72\x65\x66\x69\x78\114\x69\163\164"))) {
                        goto eu;
                    }
                    $TP = array();
                    $Sc = explode("\40", $Kg);
                    foreach ($Sc as $Kg) {
                        $ML = trim($Kg);
                        if (empty($ML)) {
                            goto SQ;
                        }
                        $TP[] = $ML;
                        SQ:
                        Fj:
                    }
                    dy:
                    if (!(count($TP) > 0)) {
                        goto H4;
                    }
                    $Tb = $TP;
                    H4:
                    eu:
                    goto re;
                    Qn:
                    $bL = $bL->nextSibling;
                    goto Et;
                    re:
                    goto l8;
                case "\x68\164\164\x70\72\x2f\57\167\x77\x77\56\167\x33\x2e\157\x72\147\x2f\124\x52\57\62\60\x30\61\x2f\x52\105\103\x2d\170\155\154\x2d\143\x31\x34\x6e\x2d\62\x30\x30\61\60\63\61\65":
                case "\x68\164\164\160\x3a\x2f\x2f\167\x77\167\x2e\x77\63\56\157\x72\147\57\124\122\x2f\x32\x30\60\x31\57\122\x45\103\55\x78\x6d\x6c\55\143\x31\x34\x6e\55\x32\60\60\x31\60\63\x31\x35\43\127\151\x74\x68\103\x6f\155\x6d\145\x6e\164\x73":
                    if (!$zD) {
                        goto TJ;
                    }
                    $mG = $ho;
                    goto ZX;
                    TJ:
                    $mG = "\150\x74\x74\160\72\x2f\x2f\167\x77\x77\x2e\x77\63\x2e\x6f\162\x67\x2f\124\122\x2f\x32\x30\x30\61\57\x52\x45\103\55\x78\155\154\55\x63\61\x34\156\x2d\62\x30\x30\61\x30\63\61\x35";
                    ZX:
                    goto l8;
                case "\x68\x74\164\160\72\x2f\57\x77\167\167\x2e\167\x33\x2e\x6f\x72\147\x2f\x54\x52\57\61\x39\x39\x39\57\x52\x45\x43\x2d\x78\x70\141\164\x68\x2d\x31\x39\x39\x39\61\61\x31\x36":
                    $bL = $KU->firstChild;
                    xX:
                    if (!$bL) {
                        goto kR;
                    }
                    if (!($bL->localName == "\130\x50\141\164\150")) {
                        goto JH;
                    }
                    $T4 = array();
                    $T4["\161\165\145\x72\171"] = "\50\x2e\x2f\x2f\56\x20\x7c\x20\56\x2f\x2f\100\52\40\174\40\x2e\x2f\57\156\x61\155\x65\163\160\x61\x63\145\72\x3a\52\51\133" . $bL->nodeValue . "\135";
                    $T4["\156\141\155\x65\163\x70\141\x63\145\x73"] = array();
                    $qV = $fl->query("\x2e\x2f\x6e\x61\155\145\x73\x70\x61\143\145\72\x3a\52", $bL);
                    foreach ($qV as $tZ) {
                        if (!($tZ->localName != "\170\155\x6c")) {
                            goto zk;
                        }
                        $T4["\156\x61\155\145\x73\160\x61\143\145\x73"][$tZ->localName] = $tZ->nodeValue;
                        zk:
                        yR:
                    }
                    Zn:
                    goto kR;
                    JH:
                    $bL = $bL->nextSibling;
                    goto xX;
                    kR:
                    goto l8;
            }
            iL:
            l8:
            k0:
        }
        JK:
        if (!$dD instanceof DOMNode) {
            goto i0;
        }
        $dD = $this->canonicalizeData($Qh, $mG, $T4, $Tb);
        i0:
        return $dD;
    }
    public function processRefNode($AI)
    {
        $xr = null;
        $zD = true;
        if ($t8 = $AI->getAttribute("\x55\x52\111")) {
            goto fe;
        }
        $zD = false;
        $xr = $AI->ownerDocument;
        goto ry;
        fe:
        $mn = parse_url($t8);
        if (!empty($mn["\160\141\x74\150"])) {
            goto kU;
        }
        if ($jk = $mn["\146\162\x61\147\155\x65\x6e\164"]) {
            goto Sq;
        }
        $xr = $AI->ownerDocument;
        goto JQ;
        Sq:
        $zD = false;
        $ih = new DOMXPath($AI->ownerDocument);
        if (!($this->idNS && is_array($this->idNS))) {
            goto wS;
        }
        foreach ($this->idNS as $RW => $Kl) {
            $ih->registerNamespace($RW, $Kl);
            vM:
        }
        L6:
        wS:
        $Yk = "\100\x49\x64\75\x22" . XPath::filterAttrValue($jk, XPath::DOUBLE_QUOTE) . "\42";
        if (!is_array($this->idKeys)) {
            goto ks;
        }
        foreach ($this->idKeys as $Mz) {
            $Yk .= "\40\x6f\x72\x20\100" . XPath::filterAttrName($Mz) . "\75\x22" . XPath::filterAttrValue($jk, XPath::DOUBLE_QUOTE) . "\42";
            Sc:
        }
        RB:
        ks:
        $AY = "\57\57\52\133" . $Yk . "\135";
        $xr = $ih->query($AY)->item(0);
        JQ:
        kU:
        ry:
        $dD = $this->processTransforms($AI, $xr, $zD);
        if ($this->validateDigest($AI, $dD)) {
            goto pe;
        }
        return false;
        pe:
        if (!$xr instanceof DOMNode) {
            goto Ow;
        }
        if (!empty($jk)) {
            goto jZ;
        }
        $this->validatedNodes[] = $xr;
        goto xh;
        jZ:
        $this->validatedNodes[$jk] = $xr;
        xh:
        Ow:
        return true;
    }
    public function getRefNodeID($AI)
    {
        if (!($t8 = $AI->getAttribute("\125\122\x49"))) {
            goto Tk;
        }
        $mn = parse_url($t8);
        if (!empty($mn["\x70\141\x74\150"])) {
            goto P1;
        }
        if (!($jk = $mn["\x66\162\x61\147\155\145\156\x74"])) {
            goto bo;
        }
        return $jk;
        bo:
        P1:
        Tk:
        return null;
    }
    public function getRefIDs()
    {
        $pC = array();
        $fl = $this->getXPathObj();
        $AY = "\56\x2f\163\x65\143\x64\163\151\147\72\123\151\x67\156\x65\144\111\156\x66\157\133\61\135\57\x73\145\143\144\x73\151\x67\72\x52\145\146\145\162\x65\x6e\x63\145";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($ey->length == 0)) {
            goto nx;
        }
        throw new Exception("\x52\145\146\x65\162\x65\156\143\x65\x20\x6e\157\x64\145\163\x20\156\157\x74\40\x66\157\x75\x6e\144");
        nx:
        foreach ($ey as $AI) {
            $pC[] = $this->getRefNodeID($AI);
            JV:
        }
        Cf:
        return $pC;
    }
    public function validateReference()
    {
        $oK = $this->sigNode->ownerDocument->documentElement;
        if ($oK->isSameNode($this->sigNode)) {
            goto BR;
        }
        if (!($this->sigNode->parentNode != null)) {
            goto QD;
        }
        $this->sigNode->parentNode->removeChild($this->sigNode);
        QD:
        BR:
        $fl = $this->getXPathObj();
        $AY = "\56\57\x73\x65\143\x64\163\151\147\x3a\x53\x69\147\x6e\x65\x64\111\156\x66\x6f\x5b\61\135\57\x73\145\x63\144\163\151\x67\x3a\x52\x65\146\x65\162\x65\x6e\x63\x65";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($ey->length == 0)) {
            goto aT;
        }
        throw new Exception("\122\x65\146\x65\162\x65\x6e\x63\145\40\x6e\x6f\x64\x65\163\x20\x6e\x6f\164\x20\x66\x6f\165\x6e\144");
        aT:
        $this->validatedNodes = array();
        foreach ($ey as $AI) {
            if ($this->processRefNode($AI)) {
                goto FG;
            }
            $this->validatedNodes = null;
            throw new Exception("\122\145\146\x65\x72\145\x6e\x63\145\40\x76\x61\154\x69\144\141\164\x69\x6f\x6e\x20\146\x61\x69\154\x65\144");
            FG:
            pp:
        }
        GB:
        return true;
    }
    private function addRefInternal($Uc, $bL, $ho, $Ko = null, $kB = null)
    {
        $uP = null;
        $zo = null;
        $z5 = "\111\x64";
        $k_ = true;
        $me = false;
        if (!is_array($kB)) {
            goto X8;
        }
        $uP = empty($kB["\x70\162\145\x66\151\x78"]) ? null : $kB["\x70\x72\145\x66\151\170"];
        $zo = empty($kB["\160\162\145\x66\151\x78\x5f\x6e\163"]) ? null : $kB["\160\162\145\x66\151\x78\137\156\163"];
        $z5 = empty($kB["\151\x64\x5f\x6e\x61\x6d\x65"]) ? "\x49\144" : $kB["\151\x64\137\156\x61\x6d\145"];
        $k_ = !isset($kB["\157\166\145\162\167\x72\151\164\x65"]) ? true : (bool) $kB["\x6f\166\x65\x72\x77\162\151\164\145"];
        $me = !isset($kB["\146\157\162\143\145\137\165\162\x69"]) ? false : (bool) $kB["\146\157\162\x63\x65\137\165\162\151"];
        X8:
        $Qf = $z5;
        if (empty($uP)) {
            goto x6;
        }
        $Qf = $uP . "\x3a" . $Qf;
        x6:
        $AI = $this->createNewSignNode("\x52\x65\146\145\162\x65\x6e\143\x65");
        $Uc->appendChild($AI);
        if (!$bL instanceof DOMDocument) {
            goto V_;
        }
        if ($me) {
            goto nP;
        }
        goto xG;
        V_:
        $t8 = null;
        if ($k_) {
            goto e2;
        }
        $t8 = $zo ? $bL->getAttributeNS($zo, $z5) : $bL->getAttribute($z5);
        e2:
        if (!empty($t8)) {
            goto Am;
        }
        $t8 = self::generateGUID();
        $bL->setAttributeNS($zo, $Qf, $t8);
        Am:
        $AI->setAttribute("\125\x52\111", "\x23" . $t8);
        goto xG;
        nP:
        $AI->setAttribute("\125\x52\111", '');
        xG:
        $yH = $this->createNewSignNode("\x54\162\141\156\163\146\x6f\162\155\x73");
        $AI->appendChild($yH);
        if (is_array($Ko)) {
            goto HV;
        }
        if (!empty($this->canonicalMethod)) {
            goto Ym;
        }
        goto xv;
        HV:
        foreach ($Ko as $KU) {
            $Vp = $this->createNewSignNode("\x54\x72\141\156\163\146\157\x72\x6d");
            $yH->appendChild($Vp);
            if (is_array($KU) && !empty($KU["\x68\164\164\x70\x3a\x2f\x2f\167\167\167\56\x77\63\x2e\157\x72\x67\x2f\x54\x52\57\61\71\71\71\57\x52\105\x43\55\170\x70\x61\x74\150\55\61\x39\71\71\61\61\61\x36"]) && !empty($KU["\x68\164\164\160\72\57\57\167\x77\167\x2e\x77\63\56\x6f\x72\147\x2f\x54\122\x2f\x31\71\71\71\57\122\105\103\x2d\170\x70\141\164\x68\55\61\71\x39\x39\x31\x31\x31\x36"]["\x71\165\x65\162\x79"])) {
                goto xQ;
            }
            $Vp->setAttribute("\x41\x6c\x67\157\x72\x69\x74\x68\x6d", $KU);
            goto pt;
            xQ:
            $Vp->setAttribute("\x41\154\x67\157\162\151\164\x68\155", "\x68\x74\164\160\72\57\x2f\167\x77\167\56\167\x33\56\x6f\162\147\57\124\x52\57\x31\x39\71\71\x2f\122\x45\103\x2d\170\x70\141\164\150\55\x31\71\71\71\61\x31\x31\x36");
            $zg = $this->createNewSignNode("\x58\x50\x61\x74\150", $KU["\x68\x74\x74\160\72\x2f\57\x77\x77\167\56\167\63\56\x6f\x72\147\57\124\x52\x2f\61\x39\71\x39\57\122\105\x43\x2d\170\160\x61\164\150\x2d\x31\71\x39\71\x31\x31\61\66"]["\161\x75\145\x72\171"]);
            $Vp->appendChild($zg);
            if (empty($KU["\x68\164\x74\160\x3a\57\57\x77\x77\x77\56\167\63\56\157\162\x67\57\x54\122\x2f\61\71\x39\71\x2f\122\105\x43\55\170\160\x61\164\x68\x2d\x31\x39\71\x39\61\61\x31\x36"]["\156\x61\x6d\x65\163\160\x61\143\x65\163"])) {
                goto E_;
            }
            foreach ($KU["\x68\x74\164\160\x3a\57\x2f\x77\167\x77\x2e\x77\x33\56\x6f\x72\147\x2f\x54\122\x2f\x31\71\x39\x39\x2f\x52\x45\103\55\x78\160\141\x74\150\x2d\x31\71\x39\71\x31\61\x31\x36"]["\x6e\x61\x6d\145\x73\160\141\143\x65\x73"] as $uP => $Od) {
                $zg->setAttributeNS("\150\x74\x74\160\x3a\x2f\57\x77\167\x77\56\167\x33\x2e\x6f\x72\x67\x2f\x32\x30\x30\60\57\170\155\154\x6e\163\57", "\170\x6d\x6c\156\163\x3a{$uP}", $Od);
                X5:
            }
            c3:
            E_:
            pt:
            QH:
        }
        ao:
        goto xv;
        Ym:
        $Vp = $this->createNewSignNode("\x54\162\x61\x6e\163\x66\157\x72\x6d");
        $yH->appendChild($Vp);
        $Vp->setAttribute("\101\154\x67\157\162\151\164\x68\155", $this->canonicalMethod);
        xv:
        $HM = $this->processTransforms($AI, $bL);
        $GG = $this->calculateDigest($ho, $HM);
        $bv = $this->createNewSignNode("\x44\x69\147\x65\163\164\x4d\145\x74\150\157\144");
        $AI->appendChild($bv);
        $bv->setAttribute("\x41\154\x67\157\x72\151\164\x68\x6d", $ho);
        $cH = $this->createNewSignNode("\104\151\x67\x65\163\x74\x56\141\154\165\x65", $GG);
        $AI->appendChild($cH);
    }
    public function addReference($bL, $ho, $Ko = null, $kB = null)
    {
        if (!($fl = $this->getXPathObj())) {
            goto zU;
        }
        $AY = "\56\57\x73\145\143\144\163\151\147\x3a\x53\x69\147\156\145\144\111\156\x66\157";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($qg = $ey->item(0))) {
            goto a1;
        }
        $this->addRefInternal($qg, $bL, $ho, $Ko, $kB);
        a1:
        zU:
    }
    public function addReferenceList($AJ, $ho, $Ko = null, $kB = null)
    {
        if (!($fl = $this->getXPathObj())) {
            goto oS;
        }
        $AY = "\x2e\57\163\x65\143\144\x73\151\x67\x3a\x53\151\147\156\145\x64\x49\156\x66\x6f";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($qg = $ey->item(0))) {
            goto B0;
        }
        foreach ($AJ as $bL) {
            $this->addRefInternal($qg, $bL, $ho, $Ko, $kB);
            Zh:
        }
        wu:
        B0:
        oS:
    }
    public function addObject($dD, $JQ = null, $RU = null)
    {
        $gE = $this->createNewSignNode("\117\x62\x6a\x65\x63\164");
        $this->sigNode->appendChild($gE);
        if (empty($JQ)) {
            goto g9;
        }
        $gE->setAttribute("\115\151\x6d\145\x54\x79\160\145", $JQ);
        g9:
        if (empty($RU)) {
            goto hH;
        }
        $gE->setAttribute("\105\156\143\157\144\151\156\147", $RU);
        hH:
        if ($dD instanceof DOMElement) {
            goto Zm;
        }
        $e1 = $this->sigNode->ownerDocument->createTextNode($dD);
        goto bz;
        Zm:
        $e1 = $this->sigNode->ownerDocument->importNode($dD, true);
        bz:
        $gE->appendChild($e1);
        return $gE;
    }
    public function locateKey($bL = null)
    {
        if (!empty($bL)) {
            goto TI;
        }
        $bL = $this->sigNode;
        TI:
        if ($bL instanceof DOMNode) {
            goto Sz;
        }
        return null;
        Sz:
        if (!($nU = $bL->ownerDocument)) {
            goto qh;
        }
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\163\x65\143\x64\x73\151\x67", self::XMLDSIGNS);
        $AY = "\163\x74\x72\151\156\147\50\56\57\x73\x65\x63\x64\x73\151\x67\72\123\x69\x67\156\145\x64\111\x6e\146\x6f\57\163\145\143\x64\163\151\x67\72\123\151\x67\x6e\141\x74\165\162\x65\x4d\145\x74\150\x6f\144\x2f\100\x41\154\x67\x6f\x72\151\164\x68\x6d\51";
        $ho = $fl->evaluate($AY, $bL);
        if (!$ho) {
            goto zQ;
        }
        try {
            $Zg = new XMLSecurityKey($ho, array("\x74\x79\160\145" => "\160\x75\x62\154\x69\x63"));
        } catch (Exception $uv) {
            return null;
        }
        return $Zg;
        zQ:
        qh:
        return null;
    }
    public function verify($Zg)
    {
        $nU = $this->sigNode->ownerDocument;
        $fl = new DOMXPath($nU);
        $fl->registerNamespace("\x73\x65\x63\x64\x73\151\x67", self::XMLDSIGNS);
        $AY = "\163\164\162\151\x6e\147\x28\x2e\x2f\x73\145\143\x64\163\x69\x67\x3a\123\x69\x67\156\141\x74\x75\162\x65\x56\141\154\x75\x65\x29";
        $yv = $fl->evaluate($AY, $this->sigNode);
        if (!empty($yv)) {
            goto am;
        }
        throw new Exception("\125\156\141\142\x6c\x65\x20\x74\x6f\x20\154\157\143\x61\x74\145\40\x53\x69\147\x6e\141\x74\x75\x72\145\x56\x61\154\x75\145");
        am:
        return $Zg->verifySignature($this->signedInfo, base64_decode($yv));
    }
    public function signData($Zg, $dD)
    {
        return $Zg->signData($dD);
    }
    public function sign($Zg, $CG = null)
    {
        if (!($CG != null)) {
            goto kF;
        }
        $this->resetXPathObj();
        $this->appendSignature($CG);
        $this->sigNode = $CG->lastChild;
        kF:
        if (!($fl = $this->getXPathObj())) {
            goto V5;
        }
        $AY = "\56\x2f\163\145\x63\144\163\x69\x67\72\x53\x69\147\x6e\145\144\x49\156\146\x6f";
        $ey = $fl->query($AY, $this->sigNode);
        if (!($qg = $ey->item(0))) {
            goto dB;
        }
        $AY = "\56\x2f\163\145\x63\144\163\x69\x67\72\x53\151\147\x6e\x61\164\165\x72\145\x4d\x65\164\150\157\x64";
        $ey = $fl->query($AY, $qg);
        $ra = $ey->item(0);
        $ra->setAttribute("\101\154\x67\157\x72\151\x74\x68\155", $Zg->type);
        $dD = $this->canonicalizeData($qg, $this->canonicalMethod);
        $yv = base64_encode($this->signData($Zg, $dD));
        $MJ = $this->createNewSignNode("\x53\151\x67\156\141\x74\x75\162\145\126\x61\154\x75\145", $yv);
        if ($ly = $qg->nextSibling) {
            goto TK;
        }
        $this->sigNode->appendChild($MJ);
        goto x_;
        TK:
        $ly->parentNode->insertBefore($MJ, $ly);
        x_:
        dB:
        V5:
    }
    public function appendCert()
    {
    }
    public function appendKey($Zg, $zG = null)
    {
        $Zg->serializeKey($zG);
    }
    public function insertSignature($bL, $nP = null)
    {
        $Ze = $bL->ownerDocument;
        $q9 = $Ze->importNode($this->sigNode, true);
        if ($nP == null) {
            goto qX;
        }
        return $bL->insertBefore($q9, $nP);
        goto VR;
        qX:
        return $bL->insertBefore($q9);
        VR:
    }
    public function appendSignature($fX, $JF = false)
    {
        $nP = $JF ? $fX->firstChild : null;
        return $this->insertSignature($fX, $nP);
    }
    public static function get509XCert($HE, $mC = true)
    {
        $L_ = self::staticGet509XCerts($HE, $mC);
        if (empty($L_)) {
            goto ys;
        }
        return $L_[0];
        ys:
        return '';
    }
    public static function staticGet509XCerts($L_, $mC = true)
    {
        if ($mC) {
            goto C6;
        }
        return array($L_);
        goto FH;
        C6:
        $dD = '';
        $Q8 = array();
        $Xg = explode("\xa", $L_);
        $MX = false;
        foreach ($Xg as $h2) {
            if (!$MX) {
                goto dz;
            }
            if (!(strncmp($h2, "\55\55\55\x2d\55\105\x4e\x44\40\103\105\x52\x54\111\106\111\x43\101\x54\105", 20) == 0)) {
                goto rL;
            }
            $MX = false;
            $Q8[] = $dD;
            $dD = '';
            goto Pt;
            rL:
            $dD .= trim($h2);
            goto ln;
            dz:
            if (!(strncmp($h2, "\55\x2d\55\55\x2d\x42\x45\107\x49\116\40\x43\105\x52\124\111\x46\111\103\101\124\105", 22) == 0)) {
                goto OH;
            }
            $MX = true;
            OH:
            ln:
            Pt:
        }
        pa:
        return $Q8;
        FH:
    }
    public static function staticAdd509Cert($x2, $HE, $mC = true, $jD = false, $fl = null, $kB = null)
    {
        if (!$jD) {
            goto FE;
        }
        $HE = file_get_contents($HE);
        FE:
        if ($x2 instanceof DOMElement) {
            goto a0;
        }
        throw new Exception("\x49\156\166\141\154\151\x64\40\x70\x61\162\145\x6e\164\x20\x4e\157\144\145\40\x70\141\x72\x61\x6d\145\164\x65\x72");
        a0:
        $Go = $x2->ownerDocument;
        if (!empty($fl)) {
            goto dI;
        }
        $fl = new DOMXPath($x2->ownerDocument);
        $fl->registerNamespace("\x73\145\143\144\163\151\147", self::XMLDSIGNS);
        dI:
        $AY = "\56\57\163\x65\143\144\163\x69\x67\72\x4b\145\x79\111\156\146\x6f";
        $ey = $fl->query($AY, $x2);
        $cQ = $ey->item(0);
        $fG = '';
        if (!$cQ) {
            goto Rr;
        }
        $Kg = $cQ->lookupPrefix(self::XMLDSIGNS);
        if (empty($Kg)) {
            goto pX;
        }
        $fG = $Kg . "\72";
        pX:
        goto cN;
        Rr:
        $Kg = $x2->lookupPrefix(self::XMLDSIGNS);
        if (empty($Kg)) {
            goto GV;
        }
        $fG = $Kg . "\x3a";
        GV:
        $lA = false;
        $cQ = $Go->createElementNS(self::XMLDSIGNS, $fG . "\113\145\171\x49\156\x66\157");
        $AY = "\x2e\x2f\163\145\x63\144\x73\x69\147\x3a\117\x62\152\x65\143\164";
        $ey = $fl->query($AY, $x2);
        if (!($G4 = $ey->item(0))) {
            goto s_;
        }
        $G4->parentNode->insertBefore($cQ, $G4);
        $lA = true;
        s_:
        if ($lA) {
            goto K7;
        }
        $x2->appendChild($cQ);
        K7:
        cN:
        $L_ = self::staticGet509XCerts($HE, $mC);
        $fk = $Go->createElementNS(self::XMLDSIGNS, $fG . "\130\x35\60\71\x44\141\164\x61");
        $cQ->appendChild($fk);
        $j6 = false;
        $Ym = false;
        if (!is_array($kB)) {
            goto bS;
        }
        if (empty($kB["\x69\163\163\x75\x65\162\123\x65\162\x69\x61\154"])) {
            goto Bc;
        }
        $j6 = true;
        Bc:
        if (empty($kB["\x73\x75\x62\152\145\x63\x74\x4e\141\155\x65"])) {
            goto tL;
        }
        $Ym = true;
        tL:
        bS:
        foreach ($L_ as $x9) {
            if (!($j6 || $Ym)) {
                goto uM;
            }
            if (!($BE = openssl_x509_parse("\55\55\55\x2d\x2d\x42\x45\x47\111\x4e\40\103\105\122\124\111\x46\111\x43\x41\x54\105\55\55\x2d\55\x2d\12" . chunk_split($x9, 64, "\12") . "\x2d\55\x2d\x2d\x2d\105\116\104\x20\103\105\x52\x54\111\106\x49\103\x41\x54\105\x2d\x2d\55\55\x2d\12"))) {
                goto Ee;
            }
            if (!($Ym && !empty($BE["\x73\x75\142\x6a\145\x63\x74"]))) {
                goto pr;
            }
            if (is_array($BE["\163\165\142\x6a\x65\143\x74"])) {
                goto dt;
            }
            $rK = $BE["\151\163\x73\165\145\162"];
            goto E4;
            dt:
            $cZ = array();
            foreach ($BE["\163\x75\x62\152\145\143\164"] as $Bl => $h4) {
                if (is_array($h4)) {
                    goto Rx;
                }
                array_unshift($cZ, "{$Bl}\x3d{$h4}");
                goto bX;
                Rx:
                foreach ($h4 as $do) {
                    array_unshift($cZ, "{$Bl}\x3d{$do}");
                    JM:
                }
                GX:
                bX:
                sb:
            }
            UC:
            $rK = implode("\54", $cZ);
            E4:
            $mm = $Go->createElementNS(self::XMLDSIGNS, $fG . "\x58\65\x30\x39\x53\165\x62\x6a\145\143\x74\116\141\155\x65", $rK);
            $fk->appendChild($mm);
            pr:
            if (!($j6 && !empty($BE["\151\x73\x73\x75\145\x72"]) && !empty($BE["\163\145\x72\x69\141\x6c\x4e\x75\x6d\142\x65\x72"]))) {
                goto cA;
            }
            if (is_array($BE["\151\x73\x73\165\145\162"])) {
                goto rd;
            }
            $eA = $BE["\151\163\163\165\145\162"];
            goto uz;
            rd:
            $cZ = array();
            foreach ($BE["\151\x73\163\165\x65\x72"] as $Bl => $h4) {
                array_unshift($cZ, "{$Bl}\75{$h4}");
                Va:
            }
            a6:
            $eA = implode("\x2c", $cZ);
            uz:
            $pO = $Go->createElementNS(self::XMLDSIGNS, $fG . "\x58\65\x30\71\x49\163\163\x75\x65\x72\123\x65\x72\x69\x61\154");
            $fk->appendChild($pO);
            $HI = $Go->createElementNS(self::XMLDSIGNS, $fG . "\x58\65\x30\71\111\163\163\x75\145\162\116\141\x6d\145", $eA);
            $pO->appendChild($HI);
            $HI = $Go->createElementNS(self::XMLDSIGNS, $fG . "\x58\65\60\x39\123\145\x72\151\141\154\x4e\165\155\x62\x65\x72", $BE["\163\145\162\x69\141\x6c\x4e\165\155\142\145\162"]);
            $pO->appendChild($HI);
            cA:
            Ee:
            uM:
            $Pl = $Go->createElementNS(self::XMLDSIGNS, $fG . "\x58\65\60\71\x43\x65\x72\x74\151\x66\151\143\141\164\x65", $x9);
            $fk->appendChild($Pl);
            c1:
        }
        Fl:
    }
    public function add509Cert($HE, $mC = true, $jD = false, $kB = null)
    {
        if (!($fl = $this->getXPathObj())) {
            goto A7;
        }
        self::staticAdd509Cert($this->sigNode, $HE, $mC, $jD, $fl, $kB);
        A7:
    }
    public function appendToKeyInfo($bL)
    {
        $x2 = $this->sigNode;
        $Go = $x2->ownerDocument;
        $fl = $this->getXPathObj();
        if (!empty($fl)) {
            goto Xq;
        }
        $fl = new DOMXPath($x2->ownerDocument);
        $fl->registerNamespace("\x73\145\x63\x64\x73\x69\147", self::XMLDSIGNS);
        Xq:
        $AY = "\x2e\57\163\145\143\x64\x73\151\147\72\113\x65\x79\111\156\x66\x6f";
        $ey = $fl->query($AY, $x2);
        $cQ = $ey->item(0);
        if ($cQ) {
            goto XZ;
        }
        $fG = '';
        $Kg = $x2->lookupPrefix(self::XMLDSIGNS);
        if (empty($Kg)) {
            goto Yg;
        }
        $fG = $Kg . "\72";
        Yg:
        $lA = false;
        $cQ = $Go->createElementNS(self::XMLDSIGNS, $fG . "\113\x65\171\111\x6e\146\157");
        $AY = "\56\57\x73\145\x63\144\x73\x69\x67\72\117\142\152\x65\x63\164";
        $ey = $fl->query($AY, $x2);
        if (!($G4 = $ey->item(0))) {
            goto fr;
        }
        $G4->parentNode->insertBefore($cQ, $G4);
        $lA = true;
        fr:
        if ($lA) {
            goto va;
        }
        $x2->appendChild($cQ);
        va:
        XZ:
        $cQ->appendChild($bL);
        return $cQ;
    }
    public function getValidatedNodes()
    {
        return $this->validatedNodes;
    }
}
