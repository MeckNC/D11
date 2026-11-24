<?php


namespace Drupal\miniorange_oauth_client;

use Symfony\Component\HttpFoundation\Response;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;
class mOOAuthLogout
{
    private $base_url;
    private $currentUser;
    private $session;
    private $request_stack;
    private $module_handler;
    public function __construct()
    {
        $this->base_url = \Drupal::request()->getSchemeAndHttpHost() . \Drupal::request()->getBasePath();
        $this->currentUser = \Drupal::currentUser();
        $this->session = \Drupal::service("\x73\145\163\163\151\x6f\x6e");
        $this->request_stack = \Drupal::service("\162\x65\161\x75\x65\x73\164\x5f\x73\164\141\x63\x6b");
        $this->module_handler = \Drupal::moduleHandler();
    }
    public function mo_oauth_logout()
    {
        if (!$this->currentUser->isAnonymous()) {
            goto O6;
        }
        return new RedirectResponse(Url::fromUri("\151\x6e\164\145\x72\156\141\x6c\x3a\57")->toString());
        O6:
        if (!$this->session->get("\x6d\x61\163\x71\x75\x65\x72\141\x64\x69\x6e\147")) {
            goto A2;
        }
        return new Response();
        A2:
        \Drupal::logger("\x6d\151\x6e\151\157\x72\x61\x6e\147\145\137\157\141\x75\164\150\x5f\x63\154\x69\x65\156\164")->notice("\125\163\145\162\40\114\157\147\x6f\x75\164\40\x69\x6e\151\x74\151\141\x74\x65\144\x20\146\x72\157\x6d\40\155\x69\156\151\x4f\x72\141\x6e\147\x65\x2e");
        $this->module_handler->invokeAll("\155\157\x5f\160\162\145\x5f\154\x6f\x67\157\165\x74", [$this->currentUser]);
        $hi = Utilities::getOAuthBaseURL($this->base_url);
        $TC = Url::fromUri($hi)->toString(TRUE)->getGeneratedUrl();
        $TK = new RedirectResponse($TC);
        if (!$this->session->get("\x6d\157\137\x73\163\157\137\163\145\x73\x73\x69\x6f\x6e")) {
            goto d4;
        }
        \Drupal::logger("\x6d\151\156\151\157\x72\x61\156\x67\145\137\157\141\165\x74\x68\x5f\x63\x6c\x69\145\156\164")->notice("\123\123\117\x20\114\x6f\147\157\165\164\x20\151\x6e\151\164\151\141\x74\x65\144\x2e");
        $Rs = $this->session->get("\x61\160\160\x6e\141\155\x65");
        $Db = DBQueries::getAppValuesFromAppName($Rs);
        $NK = $this->request_stack->getCurrentRequest();
        $mi = $NK->server->get("\110\x54\124\120\137\122\105\106\x45\122\105\122");
        if ($Db->getSamePageAfterLogout() && !empty($mi)) {
            goto HJ;
        }
        if (!empty($Db->getSingleLogoutUrl())) {
            goto N1;
        }
        goto ze;
        HJ:
        $TK = new RedirectResponse($mi);
        goto ze;
        N1:
        $FV = Url::fromUri($Db->getSingleLogoutUrl());
        $bo = $Db->getSendIdTokenInSloRequest();
        if (!$bo) {
            goto kG;
        }
        $ni = ["\161\x75\145\162\x79" => ["\151\144\x5f\164\157\153\145\156\x5f\150\x69\156\x74" => $this->session->get("\155\x6f\137\151\x64\x5f\x74\x6f\x6b\145\x6e"), "\x70\157\x73\x74\x5f\154\157\x67\x6f\x75\164\x5f\162\x65\x64\151\162\x65\143\164\137\165\x72\x69" => $hi]];
        $FV = Url::fromUri($Db->getSingleLogoutUrl(), $ni);
        kG:
        \Drupal::logger("\155\151\x6e\x69\157\x72\x61\156\147\145\x5f\x6f\x61\165\164\150\x5f\x63\x6c\151\145\x6e\x74")->notice("\x53\x4c\117\40\162\145\x64\151\162\x65\x63\164\40\x65\x6e\x64\x70\x6f\151\x6e\164\40\x3a" . $FV->toString(TRUE)->getGeneratedUrl());
        $TK = new RedirectResponse($FV->toString(TRUE)->getGeneratedUrl());
        ze:
        $this->session->remove("\155\x6f\137\151\x64\x5f\x74\157\153\145\156");
        $this->session->remove("\155\x6f\137\163\163\157\137\x73\x65\x73\x73\151\x6f\x6e");
        $this->session->remove("\141\x70\x70\x6e\141\155\x65");
        Utilities::delete_tokens_from_session_and_cookie();
        d4:
        \Drupal::logger("\155\151\156\151\157\x72\141\156\x67\145\137\157\x61\165\164\x68\137\x63\x6c\151\145\x6e\164")->notice("\120\145\162\x66\x6f\162\x6d\x20\165\163\145\162\x20\x6c\x6f\x67\x6f\x75\164\56");
        user_logout();
        \Drupal::service("\x70\x61\x67\x65\137\143\141\143\150\x65\137\153\x69\154\154\x5f\163\x77\151\164\x63\x68")->trigger();
        \Drupal::logger("\x6d\151\156\x69\x6f\x72\141\x6e\147\145\137\157\141\165\164\x68\137\143\154\151\145\x6e\164")->notice("\122\145\x64\x69\x72\145\x63\x74\40\x55\163\x65\x72\x20\x66\x6f\x72\x20\x74\157\40\x4f\x41\165\164\x68\x20\x73\x65\x72\166\145\162\x20\146\x6f\x72\x20\123\x4c\117\56");
        $TK->send();
        exit;
    }
}
