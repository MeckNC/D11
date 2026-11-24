<?php


namespace Drupal\oauth_server_sso;

class DBQueries
{
    public static function get_user_id($user)
    {
        $Ol = $user->id();
        $PY = \Drupal::database();
        $h0 = $PY->select("\157\x61\165\164\150\x5f\x73\x65\162\x76\145\x72\x5f\x73\x73\157\x5f\164\x6f\x6b\145\x6e", "\x6e\x66\144")->fields("\156\146\144")->condition("\165\163\145\x72\x5f\x69\144\137\x76\x61\x6c", $Ol);
        $Fx = $h0->countQuery()->execute()->fetchField();
        if (!($Fx > 0)) {
            goto bB;
        }
        return TRUE;
        bB:
        return FALSE;
    }
    public static function insert_user_in_table($user)
    {
        $Ol = $user->id();
        $Rp = \Drupal::database();
        $cx = array("\x75\163\x65\162\x5f\151\x64\x5f\166\141\x6c" => $Ol);
        $Rp->insert("\157\141\165\164\150\x5f\163\x65\162\166\x65\162\137\x73\x73\157\137\164\x6f\153\145\156")->fields($cx)->execute();
    }
    public static function update_user_in_table($user)
    {
        $PY = \Drupal::database();
        $dK = $PY->update("\x6f\141\165\x74\150\x5f\x73\145\x72\166\x65\x72\137\x73\163\157\137\164\157\153\145\156")->fields(["\165\x73\145\162\x5f\x69\144\x5f\x76\x61\154" => $user->uid])->execute();
    }
    public static function insert_code_from_user_id($wB, $user)
    {
        $Ol = $user->id();
        $PY = \Drupal::database();
        $e8 = $PY->update("\157\141\x75\164\x68\137\x73\145\162\x76\145\x72\137\x73\x73\x6f\137\164\157\153\x65\x6e")->fields(["\141\165\164\x68\137\143\157\x64\145" => $wB])->condition("\165\x73\x65\x72\x5f\151\144\137\x76\141\x6c", $Ol, "\x3d")->execute();
        return $e8;
    }
    public static function insert_nonce_from_user_id($zY, $Ol)
    {
        $PY = \Drupal::database();
        $AR = $PY->update("\x6f\x61\x75\164\150\137\163\145\x72\x76\145\162\137\163\163\x6f\x5f\x74\x6f\x6b\x65\156")->fields(["\x6e\x6f\156\x63\145" => $zY])->condition("\x75\x73\x65\x72\137\x69\144\x5f\x76\141\154", $Ol, "\x3d")->execute();
        return $AR;
    }
    public static function insert_scope_from_user_id($t1, $Ol)
    {
        $PY = \Drupal::database();
        $AR = $PY->update("\x6f\141\x75\x74\150\x5f\x73\x65\162\x76\x65\162\x5f\163\x73\x6f\137\x74\157\153\145\x6e")->fields(["\163\x63\x6f\160\x65" => $t1])->condition("\x75\x73\x65\162\137\151\144\137\x76\x61\154", $Ol, "\x3d")->execute();
        return $AR;
    }
    public static function get_scope_from_user_id($Ol)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\x4c\x45\x43\x54\40\x2a\x20\106\x52\x4f\x4d\x20\x7b\x6f\x61\165\x74\x68\x5f\x73\145\162\166\145\162\x5f\163\163\x6f\x5f\x74\157\153\145\156\175\x20\x77\150\x65\162\x65\x20\x75\163\x65\x72\137\151\144\137\x76\x61\x6c\x20\75\40\x3a\x75\x73\145\162\x5f\151\144\x5f\x76\x61\x6c", ["\72\165\x73\145\162\137\x69\144\x5f\x76\141\x6c" => $Ol]);
        $dK = $h0->fetchAssoc();
        $t1 = $dK["\x73\x63\x6f\160\x65"];
        return $t1;
    }
    public static function get_nonce_from_user_id($Ol)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\x4c\x45\103\124\x20\52\x20\x46\x52\117\115\x20\x7b\157\x61\165\164\150\137\163\145\162\166\145\162\x5f\163\x73\x6f\137\164\157\x6b\x65\156\x7d\x20\167\150\x65\162\145\40\x75\163\x65\162\x5f\x69\x64\137\x76\141\x6c\40\75\40\x3a\165\163\145\162\137\151\144\137\166\x61\154", ["\72\x75\x73\x65\x72\137\x69\x64\137\166\141\154" => $Ol]);
        $dK = $h0->fetchAssoc();
        $zY = $dK["\156\157\x6e\x63\x65"];
        return $zY;
    }
    public static function get_code_from_user_id($ap)
    {
        $qS = array("\x75\x73\x65\162\x5f\x69\x64\x5f\166\x61\x6c");
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\114\105\x43\x54\x20\x2a\x20\106\x52\x4f\115\x20\173\x6f\x61\165\x74\x68\137\163\145\162\x76\x65\162\137\163\163\x6f\137\164\157\x6b\145\156\x7d\40\x77\150\145\x72\x65\x20\x61\x75\x74\150\x5f\143\157\x64\145\40\x3d\x20\x3a\141\x75\164\150\137\x63\x6f\x64\145", ["\72\x61\165\x74\x68\x5f\143\157\x64\145" => $ap]);
        $Ol = $h0->fetchAssoc();
        return $Ol;
    }
    public static function insert_code_expiry_from_user_id($RU, $user)
    {
        $Ol = $user->id();
        $PY = \Drupal::database();
        $Ox = $PY->update("\x6f\141\x75\164\x68\137\x73\x65\x72\166\x65\x72\137\163\x73\157\137\164\x6f\153\x65\x6e")->fields(["\141\x75\164\x68\137\143\x6f\x64\145\x5f\145\x78\160\x69\162\x79\137\164\x69\155\145" => $RU])->condition("\x75\x73\x65\x72\137\151\144\x5f\x76\x61\154", $Ol, "\x3d")->execute();
        return $Ox;
    }
    public static function get_same_code_as_received($ap)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\123\x45\x4c\x45\103\x54\40\x2a\40\106\x52\117\115\40\173\157\x61\x75\164\x68\x5f\x73\145\x72\166\x65\162\x5f\163\163\x6f\137\164\157\153\145\x6e\175\40\167\x68\145\162\145\x20\141\x75\x74\x68\137\143\x6f\x64\145\40\x3d\40\x3a\x61\165\164\150\x5f\143\157\x64\x65", ["\72\x61\165\x74\x68\x5f\143\157\144\145" => $ap]);
        $wB = $h0->fetchAssoc();
        $wB = $wB["\141\165\x74\x68\x5f\143\x6f\144\x65"];
        return $wB;
    }
    public static function insert_access_token_with_user_id($Ol, $i7)
    {
        $PY = \Drupal::database();
        $vr = $PY->update("\157\141\x75\164\150\137\163\x65\162\x76\x65\x72\137\163\163\x6f\x5f\x74\157\153\145\156")->fields(["\x61\x63\143\145\163\163\137\164\x6f\x6b\x65\156" => $i7])->condition("\x75\163\145\162\x5f\x69\144\137\166\141\154", $Ol, "\x3d")->execute();
        return $vr;
    }
    public static function insert_client_id_with_user_id($Ol, $OY)
    {
        $PY = \Drupal::database();
        $tZ = $PY->update("\157\x61\165\x74\150\137\x73\145\162\166\x65\x72\137\163\x73\157\137\x74\157\153\x65\x6e")->fields(["\x75\x73\145\162\137\x63\x6c\151\145\x6e\164\x5f\x69\144" => $OY])->condition("\x75\x73\145\x72\x5f\x69\144\x5f\x76\141\154", $Ol, "\75")->execute();
        return $tZ;
    }
    public static function insert_refresh_token_with_user_id($Ol, $Rc)
    {
        $PY = \Drupal::database();
        $AL = $PY->update("\x6f\x61\x75\164\150\x5f\x73\x65\x72\x76\x65\x72\x5f\x73\163\157\x5f\164\x6f\153\145\x6e")->fields(["\x72\x65\x66\x72\145\x73\x68\x5f\x74\157\x6b\x65\x6e" => $Rc])->condition("\165\x73\x65\162\x5f\151\x64\x5f\166\x61\154", $Ol, "\75")->execute();
        return $AL;
    }
    public static function insert_access_token_expiry_time($Ol, $JX)
    {
        $PY = \Drupal::database();
        $HY = $PY->update("\x6f\141\165\x74\x68\137\x73\145\162\166\x65\x72\x5f\163\163\157\x5f\164\157\x6b\x65\x6e")->fields(["\x61\143\x63\x65\163\x73\x5f\x74\x6f\x6b\x65\x6e\x5f\162\x65\x71\165\145\x73\x74\137\x74\151\155\x65" => $JX])->condition("\165\163\x65\162\x5f\151\144\137\x76\141\x6c", $Ol, "\75")->execute();
        return $HY;
    }
    public static function get_user_id_from_access_token($B6)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\123\105\114\105\103\x54\40\52\40\x46\x52\117\115\40\173\x6f\141\x75\x74\x68\137\x73\145\162\166\x65\162\x5f\x73\163\157\x5f\x74\x6f\x6b\x65\156\x7d\40\167\x68\x65\x72\x65\40\x61\x63\x63\x65\x73\163\x5f\x74\157\x6b\145\156\x20\75\40\x3a\141\x63\x63\x65\x73\163\137\164\x6f\153\145\156", ["\x3a\141\x63\x63\145\163\163\x5f\164\x6f\x6b\145\x6e" => $B6]);
        $Ol = $h0->fetchAssoc();
        return $Ol;
    }
    public static function get_user_id_from_refresh_token($zZ)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\114\105\103\x54\x20\52\x20\x46\x52\x4f\115\x20\173\157\x61\165\164\x68\137\x73\145\x72\x76\145\162\137\163\x73\157\137\x74\x6f\153\x65\156\x7d\x20\x77\150\145\162\x65\40\162\145\x66\162\145\x73\x68\137\x74\x6f\153\x65\156\40\75\x20\72\162\x65\146\162\145\163\150\x5f\164\157\x6b\145\156", ["\72\x72\145\146\x72\145\163\150\x5f\x74\157\x6b\x65\x6e" => $zZ]);
        $Ol = $h0->fetchAssoc();
        return $Ol;
    }
    public static function get_access_token_request_time_from_user_id($Ol)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\114\105\103\124\40\52\40\106\122\x4f\115\x20\x7b\x6f\141\165\x74\x68\x5f\x73\145\x72\166\145\x72\x5f\x73\163\x6f\137\x74\157\153\x65\x6e\x7d\x20\167\150\145\x72\145\x20\x75\x73\145\162\137\151\144\x5f\x76\141\154\x20\75\x20\72\x75\163\145\162\137\x69\x64\x5f\x76\x61\x6c", ["\x3a\x75\163\x65\162\x5f\x69\x64\x5f\x76\141\x6c" => $Ol]);
        $JX = $h0->fetchAssoc();
        return $JX;
    }
    public static function get_client_id_from_user_id($Ol)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\123\x45\x4c\105\x43\124\x20\52\40\x46\122\117\x4d\x20\173\157\x61\x75\164\x68\x5f\x73\145\x72\x76\x65\162\137\163\x73\x6f\x5f\x74\157\153\145\156\x7d\x20\x77\x68\145\162\145\x20\165\163\145\x72\137\x69\x64\x5f\166\141\x6c\x20\75\x20\72\x75\163\145\162\137\x69\144\x5f\166\x61\x6c", ["\72\x75\x73\145\162\137\151\144\x5f\166\141\x6c" => $Ol]);
        $dK = $h0->fetchAssoc();
        return $dK["\x75\163\145\x72\x5f\x63\154\x69\x65\x6e\164\x5f\x69\144"];
    }
}
