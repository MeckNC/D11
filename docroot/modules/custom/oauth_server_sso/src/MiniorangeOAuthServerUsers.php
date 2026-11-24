<?php


namespace Drupal\oauth_server_sso;

use Exception;
class MiniorangeOAuthServerUsers
{
    public $connection;
    public function __construct()
    {
        $this->connection = \Drupal::database();
    }
    public function getTotalUsersCount() : int
    {
        return (int) $this->connection->query("\123\x45\x4c\x45\103\x54\40\x43\x4f\x55\x4e\124\50\52\51\x20\106\122\x4f\115\x20\x7b\155\x69\x6e\x69\157\162\x61\156\147\145\137\x6f\141\x75\164\150\137\x73\x65\x72\166\145\x72\x5f\165\163\145\x72\175")->fetchField();
    }
    public function checkUserExists($WY) : bool
    {
        return (bool) $this->connection->select("\155\x69\x6e\151\157\x72\141\x6e\x67\x65\137\157\x61\x75\x74\x68\137\163\x65\x72\x76\145\162\x5f\165\163\x65\162", "\164")->condition("\155\x61\151\x6c", $WY)->fields("\164")->execute()->fetch();
    }
    public function insertUser($WS, $Np)
    {
        try {
            $this->connection->insert("\x6d\151\x6e\151\157\x72\141\156\147\x65\137\157\x61\x75\164\x68\x5f\x73\x65\x72\166\145\x72\137\x75\163\145\x72")->fields(["\155\141\x69\154" => $Np, "\x75\151\x64" => $WS])->execute();
        } catch (Exception $EW) {
            \Drupal::logger("\155\151\x6e\x69\x6f\162\x61\x6e\x67\145\137\x6f\x61\165\x74\150\x5f\x73\145\x72\x76\145\x72")->debug("\105\162\162\157\162\x20\167\150\x69\154\x65\x20\x69\x6e\x73\145\x72\164\151\x6e\x67\40\x75\163\145\x72\40\x74\x6f\40\x74\141\x62\x6c\x65\x2e\40\115\145\x73\x73\x61\x67\145\72\x20" . $EW->getMessage());
        }
    }
    public function resetTable() : int
    {
        Utilities::addLogger(__FILE__, __FUNCTION__, __LINE__, "\x52\145\163\x65\x74\x74\x69\x6e\147\x20\164\150\x65\x20\x75\x73\x65\x72\40\164\x61\142\x6c\145\56");
        return $this->connection->delete("\x6d\151\x6e\x69\x6f\162\x61\156\x67\145\x5f\157\141\x75\164\x68\x5f\163\x65\x72\x76\145\x72\137\165\x73\x65\x72")->execute();
    }
}
