<?php


namespace Drupal\miniorange_saml;

class XPath
{
    const ALPHANUMERIC = "\134\x77\134\x64";
    const NUMERIC = "\x5c\x64";
    const LETTERS = "\x5c\167";
    const EXTENDED_ALPHANUMERIC = "\x5c\167\134\144\x5c\163\x5c\55\137\72\x5c\x2e";
    const SINGLE_QUOTE = "\47";
    const DOUBLE_QUOTE = "\42";
    const ALL_QUOTES = "\x5b\47\x22\x5d";
    public static function filterAttrValue($h4, $mt = self::ALL_QUOTES)
    {
        return preg_replace("\43" . $mt . "\43", '', $h4);
    }
    public static function filterAttrName($HC, $gX = self::EXTENDED_ALPHANUMERIC)
    {
        return preg_replace("\43\x5b\136" . $gX . "\135\43", '', $HC);
    }
}
