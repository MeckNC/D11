<?php


namespace Drupal\miniorange_oauth_client\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\InsertCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\miniorange_oauth_client\DBQueries;
use Drupal\miniorange_oauth_client\MiniorangeOAuthClientCustomer;
use Drupal\miniorange_oauth_client\Utilities;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
class MiniorangeImportExport extends FormBase
{
    protected $tempStore;
    public function __construct(PrivateTempStoreFactory $PY)
    {
        $this->tempStore = $PY->get("\x6d\x69\x6e\151\x6f\x72\x61\156\x67\x65\x5f\x6f\141\x75\x74\150\x5f\143\x6c\151\x65\156\x74");
    }
    public static function create(ContainerInterface $Sa)
    {
        return new static($Sa->get("\164\x65\x6d\x70\163\x74\157\x72\145\56\160\x72\x69\x76\x61\164\x65"));
    }
    public function getFormId()
    {
        return "\155\x69\156\x69\157\x72\x61\156\147\145\x5f\151\x6d\160\157\162\x74\137\145\x78\160\x6f\162\164";
    }
    public function buildForm(array $form, FormStateInterface $form_state)
    {
        $base_url = \Drupal::request()->getSchemeAndHttpHost() . \Drupal::request()->getBasePath();
        $form["\x6d\141\162\x6b\x75\x70\137\x6c\151\142\x72\141\x72\171"] = array("\43\141\164\164\141\x63\150\x65\x64" => array("\154\151\x62\x72\x61\x72\x79" => array("\x6d\x69\x6e\x69\x6f\x72\141\156\147\x65\x5f\x6f\141\x75\164\150\x5f\143\154\151\x65\x6e\x74\x2f\155\151\x6e\151\x6f\162\x61\x6e\x67\x65\137\x6f\141\x75\x74\x68\137\143\x6c\x69\x65\x6e\x74\56\x61\144\x6d\151\x6e", "\x6d\151\x6e\x69\x6f\162\141\x6e\x67\x65\137\157\141\165\x74\150\137\143\154\151\x65\156\x74\57\155\x69\156\151\x6f\x72\141\156\147\145\x5f\x6f\x61\165\x74\150\x5f\143\154\x69\x65\x6e\x74\56\x73\164\x79\x6c\x65\137\163\x65\x74\x74\151\156\x67\163", "\x63\157\x72\145\x2f\x64\x72\165\160\141\154\56\x64\151\x61\154\157\147\56\141\x6a\141\170")));
        $form["\x6d\145\163\163\141\147\145\137\x77\x72\141\160\x70\145\162"] = ["\43\164\x79\x70\145" => "\x63\x6f\156\164\x61\x69\x6e\145\162", "\43\141\x74\x74\x72\x69\x62\165\x74\145\163" => ["\x69\144" => "\x61\152\x61\170\x2d\155\x65\163\x73\141\147\x65\x73"]];
        $form["\x6d\x61\x72\x6b\165\x70\x5f\x66\x69\x72\x73\x74"] = array("\43\155\x61\x72\153\165\x70" => "\x3c\x64\x69\166\x20\143\x6c\141\x73\163\75\42\155\x6f\137\x6f\x61\165\164\x68\x5f\x74\x61\x62\154\x65\x5f\154\141\x79\x6f\165\164\137\x31\x22\76\74\144\x69\166\40\143\154\x61\x73\x73\x3d\42\155\x6f\137\157\141\165\164\150\137\x74\141\142\154\145\137\x6c\x61\171\157\x75\x74\x20\155\157\137\157\x61\x75\164\x68\137\x63\x6f\156\164\141\x69\x6e\x65\x72\x22\76\x3c\150\x32\76\105\170\x70\157\162\x74\x2f\111\x6d\160\157\x72\x74\40\x43\x6f\156\146\x69\x67\x75\162\141\164\x69\157\x6e\x3c\57\x68\x32\x3e\74\x68\x72\x2f\x3e");
        $Kk = Utilities::isCustomerRegistered($form, $form_state);
        $form["\155\141\x72\x6b\165\x70\x5f\x31"] = array("\x23\155\141\162\153\x75\160" => "\74\142\162\76\x3c\x64\x69\x76\x20\x63\154\x61\163\x73\x3d\x22\x6d\x6f\x5f\x6f\141\165\164\x68\137\150\x69\x67\150\154\151\x67\150\x74\x5f\142\141\x63\x6b\147\162\157\x75\156\144\x5f\x6e\157\164\145\137\61\42\x3e\x3c\160\x3e\x3c\142\x3e\116\x4f\124\x45\x3a\x20\x3c\x2f\x62\76\124\x68\x69\x73\x20\x74\x61\142\40\x77\151\x6c\x6c\40\150\145\x6c\160\x20\x79\157\165\40\x74\x6f\x20\x74\x72\x61\156\x73\146\145\162\x20\x79\157\165\x72\x20\155\x6f\x64\165\154\145\x20\x63\157\x6e\x66\151\147\x75\162\x61\x74\x69\157\156\163\40\167\x68\x65\x6e\40\171\x6f\x75\40\x63\150\x61\x6e\x67\145\x20\x79\x6f\x75\x72\x20\x44\162\x75\x70\x61\154\40\151\x6e\x73\x74\x61\156\143\x65\56\15\xa\40\40\40\x20\x20\x20\40\x20\x20\x20\40\40\40\x20\x20\x20\40\x20\40\40\40\x20\x20\40\74\x62\x72\76\105\x78\141\155\160\x6c\x65\x3a\40\127\150\x65\x6e\x20\171\157\x75\x20\163\x77\151\164\x63\150\40\x66\x72\x6f\155\40\x74\145\163\164\40\145\x6e\166\x69\x72\157\156\155\x65\x6e\x74\40\x74\157\x20\x70\x72\157\x64\165\x63\164\151\x6f\156\56\x3c\x62\x72\x3e\x46\x6f\154\154\157\167\x20\x74\150\145\163\x65\40\x33\x20\163\x69\x6d\160\x6c\x65\40\163\164\x65\160\163\40\164\157\x20\x64\x6f\40\164\x68\x61\164\72\x3c\142\x72\x3e\15\12\x20\x20\40\40\x20\40\x20\x20\40\40\x20\x20\40\40\x20\x20\40\x20\x20\40\x20\40\40\40\74\x62\x72\76\74\x73\x74\162\x6f\156\x67\76\x31\x2e\74\x2f\x73\x74\x72\x6f\156\x67\x3e\40\104\157\x77\156\x6c\x6f\141\144\x20\155\x6f\x64\165\x6c\x65\x20\x63\x6f\156\x66\151\147\x75\x72\141\x74\x69\x6f\156\x20\146\x69\x6c\x65\40\x62\x79\x20\x63\x6c\151\143\x6b\x69\156\x67\40\x6f\156\x20\x74\x68\145\40\104\x6f\167\156\x6c\x6f\141\x64\40\103\157\x6e\x66\151\x67\165\x72\141\x74\x69\157\156\x20\142\165\164\164\157\156\40\x67\151\166\145\156\x20\x62\145\x6c\x6f\167\56\15\12\40\40\x20\40\40\40\x20\x20\40\40\40\x20\40\x20\x20\40\x20\40\x20\x20\40\40\x20\40\74\x62\x72\x3e\74\163\164\x72\157\x6e\x67\x3e\62\56\x3c\57\x73\x74\x72\x6f\156\147\76\40\111\x6e\163\164\x61\x6c\x6c\x20\x74\150\x65\40\x6d\x6f\144\165\154\145\40\157\156\x20\156\x65\167\x20\x44\162\165\160\141\x6c\40\151\156\x73\164\141\156\x63\x65\56\x3c\x62\x72\76\74\x73\x74\x72\157\156\x67\76\x33\x2e\x3c\x2f\x73\164\162\x6f\x6e\147\76\40\125\x70\x6c\157\141\x64\x20\x74\150\x65\x20\143\x6f\156\x66\x69\147\x75\162\x61\x74\x69\x6f\x6e\x20\146\151\x6c\145\40\151\x6e\x20\111\155\160\x6f\x72\x74\40\x6d\x6f\144\165\154\x65\x20\103\x6f\156\146\151\147\165\162\x61\x74\x69\157\156\163\40\x73\x65\x63\x74\151\157\x6e\x2e\x3c\x62\x72\76\xd\xa\40\x20\40\x20\x20\40\40\40\40\x20\x20\40\40\40\40\x20\40\40\x20\40\x20\x20\40\x20\x3c\142\x72\x3e\74\x62\x3e\101\x6e\144\40\x6a\165\163\164\x20\x6c\151\153\x65\x20\x74\x68\141\164\54\x20\141\154\x6c\x20\171\x6f\x75\162\40\155\x6f\x64\x75\x6c\x65\x20\143\x6f\156\x66\x69\147\x75\162\141\x74\151\157\x6e\x73\40\x77\x69\154\x6c\x20\142\x65\x20\x74\162\x61\x6e\x73\x66\x65\162\162\x65\x64\41\x3c\57\x62\x3e\x3c\x2f\x70\76\74\x2f\x64\151\166\76");
        $form["\155\141\x72\x6b\165\160\137\x74\x6f\160"] = array("\x23\155\141\x72\153\165\x70" => "\74\x68\x33\x3e\x45\170\160\x6f\162\164\40\x43\157\156\146\x69\x67\x75\162\141\164\x69\157\156\74\x2f\x68\63\76\x3c\150\162\x2f\x3e\74\x70\x3e\xd\xa\x20\x20\x20\x20\40\x20\40\x20\x20\x20\x20\40\x20\x20\40\40\x20\x20\40\40\x20\x20\40\x20\103\x6c\151\x63\x6b\x20\157\156\40\x74\x68\x65\40\x62\165\164\164\157\156\40\142\x65\154\x6f\167\x20\x74\x6f\40\x64\157\167\156\154\x6f\x61\x64\40\x6d\157\144\x75\x6c\x65\40\x63\157\x6e\146\x69\x67\165\x72\141\x74\151\157\156\56\x3c\57\160\x3e");
        $PH = FALSE;
        if (self::miniorange_oauth_is_configured()) {
            goto HQ;
        }
        $form["\x6d\x69\156\x69\x6f\x72\141\x6e\x67\x65\x5f\x6f\141\165\x74\x68\137\151\x6d\157\x5f\157\x70\164\x69\157\x6e\137\145\x78\160\157\x72\x74\x5f\155\163\x67"] = array("\x23\155\141\x72\153\165\x70" => "\x3c\144\x69\x76\40\x63\x6c\141\x73\163\75\42\x6d\x6f\x5f\157\x61\x75\164\x68\x5f\143\157\156\146\151\x67\x75\162\145\x5f\155\145\x73\163\141\147\x65\x22\76\x50\x6c\x65\141\x73\x65\40\x3c\x61\40\x68\162\x65\146\75\x22" . Url::fromRoute("\x65\x6e\x74\151\x74\x79\56\x63\x6c\151\145\x6e\x74\x5f\143\157\x6e\x66\151\x67\56\x63\x6f\x6c\154\x65\x63\164\151\x6f\156")->toString() . "\x22\76\143\x6f\156\x66\x69\147\165\162\145\x20\164\x68\x65\40\x6d\157\144\x75\x6c\x65\x3c\x2f\141\76\x20\146\151\162\163\x74\40\164\157\40\145\170\x70\157\x72\x74\x20\164\150\x65\x20\143\157\156\146\151\x67\x75\162\x61\x74\151\x6f\x6e\x73\74\x2f\144\151\x76\76\74\x62\162\x3e");
        $PH = TRUE;
        HQ:
        $form["\x6d\x69\156\151\x6f\x72\x61\x6e\x67\x65\137\x6f\x61\165\x74\150\x5f\x69\x6d\x6f\x5f\x6f\160\164\x69\x6f\156\x5f\x65\170\151\163\x74\x73\x5f\x65\x78\x70\157\162\x74"] = array("\43\164\x79\160\145" => "\x73\x75\x62\155\151\x74", "\x23\x76\141\154\165\145" => t("\x44\157\167\156\x6c\x6f\141\x64"), "\43\x62\165\x74\x74\x6f\x6e\x5f\x74\171\160\145" => "\160\x72\151\155\x61\162\171", "\x23\160\x72\145\146\x69\x78" => "\74\x74\x64\76", "\43\163\x75\146\146\151\170" => "\74\57\x74\x64\x3e", "\43\x61\152\x61\170" => ["\143\x61\154\x6c\x62\141\143\x6b" => "\x3a\x3a\x6d\x69\156\x69\x6f\x72\x61\x6e\147\x65\137\x65\170\x70\x6f\162\164", "\x70\x72\157\147\x72\x65\x73\x73" => ["\x74\x79\x70\145" => "\164\150\x72\x6f\142\x62\145\x72"]], "\43\144\x69\163\x61\x62\x6c\145\x64" => $PH);
        $form["\155\x61\162\x6b\x75\160\x5f\x69\x6d\x70\x6f\x72\164"] = array("\43\x6d\x61\162\153\x75\x70" => "\x3c\142\x72\57\x3e\74\142\162\x2f\76\x3c\142\162\x2f\76\74\x68\63\x3e\x49\x6d\x70\x6f\162\x74\40\x43\157\156\146\x69\147\x75\162\x61\164\151\x6f\156\x3c\57\150\x33\76\74\150\x72\x2f\76\74\x70\x3e\124\x68\x69\x73\x20\x74\141\142\x20\167\x69\154\154\x20\x68\x65\154\160\x20\171\157\x75\40\x74\157\x3c\163\160\x61\156\40\163\164\x79\x6c\x65\x3d\42\x66\x6f\x6e\164\55\x77\x65\151\147\x68\x74\x3a\40\x62\x6f\154\144\42\76\x20\x49\155\x70\x6f\162\x74\x20\x79\x6f\165\x72\40\155\x6f\x64\x75\x6c\x65\40\x63\157\x6e\x66\x69\147\165\162\x61\164\151\x6f\156\163\74\x2f\x73\x70\x61\156\76\x20\167\x68\145\x6e\40\x79\157\165\40\x63\150\141\156\x67\x65\x20\171\x6f\165\x72\x20\104\162\x75\160\x61\x6c\40\x69\156\x73\x74\141\156\x63\x65\56\x3c\x2f\x70\76" . "\x3c\x70\x3e\143\150\x6f\157\163\x65\x20\x3c\142\76\42\x6a\163\157\156\42\74\x2f\x62\76\40\105\170\164\145\156\x64\40\x6d\157\x64\165\x6c\145\40\143\157\x6e\146\151\x67\165\162\x61\x74\151\157\156\x20\x66\151\x6c\x65\40\141\156\x64\x20\x75\160\154\157\x61\x64\x20\x62\x79\40\143\x6c\x69\143\x6b\x69\x6e\147\x20\x6f\156\x20\164\x68\145\40\142\x75\164\x74\x6f\156\40\x67\x69\166\145\x6e\40\142\145\154\x6f\167\x2e\x20\x3c\x2f\x70\76\74\x62\x72\57\76");
        $form["\151\155\160\157\162\x74\x5f\103\x6f\156\x66\x69\x67\137\x66\151\x6c\145"] = array("\x23\164\x79\160\x65" => "\x66\x69\154\x65", "\43\x64\x69\x73\x61\142\x6c\145\x64" => $Kk);
        $form["\x6d\151\156\151\157\x72\x61\x6e\x67\145\x5f\151\155\160\157\x72\x74"] = array("\x23\164\x79\160\145" => "\x73\165\142\x6d\151\x74", "\x23\x62\165\164\164\x6f\x6e\137\164\x79\x70\x65" => "\160\162\x69\x6d\141\x72\171", "\x23\166\141\154\165\145" => t("\x55\160\x6c\157\x61\144"), "\x23\x73\x75\x62\x6d\x69\x74" => array("\x3a\72\x6d\x69\156\151\x6f\162\x61\156\x67\x65\137\151\x6d\x70\157\162\x74\x5f\103\157\x6e\x66\x69\x67"), "\43\x64\151\163\x61\142\x6c\x65\x64" => $Kk);
        Utilities::spConfigGuide($form, $form_state);
        Utilities::moOAuthShowCustomerSupportIcon($form, $form_state);
        return $form;
    }
    function miniorange_export()
    {
        $Fz = Utilities::getClassNameForImport_Export();
        $mw = array();
        foreach ($Fz as $T1 => $xj) {
            if ($T1 == "\117\x41\165\164\x68\40\x43\154\151\145\156\164\40\103\x6f\x6e\146\x69\147\x75\162\141\164\x69\x6f\x6e") {
                goto BH;
            }
            $mw[$T1] = $this->mo_get_configuration_array($xj);
            goto pb;
            BH:
            $mw[$T1] = $this->mo_get_configuration_array_appValues($xj);
            pb:
            el:
        }
        gF:
        $mw["\x56\x65\x72\163\151\x6f\x6e\x5f\x64\145\x70\x65\156\x64\145\156\x63\x69\145\163"] = self::mo_get_version_informations();
        $nO = json_encode($mw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->tempStore->set("\x64\x6f\x77\156\x6c\x6f\141\x64\x5f\x63\157\x6e\146\x69\x67\137\144\x61\164\141", $nO);
        $this->messenger()->addStatus($this->t("\103\157\x6e\146\x69\x67\165\x72\x61\x74\151\157\x6e\40\x69\x73\x20\x72\145\141\x64\x79\56\40\104\x6f\x77\156\x6c\x6f\x61\x64\40\167\x69\154\154\x20\x73\x74\x61\x72\x74\x20\x73\x68\157\x72\x74\x6c\x79\x2e"));
        $TK = new AjaxResponse();
        $wv = ["\43\x74\171\x70\x65" => "\x73\x74\141\x74\x75\163\137\x6d\145\x73\x73\141\147\x65\163"];
        $TK->addCommand(new InsertCommand("\x23\x61\x6a\141\x78\x2d\x6d\145\163\x73\x61\x67\145\163", \Drupal::service("\162\145\156\x64\145\162\145\162")->renderRoot($wv)));
        $dZ = Url::fromRoute("\155\x69\x6e\151\x6f\162\x61\156\147\x65\137\157\141\x75\164\150\x5f\143\x6c\x69\145\156\164\x2e\x64\x6f\167\156\x6c\157\x61\144\x5f\143\x6f\x6e\146\x69\x67", [], ["\141\142\163\157\x6c\165\x74\x65" => true])->toString();
        $Et = "\74\151\146\x72\x61\x6d\145\40\163\164\x79\154\145\x3d\x27\x64\151\163\x70\154\141\171\72\156\x6f\156\x65\x27\40\163\162\143\x3d\x27{$dZ}\x27\x3e\74\57\151\146\x72\x61\155\x65\x3e";
        $TK->addCommand(new InvokeCommand("\x62\x6f\144\171", "\141\x70\x70\x65\x6e\144", [$Et]));
        return $TK;
    }
    function mo_get_configuration_array($pS)
    {
        $F2 = Utilities::getVariableArrayForImport_Export($pS);
        $jL = \Drupal::config("\155\151\156\x69\x6f\162\x61\x6e\147\145\x5f\x6f\141\x75\x74\150\x5f\143\x6c\x69\145\156\x74\x2e\163\145\x74\x74\151\156\x67\x73");
        $MV = array();
        foreach ($F2 as $T1 => $xj) {
            $d1 = $jL->get($xj);
            if (!$d1) {
                goto Lg;
            }
            $MV[$T1] = $d1;
            Lg:
            nY:
        }
        B0:
        return $MV;
    }
    function mo_get_configuration_array_appValues($pS)
    {
        $jU = DBQueries::getAllAppNames();
        foreach ($jU as $Ah) {
            $om = $Ah->getList();
            $Y4[$om["\151\144"]] = $om;
            ZX:
        }
        ih:
        return $Y4 ?? [];
    }
    function miniorange_import_Config(array &$form, FormStateInterface &$form_state)
    {
        if (!empty($_FILES["\146\151\154\145\163"]["\x74\x6d\x70\x5f\156\141\155\x65"]["\x69\x6d\x70\x6f\x72\164\x5f\103\x6f\156\x66\151\147\137\x66\x69\154\x65"])) {
            goto iT;
        }
        \Drupal::messenger()->addMessage(t("\x50\x6c\x65\141\163\145\40\x73\145\154\x65\143\164\40\146\151\x6c\x65\x20\146\x69\x72\163\164\x20\164\157\x20\x75\160\x6c\x6f\141\144\40\x43\157\156\146\x69\x67\165\162\141\164\x69\x6f\156\x21"), "\x65\162\x72\x6f\x72");
        goto z_;
        iT:
        $Qc = $_FILES["\x66\x69\154\x65\163"]["\156\x61\155\145"]["\x69\155\160\157\x72\164\137\x43\x6f\x6e\146\151\147\137\x66\151\154\x65"];
        list($tA, $Ia) = explode("\x2e", $Qc);
        if ($Ia == "\x6a\163\157\156") {
            goto Sc;
        }
        \Drupal::messenger()->addMessage(t("\x3c\142\x20\163\164\x79\x6c\x65\75\42\x63\x6f\154\157\x72\x3a\x20\x72\145\144\x22\76\106\x69\x6c\145\x20\164\x79\x70\x65\40\151\x73\40\x6e\157\164\40\x63\x6f\155\160\x61\164\151\142\154\x65\74\x2f\x62\76\x20\x3c\x62\x72\76\x20\120\x6c\x65\x61\x73\145\40\123\145\x6c\145\x63\164\x20\x3c\x62\x20\163\x74\x79\x6c\145\x3d\42\x63\x6f\154\x6f\x72\x3a\x20\x72\x65\144\42\x3e\42\56\152\163\x6f\x6e\42\74\57\x62\x3e\x20\145\170\x74\145\156\x64\x65\144\x20\x66\151\154\x65\x20\164\x6f\x20\165\x70\x6c\x6f\141\144\40\103\157\x6e\x66\151\x67\165\x72\x61\164\151\x6f\156\x21"), "\145\x72\x72\x6f\162");
        goto V7;
        Sc:
        $Qc = file_get_contents($_FILES["\x66\x69\154\145\163"]["\x74\x6d\160\137\x6e\141\155\x65"]["\x69\x6d\160\x6f\162\164\x5f\x43\157\x6e\146\151\x67\137\146\151\154\145"]);
        $mw = json_decode($Qc, true);
        self::mo_update_configuration_array($mw, $form, $form_state);
        V7:
        z_:
        $rF = new RedirectResponse(Url::fromRoute("\x65\x6e\164\x69\164\171\x2e\x63\154\151\x65\x6e\x74\137\143\x6f\x6e\x66\x69\147\x2e\143\x6f\x6c\154\x65\143\x74\x69\157\x6e")->toString());
        $rF->send();
    }
    function mo_update_configuration_array($mw, &$form, $form_state)
    {
        $KR = '';
        $iI = \Drupal::configFactory()->getEditable("\x6d\151\x6e\151\157\162\x61\156\147\x65\x5f\x6f\141\x75\164\150\x5f\x63\x6c\151\x65\x6e\164\56\x73\x65\x74\164\151\x6e\x67\x73");
        $Fz = Utilities::getClassNameForImport_Export();
        $WB = \Drupal::moduleHandler();
        if ($WB->moduleExists("\155\151\156\151\157\162\x61\156\x67\145\x5f\157\141\x75\164\x68\137\x69\x6e\x74\x72\x61\x6e\145\x74")) {
            goto Pd;
        }
        $QI = new MiniorangeOAuthClientCustomer(NULL, NULL);
        $Ar = json_decode($QI->ccl(), true);
        $VD = isset($Ar["\x6e\x6f\x4f\x66\x53\x50"]) && $Ar["\x6e\157\x4f\146\x53\120"] != 0 ? $Ar["\x6e\157\x4f\146\123\x50"] : 1;
        goto ab;
        Pd:
        $VD = \Drupal::config("\155\151\156\151\157\162\x61\x6e\147\145\137\157\141\165\x74\150\x5f\143\154\x69\145\x6e\x74\x2e\x73\145\x74\x74\x69\x6e\x67\x73")->get("\155\x69\156\151\x6f\162\141\156\x67\x65\137\x6f\x61\x75\x74\150\137\156\157\x4f\x66\x53\120");
        ab:
        $td = DBQueries::get_app_from_db();
        $Rt = $VD - $td;
        foreach ($Fz as $O9 => $pS) {
            if ($O9 == "\x53\151\147\156\40\x49\x6e\40\123\x65\x74\164\151\x6e\x67\x73") {
                goto zu;
            }
            if ($O9 == "\x4f\x41\165\164\x68\40\x43\x6c\x69\145\x6e\164\40\103\157\156\146\x69\147\165\x72\141\x74\x69\157\x6e") {
                goto YB;
            }
            goto KX;
            zu:
            $F2 = Utilities::getVariableArrayForImport_Export($pS);
            foreach ($mw[$O9] as $T1 => $xj) {
                $XH = $F2[$T1] ?? '';
                if (empty($XH)) {
                    goto Fw;
                }
                $iI->set($XH, $xj)->save();
                Fw:
                eW:
            }
            Ha:
            goto KX;
            YB:
            $Ke = 0;
            foreach ($mw[$O9] as $zg => $xj) {
                $IM = DBQueries::getAppValuesFromAppName($zg);
                if (!$IM) {
                    goto uS;
                }
                DBQueries::import_updated_app_in_db($xj);
                goto ix;
                uS:
                if (!($Ke >= $Rt)) {
                    goto IC;
                }
                $KR = "\124\x68\x65\x20\x63\157\x6e\x66\151\147\x75\x72\x61\x74\151\x6f\156\x20\157\146\x20\x6f\156\x6c\171\x20{$Ke}\x20\160\162\157\166\x69\x64\x65\162\x73\40\150\141\x73\x20\x62\x65\x65\156\40\151\155\x70\x6f\162\x74\x65\x64\x20\x73\165\x63\143\145\163\x73\x66\x75\154\x6c\171\56\x3c\142\162\76\x59\x6f\165\40\150\x61\x76\145\40\x72\145\141\x63\150\145\x64\x20\171\x6f\x75\x72\40\x6d\x61\170\151\155\x75\155\40\154\151\x6d\151\164\x20\x6f\146\40{$VD}\40\160\162\x6f\x76\x69\x64\145\x72\x73\x2e\40\x49\x66\x20\x79\x6f\x75\40\x77\141\x6e\164\40\141\144\x64\x20\x6d\x6f\x72\x65\x20\160\x72\x6f\166\x69\144\145\162\163\54\x20\x70\x6c\x65\141\x73\145\40\143\x6f\156\x74\141\x63\164\40\165\x73\40\x61\164\x20\74\x61\40\x68\x72\x65\146\x3d\47\x6d\x61\x69\154\164\157\72\144\x72\x75\x70\141\x6c\163\x75\x70\x70\157\x72\x74\100\170\145\143\165\162\x69\x66\171\x2e\x63\157\x6d\47\x20\x74\141\162\147\x65\x74\75\47\137\x62\x6c\141\156\153\x27\x3e\144\162\165\160\x61\x6c\163\165\x70\160\x6f\x72\164\x40\x78\x65\x63\165\162\151\146\171\x2e\x63\157\x6d\x3c\57\141\x3e";
                \Drupal::messenger()->addMessage(t($KR), "\145\x72\162\157\162");
                goto jT;
                IC:
                DBQueries::import_app_in_db($xj);
                $Ke++;
                ix:
                Dx:
            }
            jT:
            KX:
            EC:
        }
        S6:
        if (!empty($KR)) {
            goto po;
        }
        \Drupal::messenger()->addMessage(t("\124\x68\145\x20\143\157\156\x66\x69\x67\165\162\x61\164\x69\x6f\156\40\x6f\146\40{$Ke}\x20\x70\162\157\166\x69\144\145\x72\163\40\x68\x61\163\x20\142\145\x65\x6e\40\x69\x6d\x70\x6f\x72\x74\x65\144\40\x73\x75\x63\x63\x65\163\x73\x66\165\154\x6c\x79\x2e"), "\163\164\141\164\x75\163");
        po:
        $form_state->setRedirectUrl(Url::fromRoute("\145\x6e\x74\x69\x74\x79\56\x63\x6c\151\145\156\x74\137\x63\x6f\156\x66\x69\x67\x2e\143\157\x6c\154\145\x63\x74\x69\x6f\x6e"));
    }
    function miniorange_oauth_is_configured()
    {
        $td = DBQueries::get_app_from_db();
        if (!empty($td) && $td > 0) {
            goto Js;
        }
        return 0;
        goto KD;
        Js:
        return 1;
        KD:
    }
    function mo_get_version_informations()
    {
        $C0 = array();
        $C0["\x50\110\120\x5f\x76\145\x72\163\x69\x6f\156"] = phpversion();
        $C0["\x44\162\x75\x70\141\154\137\166\x65\162\x73\x69\x6f\156"] = \DRUPAL::VERSION;
        $C0["\117\120\x45\x4e\x5f\123\x53\x4c"] = in_array("\x6f\160\145\156\x73\163\x6c", get_loaded_extensions()) ? 1 : 0;
        $C0["\103\125\x52\x4c"] = in_array("\x63\165\162\154", get_loaded_extensions()) ? 1 : 0;
        $C0["\111\103\117\x4e\x56"] = in_array("\151\x63\157\x6e\x76", get_loaded_extensions()) ? 1 : 0;
        $C0["\104\x4f\x4d"] = in_array("\144\157\x6d", get_loaded_extensions()) ? 1 : 0;
        return $C0;
    }
    public function submitForm(array &$form, FormStateInterface $form_state)
    {
    }
}
