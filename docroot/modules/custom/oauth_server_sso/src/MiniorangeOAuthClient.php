<?php


namespace Drupal\oauth_server_sso;

class MiniorangeOAuthClient
{
    private $client_name;
    private $client_id;
    private $client_secret;
    private $redirect_url;
    private $grant_type;
    private $user_attributes;
    private $token_expiry_time;
    private $enable_openid;
    private $remove_callback_validation;
    private $disable_oauth_flow;
    private $enable_refresh_token;
    private $enforce_state_parameter;
    private $show_consent_screen;
    private $force_slo_on_multiple_sites = 0;
    private $slo_site_domains = "\173\175";
    public function __construct($Zx = "\x6e\x65\167")
    {
        if ($Zx != "\x6e\145\167") {
            goto Vm;
        }
        $this->client_name = $Zx;
        goto ln;
        Vm:
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\114\105\103\x54\x20\x2a\40\106\x52\x4f\x4d\40\x7b\x6d\151\x6e\151\x6f\x72\141\x6e\147\145\137\157\x61\165\x74\x68\137\x73\x65\162\x76\x65\x72\x5f\x63\x6c\x69\145\x6e\164\x64\x61\164\141\175\40\x57\x48\105\122\x45\x20\143\x6c\x69\145\156\x74\x5f\x6e\x61\x6d\x65\x3d\47" . $Zx . "\x27");
        $dK = $h0->fetchAll();
        if (!(sizeof($dK) > 0)) {
            goto Yy;
        }
        foreach ($this as $GC => $Xn) {
            $this->{$GC} = $dK[0]->{$GC} ?? $this->{$GC};
            jm:
        }
        eI:
        Yy:
        ln:
    }
    public function insert($Zx, $OY, $fx, $qe, $Bj)
    {
        $PY = \Drupal::database();
        $Dl = array("\143\x6c\151\145\156\x74\x5f\156\141\155\145" => $Zx, "\143\154\x69\x65\156\x74\x5f\151\144" => $OY, "\x63\x6c\x69\x65\x6e\x74\x5f\163\x65\143\x72\x65\x74" => $fx, "\x72\145\144\151\x72\145\x63\x74\137\x75\162\x6c" => $qe, "\x67\162\x61\156\164\137\x74\x79\x70\x65" => $Bj);
        if ($this->client_name == "\156\x65\x77" || is_null($this->client_name)) {
            goto tg;
        }
        $PY->update("\x6d\151\x6e\x69\157\x72\141\x6e\147\x65\137\157\x61\x75\164\150\x5f\x73\x65\162\166\x65\x72\x5f\143\154\x69\x65\156\164\x64\x61\164\x61")->fields($Dl)->condition("\143\x6c\151\145\x6e\164\x5f\156\141\x6d\x65", $this->client_name, "\75")->execute();
        goto Ym;
        tg:
        $h0 = $PY->query("\x53\x45\x4c\x45\x43\x54\x20\52\40\x46\122\117\x4d\x20\x7b\155\x69\156\x69\x6f\x72\x61\156\x67\145\137\x6f\x61\165\x74\x68\x5f\x73\145\x72\166\145\162\x5f\x63\x6c\151\x65\156\164\x64\x61\164\141\175");
        $RW = $h0->fetchAll();
        foreach ($RW as $wO) {
            if (!($wO->client_name == $Zx)) {
                goto Kg;
            }
            \Drupal::messenger()->addError(t("\x54\150\145\40\x6e\x61\x6d\x65\40\x6f\146\x20\x74\150\145\x20\117\101\x75\164\x68\x20\x43\154\x69\145\156\x74\40\141\154\x72\x65\x61\144\x79\x20\x65\170\x69\x73\x74\163\54\40\164\x72\171\x20\x77\x69\164\150\x20\x61\x20\165\156\x69\161\165\145\40\x6e\x61\155\x65\x2e"));
            return FALSE;
            Kg:
            md:
        }
        zW:
        $PY->insert("\x6d\x69\x6e\151\x6f\x72\141\156\147\145\137\157\141\x75\x74\150\137\163\x65\162\166\145\162\137\143\x6c\x69\x65\156\164\144\x61\x74\x61")->fields($Dl)->execute();
        Ym:
        return TRUE;
    }
    public function updateClient($qe, $Bj)
    {
        $PY = \Drupal::database();
        $Dl = array("\x72\145\144\x69\162\x65\143\x74\x5f\x75\162\154" => $qe, "\x67\x72\141\x6e\x74\137\x74\171\160\145" => $Bj);
        $PY->update("\x6d\x69\156\x69\x6f\162\141\156\147\x65\x5f\157\x61\x75\x74\x68\137\163\x65\162\x76\145\162\137\x63\154\151\145\156\x74\144\141\164\x61")->fields($Dl)->condition("\x63\x6c\151\x65\156\x74\x5f\156\141\x6d\x65", $this->client_name, "\75")->execute();
        return TRUE;
    }
    public function update_general_setting_parameters($Rb, $KH, $Mg, $ol, $tA, $FI, $ds, $Sv)
    {
        $PY = \Drupal::database();
        $Dl = array("\164\x6f\153\x65\x6e\x5f\x65\170\x70\151\x72\x79\137\x74\x69\155\145" => $Rb, "\x72\145\155\x6f\x76\145\x5f\143\x61\154\x6c\x62\141\x63\x6b\137\166\141\x6c\x69\x64\141\164\151\157\x6e" => $KH, "\x64\151\163\x61\x62\x6c\x65\137\157\141\165\164\x68\x5f\146\x6c\x6f\167" => $Mg, "\x65\156\x61\x62\154\x65\x5f\162\x65\x66\x72\x65\163\150\137\x74\x6f\x6b\x65\x6e" => $ol, "\x65\156\x66\157\x72\143\x65\137\x73\x74\141\x74\145\x5f\x70\x61\162\141\x6d\145\x74\145\162" => $tA, "\163\150\x6f\167\x5f\143\157\x6e\x73\145\x6e\164\x5f\163\x63\162\145\x65\x6e" => $FI, "\146\157\x72\143\x65\137\x73\x6c\157\x5f\x6f\x6e\137\155\x75\154\x74\151\x70\x6c\x65\x5f\163\151\x74\145\163" => $ds, "\x73\x6c\157\137\163\x69\x74\145\x5f\x64\157\x6d\141\151\x6e\x73" => $Sv);
        $LT = $PY->update("\155\151\156\x69\157\x72\x61\x6e\x67\145\137\157\141\x75\x74\150\137\163\145\162\x76\x65\x72\x5f\x63\154\151\x65\156\x74\x64\x61\x74\x61")->fields($Dl)->condition("\143\154\x69\145\x6e\x74\x5f\x6e\141\x6d\x65", $this->client_name, "\x3d")->execute();
    }
    public function updateMapping($Es)
    {
        $PY = \Drupal::database();
        $Dl = array("\x75\163\x65\x72\137\x61\x74\x74\x72\x69\x62\165\x74\145\x73" => $Es);
        $LT = $PY->update("\x6d\151\156\x69\x6f\x72\141\156\x67\x65\137\157\141\165\x74\150\x5f\x73\x65\x72\166\145\x72\137\143\x6c\151\145\x6e\x74\144\x61\164\141")->fields($Dl)->condition("\x63\154\x69\x65\156\164\137\x6e\x61\x6d\x65", $this->client_name, "\x3d")->execute();
    }
    public function delete()
    {
        \Drupal::database()->delete("\x6d\151\156\x69\x6f\162\141\x6e\x67\x65\x5f\x6f\x61\165\164\x68\137\x73\x65\x72\166\145\x72\x5f\143\154\x69\145\x6e\x74\x64\141\x74\x61")->condition("\143\154\151\x65\x6e\164\x5f\156\x61\155\x65", $this->client_name)->execute();
    }
    public function clientCount()
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\x45\x4c\x45\103\x54\x20\143\x6f\165\x6e\x74\x28\52\51\40\x61\x73\40\143\157\165\x6e\164\x20\106\x52\x4f\x4d\40\x7b\x6d\x69\x6e\151\157\x72\x61\156\x67\x65\137\157\141\165\x74\x68\137\x73\145\x72\x76\145\x72\137\x63\x6c\x69\x65\x6e\x74\x64\141\164\x61\x7d");
        $dK = $h0->fetchAll();
        $uh = $dK[0]->count;
        return $uh;
    }
    public function getTable()
    {
        return \Drupal::database()->query("\123\105\114\x45\103\x54\40\52\40\x46\122\117\x4d\40\x7b\x6d\151\156\151\x6f\162\141\156\147\145\137\x6f\141\165\x74\150\137\163\145\x72\x76\x65\162\137\x63\154\151\145\x6e\164\144\141\164\x61\175")->fetchall();
    }
    public function sqlQuery($yl)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\114\x45\x43\x54\40" . $yl . "\40\x46\122\117\x4d\x20\173\x6d\151\156\151\157\162\x61\x6e\147\145\x5f\157\141\165\164\150\x5f\x73\x65\162\166\x65\162\x5f\x63\154\151\x65\156\164\144\x61\164\x61\x7d");
        $dK = $h0->fetchAll();
        return $dK;
    }
    public function checkIfClientIdExist($OY)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\x53\105\x4c\x45\103\x54\40\143\x6c\x69\x65\156\x74\x5f\x69\144\x20\x46\x52\117\x4d\40\173\155\x69\x6e\x69\157\162\141\x6e\x67\x65\x5f\157\141\165\164\150\137\163\x65\162\x76\145\162\137\x63\x6c\x69\145\x6e\x74\144\141\164\x61\175\40\x77\150\x65\162\145\40\x63\154\151\145\x6e\164\x5f\151\x64\40\75\40\x3a\x63\154\151\145\156\x74\x5f\x69\144", ["\72\x63\154\x69\145\156\164\x5f\151\144" => $OY]);
        $dK = $h0->fetchAll();
        return !empty($dK);
    }
    public function sqlQueryWithWhereClause($yl, $qD, $rB)
    {
        $PY = \Drupal::database();
        $h0 = $PY->query("\123\x45\x4c\x45\x43\x54\x20" . $yl . "\40\x46\122\x4f\115\x20\173\x6d\151\156\151\x6f\x72\x61\156\147\145\137\x6f\x61\x75\x74\150\x5f\163\x65\x72\166\x65\x72\137\x63\154\x69\145\x6e\164\144\x61\164\141\x7d\x20\127\x48\105\x52\x45\40" . $qD . "\x20\x3d\x20\47" . $rB . "\47");
        $dK = $h0->fetchAll();
        return $dK;
    }
    public function getId()
    {
        return $this->id;
    }
    public function getMoClientName()
    {
        return $this->client_name;
    }
    public function getMoClientSecret()
    {
        return $this->client_secret;
    }
    public function getMoClientID()
    {
        return $this->client_id;
    }
    public function getGrantType()
    {
        return $this->grant_type;
    }
    public function getMoRedirectURl()
    {
        return $this->redirect_url;
    }
    public function getMoUserAttributes()
    {
        return $this->user_attributes;
    }
    public function getMoTokenExpiryTime()
    {
        return $this->token_expiry_time;
    }
    public function getMoEnableOpenId()
    {
        return $this->enable_openid;
    }
    public function getMoCallbackValidation()
    {
        return $this->remove_callback_validation;
    }
    public function getMoDisableOauthFlow()
    {
        return $this->disable_oauth_flow;
    }
    public function getMoRefreshToken()
    {
        return $this->enable_refresh_token;
    }
    public function getMoStateParameter()
    {
        return $this->enforce_state_parameter;
    }
    public function getShowConsentScreen()
    {
        return $this->show_consent_screen;
    }
    public function getForceSloOnMultipleSites()
    {
        return $this->force_slo_on_multiple_sites;
    }
    public function getSLOSiteDomains()
    {
        return json_decode($this->slo_site_domains, true);
    }
}
