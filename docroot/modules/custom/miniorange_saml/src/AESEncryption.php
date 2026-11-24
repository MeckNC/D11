<?php


namespace Drupal\miniorange_saml;

class AESEncryption
{
    public static function encrypt_data($dD, $Bl)
    {
        $Bl = openssl_digest($Bl, "\x73\x68\141\x32\x35\x36");
        $BI = "\x41\x45\123\55\x31\x32\x38\55\103\x42\x43";
        $Rh = openssl_cipher_iv_length($BI);
        $wF = openssl_random_pseudo_bytes($Rh);
        $pk = openssl_encrypt($dD, $BI, $Bl, OPENSSL_RAW_DATA || OPENSSL_ZERO_PADDING, $wF);
        return base64_encode($wF . $pk);
    }
    public static function decrypt_data($dD, $Bl, $BI = "\101\105\123\x2d\61\62\x38\55\x43\x42\x43")
    {
        $PF = '';
        if (!isset($dD)) {
            goto vk;
        }
        $Pr = base64_decode($dD);
        $Bl = openssl_digest($Bl, "\163\x68\141\x32\65\66");
        $Rh = openssl_cipher_iv_length($BI);
        $wF = substr($Pr, 0, $Rh);
        $dD = substr($Pr, $Rh);
        $PF = openssl_decrypt($dD, $BI, $Bl, OPENSSL_RAW_DATA || OPENSSL_ZERO_PADDING, $wF);
        vk:
        return $PF;
    }
}
