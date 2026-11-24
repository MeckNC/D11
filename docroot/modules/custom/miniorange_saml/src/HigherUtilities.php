<?php


namespace Drupal\miniorange_saml;

use Drupal\Core\Url;
use Drupal\profile\Entity\ProfileType;
use Drupal\user\Entity\User;
use Drupal\profile\Entity\Profile;
use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityStorageException;
use DOMDocument;
class HigherUtilities
{
    public static function saveSubmitForm($o3, $tW)
    {
        if (!(empty($o3) || empty($tW))) {
            goto U8;
        }
        \Drupal::messenger()->addError(t("\x54\150\145\x20\74\142\76\x3c\165\76\130\56\x35\60\71\40\x50\x72\x69\x76\x61\164\x65\40\103\145\x72\x74\151\x66\151\143\141\164\145\74\57\x75\76\74\x2f\142\76\40\x61\156\x64\x20\74\x62\x3e\74\165\76\x58\x2e\x35\60\71\40\120\165\142\154\x69\x63\40\x43\x65\162\x74\151\x66\x69\x63\x61\x74\145\x3c\57\165\x3e\74\57\x62\76\40\146\151\145\x6c\x64\x73\x20\x61\162\145\40\155\141\156\144\x61\164\157\162\171\56"));
        return;
        U8:
        $F3 = Utilities::sanitize_certificate($o3);
        $wN = Utilities::sanitize_private_key($tW);
        $KL = \Drupal::configFactory()->getEditable("\x6d\x69\156\151\157\162\141\156\x67\145\137\163\x61\x6d\x6c\x2e\163\145\164\164\x69\x6e\147\x73");
        $KL->set("\155\151\156\151\157\x72\x61\x6e\x67\145\x5f\x73\x61\x6d\154\137\160\165\142\x6c\137\143\145\x72\x74\151\x66\x69\143\141\x74\x65", $F3)->save();
        $KL->set("\x6d\x69\x6e\151\x6f\162\x61\156\x67\x65\x5f\x73\141\155\154\137\x70\x72\151\x76\141\x74\x65\137\143\x65\x72\x74\x69\146\x69\x63\x61\x74\x65", $wN)->save();
        \Drupal::messenger()->addMessage(t("\x43\165\163\164\157\155\40\x43\145\162\x74\x69\x66\151\x63\141\x74\x65\x20\x75\160\144\141\x74\145\x64\40\163\165\143\143\x65\x73\163\x66\x75\154\154\x79\x2e\40\x50\154\145\141\163\145\40\165\x70\x64\x61\164\145\x20\x79\x6f\165\162\x20\x49\144\x65\x6e\x74\x69\164\x79\40\120\162\x6f\x76\151\144\145\162\x20\x63\157\x6e\146\151\147\165\162\x61\164\x69\x6f\x6e\40\167\x69\164\x68\x20\156\x65\x77\40\155\145\164\x61\x64\x61\164\141\40\x66\x69\x6c\145\56"), "\163\164\141\x74\x75\x73");
    }
    public static function reset_custom_certificate()
    {
        $KL = \Drupal::configFactory()->getEditable("\155\x69\x6e\151\x6f\162\141\156\147\145\137\163\x61\x6d\154\56\x73\x65\164\164\151\156\x67\x73");
        $KL->clear("\155\x69\156\151\x6f\162\x61\x6e\x67\145\137\163\x61\x6d\154\x5f\160\165\142\x6c\137\x63\x65\x72\164\x69\x66\151\x63\141\x74\x65")->save();
        $KL->clear("\155\x69\156\x69\x6f\162\x61\156\x67\145\137\163\141\x6d\154\x5f\x70\x72\x69\x76\x61\x74\x65\137\x63\145\162\x74\151\x66\151\143\141\164\145")->save();
        \Drupal::messenger()->addMessage(t("\x43\x75\163\x74\157\155\x20\x43\145\162\164\x69\x66\x69\x63\x61\164\x65\40\122\145\155\x6f\x76\x65\144\40\x73\165\143\143\145\x73\163\x66\x75\x6c\x6c\x79\x2e\40\120\x6c\145\141\163\x65\x20\165\160\144\x61\x74\x65\x20\171\157\165\162\40\111\x64\145\156\x74\x69\164\x79\40\x50\x72\157\x76\151\144\145\x72\40\143\157\x6e\146\151\x67\x75\x72\x61\164\x69\157\x6e\x20\167\x69\x74\150\40\156\145\167\x20\x6d\x65\x74\141\144\x61\164\141\40\x66\151\x6c\145\56"), "\163\164\141\164\165\x73");
    }
    public static function generate_custom_certificate($zW, $jv, $e3, $aU, $rf, $nw, $ec, $rl)
    {
        if (!(empty($zW) || empty($jv) || empty($e3) || empty($aU) || empty($rf))) {
            goto AT;
        }
        \Drupal::messenger()->addError(t("\124\x68\145\40\x3c\x62\x3e\x3c\x75\76\x43\157\x75\x6e\164\x72\171\x20\143\157\x64\145\x20\x3c\x2f\165\x3e\74\57\x62\76\54\x20\x3c\x62\76\x3c\165\x3e\x53\164\141\x74\x65\40\x6e\x61\155\145\74\57\x75\x3e\74\57\x62\x3e\40\54\x20\74\165\x3e\x3c\142\76\x43\157\x6d\160\x61\156\x79\x20\156\x61\x6d\145\74\x2f\142\76\74\x2f\165\76\40\x2c\40\x3c\165\76\x3c\x62\x3e\40\x55\x6e\x69\164\40\x6e\x61\155\145\74\57\x62\76\74\57\x75\76\x20\x61\x6e\144\40\74\165\x3e\74\142\76\x43\157\x6d\155\157\156\x20\156\x61\155\145\x3c\57\142\76\x3c\57\x75\x3e\x20\146\151\145\154\x64\x73\x20\141\162\x65\x20\155\x61\x6e\144\x61\x74\x6f\162\171\56"));
        return;
        AT:
        $KL = \Drupal::configFactory()->getEditable("\155\x69\x6e\151\157\162\x61\x6e\x67\145\x5f\x73\141\x6d\x6c\56\163\x65\164\164\151\156\x67\x73");
        $KL->set("\x6d\x6f\137\163\x61\x6d\x6c\x5f\143\x6f\165\156\x74\x72\171\x5f\x63\157\x64\145\137\x74\x65\x78\x74", $zW)->save();
        $KL->set("\155\x6f\137\163\141\x6d\x6c\137\143\145\162\164\151\146\x69\143\141\x74\x65\137\163\x74\x61\164\145\x5f\x6e\141\155\145", $jv)->save();
        $KL->set("\x6d\x6f\137\163\141\x6d\154\x5f\143\145\162\x74\x69\x66\x69\x63\141\164\145\137\143\157\155\160\x61\156\171\x5f\156\x61\155\x65", $e3)->save();
        $KL->set("\155\151\x6e\151\157\x72\x61\156\x67\x65\x5f\163\141\x6d\154\x5f\165\x6e\151\x74\137\x6e\141\155\x65", $aU)->save();
        $KL->set("\155\157\x5f\x73\141\155\154\x5f\x63\145\x72\x74\x69\146\151\143\x61\x74\145\137\143\157\155\x6d\x6f\x6e\x5f\156\x61\155\145", $rf)->save();
        $KL->set("\x6d\157\137\163\141\x6d\x6c\x5f\x73\145\154\x65\x63\164\x5f\x64\151\x67\x65\163\164\137\141\x6c\147\x6f", $nw)->save();
        $KL->set("\155\157\x5f\x73\x61\x6d\154\x5f\x73\145\x6c\x65\x63\x74\x5f\x70\x72\151\x76\141\164\145\137\x6b\145\x79\137\x62\151\x74", $ec)->save();
        $KL->set("\155\x6f\137\163\x61\x6d\154\137\163\x65\154\x65\143\x74\137\x76\141\x6c\x69\144\137\x64\141\x79\163", $rl)->save();
        $lW = \Drupal::config("\x6d\151\x6e\151\157\162\x61\x6e\147\x65\x5f\x73\x61\x6d\154\x2e\x73\x65\164\x74\x69\x6e\x67\x73")->get("\155\151\156\151\157\162\141\x6e\147\x65\137\x73\x61\x6d\154\137\x63\x75\x73\x74\157\x6d\x65\162\x5f\x61\x64\x6d\x69\156\x5f\x65\155\141\151\154");
        $Yt = array("\143\157\165\x6e\x74\162\x79\116\x61\155\x65" => $zW, "\163\164\141\x74\x65\x4f\162\120\x72\157\166\x69\156\x63\145\x4e\141\155\145" => $jv, "\x6f\162\147\141\x6e\x69\x7a\x61\x74\x69\157\x6e\x4e\141\155\145" => $e3, "\x6f\x72\147\x61\156\151\172\141\x74\151\x6f\x6e\141\154\125\156\x69\x74\x4e\x61\155\145" => $aU, "\x63\x6f\x6d\x6d\x6f\156\116\x61\155\x65" => $rf, "\145\x6d\141\151\x6c\101\144\144\x72\145\x73\163" => $lW);
        if (self::generateCertificate($Yt, $nw, $ec, $rl)) {
            goto Kj;
        }
        \Drupal::messenger()->addError(t("\105\x72\x72\157\x72\40\x77\x68\x69\x6c\145\x20\147\x65\156\x65\162\x61\164\151\156\147\x20\x63\x75\163\164\157\x6d\40\143\x65\162\x74\x69\x66\x69\143\141\x74\x65\x73\x2e"));
        goto a9;
        Kj:
        \Drupal::messenger()->addMessage(t("\123\x75\143\x63\145\x73\x73\146\x75\154\x6c\171\x20\x67\145\x6e\x65\162\x74\x61\x74\x65\x64\x20\156\x65\167\x20\143\145\x72\164\x69\x66\151\143\x61\164\145\x73\x2e\40\x50\154\x65\x61\163\x65\x20\x75\x70\144\141\x74\145\x20\x79\x6f\x75\162\x20\x49\x64\145\156\164\151\x74\171\40\120\162\157\x76\151\x64\x65\x72\x20\x63\x6f\156\146\151\x67\165\162\x61\x74\x69\157\156\x20\167\x69\x74\x68\40\x6e\x65\x77\x20\155\x65\164\x61\x64\x61\x74\x61\x20\x66\x69\154\145\56"), "\x73\x74\x61\164\165\x73");
        a9:
    }
    public static function clear_genrate_certificate_data()
    {
        $KL = \Drupal::configFactory()->getEditable("\155\151\x6e\x69\157\x72\x61\x6e\x67\x65\137\163\141\x6d\154\x2e\163\145\164\164\151\156\x67\163");
        $KL->clear("\155\x6f\137\163\141\155\x6c\x5f\x63\x6f\x75\x6e\164\162\x79\x5f\x63\157\144\145\137\x74\145\x78\x74")->save();
        $KL->clear("\x6d\157\x5f\163\x61\x6d\154\137\x63\145\x72\x74\151\x66\151\x63\141\x74\145\137\163\x74\141\164\x65\x5f\x6e\141\x6d\x65")->save();
        $KL->clear("\x6d\x6f\x5f\x73\x61\x6d\154\x5f\143\145\x72\x74\x69\146\x69\x63\141\164\145\137\x63\157\x6d\x70\141\x6e\x79\137\x6e\x61\x6d\145")->save();
        $KL->clear("\x6d\x69\x6e\151\x6f\162\x61\156\x67\x65\x5f\x73\141\x6d\x6c\x5f\165\x6e\151\x74\x5f\x6e\x61\155\145")->save();
        $KL->clear("\155\x6f\x5f\x73\x61\x6d\154\x5f\x63\x65\x72\x74\151\x66\151\x63\141\164\145\137\x63\x6f\155\155\157\x6e\137\156\141\155\145")->save();
        $KL->clear("\155\x6f\x5f\x73\141\155\154\137\163\145\x6c\x65\143\164\x5f\x64\151\147\145\163\164\x5f\x61\x6c\147\x6f")->save();
        $KL->clear("\155\157\x5f\x73\141\155\x6c\x5f\x73\145\154\145\143\164\137\x70\162\151\166\x61\164\145\137\153\x65\171\x5f\x62\x69\x74")->save();
        $KL->clear("\x6d\x6f\137\x73\141\155\x6c\x5f\163\145\x6c\x65\143\164\x5f\x76\141\154\151\144\x5f\x64\141\x79\163")->save();
        \Drupal::messenger()->addMessage(t("\107\x65\156\145\x72\x61\x74\145\40\x43\x75\163\164\157\155\x20\103\145\x72\x74\x69\x66\x69\x63\141\164\145\x20\144\141\x74\x61\x20\x63\154\x65\x61\x72\x65\x64\x20\163\165\143\x63\x65\x73\x73\x66\x75\154\154\x79\x2e"), "\x73\164\141\x74\x75\x73");
    }
    public static function generateCertificate($Yt, $nw, $ec, $rl)
    {
        $JI = dirname(dirname(__FILE__)) . DIRECTORY_SEPARATOR . "\162\x65\x73\157\165\x72\x63\x65\x73" . DIRECTORY_SEPARATOR . "\x6f\x70\x65\x6e\x73\x73\154\56\x63\156\x66";
        $bg = array("\x63\157\x6e\146\x69\147" => $JI, "\144\x69\147\145\163\164\137\141\x6c\x67" => $nw, "\160\162\151\x76\141\x74\x65\x5f\x6b\145\171\x5f\x62\151\x74\163" => $ec, "\160\162\x69\x76\x61\x74\145\137\x6b\x65\x79\x5f\164\x79\160\145" => OPENSSL_KEYTYPE_RSA);
        $Pk = openssl_pkey_new($bg);
        $pw = openssl_csr_new($Yt, $Pk, $bg);
        if (!($pw === FALSE)) {
            goto BE;
        }
        return FALSE;
        BE:
        $be = openssl_csr_sign($pw, null, $Pk, $rl, $bg, time());
        openssl_x509_export($be, $gm);
        openssl_pkey_export($Pk, $uU, null, $bg);
        openssl_csr_export($pw, $pP);
        Sw:
        if (!(($uv = openssl_error_string()) !== false)) {
            goto Xh;
        }
        error_log($uv);
        goto Sw;
        Xh:
        $Gr = array("\x70\x75\142\x6c\151\143\x5f\153\x65\171" => $gm, "\x70\x72\151\x76\141\164\145\137\x6b\x65\x79" => $uU);
        $F3 = Utilities::sanitize_certificate($Gr["\160\165\142\x6c\151\143\x5f\153\x65\171"]);
        $Pk = Utilities::sanitize_private_key($Gr["\160\x72\151\166\141\x74\145\x5f\x6b\x65\171"]);
        $KL = \Drupal::configFactory()->getEditable("\x6d\x69\156\151\x6f\x72\x61\156\147\145\x5f\163\x61\155\x6c\56\163\145\164\164\151\x6e\147\163");
        $KL->set("\155\x69\156\151\x6f\162\x61\156\147\145\x5f\x73\x61\x6d\154\137\160\x75\x62\154\137\x63\x65\x72\x74\151\x66\x69\x63\141\164\x65", $F3)->save();
        $KL->set("\155\x69\x6e\151\x6f\162\141\156\147\x65\137\x73\141\155\x6c\137\160\x72\x69\x76\141\x74\145\137\143\145\162\x74\151\x66\x69\143\141\164\x65", $Pk)->save();
        return TRUE;
    }
    public static function saveDomainMapping($JN, $LO, $RQ)
    {
        $bg = \Drupal::configFactory()->getEditable("\x6d\x69\x6e\151\157\162\x61\156\x67\x65\137\163\x61\155\154\x2e\163\145\x74\x74\151\156\x67\x73");
        $bg->set("\x6d\x69\x6e\151\157\162\x61\x6e\x67\145\x5f\x73\141\155\x6c\137\145\156\x61\x62\x6c\145\137\x64\157\155\x61\x69\x6e\x5f\x72\145\x73\x74\162\x69\x63\164\151\x6f\156", $JN)->save();
        $bg->set("\155\151\x6e\151\157\x72\141\x6e\147\x65\137\163\x61\155\x6c\x5f\x64\x6f\155\x61\151\156\163\137\x61\162\145\x5f\x77\x68\151\x74\x65\137\157\x72\137\x62\154\141\x63\x6b", $LO)->save();
        $bg->set("\155\151\x6e\x69\157\x72\x61\156\147\145\x5f\163\x61\x6d\154\137\144\157\x6d\x61\151\156\x73", $RQ)->save();
    }
    public static function Is_Restricted_Domain($XY)
    {
        $lo = \Drupal::config("\155\151\156\x69\x6f\x72\141\156\x67\x65\137\x73\141\x6d\154\56\x73\x65\x74\164\151\x6e\147\163")->get("\155\151\x6e\151\157\162\141\x6e\147\x65\137\163\141\x6d\154\137\x65\156\x61\142\154\x65\137\x64\157\155\x61\151\x6e\137\x72\x65\x73\164\x72\151\143\x74\151\x6f\x6e");
        if (!(is_null($lo) || $lo == FALSE)) {
            goto Od;
        }
        return FALSE;
        Od:
        if (count(explode("\100", $XY)) >= 2) {
            goto RC;
        }
        return FALSE;
        goto At;
        RC:
        $Ss = explode("\100", $XY)[1];
        At:
        if (!empty($Ss)) {
            goto UF;
        }
        return FALSE;
        UF:
        $vW = \Drupal::config("\x6d\151\x6e\x69\157\x72\x61\156\147\145\137\x73\141\x6d\x6c\x2e\163\145\x74\x74\x69\156\x67\x73")->get("\155\151\156\x69\x6f\x72\x61\156\x67\145\x5f\x73\141\x6d\x6c\x5f\x64\x6f\155\141\151\156\163");
        $LO = \Drupal::config("\155\x69\156\x69\157\162\141\x6e\147\x65\137\x73\141\x6d\154\56\x73\x65\164\x74\151\x6e\147\x73")->get("\x6d\151\x6e\x69\157\162\x61\x6e\147\x65\x5f\163\141\155\154\x5f\x64\157\x6d\x61\x69\156\x73\x5f\141\162\145\x5f\167\x68\x69\164\145\x5f\x6f\162\137\142\154\141\x63\x6b");
        $vW = explode("\x3b", $vW);
        if ($LO === "\x77\x68\151\164\145") {
            goto Bi;
        }
        if ($LO == "\142\154\x61\x63\x6b") {
            goto oJ;
        }
        goto NZ;
        Bi:
        if (array_search($Ss, $vW) === FALSE) {
            goto yp;
        }
        return FALSE;
        goto kN;
        yp:
        return TRUE;
        kN:
        goto NZ;
        oJ:
        if (array_search($Ss, $vW) === FALSE) {
            goto Md;
        }
        return TRUE;
        goto iM;
        Md:
        return FALSE;
        iM:
        NZ:
    }
    public static function preodicMetadatafetch()
    {
        $p_ = new MiniorangeSAMLIDP();
        $Lw = $p_->fetchMetadataUrl();
        foreach ($Lw as $SS) {
            $ug = !empty($SS) ? file_get_contents($SS) : FALSE;
            if (!($ug !== FALSE)) {
                goto EI;
            }
            $Ze = new \DOMDocument();
            $Ze->loadXML($ug);
            restore_error_handler();
            $ny = $Ze->firstChild;
            if (empty($ny)) {
                goto yW;
            }
            $jH = new MetadataReader($Ze);
            $yB = $jH->getIdentityProviders();
            foreach ($yB as $Bl => $Vn) {
                $OB = $Vn->getSigningCertificate();
                $Cl = serialize($OB);
                $cS = $p_->sqlQueryWithWhereClause("\x69\144", "\x6d\157\137\163\x61\x6d\154\x5f\x6d\x65\x74\141\x64\141\164\x61\x5f\165\x72\x6c", $SS);
                $pB = new MiniorangeSAMLIDP($cS[0]->id);
                $pB->updateCert($Cl);
                Tc:
            }
            Wq:
            yW:
            EI:
            H0:
        }
        MY:
    }
    public static function checkIfAttributeRestrictionApplicable($ur, $pF)
    {
        $bg = \Drupal::config("\x6d\x69\156\x69\157\162\x61\x6e\x67\145\137\163\x61\x6d\x6c\x2e\163\145\x74\x74\x69\x6e\147\x73");
        $gS = $bg->get("\155\x69\x6e\x69\157\x72\x61\156\147\145\137\163\x61\155\154\137\145\156\141\x62\x6c\145\x5f\x61\x74\x74\x72\151\x62\x75\164\145\137\x72\x65\163\x74\x72\x69\x63\x74\151\157\x6e");
        if ($gS) {
            goto FC;
        }
        return TRUE;
        FC:
        $c4 = $bg->get("\x6d\x69\156\x69\x6f\162\x61\156\147\x65\x5f\x73\141\x6d\x6c\x5f\x61\x74\x74\162\151\x62\165\164\x65\137\142\141\163\x65\x64\137\x72\165\154\x65\163");
        if (!empty($c4)) {
            goto Fr;
        }
        return TRUE;
        Fr:
        $xx = explode("\12", $c4);
        $tH = array();
        foreach ($xx as $jO) {
            $cx = explode("\174", $jO);
            if (!(count($cx) < 3)) {
                goto jr;
            }
            goto dk;
            jr:
            $Bl = trim($cx[0]);
            $h4 = trim($cx[1]);
            $cg = trim($cx[2]);
            if (trim($Bl) === '' || trim($h4) === '' || trim($cg) === '') {
                goto c7;
            }
            $tH[][$Bl] = array("\x76\141\x6c\x75\x65" => $h4, "\157\160\145\x72\x61\x74\x6f\162" => $cg);
            goto wz;
            c7:
            goto dk;
            wz:
            dk:
        }
        VJ:
        $ur["\x4e\x61\155\145\x49\104"] = $pF;
        foreach ($tH as $Qw => $Of) {
            foreach ($Of as $Bl => $h4) {
                if (!isset($ur[$Bl])) {
                    goto VP;
                }
                if (!self::attributeRuleMatcher($ur[$Bl], $h4["\x76\141\154\x75\145"], $h4["\157\x70\145\162\141\x74\157\x72"])) {
                    goto aB;
                }
                return TRUE;
                aB:
                VP:
                zy:
            }
            Yw:
            Mq:
        }
        wx:
        return FALSE;
    }
    public static function attributeRuleMatcher($h4, $UX, $cg)
    {
        $cg = strtolower($cg);
        $CS = FALSE;
        if ($cg === "\163\x74\141\162\x74\x73\x5f\167\151\164\x68") {
            goto jL;
        }
        if ($cg === "\x63\x6f\x6e\x74\141\151\156\163") {
            goto KP;
        }
        if ($cg === "\145\x71\165\x61\x6c\x5f\x74\x6f") {
            goto Z1;
        }
        if ($cg === "\x65\156\144\x73\x5f\x77\151\164\150") {
            goto jy;
        }
        goto ae;
        jL:
        if (is_array($h4)) {
            goto j9;
        }
        $CS = strpos($h4, $UX) === 0;
        goto s4;
        j9:
        foreach ($h4 as $Bl) {
            if (!(strpos($Bl, $UX) === 0)) {
                goto vT;
            }
            $CS = TRUE;
            vT:
            SL:
        }
        P6:
        s4:
        return $CS;
        goto ae;
        KP:
        $UX = strtolower($UX);
        if (is_array($h4)) {
            goto BI;
        }
        $h4 = strtolower($h4);
        $CS = strpos($h4, $UX) !== FALSE;
        goto HF;
        BI:
        foreach ($h4 as $Bl) {
            $Bl = strtolower($Bl);
            if (!(strpos($Bl, $UX) !== FALSE)) {
                goto r2;
            }
            $CS = TRUE;
            r2:
            z8:
        }
        sz:
        HF:
        return $CS;
        goto ae;
        Z1:
        if (is_array($h4)) {
            goto BT;
        }
        $CS = $h4 === $UX;
        goto Z0;
        BT:
        foreach ($h4 as $Bl) {
            if (!($Bl === $UX)) {
                goto RY;
            }
            $CS = true;
            RY:
            co:
        }
        el:
        Z0:
        return $CS;
        goto ae;
        jy:
        if (is_array($h4)) {
            goto Qz;
        }
        $DE = strpos($h4, $UX);
        $CS = $DE !== FALSE && $DE + strlen($UX) === strlen($h4);
        goto w5;
        Qz:
        foreach ($h4 as $Bl) {
            $DE = strpos($Bl, $UX);
            if (!($DE !== FALSE)) {
                goto l1;
            }
            if (!($DE + strlen($UX) === strlen($Bl))) {
                goto G1;
            }
            $CS = true;
            G1:
            l1:
            MB:
        }
        St:
        w5:
        return $CS;
        ae:
        return FALSE;
    }
    public static function checkProfileModuleInstalled()
    {
        if (\Drupal::service("\155\x6f\144\165\x6c\x65\x5f\x68\x61\156\x64\x6c\x65\x72")->moduleExists("\160\x72\x6f\146\x69\x6c\x65")) {
            goto kk;
        }
        return false;
        kk:
        return true;
    }
    public static function userProfileType()
    {
        $GK = array();
        $NS = ProfileType::loadMultiple();
        foreach ($NS as $xf) {
            $GK[$xf->id()] = $xf->label();
            ru:
        }
        vn:
        if (!empty($GK)) {
            goto NW;
        }
        $GK = array("\123\145\x6c\x65\143\x74\40\x70\x72\x6f\x66\x69\154\x65\x20\164\171\x70\145");
        NW:
        return $GK;
    }
    public static function fetchProfileType()
    {
        $GK = ['' => "\x53\145\x6c\145\143\164\x20\x50\162\157\146\151\154\145\x20\124\x79\160\x65"];
        if (\Drupal::service("\155\157\144\165\154\145\137\150\x61\156\x64\x6c\x65\x72")->moduleExists("\160\162\x6f\146\151\154\145")) {
            goto nf;
        }
        return $GK;
        nf:
        $NS = ProfileType::loadMultiple();
        foreach ($NS as $xf) {
            $GK[$xf->id()] = $xf->label();
            hq:
        }
        bK:
        return $GK;
    }
    public static function customUserProfileFields()
    {
        $Kb = \Drupal::request()->query->get("\151\x64");
        $p_ = new MiniorangeSAMLIDP($Kb);
        $ve = \Drupal::currentUser()->id();
        $DD = User::load($ve)->toArray();
        $yy = array("\123\145\154\145\x63\164\40\x50\162\x6f\x66\151\154\x65\40\106\x69\145\154\144");
        $P3 = $p_->getMoSamlProfileType();
        if (!empty($P3)) {
            goto f5;
        }
        return $yy;
        f5:
        if (isset($DD[$P3 . "\137\160\162\157\x66\151\154\145\x73"][0])) {
            goto Ri;
        }
        try {
            $R2 = Profile::create(["\164\x79\160\145" => $P3, "\x75\151\x64" => $ve, "\146\x69\145\154\144\137\141\147\x72\145\x65\137\164\145\x72\155\163" => 1]);
            $R2->save();
            $R2 = $R2->toArray();
        } catch (EntityStorageException $uv) {
            \Drupal::logger("\x6d\x69\x6e\151\157\162\x61\156\147\145\137\x73\141\155\154")->notice("\x45\x6e\x74\151\164\171\x53\x74\x6f\162\x61\x67\x65\x45\170\x63\145\160\164\x69\x6f\x6e\72\x20\105\x72\162\157\162\40\x77\150\151\x6c\145\x20\143\x72\x65\141\x74\151\156\147\x20\x61\156\x64\x20\163\x61\x76\151\x6e\147\40\164\150\145\40\x70\x72\157\x66\151\x6c\x65\40\164\171\x70\x65\x2e");
            return $yy;
        }
        goto w8;
        Ri:
        $xP = User::load($ve)->toArray()[$P3 . "\137\x70\162\x6f\x66\151\154\x65\163"][0]["\x74\141\162\147\x65\164\x5f\151\144"];
        try {
            $R2 = \Drupal::entityTypeManager()->getStorage("\160\162\157\x66\x69\154\145")->load($xP)->toArray();
        } catch (InvalidPluginDefinitionException $uv) {
            \Drupal::logger("\x6d\x69\x6e\x69\x6f\162\x61\x6e\x67\x65\x5f\163\141\x6d\154")->notice("\111\x6e\x76\x61\x6c\151\x64\120\x6c\x75\147\151\x6e\x44\145\x66\x69\x6e\x69\x74\151\157\156\x45\x78\143\x65\160\x74\x69\x6f\x6e\72\40\x45\162\162\157\162\40\167\150\x69\154\145\40\x74\162\x79\x69\156\x67\40\x61\143\143\x65\163\x73\x20\x74\x68\x65\40\160\162\157\146\x69\154\145\x20\146\151\145\x6c\144\x73\x2e");
        } catch (PluginNotFoundException $uv) {
            \Drupal::logger("\155\151\x6e\151\157\162\141\x6e\147\145\x5f\x73\141\x6d\154")->notice("\120\154\165\147\x69\156\116\157\x74\x46\x6f\x75\156\x64\105\170\143\x65\160\x74\x69\x6f\x6e\x3a\40\105\162\x72\x6f\x72\40\x77\x68\151\x6c\145\x20\x74\x72\171\151\x6e\147\40\141\x63\x63\145\x73\163\x20\x74\150\x65\40\x70\x72\x6f\x66\x69\154\x65\x20\146\151\145\154\144\163\56");
        }
        w8:
        foreach ($R2 as $Bl => $h4) {
            if (!(strpos($Bl, "\146\151\x65\154\x64\x5f") === 0)) {
                goto M4;
            }
            $yy[$Bl] = $Bl;
            M4:
            Bk:
        }
        qq:
        return $yy;
    }
    public static function profileFieldMapping(EntityInterface $uh, $JK)
    {
        $cS = self::getIdpId();
        $p_ = new MiniorangeSAMLIDP($cS);
        $Oi = $p_->getMoSamlEnableProfileMapping();
        $P3 = $p_->getMoSamlProfileType();
        $r9 = $p_->getMoSamlProfileMappingAttributes();
        if (!(!$Oi || empty($P3) || empty($r9))) {
            goto gk;
        }
        return;
        gk:
        $V2 = isset($uh->toArray()[$P3 . "\x5f\x70\162\x6f\x66\151\x6c\145\163"][0]) ? $uh->toArray()[$P3 . "\137\160\162\157\x66\x69\x6c\x65\x73"][0]["\x74\141\162\147\145\164\x5f\x69\144"] : NULL;
        $Vg = ProfileType::load($P3);
        $Zc = false;
        $th = self::getProfileArray($r9);
        if (is_null($Vg)) {
            goto iE;
        }
        $px = $Vg->toArray()["\x72\x6f\154\x65\x73"];
        if (empty($px)) {
            goto Os;
        }
        foreach ($uh->getRoles() as $Av) {
            if (!in_array($Av, $px)) {
                goto wb;
            }
            $Zc = TRUE;
            goto Mh;
            wb:
            Us:
        }
        Mh:
        goto pz;
        Os:
        $Zc = TRUE;
        pz:
        iE:
        if (!$Zc) {
            goto yc;
        }
        if (!is_null($V2)) {
            goto iu;
        }
        try {
            $R2 = Profile::create(["\164\171\x70\145" => $P3, "\x75\x69\x64" => $uh->id(), "\x66\x69\145\154\x64\x5f\141\147\x72\x65\x65\x5f\x74\x65\x72\155\163" => 1]);
            $R2->save();
            $V2 = $R2->toArray()["\x70\x72\x6f\146\x69\x6c\x65\x5f\151\144"][0]["\x76\x61\154\165\145"];
        } catch (EntityStorageException $uv) {
            \Drupal::logger("\x6d\151\x6e\151\x6f\x72\141\x6e\147\145\x5f\163\141\155\154")->notice("\x45\x6e\x74\x69\164\171\123\x74\x6f\162\x61\147\145\x45\170\143\145\x70\x74\x69\x6f\x6e\72\x20\105\x72\x72\x6f\x72\40\167\150\151\154\145\x20\x63\162\145\141\164\151\156\147\x20\x61\x6e\144\x20\163\141\x76\x69\156\147\40\164\x68\145\x20\160\x72\x6f\146\151\154\145\x20\164\171\x70\x65\56");
        }
        iu:
        if (!(sizeof($th) > 0)) {
            goto N3;
        }
        foreach ($th as $RN => $lp) {
            $R2 = Profile::load($V2);
            $R2->set($RN, isset($JK[$lp]) ? $JK[$lp] : '');
            vv:
        }
        on:
        $R2->save();
        N3:
        yc:
    }
    public static function getProfileArray($jJ)
    {
        $r9 = $jJ;
        $r9 = json_decode($r9, TRUE);
        $th = array();
        $SG = array_keys($r9);
        foreach ($SG as $o5) {
            $th[$r9[$o5]["\155\x61\143\x68\x69\156\x65\x5f\x6e\x61\x6d\x65"]] = $r9[$o5]["\x61\164\164\162\151\142\x75\x74\x65\x5f\x6e\141\x6d\x65"];
            Aj:
        }
        PC:
        return $th;
    }
    public static function getIdpId()
    {
        if (isset($_POST["\x53\101\115\x4c\x52\x65\163\x70\x6f\x6e\163\145"])) {
            goto HC;
        }
        \Drupal::messenger()->addError(t("\123\x6f\x6d\x65\164\150\x69\x6e\147\40\x77\145\156\164\40\x77\162\x6f\x6e\x67\x20\167\150\151\154\145\x20\160\x72\x6f\143\145\163\x73\x69\x6e\x67\x20\x53\101\115\114\x20\162\145\163\160\157\156\163\x65\56"));
        Utilities::moSamlAddLogs("\122\x65\x63\145\x69\x76\145\144\40\145\155\x70\x74\x79\x20\123\101\115\114\40\162\x65\163\160\157\x6e\x73\x65", '', TRUE, 3);
        Utilities::redirectUserToUrl(Url::fromRoute("\x3c\x66\x72\157\x6e\164\76")->toString());
        HC:
        $KJ = base64_decode($_POST["\123\101\x4d\114\x52\145\163\x70\x6f\156\x73\145"]);
        $Ze = new DOMDocument();
        $Ze->loadXML($KJ);
        $tV = $Ze->firstChild;
        $uQ = new SAML2_Assertion($tV);
        $nQ = $uQ->getIssuer();
        $ke = new MiniorangeSAMLIDP();
        return $ke->sqlQueryWithWhereClause("\151\x64", "\x6d\x6f\x5f\163\160\137\x69\x64\160\x5f\151\x73\163\x75\145\162", $nQ)[0]->id;
    }
}
