<?php


namespace Drupal\miniorange_saml;

use Drupal\Core\Link;
use Drupal\miniorange_saml\MiniorangeSAMLConstants;
class MiniorangeSAMLIDP
{
    private $id;
    private $mo_sp_idp_name;
    private $mo_sp_idp_issuer;
    private $mo_sp_nameid_format;
    private $mo_sp_sso_binding_type;
    private $mo_sp_login_url;
    private $mo_sp_show_login_url;
    private $mo_sp_login_link_text;
    private $mo_sp_slo_binding_type;
    private $mo_sp_logout_url;
    private $mo_sp_cert;
    private $mo_sp_sign_algorithm;
    private $mo_sp_sign_sso_and_slo_request;
    private $mo_sp_enable_login_with_saml;
    private $mo_saml_default_domain;
    private $mo_saml_idp_guest_account;
    private $mo_sp_send_slo_in_iframe;
    private $mo_sp_character_encoding;
    private $mo_sp_fetch_metadata_after_some_time;
    private $mo_saml_metadata_url;
    private $mo_saml_username_attribute;
    private $mo_saml_email_attribute;
    private $mo_saml_custom_attrs_map_arr;
    private $mo_saml_enable_rolemapping;
    private $mo_saml_disable_role_update;
    private $mo_saml_default_role;
    private $mo_saml_role_attr_name;
    private $mo_saml_role_mapping_arr;
    private $mo_saml_enable_profile_mapping;
    private $mo_saml_profile_type;
    private $mo_saml_profile_mapping_attributes;
    private $miniorange_saml_role_attr_separator;
    function __construct($cS = "\x6e\x65\x77")
    {
        if ($cS != "\x6e\145\x77") {
            goto ns;
        }
        $this->id = $cS;
        goto IM;
        ns:
        $Ei = \Drupal::database();
        try {
            $AY = $Ei->select("\155\151\x6e\151\157\162\141\156\x67\145\137\163\141\x6d\154\x5f\x69\144\160\x64\141\164\141", "\x6d\157\137\164\141\142\154\145")->fields("\x6d\157\x5f\x74\x61\142\x6c\145")->condition("\x69\144", $cS)->execute();
            $Nm = $AY->fetchAll();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        if (!isset($Nm)) {
            goto G_;
        }
        foreach ($this as $Bl => $h4) {
            $this->{$Bl} = $Nm[0]->{$Bl};
            Gr:
        }
        s6:
        G_:
        IM:
    }
    public function getTable()
    {
        try {
            return \Drupal::database()->select("\155\x69\x6e\151\157\162\141\156\x67\x65\137\x73\141\155\154\x5f\151\x64\x70\x64\141\x74\x61", "\x6d\x6f\x5f\164\141\142\x6c\x65")->fields("\x6d\157\137\x74\x61\x62\154\145")->execute()->fetchAll();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            return [];
        }
    }
    public function insert($Us, $Ty, $b8, $x5, $q1, $gp, $iQ, $Sp, $lU, $hI, $Ij, $RZ, $fu, $vD, $Sy, $fJ, $xd = 0, $u9 = '', $v9 = '')
    {
        $Ei = \Drupal::database();
        if (isset($hI)) {
            goto em;
        }
        $hI = 0;
        em:
        if (isset($xd)) {
            goto dN;
        }
        $xd = 0;
        dN:
        $QZ = array("\x6d\157\x5f\x73\160\137\151\x64\160\137\x6e\141\x6d\145" => $Us, "\155\157\137\163\x70\x5f\151\x64\x70\137\151\x73\x73\165\x65\x72" => $Ty, "\155\x6f\x5f\163\160\x5f\x6e\x61\155\x65\151\144\137\x66\157\x72\x6d\x61\x74" => $b8, "\x6d\157\x5f\163\160\137\163\163\x6f\137\142\x69\156\x64\151\156\147\137\x74\x79\x70\145" => $x5, "\155\157\137\x73\160\x5f\154\157\147\x69\x6e\x5f\165\162\x6c" => $q1, "\155\157\x5f\x73\x70\x5f\x73\x6c\157\137\x62\151\x6e\x64\151\x6e\x67\x5f\164\171\160\145" => $gp, "\x6d\157\137\x73\x70\137\154\x6f\x67\x6f\x75\164\137\165\x72\154" => $iQ, "\155\157\x5f\163\160\x5f\143\x65\x72\164" => $Sp, "\155\157\x5f\163\160\x5f\x73\151\x67\x6e\137\141\x6c\x67\x6f\162\x69\x74\x68\x6d" => $lU, "\x6d\157\x5f\x73\160\137\163\151\x67\x6e\137\x73\163\157\137\141\x6e\x64\137\x73\x6c\x6f\137\x72\145\161\165\145\163\164" => (int) $hI, "\155\x6f\x5f\x73\x70\x5f\x65\x6e\141\142\x6c\145\x5f\154\157\147\151\156\x5f\x77\x69\164\x68\137\163\141\x6d\x6c" => (int) $Ij, "\155\157\137\163\160\137\x66\145\164\x63\x68\x5f\155\x65\x74\141\144\141\164\x61\137\141\146\164\145\162\x5f\x73\x6f\155\145\x5f\164\x69\x6d\x65" => (int) $xd, "\155\x6f\x5f\163\x61\155\x6c\x5f\155\145\164\x61\144\141\x74\x61\x5f\x75\162\154" => $u9, "\x6d\x6f\137\163\141\155\x6c\x5f\x69\144\160\x5f\147\x75\x65\x73\164\x5f\141\143\143\x6f\165\x6e\164" => $v9, "\155\x6f\137\x73\x70\137\x73\x65\x6e\144\137\163\x6c\157\x5f\151\x6e\137\x69\x66\162\x61\155\x65" => (int) $vD, "\x6d\157\137\163\160\x5f\143\x68\141\x72\x61\x63\x74\145\x72\x5f\x65\156\x63\157\144\x69\156\147" => (int) $Sy, "\x6d\x6f\137\163\x70\137\163\x68\x6f\167\x5f\x6c\157\147\x69\156\137\165\162\154" => $RZ, "\155\157\137\x73\160\137\154\x6f\x67\151\x6e\x5f\x6c\x69\x6e\153\x5f\164\x65\170\x74" => $fu);
        $bg = \Drupal::config("\x6d\151\156\x69\157\162\141\x6e\147\145\137\x73\141\155\154\x2e\163\x65\x74\x74\x69\156\147\x73");
        if (!$bg->get("\155\x69\x6e\x69\x6f\162\141\x6e\x67\x65\x5f\163\x61\x6d\154\x5f\144\x65\146\141\165\154\164\x5f\x64\157\155\x61\151\x6e\x5f\x6d\x61\x70\x70\x69\x6e\147")) {
            goto mh;
        }
        $QZ["\x6d\157\x5f\163\141\155\154\137\x64\145\146\141\165\154\164\x5f\x64\x6f\x6d\141\151\156"] = $fJ;
        mh:
        if ($this->id == "\x6e\x65\167" || is_null($this->id)) {
            goto qG;
        }
        try {
            $Ei->update("\155\x69\x6e\x69\157\x72\141\x6e\x67\x65\137\163\141\155\x6c\x5f\151\x64\160\x64\x61\x74\x61")->fields($QZ)->condition("\x69\144", $this->id, "\x3d")->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        goto yn;
        qG:
        $dD = $this->getTable();
        foreach ($dD as $WM) {
            if (!($WM->mo_sp_idp_name == $Us)) {
                goto Pj;
            }
            \Drupal::messenger()->addError(t("\x54\x68\145\x20\x6e\141\x6d\145\x20\x6f\x66\40\x74\x68\x65\40\123\x65\162\166\151\143\145\40\120\x72\157\166\x69\x64\145\162\x20\141\x6c\x72\145\141\x64\x79\x20\145\x78\x69\x73\164\x73\x2c\x20\164\162\x79\40\167\151\x74\150\x20\141\x20\165\156\x69\x71\165\145\40\156\141\155\145\x2e"));
            return FALSE;
            Pj:
            if (!($WM->mo_sp_idp_issuer == $Ty)) {
                goto AL;
            }
            \Drupal::messenger()->addError(t("\x49\x44\120\x20\x77\x69\x74\x68\40\x73\x61\x6d\x65\x20\x65\x6e\x74\x69\x74\x79\40\151\144\x2f\111\163\163\165\145\x72\40\141\x6c\162\145\141\x64\x79\40\145\x78\151\163\x74\x73\x2e"));
            return FALSE;
            AL:
            ZA:
        }
        xP:
        $mA = $this->idpCount();
        $JB = Utilities::getNumberOfIDP();
        if ($JB > $mA) {
            goto tG;
        }
        \Drupal::messenger()->addError(t("\131\x6f\x75\x20\150\x61\166\145\x20\x65\170\143\x65\x65\144\145\x64\40\x74\150\x65\x20\x6c\151\x6d\151\x74\40\157\x66\40\111\x64\x65\156\164\151\x74\x79\40\120\162\157\x76\151\144\145\162\x73\x20\x79\157\165\40\143\141\x6e\x20\x63\x6f\x6e\146\x69\147\165\x72\145\x2e"));
        return false;
        goto G3;
        tG:
        try {
            $Ei->insert("\x6d\151\x6e\x69\157\x72\141\x6e\147\145\x5f\163\x61\155\154\137\x69\x64\x70\144\x61\164\x61")->fields($QZ)->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        $lk = $this->sqlQueryWithWhereClause("\x69\144", "\155\x6f\x5f\x73\x70\137\151\144\160\137\156\x61\x6d\145", $Us);
        return $lk[0]->id;
        G3:
        yn:
        return TRUE;
    }
    public function upload_metadata($ug, $UT = false)
    {
        $Ze = new \DOMDocument();
        $Ze->loadXML($ug);
        restore_error_handler();
        $ny = $Ze->firstChild;
        if (!empty($ny)) {
            goto cv;
        }
        \Drupal::messenger()->addError(t("\x50\x6c\x65\x61\163\145\x20\x70\x72\157\x76\151\144\145\x20\x61\x20\x76\141\154\151\144\40\x6d\145\164\x61\144\x61\x74\141\x20\146\x69\154\145\56"));
        return FALSE;
        goto MG;
        cv:
        $jH = new MetadataReader($Ze);
        $yB = $jH->getIdentityProviders();
        if (!empty($yB)) {
            goto tI;
        }
        \Drupal::messenger()->addError(t("\x50\154\x65\141\x73\x65\40\x70\162\157\166\x69\x64\x65\x20\x61\40\x76\141\x6c\x69\x64\x20\155\x65\x74\141\144\x61\164\141\40\146\x69\154\145\56"));
        return FALSE;
        tI:
        $Ei = \Drupal::database();
        foreach ($yB as $Bl => $Vn) {
            $gh = $Vn->getLoginURL("\110\x54\x54\120\55\122\x65\144\x69\x72\145\x63\x74");
            $iQ = $Vn->getLogoutURL("\110\124\x54\120\55\x52\145\144\151\162\x65\143\x74");
            if (!empty($gh)) {
                goto Cj;
            }
            $gh = $Vn->getLoginURL("\110\x54\124\120\x2d\120\117\x53\x54");
            Cj:
            if (!empty($iQ)) {
                goto bx;
            }
            $iQ = $Vn->getLogoutURL("\110\124\x54\120\x2d\x50\117\x53\x54");
            bx:
            $Ik = $Vn->getEntityID();
            $OB = $Vn->getSigningCertificate();
            $Sp = serialize($OB);
            $at = $Vn->getNameIdFormat();
            $sA = $this->getMaxID() + 1;
            $dD = $this->getTable();
            $S8 = $this->getIdps();
            $Us = Utilities::getIdpNameFromURL($gh, $S8);
            $kr = $this->id != "\156\145\167" ? $this->id : $sA;
            foreach ($dD as $WM) {
                if (!($WM->mo_sp_idp_issuer != $this->mo_sp_idp_issuer && $WM->mo_sp_idp_issuer == $Ik)) {
                    goto Nv;
                }
                $nz = Link::createFromRoute("\x68\x65\x72\x65", "\x6d\x69\156\x69\157\162\x61\x6e\x67\145\137\163\141\155\x6c\x2e\163\x70\137\163\145\x74\165\160", [], ["\161\165\145\x72\171" => ["\151\144" => $WM->id]])->toString();
                \Drupal::messenger()->addError(t("\111\104\x50\x20\167\x69\164\150\40\163\141\155\145\40\145\x6e\x74\151\164\x79\x2d\x69\144\57\151\163\163\165\x65\162\40\141\154\162\x65\141\x64\x79\40\145\x78\151\163\x74\x73\56\x20\x43\154\151\x63\x6b\x20\100\150\x65\x72\x65\x20\164\157\40\x75\160\144\141\164\145\x20\x63\x6f\156\x66\x69\x67\x75\x72\x61\x74\151\157\x6e\x2e", ["\100\x68\145\162\145" => $nz]));
                return FALSE;
                Nv:
                xK:
            }
            lp:
            $Bf = array("\x6d\157\x5f\163\160\x5f\151\144\160\x5f\156\x61\x6d\x65" => $Us, "\155\157\137\163\x70\137\x73\x73\157\137\x62\151\x6e\x64\x69\x6e\x67\137\x74\171\x70\145" => "\110\124\x54\120\55\122\x65\144\x69\x72\145\143\164", "\x6d\x6f\x5f\163\160\137\x73\154\157\x5f\x62\151\156\x64\151\x6e\147\137\164\171\x70\145" => "\110\124\124\120\x2d\122\x65\x64\151\162\x65\143\164", "\155\157\x5f\x73\160\137\163\151\147\156\137\141\154\147\x6f\x72\x69\x74\150\x6d" => "\122\x53\x41\x5f\x53\x48\x41\x32\65\66", "\x6d\x6f\137\x73\x70\137\x73\151\147\156\137\x73\x73\x6f\137\141\x6e\x64\137\x73\x6c\x6f\x5f\162\145\161\x75\x65\163\164" => 0, "\x6d\x6f\137\x73\x70\x5f\x65\x6e\x61\142\x6c\145\x5f\x6c\x6f\147\x69\156\137\167\x69\x74\x68\137\x73\141\155\x6c" => 1, "\x6d\157\137\x73\160\x5f\146\x65\x74\x63\x68\x5f\x6d\x65\x74\x61\144\141\164\141\x5f\141\146\164\x65\x72\x5f\x73\x6f\x6d\145\137\x74\x69\x6d\145" => 0, "\x6d\x6f\137\163\141\x6d\154\137\x6d\145\x74\x61\x64\141\164\141\137\x75\162\x6c" => '', "\155\157\x5f\x73\x70\137\x73\145\156\x64\137\x73\x6c\157\x5f\151\x6e\137\x69\x66\162\x61\x6d\x65" => 0, "\155\x6f\137\163\x70\x5f\143\150\x61\162\x61\x63\x74\145\x72\x5f\x65\156\143\157\x64\151\x6e\x67" => 0, "\x6d\157\x5f\x73\x70\137\163\x68\157\167\x5f\x6c\x6f\147\151\156\137\165\162\x6c" => 1, "\x6d\157\137\x73\160\x5f\x6c\x6f\147\x69\x6e\x5f\x6c\x69\156\x6b\137\164\145\x78\164" => "\114\x6f\x67\40\x69\156\x20\x77\151\x74\x68\40" . $Us);
            $zu = ["\x6d\157\137\163\x70\137\151\144\160\137\x69\163\163\165\145\162" => $Ik, "\155\157\x5f\x73\160\137\156\141\155\x65\151\x64\x5f\x66\157\x72\x6d\x61\x74" => $at, "\155\x6f\137\163\160\137\x6c\x6f\147\151\x6e\x5f\165\162\x6c" => $gh, "\x6d\157\x5f\163\160\137\154\157\x67\x6f\x75\x74\137\165\162\x6c" => $iQ, "\x6d\157\x5f\x73\160\137\143\x65\162\x74" => $Sp];
            $QZ = $this->id == "\x6e\145\x77" ? $Bf + $zu : $zu;
            $uq = $this->id == "\x6e\x65\167" ? "\x73\141\x76\x65\144" : "\165\160\x64\141\x74\145\x64";
            try {
                $Ei->merge("\x6d\151\156\151\x6f\x72\141\156\x67\x65\137\163\x61\155\154\137\151\144\160\144\x61\164\141")->key("\x69\144", $kr)->fields($QZ)->execute();
                \Drupal::messenger()->addMessage(t("\103\x6f\x6e\x66\151\x67\165\x72\141\x74\x69\157\x6e\x73\40\100\x6f\160\x65\x72\x61\164\151\x6f\156\x4d\157\x64\x65\x20\163\165\143\143\145\163\x73\146\165\154\x6c\x79\56\x20\x59\157\165\x20\x63\141\156\x20\156\x6f\x77\x20\164\x65\163\164\x20\x74\x68\145\40\x63\157\x6e\156\x65\143\164\151\157\x6e\163\x20\142\171\x20\x63\154\x69\x63\x6b\151\156\x67\40\157\x6e\x20\164\x68\x65\x20\x22\124\145\x73\x74\x20\x43\x6f\x6e\146\151\147\165\162\141\164\x69\x6f\156\42\40\x62\165\164\164\x6f\156\40\x62\145\x6c\x6f\167\x2e", ["\100\x6f\x70\x65\162\141\164\x69\x6f\x6e\x4d\x6f\x64\145" => $uq]));
                return $kr;
            } catch (\Exception $rH) {
                $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            }
            g8:
        }
        z6:
        MG:
    }
    public function updateMappingInfo($QZ)
    {
        $Ei = \Drupal::database();
        try {
            $Ei->update("\155\x69\x6e\x69\157\x72\141\x6e\147\x65\x5f\x73\141\155\154\137\x69\x64\x70\x64\141\x74\141")->fields($QZ)->condition("\x69\144", $this->id, "\75")->execute();
            return TRUE;
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            return FALSE;
        }
    }
    public function sqlQueryWithWhereClause($Vv, $mo, $tT)
    {
        $Ei = \Drupal::database();
        $Az = $Vv == "\x2a" || empty($Vv) ? [] : [$Vv];
        try {
            $AY = $Ei->select("\155\151\156\x69\157\162\x61\x6e\147\145\137\163\x61\155\x6c\137\151\144\160\x64\141\164\141", "\155\x6f\x5f\x74\141\142\154\145")->fields("\x6d\x6f\x5f\164\x61\142\154\x65", $Az)->condition($mo, $tT)->execute();
            return $AY->fetchAll();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            return [];
        }
    }
    public function sqlQuery($Vv)
    {
        $Ei = \Drupal::database();
        $Az = $Vv == "\52" || empty($Vv) ? [] : [$Vv];
        try {
            $AY = $Ei->select("\x6d\151\156\151\x6f\x72\141\156\x67\x65\x5f\163\141\155\x6c\137\x69\x64\x70\144\141\164\x61", "\x6d\157\x5f\x74\x61\x62\154\x65")->fields("\155\x6f\x5f\164\x61\x62\x6c\x65", $Az)->execute();
            return $AY->fetchAll();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            return [];
        }
    }
    public function store_metadata_url($cS, $xd, $u9)
    {
        $Ei = \Drupal::database();
        if (MiniorangeSAMLConstants::PLUGIN_VERSION == MiniorangeSAMLConstants::ENTERPRISE_VERSION && $xd == 1) {
            goto yz;
        }
        $v4 = array("\155\157\137\163\160\x5f\x66\x65\164\x63\x68\x5f\x6d\145\x74\x61\x64\141\164\x61\137\141\146\x74\x65\x72\x5f\163\x6f\x6d\x65\137\x74\151\x6d\145" => $xd, "\155\x6f\x5f\163\141\155\154\x5f\x6d\x65\164\141\x64\141\x74\x61\137\165\x72\154" => '');
        goto H7;
        yz:
        $v4 = array("\x6d\157\137\x73\x70\x5f\x66\x65\164\x63\150\x5f\155\145\164\141\x64\x61\x74\x61\137\x61\146\x74\145\x72\137\163\x6f\155\x65\x5f\x74\151\x6d\x65" => $xd, "\x6d\x6f\x5f\x73\x61\155\x6c\x5f\x6d\145\164\x61\x64\141\164\x61\137\x75\162\x6c" => $u9);
        H7:
        try {
            $Ei->update("\x6d\151\x6e\151\x6f\x72\141\x6e\x67\145\x5f\x73\x61\155\154\x5f\x69\x64\160\144\141\x74\141")->fields($v4)->condition("\x69\144", $cS, "\x3d")->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
    }
    public function delete()
    {
        try {
            \Drupal::database()->delete("\x6d\151\156\x69\157\162\141\x6e\x67\x65\137\163\141\155\x6c\137\151\x64\160\x64\x61\164\141")->condition("\151\144", $this->id)->execute();
            \Drupal::messenger()->addMessage(t("\103\157\156\x66\151\147\x75\x72\x61\164\x69\x6f\x6e\163\40\x66\x6f\x72\x20\x25\151\x64\160\116\x61\155\145\40\x68\141\163\x20\x62\x65\x65\156\x20\144\x65\x6c\145\164\x65\144\x20\163\x75\x63\143\145\x73\x73\x66\165\154\154\171\56", ["\x25\x69\x64\x70\116\x61\x6d\145" => $this->getMoSpIdpName()]));
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
    }
    public function idpCount()
    {
        try {
            $Ei = \Drupal::database();
            $AY = $Ei->select("\x6d\x69\156\x69\157\162\141\156\x67\145\137\x73\x61\155\154\x5f\151\x64\160\x64\141\164\x61", "\x6d\157\137\164\141\142\154\145");
            $AY->addExpression("\103\117\x55\x4e\124\x28\52\x29", "\143\157\x75\156\164");
            return $AY->execute()->fetchField();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
            return "\x39\x39\x39\71";
        }
    }
    public function updateCert($HE)
    {
        $Ei = \Drupal::database();
        try {
            $Ei->update("\x6d\151\x6e\x69\x6f\x72\x61\x6e\x67\145\137\x73\x61\155\154\x5f\151\144\x70\144\x61\x74\x61")->fields(["\155\x6f\x5f\x73\x70\x5f\143\x65\x72\x74" => $HE])->condition("\151\144", $this->id, "\x3d")->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
    }
    public function fetchMetadataUrl()
    {
        $Nm = $this->sqlQueryWithWhereClause("\155\x6f\x5f\x73\x61\x6d\154\x5f\x6d\x65\164\x61\144\x61\164\x61\x5f\x75\x72\x6c", "\155\157\137\x73\x70\x5f\146\x65\164\x63\150\x5f\155\145\x74\x61\144\141\x74\x61\137\x61\146\x74\145\x72\137\163\x6f\155\x65\137\164\x69\x6d\145", 1);
        $Lw = array();
        if (empty($Nm)) {
            goto Q1;
        }
        foreach ($Nm[0] as $lk) {
            array_push($Lw, $lk);
            Y2:
        }
        FQ:
        Q1:
        return $Lw;
    }
    public function getIdps()
    {
        $aV = [];
        try {
            $xI = $this->sqlQuery("\x6d\157\137\163\160\x5f\x69\x64\160\x5f\x6e\141\155\145");
            foreach ($xI as $Nm) {
                $aV[] = $Nm->mo_sp_idp_name;
                vP:
            }
            yE:
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        return $aV;
    }
    public function disableSAMLLogin()
    {
        $Ei = \Drupal::database();
        try {
            $Ei->update("\x6d\x69\156\x69\x6f\162\x61\156\x67\145\x5f\163\x61\155\x6c\137\151\144\x70\x64\141\164\141")->fields(["\x6d\x6f\137\163\160\137\145\x6e\x61\x62\154\145\x5f\154\157\147\151\156\x5f\167\151\164\150\137\x73\141\155\x6c" => 0])->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
    }
    public function toggleSsoStatus()
    {
        $Ei = \Drupal::database();
        $ei = $this->getMoSpEnableLoginWithSaml() ? 0 : 1;
        try {
            $Ei->update("\x6d\x69\156\x69\x6f\x72\x61\x6e\x67\145\137\x73\141\x6d\x6c\137\151\x64\x70\x64\141\164\x61")->fields(["\155\157\x5f\x73\160\137\x65\156\141\x62\x6c\x65\x5f\154\157\147\x69\x6e\x5f\167\151\x74\150\x5f\163\141\155\x6c" => $ei])->condition("\151\144", $this->id, "\75")->execute();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
    }
    public function getDefaultDomain()
    {
        $Ei = \Drupal::database();
        $Nm = array();
        try {
            $pg = $Ei->select("\x6d\151\x6e\151\x6f\x72\141\156\147\145\x5f\x73\141\155\154\x5f\x69\x64\x70\144\x61\164\141", "\155\x6f\x5f\x74\x61\x62\154\145")->fields("\155\157\137\164\x61\142\x6c\145", ["\x6d\x6f\137\x73\x70\137\x69\x64\x70\137\156\x61\x6d\145", "\155\x6f\137\163\141\155\x6c\137\144\x65\x66\141\x75\154\164\137\x64\157\155\x61\151\156"])->execute()->fetchAll();
            foreach ($pg as $h4) {
                if (!isset($h4->mo_saml_default_domain)) {
                    goto hZ;
                }
                $Nm[$h4->mo_sp_idp_name] = explode("\x3b", $h4->mo_saml_default_domain);
                hZ:
                bT:
            }
            B7:
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        return $Nm;
    }
    public function getMaxID()
    {
        $Ei = \Drupal::database();
        $cS = "\x2d\x31";
        try {
            $AY = $Ei->select("\x6d\151\156\x69\157\162\x61\156\147\145\x5f\163\141\155\x6c\137\x69\x64\160\144\141\x74\141", "\x6d\157\137\x74\141\x62\x6c\x65");
            $AY->addExpression("\115\x41\130\x28\x69\x64\x29", "\x69\144");
            $cS = $AY->execute()->fetchField();
        } catch (\Exception $rH) {
            $this->showSqlErrors($rH, __LINE__, __FUNCTION__, __FILE__);
        }
        return $cS;
    }
    public function showSqlErrors(\Exception $rH, $gN, $r0, $ug)
    {
        global $base_url;
        $ub = $base_url . "\x2f\x61\x64\155\151\156\57\x72\145\x70\x6f\x72\164\x73\57\144\x62\x6c\x6f\147\77\x74\x79\x70\145\45\x35\102\45\65\104\75\155\151\156\x69\x6f\162\141\156\x67\145\137\x73\x61\x6d\154";
        $Qq = "\40\50\151\x6e\40\x66\165\x6e\143\164\151\157\x6e\x20{$r0}\x28\x29\x20\x6c\151\156\x65\x20{$gN}\x20\157\x66\x20{$ug}\51";
        \Drupal::logger("\155\151\156\151\x6f\x72\x61\x6e\147\x65\x5f\x73\x61\x6d\x6c")->error("\x3c\x62\x3e\105\162\x72\157\162\x3a\x3c\x2f\x62\x3e\x20" . $rH->getMessage() . $Qq . "\x3c\142\x72\76\x3c\142\162\x3e\74\142\x3e\123\164\141\x63\153\40\x54\x72\x61\x63\145\72\x3c\x2f\142\76\74\x70\162\145\x3e\x3c\x63\x6f\x64\x65\x3e" . print_r($rH->getTraceAsString(), TRUE) . "\74\57\x70\x72\145\x3e\x3c\x2f\143\x6f\x64\x65\x3e");
        \Drupal::messenger()->addError(t("\x53\x6f\x6d\145\x74\150\x69\156\147\x20\x77\x65\156\164\x20\x77\x72\157\156\147\56\40\120\154\145\x61\163\x65\x20\x73\x65\145\40\x3c\141\40\x68\162\x65\x66\75\x22\x3a\165\x72\154\x22\x20\x74\x61\162\x67\145\x74\x3d\42\x5f\x62\x6c\x61\x6e\153\x22\76\x72\x65\143\x65\x6e\x74\x20\x6c\157\147\x73\74\57\x61\x3e\40\x66\x6f\162\40\155\x6f\162\x65\x20\x64\x65\164\141\151\154\x73\56", ["\x3a\x75\162\x6c" => $ub]));
    }
    public function getId()
    {
        return $this->id;
    }
    public function getMoSpFetchMetadataAfterSomeTime()
    {
        return $this->mo_sp_fetch_metadata_after_some_time;
    }
    public function getMoSamlMetadataUrl()
    {
        return $this->mo_saml_metadata_url;
    }
    public function getMoSpId()
    {
        return $this->id;
    }
    public function getMoSpIdpName()
    {
        return $this->mo_sp_idp_name;
    }
    public function getMoSpIdpIssuer()
    {
        return $this->mo_sp_idp_issuer;
    }
    public function getMoSpNameidFormat()
    {
        return $this->mo_sp_nameid_format;
    }
    public function getMoSpSsoBindingType()
    {
        return $this->mo_sp_sso_binding_type;
    }
    public function getMoSpLoginUrl()
    {
        return $this->mo_sp_login_url;
    }
    public function getMoSpSloBindingType()
    {
        return $this->mo_sp_slo_binding_type;
    }
    public function getMoSpLogoutUrl()
    {
        return $this->mo_sp_logout_url;
    }
    public function getMoIDPGuestAccount()
    {
        return $this->mo_saml_idp_guest_account;
    }
    public function getMoSpCert()
    {
        return $this->mo_sp_cert;
    }
    public function getMoSpSignAlgorithm()
    {
        return $this->mo_sp_sign_algorithm;
    }
    public function getMoSpSignSsoAndSloRequest()
    {
        return $this->mo_sp_sign_sso_and_slo_request;
    }
    public function getMoSpEnableLoginWithSaml()
    {
        return $this->mo_sp_enable_login_with_saml;
    }
    public function getMoSamlDefaultDomain()
    {
        return $this->mo_saml_default_domain;
    }
    public function getMoSamlUsernameAttribute()
    {
        return $this->mo_saml_username_attribute;
    }
    public function getMoSamlEmailAttribute()
    {
        return $this->mo_saml_email_attribute;
    }
    public function getMoSamlCustomAttrsMapArr()
    {
        return $this->mo_saml_custom_attrs_map_arr;
    }
    public function getMoSamlEnableRolemapping()
    {
        return $this->mo_saml_enable_rolemapping;
    }
    public function getMoSamlDisableRoleUpdate()
    {
        return $this->mo_saml_disable_role_update;
    }
    public function getMoSamlDefaultRole()
    {
        return $this->mo_saml_default_role;
    }
    public function getMoSamlRoleAttrName()
    {
        return $this->mo_saml_role_attr_name;
    }
    public function getMoSamlRoleMappingArr()
    {
        return $this->mo_saml_role_mapping_arr;
    }
    public function getMoSpSendSloInIframe()
    {
        return $this->mo_sp_send_slo_in_iframe;
    }
    public function getMoSpCharacterEncoding()
    {
        return $this->mo_sp_character_encoding;
    }
    public function getMoSamlEnableProfileMapping()
    {
        return $this->mo_saml_enable_profile_mapping;
    }
    public function getMoSamlProfileType()
    {
        return $this->mo_saml_profile_type;
    }
    public function getMoSamlProfileMappingAttributes()
    {
        return $this->mo_saml_profile_mapping_attributes;
    }
    public function getMoSpShowLoginUrl()
    {
        return $this->mo_sp_show_login_url;
    }
    public function getMoSpLoginLinkText()
    {
        return $this->mo_sp_login_link_text;
    }
    public function getMoSamlRoleAttrSeperator()
    {
        return $this->miniorange_saml_role_attr_separator;
    }
}
