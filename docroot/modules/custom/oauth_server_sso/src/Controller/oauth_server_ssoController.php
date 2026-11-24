<?php


namespace Drupal\oauth_server_sso\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\oauth_server_sso\MiniorangeOAuthServerConstants;
use Drupal\oauth_server_sso\MiniorangeOAuthServerCustomer;
use Drupal\oauth_server_sso\MoLogger;
use Drupal\oauth_server_sso\ssoTokenTable;
use Symfony\Component\HttpFoundation\Response;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\oauth_server_sso\TokenFlow;
use Drupal\oauth_server_sso\handler;
use Drupal\Component\Utility\Html;
use Drupal\Core\Url;
use Drupal\oauth_server_sso\MiniorangeOAuthClient;
use Drupal\oauth_server_sso\MiniorangeOAuthServerScheduler;
class oauth_server_ssoController extends ControllerBase
{
    public function oauth_server_sso_authorize()
    {
        global $base_url;
        $fY = \Drupal::config("\x6f\x61\x75\164\x68\137\x73\145\x72\x76\x65\162\x5f\x73\163\x6f\56\x73\x65\164\x74\x69\x6e\147\163")->get("\x6f\141\165\164\x68\137\163\145\x72\166\x65\x72\x5f\x73\163\x6f\x5f\x64\x69\163\141\142\x6c\145\x5f\157\x61\165\x74\150\x5f\163\x77\151\164\143\150");
        if (!($fY == 1)) {
            goto gV;
        }
        $s6 = array("\145\x72\x72\157\162" => "\105\156\141\142\x6c\x65\40\x4f\x41\165\x74\x68", "\x6d\x65\x73\163\x61\x67\145" => "\x4f\101\165\164\150\x20\x66\x6c\157\167\x20\x69\163\40\144\151\163\x61\x62\x6c\x65\144\x2e\40\x50\154\145\141\x73\x65\40\x75\x6e\x63\x68\x65\143\153\40\164\150\x65\x20\104\151\163\141\142\x6c\145\x20\117\x41\165\x74\150\x20\157\160\x74\x69\157\x6e\40\151\156\40\x79\x6f\x75\162\40\163\x65\164\x74\x69\156\147\163");
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, '', $s6, __FUNCTION__, "\x6e\x6f\164\151\143\145");
        $vV = new Response(json_encode($s6));
        $vV->headers->set("\x43\157\x6e\x74\145\156\x74\x2d\124\x79\160\145", "\x61\160\160\x6c\151\143\141\x74\x69\x6f\x6e\x2f\x6a\163\x6f\156");
        $vV->setStatusCode(Response::HTTP_BAD_REQUEST);
        return $vV;
        gV:
        $yg = \Drupal::request();
        $OY = $yg->get("\143\154\x69\145\x6e\x74\x5f\x69\x64") ?? '';
        $qe = $yg->get("\x72\x65\x64\151\162\145\x63\164\137\165\x72\x69") ?? '';
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x43\154\x69\x65\156\x74\x20\x49\x44\72\40" . $OY . "\x20\122\x65\x64\151\162\145\143\x74\40\x55\122\114\72\40" . $qe, '', __FUNCTION__, "\156\x6f\x74\x69\143\x65");
        $LG = new MiniorangeOAuthClient();
        if ($LG->checkIfClientIdExist($OY)) {
            goto JT;
        }
        \Drupal::service("\x70\x61\147\145\137\143\x61\x63\x68\x65\137\x6b\151\x6c\154\137\x73\x77\x69\164\143\x68")->trigger();
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x43\x6c\151\x65\156\164\40\x49\104\72\40" . $OY, '', __FUNCTION__, "\156\157\x74\151\143\x65");
        return new RedirectResponse(Url::fromRoute("\x6f\x61\165\164\x68\x5f\x73\x65\x72\166\145\162\137\163\163\x6f\56\x61\165\164\150\x6f\162\151\x7a\x61\x74\151\157\x6e\x5f\x65\x72\162\x6f\x72\140", ["\x65\x72\162\157\162\x5f\x74\x79\160\x65" => "\143\x6c\x69\145\x6e\x74\137\x69\x64"])->toString());
        JT:
        $hD = $LG->sqlQueryWithWhereClause("\x63\x6c\151\145\x6e\164\x5f\156\141\155\145\54\40\x72\x65\x6d\157\x76\x65\x5f\143\141\x6c\154\142\x61\x63\153\137\166\x61\154\151\144\141\x74\151\x6f\x6e\54\40\163\x68\157\x77\137\143\157\x6e\163\x65\156\x74\x5f\163\x63\x72\145\145\x6e", "\143\x6c\x69\145\156\164\137\151\144", $OY)[0];
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x41\160\x70\x20\111\156\146\157", $hD, __FUNCTION__, "\x6e\x6f\x74\151\143\145");
        $ta = $hD->show_consent_screen ? Html::escape($yg->get("\x70\x72\x6f\x6d\x70\164", '')) : '';
        if (!(!empty($ta) && !in_array($ta, ["\x6e\157\x6e\145", "\x6c\157\147\x69\x6e", "\x63\157\156\163\145\156\164"]))) {
            goto tO;
        }
        \Drupal::service("\160\x61\147\x65\137\x63\141\x63\150\x65\137\x6b\151\x6c\x6c\x5f\163\167\x69\x74\x63\150")->trigger();
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\120\162\x6f\155\160\x74\72\40" . $ta . "\40\x66\157\x72\x20\x63\x6c\x69\145\156\164\72\x20" . $hD->client_name, '', __FUNCTION__, "\156\157\x74\151\143\145");
        return new RedirectResponse(Url::fromRoute("\x6f\x61\x75\164\x68\x5f\x73\x65\x72\x76\145\x72\x5f\x73\163\x6f\x2e\141\165\164\x68\157\x72\151\x7a\x61\x74\151\157\x6e\x5f\x65\x72\162\x6f\162", ["\x70\162\157\x6d\x70\164" => $ta, "\x73\145\x72\x76\145\x72\x5f\156\141\x6d\x65" => $hD->client_name, "\145\162\162\x6f\162\137\164\x79\160\145" => "\143\157\x6e\x73\145\x6e\164"])->toString());
        tO:
        $ti = $hD->remove_callback_validation;
        if (!($ti != 1)) {
            goto Ir;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x43\x6c\x69\145\156\x74\40\111\104\x3a\x20" . $OY . "\40\122\145\x64\x69\x72\x65\143\x74\40\x55\x52\x4c\72\x20" . $qe, '', __FUNCTION__, "\x6e\x6f\164\x69\143\x65");
        handler::oauth_server_sso_validate_redirectUrl($qe, $OY);
        Ir:
        if (!(\Drupal::currentUser()->isAuthenticated() && $ta !== "\x6c\157\x67\151\x6e")) {
            goto lS;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x43\165\162\162\x65\x6e\164\x20\165\x73\x65\x72\40\151\x73\40\x41\165\164\150\x65\156\164\151\x63\x61\164\145\144", \Drupal::currentUser()->isAuthenticated(), __FUNCTION__, "\156\157\x74\x69\x63\x65");
        \Drupal::service("\x70\x61\x67\x65\x5f\x63\x61\x63\150\x65\x5f\153\x69\x6c\154\137\x73\167\151\x74\x63\150")->trigger();
        $user = \Drupal::currentUser();
        $vL = new ssoTokenTable($OY, $user->id());
        $Ol = $user->id();
        $zY = Html::escape($yg->get("\156\x6f\156\143\x65") ?? '');
        $t1 = Html::escape($yg->get("\x73\143\x6f\x70\x65") ?? '');
        $sa = Html::escape($yg->get("\x73\164\141\x74\x65") ?? '');
        $sh = Html::escape($yg->get("\143\x6f\156\x73\145\x6e\x74\x5f\166\x69\163\151\142\x6c\145", 0));
        $FI = $sh == 0 ? !($ta == "\x6e\157\156\x65") && $ta == "\143\x6f\x6e\163\x65\156\x74" : 1;
        $Z1 = Html::escape($yg->get("\x72\145\163\160\157\156\163\x65\137\164\x79\160\x65") ?? '');
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x53\x63\x6f\160\x65\x3a\x20" . $t1 . "\x20\x53\x74\x61\164\x65\72\40" . $sa . "\40\122\x65\x73\x70\x6f\x6e\x73\145\x20\124\x79\x70\145\x3a\40" . $Z1, '', __FUNCTION__, "\x6e\x6f\x74\x69\143\145");
        $vL->insertScope($t1);
        $vL->insertNonce($zY);
        setcookie("\x6d\x6f\56\157\141\165\x74\x68\x2e\163\145\x72\166\145\x72\56\163\x73\x6f\x2e\146\154\x6f\x77", '', time() - 3600, "\x2f");
        $Zv = $LG->sqlQueryWithWhereClause("\x65\x6e\x66\x6f\162\143\145\x5f\x73\164\141\x74\x65\137\x70\x61\x72\x61\x6d\145\x74\145\162", "\143\154\151\x65\156\x74\x5f\151\144", $OY)[0]->enforce_state_parameter;
        if (!($Zv == 1)) {
            goto T2;
        }
        if (!empty($sa)) {
            goto Os;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x53\164\x61\164\x65\x20\120\x61\162\141\155\145\164\x65\162\x20\151\163\40\x6d\x69\x73\163\151\x6e\x67", $OY, __FUNCTION__, "\x65\x72\162\157\x72");
        $vV = new Response("\x53\164\x61\x74\145\x20\160\x61\162\x61\155\145\164\x65\162\40\151\163\x20\155\x69\x73\x73\x69\x6e\147\x2e\40\120\x6c\x65\x61\163\145\x20\143\x6f\156\164\141\x63\x74\40\x74\x68\145\x20\x73\x69\x74\x65\x20\141\144\155\151\x6e\x69\163\164\162\141\x74\x6f\x72");
        $vV->headers->set("\103\157\156\164\x65\x6e\164\55\124\x79\160\x65", "\164\x65\x78\164\x2f\160\x6c\x61\151\x6e");
        $vV->setStatusCode(Response::HTTP_BAD_REQUEST);
        return $vV;
        Os:
        T2:
        if (!($Z1 == "\x74\157\x6b\x65\x6e" || $Z1 == "\x69\144\137\164\157\x6b\145\156")) {
            goto xC;
        }
        if (handler::oauth_server_sso_validate_grant($OY, "\151\x6d\x70\154\x69\x63\x69\164")) {
            goto PL;
        }
        $kh = $qe;
        if (strpos($kh, "\77") !== false) {
            goto xG;
        }
        $kh = $kh . "\77\145\x72\162\157\162\x3d\x72\145\x73\x70\x6f\x6e\x73\145\x5f\x74\x79\x70\145\x5f\x72\x65\x63\145\x69\166\x65\x64\137\x69\163\x5f\x74\157\x6b\x65\x6e\x26\145\162\x72\157\x72\137\144\145\x73\x63\162\151\160\x74\151\x6f\x6e\x3d\x47\x72\x61\156\164\x5f\164\171\x70\145\137\x6d\151\163\155\x61\164\143\150\137\160\154\x65\x61\x73\145\137\x63\x68\145\143\153\137\143\x6f\156\146\151\x67\x75\162\145\144\x5f\147\162\x61\x6e\164\x5f\164\x79\x70\145\x73\137\151\x6e\x5f\141\x70\x70\x6c\151\x63\141\x74\x69\157\156";
        goto nN;
        xG:
        $kh = $kh . "\46\x65\162\x72\x6f\x72\75\x72\145\x73\x70\157\156\163\145\137\164\x79\x70\145\x5f\x72\145\x63\145\151\x76\x65\144\137\151\163\x5f\164\157\x6b\x65\x6e\x26\145\x72\x72\157\x72\137\x64\x65\x73\x63\162\151\x70\164\x69\157\x6e\x3d\x47\162\x61\156\164\137\164\171\x70\x65\x5f\155\151\163\155\x61\164\x63\150\137\160\154\x65\141\x73\145\137\x63\x68\x65\x63\153\x5f\x63\157\x6e\x66\x69\147\x75\162\x65\144\137\147\162\141\x6e\164\x5f\x74\171\160\145\163\137\x69\x6e\x5f\x61\160\x70\x6c\151\143\x61\164\151\x6f\156";
        nN:
        return new RedirectResponse($kh);
        goto Zy;
        PL:
        handler::oauth_server_sso_handle_flow('', $Z1, $OY, $qe, $Dk = '', $vo = '', $fx = '', $Ol, $zY, $sa, $t1);
        Zy:
        xC:
        $kh = $qe;
        if (!($Z1 == "\x63\157\x64\x65")) {
            goto SB;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_GRANT_TYPE, "\122\x65\x73\160\157\156\163\x65\40\164\x79\160\x65\40\x69\163\40\x63\x6f\x64\x65", $Z1, __FUNCTION__, "\x6e\x6f\164\x69\x63\145");
        if (handler::oauth_server_sso_validate_grant($OY, "\x61\x75\x74\x68\157\162\x69\172\x61\164\151\157\x6e\x5f\143\157\144\145") || handler::oauth_server_sso_validate_grant($OY, "\x61\165\164\x68\157\162\x69\x7a\141\x74\x69\x6f\156\x5f\x63\157\144\145\137\167\151\164\x68\137\160\153\x63\x65")) {
            goto nb;
        }
        if (strpos($kh, "\x3f") !== false) {
            goto p1;
        }
        $kh = $kh . "\x3f\145\162\162\157\162\75\x72\145\x73\160\157\156\163\x65\137\x74\171\x70\145\137\162\x65\143\x65\151\166\x65\x64\x5f\x69\163\137\143\157\x64\x65\46\x65\x72\162\157\x72\137\x64\x65\163\x63\162\151\x70\164\151\157\x6e\75\x47\162\x61\156\164\137\164\171\x70\145\x5f\155\151\x73\155\141\x74\143\150\137\160\x6c\x65\x61\163\145\137\x63\150\x65\143\153\137\x63\x6f\x6e\x66\151\x67\x75\x72\x65\144\137\x67\162\141\156\x74\137\164\171\160\145\x5f\151\156\x5f\141\160\160\x6c\151\x63\141\164\151\157\x6e";
        goto sl;
        p1:
        $kh = $kh . "\46\145\x72\x72\157\162\x3d\162\x65\x73\x70\157\x6e\163\x65\137\x74\x79\160\145\137\x72\145\143\x65\x69\166\145\144\137\151\163\137\143\x6f\144\x65\46\145\162\x72\157\162\137\144\x65\x73\x63\x72\151\x70\x74\x69\157\x6e\75\x47\162\x61\x6e\164\x5f\164\171\x70\145\x5f\155\x69\x73\155\x61\164\x63\150\137\x70\x6c\145\x61\163\145\x5f\x63\150\145\143\153\x5f\x63\157\156\x66\x69\147\165\162\x65\x64\137\x67\x72\141\x6e\x74\137\x74\171\x70\145\137\x69\156\x5f\141\x70\x70\x6c\151\143\141\164\x69\x6f\156";
        sl:
        return new TrustedRedirectResponse($kh);
        goto ao;
        nb:
        $wB = handler::generateRandom(40);
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x47\x65\x6e\145\162\x61\x74\x65\144\x20\x72\x61\156\x64\157\155\40\143\x6f\x64\145\x20\151\x73\40\x3a", $wB, __FUNCTION__, "\156\x6f\164\151\x63\x65");
        $vL->insertCode($wB);
        $R8 = Html::escape($yg->get("\x63\157\144\145\137\x63\x68\x61\x6c\154\145\156\x67\x65") ?? '');
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\x47\145\x6e\x65\162\141\x74\x65\x64\x20\x63\157\144\x65\x20\x63\150\141\154\154\x65\156\147\x65\x20\x69\x73\40\x20\x3a", $R8, __FUNCTION__, "\x6e\157\164\x69\x63\x65");
        if (!(handler::oauth_server_sso_validate_grant($OY, "\141\x75\164\x68\157\x72\151\172\141\x74\151\157\x6e\x5f\x63\x6f\144\145\137\167\x69\x74\x68\137\160\x6b\x63\x65") && !empty($R8))) {
            goto oM;
        }
        $ZL = Html::escape($yg->get("\143\x6f\144\x65\137\x63\150\141\x6c\154\x65\x6e\x67\x65\137\x6d\x65\164\x68\157\144") ?? "\160\154\141\x69\156");
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_LOGIN, "\103\157\x64\145\40\143\x68\141\154\154\145\x6e\147\x65\x20\155\x65\x74\x68\157\x64\40\x69\x73\x20\x20\72", $ZL, __FUNCTION__, "\x6e\x6f\x74\x69\143\x65");
        $vL->insertCodeChallengeAndMethod($R8, $ZL);
        oM:
        if (strpos($kh, "\x3f") !== false) {
            goto iE;
        }
        $kh = $kh . "\x3f\143\x6f\144\x65\x3d" . $wB . "\46\163\164\x61\164\x65\75" . $sa;
        goto Xo;
        iE:
        $kh = $kh . "\x26\143\x6f\144\145\75" . $wB . "\46\x73\164\141\164\145\x3d" . $sa;
        Xo:
        $oG = new MiniorangeOAuthServerScheduler();
        $oG->checkUserLimit($user->getEmail(), '', true);
        \Drupal::logger("\x6f\141\x75\x74\x68\137\163\x65\162\166\145\x72\x5f\x73\163\x6f")->info("\74\160\x72\145\76\x3c\x63\157\144\x65\76" . print_r("\x61\165\164\x68\x20\143\x6f\x64\x65\40\163\145\x6e\x74\40" . $wB, TRUE) . "\x3c\57\x63\x6f\x64\145\76\74\57\160\x72\x65\x3e");
        $RU = time();
        $vL->insertCodeIssueTime($RU);
        if (!$FI) {
            goto h1;
        }
        $aB = ["\165\x73\145\x72" => $user->id(), "\x73\143\x6f\160\145" => $t1, "\165\162\154" => $kh, "\x73\x74\x61\164\145" => $sa, "\x62\x61\x73\x65\137\x75\162\x6c" => $qe];
        return new RedirectResponse(Url::fromRoute("\x6f\141\x75\164\x68\137\x73\x65\x72\166\145\162\x5f\163\x73\x6f\x2e\x63\157\156\x73\145\x6e\x74\x5f\x73\x63\162\145\x65\156", $aB)->toString());
        h1:
        return new TrustedRedirectResponse($kh);
        ao:
        SB:
        lS:
        $rN = $yg->query->all();
        if (!($ta == "\154\x6f\147\x69\156" && \Drupal::currentUser()->isAuthenticated())) {
            goto C7;
        }
        user_logout();
        unset($rN["\160\x72\x6f\x6d\160\164"]);
        C7:
        $rN["\143\x6f\x6e\163\145\x6e\x74\x5f\x76\x69\x73\x69\142\154\x65"] = $hD->show_consent_screen;
        $U8 = Url::fromRoute("\157\x61\x75\x74\x68\x5f\x73\145\x72\x76\x65\x72\x5f\163\163\x6f\56\155\157\137\x61\165\x74\x68\x6f\x72\x69\172\145", $rN)->toString();
        setcookie("\155\x6f\x2e\x6f\141\165\164\150\x2e\x73\145\162\166\x65\162\x2e\163\x73\x6f\x2e\x66\x6c\157\167", urlencode($U8), time() + 3600, "\x2f");
        return new RedirectResponse(Url::fromRoute("\165\x73\x65\162\56\154\157\147\x69\156", ["\144\x65\x73\x74\x69\x6e\x61\x74\x69\x6f\156" => $U8])->toString());
    }
    public function oauth_server_sso_access_token()
    {
        $yg = \Drupal::request();
        $OY = $yg->get("\143\154\151\145\x6e\x74\137\x69\144") ?? $yg->server->get("\x50\110\x50\x5f\x41\125\x54\x48\x5f\x55\123\105\x52") ?? '';
        $fx = $yg->get("\x63\x6c\x69\145\156\x74\137\163\145\143\162\x65\164") ?? $yg->server->get("\x50\x48\120\x5f\x41\125\124\x48\x5f\x50\x57") ?? '';
        $Bj = $yg->get("\x67\x72\x61\x6e\x74\x5f\164\171\x70\145") ?? '';
        $Ed = $yg->get("\x63\x6f\144\x65\137\166\x65\162\x69\146\151\x65\162") ?? '';
        MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x52\x65\143\x65\151\166\x65\x64\x20\143\154\151\x65\156\x74\40\144\x65\x74\x61\151\154\163", ["\x63\x6c\x69\x65\156\x74\x5f\151\x64" => $OY, "\143\x6c\x69\x65\x6e\164\x5f\x73\145\x63\x72\145\x74" => $fx, "\x67\162\141\x6e\164\137\164\171\x70\145" => $Bj, "\x63\157\144\x65\x5f\x76\x65\162\x69\x66\151\145\x72" => $Ed], __FUNCTION__, "\156\x6f\164\x69\143\x65");
        try {
            handler::oauth_server_sso_validate_clientId($OY);
            $Rc = $yg->get("\x72\145\146\162\x65\163\150\137\164\x6f\x6b\145\156") ?? '';
            $qe = $yg->get("\162\145\x64\151\x72\x65\143\x74\x5f\165\x72\x69") ?? '';
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x52\145\x66\162\145\163\x68\40\x74\x6f\153\145\156\x20\141\x6e\x64\x20\x72\x65\144\151\x72\145\143\x74\x20\165\162\x6c", ["\162\145\x66\x72\145\x73\150\x5f\164\x6f\x6b\x65\x6e" => $Rc, "\x72\x65\144\151\x72\x65\x63\164\x5f\165\162\154" => $qe], __FUNCTION__, "\x6e\x6f\x74\x69\x63\x65");
            if (!($Bj == "\162\x65\x66\x72\145\163\x68\137\164\x6f\153\145\x6e" && !empty($Rc))) {
                goto Jd;
            }
            if (handler::oauth_server_sso_validate_grant($OY, "\162\145\146\162\x65\163\x68\x5f\x74\x6f\153\x65\156")) {
                goto c7;
            }
            throw new \Exception("\x47\x72\x61\x6e\x74\40\164\x79\160\x65\40\155\x69\163\155\141\x74\143\x68\54\x20\x72\145\x66\162\x65\163\x68\x20\x74\x6f\x6b\x65\x6e\40\x67\x72\141\156\164\x20\x74\171\x70\145\x20\x69\x73\x20\156\157\164\40\x61\154\x6c\157\x77\x65\x64\x2e");
            goto QP;
            c7:
            $i7 = handler::generateRandom(127);
            $user = ssoTokenTable::getUserIdFromRefreshToken($Rc);
            if ($user) {
                goto wy;
            }
            throw new \Exception("\125\163\145\162\40\x6e\157\x74\x20\x66\x6f\165\x6e\144\x20\146\x6f\162\40\160\162\157\166\x69\x64\145\x64\x20\x72\145\x66\x72\x65\x73\x68\40\164\x6f\153\145\x6e\56");
            goto IZ;
            wy:
            $vL = new ssoTokenTable($user["\x63\154\x69\145\x6e\x74\137\x69\x64"], $user["\x75\x73\x65\162\x5f\x69\x64\x5f\166\x61\154"]);
            $t1 = $user["\163\x63\x6f\160\145"];
            $ed = $vL->getTokenExpiryTimeFromClientId();
            $ed = empty($ed) ? 3600 : $ed;
            $vL->insertAccessToken($i7);
            $Vl = ["\141\143\x63\x65\163\x73\137\x74\x6f\x6b\145\x6e" => $i7, "\145\x78\160\x69\x72\145\x73\x5f\x69\156" => $ed, "\164\157\153\x65\x6e\137\x74\171\160\145" => "\102\x65\141\162\x65\x72", "\163\143\157\160\145" => $t1];
            $ln = time();
            $vL->insertAccessTokenIssueTime($ln);
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x47\145\156\145\x72\x61\164\145\144\40\156\x65\x77\x20\x61\x63\x63\145\163\x73\x20\x74\157\x6b\x65\156\40\165\x73\151\x6e\147\x20\x72\x65\146\x72\x65\163\x68\40\x74\157\x6b\145\156", ["\141\x63\143\x65\x73\x73\x5f\164\157\x6b\145\x6e" => $i7, "\x65\x78\160\151\x72\145\x73\137\x69\156" => $ed, "\163\x63\x6f\x70\x65" => $t1], __FUNCTION__, "\x6e\157\164\151\143\x65");
            $vV = new Response(json_encode($Vl));
            $vV->headers->set("\x43\157\x6e\x74\x65\x6e\x74\x2d\x54\x79\160\x65", "\141\x70\x70\154\x69\143\141\x74\151\157\x6e\x2f\152\163\157\156");
            $vV->headers->set("\x41\143\143\145\163\163\x2d\103\157\156\x74\x72\x6f\154\x2d\101\x6c\x6c\157\x77\55\x4f\x72\151\x67\x69\x6e", "\x2a");
            $vV->setStatusCode(Response::HTTP_OK);
            $vV->headers->set("\101\x63\x63\x65\163\x73\x2d\x43\157\x6e\x74\x72\x6f\154\55\x41\154\154\x6f\x77\55\115\x65\164\x68\157\144\x73", "\107\x45\124\54\40\x50\x4f\x53\x54\54\40\117\x50\x54\111\x4f\116\123");
            $vV->headers->set("\x41\143\143\x65\163\163\x2d\103\x6f\156\x74\x72\x6f\154\x2d\x41\154\x6c\157\x77\x2d\110\145\141\x64\x65\162\x73", "\103\157\x6e\x74\x65\x6e\164\x2d\124\171\160\145\x2c\x20\101\165\x74\x68\x6f\x72\151\x7a\x61\164\151\157\x6e");
            return $vV;
            IZ:
            QP:
            Jd:
            if (!($Bj == "\160\141\x73\163\x77\157\x72\x64")) {
                goto w9;
            }
            if (handler::oauth_server_sso_validate_grant($OY, "\x70\x61\163\163\167\157\x72\144")) {
                goto sW;
            }
            throw new \Exception("\107\162\141\x6e\164\40\x74\171\x70\145\x20\155\x69\163\155\141\164\x63\x68\x2c\x20\160\154\145\141\x73\145\x20\x63\x68\145\143\x6b\x20\x63\157\156\146\x69\x67\x75\162\x65\x64\x20\147\162\141\156\164\x20\x74\171\160\145\x20\x69\x6e\x20\x61\160\160\154\151\143\141\x74\x69\x6f\x6e\x2e");
            goto nu;
            sW:
            $Dk = $yg->get("\x75\163\145\162\156\x61\x6d\145") ?? '';
            $vo = $yg->get("\x70\x61\163\163\x77\x6f\x72\144") ?? '';
            MoLogger::addLog(MiniorangeOAuthServerConstants::PASSWORD_GRANT, "\x50\x61\163\x73\x77\157\x72\x64\40\x67\x72\141\x6e\x74\x20\151\x6e\151\164\x69\141\164\145\144", ["\x75\x73\145\162\156\x61\155\145" => $Dk], __FUNCTION__, "\x6e\157\164\x69\143\x65");
            handler::oauth_server_sso_handle_flow($Bj, $Z1 = '', $OY, $qe = '', $Dk, $vo, $fx, $Ol = '', $zY = '', $sa = '');
            nu:
            w9:
            $ap = $yg->get("\x63\157\x64\145") ?? '';
            $user = ssoTokenTable::getUserFromCode($ap);
            if ($user && isset($user["\141\x75\x74\x68\x5f\143\157\x64\145"])) {
                goto JJ;
            }
            throw new \Exception("\x41\x75\x74\x68\x6f\x72\x69\x7a\141\164\151\157\156\40\143\x6f\144\145\40\x6d\151\x73\163\151\x6e\x67\x20\157\162\x20\151\156\166\141\154\x69\x64\56");
            goto m6;
            JJ:
            MoLogger::addLog(MiniorangeOAuthServerConstants::AUTHORIZATION_CODE, "\x50\x72\x6f\143\145\x73\x73\151\156\x67\40\141\x75\x74\150\157\x72\151\x7a\x61\164\x69\x6f\156\x20\x63\x6f\x64\145", ["\162\x65\x71\165\x65\x73\x74\137\143\x6f\x64\x65" => $ap, "\x75\163\x65\x72\x5f\151\x64" => $user["\x75\163\145\162\x5f\151\144\x5f\x76\x61\x6c"]], __FUNCTION__, "\156\157\164\151\143\x65");
            $vL = new ssoTokenTable($OY, $user["\165\163\145\x72\x5f\x69\144\x5f\166\141\x6c"]);
            if (handler::oauth_server_sso_validate_grant($OY, "\x61\x75\x74\x68\x6f\x72\x69\x7a\x61\x74\x69\x6f\156\137\x63\157\x64\x65\x5f\x77\151\x74\150\137\160\x6b\x63\x65") && !empty($Ed)) {
                goto o1;
            }
            handler::oauth_server_sso_validate_clientSecret($fx, $OY);
            goto QB;
            o1:
            handler::validateCodeVerifier($Ed, $OY, $user["\165\163\145\162\137\151\144\137\166\141\154"]);
            QB:
            $vL->insertCode(null);
            $t1 = $user["\163\143\157\x70\145"];
            $JF = $user["\141\165\164\x68\137\x63\157\x64\x65\137\151\x73\163\165\145\x5f\164\151\155\x65"];
            $Zx = ssoTokenTable::getClientNameFromClientId($OY);
            $LG = new MiniorangeOAuthClient($Zx);
            $ti = $LG->sqlQueryWithWhereClause("\162\x65\155\157\166\145\137\x63\x61\154\154\x62\141\143\x6b\137\166\141\x6c\x69\x64\141\164\x69\x6f\156", "\143\154\x69\145\156\164\137\x69\144", $OY)[0]->remove_callback_validation;
            if (!($ti != 1)) {
                goto kj;
            }
            handler::oauth_server_sso_validate_redirectUrl($qe, $OY);
            kj:
            handler::oauth_server_sso_validate_code($user["\x61\165\164\x68\x5f\x63\x6f\x64\145"], $ap, $JF, $qe);
            $i7 = handler::generateRandom(127);
            $ed = $LG->sqlQueryWithWhereClause("\x74\x6f\153\145\x6e\137\x65\x78\x70\x69\162\x79\137\x74\151\x6d\145", "\143\154\151\x65\x6e\x74\137\151\144", $OY)[0]->token_expiry_time;
            $ed = empty($ed) ? 3600 : $ed;
            $vL->insertAccessToken($i7);
            $ln = time();
            $vL->insertAccessTokenIssueTime($ln);
            $Bq = $LG->sqlQueryWithWhereClause("\x65\156\x61\142\154\145\x5f\162\145\146\162\x65\163\150\x5f\x74\157\153\145\x6e", "\143\x6c\x69\145\x6e\x74\x5f\151\144", $OY);
            $ol = !empty($Bq) && isset($Bq[0]->enable_refresh_token) ? $Bq[0]->enable_refresh_token : false;
            if ($ol) {
                goto wf;
            }
            $Vl = ["\141\143\x63\x65\163\163\x5f\x74\157\153\145\156" => $i7, "\145\170\160\x69\x72\145\x73\137\x69\156" => $ed, "\x74\x6f\x6b\x65\x6e\x5f\164\171\160\145" => "\102\145\141\162\145\x72", "\x73\143\157\160\x65" => $t1];
            goto zk;
            wf:
            $Rc = handler::generateRandom(255);
            $vL->insertRefreshToken($Rc);
            $Vl = ["\x72\145\x66\162\x65\x73\x68\137\164\x6f\x6b\145\x6e" => $Rc, "\141\x63\x63\x65\163\163\x5f\x74\x6f\153\145\156" => $i7, "\x65\x78\160\151\162\145\x73\137\x69\156" => $ed, "\x74\x6f\153\145\156\x5f\164\171\160\145" => "\102\145\141\x72\x65\162", "\163\x63\157\160\145" => $t1];
            zk:
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x47\x65\156\145\x72\x61\164\x65\144\40\141\143\x63\x65\163\163\x20\141\156\144\x20\x72\x65\x66\x72\145\163\x68\40\164\x6f\153\x65\x6e\x73", ["\141\x63\x63\145\x73\x73\x5f\164\157\153\145\156" => $i7, "\x72\145\x66\x72\145\x73\x68\137\164\x6f\153\x65\x6e" => $Rc ?? "\116\x6f\164\40\x47\x65\156\x65\162\141\164\145\x64", "\145\x78\x70\151\162\145\163\x5f\151\x6e" => $ed, "\163\x63\x6f\160\x65" => $t1], __FUNCTION__, "\156\x6f\x74\151\x63\145");
            $rf = $LG->sqlQueryWithWhereClause("\145\x6e\141\x62\x6c\145\x5f\157\160\145\156\151\144", "\143\154\x69\145\156\x74\137\x69\x64", $OY)[0]->enable_openid;
            if (!($rf || strpos($t1, "\157\x70\145\x6e\x69\x64") !== FALSE)) {
                goto Zx;
            }
            $fV = TokenFlow::generateToken($OY, $fx, $user["\x75\x73\x65\x72\x5f\151\x64\x5f\166\x61\x6c"], $user["\156\157\x6e\x63\x65"]);
            $Vl["\x69\144\x5f\164\x6f\153\x65\x6e"] = $fV;
            Zx:
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x53\145\156\144\x69\156\147\x20\x74\157\x6b\x65\x6e\40\x72\x65\163\x70\157\156\x73\145", $Vl, __FUNCTION__, "\x6e\157\164\151\143\x65");
            $vV = new Response(json_encode($Vl));
            $vV->headers->set("\103\157\156\x74\x65\156\x74\x2d\124\171\x70\x65", "\x61\160\x70\154\151\143\x61\x74\x69\x6f\156\x2f\x6a\163\x6f\156");
            $vV->headers->set("\101\x63\143\x65\x73\x73\55\103\157\x6e\x74\162\157\x6c\55\x41\x6c\x6c\157\x77\x2d\117\162\x69\147\x69\x6e", "\x2a");
            $vV->setStatusCode(Response::HTTP_OK);
            $vV->headers->set("\x41\143\x63\x65\x73\163\55\x43\157\x6e\x74\x72\157\154\x2d\101\154\154\157\167\55\x4d\x65\x74\x68\x6f\144\163", "\107\105\x54\54\x20\x50\x4f\x53\124\x2c\40\117\120\124\111\x4f\116\123");
            $vV->headers->set("\x41\x63\143\x65\x73\x73\x2d\x43\157\x6e\164\162\x6f\154\55\101\154\154\157\167\55\x48\x65\x61\x64\145\x72\x73", "\103\x6f\156\x74\145\156\164\x2d\x54\171\160\x65\54\x20\101\x75\x74\x68\x6f\x72\151\172\141\164\151\x6f\x6e");
            return $vV;
            m6:
        } catch (\Exception $EW) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x45\x72\162\x6f\162\x20\157\x63\143\x75\x72\x72\145\x64\40\x69\x6e\40\x74\157\153\x65\x6e\40\145\156\144\x70\x6f\x69\x6e\x74", ["\x65\x72\162\157\x72\137\x6d\145\x73\x73\141\x67\145" => $EW->getMessage(), "\163\x74\141\143\x6b\x5f\164\162\x61\143\x65" => $EW->getTraceAsString()], __FUNCTION__, "\x65\162\162\157\x72");
            $Vl = ["\x65\x72\162\x6f\x72" => "\x73\x65\162\x76\145\x72\x5f\145\x72\162\x6f\162", "\x65\x72\x72\157\162\x5f\144\x65\x73\143\x72\151\160\x74\x69\x6f\156" => "\101\156\40\x65\162\x72\157\162\x20\157\x63\143\165\162\162\x65\144\40\x77\x68\x69\154\145\40\160\x72\157\x63\x65\163\163\x69\x6e\x67\x20\x74\150\x65\x20\x72\x65\x71\165\145\163\164\72\40" . $EW->getMessage()];
            MoLogger::addLog(MiniorangeOAuthServerConstants::SSO_ACCESS_TOKEN, "\x4f\101\x75\164\x68\x20\x53\145\162\x76\x65\x72\40\x45\162\162\x6f\x72", $Vl, __FUNCTION__, "\145\x72\162\157\x72");
            $vV = new Response(json_encode($Vl));
            $vV->headers->set("\103\x6f\156\x74\x65\156\x74\x2d\124\x79\x70\145", "\141\x70\160\x6c\x69\x63\141\164\151\157\x6e\57\152\163\157\x6e");
            $vV->setStatusCode(Response::HTTP_INTERNAL_SERVER_ERROR);
            return $vV;
        }
    }
    public function oauth_server_sso_user_info()
    {
        $yg = \Drupal::request();
        $av = $yg->headers->get("\x41\165\164\x68\157\162\x69\172\141\x74\x69\x6f\x6e");
        $B6 = !is_null($av) && str_starts_with($av, "\x42\x65\141\162\145\x72\40") ? substr($av, 7) : $yg->get("\x61\143\x63\145\163\x73\137\164\x6f\153\x65\156");
        $gG = json_encode(array("\x73\164\x61\164\165\163\x43\x6f\144\145" => "\151\x6e\x76\x61\154\x69\x64\137\x74\157\153\145\156", "\163\164\x61\x74\165\163\x4d\x65\x73\x73\141\147\x65" => "\101\143\143\145\163\163\x20\x74\x6f\153\145\x6e\40\x69\163\x20\145\170\x70\151\162\145\144\x20\x6f\162\40\151\x6e\166\141\x6c\151\x64"));
        if (!empty($B6)) {
            goto Rf;
        }
        MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x41\x63\x63\145\x73\163\x20\164\x6f\x6b\145\x6e\40\156\x6f\x74\x20\x72\x65\x63\145\151\166\145\144", $gG, __FUNCTION__, "\145\162\x72\157\162");
        $vV = new Response($gG);
        $vV->headers->set("\103\x6f\156\164\x65\156\x74\55\124\171\160\145", "\x61\160\x70\x6c\151\143\x61\x74\x69\x6f\156\x2f\152\x73\x6f\x6e");
        $vV->setStatusCode(Response::HTTP_UNAUTHORIZED);
        return $vV;
        Rf:
        try {
            $user = ssoTokenTable::getUserIdFromAccessToken($B6);
            if (isset($user["\143\154\x69\x65\x6e\x74\137\x69\144"])) {
                goto Jb;
            }
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\111\x6e\x76\141\154\x69\x64\x20\x61\143\143\145\x73\x73\40\x74\157\x6b\145\156\40\x72\145\143\145\151\166\145\x64", $gG, __FUNCTION__, "\145\162\x72\157\162");
            $vV = new Response($gG);
            $vV->headers->set("\103\157\156\164\x65\156\x74\x2d\124\171\x70\145", "\x61\x70\160\x6c\151\x63\141\x74\151\x6f\x6e\57\x6a\x73\x6f\156");
            $vV->setStatusCode(Response::HTTP_UNAUTHORIZED);
            return $vV;
            Jb:
            $OY = $user["\x63\x6c\x69\145\x6e\x74\x5f\151\144"];
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x43\154\151\145\x6e\x74\40\x49\104\40\x66\x65\x74\143\150\x65\x64\40\146\x72\157\x6d\40\x74\x6f\x6b\x65\156", $OY, __FUNCTION__, "\156\x6f\x74\151\143\x65");
            $Zx = ssoTokenTable::getClientNameFromClientId($OY);
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\106\145\164\143\x68\x65\x64\40\143\154\x69\x65\x6e\164\40\x6e\x61\x6d\x65", $Zx, __FUNCTION__, "\x6e\157\x74\151\x63\x65");
            $LG = new MiniorangeOAuthClient($Zx);
            $fK = $LG->getMoTokenExpiryTime();
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\101\x63\x63\145\163\x73\40\164\157\x6b\145\x6e\x20\145\170\x70\151\x72\x79\x20\x74\151\155\x65\x20\x66\x65\164\143\150\145\x64", $fK, __FUNCTION__, "\x6e\x6f\164\x69\143\x65");
            if (!empty($fK)) {
                goto x1;
            }
            $fK = 3600;
            x1:
            $Nh = $user["\x61\x63\143\145\x73\163\x5f\164\157\153\x65\x6e\137\162\145\x71\x75\x65\x73\x74\137\164\151\x6d\145"] ?? 0;
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\101\x63\x63\145\163\163\x20\164\157\153\145\x6e\x20\x69\x73\163\165\145\x20\164\151\x6d\145\40\146\145\x74\143\150\x65\144", $Nh, __FUNCTION__, "\156\157\164\151\x63\145");
            handler::ValidateAccessToken($B6, $Nh, $fK);
            $Ol = $user["\x75\163\145\x72\x5f\x69\x64\x5f\166\141\154"];
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\106\x65\164\143\x68\x65\144\x20\x75\163\x65\x72\x20\x49\x44\x20\x66\162\x6f\x6d\40\164\157\153\145\x6e", $Ol, __FUNCTION__, "\156\157\x74\x69\143\x65");
            $OL = User::load($Ol);
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\125\x73\x65\x72\x20\x6f\x62\x6a\145\143\x74\x20\154\157\x61\x64\145\144", $OL, __FUNCTION__, "\x6e\157\x74\x69\x63\145");
            $Pd = array("\x73\x75\x62" => $OL->uuid(), "\165\x69\x64" => $OL->id(), "\156\141\x6d\145" => $OL->getDisplayName(), "\145\155\141\151\x6c" => $OL->getEmail());
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\111\x6e\151\164\x69\141\x6c\40\x75\x73\145\x72\x20\144\x61\164\141", $Pd, __FUNCTION__, "\x6e\157\x74\x69\143\x65");
            $Es = $LG->sqlQueryWithWhereClause("\x75\x73\145\162\x5f\x61\164\164\x72\151\142\165\164\x65\x73", "\143\154\x69\145\x6e\164\x5f\x69\x64", $OY)[0]->user_attributes;
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x46\145\x74\x63\150\x65\x64\x20\x75\163\x65\x72\40\141\x74\x74\162\x69\x62\165\x74\145\x73\40\x66\162\157\155\x20\143\x6c\151\x65\x6e\x74", $Es, __FUNCTION__, "\156\157\164\151\143\x65");
            if (!isset($Es)) {
                goto Ie;
            }
            $Es = unserialize($Es);
            foreach ($Es as $GC => $Xn) {
                if ($Xn["\x6d\141\143\x68\151\156\145\x5f\x6e\x61\155\x65"] == "\162\x6f\154\145\x73") {
                    goto bx;
                }
                if (!isset($OL->toArray()[$Xn["\x6d\141\143\150\151\156\145\x5f\x6e\141\155\145"]][0]["\166\141\x6c\x75\145"])) {
                    goto mc;
                }
                $Pd[$Xn["\x61\164\164\x72\151\142\165\x74\145\x5f\156\141\155\145"]] = $OL->toArray()[$Xn["\x6d\x61\x63\x68\x69\156\145\137\156\141\x6d\x65"]][0]["\166\x61\154\x75\145"];
                mc:
                goto Y5;
                bx:
                $Pd[$Xn["\x61\x74\164\162\x69\142\x75\x74\x65\137\156\x61\x6d\x65"]] = $OL->getRoles();
                Y5:
                Ai:
            }
            IK:
            Ie:
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x4d\141\160\x70\145\144\x20\165\x73\x65\162\40\141\164\164\x72\151\x62\165\x74\x65\x73", $Pd, __FUNCTION__, "\x6e\x6f\164\x69\x63\x65");
            unset($Pd["\x70\x61\163\163"]);
            unset($Pd["\x69\156\x69\164"]);
            $gD = (object) $Pd;
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x55\163\145\162\x20\151\x6e\146\157\40\142\145\x69\156\147\40\163\145\156\x74\x20\x74\x6f\40\x63\x6c\151\145\156\x74", $Pd, __FUNCTION__, "\156\157\x74\x69\143\x65");
            \Drupal::logger("\157\x61\x75\x74\150\137\x73\x65\162\x76\x65\162\x5f\163\x73\x6f")->info("\74\x70\x72\x65\76\x3c\143\x6f\144\145\x3e\x75\x73\x65\162\151\156\146\x6f\x20\x73\145\156\164\x20" . print_r($Pd, TRUE) . "\74\57\143\x6f\x64\x65\76\x3c\57\160\162\x65\x3e");
            $vV = new Response(json_encode($gD));
            $vV->headers->set("\x43\157\x6e\x74\145\156\164\x2d\124\x79\x70\145", "\141\160\160\x6c\151\x63\x61\x74\x69\157\156\x2f\x6a\x73\157\156");
            $vV->headers->set("\101\x63\x63\x65\x73\x73\55\103\x6f\x6e\164\x72\157\154\x2d\101\x6c\154\x6f\167\55\x4f\x72\x69\x67\151\x6e", "\52");
            $vV->setStatusCode(Response::HTTP_OK);
            $vV->headers->set("\x41\143\x63\x65\x73\x73\x2d\x43\157\x6e\164\162\x6f\x6c\55\101\154\154\x6f\x77\55\x4d\x65\x74\150\x6f\144\x73", "\107\x45\x54\54\x20\x50\117\123\x54\x2c\40\x4f\120\x54\x49\x4f\x4e\x53");
            $vV->headers->set("\x41\143\x63\x65\163\x73\x2d\103\157\x6e\x74\162\157\x6c\55\101\x6c\154\x6f\x77\x2d\110\145\141\x64\145\x72\x73", "\x43\157\156\164\x65\x6e\x74\55\x54\171\x70\x65\x2c\x20\x41\165\164\150\157\162\151\x7a\x61\164\151\x6f\156");
            return $vV;
        } catch (\Exception $EW) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\105\x72\x72\157\x72\40\x6f\143\x63\x75\162\x72\145\x64\40\167\150\151\154\145\x20\x66\x65\164\143\150\151\156\x67\x20\x75\163\x65\x72\40\151\156\x66\x6f", ["\145\162\162\157\162\x5f\155\145\163\x73\141\x67\x65" => $EW->getMessage(), "\x73\x74\141\143\153\137\164\162\141\143\x65" => $EW->getTraceAsString()], __FUNCTION__, "\x65\x72\162\157\162");
            $zv = ["\x65\x72\162\x6f\x72" => "\163\145\x72\x76\145\x72\137\x65\x72\x72\157\162", "\145\x72\x72\157\x72\137\144\x65\163\143\x72\151\x70\x74\151\x6f\x6e" => "\x41\x6e\40\x65\x72\x72\157\x72\40\157\143\x63\x75\x72\x72\145\144\x20\167\150\x69\154\145\x20\160\x72\157\143\x65\x73\163\151\156\147\40\171\157\x75\x72\40\x72\x65\x71\165\x65\x73\x74\x3a\40" . $EW->getMessage()];
            MoLogger::addLog(MiniorangeOAuthServerConstants::USER_INFO, "\x4f\x41\x75\164\x68\x20\x73\145\162\166\145\162\40\145\162\162\x6f\162\x3a\x20" . $EW->getMessage(), $zv, __FUNCTION__, "\145\162\162\157\x72");
            $vV = new Response(json_encode($zv));
            $vV->headers->set("\103\x6f\156\x74\x65\x6e\164\x2d\124\x79\160\x65", "\141\160\x70\154\151\143\x61\164\x69\157\x6e\x2f\x6a\x73\157\x6e");
            $vV->setStatusCode(Response::HTTP_INTERNAL_SERVER_ERROR);
            return $vV;
        }
    }
    public function oauth_server_sso_well_known_openid_configuration()
    {
        try {
            global $base_url;
            MoLogger::addLog(MiniorangeOAuthServerConstants::OIDC_CONFIGURATION, "\106\145\164\143\x68\151\x6e\147\x20\167\x65\154\154\x2d\153\156\x6f\167\156\40\117\x70\x65\156\111\104\x20\103\x6f\156\156\x65\143\164\40\x63\x6f\156\146\151\x67\x75\162\141\164\151\x6f\x6e", '', __FUNCTION__, "\156\157\164\x69\x63\x65");
            $Ay = ["\x63\x6f\x64\x65", "\164\x6f\x6b\145\x6e", "\151\144\137\164\x6f\x6b\x65\x6e"];
            $oT = ["\x41\x75\x74\x68\x6f\x72\x69\x7a\x61\164\x69\x6f\x6e\40\103\x6f\144\x65\x20\107\162\x61\156\164", "\x50\x61\163\163\x77\157\162\144\40\107\162\x61\x6e\x74", "\x49\155\x70\x6c\x69\x63\x69\x74\x20\x47\x72\x61\x6e\x74", "\103\x6c\x69\x65\156\x74\x20\103\x72\x65\144\x65\156\x74\x69\x61\154\163\40\x47\162\141\156\164", "\x52\145\146\162\x65\163\x68\x20\124\157\x6b\x65\x6e\x20\107\162\141\x6e\164"];
            $V0 = ["\122\x53\62\65\66", "\x48\123\62\65\66"];
            $MI = ["\x6f\160\145\156\x69\x64", "\145\155\141\151\154", "\x70\x72\x6f\x66\151\154\145", "\x61\x64\144\162\x65\x73\163", "\x70\x68\x6f\156\x65", "\x6f\146\146\x6c\151\x6e\145\137\x61\143\x63\145\163\x73", "\147\162\157\x75\160\163"];
            $uL = ["\x69\x73\x73", "\x76\145\162", "\163\x75\142", "\141\165\144", "\x69\141\x74", "\145\170\x70", "\x6a\x74\151", "\x61\x75\x74\x68\x5f\x74\x69\155\x65", "\x61\x6d\162", "\151\144\x70", "\x6e\x6f\156\143\x65", "\156\x61\155\x65", "\156\151\143\153\x6e\x61\155\x65", "\160\x72\145\x66\145\x72\x72\145\144\x5f\165\x73\145\162\156\141\x6d\x65", "\x67\151\166\145\156\137\x6e\x61\x6d\145", "\x6d\151\144\144\x6c\x65\x5f\156\x61\155\145", "\146\141\155\151\154\171\137\156\x61\155\x65", "\145\155\141\x69\154", "\145\x6d\x61\x69\154\x5f\x76\145\162\151\146\151\145\144", "\x70\162\x6f\x66\x69\x6c\145", "\172\157\156\x65\151\156\146\157", "\154\x6f\143\141\154\145", "\141\144\144\162\145\163\x73", "\x70\150\157\156\145\137\x6e\165\x6d\x62\x65\x72", "\160\x69\x63\164\x75\162\145", "\167\x65\x62\163\x69\164\x65", "\x67\x65\156\144\145\162", "\142\x69\162\164\x68\144\141\164\145", "\165\160\x64\141\x74\x65\x64\137\141\164", "\141\164\137\150\x61\163\150", "\x63\x5f\x68\141\x73\x68"];
            $Cx = [];
            $Cx["\x69\163\x73\165\x65\x72"] = "{$base_url}\57\x6d\x6f";
            $Cx["\141\x75\164\x68\x6f\162\151\172\x61\x74\x69\157\x6e\x5f\145\156\x64\x70\157\x69\156\x74"] = "{$base_url}\x2f\155\x6f\57\157\x61\x75\164\150\62\57\141\x75\164\x68\x6f\162\x69\172\x65";
            $Cx["\x74\x6f\153\145\156\137\145\x6e\x64\160\157\x69\x6e\x74"] = "{$base_url}\x2f\155\157\57\x6f\141\x75\x74\x68\x32\x2f\x74\x6f\x6b\145\156";
            $Cx["\165\x73\145\x72\151\x6e\146\157\x5f\x65\156\x64\x70\157\151\x6e\x74"] = "{$base_url}\57\155\157\x2f\157\x61\165\x74\150\x32\57\165\163\145\162\151\x6e\x66\157";
            $Cx["\152\x77\x6b\x73\137\165\x72\x69"] = "{$base_url}\x2f\x6d\157\x2f\x6b\145\x79\163";
            $Cx["\162\x65\x73\160\157\156\x73\145\137\x74\x79\x70\145\x73\137\x73\165\x70\x70\x6f\x72\164\x65\x64"] = $Ay;
            $Cx["\x67\x72\141\156\x74\x5f\164\171\160\x65\x73\137\x73\x75\x70\160\x6f\162\x74\x65\x64"] = $oT;
            $Cx["\x69\x64\x5f\x74\x6f\x6b\145\156\137\x73\x69\x67\156\x69\x6e\147\x5f\x61\x6c\147\x5f\x76\141\x6c\165\145\163\137\x73\165\x70\x70\157\x72\164\145\x64"] = $V0;
            $Cx["\x73\143\x6f\160\145\163\137\x73\165\x70\x70\x6f\x72\x74\145\144"] = $MI;
            $Cx["\x63\154\x61\x69\155\163\x5f\163\x75\160\x70\157\162\164\x65\144"] = $uL;
            MoLogger::addLog(MiniorangeOAuthServerConstants::OIDC_CONFIGURATION, "\122\145\x73\160\157\x6e\x73\x65\x20\x64\141\x74\x61\x3a", json_encode($Cx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), __FUNCTION__, "\x6e\157\164\x69\x63\145");
            $vV = new Response(json_encode($Cx, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $vV->headers->set("\x43\x6f\156\x74\x65\156\164\55\x54\x79\160\x65", "\x61\x70\160\154\x69\143\141\164\151\x6f\x6e\x2f\x6a\163\157\156");
            $vV->setStatusCode(Response::HTTP_OK);
            return $vV;
        } catch (\Exception $EW) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::OIDC_CONFIGURATION, "\x45\x72\162\157\x72\x20\x66\145\164\143\x68\151\156\147\x20\x4f\x70\x65\156\x49\x44\x20\x63\157\156\x66\x69\147\165\x72\x61\164\151\157\156", ["\145\162\x72\x6f\x72\x5f\155\x65\163\163\141\x67\x65" => $EW->getMessage(), "\x73\x74\141\x63\x6b\137\164\x72\141\143\145" => $EW->getTraceAsString()], __FUNCTION__, "\x65\x72\x72\x6f\x72");
            $zv = ["\145\162\162\157\162" => "\x73\x65\x72\166\145\162\137\x65\162\162\157\x72", "\145\162\x72\157\162\137\x64\x65\x73\x63\x72\151\160\x74\x69\157\x6e" => "\101\156\40\145\162\x72\157\162\x20\x6f\x63\x63\165\x72\162\x65\x64\40\x77\x68\151\154\x65\x20\x66\145\x74\143\x68\x69\x6e\147\x20\164\x68\x65\40\x4f\x70\x65\156\111\x44\40\x43\x6f\x6e\156\145\143\x74\x20\x63\x6f\156\x66\151\x67\165\162\141\x74\151\157\x6e\72\x20" . $EW->getMessage()];
            MoLogger::addLog(MiniorangeOAuthServerConstants::OIDC_CONFIGURATION, "\105\x72\x72\157\162\40\146\x65\164\143\x68\151\x6e\147\x20\x4f\x70\145\x6e\x49\104\x20\143\x6f\x6e\146\x69\147\x75\162\141\x74\151\157\156\72\x20" . $EW->getMessage(), $zv, __FUNCTION__, "\x65\x72\x72\157\162");
            $vV = new Response(json_encode($zv));
            $vV->headers->set("\x43\157\156\x74\x65\x6e\x74\55\x54\171\160\x65", "\x61\x70\x70\x6c\x69\x63\141\x74\x69\x6f\156\x2f\x6a\x73\x6f\x6e");
            $vV->setStatusCode(Response::HTTP_INTERNAL_SERVER_ERROR);
            return $vV;
        }
    }
    public static function remove_license()
    {
        try {
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\x41\x74\x74\x65\x6d\160\164\x69\x6e\x67\40\164\157\40\x72\145\x6d\x6f\x76\x65\40\154\x69\x63\145\156\x73\145", '', __FUNCTION__, "\156\157\x74\x69\143\x65");
            $post = \Drupal::request()->request->getIterator()->getArrayCopy();
            if (isset($post["\x76\x61\x6c\x75\145\x5f\x63\150\x65\x63\x6b"]) && $post["\166\141\x6c\x75\145\x5f\x63\150\145\143\x6b"] == "\x54\162\165\x65") {
                goto ay;
            }
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\114\x69\x63\x65\x6e\163\x65\x20\x63\x68\145\143\x6b\40\146\141\x69\154\x65\144\40\157\162\x20\x76\x61\154\x75\x65\x5f\x63\x68\145\x63\x6b\40\x6e\157\164\x20\x73\145\x74\x20\x74\x6f\x20\124\x72\165\x65", '', __FUNCTION__, "\x65\x72\x72\x6f\x72");
            \Drupal::messenger()->addMessage(t("\x4c\151\143\145\x6e\x73\x65\x20\143\x68\145\x63\x6b\x20\146\x61\x69\x6c\145\x64\x2e\40\x50\154\x65\141\x73\x65\40\145\x6e\163\165\x72\145\40\164\x68\145\x20\x63\x6f\x72\x72\145\x63\x74\40\x64\141\164\141\40\151\163\x20\x70\162\x6f\166\151\x64\145\x64\x2e"), "\x65\162\x72\x6f\x72");
            goto b1;
            ay:
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\114\151\x63\145\156\x73\145\x20\x63\150\145\x63\153\40\x70\x61\x73\x73\145\x64", '', __FUNCTION__, "\x6e\x6f\x74\x69\x63\x65");
            if (\Drupal::config("\x6f\x61\165\164\x68\137\x73\x65\x72\x76\x65\162\137\163\x73\x6f\56\x73\x65\x74\x74\151\156\x67\163")->get("\x6f\141\165\164\x68\x5f\x73\x65\x72\166\x65\x72\137\163\x73\157\137\x6c\x69\143\x65\156\x73\x65\137\x6b\145\171") != NULL) {
                goto BC;
            }
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\x4c\x69\143\x65\156\163\x65\x20\x6b\x65\x79\40\x69\x73\40\x6e\x6f\164\x20\163\x65\164\40\151\156\x20\143\x6f\156\146\151\x67\x75\162\x61\x74\x69\x6f\x6e", '', __FUNCTION__, "\145\162\x72\157\x72");
            \Drupal::messenger()->addMessage(t("\x4c\151\x63\145\156\163\145\x20\x6b\x65\171\40\x69\163\x20\155\151\163\163\151\156\147\x2e\x20\x43\141\x6e\x6e\157\x74\40\160\x72\157\x63\x65\x65\144\x20\x77\151\x74\x68\x20\162\x65\155\157\x76\x61\x6c\x2e"), "\x65\x72\162\157\162");
            goto w1;
            BC:
            $Dk = \Drupal::config("\x6f\x61\165\164\x68\137\163\145\162\166\145\x72\137\163\x73\157\56\163\145\x74\164\151\156\x67\163")->get("\157\141\x75\164\x68\x5f\163\x65\162\x76\x65\162\x5f\163\163\157\x5f\143\165\163\164\157\155\145\162\x5f\141\x64\155\x69\156\137\x65\155\x61\151\154");
            $Gs = \Drupal::config("\x6f\141\165\x74\x68\137\163\145\x72\x76\x65\162\137\163\x73\157\x2e\163\145\x74\164\x69\x6e\147\163")->get("\157\141\165\164\150\x5f\163\x65\x72\x76\145\162\137\163\x73\x6f\x5f\x63\x75\x73\x74\x6f\155\145\162\x5f\x61\x64\155\x69\x6e\x5f\160\150\x6f\156\145");
            $cY = new MiniorangeOAuthServerCustomer($Dk, $Gs, NULL, NULL);
            $vV = json_decode($cY->update_status());
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\122\145\x73\x70\157\156\163\x65\x20\x66\162\157\x6d\x20\x73\145\x72\x76\145\162\x3a", json_encode($vV), __FUNCTION__, "\x6e\157\164\x69\143\145");
            if ($vV->status == "\123\125\x43\x43\105\x53\123") {
                goto lk;
            }
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\x46\141\151\x6c\x65\144\x20\x74\x6f\x20\x72\x65\x6d\157\x76\145\x20\x6c\151\x63\x65\x6e\163\x65\56\40\123\145\x72\x76\145\162\x20\x72\x65\x73\x70\x6f\156\163\145\40\x77\141\163\x20\156\157\164\x20\x53\125\x43\103\x45\123\123\x2e", json_encode($vV), __FUNCTION__, "\145\x72\x72\x6f\162");
            \Drupal::messenger()->addMessage(t("\106\141\x69\154\145\144\40\164\157\40\162\145\x6d\157\166\145\40\x74\x68\145\x20\x6c\151\x63\145\156\x73\145\56\x20\x50\x6c\x65\141\x73\x65\x20\164\162\x79\x20\x61\x67\141\x69\156\40\x6c\141\164\x65\x72\x2e"), "\x65\x72\162\157\x72");
            goto Sk;
            lk:
            $wF = \Drupal::configFactory()->getEditable("\157\x61\x75\x74\150\x5f\163\145\x72\166\145\162\x5f\x73\163\x6f\x2e\163\x65\x74\164\x69\156\147\x73");
            $wF->clear("\x6f\141\x75\x74\150\137\x73\145\162\166\145\x72\x5f\163\x73\x6f\x5f\143\x75\x73\x74\157\155\x65\x72\x5f\141\x64\155\x69\156\137\x65\x6d\141\x69\x6c");
            $wF->clear("\x6f\141\x75\x74\150\x5f\163\x65\162\166\145\x72\137\163\163\157\137\143\165\163\x74\157\155\145\x72\137\x61\x64\x6d\151\x6e\137\160\150\x6f\156\145");
            $wF->clear("\157\141\165\164\x68\x5f\163\x65\x72\x76\x65\x72\x5f\x73\163\157\137\x63\165\163\x74\x6f\155\145\x72\137\x69\144");
            $wF->clear("\x6f\141\165\x74\x68\x5f\163\x65\162\x76\x65\162\x5f\163\x73\157\137\143\165\x73\164\x6f\155\145\x72\x5f\x61\160\x69\x5f\153\145\x79");
            $wF->clear("\x6f\141\x75\x74\x68\x5f\x73\145\x72\x76\x65\x72\x5f\163\163\x6f\x5f\154\151\x63\145\156\163\x65\137\153\145\x79");
            $wF->set("\157\141\x75\164\x68\x5f\163\x65\162\x76\x65\x72\137\x73\x73\x6f\x5f\x73\164\x61\x74\x75\x73", "\103\125\123\x54\117\115\x45\122\x5f\x53\105\124\125\120")->save();
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\114\151\143\145\x6e\x73\145\40\x72\x65\x6d\x6f\166\145\x64\x20\x73\x75\x63\143\x65\163\x73\146\165\154\154\x79", '', __FUNCTION__, "\156\157\x74\151\143\145");
            \Drupal::messenger()->addMessage(t("\131\x6f\x75\162\40\141\x63\143\x6f\x75\156\164\x20\x68\141\163\40\x62\145\x65\x6e\40\162\145\x6d\x6f\x76\145\x64\40\163\165\143\143\145\163\163\x66\x75\x6c\154\171\41"), "\163\x74\141\164\165\x73");
            $post["\x76\141\x6c\165\x65\137\x63\x68\145\143\153"] = "\x46\x61\154\163\x65";
            Sk:
            w1:
            b1:
            global $base_url;
            $qe = $base_url . "\57\x61\144\x6d\x69\x6e\x2f\x63\157\x6e\x66\x69\x67\x2f\160\x65\x6f\160\154\145\x2f\x6f\x61\165\x74\150\x5f\163\145\x72\166\145\162\x5f\163\163\x6f\57\x63\x75\163\x74\157\155\x65\x72\137\163\x65\x74\165\160";
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\x52\x65\x64\151\x72\145\x63\164\x69\x6e\147\x20\164\x6f\x20\x73\x65\x74\x75\x70\x20\160\x61\147\x65", $qe, __FUNCTION__, "\x6e\x6f\x74\151\143\145");
            $vV = new RedirectResponse($qe);
            $vV->send();
            return new Response();
        } catch (\Exception $EW) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\105\162\162\157\162\40\157\143\x63\165\162\162\x65\144\40\167\x68\x69\154\145\40\162\145\x6d\157\166\151\x6e\x67\40\x6c\151\143\145\156\163\x65", ["\145\x72\x72\x6f\162\137\155\145\x73\x73\141\147\145" => $EW->getMessage(), "\163\164\141\x63\153\137\x74\x72\141\x63\x65" => $EW->getTraceAsString()], __FUNCTION__, "\x65\x72\x72\x6f\x72");
            \Drupal::messenger()->addMessage(t("\101\156\x20\x65\x72\x72\x6f\162\x20\157\x63\x63\x75\162\162\x65\144\x20\167\x68\x69\x6c\145\x20\141\x74\x74\145\x6d\160\x74\151\156\147\x20\x74\x6f\40\x72\x65\x6d\x6f\x76\145\x20\164\x68\145\40\x6c\151\143\x65\156\x73\145\56\x20\120\154\145\141\x73\x65\x20\x74\x72\x79\x20\141\147\141\x69\x6e\40\x6c\x61\164\145\162\x2e"), "\145\162\162\x6f\162");
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\x45\x72\x72\x6f\x72\x20\144\165\162\151\x6e\x67\40\154\x69\x63\145\x6e\163\x65\40\162\x65\x6d\x6f\166\x61\154\72\x20" . $EW->getMessage(), $zv, __FUNCTION__, "\145\x72\162\x6f\x72");
            global $base_url;
            $qe = $base_url . "\x2f\x61\x64\x6d\x69\x6e\57\143\157\156\146\x69\147\x2f\x70\145\157\x70\x6c\145\57\x6f\141\165\164\150\x5f\163\145\x72\166\145\x72\137\x73\x73\157\57\x63\x75\x73\x74\157\x6d\x65\162\x5f\163\x65\164\x75\x70";
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_REMOVAL, "\122\x65\x64\x69\x72\145\143\164\151\156\147\40\x74\x6f\x20\163\x65\x74\x75\160\x20\x70\x61\147\145\40\x64\165\145\x20\x74\157\40\145\162\x72\157\x72", $qe, __FUNCTION__, "\x6e\157\x74\151\143\145");
            $vV = new RedirectResponse($qe);
            $vV->send();
            return new Response();
        }
    }
    public function moOAuthLicenseFetch()
    {
        try {
            global $base_url;
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\106\145\x74\x63\x68\x69\x6e\x67\40\154\x69\x63\145\156\163\145\x20\x69\156\146\157\x72\155\141\x74\x69\x6f\156", '', __FUNCTION__, "\156\x6f\x74\x69\x63\x65");
            $qC = new MiniorangeOAuthServerScheduler();
            $qC->checkLicenseExpiry();
            $EV = \Drupal::config("\157\x61\x75\164\150\137\163\145\x72\x76\145\x72\x5f\x73\163\x6f\x2e\x73\x65\x74\164\151\156\147\x73")->get("\x6d\151\x6e\x69\117\162\141\156\147\x65\137\x6f\141\x75\164\150\137\x73\x65\162\166\x65\162\137\154\137\145\170\160");
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\114\x69\143\x65\x6e\x73\x65\40\145\x78\160\151\x72\171\x3a", $EV, __FUNCTION__, "\156\x6f\x74\x69\143\145");
            if (!is_null($EV) && $EV > time()) {
                goto G1;
            }
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\114\x69\x63\x65\156\163\145\x20\145\170\160\x69\x72\145\144\x20\x6f\162\40\x6e\157\164\x20\163\145\164\40\x70\162\157\x70\x65\162\154\171", '', __FUNCTION__, "\x65\x72\162\157\x72");
            \Drupal::messenger()->addMessage(t("\124\x68\x65\x20\x6c\x69\x63\x65\156\x73\145\x20\150\x61\163\x20\145\x78\x70\x69\162\x65\x64\x20\x6f\x72\40\151\x73\x20\151\x6e\166\x61\x6c\x69\x64\56\x20\x50\x6c\x65\141\163\145\x20\162\145\x6e\x65\167\40\x74\x68\x65\40\x6c\151\x63\x65\156\163\145\56"), "\x65\162\162\157\162");
            return new Response();
            goto PM;
            G1:
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\114\x69\143\x65\156\163\145\x20\151\163\x20\166\x61\x6c\x69\x64\54\x20\x62\145\x66\x6f\162\x65\x20\165\160\144\141\x74\151\x6e\x67\40\x75\163\145\x72\40\x63\x6f\x75\156\164", \Drupal::config("\157\x61\x75\x74\150\137\x73\x65\162\x76\x65\162\137\163\x73\157\56\x73\145\164\x74\151\156\147\163")->get("\155\x69\x6e\x69\117\x72\x61\156\x67\x65\137\157\x61\165\164\x68\x5f\163\145\162\166\x65\x72\137\165\x73\145\162\137\143\157\165\156\164"), __FUNCTION__);
            $qC->checkUserCountUpdate(\Drupal::config("\x6f\141\x75\x74\x68\137\163\x65\162\x76\x65\x72\137\x73\x73\157\56\163\145\x74\164\151\x6e\147\163")->get("\x6d\151\156\151\x4f\162\x61\156\147\x65\137\x6f\x61\165\164\150\137\163\x65\x72\x76\x65\162\x5f\165\x73\145\162\137\x63\157\165\156\164"));
            PM:
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\x4c\x69\143\145\156\x73\x65\x20\x66\x65\x74\x63\150\145\x64\40\163\x75\143\143\145\x73\163\x66\165\154\x6c\x79", '', __FUNCTION__, "\156\157\164\x69\x63\145");
            \Drupal::messenger()->addStatus($this->t("\114\x69\x63\x65\x6e\163\145\x20\x66\145\164\x63\x68\145\144\40\x73\x75\x63\x63\x65\x73\163\x66\165\154\x6c\171"));
            $qe = $base_url . "\57\x61\144\x6d\151\156\x2f\143\x6f\156\146\x69\x67\x2f\160\x65\157\160\x6c\x65\x2f\157\141\165\164\x68\137\x73\145\x72\166\145\162\137\163\x73\157\57\x63\165\163\x74\157\155\x65\x72\x5f\163\x65\x74\x75\x70";
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\x52\145\x64\x69\162\x65\143\x74\x69\x6e\147\x20\164\x6f\40\163\145\x74\x75\160\x20\x70\141\x67\x65", $qe, __FUNCTION__, "\x6e\157\164\151\143\x65");
            $vV = new RedirectResponse($qe);
            $vV->send();
            return new Response();
        } catch (\Exception $EW) {
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\105\x72\162\157\x72\40\157\x63\143\165\162\162\x65\144\x20\x77\150\x69\x6c\x65\x20\x66\x65\x74\x63\150\151\x6e\147\x20\154\151\143\x65\156\x73\145", ["\145\162\162\157\162\x5f\x6d\145\163\163\x61\147\x65" => $EW->getMessage(), "\x73\164\141\x63\x6b\x5f\164\162\x61\143\x65" => $EW->getTraceAsString()], __FUNCTION__, "\145\x72\162\157\162");
            \Drupal::messenger()->addMessage(t("\101\156\x20\x65\x72\162\157\162\40\x6f\143\143\165\x72\x72\145\x64\40\x77\x68\151\x6c\145\40\146\145\x74\143\x68\x69\x6e\x67\x20\x74\x68\145\40\x6c\151\x63\x65\x6e\x73\145\x2e\x20\120\x6c\x65\x61\x73\145\x20\x74\x72\x79\x20\141\147\141\x69\x6e\x20\154\x61\164\145\x72\x2e"), "\145\162\162\157\x72");
            \Drupal::logger("\157\x61\x75\x74\x68\137\163\145\162\x76\145\x72\137\163\163\157")->error("\x45\162\x72\x6f\162\40\144\x75\x72\x69\156\147\40\x6c\151\143\145\x6e\x73\x65\x20\x66\x65\164\x63\150\x3a\x20" . $EW->getMessage());
            global $base_url;
            $qe = $base_url . "\x2f\x61\x64\x6d\151\x6e\57\x63\157\x6e\146\151\147\57\x70\x65\157\x70\154\145\x2f\157\141\x75\164\150\137\163\145\162\166\x65\162\137\163\x73\x6f\x2f\x63\x75\163\164\x6f\x6d\x65\162\x5f\x73\x65\x74\165\160";
            MoLogger::addLog(MiniorangeOAuthServerConstants::LICENSE_FETCH, "\122\x65\144\x69\x72\x65\143\164\151\156\x67\40\164\x6f\x20\163\145\164\x75\x70\40\x70\141\147\x65\x20\144\x75\145\40\x74\157\40\145\162\162\157\162", $qe, __FUNCTION__, "\156\157\x74\x69\143\x65");
            $vV = new RedirectResponse($qe);
            $vV->send();
            return new Response();
        }
    }
    public static function moJwksUri()
    {
        $oI = \Drupal::service("\x65\170\x74\145\156\x73\x69\x6f\156\x2e\x6c\x69\163\x74\x2e\155\x6f\x64\165\x6c\145")->getPath("\157\141\x75\164\150\137\x73\145\x72\166\x65\x72\x5f\x73\x73\157");
        MoLogger::addLog(MiniorangeOAuthServerConstants::JWKS_URI, "\x46\x65\164\143\x68\151\x6e\x67\40\155\157\144\x75\154\x65\40\x70\x61\164\x68", $oI, __FUNCTION__, "\x6e\x6f\x74\x69\x63\x65");
        $pd = openssl_pkey_get_public(file_get_contents($oI . "\x2f\151\x6e\x63\154\x75\x64\x65\x73\57\153\145\171\x73\x2f\155\151\x6e\151\x6f\x72\x6e\x61\x67\145\x5f\157\141\165\x74\150\x5f\163\x65\x72\166\x65\x72\137\160\x75\142\x5f\153\x65\x79\56\x70\x65\x6d"));
        MoLogger::addLog(MiniorangeOAuthServerConstants::JWKS_URI, "\120\x75\x62\x6c\151\x63\40\x6b\145\171\40\146\145\164\x63\150\145\x64", $pd, __FUNCTION__, "\x6e\x6f\x74\x69\143\145");
        $ql = openssl_pkey_get_details($pd);
        $dV = ["\x6b\x65\171\163" => [["\153\x74\x79" => "\x52\123\101", "\141\x6c\x67" => "\122\123\x32\x35\66", "\165\x73\x65" => "\163\151\x67", "\x6b\151\144" => "\x78\145\143\165\162\151\x66\x79\x61\156\153\x69\x74\162\151\163\x68\x61\x62\x68", "\x6e" => self::base64UrlEncode($ql["\162\x73\x61"]["\x6e"]), "\145" => self::base64UrlEncode($ql["\162\x73\x61"]["\x65"])]]];
        MoLogger::addLog(MiniorangeOAuthServerConstants::JWKS_URI, "\x4a\x57\113\x53\x20\147\x65\156\145\x72\x61\164\x65\144", $dV, __FUNCTION__, "\156\157\164\151\143\145");
        $vV = new Response(json_encode($dV));
        $vV->headers->set("\103\157\156\164\x65\x6e\164\55\124\171\160\x65", "\x61\160\160\154\x69\143\141\x74\151\157\156\x2f\152\x73\157\156");
        $vV->setStatusCode(Response::HTTP_OK);
        return $vV;
    }
    public static function base64UrlEncode($ph) : string
    {
        $M9 = base64_encode($ph);
        return str_replace(["\x2b", "\x2f", "\75"], ["\55", "\137", ''], $M9);
    }
}
