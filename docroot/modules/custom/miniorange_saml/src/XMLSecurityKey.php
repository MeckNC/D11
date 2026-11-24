<?php


namespace Drupal\miniorange_saml;

use DOMElement;
use Exception;
class XMLSecurityKey
{
    const TRIPLEDES_CBC = "\150\164\x74\160\72\57\57\167\x77\x77\x2e\167\x33\x2e\157\162\147\x2f\62\x30\60\x31\57\60\64\x2f\170\x6d\154\x65\x6e\x63\x23\164\x72\x69\160\x6c\145\144\x65\163\55\143\x62\143";
    const AES128_CBC = "\150\x74\x74\160\x3a\57\x2f\167\x77\167\56\x77\x33\x2e\157\x72\x67\x2f\62\60\60\61\57\x30\64\x2f\170\x6d\x6c\x65\x6e\143\x23\x61\x65\163\61\62\70\x2d\143\142\143";
    const AES192_CBC = "\150\164\164\160\72\57\x2f\167\167\x77\x2e\x77\63\56\157\x72\x67\57\62\x30\x30\61\57\x30\x34\57\x78\x6d\x6c\x65\156\143\x23\141\x65\x73\61\x39\62\55\x63\x62\143";
    const AES256_CBC = "\150\x74\164\x70\72\x2f\57\x77\167\167\x2e\x77\x33\56\157\x72\147\57\62\x30\60\x31\x2f\x30\64\x2f\170\x6d\x6c\145\x6e\143\43\141\145\x73\x32\x35\x36\55\x63\x62\143";
    const AES128_GCM = "\x68\164\164\160\x3a\x2f\x2f\x77\x77\167\56\167\x33\x2e\157\x72\x67\x2f\62\60\x30\71\57\x78\x6d\154\145\156\143\61\x31\x23\141\x65\163\61\62\x38\x2d\147\143\x6d";
    const AES192_GCM = "\x68\x74\x74\x70\x3a\57\x2f\167\167\167\x2e\167\x33\x2e\157\x72\147\57\x32\60\x30\x39\x2f\x78\155\154\x65\156\x63\x31\61\x23\141\x65\x73\x31\x39\x32\55\x67\x63\x6d";
    const AES256_GCM = "\x68\164\x74\x70\72\57\x2f\167\167\167\56\x77\x33\x2e\x6f\x72\x67\x2f\x32\x30\x30\71\x2f\x78\155\154\145\156\x63\x31\x31\43\x61\x65\163\62\65\x36\55\x67\x63\155";
    const RSA_1_5 = "\x68\164\164\x70\72\x2f\57\x77\x77\x77\56\x77\63\56\157\x72\x67\57\62\x30\x30\61\57\x30\x34\57\170\x6d\154\x65\156\x63\43\x72\x73\x61\x2d\61\x5f\65";
    const RSA_OAEP_MGF1P = "\150\164\164\x70\72\x2f\57\167\167\x77\x2e\x77\x33\56\157\x72\x67\x2f\62\x30\60\61\x2f\x30\x34\57\x78\155\154\145\156\x63\43\x72\163\141\x2d\157\141\145\160\55\x6d\147\x66\x31\160";
    const RSA_OAEP = "\150\x74\x74\160\x3a\57\x2f\167\x77\167\56\167\x33\56\x6f\162\147\57\62\60\x30\71\x2f\x78\155\154\x65\156\143\61\61\43\162\163\141\x2d\157\141\x65\x70";
    const DSA_SHA1 = "\150\164\164\160\x3a\x2f\x2f\167\x77\167\56\x77\63\x2e\157\x72\147\x2f\x32\x30\60\60\57\60\71\x2f\170\155\x6c\x64\163\151\147\43\144\x73\x61\55\x73\150\x61\x31";
    const RSA_SHA1 = "\150\164\x74\x70\x3a\57\57\x77\x77\x77\x2e\167\63\56\157\162\147\x2f\62\60\60\60\57\60\x39\57\x78\x6d\154\x64\163\151\147\x23\162\x73\141\x2d\x73\x68\141\x31";
    const RSA_SHA256 = "\150\164\164\160\x3a\57\57\x77\x77\167\x2e\167\x33\56\157\162\147\x2f\62\60\60\x31\57\x30\64\57\x78\155\x6c\x64\x73\x69\x67\55\x6d\157\x72\x65\x23\x72\x73\141\x2d\163\150\x61\62\65\x36";
    const RSA_SHA384 = "\150\164\x74\160\x3a\x2f\x2f\167\x77\167\x2e\x77\63\56\x6f\x72\147\57\x32\60\x30\61\x2f\60\x34\57\x78\x6d\x6c\x64\163\151\x67\55\x6d\157\x72\x65\x23\x72\163\141\x2d\x73\150\141\63\x38\x34";
    const RSA_SHA512 = "\x68\x74\x74\160\72\x2f\x2f\167\167\167\56\167\63\56\x6f\162\147\57\x32\x30\x30\61\x2f\x30\x34\x2f\x78\155\x6c\x64\163\151\x67\55\x6d\x6f\x72\x65\x23\x72\163\x61\x2d\163\x68\141\65\x31\62";
    const HMAC_SHA1 = "\150\x74\x74\x70\72\57\x2f\x77\167\167\56\167\x33\x2e\157\x72\147\x2f\x32\x30\x30\x30\57\60\71\x2f\x78\x6d\x6c\x64\163\151\147\43\x68\x6d\x61\143\x2d\163\150\x61\61";
    const AUTHTAG_LENGTH = 16;
    private $cryptParams = array();
    public $type = 0;
    public $key = null;
    public $passphrase = '';
    public $iv = null;
    public $name = null;
    public $keyChain = null;
    public $isEncrypted = false;
    public $encryptedCtx = null;
    public $guid = null;
    private $x509Certificate = null;
    private $X509Thumbprint = null;
    public function __construct($xf, $Tu = null)
    {
        switch ($xf) {
            case self::TRIPLEDES_CBC:
                $this->cryptParams["\x6c\151\142\x72\x61\x72\171"] = "\157\160\145\x6e\163\x73\x6c";
                $this->cryptParams["\143\x69\x70\x68\x65\x72"] = "\144\145\x73\x2d\x65\144\x65\x33\55\x63\x62\143";
                $this->cryptParams["\164\171\x70\x65"] = "\163\171\x6d\155\x65\x74\x72\151\x63";
                $this->cryptParams["\155\145\164\150\x6f\144"] = "\x68\x74\164\160\x3a\x2f\57\x77\167\167\x2e\x77\63\x2e\x6f\x72\x67\57\62\x30\x30\x31\57\x30\x34\57\x78\x6d\154\145\x6e\143\43\x74\x72\151\x70\x6c\145\x64\145\x73\x2d\143\x62\143";
                $this->cryptParams["\153\x65\x79\x73\151\x7a\x65"] = 24;
                $this->cryptParams["\142\154\x6f\143\153\163\151\172\145"] = 8;
                goto pV;
            case self::AES128_CBC:
                $this->cryptParams["\x6c\151\x62\162\141\162\x79"] = "\x6f\x70\x65\156\x73\x73\x6c";
                $this->cryptParams["\143\151\160\x68\x65\162"] = "\x61\145\x73\55\61\62\70\x2d\143\x62\143";
                $this->cryptParams["\x74\171\160\145"] = "\x73\171\x6d\x6d\145\164\x72\151\x63";
                $this->cryptParams["\x6d\x65\x74\x68\157\144"] = "\150\164\164\x70\x3a\57\57\167\167\x77\56\x77\63\x2e\x6f\162\x67\57\x32\x30\60\x31\x2f\x30\64\x2f\170\x6d\154\145\156\x63\43\x61\145\x73\x31\x32\x38\55\x63\x62\x63";
                $this->cryptParams["\153\145\x79\x73\151\x7a\145"] = 16;
                $this->cryptParams["\142\x6c\157\x63\x6b\x73\151\172\145"] = 16;
                goto pV;
            case self::AES192_CBC:
                $this->cryptParams["\154\x69\x62\162\141\x72\171"] = "\157\x70\145\x6e\x73\x73\154";
                $this->cryptParams["\143\151\x70\x68\145\x72"] = "\x61\145\x73\55\x31\71\62\x2d\x63\x62\143";
                $this->cryptParams["\x74\x79\x70\145"] = "\x73\171\155\x6d\145\x74\x72\x69\x63";
                $this->cryptParams["\x6d\x65\164\x68\x6f\144"] = "\x68\x74\164\x70\72\x2f\57\167\167\167\x2e\167\63\x2e\157\x72\x67\x2f\62\x30\x30\x31\x2f\60\x34\x2f\x78\155\154\x65\156\x63\x23\141\x65\163\61\x39\62\x2d\x63\142\143";
                $this->cryptParams["\153\145\x79\x73\151\x7a\x65"] = 24;
                $this->cryptParams["\x62\x6c\x6f\143\x6b\x73\151\x7a\145"] = 16;
                goto pV;
            case self::AES256_CBC:
                $this->cryptParams["\154\x69\142\x72\x61\162\x79"] = "\x6f\x70\145\156\x73\x73\154";
                $this->cryptParams["\x63\x69\160\x68\145\x72"] = "\141\145\x73\55\62\65\x36\55\143\142\143";
                $this->cryptParams["\x74\x79\160\x65"] = "\x73\x79\x6d\x6d\145\x74\x72\151\143";
                $this->cryptParams["\x6d\145\164\150\x6f\x64"] = "\150\x74\x74\x70\x3a\57\57\x77\167\x77\x2e\167\x33\56\x6f\x72\x67\x2f\62\60\60\61\x2f\60\x34\57\170\x6d\154\145\156\x63\43\141\145\x73\62\65\x36\x2d\x63\142\143";
                $this->cryptParams["\153\145\x79\163\x69\172\145"] = 32;
                $this->cryptParams["\142\x6c\157\143\x6b\x73\151\172\x65"] = 16;
                goto pV;
            case self::AES128_GCM:
                $this->cryptParams["\154\x69\x62\162\x61\162\171"] = "\x6f\160\145\x6e\163\x73\154";
                $this->cryptParams["\x63\x69\x70\x68\145\x72"] = "\x61\145\163\55\61\62\x38\x2d\147\143\155";
                $this->cryptParams["\164\171\160\145"] = "\x73\x79\155\x6d\x65\x74\x72\x69\143";
                $this->cryptParams["\x6d\x65\164\x68\x6f\x64"] = "\x68\164\x74\x70\x3a\57\x2f\x77\x77\x77\56\x77\x33\x2e\157\x72\x67\57\x32\60\x30\x39\57\x78\155\x6c\145\x6e\143\x31\x31\x23\x61\x65\x73\x31\62\x38\55\x67\143\155";
                $this->cryptParams["\153\x65\x79\x73\151\x7a\x65"] = 16;
                $this->cryptParams["\x62\154\x6f\143\x6b\163\x69\x7a\x65"] = 16;
                goto pV;
            case self::AES192_GCM:
                $this->cryptParams["\154\x69\x62\162\x61\162\x79"] = "\x6f\x70\145\156\x73\x73\154";
                $this->cryptParams["\x63\x69\160\x68\x65\x72"] = "\x61\145\x73\55\61\71\62\x2d\x67\143\155";
                $this->cryptParams["\164\171\x70\x65"] = "\x73\171\x6d\x6d\145\x74\x72\x69\143";
                $this->cryptParams["\x6d\145\164\x68\x6f\x64"] = "\x68\x74\x74\160\x3a\x2f\x2f\x77\167\x77\x2e\167\63\x2e\x6f\x72\147\x2f\62\60\x30\x39\x2f\170\155\154\145\x6e\143\x31\x31\43\141\x65\163\x31\x39\62\55\147\143\x6d";
                $this->cryptParams["\x6b\x65\x79\x73\x69\172\x65"] = 24;
                $this->cryptParams["\x62\x6c\x6f\x63\x6b\x73\151\x7a\x65"] = 16;
                goto pV;
            case self::AES256_GCM:
                $this->cryptParams["\154\151\x62\162\x61\x72\x79"] = "\157\x70\x65\156\163\163\x6c";
                $this->cryptParams["\143\x69\160\150\145\x72"] = "\141\145\163\55\x32\x35\x36\x2d\147\x63\x6d";
                $this->cryptParams["\x74\x79\160\x65"] = "\x73\171\x6d\155\x65\164\x72\x69\143";
                $this->cryptParams["\x6d\x65\164\x68\157\x64"] = "\x68\x74\x74\x70\x3a\x2f\x2f\167\x77\167\x2e\167\x33\x2e\x6f\162\147\57\62\x30\x30\x39\57\x78\155\154\145\x6e\143\61\x31\43\x61\x65\163\62\65\x36\x2d\147\x63\x6d";
                $this->cryptParams["\153\145\x79\163\151\x7a\145"] = 32;
                $this->cryptParams["\x62\154\157\x63\153\x73\151\x7a\x65"] = 16;
                goto pV;
            case self::RSA_1_5:
                $this->cryptParams["\154\151\x62\x72\141\162\x79"] = "\157\x70\x65\x6e\163\163\x6c";
                $this->cryptParams["\x70\141\144\x64\x69\156\x67"] = OPENSSL_PKCS1_PADDING;
                $this->cryptParams["\155\x65\164\x68\x6f\144"] = "\x68\164\x74\x70\x3a\57\57\167\x77\x77\56\167\x33\56\x6f\x72\x67\x2f\x32\x30\60\61\57\60\x34\x2f\x78\155\154\145\x6e\143\x23\162\163\141\x2d\x31\137\65";
                if (!(is_array($Tu) && !empty($Tu["\x74\x79\160\x65"]))) {
                    goto Ra;
                }
                if (!($Tu["\164\171\x70\145"] == "\160\165\142\x6c\151\143" || $Tu["\x74\x79\160\x65"] == "\160\x72\151\x76\141\164\145")) {
                    goto L4;
                }
                $this->cryptParams["\164\171\x70\145"] = $Tu["\x74\x79\x70\x65"];
                goto pV;
                L4:
                Ra:
                throw new Exception("\x43\x65\162\x74\151\146\x69\x63\x61\164\145\40\42\164\x79\160\x65\42\x20\50\160\x72\151\x76\x61\x74\145\57\x70\x75\x62\x6c\x69\x63\x29\40\x6d\165\x73\164\x20\x62\145\40\160\x61\163\x73\145\144\x20\166\151\x61\x20\160\x61\162\141\155\145\x74\x65\162\163");
            case self::RSA_OAEP_MGF1P:
                $this->cryptParams["\x6c\x69\x62\162\x61\x72\x79"] = "\x6f\x70\x65\156\x73\163\x6c";
                $this->cryptParams["\160\x61\x64\144\151\x6e\x67"] = OPENSSL_PKCS1_OAEP_PADDING;
                $this->cryptParams["\155\x65\164\150\x6f\x64"] = "\150\164\164\160\72\57\x2f\x77\167\x77\56\x77\63\x2e\157\162\x67\57\x32\60\60\61\57\x30\x34\57\x78\x6d\x6c\145\x6e\x63\x23\x72\163\x61\55\157\x61\x65\x70\x2d\155\147\146\61\160";
                $this->cryptParams["\x68\x61\163\x68"] = null;
                if (!(is_array($Tu) && !empty($Tu["\164\171\160\145"]))) {
                    goto z_;
                }
                if (!($Tu["\x74\x79\x70\x65"] == "\160\x75\142\154\151\143" || $Tu["\x74\x79\x70\x65"] == "\x70\x72\x69\x76\x61\x74\x65")) {
                    goto XV;
                }
                $this->cryptParams["\x74\x79\x70\x65"] = $Tu["\164\x79\160\145"];
                goto pV;
                XV:
                z_:
                throw new Exception("\103\145\162\x74\x69\146\x69\x63\141\164\145\40\42\164\x79\x70\x65\42\40\50\160\162\151\166\x61\x74\x65\57\x70\x75\x62\x6c\151\143\x29\40\x6d\x75\163\x74\40\142\145\40\160\141\163\x73\145\144\x20\166\x69\141\x20\160\x61\162\x61\155\145\164\145\x72\163");
            case self::RSA_OAEP:
                $this->cryptParams["\x6c\151\142\162\141\x72\171"] = "\x6f\160\x65\x6e\x73\163\x6c";
                $this->cryptParams["\x70\x61\x64\x64\151\x6e\x67"] = OPENSSL_PKCS1_OAEP_PADDING;
                $this->cryptParams["\x6d\x65\x74\x68\157\x64"] = "\x68\164\164\160\x3a\57\57\167\x77\x77\56\x77\63\x2e\x6f\x72\147\x2f\x32\x30\60\71\57\170\155\x6c\x65\156\143\61\x31\x23\162\x73\x61\55\x6f\x61\x65\x70";
                $this->cryptParams["\150\141\163\150"] = "\150\x74\164\160\72\x2f\x2f\x77\167\167\x2e\167\63\x2e\x6f\x72\147\x2f\x32\60\x30\x39\x2f\170\x6d\x6c\x65\x6e\x63\61\x31\x23\x6d\x67\x66\61\163\x68\x61\x31";
                if (!(is_array($Tu) && !empty($Tu["\164\x79\x70\x65"]))) {
                    goto gC;
                }
                if (!($Tu["\x74\171\x70\x65"] == "\x70\165\142\x6c\151\143" || $Tu["\x74\x79\160\145"] == "\160\x72\x69\x76\x61\164\x65")) {
                    goto CC;
                }
                $this->cryptParams["\164\171\x70\145"] = $Tu["\164\x79\160\145"];
                goto pV;
                CC:
                gC:
                throw new Exception("\103\145\162\x74\x69\x66\151\143\141\164\x65\40\x22\164\171\160\145\x22\40\x28\x70\162\151\x76\x61\x74\145\x2f\x70\165\142\154\151\143\x29\40\x6d\165\x73\164\40\x62\x65\40\x70\141\x73\163\145\144\x20\166\x69\x61\40\x70\x61\162\x61\155\x65\164\145\162\163");
            case self::RSA_SHA1:
                $this->cryptParams["\x6c\x69\142\x72\x61\x72\171"] = "\157\160\145\156\163\x73\x6c";
                $this->cryptParams["\x6d\x65\164\150\x6f\x64"] = "\150\164\164\x70\x3a\57\x2f\x77\x77\167\x2e\x77\x33\x2e\157\162\147\57\x32\60\x30\x30\x2f\x30\71\57\x78\x6d\154\144\163\151\147\x23\162\163\x61\x2d\x73\150\x61\61";
                $this->cryptParams["\160\x61\144\144\x69\x6e\x67"] = OPENSSL_PKCS1_PADDING;
                if (!(is_array($Tu) && !empty($Tu["\164\171\160\145"]))) {
                    goto cx;
                }
                if (!($Tu["\x74\x79\x70\x65"] == "\x70\165\x62\x6c\151\143" || $Tu["\164\x79\x70\x65"] == "\x70\x72\x69\166\x61\x74\145")) {
                    goto jN;
                }
                $this->cryptParams["\x74\171\x70\x65"] = $Tu["\x74\x79\160\x65"];
                goto pV;
                jN:
                cx:
                throw new Exception("\x43\145\x72\164\151\146\151\x63\x61\164\145\40\42\x74\x79\x70\x65\42\x20\x28\x70\162\x69\x76\141\164\x65\x2f\160\x75\142\x6c\x69\143\x29\x20\x6d\165\163\x74\x20\x62\145\40\x70\141\163\x73\x65\x64\x20\x76\151\141\x20\x70\141\162\141\155\x65\164\x65\x72\163");
            case self::RSA_SHA256:
                $this->cryptParams["\154\x69\142\x72\141\162\x79"] = "\157\160\x65\156\x73\x73\x6c";
                $this->cryptParams["\155\x65\x74\x68\x6f\x64"] = "\150\164\x74\160\x3a\57\x2f\x77\x77\x77\x2e\x77\x33\x2e\157\x72\147\x2f\x32\60\x30\61\57\x30\x34\57\x78\155\154\x64\163\151\147\x2d\155\x6f\x72\145\43\x72\x73\141\x2d\x73\150\141\x32\x35\66";
                $this->cryptParams["\x70\141\x64\144\151\x6e\147"] = OPENSSL_PKCS1_PADDING;
                $this->cryptParams["\144\x69\147\145\x73\x74"] = "\123\x48\x41\62\65\66";
                if (!(is_array($Tu) && !empty($Tu["\164\x79\x70\145"]))) {
                    goto NB;
                }
                if (!($Tu["\164\171\x70\145"] == "\x70\165\x62\x6c\151\x63" || $Tu["\164\171\x70\145"] == "\x70\162\x69\166\141\x74\x65")) {
                    goto ak;
                }
                $this->cryptParams["\164\x79\x70\x65"] = $Tu["\164\171\x70\x65"];
                goto pV;
                ak:
                NB:
                throw new Exception("\103\145\x72\164\x69\x66\151\143\141\x74\x65\x20\x22\x74\171\160\x65\x22\40\50\x70\162\151\166\x61\164\x65\x2f\160\165\142\x6c\x69\x63\x29\x20\155\x75\x73\164\40\142\145\40\160\x61\x73\163\x65\144\40\166\x69\x61\40\160\141\162\x61\x6d\145\x74\x65\162\163");
            case self::RSA_SHA384:
                $this->cryptParams["\154\151\x62\x72\x61\162\x79"] = "\x6f\x70\145\x6e\163\163\154";
                $this->cryptParams["\x6d\145\164\x68\157\144"] = "\150\x74\x74\x70\72\57\x2f\167\x77\167\x2e\167\x33\x2e\157\x72\147\57\x32\60\60\61\x2f\60\x34\57\170\155\154\x64\163\x69\x67\55\x6d\157\x72\x65\43\162\163\x61\x2d\163\150\141\63\70\64";
                $this->cryptParams["\x70\x61\x64\x64\151\x6e\147"] = OPENSSL_PKCS1_PADDING;
                $this->cryptParams["\144\x69\147\145\163\x74"] = "\123\110\101\63\70\64";
                if (!(is_array($Tu) && !empty($Tu["\x74\x79\160\145"]))) {
                    goto AO;
                }
                if (!($Tu["\x74\171\160\145"] == "\160\165\142\x6c\151\143" || $Tu["\x74\x79\160\x65"] == "\160\x72\151\166\141\164\145")) {
                    goto vX;
                }
                $this->cryptParams["\x74\171\160\x65"] = $Tu["\164\x79\160\x65"];
                goto pV;
                vX:
                AO:
                throw new Exception("\x43\145\x72\164\x69\146\151\143\141\164\145\x20\x22\164\171\160\x65\42\x20\x28\160\x72\x69\x76\x61\164\x65\x2f\x70\165\x62\x6c\151\x63\51\40\x6d\165\163\164\40\x62\145\x20\160\141\x73\x73\145\x64\x20\x76\x69\x61\x20\x70\x61\x72\x61\x6d\145\164\145\x72\x73");
            case self::RSA_SHA512:
                $this->cryptParams["\x6c\151\142\162\141\x72\x79"] = "\157\x70\145\x6e\163\x73\x6c";
                $this->cryptParams["\x6d\145\164\150\x6f\144"] = "\150\164\x74\160\x3a\57\57\x77\x77\x77\x2e\x77\x33\56\157\162\147\57\x32\x30\x30\61\x2f\60\64\x2f\x78\x6d\154\144\x73\151\x67\55\x6d\157\162\x65\43\x72\x73\141\x2d\x73\150\x61\65\61\x32";
                $this->cryptParams["\160\141\x64\x64\x69\x6e\x67"] = OPENSSL_PKCS1_PADDING;
                $this->cryptParams["\x64\151\x67\145\163\x74"] = "\123\x48\101\x35\61\x32";
                if (!(is_array($Tu) && !empty($Tu["\164\171\160\x65"]))) {
                    goto US;
                }
                if (!($Tu["\164\171\160\145"] == "\160\165\x62\154\x69\143" || $Tu["\164\x79\x70\145"] == "\x70\162\151\x76\141\x74\145")) {
                    goto XN;
                }
                $this->cryptParams["\x74\x79\x70\145"] = $Tu["\164\171\x70\x65"];
                goto pV;
                XN:
                US:
                throw new Exception("\103\x65\x72\164\151\x66\151\x63\x61\x74\x65\40\x22\x74\171\x70\x65\x22\40\x28\160\162\151\x76\141\x74\x65\x2f\x70\165\x62\x6c\151\x63\x29\x20\155\165\163\x74\40\142\x65\x20\160\141\x73\x73\145\144\40\166\x69\141\x20\x70\141\162\141\x6d\145\164\145\162\x73");
            case self::HMAC_SHA1:
                $this->cryptParams["\154\x69\x62\x72\141\x72\x79"] = $xf;
                $this->cryptParams["\155\x65\164\150\x6f\144"] = "\150\x74\164\x70\x3a\x2f\57\x77\x77\167\56\x77\63\56\x6f\162\147\57\x32\60\x30\x30\57\x30\x39\57\x78\x6d\x6c\144\163\x69\x67\43\x68\155\141\x63\x2d\163\x68\141\61";
                goto pV;
            default:
                throw new Exception("\111\x6e\166\141\154\151\144\x20\x4b\145\x79\x20\124\171\160\145");
        }
        Ot:
        pV:
        $this->type = $xf;
    }
    public function getSymmetricKeySize()
    {
        if (isset($this->cryptParams["\153\145\171\163\x69\172\x65"])) {
            goto rT;
        }
        return null;
        rT:
        return $this->cryptParams["\153\x65\171\163\x69\172\145"];
    }
    public function generateSessionKey()
    {
        if (isset($this->cryptParams["\x6b\145\x79\x73\151\172\145"])) {
            goto rt;
        }
        throw new Exception("\125\x6e\x6b\156\x6f\x77\x6e\40\x6b\145\x79\40\163\151\x7a\x65\x20\x66\157\162\40\x74\171\x70\x65\x20\x22" . $this->type . "\42\56");
        rt:
        $Sb = $this->cryptParams["\153\145\x79\163\x69\172\145"];
        $Bl = openssl_random_pseudo_bytes($Sb);
        if (!($this->type === self::TRIPLEDES_CBC)) {
            goto Dn;
        }
        $FA = 0;
        Jw:
        if (!($FA < strlen($Bl))) {
            goto FP;
        }
        $o2 = ord($Bl[$FA]) & 0xfe;
        $zn = 1;
        $GN = 1;
        os:
        if (!($GN < 8)) {
            goto qb;
        }
        $zn ^= $o2 >> $GN & 1;
        vc:
        $GN++;
        goto os;
        qb:
        $o2 |= $zn;
        $Bl[$FA] = chr($o2);
        vJ:
        $FA++;
        goto Jw;
        FP:
        Dn:
        $this->key = $Bl;
        return $Bl;
    }
    public static function getRawThumbprint($HE)
    {
        $Xg = explode("\xa", $HE);
        $dD = '';
        $MX = false;
        foreach ($Xg as $h2) {
            if (!$MX) {
                goto nB;
            }
            if (!(strncmp($h2, "\x2d\55\55\55\x2d\x45\x4e\104\40\103\105\x52\124\x49\106\x49\103\101\x54\105", 20) == 0)) {
                goto vb;
            }
            goto cm;
            vb:
            $dD .= trim($h2);
            goto qf;
            nB:
            if (!(strncmp($h2, "\x2d\x2d\55\55\x2d\102\x45\x47\x49\116\x20\103\x45\122\124\111\106\111\x43\101\x54\x45", 22) == 0)) {
                goto EP;
            }
            $MX = true;
            EP:
            qf:
            qk:
        }
        cm:
        if (empty($dD)) {
            goto hf;
        }
        return strtolower(sha1(base64_decode($dD)));
        hf:
        return null;
    }
    public function loadKey($Bl, $aD = false, $uM = false)
    {
        if ($aD) {
            goto ZT;
        }
        $this->key = $Bl;
        goto pT;
        ZT:
        $this->key = file_get_contents($Bl);
        pT:
        if ($uM) {
            goto Q8;
        }
        $this->x509Certificate = null;
        goto pC;
        Q8:
        $this->key = openssl_x509_read($this->key);
        openssl_x509_export($this->key, $xw);
        $this->x509Certificate = $xw;
        $this->key = $xw;
        pC:
        if (!($this->cryptParams["\154\x69\x62\x72\141\x72\x79"] == "\157\160\145\x6e\x73\163\154")) {
            goto EH;
        }
        switch ($this->cryptParams["\164\171\160\x65"]) {
            case "\x70\165\142\154\x69\x63":
                if (!$uM) {
                    goto Jc;
                }
                $this->X509Thumbprint = self::getRawThumbprint($this->key);
                Jc:
                $this->key = openssl_get_publickey($this->key);
                if ($this->key) {
                    goto D8;
                }
                throw new Exception("\x55\x6e\x61\x62\154\x65\40\x74\157\x20\145\x78\164\x72\x61\x63\x74\x20\160\x75\x62\x6c\x69\x63\40\x6b\x65\171");
                D8:
                goto H8;
            case "\x70\x72\x69\x76\141\164\x65":
                $this->key = openssl_get_privatekey($this->key, $this->passphrase);
                goto H8;
            case "\163\171\155\155\145\x74\x72\151\143":
                if (!(strlen($this->key) < $this->cryptParams["\x6b\145\171\163\x69\172\x65"])) {
                    goto PS;
                }
                throw new Exception("\x4b\x65\x79\40\155\x75\x73\x74\40\143\x6f\156\164\141\x69\x6e\x20\141\164\x20\x6c\145\141\163\164\40" . $this->cryptParams["\153\x65\x79\x73\x69\x7a\x65"] . "\x20\143\150\x61\x72\x61\143\x74\x65\162\x73\40\x66\157\x72\40\x74\150\x69\163\x20\x63\x69\160\150\145\162\54\40\143\x6f\x6e\x74\141\x69\156\x73\40" . strlen($this->key));
                PS:
                goto H8;
            default:
                throw new Exception("\x55\x6e\x6b\156\x6f\167\156\x20\164\171\x70\x65");
        }
        ND:
        H8:
        EH:
    }
    private function padISO10126($dD, $j4)
    {
        if (!($j4 > 256)) {
            goto g0;
        }
        throw new Exception("\x42\x6c\157\143\153\x20\x73\x69\x7a\x65\40\150\151\x67\150\145\x72\40\x74\150\141\x6e\x20\x32\65\x36\x20\x6e\x6f\x74\40\141\x6c\154\x6f\167\x65\144");
        g0:
        $CI = $j4 - strlen($dD) % $j4;
        $eL = chr($CI);
        return $dD . str_repeat($eL, $CI);
    }
    private function unpadISO10126($dD)
    {
        $CI = substr($dD, -1);
        $Y0 = ord($CI);
        return substr($dD, 0, -$Y0);
    }
    private function encryptSymmetric($dD)
    {
        $this->iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($this->cryptParams["\x63\x69\160\150\145\162"]));
        $bc = null;
        if (in_array($this->cryptParams["\x63\x69\160\x68\145\162"], ["\x61\x65\x73\55\61\x32\70\x2d\x67\x63\x6d", "\x61\145\x73\x2d\61\x39\x32\x2d\x67\x63\155", "\141\145\163\x2d\62\x35\66\x2d\x67\143\155"])) {
            goto NT;
        }
        $dD = $this->padISO10126($dD, $this->cryptParams["\x62\154\157\143\x6b\x73\151\x7a\x65"]);
        $Pa = openssl_encrypt($dD, $this->cryptParams["\x63\151\x70\x68\145\x72"], $this->key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $this->iv);
        goto M8;
        NT:
        if (!(version_compare(PHP_VERSION, "\67\x2e\x31\56\x30") < 0)) {
            goto nH;
        }
        throw new Exception("\x50\110\120\40\67\56\x31\56\60\40\x69\163\40\162\145\x71\165\x69\162\145\144\x20\x74\157\x20\165\163\145\x20\101\105\x53\x20\x47\103\115\40\x61\x6c\147\x6f\162\151\164\150\155\163");
        nH:
        $bc = openssl_random_pseudo_bytes(self::AUTHTAG_LENGTH);
        $Pa = openssl_encrypt($dD, $this->cryptParams["\x63\x69\160\150\145\x72"], $this->key, OPENSSL_RAW_DATA, $this->iv, $bc);
        M8:
        if (!(false === $Pa)) {
            goto ck;
        }
        throw new Exception("\106\x61\151\154\165\162\x65\x20\145\156\x63\162\x79\160\164\x69\x6e\147\40\x44\x61\164\141\x20\50\x6f\x70\145\156\x73\163\154\40\x73\171\155\155\145\x74\162\x69\x63\51\40\55\40" . openssl_error_string());
        ck:
        return $this->iv . $Pa . $bc;
    }
    private function decryptSymmetric($dD)
    {
        $Oa = openssl_cipher_iv_length($this->cryptParams["\x63\151\x70\150\145\162"]);
        $this->iv = substr($dD, 0, $Oa);
        $dD = substr($dD, $Oa);
        $bc = null;
        if (in_array($this->cryptParams["\143\151\160\x68\145\x72"], ["\x61\x65\x73\x2d\x31\62\70\x2d\x67\143\x6d", "\141\145\163\x2d\61\x39\62\55\x67\143\x6d", "\x61\x65\163\x2d\x32\x35\x36\55\147\x63\x6d"])) {
            goto NS;
        }
        $Xc = openssl_decrypt($dD, $this->cryptParams["\143\151\x70\150\x65\162"], $this->key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $this->iv);
        goto wa;
        NS:
        if (!(version_compare(PHP_VERSION, "\x37\56\x31\x2e\x30") < 0)) {
            goto py;
        }
        throw new Exception("\x50\110\x50\40\67\56\x31\56\x30\x20\151\x73\x20\162\x65\x71\x75\x69\162\x65\x64\x20\164\x6f\40\x75\x73\145\40\101\105\123\40\x47\103\115\x20\141\154\x67\x6f\x72\151\164\x68\155\x73");
        py:
        $zH = 0 - self::AUTHTAG_LENGTH;
        $bc = substr($dD, $zH);
        $dD = substr($dD, 0, $zH);
        $Xc = openssl_decrypt($dD, $this->cryptParams["\x63\151\160\x68\145\162"], $this->key, OPENSSL_RAW_DATA, $this->iv, $bc);
        wa:
        if (!(false === $Xc)) {
            goto v3;
        }
        throw new Exception("\106\141\x69\154\x75\x72\x65\x20\144\145\143\x72\x79\x70\164\151\x6e\x67\x20\x44\141\164\x61\40\50\x6f\x70\145\x6e\163\163\154\x20\163\x79\155\x6d\x65\164\162\151\143\51\x20\x2d\40" . openssl_error_string());
        v3:
        return null !== $bc ? $Xc : $this->unpadISO10126($Xc);
    }
    private function encryptPublic($dD)
    {
        if (openssl_public_encrypt($dD, $Pa, $this->key, $this->cryptParams["\160\141\144\x64\151\x6e\x67"])) {
            goto X_;
        }
        throw new Exception("\106\x61\x69\x6c\165\x72\145\x20\145\x6e\143\x72\x79\x70\164\x69\156\147\x20\104\x61\164\141\x20\50\157\160\x65\156\x73\163\x6c\40\x70\165\142\x6c\x69\x63\x29\x20\x2d\x20" . openssl_error_string());
        X_:
        return $Pa;
    }
    private function decryptPublic($dD)
    {
        if (openssl_public_decrypt($dD, $Xc, $this->key, $this->cryptParams["\160\x61\x64\144\x69\x6e\147"])) {
            goto bE;
        }
        throw new Exception("\106\141\x69\154\165\162\145\x20\144\x65\143\x72\x79\x70\164\x69\x6e\x67\x20\x44\x61\164\x61\x20\50\x6f\160\x65\156\163\163\154\x20\160\165\x62\x6c\151\x63\x29\x20\x2d\40" . openssl_error_string());
        bE:
        return $Xc;
    }
    private function encryptPrivate($dD)
    {
        if (openssl_private_encrypt($dD, $Pa, $this->key, $this->cryptParams["\x70\141\144\x64\x69\156\147"])) {
            goto tl;
        }
        throw new Exception("\x46\x61\x69\x6c\165\x72\x65\x20\145\x6e\143\x72\x79\160\164\151\x6e\x67\40\x44\141\164\141\x20\x28\157\x70\x65\156\x73\163\x6c\x20\x70\162\x69\x76\x61\x74\x65\x29\x20\x2d\40" . openssl_error_string());
        tl:
        return $Pa;
    }
    private function decryptPrivate($dD)
    {
        if (openssl_private_decrypt($dD, $Xc, $this->key, $this->cryptParams["\160\x61\x64\x64\151\156\147"])) {
            goto zf;
        }
        throw new Exception("\x46\141\x69\x6c\x75\x72\145\x20\144\145\x63\x72\x79\160\x74\151\156\147\x20\104\141\164\x61\40\x28\157\x70\145\156\163\x73\x6c\40\x70\x72\x69\166\x61\164\x65\x29\40\55\40" . openssl_error_string());
        zf:
        return $Xc;
    }
    private function signOpenSSL($dD)
    {
        $lP = OPENSSL_ALGO_SHA1;
        if (empty($this->cryptParams["\144\151\147\x65\163\x74"])) {
            goto ud;
        }
        $lP = $this->cryptParams["\144\151\147\x65\x73\x74"];
        ud:
        if (openssl_sign($dD, $Lg, $this->key, $lP)) {
            goto p7;
        }
        throw new Exception("\x46\141\x69\154\x75\162\145\x20\x53\x69\x67\156\151\x6e\x67\40\104\141\x74\x61\x3a\x20" . openssl_error_string() . "\40\x2d\40" . $lP);
        p7:
        return $Lg;
    }
    private function verifyOpenSSL($dD, $Lg)
    {
        $lP = OPENSSL_ALGO_SHA1;
        if (empty($this->cryptParams["\144\x69\147\145\x73\x74"])) {
            goto uV;
        }
        $lP = $this->cryptParams["\x64\x69\147\145\x73\x74"];
        uV:
        return openssl_verify($dD, $Lg, $this->key, $lP);
    }
    public function encryptData($dD)
    {
        if (!($this->cryptParams["\x6c\x69\142\x72\x61\162\x79"] === "\x6f\x70\145\x6e\x73\163\154")) {
            goto TM;
        }
        switch ($this->cryptParams["\x74\171\160\145"]) {
            case "\163\x79\155\155\145\164\x72\x69\x63":
                return $this->encryptSymmetric($dD);
            case "\x70\165\142\154\x69\143":
                return $this->encryptPublic($dD);
            case "\x70\x72\x69\x76\x61\x74\x65":
                return $this->encryptPrivate($dD);
        }
        jk:
        Ij:
        TM:
    }
    public function decryptData($dD)
    {
        if (!($this->cryptParams["\x6c\151\x62\162\141\162\x79"] === "\x6f\x70\x65\x6e\163\163\154")) {
            goto DH;
        }
        switch ($this->cryptParams["\x74\x79\x70\x65"]) {
            case "\x73\171\155\155\145\164\162\151\x63":
                return $this->decryptSymmetric($dD);
            case "\160\165\142\x6c\151\143":
                return $this->decryptPublic($dD);
            case "\160\x72\x69\166\x61\x74\145":
                return $this->decryptPrivate($dD);
        }
        mk:
        HN:
        DH:
    }
    public function signData($dD)
    {
        switch ($this->cryptParams["\154\x69\142\x72\141\x72\x79"]) {
            case "\157\160\x65\156\x73\163\x6c":
                return $this->signOpenSSL($dD);
            case self::HMAC_SHA1:
                return hash_hmac("\x73\x68\x61\x31", $dD, $this->key, true);
        }
        Vz:
        Fi:
    }
    public function verifySignature($dD, $Lg)
    {
        switch ($this->cryptParams["\154\151\x62\162\x61\x72\x79"]) {
            case "\157\160\x65\156\x73\x73\154":
                return $this->verifyOpenSSL($dD, $Lg);
            case self::HMAC_SHA1:
                $Lc = hash_hmac("\163\150\141\x31", $dD, $this->key, true);
                return strcmp($Lg, $Lc) == 0;
        }
        LY:
        lJ:
    }
    public function getAlgorith()
    {
        return $this->getAlgorithm();
    }
    public function getAlgorithm()
    {
        return $this->cryptParams["\155\145\164\150\157\x64"];
    }
    public static function makeAsnSegment($xf, $EB)
    {
        switch ($xf) {
            case 0x2:
                if (!(ord($EB) > 0x7f)) {
                    goto h2;
                }
                $EB = chr(0) . $EB;
                h2:
                goto oc;
            case 0x3:
                $EB = chr(0) . $EB;
                goto oc;
        }
        FF:
        oc:
        $xK = strlen($EB);
        if ($xK < 128) {
            goto mp;
        }
        if ($xK < 0x100) {
            goto eJ;
        }
        if ($xK < 0x10000) {
            goto q_;
        }
        $pZ = null;
        goto DG;
        q_:
        $pZ = sprintf("\x25\143\45\143\x25\143\45\143\45\163", $xf, 0x82, $xK / 0x100, $xK % 0x100, $EB);
        DG:
        goto Dd;
        eJ:
        $pZ = sprintf("\45\x63\x25\x63\45\x63\45\x73", $xf, 0x81, $xK, $EB);
        Dd:
        goto xs;
        mp:
        $pZ = sprintf("\x25\x63\45\x63\45\x73", $xf, $xK, $EB);
        xs:
        return $pZ;
    }
    public static function convertRSA($qr, $Mq)
    {
        $la = self::makeAsnSegment(0x2, $Mq);
        $jM = self::makeAsnSegment(0x2, $qr);
        $XI = self::makeAsnSegment(0x30, $jM . $la);
        $rq = self::makeAsnSegment(0x3, $XI);
        $Ht = pack("\110\x2a", "\x33\x30\60\x44\60\x36\60\71\x32\101\x38\66\x34\x38\x38\x36\106\x37\60\104\x30\x31\60\61\60\x31\x30\65\60\60");
        $u0 = self::makeAsnSegment(0x30, $Ht . $rq);
        $ZX = base64_encode($u0);
        $RU = "\x2d\55\55\55\55\x42\x45\107\x49\116\40\x50\125\x42\114\x49\103\40\113\105\131\x2d\x2d\x2d\55\x2d\12";
        $zH = 0;
        rj:
        if (!($MR = substr($ZX, $zH, 64))) {
            goto z9;
        }
        $RU = $RU . $MR . "\xa";
        $zH += 64;
        goto rj;
        z9:
        return $RU . "\55\55\x2d\55\x2d\105\x4e\x44\40\120\x55\102\x4c\x49\x43\x20\x4b\x45\x59\55\x2d\55\55\55\12";
    }
    public function serializeKey($zG)
    {
    }
    public function getX509Certificate()
    {
        return $this->x509Certificate;
    }
    public function getX509Thumbprint()
    {
        return $this->X509Thumbprint;
    }
    public static function fromEncryptedKeyElement(DOMElement $MZ)
    {
        $Ya = new XMLSecEnc();
        $Ya->setNode($MZ);
        if ($Zg = $Ya->locateKey()) {
            goto bD;
        }
        throw new Exception("\x55\x6e\x61\142\x6c\145\x20\164\x6f\x20\x6c\157\143\x61\x74\x65\40\141\154\147\157\162\x69\x74\150\155\x20\146\x6f\162\40\x74\150\x69\163\x20\x45\x6e\143\x72\x79\160\x74\145\x64\40\113\145\x79");
        bD:
        $Zg->isEncrypted = true;
        $Zg->encryptedCtx = $Ya;
        XMLSecEnc::staticLocateKeyInfo($Zg, $MZ);
        return $Zg;
    }
}
