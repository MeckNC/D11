<?php


namespace Drupal\miniorange_saml\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\miniorange_saml\MiniorangeSAMLIDP;
class ConfirmDeleteIdp extends ConfirmFormBase
{
    protected $idpName;
    protected $id;
    public function getFormId()
    {
        return "\143\x6f\x6e\146\x69\x72\155\137\x64\145\154\x65\x74\x65\137\151\144\160\x5f\146\157\162\155";
    }
    public function buildForm(array $form, FormStateInterface $form_state)
    {
        $cS = \Drupal::request()->query->get("\151\x64");
        $this->id = $cS;
        $Vn = new MiniorangeSAMLIDP($this->id);
        $this->idpName = $Vn->getMoSpIdpName();
        $form["\144\x65\154\x65\x74\x65\137\164\145\x78\164"] = ["\43\155\141\162\153\x75\x70" => $this->t("\104\145\154\x65\x74\151\x6e\x67\x20\164\x68\151\163\40\x63\157\156\146\151\x67\165\x72\x61\164\x69\x6f\156\40\155\145\141\x6e\x73\x20\165\x73\145\x72\163\x20\167\157\x6e\47\x74\x20\142\x65\40\141\x62\154\x65\x20\164\x6f\x20\154\157\x67\40\x69\156\40\x75\x73\151\156\x67\x20\x25\x69\144\x70\116\141\155\x65\x20\141\x6e\x79\155\x6f\162\x65\x2e", ["\x25\151\x64\160\x4e\x61\x6d\145" => $this->idpName]) . PHP_EOL];
        return parent::buildForm($form, $form_state);
    }
    public function getCancelUrl()
    {
        return new Url("\155\x69\156\151\x6f\x72\x61\156\147\145\137\163\141\155\154\x2e\x73\160\x5f\x73\x65\164\x75\160");
    }
    public function getQuestion()
    {
        return $this->t("\x44\x6f\x20\171\157\165\40\167\x61\x6e\x74\x20\x74\x6f\40\144\x65\x6c\145\x74\x65\x20\143\x6f\156\146\x69\x67\x75\162\141\x74\151\x6f\x6e\163\40\157\x66\40\45\x69\x64\160\116\141\155\x65\77", ["\x25\x69\144\160\116\x61\x6d\x65" => $this->idpName]);
    }
    public function getConfirmText()
    {
        return $this->t("\104\145\154\x65\x74\x65");
    }
    public function submitForm(array &$form, FormStateInterface $form_state)
    {
        $Vn = new MiniorangeSAMLIDP($this->id);
        $Vn->delete();
        $form_state->setRedirectUrl($this->getCancelUrl());
    }
}
