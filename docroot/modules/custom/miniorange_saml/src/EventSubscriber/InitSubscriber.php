<?php


namespace Drupal\miniorange_saml\EventSubscriber;

use Drupal\Core\Database\Database;
use Drupal\miniorange_saml\Controller\miniorange_samlController;
use Drupal\miniorange_saml\MiniorangeSAMLConstants;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\user\Entity\User;
use Drupal\miniorange_saml\MiniorangeSAMLIDP;
use Drupal\miniorange_saml\Utilities;
class InitSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents()
    {
        return [KernelEvents::REQUEST => ["\x6f\x6e\x45\x76\145\x6e\x74", 0]];
    }
    public function onEvent()
    {
        global $base_url;
        $vr = '';
        $bg = \Drupal::config("\x6d\151\x6e\x69\x6f\162\x61\156\x67\x65\x5f\163\x61\x6d\154\56\163\145\x74\164\x69\x6e\x67\163");
        $lQ = Database::getConnection()->schema();
        $yF = $bg->get("\155\x69\x6e\x69\157\x72\x61\x6e\147\145\137\x73\x61\155\154\x5f\146\x6f\x72\x63\x65\137\141\x75\164\x68");
        $jT = $bg->get("\x6d\x69\156\x69\157\162\x61\x6e\x67\x65\x5f\x73\141\155\154\137\x65\156\x61\x62\154\145\x5f\142\x61\143\x6b\x64\157\x6f\162");
        $tC = $bg->get("\155\x69\156\151\x6f\162\141\156\x67\145\x5f\163\141\155\x6c\137\154\151\143\145\x6e\x73\145\x5f\x6b\145\171");
        $nI = $bg->get("\155\151\156\151\x6f\x72\x61\x6e\x67\x65\137\x62\141\143\x6b\x64\157\157\x72\137\161\165\145\x72\x79");
        $OF = $lQ->tableExists("\155\x69\156\x69\157\x72\x61\156\x67\145\x5f\x73\x61\155\154\x5f\x69\144\160\x64\141\x74\141");

        // Modification done by Perficient team to SKIP validation since miniorange_saml_default_idp_index is always 0.
        if ((!empty($bg->get("\x6d\151\x6e\151\157\162\141\156\x67\x65\137\163\141\155\x6c\x5f\144\x65\x66\141\x75\154\164\137\x69\x64\x70\x5f\151\x6e\x64\x65\170"))) || $bg->get("\x6d\151\x6e\151\157\162\141\156\x67\x65\137\163\141\155\x6c\x5f\144\x65\x66\141\x75\154\164\137\x69\x64\x70\x5f\151\x6e\x64\x65\170") == 0) {
            goto GW;
        }
        \Drupal::configFactory()->getEditable("\x6d\151\156\151\157\162\141\156\147\145\x5f\x73\141\x6d\x6c\x2e\x73\x65\164\x74\x69\x6e\147\x73")->set("\155\x69\156\x69\x6f\x72\x61\156\147\x65\137\163\x61\155\154\137\x64\145\x66\141\165\x6c\164\137\151\144\160\x5f\x69\156\x64\145\170", 0)->save();
        GW:
        $XC = $bg->get("\x6d\151\x6e\151\157\x72\x61\156\147\145\137\x73\141\155\154\137\x64\145\146\x61\165\154\x74\x5f\x69\x64\x70\x5f\151\156\144\x65\170");
        $Oe = 0;
        if (!$OF) {
            goto ld;
        }
        $p_ = new MiniorangeSAMLIDP();
        if (!(sizeof($p_->getIdps()) - 1 < $XC)) {
            goto IT;
        }
        if (!(sizeof($p_->getIdps()) > 0)) {
            goto RR;
        }
        \Drupal::messenger()->addError(t("\x50\x6c\145\141\163\x65\x20\125\x70\144\141\164\145\x20\171\x6f\165\x72\40\x64\x65\x66\141\x75\154\x74\40\x49\x44\120\40\x66\x72\157\x6d\40\x53\x69\x67\x6e\x69\x6e\x20\124\141\x62\x2e"));
        RR:
        return;
        IT:
        $Rw = $p_->getIdps()[$XC];
        $Oe = $p_->sqlQueryWithWhereClause("\x6d\157\x5f\163\x70\x5f\x65\156\141\142\154\145\x5f\154\157\147\151\x6e\137\167\x69\x74\150\x5f\x73\141\155\x6c", "\155\157\137\163\160\x5f\x69\144\x70\137\x6e\x61\155\145", $Rw)[0]->mo_sp_enable_login_with_saml;
        $Oe = filter_var($Oe, FILTER_VALIDATE_BOOLEAN);
        ld:
        $v1 = Utilities::drupal_is_cli();
        if (!($OF && !$v1)) {
            goto TR;
        }
        if (!$Oe) {
            goto V7;
        }
        if ($jT && isset($_GET["\163\141\155\x6c\x5f\x6c\157\x67\151\x6e"]) && $_GET["\163\141\155\x6c\137\x6c\157\147\x69\156"] == $nI) {
            goto sY;
        }
        if (!($yF && !\Drupal::currentUser()->isAuthenticated() && !isset($_REQUEST["\x53\101\x4d\x4c\x52\x65\163\x70\157\x6e\x73\x65"]) && !isset($_POST["\x70\141\x73\163"]))) {
            goto uw;
        }
        $SS = \Drupal::request()->getUri();
        $A3 = '';
        $ul = \Drupal::routeMatch();
        $Us = Utilities::domainBasedRedirection();
        if (\Drupal::moduleHandler()->moduleExists("\x75\163\145\162\137\x70\x72\157\166\151\163\x69\x6f\156\x69\156\147") && self::isAllowedRoute($ul)) {
            goto rh;
        }
        miniorange_samlController::saml_login($SS, $A3, $Us);
        rh:
        uw:
        goto b2;
        sY:
        b2:
        if (!($tC == NULL)) {
            goto XP;
        }
        $KL = \Drupal::configFactory()->getEditable("\x6d\151\x6e\151\157\162\x61\x6e\x67\x65\137\163\141\155\154\x2e\163\x65\x74\164\151\156\x67\163");
        $p_->disableSAMLLogin();
        $KL->clear("\155\x69\156\151\157\162\x61\x6e\147\x65\137\x73\x61\155\154\x5f\x66\x6f\162\143\x65\x5f\141\x75\x74\150")->save();
        $KL->clear("\x6d\151\156\151\157\162\141\156\x67\x65\137\163\x61\155\x6c\x5f\x65\x6e\x61\142\154\145\x5f\x62\x61\143\153\144\157\157\162")->save();
        XP:
        V7:
        TR:
    }
    public function isAllowedRoute($ul)
    {
        if (!in_array($ul->getRouteName(), MiniorangeSAMLConstants::ALLOWED_ROUTES, TRUE)) {
            goto DZ;
        }
        return TRUE;
        DZ:
        return FALSE;
    }
}
