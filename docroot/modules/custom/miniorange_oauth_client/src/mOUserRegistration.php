<?php


namespace Drupal\miniorange_oauth_client;

use Drupal\user\Entity\User;
use Drupal\miniorange_oauth_client\Utilities;
class mOUserRegistration
{
    private $autocreateuser;
    private $create_disable_user;
    private $redirect_disable;
    private $redirect_unregister;
    private $name;
    private $email;
    private $enable_role_mapping;
    private $default_role;
    private $app_name;
    public function __construct($iy, $Jk, $FY, $Og, $wC, $SS, $Bo, $dc, $zg)
    {
        $this->autocreateuser = $iy;
        $this->create_disable_user = $Jk;
        $this->redirect_disable = $FY;
        $this->app_name = $zg;
        $this->redirect_unregister = $Og;
        $this->name = $wC;
        $this->email = $SS;
        $this->enable_role_mapping = $Bo;
        $this->default_role = $dc;
    }
    public function create_new_user($ac, $hV = '')
    {
        $WB = \Drupal::moduleHandler();
        $jL = \Drupal::config("\x6d\x69\156\151\x6f\162\141\x6e\x67\x65\x5f\157\x61\x75\164\x68\137\143\x6c\151\x65\156\x74\x2e\x73\x65\x74\164\151\156\147\163");
        if ($this->autocreateuser) {
            goto Bf;
        }
        Utilities::save_SSO_report_data("\106\x41\x49\114\125\x52\x45\56\x20\x52\145\147\151\163\164\x72\141\164\151\x6f\x6e\x20\104\151\x73\x61\142\154\x65\x64", $this->app_name, $this->name, $this->email);
        Utilities::anonymousRedirect($this->redirect_unregister, "\101\x20\156\x65\167\40\74\x69\x3e" . $this->app_name . "\74\57\x69\x3e\x20\165\x73\145\x72\40\167\x69\x74\x68\40\x75\x73\145\x72\156\x61\155\145\x20\x3c\151\76" . $this->name . "\x20\x3c\x2f\x69\x3e\x20\151\x73\x20\x61\x74\x74\x65\x6d\160\164\x69\x6e\147\40\x74\x6f\40\x6c\x6f\x67\x20\x69\156\54\x20\x77\x68\151\154\145\x20\162\145\x67\151\x73\x74\162\x61\x74\x69\157\x6e\x20\x69\163\x20\144\x69\163\141\x62\154\x65\144\x2e", "\x59\x6f\165\40\x61\162\145\40\x6e\157\x74\x20\141\x6c\x6c\157\167\x65\x64\x20\164\x6f\40\x63\x72\145\x61\164\x65\x20\141\x6e\40\141\x63\x63\157\x75\156\x74\40\x6f\x6e\40\x74\150\x69\163\x20\163\x69\x74\x65\x2c\x20\x70\x6c\x65\141\163\145\x20\143\x6f\156\x74\x61\x63\x74\40\164\x68\x65\x20\163\151\164\x65\40\141\x64\155\151\x6e\x69\x73\x74\x72\x61\x74\157\x72\x2e", $hV);
        goto WO;
        Bf:
        $wC = $jL->get("\x6d\151\156\x69\157\162\141\156\147\x65\137\x6f\x61\165\164\150\x5f\144\165\x70\x6c\x69\x63\141\164\x65\x5f\165\163\x65\162\x6e\141\x6d\x65") == 1 ? self::check_if_username_exist($this->name) : $this->name;
        $HZ = array("\x6e\141\155\x65" => $wC, "\x6d\141\x69\154" => $this->email, "\x70\141\x73\163" => \Drupal::service("\x70\x61\163\163\x77\x6f\x72\144\x5f\x67\x65\156\145\162\141\164\x6f\162")->generate(8));
        $HZ["\x73\164\x61\x74\165\x73"] = $this->create_disable_user == 1 ? 0 : 1;
        try {
            $t4 = User::create($HZ);
            $t4->save();
        } catch (\Exception $FH) {
            Utilities::anonymousRedirect($this->redirect_unregister, "\x45\162\162\157\162\x20\167\150\151\154\145\40\143\162\145\x61\x74\x69\156\x67\40\x61\143\143\x6f\x75\156\x74\40\x66\x6f\x72\40\x2d" . $wC, "\123\157\x6d\x65\x74\x68\x69\x6e\x67\40\167\x65\156\164\x20\x77\162\x6f\x6e\x67\x20\167\150\151\x6c\145\40\143\x72\x65\141\164\151\156\x67\x20\141\x63\x63\x6f\x75\156\x74\54\40\160\154\x65\141\163\x65\x20\143\x6f\x6e\x74\141\x63\x74\x20\x74\x68\145\40\x73\151\x74\x65\40\141\144\155\x69\x6e\x69\163\x74\162\x61\x74\157\162\x2e", $hV);
        }
        if (!($this->default_role != "\141\x75\164\150\x65\156\164\151\143\141\164\145\x64" && $this->enable_role_mapping)) {
            goto QY;
        }
        $t4->addRole($this->default_role);
        $t4->save();
        QY:
        \Drupal::logger("\x6d\x69\x6e\x69\157\162\141\156\x67\x65\137\157\141\x75\164\x68\x5f\x63\154\151\x65\x6e\x74")->notice("\x41\x20\156\x65\x77\40\165\x73\145\x72\40\74\x69\76" . $this->name . "\40\x3c\x2f\x69\76\40\150\141\163\40\x62\x65\x65\x6e\40\143\162\x65\x61\164\x65\144");
        $WB->invokeAll("\x6d\x6f\137\x70\157\163\164\x5f\165\163\145\162\x5f\x72\145\147\151\163\x74\145\162", [&$t4, &$ac]);
        $mn = $jL->get("\x6d\x69\x6e\x69\x6f\162\x61\x6e\x67\x65\137\157\141\165\164\150\x5f\162\145\x71\165\151\162\x65\137\160\162\157\146\151\x6c\145\x5f\x66\x69\145\x6c\x64");
        if (!($mn == 1)) {
            goto IQ;
        }
        Utilities::insert_user_in_profile_attributes_table($this->email);
        IQ:
        if (!$this->create_disable_user) {
            goto jk;
        }
        Utilities::save_SSO_report_data("\123\x55\x43\x43\105\123\x53\56\x20\x55\163\145\x72\x20" . $this->name . "\x20\x68\x61\163\x20\142\145\145\156\40\x63\162\x65\141\164\x65\144\x20\151\x6e\x20\x42\154\157\x63\x6b\x65\144\40\x73\x74\x61\164\165\163", $this->app_name, $this->name, $this->email);
        Utilities::anonymousRedirect($this->redirect_disable, "\101\40\156\145\167\40\x75\163\x65\162\40\x3c\151\76" . $this->name . "\40\74\x2f\x69\76\x20\150\x61\163\40\142\x65\145\156\x20\143\x72\145\x61\x74\x65\x64\40\x69\156\40\x42\154\x6f\143\x6b\x65\144\40\x73\x74\x61\164\x75\x73", '', $hV);
        jk:
        WO:
        return $t4;
    }
    public static function check_if_username_exist($wC)
    {
        $co = \Drupal::database();
        $NC = $co->query("\x53\105\x4c\105\103\124\40\156\141\x6d\x65\x20\x46\x52\117\x4d\x20\173\x75\163\x65\162\x73\x5f\146\x69\x65\154\144\x5f\144\141\164\x61\x7d\x20\x57\x48\x45\122\x45\40\x6e\141\x6d\x65\40\x4c\x49\x4b\105\40\47" . $wC . "\45\x27\x20\x4f\x52\104\105\x52\x20\x42\131\x20\x6e\141\155\145\x20\104\105\x53\103\73");
        $K8 = $NC->fetchAll();
        if (!(is_null($K8) || count($K8) == 0)) {
            goto YH;
        }
        return $wC;
        YH:
        if (!($K8[0]->name === $wC)) {
            goto F6;
        }
        return $wC . "\60\x31";
        F6:
        if (!isset($K8[0])) {
            goto BV;
        }
        $FL = intval(str_replace($wC, '', $K8[0]->name));
        $FL++;
        BV:
        return $FL < 10 ? $wC . "\x30" . $FL : $wC . $FL;
    }
}
