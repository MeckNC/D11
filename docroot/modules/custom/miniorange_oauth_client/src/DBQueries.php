<?php


namespace Drupal\miniorange_oauth_client;

use Drupal;
class DBQueries
{
    public static function get_app_from_db()
    {
        return Drupal::service("\145\156\x74\151\x74\171\137\164\171\160\145\x2e\155\x61\x6e\x61\x67\145\162")->getStorage("\143\x6c\151\x65\x6e\164\x5f\x63\157\156\146\x69\147")->hasData();
    }
    public static function getAppValuesFromAppName($zg) : ?Drupal\miniorange_oauth_client\Entity\ClientConfig
    {
        return Drupal::service("\145\156\164\151\x74\171\x5f\164\171\x70\x65\x2e\155\x61\x6e\141\x67\x65\162")->getStorage("\143\154\x69\x65\x6e\x74\137\x63\157\x6e\146\x69\x67")->load($zg);
    }
    public static function getAllAppNames()
    {
        try {
            return Drupal::service("\145\156\164\151\x74\x79\x5f\x74\171\160\x65\x2e\x6d\141\156\141\x67\x65\x72")->getStorage("\143\154\x69\145\x6e\x74\x5f\143\x6f\156\x66\151\147")->loadMultiple();
        } catch (\Exception $aV) {
            \Drupal::logger("\x6d\x69\x6e\151\x6f\x72\x61\x6e\147\145\137\x6f\x61\165\164\x68\x5f\x63\154\x69\x65\156\x74")->error("\105\x72\162\x6f\x72\40\146\145\x74\x63\150\151\x6e\147\40\x61\x6c\154\x20\x61\x70\160\x20\x6e\x61\155\145\x73\x3a\x20\100\155\145\163\163\x61\x67\x65", ["\100\x6d\145\163\163\141\147\145" => $aV->getMessage()]);
            return [];
        }
    }
    public static function getAllAppNamesWithOauthLoginEnabled()
    {
        return self::getConfigByProperty("\x65\x6e\141\x62\154\145\x5f\154\157\x67\x69\x6e\x5f\x77\151\164\150\137\157\141\x75\164\x68", true);
    }
    public static function getConfigByProperty(string $qB, mixed $xj) : mixed
    {
        return Drupal::service("\x65\x6e\164\x69\x74\x79\137\164\171\x70\x65\x2e\x6d\x61\x6e\x61\147\x65\x72")->getStorage("\x63\x6c\x69\x65\x6e\x74\137\x63\157\x6e\146\x69\147")->loadByProperties([$qB => $xj]);
    }
    public static function import_app_in_db($om)
    {
        $Ah = Drupal::service("\145\156\x74\151\164\x79\137\164\x79\x70\145\x2e\x6d\141\x6e\141\147\x65\x72")->getStorage("\143\154\x69\x65\x6e\164\x5f\143\x6f\156\146\151\147")->create($om);
        foreach ($Ah as $T1 => $xj) {
            $Ah->{$T1} = is_object($xj) ? $xj->getList() : $xj;
            vM:
        }
        QU:
        $Ah->save();
    }
    public static function import_updated_app_in_db($om)
    {
        $Ah = self::getAppValuesFromAppName($om["\x69\x64"]);
        foreach ($Ah as $T1 => $xj) {
            $Ah->{$T1} = is_object($xj) ? $xj->getList() : $xj;
            Y_:
        }
        Rw:
        $Ah->save();
    }
}
