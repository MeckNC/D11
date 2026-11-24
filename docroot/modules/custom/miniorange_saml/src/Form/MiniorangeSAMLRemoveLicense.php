<?php


namespace Drupal\miniorange_saml\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\OpenModalDialogCommand;
use Drupal\miniorange_saml\MiniorangeSAMLCustomer;
use Drupal\miniorange_saml\Utilities;
class MiniorangeSAMLRemoveLicense extends FormBase
{
    public function getFormId()
    {
        return "\155\x69\156\151\x6f\162\x61\156\x67\145\x5f\x73\141\155\154\x5f\x72\x65\x6d\x6f\x76\x65\137\154\151\143\145\156\163\145";
    }
    public function buildForm(array $form, FormStateInterface $form_state, $kB = NULL)
    {
        $form["\155\x61\162\153\165\x70\137\146\x69\162\x73\164"] = array("\x23\141\164\164\x61\143\x68\145\144" => array("\x6c\x69\142\x72\141\x72\x79" => array("\155\x69\156\x69\x6f\162\x61\x6e\147\145\137\x73\x61\x6d\154\57\155\x69\x6e\151\x6f\162\141\x6e\x67\x65\x5f\163\x61\x6d\x6c\56\x61\x64\x6d\x69\156")));
        $form["\x23\x70\x72\x65\146\x69\170"] = "\x3c\144\x69\x76\x20\x69\144\x3d\42\155\x6f\144\x61\x6c\x5f\x65\x78\141\x6d\160\154\145\x5f\x66\x6f\162\x6d\42\x3e";
        $form["\x23\x73\165\x66\x66\x69\170"] = "\x3c\57\x64\x69\x76\76";
        $form["\x73\164\141\164\x75\x73\137\155\145\163\163\141\147\x65\x73"] = ["\x23\164\x79\160\145" => "\163\x74\141\x74\x75\x73\x5f\155\145\x73\x73\141\147\x65\163", "\x23\167\145\151\x67\x68\164" => -10];
        $form["\x6d\x69\156\151\157\x72\141\x6e\147\145\x5f\x73\x61\x6d\154\137\x63\x6f\x6e\x74\x65\x6e\164"] = array("\43\x6d\x61\162\x6b\x75\x70" => "\x41\x72\x65\x20\171\157\165\x20\x73\x75\162\x65\40\171\x6f\165\40\167\x61\x6e\164\x20\164\x6f\40\162\145\x6d\x6f\166\145\x20\164\x68\x65\40\114\x69\143\x65\x6e\x73\145\40\x6b\x65\171\77\40\124\150\x65\40\143\x6f\x6e\146\x69\147\x75\x72\x61\164\x69\x6f\156\163\x20\163\x61\166\x65\144\40\x77\151\154\154\40\x6e\x6f\x74\40\x62\145\40\x6c\x6f\163\x74\x2e");
        $form["\141\143\164\151\x6f\x6e\x73"] = array("\x23\164\171\160\x65" => "\141\x63\x74\151\x6f\156\x73");
        $form["\x61\x63\x74\151\157\x6e\163"]["\163\145\156\x64"] = ["\x23\x74\171\160\x65" => "\x73\x75\x62\155\151\164", "\43\x76\141\154\x75\x65" => $this->t("\103\x6f\156\x66\x69\x72\155"), "\x23\x61\x74\x74\x72\x69\142\165\x74\145\163" => ["\143\x6c\141\x73\163" => ["\165\x73\145\x2d\x61\152\x61\x78"]], "\43\x61\x6a\141\170" => ["\143\x61\x6c\154\142\x61\143\x6b" => [$this, "\x73\165\142\155\x69\164\115\157\144\141\x6c\106\157\x72\155\x41\152\141\x78"], "\x65\166\x65\156\164" => "\143\154\x69\143\153"]];
        $form["\43\x61\164\164\x61\143\x68\x65\x64"]["\x6c\151\x62\162\141\162\171"][] = "\143\157\x72\x65\x2f\x64\x72\165\x70\x61\x6c\56\x64\x69\141\x6c\157\x67\x2e\x61\x6a\x61\170";
        return $form;
    }
    public function submitModalFormAjax(array $form, FormStateInterface $form_state)
    {
        $bg = \Drupal::config("\155\151\x6e\151\157\x72\141\156\x67\x65\x5f\x73\x61\x6d\154\x2e\x73\145\x74\164\151\x6e\147\163");
        $KL = \Drupal::configFactory()->getEditable("\155\151\x6e\151\157\162\x61\x6e\x67\145\137\x73\141\x6d\x6c\x2e\163\x65\x74\x74\151\156\147\163");
        $wy = new AjaxResponse();
        if ($form_state->hasAnyErrors()) {
            goto eK;
        }
        if (!($bg->get("\x6d\151\x6e\x69\x6f\x72\141\156\147\x65\137\163\141\155\x6c\137\x6c\151\x63\145\x6e\x73\145\137\153\x65\x79") != NULL)) {
            goto Uc;
        }
        $km = new MiniorangeSAMLCustomer($bg->get("\155\151\156\x69\157\x72\x61\x6e\147\145\x5f\x73\141\x6d\154\x5f\x63\165\163\164\x6f\x6d\x65\x72\x5f\141\x64\155\151\156\137\x65\155\x61\x69\154"), $bg->get("\x6d\x69\156\151\x6f\x72\141\156\147\145\137\163\141\155\x6c\x5f\143\165\x73\164\157\155\145\x72\137\x61\x64\155\151\x6e\137\x70\150\157\156\x65"), NULL, NULL);
        $PV = $km->updateStatus() !== null ? json_decode($km->updateStatus()) : '';
        if (!is_object($PV) || !isset($PV->status) || empty($PV->status)) {
            goto y8;
        }
        if ($PV->status == "\123\x55\103\x43\105\x53\x53") {
            goto Rg;
        }
        \Drupal::messenger()->addError(t("\105\162\162\157\x72\x3a\x53\157\x6d\145\164\x68\151\x6e\x67\40\167\145\156\164\x20\167\162\x6f\x6e\x67\x20\167\150\151\154\x65\x20\160\162\157\143\145\163\163\151\156\x67\40\x79\x6f\x75\x72\x20\162\145\161\165\145\x73\x74\56\40\x52\x65\x66\145\162\x65\156\143\145\40\116\157\x2e\72\104\x38\123\x53\x45\174\x30\60\61\60"));
        goto TQ;
        Rg:
        Utilities::removeLicensemail();
        $KL->clear("\x6d\151\x6e\151\157\x72\141\156\x67\145\x5f\x73\x61\x6d\x6c\x5f\x6c\151\143\x65\156\163\145\x5f\153\x65\x79")->save();
        $KL->clear("\155\x69\x6e\151\157\x72\141\156\x67\145\x5f\163\141\155\154\137\143\x75\163\164\x6f\155\x65\162\x5f\141\144\155\151\x6e\137\x65\x6d\x61\151\154")->save();
        $KL->clear("\155\x69\156\x69\157\162\x61\x6e\147\x65\137\163\141\155\154\x5f\x63\x75\163\164\157\155\x65\162\x5f\141\144\155\x69\156\x5f\x70\150\x6f\156\x65")->save();
        $KL->clear("\155\151\x6e\151\x6f\x72\x61\156\147\145\137\163\141\x6d\154\137\143\165\x73\x74\157\x6d\145\x72\x5f\141\x70\x69\x5f\153\x65\171")->save();
        $KL->clear("\155\151\x6e\151\157\162\141\x6e\147\145\x5f\x73\x61\155\x6c\137\143\x75\x73\x74\x6f\x6d\145\162\x5f\x61\x64\x6d\x69\x6e\137\x74\157\153\145\x6e")->save();
        $KL->set("\x6d\151\156\x69\157\x72\141\x6e\x67\x65\137\163\141\x6d\x6c\x5f\x73\164\x61\x74\x75\x73", "\x43\x55\123\x54\117\115\x45\122\x5f\x53\x45\x54\125\x50")->save();
        \Drupal::messenger()->addMessage(t("\131\x6f\165\x72\x20\x61\x63\x63\157\165\x6e\164\x20\150\141\163\x20\x62\x65\145\156\x20\162\x65\155\157\166\145\x64\x20\x73\x75\x63\x63\145\x73\163\146\165\154\154\171\41"), "\x73\x74\x61\164\x75\x73");
        TQ:
        goto mP;
        y8:
        \Drupal::messenger()->addError(t("\105\162\162\x6f\x72\72\123\x6f\155\x65\164\150\x69\156\147\x20\167\x65\156\164\x20\x77\x72\x6f\x6e\x67\x20\167\150\x69\x6c\145\x20\160\x72\x6f\143\x65\x73\x73\x69\156\147\x20\171\x6f\165\x72\40\162\145\x71\x75\145\x73\x74\56\x20\122\145\x66\145\x72\x65\156\x63\x65\x20\116\x6f\56\72\x44\70\x53\123\105\174\x30\x30\60\x39"));
        return;
        mP:
        Uc:
        $wy->addCommand(new RedirectCommand(\Drupal\Core\Url::fromRoute("\x6d\151\156\x69\157\162\141\x6e\x67\x65\x5f\x73\141\155\x6c\x2e\x63\x75\163\164\x6f\155\145\x72\x5f\x73\145\164\165\x70")->toString()));
        goto UT;
        eK:
        $wy->addCommand(new ReplaceCommand("\x23\x6d\x6f\144\x61\x6c\x5f\x65\170\x61\155\x70\x6c\x65\137\146\x6f\162\x6d", $form));
        UT:
        return $wy;
    }
    public function validateForm(array &$form, FormStateInterface $form_state)
    {
    }
    public function submitForm(array &$form, FormStateInterface $form_state)
    {
    }
    protected function getEditableConfigNames()
    {
        return ["\143\x6f\156\x66\x69\x67\x2e\155\x69\156\x69\x6f\x72\141\x6e\x67\x65\137\163\141\155\x6c\x5f\x72\x65\x6d\157\x76\145\x5f\154\x69\143\145\156\163\x65"];
    }
}
