<?php


namespace Drupal\miniorange_oauth_client;

use Drupal\Core\Url;
class MiniorangeOAuthRoleRestriction
{
    private $userinfo;
    private $roleattr;
    private $roles_to_restrict;
    private $redirect_url;
    private $login_url;
    private $state;
    public function __construct($Hk, $mf, $qU, $U_, $hV = '')
    {
        $this->state = $hV;
        $this->userinfo = $Hk;
        $this->roleattr = $mf;
        $this->roles_to_restrict = $qU;
        $this->redirect_url = $U_;
        $this->login_url = Url::fromRoute("\x75\163\145\162\x2e\x6c\157\x67\151\156")->toString();
    }
    public function validate_blacklisted_role_restriction()
    {
        $n4 = explode("\73", trim($this->roles_to_restrict));
        $q6 = $this->get_users_role($this->userinfo, $this->roleattr);
        $U_ = !empty($this->redirect_url) ? $this->redirect_url : $this->login_url;
        if (is_array($q6)) {
            goto AI;
        }
        if (!(in_array($q6, $n4) && $q6 != NULL)) {
            goto D0;
        }
        Utilities::anonymousRedirect($U_, "\101\40\165\x73\x65\x72\x20\x77\x69\164\150\40\x72\x65\163\164\x72\151\x63\x74\145\144\x20\122\157\154\145\57\x41\x74\164\x72\x69\142\x75\164\x65\x20\x28\74\151\76" . $this->roleattr . "\x20\75\76\40" . print_r($q6, true) . "\74\57\x69\76\51\40\x69\163\40\x61\x74\x74\x65\155\160\x69\156\x67\40\x74\x6f\x20\x6c\x6f\147\x69\x6e", "\x59\157\165\x20\x61\162\x65\40\156\x6f\x74\40\141\154\154\157\x77\145\x64\40\164\x6f\40\x6c\x6f\147\151\x6e\40\x74\x6f\x20\x74\x68\151\x73\x20\163\x69\164\x65\54\x20\x70\x6c\145\x61\x73\x65\x20\x63\157\156\164\141\143\x74\x20\x74\150\145\40\163\x69\164\x65\40\141\144\155\x69\x6e\x69\x73\164\162\x61\x74\157\162\x2e", $this->state);
        D0:
        goto Fq;
        AI:
        if (empty(array_intersect($q6, $n4))) {
            goto SM;
        }
        Utilities::anonymousRedirect($U_, "\x41\40\x75\163\x65\x72\x20\167\x69\x74\150\x20\162\145\x73\164\162\x69\143\x74\145\144\40\122\x6f\154\x65\x2f\101\x74\164\x72\151\x62\x75\164\145\40\x28\74\151\x3e" . $this->roleattr . "\x20\75\76\40" . print_r($q6, true) . "\x3c\57\151\76\x29\40\x69\x73\40\x61\164\164\145\155\160\x69\156\147\40\x74\x6f\40\154\157\x67\x69\156", "\x59\157\x75\40\x61\x72\145\40\x6e\157\164\40\141\x6c\x6c\157\x77\145\x64\40\x74\x6f\x20\x6c\157\x67\x69\x6e\x20\164\157\40\164\x68\x69\x73\x20\163\151\164\x65\x2c\x20\160\x6c\x65\x61\x73\145\x20\143\157\x6e\x74\x61\143\x74\x20\164\150\x65\40\x73\x69\164\145\x20\x61\144\155\x69\156\151\163\164\x72\x61\x74\157\x72\56", $this->state);
        SM:
        Fq:
    }
    public function get_users_role($EY, $T1)
    {
        $mv = explode("\76", $T1);
        $zD = '';
        if (sizeof($mv) > 1) {
            goto aF;
        }
        $zD = $mv[0];
        if (!isset($EY[$zD])) {
            goto tG;
        }
        return $EY[$zD];
        tG:
        goto on;
        aF:
        $zD = $mv[0];
        if (!isset($EY[$zD])) {
            goto Y7;
        }
        return $this->get_users_role($EY[$zD], str_replace($zD . "\x3e", '', $T1));
        Y7:
        on:
    }
    public function validate_whitelisted_role_restriction()
    {
        $st = explode("\x3b", $this->roles_to_restrict);
        $q6 = $this->get_users_role($this->userinfo, $this->roleattr);
        $U_ = !empty($this->redirect_url) ? $this->redirect_url : $this->login_url;
        if (is_array($q6)) {
            goto M1;
        }
        if (!(!in_array($q6, $st) || $q6 == null)) {
            goto mZ;
        }
        Utilities::anonymousRedirect($U_, "\101\40\x75\163\145\x72\x20\167\151\164\150\40\162\x65\x73\x74\x72\x69\143\x74\x65\x64\40\x52\157\x6c\145\57\101\164\x74\x72\x69\142\x75\x74\145\x20\x28\74\151\76" . $this->roleattr . "\x20\x3d\76\x20" . print_r($q6, true) . "\74\57\151\x3e\51\x20\x69\163\40\141\x74\x74\x65\155\160\151\x6e\x67\x20\164\x6f\40\x6c\157\x67\151\156", "\x59\x6f\x75\x20\x61\162\145\x20\156\157\x74\x20\x61\154\154\157\x77\x65\144\x20\164\157\x20\x6c\157\x67\x69\156\x20\164\x6f\x20\164\x68\151\x73\x20\163\151\164\145\54\40\160\x6c\x65\x61\163\x65\x20\143\x6f\x6e\x74\141\143\x74\x20\164\150\145\40\x73\x69\x74\x65\x20\141\144\155\151\x6e\x69\x73\x74\162\141\x74\x6f\x72\x2e", $this->state);
        mZ:
        goto il;
        M1:
        if (!(empty(array_intersect($q6, $st)) == TRUE)) {
            goto YX;
        }
        Utilities::anonymousRedirect($U_, "\101\40\165\x73\x65\x72\x20\167\x69\164\150\x20\x72\145\163\x74\162\x69\x63\164\145\144\x20\x52\157\154\145\57\x41\x74\x74\x72\151\x62\165\164\x65\40\50\x3c\151\x3e" . $this->roleattr . "\x20\x3d\76\40" . print_r($q6, true) . "\74\x2f\151\x3e\51\x20\151\x73\x20\x61\x74\164\145\x6d\x70\x69\156\x67\40\x74\x6f\x20\x6c\x6f\x67\x69\156", "\x59\157\x75\x20\141\x72\x65\x20\156\157\x74\40\x61\154\x6c\157\167\x65\x64\x20\x74\157\x20\x6c\157\x67\151\156\40\164\157\x20\164\x68\151\163\x20\x73\151\x74\145\x2c\40\160\154\145\141\x73\x65\40\x63\157\x6e\164\141\x63\x74\40\x74\x68\145\x20\163\151\x74\145\x20\x61\x64\x6d\151\156\x69\163\x74\162\141\x74\157\x72\x2e", $this->state);
        YX:
        il:
    }
}
