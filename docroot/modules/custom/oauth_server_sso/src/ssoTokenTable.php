<?php


namespace Drupal\oauth_server_sso;

class ssoTokenTable
{
    private $client_id;
    private $user_id;
    private $connection;
    function __construct($OY, $jt)
    {
        $this->client_id = $OY;
        $this->user_id = $jt;
        $this->connection = \Drupal::database();
        $h0 = $this->connection->query("\x53\x45\x4c\x45\x43\x54\x20\52\40\106\122\x4f\115\40\173\x6f\x61\x75\164\x68\137\x73\x65\162\166\x65\162\x5f\x73\x73\157\x5f\164\x6f\x6b\145\x6e\175\40\167\x68\145\x72\x65\40\165\163\x65\162\137\x69\144\137\x76\x61\x6c\40\x3d\40\x3a\165\163\145\x72\x5f\x69\x64\137\166\x61\154\x20\x61\156\144\x20\x63\154\151\145\156\x74\137\151\x64\x20\75\40\x3a\x63\x6c\151\x65\x6e\x74\137\151\x64\x20", ["\72\x75\x73\x65\x72\x5f\151\144\x5f\166\x61\x6c" => $this->user_id, "\x3a\x63\x6c\151\x65\x6e\x74\x5f\x69\144" => $this->client_id]);
        $c5 = $h0->fetchAssoc();
        if ($c5) {
            goto ec;
        }
        $cx = ["\x75\163\x65\x72\137\151\x64\137\x76\x61\154" => $this->user_id, "\143\x6c\151\145\156\164\x5f\151\144" => $this->client_id];
        $this->connection->insert("\x6f\141\165\164\x68\x5f\163\145\x72\166\145\x72\x5f\163\163\157\x5f\x74\x6f\x6b\x65\x6e")->fields($cx)->execute();
        ec:
    }
    public function insertCode($wB)
    {
        $this->connection->update("\157\x61\x75\164\x68\x5f\x73\x65\162\x76\x65\162\137\x73\x73\x6f\x5f\x74\157\153\x65\156")->fields(["\x61\165\164\x68\137\x63\157\x64\x65" => $wB])->condition("\143\x6c\151\145\x6e\164\137\x69\x64", $this->client_id, "\75")->condition("\165\x73\145\x72\137\x69\144\x5f\166\x61\x6c", $this->user_id, "\75")->execute();
    }
    public function insertNonce($zY)
    {
        $this->connection->update("\157\141\165\164\x68\x5f\x73\x65\x72\x76\x65\162\137\163\163\x6f\137\164\157\x6b\145\x6e")->fields(["\156\157\156\x63\145" => $zY])->condition("\165\163\145\x72\x5f\x69\x64\x5f\x76\141\x6c", $this->user_id, "\75")->condition("\x63\154\151\x65\x6e\164\x5f\x69\x64", $this->client_id, "\x3d")->execute();
    }
    public function insertScope($t1)
    {
        $this->connection->update("\x6f\x61\165\164\x68\137\x73\145\162\166\145\162\137\163\x73\157\137\164\x6f\x6b\x65\x6e")->fields(["\x73\x63\x6f\160\145" => $t1])->condition("\165\163\145\x72\137\x69\x64\x5f\166\141\x6c", $this->user_id, "\75")->condition("\x63\154\151\x65\156\x74\x5f\151\144", $this->client_id, "\x3d")->execute();
    }
    public function insertCodeIssueTime($mv)
    {
        $this->connection->update("\157\141\165\164\150\137\163\145\x72\166\145\x72\137\x73\x73\157\137\164\x6f\x6b\145\x6e")->fields(["\141\x75\x74\x68\x5f\143\157\144\x65\137\151\x73\x73\x75\145\137\x74\151\x6d\x65" => $mv])->condition("\165\163\x65\x72\x5f\x69\x64\x5f\x76\x61\154", $this->user_id, "\75")->condition("\x63\154\151\145\x6e\x74\x5f\151\144", $this->client_id, "\75")->execute();
    }
    public function insertAccessToken($i7)
    {
        $this->connection->update("\x6f\141\165\164\x68\137\163\x65\x72\166\x65\162\137\x73\163\157\137\x74\x6f\153\x65\x6e")->fields(["\x61\143\143\145\163\163\137\164\x6f\x6b\x65\x6e" => $i7])->condition("\x75\x73\x65\162\x5f\151\x64\137\x76\x61\x6c", $this->user_id, "\75")->condition("\x63\154\151\x65\156\x74\137\151\144", $this->client_id, "\75")->execute();
    }
    public function insertRefreshToken($Rc)
    {
        $this->connection->update("\157\141\165\x74\x68\137\163\x65\x72\166\x65\x72\x5f\x73\x73\157\x5f\x74\157\153\x65\x6e")->fields(["\162\145\146\162\145\163\150\137\164\157\x6b\x65\x6e" => $Rc])->condition("\x75\x73\145\x72\x5f\151\144\x5f\166\141\x6c", $this->user_id, "\75")->condition("\x63\154\151\145\156\164\137\x69\144", $this->client_id, "\75")->execute();
    }
    public function insertAccessTokenIssueTime($ln)
    {
        $this->connection->update("\x6f\x61\165\164\150\137\x73\x65\x72\166\x65\162\137\x73\163\157\x5f\164\x6f\153\x65\156")->fields(["\141\143\x63\145\x73\163\x5f\164\157\153\145\x6e\x5f\x72\x65\161\x75\145\163\x74\137\164\151\155\x65" => $ln])->condition("\x75\x73\x65\x72\137\x69\x64\x5f\x76\x61\154", $this->user_id, "\x3d")->condition("\x63\x6c\x69\x65\156\x74\137\x69\144", $this->client_id, "\x3d")->execute();
    }
    public function insertCodeChallengeAndMethod($R8, $ZL)
    {
        $this->connection->update("\x6f\141\x75\164\150\x5f\163\145\162\166\x65\162\x5f\x73\163\x6f\x5f\x74\x6f\153\145\156")->fields(["\143\x6f\x64\145\x5f\x63\150\141\154\154\x65\x6e\147\145" => $R8, "\x63\x6f\144\x65\137\x63\x68\141\154\x6c\x65\x6e\x67\x65\137\x6d\x65\164\x68\157\x64" => $ZL])->condition("\x75\163\x65\162\x5f\x69\x64\x5f\166\x61\x6c", $this->user_id, "\75")->condition("\143\x6c\151\x65\156\x74\137\151\x64", $this->client_id, "\75")->execute();
    }
    public function getCodeChallenge() : array
    {
        $dK = $this->connection->select("\157\141\x75\164\x68\137\x73\145\x72\x76\145\162\x5f\163\x73\157\x5f\164\x6f\x6b\145\x6e", "\x6e\x66\144")->fields("\156\x66\x64", ["\x63\x6f\x64\x65\x5f\x63\150\x61\x6c\154\x65\x6e\147\x65"])->condition("\x6e\x66\x64\x2e\x63\x6c\x69\x65\x6e\164\137\x69\144", $this->client_id)->condition("\156\146\x64\x2e\165\x73\x65\x72\x5f\151\144\137\x76\141\154", $this->user_id)->execute()->fetchCol();
        return $dK;
    }
    public function getCodeChallengeMethod() : array
    {
        $dK = $this->connection->select("\157\141\x75\x74\x68\137\x73\x65\162\166\145\162\x5f\x73\x73\x6f\137\164\x6f\x6b\145\156", "\x6e\x66\144")->fields("\x6e\x66\144", ["\143\x6f\x64\145\137\x63\x68\141\154\154\x65\156\147\x65\137\x6d\145\164\150\x6f\144"])->condition("\x6e\146\x64\56\143\x6c\151\x65\156\164\x5f\151\x64", $this->client_id)->condition("\x6e\x66\x64\56\x75\x73\x65\x72\137\x69\x64\137\x76\141\x6c", $this->user_id)->execute()->fetchCol();
        return $dK;
    }
    public function getTokenExpiryTimeFromClientId() : int
    {
        $h0 = $this->connection->query("\123\x45\x4c\x45\x43\x54\x20\x74\157\x6b\x65\x6e\137\145\x78\160\x69\x72\x79\x5f\x74\x69\x6d\145\x20\106\122\x4f\x4d\40\173\x6d\151\156\151\157\x72\141\156\x67\x65\137\157\x61\x75\x74\150\137\163\x65\x72\166\x65\162\x5f\x63\154\151\x65\156\164\x64\141\164\x61\x7d\40\127\x48\105\122\105\40\143\154\151\x65\x6e\164\x5f\151\x64\40\75\x20\72\143\154\151\145\x6e\164\x5f\x69\x64\137\166\141\x6c", ["\72\143\x6c\151\x65\156\164\137\151\144\137\x76\x61\154" => $this->client_id]);
        $dK = $h0->fetchAssoc();
        if (!($dK && isset($dK["\x74\157\153\x65\156\137\x65\x78\160\151\x72\x79\x5f\164\151\155\x65"]) && (int) $dK["\x74\157\153\x65\156\137\145\170\x70\151\x72\171\137\x74\151\155\x65"] >= 300)) {
            goto E9;
        }
        return (int) $dK["\164\157\153\145\156\x5f\145\170\x70\151\x72\x79\x5f\x74\151\155\145"];
        E9:
        return 3600;
    }
    public static function getUserIdFromAccessToken($i7)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\123\x45\x4c\105\103\124\40\x2a\40\x46\122\x4f\x4d\40\173\157\141\x75\x74\150\x5f\x73\145\x72\x76\145\x72\137\163\163\157\137\164\x6f\x6b\x65\x6e\175\40\x77\150\x65\x72\x65\x20\141\x63\x63\x65\x73\x73\137\164\157\153\145\156\x20\75\x20\72\141\x63\143\145\163\x73\x5f\164\x6f\153\145\156", ["\72\x61\143\x63\x65\x73\163\137\x74\x6f\153\x65\x6e" => $i7]);
        return $h0->fetchAssoc();
    }
    public static function getUserIdFromRefreshToken($Rc)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\x4c\x45\x43\124\x20\52\40\x46\122\117\115\40\173\157\x61\x75\x74\150\x5f\163\x65\x72\166\x65\x72\137\x73\163\157\x5f\164\157\x6b\145\x6e\175\x20\167\x68\145\162\x65\x20\x72\145\146\162\145\x73\x68\137\164\157\x6b\x65\x6e\40\75\x20\x3a\162\145\x66\162\145\163\150\x5f\164\x6f\x6b\145\156", ["\x3a\162\x65\x66\x72\145\x73\x68\x5f\164\157\153\x65\156" => $Rc]);
        return $h0->fetchAssoc();
    }
    public static function getUserFromCode($wB)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\114\x45\103\124\x20\52\x20\x46\122\x4f\115\x20\173\157\141\165\x74\x68\137\163\x65\162\x76\x65\x72\137\163\163\157\137\164\x6f\153\145\x6e\175\x20\x77\x68\145\162\145\40\141\165\164\x68\x5f\x63\157\144\145\x20\x3d\x20\x3a\x61\x75\164\150\x5f\x63\x6f\144\x65", ["\x3a\x61\x75\x74\x68\x5f\x63\x6f\x64\145" => $wB]);
        return $h0->fetchAssoc();
    }
    public static function getClientNameFromClientId($OY)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\114\x45\103\124\40\143\x6c\x69\x65\156\164\137\x6e\x61\155\145\40\106\122\117\x4d\x20\x7b\x6d\x69\156\151\x6f\162\x61\x6e\147\x65\137\157\x61\x75\x74\x68\x5f\163\x65\x72\166\x65\162\137\143\x6c\x69\145\156\164\x64\141\164\141\175\x20\127\x48\105\122\x45\40\x63\154\151\x65\156\164\x5f\151\144\x20\75\x20\x3a\x63\x6c\x69\145\156\164\x5f\151\x64", ["\x3a\143\154\x69\x65\x6e\x74\x5f\x69\x64" => $OY]);
        $Vb = $h0->fetchAssoc();
        return $Vb["\143\x6c\x69\x65\x6e\x74\137\x6e\x61\155\145"] ?? false;
    }
    public static function getSLODomainsFromUserId($Ol)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\114\105\103\124\40\144\56\x73\x6c\x6f\x5f\x73\x69\x74\145\x5f\x64\x6f\x6d\141\151\156\x73\40\x46\122\x4f\x4d\x20\x7b\x6f\x61\165\164\150\137\163\145\x72\166\x65\162\x5f\163\x73\157\137\164\x6f\153\x65\156\x7d\x20\164\40\114\x45\x46\x54\x20\112\117\x49\x4e\40\x7b\x6d\x69\156\151\x6f\x72\141\156\147\x65\137\157\x61\165\164\150\137\163\x65\162\166\x65\x72\137\143\x6c\x69\x65\156\x74\x64\x61\x74\141\175\x20\x64\x20\117\x4e\x20\144\x2e\143\x6c\x69\145\x6e\164\137\x69\144\x20\x3d\x20\x74\x2e\x63\x6c\x69\x65\156\164\x5f\x69\x64\40\127\110\105\x52\105\40\x74\56\165\163\145\x72\137\151\x64\137\166\141\154\40\75\40\72\165\x73\145\x72\x5f\x69\x64", ["\x3a\x75\x73\x65\162\137\151\x64" => $Ol]);
        $Vb = $h0->fetchAssoc();
        return json_decode($Vb["\163\x6c\157\x5f\x73\x69\164\145\137\x64\x6f\155\141\151\x6e\163"] ?? "\x7b\x7d", true) ?? [];
    }
}
