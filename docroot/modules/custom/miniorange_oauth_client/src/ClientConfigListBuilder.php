<?php


declare (strict_types=1);
namespace Drupal\miniorange_oauth_client;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Helper\IDPConfigHelper;
use Symfony\Component\HttpFoundation\RedirectResponse;
final class ClientConfigListBuilder extends ConfigEntityListBuilder
{
    public function render() : array|RedirectResponse
    {
        $Sd = parent::render();
        $SM = count($this->storage->loadMultiple());
        $Xh = IDPConfigHelper::getNoOfIDPs() - $SM;
        if (!($SM <= 0)) {
            goto pV;
        }
        $JX = Url::fromRoute("\145\x6e\x74\x69\x74\171\x2e\143\x6c\151\145\x6e\x74\x5f\x63\x6f\156\x66\x69\x67\56\x61\x64\144\137\x66\x6f\x72\155")->toString();
        return new RedirectResponse($JX);
        pV:
        $X3["\x6d\x61\162\x6b\x75\160\137\x6c\151\x62\x72\141\x72\x79"] = ["\43\141\164\x74\x61\x63\150\x65\x64" => ["\154\151\x62\162\x61\162\171" => ["\x6d\151\156\151\157\162\x61\156\147\145\137\157\x61\165\164\150\137\x63\x6c\x69\145\x6e\164\57\155\x69\156\x69\x6f\162\x61\156\147\145\x5f\157\141\x75\x74\150\x5f\143\x6c\x69\x65\x6e\x74\x2e\157\141\x75\164\x68\137\x63\x6f\x6e\x66\x69\x67", "\x6d\x69\156\x69\157\162\141\x6e\147\145\x5f\x6f\141\165\x74\150\x5f\x63\x6c\x69\145\x6e\164\57\155\x69\x6e\151\x6f\x72\141\x6e\147\x65\137\x6f\141\165\x74\150\x5f\143\154\x69\145\156\x74\56\163\x74\171\154\x65\x5f\x73\145\x74\x74\151\x6e\147\x73", "\155\151\156\x69\157\162\141\x6e\x67\145\x5f\157\141\165\x74\150\x5f\x63\x6c\x69\x65\156\164\x2f\x6d\151\156\151\157\162\141\x6e\x67\145\x5f\x6f\141\165\164\x68\x5f\x63\x6c\151\x65\x6e\x74\56\x61\x64\155\x69\156", "\155\151\156\x69\x6f\162\141\x6e\147\x65\x5f\x6f\x61\x75\164\150\x5f\143\x6c\151\145\x6e\164\57\155\x69\x6e\151\x6f\x72\141\x6e\147\145\137\x6f\141\165\x74\x68\x5f\x63\x6c\151\145\156\164\56\152\163\x46\x75\156\143\x74\x69\157\156\x73"]]];
        $Kk = Utilities::isCustomerRegistered($X3, null);
        $X3["\x6d\157\x5f\141\144\144\x5f\150\x65\141\x64"] = ["\43\155\141\162\x6b\165\x70" => "\74\x64\151\166\x20\143\154\141\163\x73\x3d\42\155\x6f\137\157\x61\165\164\150\137\x74\141\x62\x6c\145\137\x6c\x61\171\x6f\x75\x74\137\x31\x22\76"];
        $X3["\x6d\x6f\137\x73\164\171\154\145\x5f\150\x65\x61\x64\x65\162\137\x73\164\141\162\x74"] = ["\x23\155\141\162\153\x75\160" => "\74\144\x69\166\40\x63\154\141\163\x73\75\x22\155\x6f\x5f\157\141\165\x74\150\x5f\x74\x61\142\x6c\x65\x5f\154\x61\x79\x6f\165\x74\x20\155\x6f\x5f\157\x61\x75\164\x68\137\x63\157\x6e\x74\x61\151\x6e\145\x72\137\143\145\x6e\x74\x65\162\x5f\x63\x6f\156\x66\151\147\x5f\157\141\x75\164\x68\42\76"];
        $X3["\x61\144\144\137\x61\164\164\162\151\x62\165\x74\145\x5f\155\x61\160\x70\x69\x6e\x67"] = IDPConfigHelper::getAttributeMappingMarkup();
        if (!($Xh > 0)) {
            goto g0;
        }
        $X3["\141\x64\144\x5f\143\x6c\x69\145\156\164\x5f\143\157\x6e\x66\151\147"] = ["\43\164\x79\x70\x65" => "\154\151\156\153", "\43\x74\x69\x74\154\x65" => $this->t("\x2b\x20\101\x64\144\40\x4e\145\167\40\120\x72\x6f\x76\x69\144\x65\162\x20\x28") . $Xh . $this->t("\x20\162\145\155\141\151\x6e\x69\x6e\147\x29"), "\x23\165\162\154" => Url::fromRoute("\145\x6e\164\x69\164\171\x2e\143\154\151\x65\x6e\164\137\x63\157\156\x66\x69\x67\56\x61\144\144\x5f\146\x6f\x72\x6d"), "\43\x61\164\x74\x72\151\x62\165\x74\x65\x73" => ["\x63\x6c\x61\x73\163" => ["\x62\165\x74\x74\157\x6e", "\x62\165\164\164\157\x6e\55\x2d\160\162\151\x6d\x61\x72\171"]]];
        g0:
        return $X3 + $Sd;
    }
    public function buildHeader() : array
    {
        $TE["\x61\x70\x70\137\156\x61\155\145"] = $this->t("\120\162\157\x76\151\x64\145\162\40\x4e\141\155\x65");
        $TE["\x63\x6c\151\145\x6e\x74\x5f\x69\144"] = $this->t("\x43\154\x69\x65\156\x74\x20\x49\104");
        $TE["\x74\x65\163\x74\137\x62\x75\164\x74\157\x6e"] = $this->t("\124\x65\163\x74");
        $TE["\x6f\x70\x65\162\141\164\151\157\x6e\163"] = $this->t("\x41\143\x74\151\157\x6e");
        $TE["\155\141\160\160\151\x6e\147"] = $this->t("\101\x74\x74\162\x69\x62\x75\164\x65\40\x26\40\122\x6f\154\x65\40\115\x61\160\160\x69\x6e\147");
        return $TE;
    }
    public function buildRow(EntityInterface $uI) : array
    {
        $pq["\x61\x70\x70\137\156\x61\x6d\145"] = $uI->id();
        $pq["\143\x6c\x69\145\156\164\x5f\151\144"] = strlen($uI->getClientId()) > 25 ? substr($uI->getClientId(), 0, 24) . "\56\56\x2e" : $uI->getClientId();
        $pq["\164\145\x73\x74\x5f\142\x75\164\x74\x6f\x6e"] = $this->getTestConfigMarkup($uI->getAppName(), $uI->getEnableGrantType());
        $pq["\x6f\160\145\x72\141\x74\151\x6f\156\x73"]["\144\x61\x74\141"] = $this->buildOperations($uI);
        $pq["\x6d\x61\x70\x70\151\156\x67"] = Markup::create("\74\141\40\x63\x6c\x61\163\x73\75\42\x62\165\164\x74\157\x6e\40\x62\x75\164\164\157\x6e\55\x2d\x73\155\x61\x6c\x6c\x22\x20\150\162\145\x66\x3d\x22" . Url::fromRoute("\145\x6e\x74\151\x74\x79\56\143\x6c\x69\145\156\164\x5f\143\157\156\x66\151\x67\x2e\141\164\x74\x72\x5f\x6d\141\x70\x70\x69\156\147\137\x65\x64\x69\164\137\x66\157\x72\155", ["\x63\x6c\151\145\156\164\x5f\x63\x6f\156\x66\151\147" => $uI->getAppName()])->toString() . "\42\x20\76\103\x6f\x6e\x66\x69\147\165\x72\145\x3c\57\141\76");
        return $pq;
    }
    private function getTestConfigMarkup($e8, $Gh) : MarkupInterface|string
    {
        $base_url = Url::fromUri("\x69\x6e\164\145\162\156\141\x6c\72\57", ["\141\142\163\x6f\x6c\x75\164\145" => true])->toString();
        $JX = $Gh == "\160\141\163\163\x77\x6f\x72\144" ? $base_url . "\x70\x61\x73\x73\x77\157\x72\144\137\147\162\x61\x6e\x74\x5f\x74\145\x73\164\x63\x6f\x6e\146\x69\x67\x3f\x61\x70\x70\156\141\x6d\x65\x3d" . $e8 . "\x26\164\145\163\164\123\x53\x4f\75\164\162\x75\x65" : $base_url . "\164\x65\163\x74\x4f\101\x75\x74\x68\103\157\156\x66\x69\x67\77\x61\x70\160\x6e\141\x6d\x65\x3d" . $e8;
        return Markup::create("\74\x61\xd\xa\x20\x20\40\40\40\x20\40\x20\150\162\145\146\75\42\43\42\40\x63\154\141\x73\163\x3d\x22\x62\165\x74\x74\x6f\156\x20\142\165\164\x74\x6f\156\55\55\x70\162\151\x6d\x61\162\171\40\142\x75\164\164\157\x6e\x2d\x2d\x73\x6d\141\x6c\154\x22\15\xa\40\40\x20\x20\40\x20\x20\x20\x6f\156\x63\154\151\x63\153\x3d\x22\164\x65\x73\164\143\x6f\x6e\146\151\147\x28\47" . $JX . "\x27\x29\x22\xd\xa\40\40\40\40\x20\x20\x3e\x50\145\x72\146\157\162\155\40\124\x65\x73\x74\40\x43\x6f\156\146\151\x67\165\162\x61\164\151\157\156\74\57\x61\76");
    }
}
