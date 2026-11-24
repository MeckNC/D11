<?php


namespace Drupal\miniorange_oauth_client\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Url;
use Drupal\miniorange_oauth_client\Entity\AttributeMapping;
use Drupal\miniorange_oauth_client\Entity\ClientConfig;
use Drupal\miniorange_oauth_client\Entity\RoleMapping;
use Drupal\miniorange_oauth_client\GrantTypes\HandleJWT;
use Drupal\miniorange_oauth_client\GrantTypes\ImplicitGrant;
use Drupal\miniorange_oauth_client\Helper\MOAttributeMapping;
use Drupal\miniorange_oauth_client\Helper\MOGroupMapping;
use Drupal\miniorange_oauth_client\Helper\MOProfileMapping;
use Drupal\miniorange_oauth_client\Helper\MORoleMapping;
use Drupal\miniorange_oauth_client\MiniorangeOAuthRoleRestriction;
use Drupal\miniorange_oauth_client\mOUserRegistration;
use Drupal\miniorange_oauth_client\Utilities;
use Drupal\user\Entity\User;
use GuzzleHttp\Client;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
class MOToken
{
    use MOTrait;
    private ?Request $request;
    private ?ModuleHandlerInterface $module_handler;
    private mixed $session;
    private ?ImmutableConfig $oauth_config;
    private ?RendererInterface $renderer;
    private ?EntityTypeManagerInterface $entity_type_manager;
    public function __construct(RequestStack $e1, ModuleHandlerInterface $WB, ConfigFactoryInterface $iI, RendererInterface $Oy, EntityTypeManagerInterface $pb)
    {
        $this->request = $e1->getCurrentRequest();
        $this->module_handler = $WB;
        $this->session = self::initializeSession();
        $this->oauth_config = $iI->get("\155\151\x6e\x69\x6f\x72\141\156\x67\145\x5f\157\x61\x75\x74\x68\137\x63\154\151\145\156\164\56\163\145\164\164\151\156\147\163");
        $this->renderer = $Oy;
        $this->entity_type_manager = $pb;
    }
    private function validateState($hV)
    {
        $MC = Utilities::decodeState($hV);
        $l0 = !empty($MC["\x74\145\x73\164\x73\x73\x6f"]) && $MC["\x74\x65\x73\164\163\x73\x6f"] === true;
        $zS = $MC["\x61\160\x70\156\x61\155\x65"] ?? $this->session->get("\x61\x70\x70\x6e\141\x6d\x65") ?? '';
        if (!empty($zS)) {
            goto fg;
        }
        \Drupal::logger("\155\x69\x6e\151\157\162\141\156\x67\145\137\x6f\x61\x75\x74\150\137\x63\154\x69\x65\156\164")->error("\111\x6e\166\141\x6c\x69\144\40\163\x74\x61\164\145\x20\x70\141\x72\141\x6d\145\164\x65\162");
        if ($l0) {
            goto oF;
        }
        Utilities::anonymousRedirect('', "\123\x74\x61\164\x65\x20\x77\141\x73\x20\x6d\x69\163\163\x69\156\147", "\123\x6f\x6d\145\x74\150\x69\x6e\147\40\167\x65\x6e\x74\40\x77\162\157\x6e\147\54\x20\120\154\145\141\163\145\x20\143\157\x6e\164\141\x63\164\x20\164\x68\145\x20\x73\x69\164\x65\40\141\x64\x6d\151\156\151\163\x74\162\141\x74\x6f\x72\56");
        goto EL;
        oF:
        Utilities::show_error_message_testconfig("\x49\156\x76\x61\x6c\x69\144\40\x73\164\x61\164\x65\x20\x70\x61\162\x61\155\x65\x74\145\x72");
        EL:
        fg:
        return [$l0, $this->getCurrentProviderConfig($zS)];
    }
    private function validateCode($YH, $l0, $pI, $hV)
    {
        if (!empty($YH)) {
            goto AX;
        }
        \Drupal::logger("\155\151\x6e\x69\x6f\x72\x61\x6e\147\145\137\x6f\141\165\x74\x68\137\x63\x6c\x69\x65\156\x74")->error("\x3c\x70\162\x65\x3e\74\x63\x6f\144\x65\x3e" . print_r($pI, true) . "\x3c\x70\x72\145\x3e\x3c\x63\157\144\145\x3e");
        if ($l0) {
            goto xA;
        }
        Utilities::anonymousRedirect('', '', "\123\x6f\155\x65\x74\x68\x69\x6e\x67\40\x77\x65\x6e\x74\x20\167\162\157\x6e\x67\x2c\40\x50\154\x65\x61\163\x65\x20\143\157\x6e\164\141\x63\164\40\164\150\x65\40\163\151\164\x65\40\x61\x64\155\151\x6e\x69\x73\164\162\x61\164\157\x72\x2e", $hV);
        goto Zg;
        xA:
        Utilities::show_error_message_testconfig("\74\x70\x72\x65\76\x3c\143\x6f\144\x65\76" . print_r($pI, true) . "\74\x70\162\x65\76\x3c\x63\157\x64\145\76");
        Zg:
        AX:
    }
    private function fetchResourceDataAndPerformSSO(ClientConfig $aK, $YH, $l0, $hV, $vB = false, $dr = [])
    {
        if (!($aK->getEnableGrantType() == "\160\x61\163\163\167\x6f\162\x64")) {
            goto N7;
        }
        $this->validateOAuthConfiguration();
        N7:
        $this->session->remove("\157\x61\165\164\x68\x32\x73\x74\141\164\145");
        list($vf, $yi) = $aK->getLoginFlowType() == "\x4f\160\145\156\111\x44" ? $this->implementOpenIdFlow($aK, $YH, $l0, $hV, $vB, $dr) : $this->implementOAuthFlow($aK, $YH, $l0, $hV, $vB, $dr);
        $tX = $this->flattenArray($yi);
        if (!$l0) {
            goto AP;
        }
        $this->buildTestConfigurationResponse($tX, $aK->getAppName());
        AP:
        $this->module_handler->invokeAll("\x6d\x6f\x5f\160\162\145\137\x75\x73\x65\x72\x5f\x6c\157\x61\x64", [&$yi, &$vf, $hV]);
        return $this->performSSOinDrupal($yi, $tX, $aK, $vf, $hV);
    }
    private function implementOpenIdFlow(ClientConfig $aK, $VI = '', $l0 = false, $hV = '', $vB = false, $vf = [])
    {
        if ($vB) {
            goto Qp;
        }
        $YH = $VI;
        $vf = $this->getToken($aK, $YH, $l0, '', $hV);
        Qp:
        if (isset($vf["\151\x64\x5f\x74\x6f\153\145\156"])) {
            goto O1;
        }
        \Drupal::logger("\155\x69\x6e\151\157\x72\141\x6e\x67\x65\x5f\157\141\165\x74\x68\137\143\x6c\x69\145\156\164")->error("\x54\x68\145\x20\117\101\x75\x74\x68\40\x72\145\x73\x70\x6f\156\163\145\40\144\x6f\x65\163\156\x27\164\40\143\157\156\x74\x61\151\156\40\141\x6e\x20\111\x44\x20\x74\x6f\153\x65\x6e\56\x20\120\154\145\x61\x73\x65\40\164\162\171\40\163\x65\x6c\x65\x63\164\151\156\147\40\x27\117\x41\165\x74\x68\40\x32\x2e\60\x20\101\x70\x70\154\151\x63\141\164\x69\157\x6e\47\40\146\162\157\x6d\40\164\x68\145\40\x27\x53\x65\x6c\145\x63\164\40\101\160\160\x6c\x69\x63\141\164\x69\x6f\156\40\124\171\x70\x65\47\40\x72\141\x64\151\157\x20\142\165\x74\x74\x6f\x6e\x2c\x20\151\x66\40\x69\x74\40\x63\x6f\156\164\x61\151\x6e\163\40\141\156\x20\x61\143\143\145\163\163\x20\164\x6f\x6b\x65\x6e\x2e\x3c\142\x72\76\74\x62\162\76\x3c\x62\x3e\122\x65\163\160\157\156\x73\145\40\x3a\x20\74\57\x62\x3e\74\160\x72\x65\x3e\x3c\143\x6f\x64\x65\76" . print_r($vf, true) . "\x3c\57\143\x6f\x64\x65\x3e\74\x2f\160\162\x65\76");
        if ($l0) {
            goto oq;
        }
        Utilities::anonymousRedirect('', '', "\x53\157\155\145\x74\150\151\156\147\40\x77\145\x6e\x74\x20\167\x72\157\x6e\x67\x2c\x20\x50\154\x65\x61\x73\x65\40\143\x6f\x6e\x74\x61\143\x74\40\x74\150\x65\x20\163\x69\164\145\40\x61\144\x6d\x69\x6e\x69\163\x74\x72\141\x74\x6f\x72\x2e", $hV);
        goto yd;
        oq:
        Utilities::show_error_message_testconfig("\x54\150\x65\40\117\x41\165\x74\150\x20\162\x65\163\160\157\156\163\x65\40\144\157\145\163\x6e\x27\x74\40\x63\157\x6e\164\x61\x69\x6e\x20\141\156\40\x49\x44\x20\x74\x6f\153\145\x6e\56\x20\120\x6c\x65\141\x73\145\x20\x74\162\x79\x20\x73\145\154\x65\143\x74\x69\x6e\x67\x20\x27\117\101\x75\164\150\x20\62\x2e\60\40\x41\160\x70\x6c\x69\143\x61\164\151\x6f\x6e\47\x20\x66\x72\x6f\155\x20\164\150\145\40\47\123\145\x6c\145\x63\164\40\x41\x70\160\154\151\x63\x61\x74\x69\157\x6e\x20\124\x79\x70\x65\x27\40\x72\x61\144\x69\157\40\142\x75\164\164\157\x6e\x2c\40\x69\x66\40\151\164\40\x63\x6f\156\x74\x61\151\156\163\x20\x61\156\x20\141\143\x63\x65\163\x73\40\x74\157\153\x65\x6e\x2e\74\x62\162\76\74\142\x72\76\x3c\x62\76\x52\145\163\x70\157\x6e\x73\145\40\x3a\40\74\57\x62\x3e\74\x70\162\145\76\x3c\143\x6f\x64\x65\76" . print_r($vf, true) . "\x3c\x2f\143\157\144\x65\76\74\x2f\x70\162\x65\x3e");
        yd:
        O1:
        $sg = new HandleJWT($aK, $vf["\151\144\137\164\157\153\145\x6e"], $l0);
        $yi = $sg->getUserAttributesFromIDToken($hV);
        return [$vf, $yi];
    }
    public final function getToken(ClientConfig $aK, $YH, $l0 = false, $SC = '', $hV = '')
    {
        $sD = $aK->getAccessTokenEp();
        $xT = $aK->getClientId();
        $MR = $aK->getClientSecret();
        $KZ = $aK->getAuthenticationMethod();
        $Gh = $aK->getEnableGrantType();
        $FF = ["\x41\143\143\x65\x70\164" => "\x61\160\160\x6c\151\x63\141\x74\151\157\x6e\x2f\152\x73\157\156", "\103\157\156\x74\145\x6e\164\55\x54\171\x70\x65" => "\x61\x70\x70\x6c\151\x63\141\164\151\157\x6e\x2f\x78\55\167\x77\167\55\x66\x6f\x72\155\55\165\162\154\x65\156\x63\x6f\x64\145\144"];
        if ($Gh !== "\x70\141\163\163\167\x6f\162\x64") {
            goto Db;
        }
        $JX = "\x67\162\x61\156\x74\137\164\171\160\x65\75" . $Gh;
        goto FJ;
        Db:
        $U_ = Utilities::getCallbackUrl($aK->getAppName());
        $JX = "\x72\145\x64\x69\162\145\143\x74\x5f\165\162\151\x3d" . urlencode($U_);
        FJ:
        if ($KZ == "\x76\x61\154\165\x65\x73\137\151\x6e\137\150\x65\x61\x64\145\x72") {
            goto Ja;
        }
        $JX .= "\46\x63\x6c\x69\x65\x6e\x74\x5f\151\144\75" . urlencode($xT);
        if (!($KZ !== "\156\x6f\156\145")) {
            goto R5;
        }
        $JX .= "\x26\x63\x6c\151\145\x6e\x74\x5f\163\145\x63\x72\x65\164\75" . urlencode($MR);
        R5:
        goto H2;
        Ja:
        $FF["\x41\165\x74\x68\x6f\162\x69\x7a\x61\x74\151\x6f\x6e"] = "\x42\141\x73\x69\143\x20" . base64_encode($xT . "\x3a" . $MR);
        H2:
        switch ($Gh) {
            case "\141\x75\164\150\x6f\162\151\x7a\141\164\x69\157\x6e\137\x63\157\x64\x65\137\167\x69\x74\150\137\x70\x6b\x63\145":
                $nD = $this->session->get("\143\x6f\x64\x65\x56\145\162\151\146\x69\145\x72");
                $this->session->remove("\143\157\x64\x65\126\145\162\x69\x66\151\145\162");
                $JX .= "\x26\x67\162\141\156\x74\137\x74\171\160\145\75\141\165\x74\150\x6f\x72\151\x7a\x61\x74\151\x6f\156\137\143\x6f\144\145\x26\143\157\x64\x65\x3d" . $YH . "\x26\143\x6f\x64\145\x5f\x76\145\162\151\146\151\145\162\75" . $nD;
                goto ZV;
            case "\x72\145\x66\162\x65\x73\x68\137\164\157\x6b\x65\x6e":
                $JX .= "\x26\147\162\141\156\x74\x5f\x74\171\x70\x65\75" . $Gh . "\46\162\145\146\162\x65\x73\x68\x5f\164\157\153\x65\156\x3d" . $SC;
                goto ZV;
            case "\x70\141\x73\x73\167\157\x72\144":
                $JX .= "\x26\165\163\x65\x72\x6e\x61\x6d\x65\75" . $this->request->attributes->get("\165\x73\x65\x72\x6e\x61\x6d\x65") . "\46\x73\143\x6f\160\145\x3d" . str_replace("\x2b", "\40", $aK->getScope()) . "\46\160\141\163\163\x77\x6f\x72\x64\x3d" . $this->request->attributes->get("\x70\141\163\x73\167\157\162\x64");
                goto ZV;
            default:
                $JX .= "\46\x67\x72\141\x6e\x74\x5f\x74\171\160\x65\75" . $Gh . "\x26\143\x6f\144\145\75" . $YH;
                goto ZV;
        }
        Kd:
        ZV:
        $R6 = strtolower($aK->id()) == "\157\153\x74\141";
        $TK = Utilities::callService($sD, $JX, $FF, '', $l0, $hV, $R6);
        $Ar = json_decode($TK, true);
        if (isset($Ar["\x61\143\143\x65\x73\163\137\x74\157\153\145\156"]) || isset($Ar["\x69\x64\x5f\164\x6f\x6b\145\x6e"])) {
            goto lc;
        }
        \Drupal::logger("\155\151\156\x69\x6f\162\x61\x6e\147\x65\x5f\x6f\x61\x75\164\150\137\143\x6c\x69\145\156\x74")->error("\111\x6e\x76\141\154\x69\144\x20\x72\145\x73\160\157\156\163\145\x20\x72\145\143\145\x69\x76\x65\x64\40\x77\150\151\154\x65\x20\146\x65\x74\143\x68\x69\x6e\x67\40\141\x63\143\145\163\x73\40\x74\x6f\x6b\145\156\x20\146\162\157\155\40\x75\x72\x6c\55\x3c\x62\162\x3e\x20{$sD}\x20\x3c\142\162\x3e\74\x62\x72\x3e\x20\122\x65\x73\160\157\156\x73\145\40\75\76\40\x3c\x70\162\x65\x3e\74\x63\x6f\144\145\x3e" . print_r($Ar, true) . "\74\x70\162\145\x3e\74\x63\157\144\145\x3e");
        if ($Gh == "\x72\x65\146\162\145\163\150\137\164\157\153\x65\x6e") {
            goto S5;
        }
        if ($l0) {
            goto Uw;
        }
        Utilities::anonymousRedirect('', '', "\123\157\155\145\x74\150\x69\x6e\x67\40\x77\145\x6e\x74\40\167\x72\x6f\x6e\147\x2c\40\x50\x6c\x65\x61\163\x65\40\143\x6f\x6e\164\141\x63\x74\x20\164\150\145\40\x73\151\164\145\40\x61\144\155\151\156\x69\x73\164\162\x61\164\157\162\56", $hV);
        goto sF;
        S5:
        \Drupal::logger("\x6d\157\137\x73\145\163\163\x69\x6f\x6e\137\x6d\141\x6e\141\147\145\x72")->warning("\x61\143\143\145\x73\163\x20\164\157\153\145\156\x20\162\145\x6e\x65\x77\141\x6c\40\x66\x61\151\154\x65\144\56\x3c\142\162\76\x20\x72\x65\x73\160\x6f\156\163\x65\x20\x3d\x20\47\x25\162\145\x73\160\157\x6e\163\x65\47\40", ["\45\x72\x65\x73\x70\x6f\156\163\x65" => print_r($Ar, true)]);
        goto sF;
        Uw:
        Utilities::show_error_message_testconfig("\111\x6e\x76\141\x6c\x69\144\x20\162\145\163\160\x6f\156\163\145\x20\x72\x65\x63\x65\x69\166\145\144\40\x77\150\x69\x6c\x65\40\x66\x65\164\143\x68\x69\156\147\x20\141\x63\x63\145\x73\163\x20\164\x6f\153\x65\x6e\x20\x66\162\x6f\155\x20\165\162\x6c\x2d\74\142\162\x3e{$sD}\x20\x3c\142\162\x3e\x3c\142\162\x3e\x20\122\x65\x73\160\157\156\163\145\40\75\x3e\40\x3c\160\162\x65\76\x3c\143\x6f\x64\145\76" . print_r($Ar, true) . "\x3c\160\x72\145\76\x3c\143\x6f\144\145\76");
        sF:
        lc:
        $this->module_handler->invokeAll("\155\x6f\x5f\x70\157\x73\164\137\164\157\x6b\x65\156\137\162\145\x71\165\x65\x73\x74", [$Ar, $hV]);
        Utilities::save_tokens_in_cookie_and_session($Ar, $l0);
        return $Ar;
    }
    private function implementOAuthFlow(ClientConfig $aK, $VI = '', $l0 = false, $hV = '', $vB = false, $vf = [])
    {
        if ($vB) {
            goto vI;
        }
        $vf = $this->getToken($aK, $VI, $l0, '', $hV);
        vI:
        if (!empty($vf["\141\x63\x63\x65\163\163\x5f\x74\x6f\153\x65\x6e"])) {
            goto qc;
        }
        \Drupal::logger("\x6d\x69\156\151\x6f\x72\x61\x6e\147\145\x5f\157\141\x75\x74\x68\137\143\154\151\145\x6e\x74")->error("\x54\150\145\40\x4f\101\165\164\150\40\162\x65\x73\x70\157\x6e\163\145\x20\144\x6f\145\x73\156\47\x74\40\x63\157\x6e\x74\141\x69\156\x20\141\x6e\40\141\143\143\145\163\x73\x20\x74\157\153\145\156\56\x20\x50\x6c\145\x61\x73\x65\x20\x74\162\171\x20\x73\145\154\145\143\164\x69\156\x67\40\47\117\x70\145\x6e\111\x44\40\x43\x6f\x6e\156\x65\143\x74\xd\12\40\x20\x20\x20\x20\x20\40\40\x20\40\40\x20\40\40\x20\40\40\x20\x20\40\101\160\x70\154\151\x63\x61\x74\151\157\156\47\x20\x66\162\x6f\x6d\x20\164\150\x65\40\x27\123\145\154\x65\143\164\x20\101\160\160\154\151\x63\x61\164\x69\157\156\40\124\171\x70\x65\47\x20\x72\141\x64\151\157\x20\x62\x75\164\x74\157\x6e\54\40\151\146\40\151\164\x20\x63\x6f\156\x74\x61\x69\156\163\40\x61\156\40\111\104\40\164\157\x6b\x65\x6e\x2e\x3c\142\x72\76\15\xa\40\x20\40\x20\x20\x20\40\x20\x20\40\40\40\40\x20\40\x20\40\40\40\x20\74\142\162\x3e\x3c\142\76\122\145\163\160\157\x6e\x73\x65\x20\72\x20\74\x2f\x62\76\74\x70\162\145\76\74\143\x6f\x64\145\x3e" . print_r($vf, true) . "\74\x2f\143\x6f\x64\145\x3e\74\x2f\160\x72\x65\76");
        if (!$l0) {
            goto uJ;
        }
        Utilities::show_error_message_testconfig("\x54\x68\x65\40\117\101\x75\x74\150\40\162\145\163\160\157\x6e\x73\145\40\144\157\x65\163\x6e\x27\164\x20\x63\x6f\x6e\164\141\x69\156\x20\x61\x6e\x20\x61\143\143\145\163\x73\x20\164\x6f\153\x65\x6e\x2e\x20\120\x6c\x65\141\x73\145\x20\164\x72\x79\x20\163\145\x6c\x65\143\x74\x69\x6e\147\x20\x27\x4f\160\145\156\111\x44\40\103\x6f\156\156\145\143\x74\15\xa\40\x20\x20\40\x20\x20\40\40\x20\x20\x20\40\x20\x20\40\x20\x20\40\40\40\x41\160\160\154\151\x63\x61\x74\x69\x6f\x6e\47\x20\x66\162\157\155\x20\164\x68\145\x20\47\x53\145\x6c\x65\x63\x74\40\101\x70\160\154\x69\x63\141\x74\151\157\x6e\x20\x54\x79\x70\145\x27\40\x72\141\144\151\x6f\x20\142\x75\x74\x74\157\156\54\x20\151\146\40\151\164\x20\143\x6f\156\x74\141\151\156\x73\x20\141\156\x20\x49\104\40\x74\157\x6b\145\156\x2e\x3c\142\162\76\15\xa\40\x20\x20\x20\x20\40\40\x20\40\x20\40\x20\40\40\40\x20\x20\x20\40\40\x3c\x62\x72\x3e\x3c\x62\x3e\x52\x65\163\160\x6f\x6e\x73\x65\x20\x3a\40\x3c\x2f\x62\x3e\74\x70\162\145\x3e\74\143\157\144\x65\76" . print_r($vf, true) . "\74\57\143\157\144\145\76\74\x2f\x70\x72\145\x3e");
        uJ:
        Utilities::anonymousRedirect('', '', "\123\x6f\x6d\x65\164\x68\x69\x6e\147\x20\x77\x65\x6e\x74\40\x77\x72\157\x6e\147\54\40\120\154\x65\141\163\145\x20\143\157\156\164\x61\143\x74\x20\164\150\145\x20\x73\151\x74\145\40\141\144\x6d\x69\156\x69\x73\164\x72\x61\164\157\x72\56", $hV);
        qc:
        $hF = $aK->getUserInfoEp();
        $yi = $this->getResourceOwner($hF, $vf["\141\x63\143\145\x73\163\x5f\164\x6f\153\145\x6e"], $l0);
        $yi = $this->getResourceOwnerGroupInfo($aK, $vf["\x61\x63\x63\x65\x73\163\x5f\164\157\x6b\145\156"], $l0, $yi);
        return [$vf, $yi];
    }
    private function buildTestConfigurationResponse($yi, $zg)
    {
        $MH = $this->getService("\x65\x78\164\x65\x6e\x73\151\157\x6e\x2e\154\x69\163\x74\56\x6d\x6f\144\x75\154\145")->getPath("\155\151\x6e\x69\157\162\141\156\x67\x65\x5f\x6f\141\165\x74\150\137\143\x6c\x69\145\x6e\164");
        $base_url = Url::fromUri("\151\x6e\x74\x65\x72\156\141\154\x3a\x2f", ["\x61\x62\163\x6f\154\x75\x74\145" => true])->toString();
        $Rn = isset($yi["\x65\x6d\x61\151\154"]) ? $yi["\x65\155\x61\x69\x6c"] : "\x55\163\x65\x72";
        $Bn = $this->buildTestConfigTable($yi, 0, '', "\74\x74\162\40\x73\164\171\154\x65\x3d\x22\164\145\170\x74\x2d\x61\154\x69\x67\156\72\143\145\x6e\x74\x65\162\x3b\42\76", "\74\164\144\x20\x73\164\x79\x6c\x65\75\47\x66\x6f\156\164\55\x77\x65\151\147\x68\164\72\x62\x6f\x6c\x64\73\x70\x61\x64\144\x69\x6e\147\x3a\x32\45\x3b\x62\x6f\162\x64\145\162\x3a\62\160\x78\40\163\157\154\x69\x64\40\43\x39\x34\71\x30\71\x30\73\40\167\157\162\x64\x2d\167\x72\141\x70\72\142\162\x65\141\153\x2d\x77\157\162\144\73\x27\x3e");
        $uy = is_array($yi) ? json_encode($yi) : '';
        \Drupal::configFactory()->getEditable("\155\x69\x6e\151\x6f\162\141\156\147\145\x5f\x6f\141\x75\x74\150\137\143\x6c\151\145\156\164\56\163\145\164\x74\x69\x6e\x67\x73")->set("\155\151\156\151\157\162\141\x6e\x67\x65\137\x6f\x61\x75\x74\x68\137\143\154\151\145\156\164\137\141\x74\164\x72\137\x6c\x69\163\x74\137\146\162\157\155\x5f\163\x65\x72\166\145\x72\x5f" . $zg, $uy)->save();
        $py = [];
        if (!is_array($yi)) {
            goto bg;
        }
        $py = array_combine(array_keys($yi), array_keys($yi));
        bg:
        $py = is_array($py) ? json_encode($py) : '';
        \Drupal::configFactory()->getEditable("\x6d\x69\156\151\x6f\x72\141\x6e\147\145\137\x6f\x61\x75\164\x68\x5f\143\154\x69\x65\x6e\164\x2e\163\x65\164\x74\x69\x6e\147\x73")->set("\x6d\151\156\151\157\x72\x61\x6e\147\x65\x5f\x6f\x61\x75\164\x68\137\143\154\x69\x65\156\164\x5f\x61\164\x74\162\137\154\x69\163\x74\x5f\x66\x72\157\x6d\137\x73\x65\x72\x76\x65\x72\x5f\x6d\141\160\x70\x69\x6e\147\137" . $zg, $py)->save();
        echo "\74\144\151\166\40\x73\x74\171\154\x65\75\42\x66\x6f\x6e\164\55\146\x61\155\x69\x6c\x79\x3a\103\141\154\x69\142\162\x69\x3b\x70\141\x64\144\x69\x6e\x67\x3a\x30\x20\x33\45\73\42\x3e";
        echo "\x3c\x64\151\x76\x20\x73\164\x79\154\145\75\x22\143\157\154\157\x72\72\40\43\63\143\x37\x36\x33\x64\x3b\x62\x61\x63\x6b\147\162\157\165\x6e\x64\55\143\x6f\154\x6f\x72\72\x20\43\x64\146\146\x30\x64\x38\x3b\40\160\x61\x64\x64\x69\156\147\x3a\62\x25\73\155\141\162\147\151\x6e\55\x62\157\x74\164\x6f\x6d\72\x32\60\x70\x78\73\164\145\170\x74\55\x61\x6c\x69\147\156\x3a\143\x65\x6e\x74\x65\x72\x3b\x20\142\x6f\162\144\x65\162\72\61\160\x78\x20\x73\157\154\151\x64\40\x23\101\105\104\x42\x39\x41\x3b\15\xa\x20\x20\40\40\x20\40\x20\40\x20\40\x20\x20\40\40\x20\40\x20\40\x20\40\40\40\40\x20\x20\x20\40\x20\40\40\146\x6f\156\x74\x2d\x73\151\172\x65\x3a\x31\x35\x70\x74\x3b\42\76\15\12\x20\x20\x20\40\x20\x20\x20\40\40\x20\40\40\x20\x20\x20\40\40\x20\x20\40\40\40\x20\x20\40\40\x20\x20\x20\x20\124\105\x53\124\40\123\x55\x43\x43\105\123\123\106\x55\x4c\15\12\x20\x20\40\40\x20\40\x20\x20\x20\x20\x20\40\x20\40\x20\x20\x20\40\x20\x20\x20\40\40\40\x20\x20\40\40\74\57\144\151\166\76\15\12\40\40\40\x20\x20\x20\40\40\40\40\40\40\40\x20\x20\40\40\x20\x20\x20\x20\x20\40\x20\40\x20\40\40\x3c\144\x69\166\40\x73\164\171\x6c\145\75\42\x64\x69\x73\160\154\x61\171\72\x62\154\157\143\x6b\x3b\164\x65\x78\x74\x2d\141\x6c\x69\147\x6e\72\x63\145\x6e\164\145\162\x3b\155\x61\162\147\151\x6e\x2d\x62\x6f\164\164\157\x6d\72\x34\x25\x3b\42\x3e\15\xa\40\x20\40\x20\40\40\40\x20\40\40\40\x20\x20\40\40\x20\40\40\40\40\x20\40\x20\x20\x20\x20\x20\40\x20\x20\x3c\x69\x6d\147\x20\x73\x74\x79\154\145\75\42\167\x69\144\x74\150\x3a\x31\65\x25\73\x22\x73\162\x63\x3d\42" . $base_url . "\x2f" . $MH . "\57\141\163\x73\x65\164\163\57\151\155\147\57\147\x72\145\145\156\x5f\x63\x68\x65\143\153\56\160\x6e\x67\42\x3e\15\xa\x20\40\40\40\x20\x20\40\x20\x20\40\40\40\x20\40\40\40\40\40\x20\x20\x20\x20\x20\x20\40\x20\40\40\74\57\144\151\166\76";
        echo "\74\163\160\141\156\40\163\x74\x79\154\x65\x3d\x22\x66\x6f\x6e\x74\55\163\x69\172\x65\72\x31\x33\x70\x74\73\42\76\74\142\76\x48\145\154\x6c\x6f\74\57\142\x3e\x2c\40" . $Rn . "\x3c\57\x73\x70\x61\156\x3e\x3c\x62\x72\57\x3e\15\xa\40\40\x20\40\40\x20\40\x20\40\40\x20\x20\40\x20\x20\x20\40\x20\40\40\x20\40\40\40\40\40\40\x20\74\x70\40\163\x74\171\154\x65\75\42\x66\x6f\x6e\164\55\x77\x65\x69\x67\x68\164\72\x62\x6f\154\144\73\x66\157\x6e\x74\x2d\163\151\172\145\72\61\63\x70\164\x3b\x6d\141\x72\x67\x69\x6e\55\154\145\x66\x74\x3a\x31\45\x3b\42\x3e\101\124\124\122\x49\x42\125\124\105\x53\x20\x52\x45\103\105\x49\126\x45\104\72\x3c\x2f\160\76\15\12\40\40\40\40\x20\x20\x20\x20\x20\x20\40\40\40\40\x20\x20\40\x20\40\x20\40\x20\x20\x20\40\40\40\x20\74\x74\141\x62\154\145\40\163\x74\x79\154\145\75\42\x62\x6f\x72\144\145\x72\55\x63\157\154\x6c\x61\160\163\x65\72\143\x6f\x6c\154\x61\x70\163\145\73\142\157\x72\x64\145\x72\x2d\x73\160\x61\x63\151\156\x67\x3a\60\73\x20\x64\151\163\160\x6c\x61\171\x3a\x74\141\142\154\x65\x3b\167\x69\x64\x74\150\x3a\x31\x30\x30\45\73\x20\x66\157\x6e\164\55\x73\151\172\x65\x3a\x31\63\x70\164\73\x62\141\x63\153\x67\x72\157\x75\x6e\144\55\x63\x6f\154\x6f\162\x3a\43\x45\x44\105\x44\105\x44\73\42\x3e\15\xa\x20\x20\x20\40\x20\40\x20\x20\x20\x20\40\40\40\40\40\x20\40\x20\x20\40\40\40\x20\40\40\x20\x20\40\40\x20\40\x20\x3c\164\162\40\163\x74\x79\154\x65\x3d\42\164\145\x78\164\x2d\x61\154\151\x67\156\72\x63\x65\x6e\x74\145\x72\x3b\x22\x3e\15\xa\x20\x20\x20\x20\40\40\40\x20\x20\x20\40\40\x20\x20\40\x20\x20\40\40\40\40\40\40\40\40\x20\40\x20\x20\40\40\40\x20\40\x20\40\x3c\164\144\x20\x73\x74\x79\x6c\145\75\42\x66\x6f\156\164\x2d\167\x65\151\x67\150\164\x3a\142\x6f\154\x64\73\x62\x6f\x72\x64\145\x72\x3a\62\160\x78\x20\163\x6f\154\151\144\40\43\71\64\x39\x30\x39\60\73\160\x61\x64\144\x69\156\147\x3a\x32\45\73\42\x3e\101\x54\124\122\x49\102\125\x54\105\x20\x4e\101\x4d\x45\x3c\x2f\164\x64\76\xd\xa\40\x20\x20\40\x20\x20\40\40\40\40\x20\40\40\40\40\40\40\x20\40\40\40\x20\x20\40\40\40\40\x20\40\40\x20\x20\x20\x20\x20\40\x3c\x74\x64\x20\x73\164\x79\x6c\145\x3d\x22\x66\x6f\x6e\164\55\167\x65\151\147\150\164\72\x62\157\154\x64\x3b\160\141\144\x64\x69\156\147\72\62\45\73\142\x6f\162\x64\x65\x72\x3a\62\x70\x78\40\x73\157\154\x69\x64\40\x23\x39\x34\x39\60\71\60\73\x20\x77\x6f\x72\144\x2d\167\162\x61\160\72\142\x72\x65\x61\153\x2d\x77\157\x72\144\73\x22\76\x41\x54\x54\122\x49\102\x55\x54\x45\40\x56\x41\114\x55\105\x3c\57\164\144\76\xd\12\x20\x20\x20\x20\x20\40\x20\40\40\x20\x20\40\x20\x20\40\40\40\40\40\40\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20\x3c\x2f\164\x72\76";
        echo $Bn;
        echo "\x3c\x2f\x74\x61\142\x6c\145\76\x3c\57\144\151\166\76";
        echo "\x3c\x64\151\166\40\163\164\171\x6c\145\x3d\x22\x6d\x61\x72\x67\x69\x6e\x3a\63\45\73\x64\x69\x73\160\154\141\171\x3a\142\x6c\x6f\143\153\x3b\x74\145\x78\164\x2d\141\154\151\147\156\x3a\x63\145\x6e\164\x65\x72\x3b\42\76\xd\xa\40\x20\x20\x20\40\40\x20\x20\x20\x20\40\40\40\x20\40\x20\x20\x20\40\x20\x20\x20\x20\40\x20\40\x20\x20\x20\x20\x3c\151\x6e\160\x75\164\40\163\x74\171\154\145\x3d\42\160\x61\x64\x64\x69\156\x67\x3a\61\x25\x3b\x77\x69\144\x74\x68\x3a\x33\x37\45\73\x62\141\x63\153\x67\162\x6f\x75\156\x64\72\x20\43\60\60\71\61\x43\x44\x20\x6e\x6f\x6e\x65\40\x72\x65\160\145\141\164\x20\163\143\x72\x6f\x6c\x6c\40\60\45\40\60\45\x3b\x63\165\162\x73\157\162\x3a\x20\x70\x6f\151\x6e\164\x65\162\x3b\x66\x6f\156\164\55\163\x69\172\145\72\61\x35\160\x78\x3b\xd\12\x20\40\40\x20\x20\x20\40\40\40\40\x20\40\40\x20\40\40\x20\40\40\x20\x20\x20\40\40\x20\x20\x20\x20\x20\40\40\x20\40\x20\x62\x6f\162\x64\x65\162\x2d\x77\x69\x64\x74\x68\x3a\40\61\160\x78\x3b\142\x6f\x72\144\145\162\55\x73\164\x79\154\x65\x3a\x20\163\x6f\x6c\151\144\73\x62\x6f\162\144\145\162\55\162\x61\x64\151\165\x73\x3a\x20\x33\x70\x78\73\x77\x68\151\164\145\x2d\x73\160\x61\x63\145\72\x20\x6e\157\x77\x72\x61\x70\x3b\142\x6f\x78\x2d\163\151\x7a\151\x6e\147\72\x20\x62\157\x72\x64\145\162\55\x62\157\x78\x3b\x62\x6f\162\144\x65\162\55\x63\x6f\x6c\157\x72\x3a\x20\43\x30\60\x37\63\101\x41\x3b\15\xa\x20\x20\40\40\40\x20\x20\x20\x20\x20\40\x20\x20\40\40\40\x20\x20\40\x20\40\x20\x20\40\40\x20\x20\40\x20\40\x20\40\40\40\142\x6f\170\x2d\163\x68\141\x64\x6f\167\72\40\60\x70\x78\40\x31\x70\170\x20\x30\160\170\x20\x72\147\142\x61\x28\61\62\60\x2c\x20\62\60\x30\x2c\40\x32\63\60\54\40\x30\56\66\x29\40\x69\156\x73\145\x74\x3b\x63\157\154\157\162\x3a\40\x23\x46\x46\106\x3b\x22\x74\x79\160\x65\x3d\x22\142\x75\164\164\157\156\x22\40\x76\x61\154\x75\x65\75\x22\103\x6f\x6e\146\151\x67\x75\x72\145\x20\101\164\x74\x72\151\142\165\x74\145\x2f\122\x6f\154\x65\x20\115\x61\160\160\x69\156\x67\x22\15\12\x20\x20\40\40\x20\40\40\40\x20\40\40\x20\40\40\40\40\40\40\x20\x20\40\x20\40\x20\40\x20\40\x20\x20\x20\x6f\156\x43\154\151\x63\153\x3d\42\143\x6c\x6f\x73\145\x5f\141\x6e\144\137\x72\145\144\151\162\x65\x63\x74\x28\x29\73\x22\x3e\15\12\xd\xa\40\40\x20\x20\x20\40\x20\40\x20\40\40\x20\40\x20\x20\40\40\x20\40\x20\x20\x20\x20\x20\x20\x20\40\x20\x20\40\x3c\151\156\160\165\164\40\163\x74\171\x6c\x65\75\x22\x70\141\x64\144\151\x6e\147\x3a\61\x25\x3b\167\151\x64\x74\x68\72\x31\60\60\x70\170\x3b\142\x61\143\153\147\162\x6f\x75\156\x64\x3a\x20\43\x30\60\x39\61\x43\x44\x20\x6e\157\x6e\x65\x20\x72\145\160\145\141\x74\x20\163\x63\162\157\154\154\x20\x30\x25\x20\x30\45\x3b\143\x75\x72\163\x6f\x72\72\x20\x70\157\x69\156\164\x65\162\x3b\146\x6f\x6e\164\x2d\x73\151\172\145\72\x31\x35\160\170\x3b\xd\12\40\x20\40\40\x20\40\x20\40\40\40\40\x20\x20\x20\40\x20\x20\x20\x20\x20\x20\x20\x20\x20\x20\40\40\40\40\40\40\40\x20\x20\142\157\x72\144\x65\x72\55\167\x69\144\164\x68\x3a\40\x31\x70\x78\x3b\142\x6f\x72\x64\x65\x72\x2d\x73\x74\171\x6c\x65\72\x20\x73\x6f\x6c\x69\x64\73\x62\x6f\162\144\145\x72\x2d\162\x61\x64\151\165\x73\72\x20\x33\160\170\x3b\167\x68\x69\x74\x65\x2d\163\160\x61\x63\145\x3a\x20\156\x6f\x77\162\141\160\x3b\142\157\x78\x2d\163\151\172\151\x6e\147\72\x20\142\157\162\144\145\x72\x2d\x62\157\x78\x3b\142\x6f\x72\x64\x65\162\55\x63\x6f\x6c\x6f\x72\x3a\40\43\x30\x30\x37\x33\101\x41\73\xd\xa\x20\40\x20\40\x20\40\x20\x20\x20\40\x20\x20\x20\40\40\x20\40\x20\x20\x20\x20\x20\x20\40\40\x20\40\x20\40\40\x20\40\x20\x20\142\157\170\55\163\x68\x61\144\157\167\x3a\x20\x30\160\170\x20\x31\160\170\40\60\160\170\40\162\147\x62\141\50\61\62\x30\54\40\62\x30\60\x2c\x20\62\x33\60\54\40\x30\56\x36\x29\x20\x69\156\163\145\164\x3b\x63\x6f\x6c\x6f\x72\x3a\40\43\106\106\x46\73\42\x74\x79\160\145\75\x22\142\x75\164\164\x6f\156\x22\x20\x76\x61\154\x75\145\75\42\104\157\x6e\145\x22\40\157\x6e\x43\x6c\x69\x63\153\75\42\x73\x65\x6c\146\56\143\154\157\x73\x65\50\x29\x3b\42\76\15\xa\40\40\40\40\40\40\40\40\40\x20\x20\40\x20\x20\40\40\x20\x20\x20\40\40\x20\x20\40\40\40\74\57\144\151\166\76\15\12\40\40\x20\x20\x20\40\40\40\x20\x20\x20\x20\x20\x20\x20\40\40\40\x20\40\x20\x20\x20\x20\x20\x20\x3c\x73\x63\162\151\160\164\x3e\xd\xa\x20\x20\40\40\x20\40\x20\x20\x20\40\40\40\x20\x20\40\40\40\40\x20\x20\x20\40\x20\x20\x20\40\40\40\x20\40\146\x75\x6e\x63\x74\151\157\156\x20\143\154\157\x73\x65\x5f\x61\156\x64\137\162\x65\x64\x69\x72\145\143\164\50\51\173\15\xa\40\x20\40\40\x20\x20\x20\x20\x20\x20\x20\40\x20\40\x20\x20\x20\x20\40\40\x20\40\x20\40\x20\40\x20\x20\x20\40\x20\x20\x20\x20\x20\167\x69\x6e\144\157\167\56\x6f\160\145\156\145\162\x2e\x6c\x6f\x63\141\x74\151\x6f\x6e\56\150\x72\x65\146\x20\x3d\40\x22" . Url::fromRoute("\x6d\x69\156\151\157\162\141\x6e\x67\145\x5f\x6f\141\x75\164\x68\137\x63\x6c\151\x65\156\x74\x2e\x6d\x61\x70\160\151\x6e\x67")->toString() . "\x22\73\xd\xa\40\x20\x20\40\x20\x20\40\40\x20\40\x20\40\40\40\x20\40\x20\x20\40\x20\40\40\x20\x20\40\x20\40\x20\x20\x20\40\40\40\40\163\x65\x6c\x66\x2e\143\154\157\x73\145\x28\x29\x3b\15\12\x20\40\40\40\x20\40\40\40\x20\x20\40\40\40\40\x20\x20\40\x20\40\40\40\x20\x20\40\40\x20\40\x20\40\40\175\15\12\x20\40\40\40\x20\x20\40\40\40\x20\40\x20\x20\40\40\40\40\40\40\x20\x20\x20\40\x20\40\40\x3c\x2f\x73\143\162\x69\x70\x74\x3e";
        exit;
    }
    private static function buildTestConfigTable($Na, $go = 0, $F4 = '', $cM = "\74\164\x72\76", $Wv = "\74\164\144\76")
    {
        if (!(!is_array($Na) || empty($Na))) {
            goto x_;
        }
        return is_array($Na) ? '' : $Na . "\74\x2f\x74\x64\x3e\x3c\x2f\164\x72\76";
        x_:
        $K8 = '';
        foreach ($Na as $T1 => $xj) {
            $vz = $go == 0 ? $cM . $Wv . $T1 : $F4 . "\x2e" . $T1;
            if (is_array($xj)) {
                goto cO;
            }
            $K8 .= $vz . "\x3c\57\x74\144\76" . $Wv . $xj . "\x3c\x2f\164\144\76\x3c\x2f\x74\162\x3e";
            goto Mw;
            cO:
            $K8 .= self::buildTestConfigTable($xj, $go + 1, $vz, $cM, $Wv);
            Mw:
            ef:
        }
        FC:
        return $K8;
    }
    private function getResourceOwner($hF, $Qe, $l0 = false)
    {
        $TK = Utilities::callService($hF, NULL, array("\101\165\164\150\157\162\151\172\x61\x74\151\157\x6e" => "\x42\x65\x61\162\x65\162\40" . $Qe), "\x47\105\124", $l0);
        $Ar = json_decode($TK, true);
        if (empty($Ar["\x65\x72\162\157\162\137\x64\x65\163\x63\162\x69\x70\164\151\157\156"])) {
            goto dv;
        }
        if (is_array($Ar["\145\x72\x72\157\162\x5f\x64\145\x73\x63\162\x69\x70\x74\151\x6f\x6e"])) {
            goto eC;
        }
        echo $Ar["\x65\x72\162\x6f\x72\137\144\145\x73\143\162\x69\160\x74\151\157\156"];
        goto mD;
        eC:
        echo print_r($Ar["\x65\x72\x72\x6f\162\137\144\145\x73\x63\x72\151\x70\x74\151\157\x6e"], true);
        mD:
        exit;
        dv:
        if (empty($Ar["\145\162\162\157\162"])) {
            goto rQ;
        }
        if (is_array($Ar["\x65\x72\x72\157\x72"])) {
            goto kM;
        }
        echo $Ar["\145\162\162\x6f\x72"];
        goto w4;
        kM:
        echo print_r($Ar["\145\x72\x72\157\x72"], true);
        w4:
        exit;
        rQ:
        return $Ar;
    }
    private function verifyAndBuildLanguageCompactUrl($hV, $VZ) : string
    {
        if (!($this->module_handler->moduleExists("\154\x6f\x63\141\x6c\x65") && isset($hV["\x75\x73\145\x72\137\x6c\x61\156\147"]))) {
            goto oU;
        }
        $tE = \Drupal::languageManager()->getLanguage($hV["\165\163\145\162\x5f\154\x61\156\x67"]);
        if (!$tE) {
            goto JE;
        }
        $Z8 = ["\x6c\141\156\x67\x75\141\147\145" => $tE, "\x61\x62\x73\157\154\x75\164\145" => TRUE];
        $Ai = "\57";
        if (empty(parse_url($VZ, PHP_URL_SCHEME))) {
            goto uv;
        }
        $NN = parse_url($VZ);
        $Ai = $NN["\x70\x61\164\x68"] ?? "\57";
        uv:
        $tY = $this->request->getBasePath();
        if (!str_starts_with($Ai, $tY)) {
            goto ik;
        }
        $Ai = substr($Ai, strlen($tY));
        ik:
        return Url::fromUserInput($Ai, $Z8)->toString();
        JE:
        oU:
        return $VZ;
    }
    public function buildAfterLoginRedirectUrl($hV, $nK, $Xu)
    {
        $hV = Utilities::decodeState($hV);
        $fO = '';
        if (isset($hV["\144\x65\x73\x74\x69\x6e\x61\x74\x69\157\x6e"]) && !empty($hV["\144\145\x73\164\x69\156\141\164\x69\157\x6e"])) {
            goto Mp;
        }
        if (isset($hV["\x72\145\163\164\x72\151\143\164\x65\144\x70\x61\147\x65\144\x65\x73\164\151\156\141\x74\151\157\156"]) && !empty($hV["\x72\145\x73\164\x72\151\x63\x74\145\144\160\x61\147\145\x64\x65\x73\164\151\156\x61\164\x69\x6f\156"])) {
            goto zq;
        }
        if ($nK != '') {
            goto tT;
        }
        if (isset($hV["\x72\x65\146\145\162\x65\162"]) && !empty($hV["\x72\145\146\145\x72\145\x72"])) {
            goto kA;
        }
        if (empty($Xu)) {
            goto Td;
        }
        $fO = Url::fromRoute("\x65\x6e\164\x69\x74\x79\x2e\x75\x73\x65\162\56\143\141\156\x6f\156\151\143\141\x6c", ["\165\163\x65\162" => $Xu])->toString();
        Td:
        goto zY;
        kA:
        $fO = $hV["\162\145\146\x65\x72\x65\x72"];
        zY:
        goto Oi;
        tT:
        $fO = $nK;
        Oi:
        goto p_;
        zq:
        $fO = $hV["\162\145\163\x74\x72\151\143\164\145\144\x70\141\x67\x65\x64\145\163\x74\151\x6e\x61\x74\151\x6f\x6e"];
        p_:
        goto m4;
        Mp:
        $fO = $hV["\x64\x65\x73\164\151\x6e\x61\x74\x69\157\156"];
        m4:
        return $this->verifyAndBuildLanguageCompactUrl($hV, $fO);
    }
    private static function isRoleAllowed(ClientConfig $aK, $yi, $hV = '')
    {
        $o3 = $aK->getRoleMapping();
        $KO = $o3->isRoleBasedRestriction();
        $Ty = $o3->getRoleRestrictionAttrname();
        $zB = $o3->getListOfRestrictedRoles();
        $fm = $o3->getTypeofRoleRestriction();
        $tf = $o3->getRedirectUrlForRoleRestriction();
        if (!($KO && $zB && $fm && $Ty)) {
            goto rO;
        }
        $wQ = new MiniorangeOAuthRoleRestriction($yi, $Ty, $zB, $tf, $hV);
        if ($fm === "\x77\150\x69\164\145\x6c\151\x73\164") {
            goto OB;
        }
        $wQ->validate_blacklisted_role_restriction();
        goto fv;
        OB:
        $wQ->validate_whitelisted_role_restriction();
        fv:
        rO:
        return new Response();
    }
    private function performSSOinDrupal($yi, $qn, ClientConfig $aK, $vf, $hV = '')
    {
        $x4 = $aK->getAttributeMapping();
        $QP = $x4->getUsernameAttribute() ?? '';
        $Bs = $x4->getEmailAttribute() ?? '';
        $SS = !empty($Bs) && isset($qn[$Bs]) ? $qn[$Bs] : '';
        $wC = $QP != "\x53\145\x6c\x65\143\x74" && isset($qn[$QP]) ? $qn[$QP] : '';
        if (!empty($SS)) {
            goto Gt;
        }
        Utilities::save_SSO_report_data("\106\x41\x49\114\x55\122\x45\x2e\x20\x45\x6d\x61\x69\154\40\156\157\x74\x20\155\x61\x70\160\x65\x64", $aK->getAppName(), $wC ? $wC : "\x2d", "\x2d");
        Utilities::show_sso_error_message("\105\x6d\141\151\154\x20\141\x64\x64\x72\x65\x73\163\x20\156\157\x74\40\x72\x65\143\145\151\166\145\x64\x2e", "\x50\154\145\x61\x73\145\40\x65\156\163\x75\162\x65\40\105\x6d\x61\x69\154\40\101\164\164\162\x69\x62\165\164\x65\40\146\151\145\x6c\x64\40\x69\x73\40\x63\157\x6e\146\151\x67\x75\162\x65\x64\40\160\162\x6f\x70\145\x72\154\x79\40\151\156\x20\164\x68\x65\x20\x41\x74\x74\x72\x69\x62\165\164\145\40\46\x20\122\157\x6c\x65\x20\x4d\x61\160\160\151\x6e\147\x20\164\x61\142\x20\157\146\40\x74\x68\145\x20\x6d\157\x64\x75\x6c\x65\56");
        Gt:
        $h2 = Utilities::Is_Restricted_Domain($SS);
        if (!$h2) {
            goto mu;
        }
        Utilities::save_SSO_report_data("\x46\101\x49\114\x55\x52\x45\56\40\x44\x6f\x6d\x61\x69\x6e\40\122\145\x73\x74\162\151\143\164\145\x64", $aK->getAppName(), $wC, $SS);
        Utilities::anonymousRedirect('', "\101\x20\x75\x73\145\162\40\50\145\x6d\x61\151\154\40\55\40\74\151\76" . $SS . "\x3c\x2f\x69\76\54\x20\165\x73\145\x72\156\x61\x6d\145\40\55\x20\x3c\x69\76" . $wC . "\x3c\57\151\76\51\x20\167\x69\x74\150\x20\162\x65\x73\164\x72\151\x63\164\x65\144\40\144\157\x6d\x61\151\x6e\x20\151\x73\x20\141\164\164\145\x6d\160\151\156\147\40\x74\157\x20\154\157\x67\151\156", "\131\157\165\40\x61\x72\x65\x20\156\x6f\x74\x20\141\154\154\x6f\167\x65\144\40\x74\157\x20\154\x6f\x67\151\x6e\40\x74\x6f\x20\x74\x68\x69\x73\x20\163\x69\164\145\54\40\x70\154\145\141\x73\145\x20\143\157\156\x74\x61\x63\x74\40\x74\x68\145\40\163\x69\x74\x65\x20\141\x64\x6d\151\x6e\x69\163\164\162\x61\x74\x6f\x72\56", $hV);
        mu:
        $this->isRoleAllowed($aK, $yi);
        $t4 = user_load_by_mail($SS);
        $o3 = $aK->getRoleMapping();
        $Bo = $o3->isEnableRoleMapping();
        $dc = $o3->getDefaultRole();
        if (!empty($wC)) {
            goto w8;
        }
        $wC = $SS;
        w8:
        $mn = $this->oauth_config->get("\155\x69\x6e\x69\157\162\x61\156\x67\x65\x5f\x6f\x61\165\x74\x68\x5f\162\145\x71\165\151\x72\x65\x5f\x70\162\157\146\151\154\145\137\146\x69\145\x6c\x64");
        if (isset($t4->uid)) {
            goto Oj;
        }
        $this->module_handler->invokeAll("\x6d\x6f\x5f\x70\162\145\x5f\165\163\x65\162\x5f\x72\x65\x67\x69\163\164\145\162", [&$yi]);
        $mr = new mOUserRegistration($aK->getAutoCreateUser(), $aK->getCreateDisableUser(), $aK->getRedirectDisable(), $aK->getRedirectUnregister(), $wC, $SS, $Bo, $dc, $aK->getAppName());
        $t4 = $mr->create_new_user($yi, $hV);
        Oj:
        $t4 = User::load($t4->id());
        $this->module_handler->invokeAll("\x6d\157\x5f\x70\x6f\x73\x74\137\x75\x73\x65\162\x5f\154\x6f\141\144", [&$t4, &$yi, &$vf]);
        if ($t4->isActive()) {
            goto hz;
        }
        $Mf = $this->oauth_config->get("\x6d\x69\x6e\151\x6f\x72\x61\156\147\145\x5f\x6f\x61\x75\x74\x68\137\x61\x63\164\x69\166\141\164\x65\137\165\163\x65\x72\x73");
        if ($Mf) {
            goto tx;
        }
        Utilities::anonymousRedirect($aK->getRedirectDisable(), '', "\124\x68\145\x20\165\163\145\x72\156\141\x6d\x65\40\74\x69\x3e" . $t4->getAccountName() . "\74\x2f\x69\x3e\x20\150\141\x73\x20\156\157\164\40\x62\x65\145\x6e\x20\x61\x63\x74\x69\166\141\x74\x65\144\x20\157\x72\x20\x69\163\x20\x62\x6c\x6f\143\153\x65\x64\56", $hV);
        goto RN;
        tx:
        $t4->set("\163\164\141\164\x75\163", TRUE);
        $t4->save();
        \Drupal::logger("\155\x69\x6e\151\157\162\141\156\x67\x65\137\x6f\141\x75\x74\x68\137\x63\x6c\x69\x65\x6e\164")->notice("\124\150\x65\x20\x75\163\x65\162\x6e\x61\155\x65\x20\x3c\151\x3e" . $t4->getAccountName() . "\74\x2f\x69\76\40\x68\141\x73\40\x62\x65\145\156\40\141\143\x74\151\166\x61\164\145\x64");
        RN:
        hz:
        new MOAttributeMapping($t4, $aK, $qn);
        new MORoleMapping($t4, $aK, $yi);
        new MOProfileMapping($this->module_handler, $t4, $aK, $yi);
        new MOGroupMapping($t4, $aK, $yi);
        $this->module_handler->invokeAll("\155\x6f\137\x70\157\x73\164\x5f\x6d\141\x70\160\x69\156\147", [&$t4, &$yi, &$vf]);
        $fO = $this->buildAfterLoginRedirectUrl($hV, $aK->redirect_after_login, $t4->id());
        Utilities::save_SSO_report_data("\x53\125\103\x43\x45\x53\123", $aK->getAppName(), $wC, $SS, $fO);
        $this->session->set("\155\x6f\x5f\163\x73\157\137\x73\x65\163\x73\151\157\x6e", true);
        $this->session->set("\141\160\x70\x6e\x61\155\x65", $aK->getAppName());
        if (!($aK->getSendIdTokenInSloRequest() && isset($vf["\151\x64\x5f\x74\157\153\x65\x6e"]))) {
            goto Ot;
        }
        $this->session->set("\x6d\x6f\x5f\x69\x64\x5f\x74\157\x6b\x65\156", $vf["\x69\144\x5f\164\157\x6b\x65\156"]);
        Ot:
        user_login_finalize($t4);
        $this->module_handler->invokeAll("\x6d\157\137\x70\x6f\163\164\137\x75\x73\145\162\x5f\154\x6f\x67\151\x6e", [&$t4, &$yi, $hV]);
        $this->module_handler->invokeAll("\x6d\x6f\137\157\x61\x75\164\150\137\x75\163\x65\x72\137\164\157\x6b\x65\x6e", [&$t4, &$vf, &$fO]);
        if (!($mn == 1 && !Utilities::check_for_redirect_to_user_profile_form($SS))) {
            goto cG;
        }
        Utilities::redirect_to_profile_form($t4->id());
        cG:
        $TK = new RedirectResponse($fO);
        $this->cacheKill();
        return $TK;
    }
    public function initializeTokenFlow()
    {
        $pI = Utilities::sanitizeRecursive($this->request->query->all());
        $YH = $pI["\x63\x6f\x64\x65"] ?? '';
        $hV = !empty($pI["\163\164\141\x74\x65"]) ? $pI["\163\x74\141\164\x65"] : $this->session->get("\157\x61\x75\164\x68\x32\163\164\141\164\x65");
        list($l0, $aK) = $this->validateState($hV);
        if (!($aK->getEnableGrantType() == "\x69\155\x70\x6c\151\x63\151\164")) {
            goto W0;
        }
        if (!empty($pI)) {
            goto rq;
        }
        echo "\74\x73\143\162\x69\x70\164\x20\x74\171\160\x65\75\x22\x74\145\x78\164\57\152\x61\x76\x61\163\143\x72\151\x70\x74\x22\76\15\12\40\x20\x20\x20\40\x20\x20\x20\40\x20\40\x20\x28\x66\x75\x6e\x63\x74\x69\157\x6e\50\x29\x20\x7b\xd\12\40\40\40\40\x20\x20\x20\x20\40\40\x20\40\40\x20\143\x6f\x6e\x73\x74\x20\150\141\163\x68\106\x72\141\x67\155\x65\156\164\x20\x3d\40\167\x69\156\x64\x6f\x77\x2e\x6c\x6f\x63\141\164\x69\x6f\x6e\56\150\141\163\x68\56\163\165\142\163\x74\x72\x69\x6e\x67\x28\61\51\73\xd\12\x20\40\40\40\x20\x20\40\x20\x20\x20\x20\40\40\x20\151\x66\x20\x28\150\141\x73\x68\x46\162\x61\x67\155\145\x6e\164\51\x20\173\15\xa\x20\40\40\40\x20\40\40\40\x20\40\40\40\40\x20\40\40\143\157\156\x73\164\x20\143\165\162\162\x65\x6e\x74\x50\141\164\150\x20\x3d\x20\167\x69\x6e\144\x6f\167\x2e\154\157\143\x61\x74\151\157\x6e\56\160\x72\x6f\164\x6f\143\x6f\154\40\53\40\x22\57\57\x22\x20\53\x20\167\151\156\144\x6f\167\56\154\157\x63\141\164\151\x6f\x6e\56\x68\157\163\x74\40\x2b\40\x77\151\156\144\x6f\167\56\154\x6f\143\x61\x74\x69\157\156\56\160\x61\164\x68\x6e\141\155\x65\73\xd\12\x20\x20\x20\40\40\40\40\40\40\40\40\x20\40\40\x20\40\x64\x6f\143\165\x6d\x65\156\164\56\x63\157\157\153\151\145\x20\75\x20\42\x6c\x6f\147\151\156\x5f\x71\165\x65\162\171\75\x22\40\x2b\x20\x65\x6e\143\x6f\144\145\x55\122\x49\103\x6f\155\x70\157\x6e\x65\x6e\164\x28\x68\x61\x73\150\106\x72\x61\x67\155\x65\x6e\164\x29\73\xd\12\x20\x20\x20\40\40\40\x20\x20\40\x20\40\40\40\40\x20\40\167\151\x6e\144\x6f\x77\56\x6c\x6f\143\141\x74\151\x6f\156\56\150\x72\x65\x66\40\75\40\x63\x75\x72\x72\145\x6e\164\x50\141\164\150\x20\53\40\x22\x3f\x22\40\x2b\x20\150\141\x73\150\x46\x72\x61\x67\155\x65\x6e\164\73\15\12\40\40\40\40\40\40\x20\x20\40\40\40\40\40\40\x7d\15\12\40\x20\x20\40\x20\x20\x20\x20\40\40\40\40\x7d\51\50\51\x3b\15\xa\40\x20\40\40\40\x20\x20\x20\x20\40\x3c\x2f\x73\143\x72\x69\160\x74\76";
        exit;
        rq:
        W0:
        $this->module_handler->invokeAll("\155\x6f\137\160\x72\145\x5f\141\x75\164\x68\x5f\162\x65\x73\x70\157\156\163\x65\x5f\x70\162\x6f\143\x65\163\163", [$pI]);
        if ($aK->getEnableGrantType() !== "\151\x6d\160\154\x69\x63\x69\164") {
            goto q2;
        }
        $QL = ImplicitGrant::validateToken($aK, $pI, $l0);
        $yi = $this->getresourceowner($aK->getUserInfoEp(), $QL, $l0);
        Utilities::save_tokens_in_cookie_and_session($pI, $l0);
        $tX = $this->flattenArray($yi);
        if (!$l0) {
            goto kO;
        }
        $this->buildTestConfigurationResponse($tX, $aK->getAppName());
        kO:
        $this->module_handler->invokeAll("\x6d\x6f\x5f\160\162\145\137\165\x73\x65\162\x5f\x6c\x6f\x61\x64", [&$yi, &$pI]);
        return $this->performSSOinDrupal($yi, $tX, $aK, $pI, $hV);
        goto zB;
        q2:
        if (!($aK->getEnableGrantType() !== "\x70\x61\x73\163\x77\157\162\144")) {
            goto yv;
        }
        $this->validateCode($YH, $l0, $pI, $hV);
        yv:
        return $this->fetchResourceDataAndPerformSSO($aK, $YH, $l0, $hV);
        zB:
    }
    public function miniOrangePerformSSOinDrupalByToken($dr, $DD)
    {
        $aK = $this->getCurrentProviderConfig(trim($DD));
        $nU = empty(array_filter(get_object_vars($aK)));
        $Bt = array_diff(["\x69\144\x5f\164\157\153\145\x6e", "\x61\143\143\145\163\163\137\164\157\x6b\145\x6e"], array_keys($dr));
        if (!($nU || !empty($Bt))) {
            goto Yv;
        }
        $T4 = $nU ? "\116\x6f\x20\111\104\x50\x27\x73\x20\x61\162\x65\x20\143\157\156\146\x69\x67\x75\x72\145\144\40\x77\151\164\x68\40\164\x68\x65\x20\x6e\141\155\x65\40\47{$DD}\x27\x2e" : '';
        if (empty($Bt)) {
            goto Vr;
        }
        $T4 .= ($T4 ? "\x20" : '') . "\x54\x6f\153\x65\x6e\x20\x64\141\x74\x61\40\163\150\x6f\165\154\144\40\143\x6f\156\x74\x61\151\156\x20\x76\x61\154\x75\145\x73\x20\146\157\162\40\142\x61\163\151\143\x20\146\151\145\154\x64\163\40\151\156\143\154\x75\x64\151\x6e\147\40\50" . implode("\x2c\40", $Bt) . "\51\40\x74\157\40\160\145\162\x66\157\162\155\40\154\157\147\151\x6e\40\157\x70\145\162\141\x74\x69\157\156\56";
        Vr:
        Utilities::anonymousRedirect('', $T4, "\123\157\155\145\x74\150\x69\156\147\x20\167\x65\156\x74\40\x77\162\157\x6e\147\x2c\40\120\154\145\141\163\145\x20\143\157\156\x74\141\x63\x74\40\x74\x68\x65\x20\x73\151\x74\x65\x20\x61\x64\155\x69\156\151\163\x74\162\x61\164\157\162\x2e");
        Yv:
        return $this->fetchResourceDataAndPerformSSO($aK, '', false, '', true, $dr);
    }
    private function getResourceOwnerGroupInfo(ClientConfig $aK, $Qe, mixed $l0, mixed $yi) : mixed
    {
        $tJ = $this->oauth_config->get("\155\151\156\x69\x6f\x72\141\x6e\147\145\x5f\157\141\x75\x74\150\x5f\143\x6c\151\x65\x6e\x74\x5f\x67\162\x6f\165\x70\137\x69\156\146\157\137\x65\x70\137" . $aK->getAppName());
        if (empty($tJ)) {
            goto FI;
        }
        $zz = Utilities::getGroupsInfo($tJ, $Qe, $l0);
        $zz = !empty($zz) ? $zz : [];
        $yi = array_merge($yi, $zz);
        FI:
        return $yi;
    }
}
