<?php


namespace Drupal\miniorange_saml\Controller;

use Drupal\Core\Url;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\miniorange_saml\MiniorangeSAMLCustomer;
use Drupal\miniorange_saml\MiniorangeSAMLIDP;
use Drupal\user\Entity\User;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Form\FormBuilder;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\miniorange_saml\Utilities;
use Drupal\miniorange_saml\MiniOrangeAcs;
use Drupal\miniorange_saml\AESEncryption;
use Drupal\Core\Controller\ControllerBase;
use Drupal\miniorange_saml\XMLSecurityKey;
use Drupal\miniorange_saml\XMLSecurityDSig;
use Drupal\Core\Ajax\OpenModalDialogCommand;
use Drupal\taxonomy\Entity\Term;
use Exception;
use http\Env\Request;
use Symfony\Component\HttpFoundation\Response;
use Drupal\miniorange_saml\MiniOrangeAuthnRequest;
use Drupal\miniorange_saml\MiniorangeSAMLConstants;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\miniorange_saml\HigherUtilities;
use DOMDocument;
use Drupal\miniorange_saml\SAML2_Assertion;
class miniorange_samlController extends ControllerBase
{
    protected $formBuilder;
    public function __construct(FormBuilder $XP)
    {
        $this->formBuilder = $XP;
    }
    public static function saml_login($vr = '', $A3 = '', $Vn = NULL)
    {
        $Vn = $Vn ?? \Drupal::service("\143\x75\162\x72\145\156\x74\137\162\x6f\x75\x74\x65\137\x6d\141\x74\x63\x68")->getParameter("\151\x64\160");
        global $base_url;
        $p_ = new MiniorangeSAMLIDP();
        Utilities::moSamlAddLogs("\x53\x41\115\x4c\40\x53\x53\x4f\40\x69\156\151\164\151\141\164\x65\x64");
        if ($Vn == null) {
            goto um;
        }
        $cS = $p_->sqlQueryWithWhereClause("\151\x64", "\155\157\x5f\163\x70\x5f\x69\x64\x70\137\156\x61\x6d\145", $Vn)[0]->id;
        goto f1;
        um:
        $XC = \Drupal::config("\155\x69\156\151\x6f\162\141\156\x67\x65\137\163\141\155\154\x2e\x73\145\164\x74\x69\156\x67\x73")->get("\155\151\x6e\x69\x6f\162\x61\x6e\147\x65\x5f\163\141\155\154\137\x64\145\x66\x61\x75\x6c\x74\x5f\151\x64\160\137\x69\156\x64\145\170");
        if (sizeof($p_->getIdps()) > 0) {
            goto fw;
        }
        $Op = $base_url . "\57\165\x73\x65\x72\57\154\157\x67\151\x6e";
        $wy = new RedirectResponse($Op);
        $wy->send();
        \Drupal::messenger()->addError(t("\116\x6f\40\111\x44\120\40\x63\157\156\146\151\x67\165\162\145\x64\x20\171\x65\x74\x2c\40\120\154\145\141\163\x65\x20\x63\x6f\x6e\x66\151\147\165\162\x65\40\111\104\120\x20\x74\157\40\160\145\162\x66\157\162\155\x20\x53\x53\x4f\x2e"));
        goto hI;
        fw:
        $Rw = $p_->getIdps()[$XC];
        $cS = $p_->sqlQueryWithWhereClause("\x69\x64", "\155\x6f\x5f\163\160\137\151\144\160\x5f\156\x61\x6d\145", $Rw)[0]->id;
        hI:
        f1:
        if (!is_null($cS)) {
            goto nv;
        }
        $XC = \Drupal::config("\x6d\x69\156\x69\x6f\162\x61\156\x67\x65\137\163\141\x6d\154\x2e\x73\145\x74\x74\x69\156\147\163")->get("\x6d\x69\x6e\x69\x6f\162\141\156\147\x65\137\163\141\x6d\x6c\x5f\144\145\x66\141\x75\154\164\x5f\x69\x64\x70\x5f\x69\156\144\x65\x78");
        if (sizeof($p_->getIdps()) > 0) {
            goto Cy;
        }
        $Op = $base_url . "\57\x75\163\x65\x72\x2f\154\x6f\147\151\x6e";
        $wy = new RedirectResponse($Op);
        $wy->send();
        \Drupal::messenger()->addError(t("\x4e\157\40\x49\x44\120\x20\143\157\156\x66\x69\x67\x75\x72\145\x64\x20\171\x65\164\x2c\40\x50\154\145\x61\163\x65\x20\143\157\x6e\x66\151\147\x75\162\145\x20\111\x44\x50\40\164\x6f\x20\x70\145\x72\x66\157\162\x6d\40\123\123\x4f\56"));
        goto eC;
        Cy:
        $Rw = $p_->getIdps()[$XC];
        $cS = $p_->sqlQueryWithWhereClause("\x69\144", "\x6d\x6f\137\163\160\x5f\151\144\x70\137\156\x61\155\x65", $Rw)[0]->id;
        eC:
        nv:
        $ke = new MiniorangeSAMLIDP($cS);
        $bg = \Drupal::config("\155\x69\156\x69\x6f\x72\x61\156\x67\145\137\163\141\x6d\x6c\x2e\x73\x65\164\x74\151\156\x67\x73");
        if (!(!$ke->getMoSpEnableLoginWithSaml() && strcasecmp($A3, "\164\x65\163\x74\126\141\x6c\x69\144\x61\164\x65") != 0)) {
            goto K9;
        }
        $Y1 = "\x43\141\156\x20\x6e\x6f\164\x20\x69\156\151\x74\x69\141\164\x65\40\x53\x53\117\56";
        $m4 = '';
        $j_ = "\123\x53\x4f\40\151\163\40\x6e\x6f\164\40\x65\x6e\x61\142\154\145\x64\x2e";
        Utilities::showErrorMessage($Y1, $m4, $j_, TRUE);
        return new Response();
        K9:
        \Drupal::service("\x70\141\147\x65\x5f\143\x61\x63\150\145\x5f\x6b\x69\154\x6c\x5f\x73\x77\x69\x74\143\150")->trigger();
        $XG = $bg->get("\155\x69\156\151\157\162\x61\x6e\147\x65\137\x73\141\155\154\x5f\x64\145\x66\x61\165\x6c\x74\x5f\162\145\x6c\141\171\x73\x74\141\x74\x65");
        $hI = $ke->getMoSpSignSsoAndSloRequest();
        $lU = $ke->getMoSpSignAlgorithm();
        $R5 = $ke->getMoSpSsoBindingType();
        $yG = self::getDestinationParameter();
        if (empty($A3)) {
            goto QX;
        }
        $yG = $A3;
        QX:
        if (!empty($yG)) {
            goto TE;
        }
        $yG = $XG;
        TE:
        if (!empty($yG)) {
            goto mZ;
        }
        $yG = $vr;
        mZ:
        if (!(empty($yG) && isset($_SERVER["\110\124\x54\x50\x5f\x52\x45\106\x45\x52\105\x52"]))) {
            goto fW;
        }
        $yG = $_SERVER["\110\x54\x54\x50\x5f\x52\105\106\105\122\x45\122"];
        fW:
        if (!empty($yG)) {
            goto qi;
        }
        $yG = Utilities::getBaseUrl();
        qi:
        if (!($yG != "\x74\x65\x73\164\x56\141\154\151\x64\x61\x74\145" && $yG != "\x64\151\x73\x70\x6c\141\x79\123\141\x6d\154\122\x65\163\160\x6f\x6e\163\x65")) {
            goto KA;
        }
        $yG = $yG . "\57\x61\160\x70\75" . urlencode($ke->getMoSpIdpName() ?? '');
        KA:
        \Drupal::moduleHandler()->invokeAll("\147\x65\164\137\x75\160\144\x61\x74\x65\144\137\x72\x65\154\141\171\x53\164\141\164\145", [$_GET, &$yG]);
        $ZR = Utilities::getAcsUrl();
        $PM = $ke->getMoSpLoginUrl();
        $b8 = $ke->getMoSpNameidFormat();
        $tF = new MiniOrangeAuthnRequest();
        Utilities::moSamlAddLogs("\x53\145\x6e\144\x69\156\x67\x20\x53\101\115\114\40\x72\x65\161\x75\x65\x73\x74\x20\164\x6f\x20\x74\150\145\40\x49\x64\120", ["\151\144\160" => $ke->getMoSpIdpName()]);
        $tF->initiateLogin($ZR, $PM, Utilities::getIssuer(), $yG, $b8, $R5, $hI, $lU);
        return new Response();
    }
    public static function create(ContainerInterface $S2)
    {
        return new static($S2->get("\146\x6f\162\155\137\x62\165\151\154\x64\145\162"));
    }
    public function saml_response()
    {
        global $base_url;
        global $Fr;
        $jg = \Drupal::request()->query->get("\x53\101\x4d\114\x52\145\x73\x70\157\156\x73\145");
        if (isset($jg)) {
            goto oo;
        }
        $cS = HigherUtilities::getIdpId();
        $p_ = new MiniorangeSAMLIDP($cS);
        $bg = \Drupal::config("\x6d\151\x6e\x69\x6f\162\x61\156\147\x65\x5f\x73\141\x6d\x6c\56\163\x65\x74\164\x69\x6e\x67\163");
        $wE = !empty($p_->getMoSamlCustomAttrsMapArr()) ? json_decode($p_->getMoSamlCustomAttrsMapArr(), TRUE) : [];
        $Av = !empty($p_->getMoSamlRoleMappingArr()) ? json_decode($p_->getMoSamlRoleMappingArr(), TRUE) : [];
        if (empty($Av)) {
            goto m9;
        }
        $M8 = array();
        foreach ($Av as $h4) {
            $M8[$h4["\x73\x70\x5f\162\x6f\154\x65"]] = $h4["\151\x64\160\137\x72\x6f\x6c\x65"];
            RN:
        }
        h0:
        $Av = $M8;
        m9:
        $qB = new MiniOrangeAcs();
        $fi = $bg->get("\155\151\x6e\x6f\x72\141\156\147\145\137\163\x61\x6d\154\x5f\x63\x75\x73\164\x6f\155\x65\x72\137\141\144\155\151\156\137\x66\162\141\x75\x64\137\143\x68\x65\x63\x6b");
        $oI = $bg->get("\x6d\151\156\151\157\x72\x61\156\x67\145\x5f\163\141\x6d\x6c\137\x63\x75\x73\x74\x6f\x6d\145\x72\137\x61\x64\x6d\x69\x6e\137\x74\x6f\x6b\145\156");
        $VB = $bg->get("\155\x69\156\x69\157\x72\141\x6e\x67\x65\137\x73\141\155\x6c\x5f\x63\x75\163\x74\157\155\145\162\x5f\141\x64\155\151\156\x5f\145\x6d\141\151\x6c");
        $tL = \Drupal::request()->server->get("\x44\117\x43\x55\115\105\x4e\124\x5f\x52\x4f\x4f\x54") . $Fr;
        $bO = trim($base_url, "\x2f");
        if (preg_match("\43\x5e\x68\x74\x74\x70\x28\x73\51\x3f\72\x2f\x2f\43", $bO)) {
            goto E7;
        }
        $bO = "\x68\164\164\x70\x3a\x2f\x2f" . $bO;
        E7:
        $W_ = parse_url($bO);
        $ka = isset($W_["\x70\141\164\x68"]) ? $W_["\160\x61\x74\x68"] : '';
        $VA = preg_replace("\x2f\136\167\167\x77\x5c\56\57", '', $W_["\150\157\x73\164"] . $ka);
        $TR = $tL . $VA;
        $tu = $bg->get("\x6d\x69\x6e\151\157\162\141\x6e\x67\x65\x5f\163\x61\155\x6c\137\x69\x73\115\x75\x6c\164\x69\x53\151\x74\x65\x50\154\165\147\x69\x6e\122\145\161\165\x65\163\164\x65\x64") == true;
        if (($tu || $TR == AESEncryption::decrypt_data($fi, $oI) || $TR == AESEncryption::decrypt_data($fi, $oI, "\101\105\123\x2d\61\x32\70\x2d\105\x43\102")) && $VB != null && $VB != '') {
            goto nc;
        }
        if ($VB != null && $VB != '') {
            goto Lw;
        }
        if (!($VB == null || $VB == '')) {
            goto PE;
        }
        $Y1 = "\x59\157\165\40\141\162\145\x20\156\x6f\164\x20\154\157\x67\147\145\x64\x20\151\156\x2e";
        $m4 = "\x50\x6c\145\x61\163\145\40\154\x6f\x67\151\156\40\x66\151\x72\x73\x74\40\164\x6f\x20\141\143\164\151\166\x61\164\x65\40\x73\151\156\147\154\145\40\x73\x69\x67\x6e\x20\157\156\56";
        $j_ = "\x4d\x61\153\x65\x20\163\165\x72\145\x20\x79\x6f\165\40\150\141\x76\x65\40\154\157\147\147\x65\x64\x20\x69\156\x2f\x20\122\145\147\x69\x73\x74\x65\162\40\151\x6e\40\164\x6f\x20\x6d\157\x64\x75\x6c\145\56";
        Utilities::showErrorMessage($Y1, $m4, $j_);
        PE:
        goto KE;
        Lw:
        if (isset($_POST["\122\x65\154\x61\171\123\164\141\x74\x65"]) && $_POST["\x52\145\x6c\141\171\123\164\141\164\x65"] == "\x74\145\x73\164\x56\x61\x6c\x69\144\x61\164\x65") {
            goto ZZ;
        }
        $Y1 = "\x57\145\40\x63\157\165\x6c\144\40\x6e\x6f\x74\x20\x73\151\x67\156\40\171\157\165\x20\151\156\x2e";
        $m4 = "\x50\x6c\x65\x61\163\145\40\103\157\x6e\x74\141\143\164\40\171\157\x75\162\x20\141\144\155\151\x6e\151\x73\x74\x72\x61\x74\x6f\162\56";
        Utilities::showErrorMessage($Y1, $m4, "\55");
        goto Uo;
        ZZ:
        $Y1 = "\x4c\151\143\x65\156\x73\x65\x20\x6b\x65\171\40\171\157\x75\40\150\141\166\x65\40\x65\156\x74\x65\162\145\x64\x20\x68\x61\x73\40\141\x6c\162\x65\141\x64\x79\x20\142\x65\145\156\40\x75\x73\145\x64\x2e";
        $m4 = "\120\154\x65\x61\163\145\x20\145\156\x74\x65\162\40\x61\40\153\145\171\40\167\150\x69\143\x68\40\x68\141\x73\x20\156\x6f\x74\x20\142\x65\x65\156\40\x75\163\x65\144\x20\142\145\x66\157\x72\x65\x20\157\x6e\40\x61\156\x79\40\157\x74\150\x65\x72\x20\151\156\x73\x74\x61\156\x63\145\x20\157\162\40\x69\x66\x20\171\x6f\165\x20\150\141\166\145\x20\x65\170\141\165\163\164\145\144\40\141\154\154\40\171\x6f\165\x72\x20\153\145\x79\163\40\164\150\145\156\x20\x62\x75\x79\x20\155\157\162\145\x20\154\x69\143\145\156\163\x65\x20\x66\162\157\155\40\x4c\x69\x63\x65\156\x73\x69\156\x67\56";
        Utilities::showErrorMessage($Y1, $m4, "\x2d");
        Uo:
        KE:
        goto Xt;
        nc:
        $Ty = $p_->getMoSpIdpIssuer();
        $KJ = $qB->processSamlResponse($cS, $_POST, $wE, $Av);
        $wy = $KJ["\162\x65\163\x70\157\156\163\145"];
        $JK = $KJ["\162\145\163\157\x75\x72\143\x65\x73"];
        Xt:
        if (!(MiniorangeSAMLConstants::PLUGIN_VERSION == MiniorangeSAMLConstants::ENTERPRISE_VERSION && \Drupal\miniorange_saml\HigherUtilities::Is_Restricted_Domain($wy["\x65\155\141\x69\x6c"]) === TRUE)) {
            goto Wn;
        }
        $Y1 = "\131\157\x75\40\x61\162\145\40\x6e\x6f\164\x20\x61\x6c\154\x6f\x77\145\x64\x20\164\x6f\x20\154\157\x67\151\156\40";
        $m4 = "\120\154\x65\x61\x73\145\x20\103\x6f\156\164\x61\x63\164\x20\171\x6f\x75\162\40\x61\x64\x6d\151\156\151\163\x74\162\141\x74\x6f\162\56";
        $j_ = "\x59\x6f\x75\162\x20\144\x6f\x6d\x61\x69\156\40\155\141\171\x20\x62\145\x20\x62\x6c\x6f\x63\x6b\145\x64\40\x62\171\40\x61\144\x6d\151\x6e";
        Utilities::showErrorMessage($Y1, $m4, $j_);
        Wn:
        $k7 = $bg->get("\x6d\151\x6e\x69\157\x72\141\x6e\147\145\x5f\x73\141\155\154\137\154\x6f\141\x64\x5f\165\163\145\162\137\142\x79");
        if ($k7 == "\x55\x73\145\x72\156\141\155\x65") {
            goto Cl;
        }
        $uh = \user_load_by_mail($wy["\x65\x6d\141\151\154"]);
        goto lR;
        Cl:
        $uh = \user_load_by_name($wy["\x75\163\145\x72\x6e\141\x6d\x65"]);
        lR:
        $sy = 0;
        if (!($uh == NULL)) {
            goto uZ;
        }
        $zT = $bg->get("\x6d\x69\x6e\x69\x6f\x72\141\156\x67\145\137\x73\141\155\154\x5f\x64\151\x73\x61\142\x6c\145\x5f\x61\x75\164\x6f\x63\162\145\141\x74\145\137\165\x73\145\162\x73");
        if ($zT) {
            goto yK;
        }
        if (!empty($wy["\x75\x73\x65\162\x6e\141\155\x65"])) {
            goto cD;
        }
        Utilities::showErrorMessage(t("\x54\x68\145\x20\x75\163\x65\x72\156\x61\x6d\145\40\151\163\40\x65\155\x70\164\x79\x20\167\150\151\x6c\145\x20\143\162\145\141\164\x69\156\x67\40\x61\x20\x6e\145\167\x20\165\163\x65\x72\56"), t("\120\x6c\x65\x61\163\145\40\103\x6f\x6e\x74\x61\x63\x74\40\x79\x6f\165\x72\x20\x61\144\x6d\x69\156\151\163\164\162\141\x74\157\162\56"), t("\x55\163\x65\162\40\143\x72\145\x61\x74\151\x6f\x6e\40\151\163\x20\x6e\x6f\x74\x20\141\154\154\157\167\145\144\40\146\x6f\162\x20\141\156\x20\x65\x6d\x70\164\171\40\165\163\x65\x72\156\141\155\x65\56"));
        cD:
        $jK = \Drupal::service("\160\141\x73\x73\167\157\162\144\137\147\x65\156\145\x72\x61\164\x6f\162")->generate(8);
        $I_ = $p_->getMoSamlDefaultRole();
        $A5 = ["\156\x61\x6d\145" => $wy["\165\x73\145\x72\156\x61\x6d\x65"], "\155\141\x69\154" => $wy["\145\155\141\151\154"], "\x70\141\163\163" => $jK, "\163\x74\x61\x74\165\x73" => 1];
        $uh = User::create($A5);
        $uh->save();
        if (!($I_ != "\x61\165\164\150\145\156\x74\151\143\x61\x74\145\144" && $p_->getMoSamlEnableRolemapping())) {
            goto GU;
        }
        $uh->addRole($I_);
        $uh->save();
        GU:
        goto C5;
        yK:
        $Y1 = "\x41\x63\x63\x6f\x75\x6e\164\40\x64\x6f\x65\163\40\x6e\x6f\164\x20\145\170\151\163\164\40\167\151\x74\x68\40\x79\157\165\x72\x20\x75\x73\x65\162\x6e\x61\155\145\56";
        $m4 = "\120\154\145\x61\x73\x65\40\103\157\x6e\x74\141\143\x74\x20\171\x6f\165\x72\x20\x61\x64\155\151\x6e\151\x73\x74\x72\x61\x74\x6f\x72\x2e";
        $j_ = "\x41\165\164\157\x20\143\x72\x65\x61\x74\151\x6f\x6e\40\x6f\146\40\x75\x73\x65\x72\x20\151\163\x20\x6e\x6f\164\40\141\154\x6c\157\x77\x65\144\x20\151\x66\x20\x75\x73\145\162\x20\144\x6f\145\163\x20\x6e\x6f\x74\40\145\170\151\163\164\56";
        Utilities::showErrorMessage($Y1, $m4, $j_);
        C5:
        uZ:
        $nQ = $wy["\x69\163\163\x75\145\162"];
        $sx = array();
        $sx = $wy["\143\x75\x73\x74\x6f\155\106\x69\145\x6c\144\x41\164\x74\x72\x69\x62\165\164\145\x73"];
        $dj = $wy["\143\165\163\164\157\155\106\151\x65\x6c\x64\123\x65\x70\x61\162\x61\164\x6f\x72"];
        $uh = User::load($uh->id());
        foreach ($sx as $Bl => $h4) {
            $y3 = $uh->get($Bl);
            $rx = $y3->getFieldDefinition();
            $j0 = $rx->getFieldStorageDefinition();
            if ($j0->getType() === "\x65\156\x74\151\164\171\137\x72\145\x66\145\x72\x65\x6e\x63\145") {
                goto s8;
            }
            if (Utilities::isMultiple($Bl) && !is_null($dj[$Bl])) {
                goto Yz;
            }
            if (!($Bl != "\x6e\x61\155\x65" && $Bl != "\155\x61\151\x6c" && self::isBooleanField($Bl))) {
                goto Og;
            }
            $h4 = filter_var($h4, FILTER_VALIDATE_BOOLEAN);
            Og:
            $Kh = [$h4];
            goto no;
            Yz:
            $Kh = explode($dj[$Bl], $h4);
            no:
            $uh->get($Bl)->setValue($Kh);
            $uh->save();
            goto bL;
            s8:
            $bN = $j0->getSetting("\164\141\162\147\x65\x74\x5f\x74\171\160\145");
            $Tg = $rx->getSetting("\150\x61\x6e\144\x6c\x65\x72\137\163\x65\x74\164\151\x6e\x67\x73");
            $Qc = \Drupal::entityTypeManager()->getStorage($bN)->loadMultiple(NULL);
            if (!isset($Tg["\164\141\162\147\145\164\x5f\142\165\156\x64\154\145\x73"])) {
                goto Ev;
            }
            if (Utilities::isMultiple($Bl) && !empty($dj[$Bl])) {
                goto gA;
            }
            $Kh = array($h4);
            goto A8;
            gA:
            $Kh = explode($dj[$Bl], $h4);
            A8:
            $LR = [];
            $Ti = [];
            foreach ($Kh as $h4) {
                $Qc = \Drupal::entityTypeManager()->getStorage($bN)->loadByProperties(["\156\x61\155\x65" => $h4]);
                $Cz = false;
                foreach ($Qc as $ev) {
                    if (!in_array($ev->bundle(), $Tg["\164\x61\x72\x67\x65\x74\137\x62\x75\x6e\144\x6c\x65\x73"])) {
                        goto eb;
                    }
                    $LR[] = $ev->id();
                    $Cz = true;
                    eb:
                    YN:
                }
                Yk:
                if ($Cz) {
                    goto w_;
                }
                $Ti[] = $h4;
                w_:
                Ep:
            }
            mY:
            $q0 = isset($Tg["\x61\x75\x74\157\137\x63\162\145\141\164\x65"]) ? $Tg["\x61\165\x74\157\x5f\143\162\x65\x61\x74\x65"] : false;
            $RA = isset($Tg["\x61\165\164\157\x5f\x63\162\x65\x61\164\x65\x5f\x62\165\156\x64\154\145"]) ? $Tg["\x61\x75\164\157\137\x63\162\x65\x61\164\x65\x5f\142\x75\x6e\x64\x6c\145"] : '';
            if (!($q0 && $bN == "\x74\141\170\157\x6e\x6f\155\x79\137\164\145\162\155")) {
                goto es;
            }
            foreach ($Ti as $Tl) {
                $Ql = Term::create(["\x6e\x61\155\x65" => $Tl, "\x76\151\144" => $RA]);
                $Ql->save();
                $LR[] = $Ql->id();
                wi:
            }
            ZU:
            es:
            $y3->setValue($LR);
            $uh->save();
            Ev:
            bL:
            zV:
        }
        PI:
        if (!(!is_null($uh) && $p_->getMoSamlEnableRolemapping())) {
            goto hv;
        }
        $SV = $wy["\x63\165\x73\x74\x6f\155\106\151\x65\154\x64\122\x6f\154\x65\163"];
        $sX = $p_->getMoSamlRoleAttrSeperator();
        if (!(!empty($sX) && str_contains($SV[0], $sX))) {
            goto t6;
        }
        $SV[0] = self::removeBracketsForRoleMapping($SV[0]);
        $SV = explode($sX, $SV[0]);
        t6:
        $GM = $p_->getMoSamlDisableRoleUpdate();
        $H9 = $uh->getRoles();
        if ($GM) {
            goto aH;
        }
        foreach ($H9 as $Bl => $h4) {
            if (in_array($h4, array_keys($Av))) {
                goto dx;
            }
            if (!($h4 != $p_->getMoSamlDefaultRole())) {
                goto tk;
            }
            $uh->removeRole($h4);
            $uh->save();
            tk:
            dx:
            cl:
        }
        sX:
        aH:
        foreach ($Av as $Bl => $h4) {
            $nj = FALSE;
            $YY = explode("\73", $h4);
            foreach ($YY as $yk => $WJ) {
                if (!(is_array($SV) && in_array($WJ, $SV))) {
                    goto yt;
                }
                $nj = TRUE;
                yt:
                fu:
            }
            XL:
            if ($nj && $Bl != "\x61\x75\x74\150\145\x6e\164\x69\143\141\x74\145\144") {
                goto jl;
            }
            if (!$GM) {
                goto KY;
            }
            goto lN;
            jl:
            $uh->addRole($Bl);
            $uh->save();
            goto lN;
            KY:
            $uh->removeRole($Bl);
            $uh->save();
            lN:
            rQ:
        }
        Pd:
        hv:
        \Drupal::moduleHandler()->invokeAll("\143\x75\x73\x74\x6f\x6d\x5f\163\x73\157\x5f\155\x61\160\160\x69\x6e\147", [$uh, $wy["\x72\x65\x63\x65\151\x76\145\144\137\141\x74\164\x72\151\142\165\x74\x65\163"], $nQ]);
        $nn = $p_->getMoSamlEnableProfileMapping();
        if (!(MiniorangeSAMLConstants::PLUGIN_VERSION == MiniorangeSAMLConstants::ENTERPRISE_VERSION && $nn)) {
            goto Sv;
        }
        HigherUtilities::profileFieldMapping($uh, $JK);
        Sv:
        if (!$uh->isBlocked()) {
            goto ch;
        }
        $Y1 = "\125\x73\145\x72\x20\x42\x6c\157\x63\x6b\145\144\40\102\x79\40\x41\144\x6d\151\x6e\151\x73\x74\162\141\x74\157\x72\x2e";
        $m4 = "\120\154\x65\x61\x73\145\x20\103\157\156\x74\x61\x63\x74\40\171\157\165\162\40\x61\144\x6d\x69\156\x69\x73\x74\162\141\164\157\162\56";
        $j_ = "\x54\x68\151\x73\x20\x75\x73\145\162\x20\141\x63\143\x6f\x75\x6e\164\x20\151\x73\x20\x6e\x6f\164\40\141\x6c\x6c\157\x77\145\x64\x20\164\157\40\154\x6f\x67\151\156\56";
        Utilities::showErrorMessage($Y1, $m4, $j_);
        return new Response();
        goto Gu;
        ch:
        if (!(array_key_exists("\162\145\x6c\141\x79\x5f\163\164\141\x74\x65", $wy) && !empty($wy["\x72\x65\154\141\x79\x5f\163\164\141\x74\x65"]))) {
            goto Im;
        }
        $r1 = $wy["\162\145\154\141\171\x5f\x73\164\x61\164\x65"];
        Im:
        $wg = Utilities::getBaseUrl();
        if (!(empty($r1) || $r1 == "\57")) {
            goto hN;
        }
        $r1 = $wg;
        hN:
        $_SESSION["\x73\145\163\x73\x69\157\156\x49\156\x64\145\x78"] = $wy["\163\145\x73\163\x69\157\156\111\x6e\x64\x65\x78"];
        $_SESSION["\x4e\141\155\145\111\x44"] = $wy["\116\141\155\x65\111\104"];
        $_SESSION["\x6d\157\137\163\141\x6d\154"]["\154\x6f\x67\147\x65\x64\x5f\x69\x6e\x5f\x77\151\x74\x68\x5f\151\x64\x70"] = TRUE;
        $_SESSION["\x6d\157\x5f\163\141\155\x6c"]["\151\x64\160\x5f\145\x6e\x74\x69\164\x79\137\151\x64"] = $p_->getMoSpIdpIssuer();
        if (!empty($wy["\116\141\155\145\111\x44"])) {
            goto IH;
        }
        goto mE;
        IH:
        $QU = \Drupal::service("\155\x69\x6e\151\x6f\x72\141\x6e\x67\145\137\163\x61\x6d\154\56\163\x61\155\x6c\137\x6e\x61\155\145\x5f\151\144\x5f\163\x65\162\166\151\143\x65");
        $tl = $QU->storeNameID($uh->id(), $wy["\x4e\x61\x6d\x65\111\x44"], $p_->getMoSpIdpIssuer(), $wy["\163\x65\x73\x73\151\x6f\156\111\x6e\x64\x65\x78"] ?? null);
        if ($tl) {
            goto ia;
        }
        goto bu;
        ia:
        bu:
        mE:
        if (!$bg->get("\x6d\x69\156\x69\157\162\141\x6e\x67\x65\x5f\163\141\x6d\x6c\x5f\x65\156\x61\x62\x6c\145\137\x32\x66\x61\137\x61\146\x74\145\x72\137\163\x73\157")) {
            goto fb;
        }
        Utilities::moSamlAddLogs("\62\x46\x41\x20\150\x6f\157\x6b\40\151\156\x76\157\153\145\x64\40\141\146\x74\x65\162\x20\123\x53\117");
        \Drupal::moduleHandler()->invokeAll("\151\156\x76\x6f\x6b\x65\137\155\151\156\151\157\162\141\x6e\x67\145\x5f\62\146\x61\x5f\142\145\x66\157\x72\x65\x5f\154\157\x67\x69\x6e", [$uh]);
        fb:
        \Drupal::moduleHandler()->invokeAll("\155\x69\x6e\x69\157\162\141\156\x67\145\x5f\x73\x61\155\x6c\137\x69\x64\x70\x5f\x72\145\x73\157\x75\x72\143\145\x73", [$uh, $JK]);
        user_login_finalize($uh);
        \Drupal::moduleHandler()->invokeAll("\x63\165\x73\164\157\x6d\137\154\157\147\x69\156", [User::load(\Drupal::currentUser()->id())]);
        Utilities::moSamlAddLogs(\t("\150\x6f\157\153\137\x63\x75\163\164\157\x6d\x5f\x6c\157\147\x69\156\40\151\156\166\x6f\153\145\144\40\x73\165\143\143\x65\163\163\146\x75\x6c\154\171"));
        Utilities::moSamlAddLogs(\t("\125\163\x65\x72\x20\x25\x75\x73\x65\x72\x20\x6c\x6f\147\147\x65\144\40\151\156\40\x73\165\x63\143\x65\163\163\146\x75\154\154\171", ["\x25\165\x73\x65\x72" => $uh->getDisplayName()]));
        if (!$bg->get("\x6d\151\x6e\151\x6f\x72\141\x6e\x67\x65\x5f\163\x61\x6d\154\x5f\x72\145\x73\x74\x72\151\x63\x74\x5f\x72\x65\144\x69\162\145\x63\164\x5f\157\165\x74\x73\x69\144\145\137\144\x6f\x6d\141\x69\156")) {
            goto I6;
        }
        $YW = parse_url($r1);
        $Gi = parse_url($wg);
        $qW = $Gi["\150\157\x73\x74"] ?? FALSE;
        $kU = $YW["\150\x6f\163\164"] ?? FALSE;
        if (!($kU !== FALSE && $qW !== $kU)) {
            goto lz;
        }
        $Q6 = $r1;
        $r1 = $wg;
        $Wh = $bg->get("\x6d\x69\156\151\x6f\162\x61\156\x67\x65\137\163\x61\x6d\154\x5f\x77\x68\151\x74\145\154\x69\x73\164\x5f\144\x6f\x6d\141\151\156\x73");
        $RQ = explode("\73", $Wh);
        foreach ($RQ as $Ss) {
            if (!($Ss == '' or $Ss == "\x2f")) {
                goto dh;
            }
            goto Hf;
            dh:
            if (!(strpos($kU, trim($Ss)) !== false)) {
                goto qT;
            }
            $r1 = $Q6;
            goto RF;
            qT:
            Hf:
        }
        RF:
        lz:
        I6:
        \Drupal::moduleHandler()->invokeAll("\150\x65\141\x64\x6c\145\x73\x73\x5f\163\x73\x6f\x5f\162\x65\144\x69\162\145\x63\x74", [$uh, $r1]);
        $wy = new RedirectResponse($r1);
        $vH = \Drupal::request();
        $vH->getSession()->save();
        $wy->prepare($vH);
        \Drupal::service("\x6b\x65\x72\156\x65\x6c")->terminate($vH, $wy);
        \Drupal::moduleHandler()->invokeAll("\x69\156\x69\x74\x69\141\164\x65\x5f\x68\145\x61\x64\x6c\145\x73\163\x5f\163\x73\x6f\x5f\162\145\x64\x69\x72\x65\x63\x74", [$uh, $r1]);
        $wy->send();
        exit;
        return new Response();
        Gu:
        goto Km;
        oo:
        $vH = \Drupal::request();
        $vH->getSession()->clear();
        $wy = new RedirectResponse(Utilities::getBaseUrl());
        $wy->send();
        return new Response();
        Km:
        return new Response();
    }
    static function saml_logout()
    {
        $kZ = \Drupal::request()->query->all();
        $Ew = Utilities::getBaseUrl();
        $Ir = Utilities::getRedirectUrAfterLogout($kZ["\x70\157\163\164\137\154\157\147\157\x75\164\x5f\x72\145\x64\151\x72\145\143\164\x5f\165\x72\151"] ?? $kZ["\x52\x65\154\x61\171\x53\164\x61\x74\145"] ?? $Ew);
        Utilities::moSamlAddLogs("\x53\101\115\x4c\x20\114\x6f\x67\157\165\164\x3a\x20\x53\164\x61\162\164\x69\156\147\40\154\157\147\x6f\165\164\40\160\x72\x6f\143\145\163\163\x20\x66\x72\157\x6d\40\125\122\114", ["\x75\162\x6c" => \Drupal::request()->getUri()]);
        if (isset($_REQUEST["\x53\x41\115\114\x52\x65\x71\x75\x65\x73\x74"]) && !empty($_REQUEST["\x53\101\115\x4c\x52\145\x71\x75\145\x73\x74"])) {
            goto BA;
        }
        Utilities::moSamlAddLogs("\123\101\x4d\114\x20\x4c\157\147\x6f\x75\164\72\40\116\157\40\x53\101\115\x4c\122\x65\x71\165\145\x73\164\x20\160\141\x72\141\155\145\164\x65\x72\40\146\157\165\x6e\144\x2c\x20\160\x72\157\x63\x65\145\144\151\156\147\40\x77\x69\x74\150\40\x72\145\147\x75\154\x61\x72\x20\x6c\157\x67\x6f\x75\164");
        goto iv;
        BA:
        Utilities::moSamlAddLogs("\x53\101\x4d\x4c\40\114\x6f\147\157\x75\x74\x3a\40\x44\x65\164\x65\x63\164\145\x64\40\x69\x6e\143\157\155\151\x6e\x67\40\x53\101\x4d\114\40\114\157\x67\x6f\165\164\122\x65\161\x75\145\x73\x74\40\144\165\162\x69\x6e\147\x20\x6c\x6f\x67\157\165\164\x20\x70\x72\x6f\143\x65\163\163");
        try {
            $DX = htmlspecialchars($_REQUEST["\123\x41\115\x4c\122\x65\161\165\145\x73\164"]);
            Utilities::moSamlAddLogs("\123\101\x4d\114\40\114\x6f\x67\x6f\x75\x74\72\x20\x52\141\x77\40\123\101\x4d\x4c\122\145\161\165\145\163\x74\x20\x72\145\x63\145\x69\x76\x65\144", ["\154\145\156\x67\x74\150" => strlen($DX), "\155\145\164\150\x6f\144" => \Drupal::request()->getMethod()]);
            $y6 = base64_decode($DX);
            if (!($y6 === FALSE)) {
                goto gn;
            }
            throw new \Exception("\106\141\151\x6c\x65\x64\x20\164\157\40\x62\141\x73\x65\66\x34\40\x64\x65\x63\157\144\x65\40\x53\101\115\114\x52\145\x71\165\145\163\x74");
            gn:
            Utilities::moSamlAddLogs("\123\101\115\114\40\114\x6f\x67\x6f\x75\x74\x3a\x20\x53\165\x63\143\145\163\x73\146\165\154\154\x79\40\142\x61\x73\x65\x36\64\x20\144\145\143\x6f\144\x65\144\x20\123\101\115\x4c\x52\145\161\x75\145\163\x74");
            if (isset($_GET["\x53\x41\115\114\x52\x65\161\x75\145\163\164"])) {
                goto ds;
            }
            Utilities::moSamlAddLogs("\123\x41\x4d\114\x20\x4c\157\147\x6f\165\164\x3a\40\x53\101\x4d\114\122\145\161\x75\145\x73\164\x20\x73\145\x6e\x74\40\x76\x69\x61\x20\120\117\123\x54\x2c\40\156\157\x20\x64\145\143\157\155\x70\162\x65\163\x73\x69\x6f\156\40\156\x65\x65\144\145\144");
            goto q0;
            ds:
            Utilities::moSamlAddLogs("\x53\x41\x4d\x4c\40\114\157\x67\x6f\x75\164\x3a\40\x53\x41\115\x4c\x52\x65\x71\165\145\163\x74\40\163\x65\156\x74\40\x76\x69\141\40\107\105\x54\x2c\x20\x61\164\x74\145\x6d\160\x74\151\156\x67\40\x67\172\x69\156\x66\x6c\x61\x74\145\40\144\x65\143\157\x6d\160\x72\x65\163\163\151\157\x6e");
            $bi = gzinflate($y6);
            if ($bi !== FALSE) {
                goto zP;
            }
            Utilities::moSamlAddLogs("\x53\x41\115\x4c\x20\114\x6f\x67\157\165\164\72\x20\106\x61\x69\154\x65\x64\x20\x74\157\40\144\145\x63\157\x6d\x70\162\x65\x73\x73\x20\x53\x41\x4d\114\x52\x65\x71\165\x65\x73\164\54\x20\x75\x73\x69\x6e\147\40\x6f\x72\x69\147\x69\x6e\x61\x6c\x20\x64\x65\x63\157\x64\x65\x64\40\144\x61\x74\x61");
            goto Lc;
            zP:
            $y6 = $bi;
            Utilities::moSamlAddLogs("\123\x41\115\114\40\114\157\147\157\165\164\x3a\x20\x53\165\x63\143\x65\163\163\146\x75\154\154\x79\x20\x64\145\x63\x6f\155\x70\162\145\x73\163\145\144\x20\x53\101\x4d\114\122\x65\x71\x75\145\x73\164");
            Lc:
            q0:
            $Ze = new \DOMDocument();
            $nB = $Ze->loadXML($y6);
            if ($nB) {
                goto d_;
            }
            throw new \Exception("\106\x61\151\154\x65\144\x20\164\157\x20\x70\x61\162\x73\145\40\x58\115\114\40\146\162\157\155\40\123\101\115\114\x52\145\x71\165\145\163\x74");
            d_:
            Utilities::moSamlAddLogs("\123\x41\115\114\x20\x4c\x6f\x67\157\x75\164\72\x20\x53\165\x63\143\x65\x73\x73\146\x75\x6c\x6c\171\x20\160\141\162\163\145\144\40\130\x4d\114\x20\x66\162\x6f\x6d\40\123\101\x4d\114\122\x65\x71\x75\145\x73\164");
            $fl = new \DOMXPath($Ze);
            $fl->registerNamespace("\163\x61\155\154\x70", "\165\x72\156\72\157\141\x73\x69\x73\x3a\156\x61\x6d\x65\x73\x3a\x74\x63\72\x53\101\115\x4c\x3a\62\x2e\x30\x3a\x70\162\157\164\157\143\x6f\154");
            $fl->registerNamespace("\x73\141\x6d\154", "\165\x72\156\72\157\141\163\151\163\72\156\x61\155\x65\x73\x3a\x74\143\x3a\123\x41\x4d\114\72\x32\56\x30\x3a\x61\163\x73\x65\162\x74\151\157\156");
            $PX = $fl->query("\x2f\57\163\x61\155\154\72\116\x61\155\x65\x49\x44");
            $Kd = $fl->query("\57\x2f\163\x61\x6d\154\72\x49\x73\163\165\x65\x72");
            $a3 = $fl->query("\57\163\141\155\x6c\160\72\x4c\157\147\157\165\164\x52\145\161\165\x65\163\x74\x2f\x40\x49\104");
            Utilities::moSamlAddLogs("\x53\101\x4d\114\40\x4c\x6f\x67\x6f\165\164\72\40\130\120\x61\x74\x68\x20\161\x75\145\x72\x79\40\x72\145\163\x75\154\164\163", ["\x6e\x61\155\145\x49\144\137\x6e\157\144\x65\x73" => $PX->length, "\151\x73\x73\165\145\x72\x5f\156\157\144\x65\x73" => $Kd->length, "\162\x65\x71\165\x65\x73\x74\111\144\x5f\156\157\x64\145\163" => $a3->length]);
            if ($PX->length > 0 && $Kd->length > 0 && $a3->length > 0) {
                goto QZ;
            }
            Utilities::moSamlAddLogs("\x53\101\115\x4c\40\x4c\157\x67\157\165\x74\72\x20\111\x6e\x76\x61\154\151\144\40\x53\101\x4d\114\x20\114\157\x67\157\x75\164\122\x65\161\x75\x65\x73\x74\x20\x73\164\162\x75\143\164\x75\x72\x65\x20\x2d\x20\155\x69\163\163\x69\x6e\x67\x20\x72\x65\x71\x75\151\162\x65\x64\x20\145\x6c\x65\155\x65\156\164\x73");
            Utilities::moSamlAddLogs("\x53\x41\115\x4c\40\x4c\x6f\x67\157\x75\x74\72\40\130\115\x4c\40\163\x74\x72\x75\143\164\165\x72\x65\40\x61\x6e\x61\154\x79\163\151\163", ["\156\141\x6d\x65\x49\x64\137\156\157\x64\145\163" => $PX->length, "\x69\163\163\165\145\x72\137\156\x6f\x64\145\163" => $Kd->length, "\x72\x65\161\165\145\x73\x74\x49\x64\x5f\156\x6f\x64\145\163" => $a3->length]);
            goto gP;
            QZ:
            $pF = $PX->item(0)->textContent;
            $nQ = $Kd->item(0)->textContent;
            $He = $a3->item(0)->textContent;
            Utilities::moSamlAddLogs("\x53\101\115\114\40\x4c\x6f\x67\157\165\164\72\40\x50\x72\157\143\145\x73\x73\x69\x6e\x67\40\123\x41\115\114\40\114\x6f\147\157\x75\164\40\122\x65\x71\x75\x65\163\x74", ["\x69\163\163\x75\x65\x72" => $nQ, "\x6e\x61\155\145\x49\144" => substr($pF, 0, 10) . "\x2e\56\56\x5b\x54\122\x55\x4e\x43\101\x54\x45\x44\x5d", "\162\145\x71\x75\145\x73\x74\x49\144" => $He]);
            $ke = new \Drupal\miniorange_saml\MiniorangeSAMLIDP();
            $eF = $ke->sqlQueryWithWhereClause("\x69\x64", "\155\x6f\137\163\x70\x5f\x69\144\160\x5f\151\x73\163\165\145\x72", $nQ);
            if (!empty($eF)) {
                goto G8;
            }
            Utilities::moSamlAddLogs("\123\x41\x4d\114\40\x4c\157\x67\x6f\x75\164\x3a\40\x4e\x6f\40\111\x64\x50\x20\x63\x6f\156\146\x69\x67\x75\x72\141\164\x69\x6f\x6e\x20\146\157\x75\156\144\x20\146\x6f\162\40\x69\163\163\x75\145\162", ["\151\163\x73\165\145\x72" => $nQ]);
            goto sG;
            G8:
            $cS = $eF[0]->id;
            $p_ = new \Drupal\miniorange_saml\MiniorangeSAMLIDP($cS);
            $lU = $p_->getMoSpSignAlgorithm();
            $iQ = $p_->getMoSpLogoutUrl();
            Utilities::moSamlAddLogs("\x53\x41\x4d\x4c\40\x4c\157\x67\157\x75\x74\72\x20\106\157\165\156\x64\40\x49\144\120\x20\143\157\x6e\x66\x69\147\165\x72\141\164\151\x6f\156", ["\151\144" => $cS, "\x6c\157\147\157\165\x74\x5f\165\162\x6c" => $iQ ?? "\133\x4e\117\x54\137\123\x45\124\135"]);
            $QU = \Drupal::service("\155\151\156\151\x6f\162\141\156\x67\x65\137\163\x61\155\x6c\x2e\163\141\x6d\154\137\156\141\155\145\x5f\x69\x64\137\163\x65\162\x76\151\143\145");
            Utilities::moSamlAddLogs("\x53\101\115\x4c\x20\x4c\x6f\147\157\165\x74\72\x20\x4c\157\157\x6b\x69\156\x67\x20\165\x70\x20\165\163\x65\x72\40\142\x79\40\116\x61\155\x65\x49\x44\40\151\156\40\x73\x74\x6f\162\145\144\40\x6d\x61\160\160\x69\156\x67\163");
            $user = $QU->findUserByNameID($pF, $nQ);
            if ($user) {
                goto I1;
            }
            Utilities::moSamlAddLogs("\x53\101\115\x4c\40\114\x6f\147\x6f\165\164\72\x20\116\x6f\40\165\x73\x65\162\40\146\157\165\x6e\144\x20\x66\x6f\x72\40\x4e\141\x6d\x65\x49\x44\x20\x64\x75\x72\x69\156\x67\x20\111\x64\120\55\151\x6e\x69\164\151\141\x74\145\144\x20\x6c\x6f\147\x6f\165\164\40\55\40\x75\163\x65\162\x20\155\x61\x79\40\150\x61\x76\x65\x20\141\154\162\x65\x61\x64\171\40\142\x65\145\x6e\x20\x6c\x6f\x67\147\145\144\x20\x6f\165\x74\x20\157\162\x20\155\141\160\160\151\156\x67\x20\x65\170\160\x69\162\145\x64");
            $R1 = null;
            if (!filter_var($pF, FILTER_VALIDATE_EMAIL)) {
                goto Lz;
            }
            $R1 = user_load_by_mail($pF);
            if (!$R1) {
                goto NF;
            }
            Utilities::moSamlAddLogs("\x53\x41\x4d\x4c\40\114\157\x67\x6f\165\x74\x3a\40\x46\x6f\165\156\144\x20\165\163\145\x72\40\x76\151\x61\40\x65\x6d\x61\x69\154\x20\x66\141\x6c\x6c\x62\x61\x63\x6b\x20\x6c\157\x6f\x6b\x75\x70", ["\165\x69\144" => $R1->id()]);
            NF:
            Lz:
            if ($R1) {
                goto cT;
            }
            $R1 = user_load_by_name($pF);
            if (!$R1) {
                goto AJ;
            }
            Utilities::moSamlAddLogs("\123\x41\115\x4c\40\x4c\157\147\157\x75\x74\x3a\40\x46\x6f\165\156\144\40\x75\163\x65\x72\x20\166\x69\x61\40\165\163\x65\x72\156\141\x6d\145\40\146\141\154\154\x62\141\143\x6b\x20\x6c\157\x6f\x6b\165\x70", ["\165\x69\x64" => $R1->id()]);
            AJ:
            cT:
            if ($R1) {
                goto eW;
            }
            Utilities::moSamlAddLogs("\x53\101\x4d\114\x20\x4c\x6f\147\157\x75\164\72\x20\x4e\x6f\40\165\x73\x65\162\x20\146\x6f\165\x6e\144\x20\166\x69\141\x20\141\156\x79\x20\x6c\157\157\x6b\165\160\x20\155\145\164\x68\x6f\x64\x20\x66\x6f\162\40\x4e\x61\x6d\x65\111\104");
            eW:
            goto VM;
            I1:
            Utilities::moSamlAddLogs("\123\x41\115\x4c\40\114\157\147\157\x75\164\x3a\x20\106\x6f\x75\x6e\x64\40\165\163\x65\162\x20\x74\157\x20\154\x6f\147\x20\157\165\164\x20\142\x61\x73\145\144\x20\157\156\x20\x4e\141\x6d\x65\111\104", ["\165\151\144" => $user->id(), "\165\163\x65\x72\x6e\141\x6d\145" => $user->getAccountName()]);
            $z2 = \Drupal::currentUser()->id();
            \Drupal::moduleHandler()->invokeAll("\x63\165\x73\x74\157\x6d\x5f\154\x6f\147\x6f\165\164", [\Drupal\user\Entity\User::load($user->id())]);
            Utilities::moSamlAddLogs("\150\157\x6f\153\137\x63\165\163\x74\x6f\155\137\154\x6f\147\157\165\164\40\x69\156\x76\x6f\153\x65\144\x20\x73\165\x63\x63\145\163\163\146\x75\x6c\154\171");
            if ($z2 == $user->id()) {
                goto Ne;
            }
            Utilities::moSamlAddLogs("\123\101\x4d\x4c\40\114\x6f\147\x6f\165\x74\x3a\x20\x55\x73\145\x72\x20\x69\163\x20\x6e\157\164\x20\143\165\x72\x72\145\156\x74\154\171\x20\154\157\x67\x67\145\x64\40\x69\156\x2c\x20\x66\x6f\x72\143\151\156\x67\x20\x73\145\163\163\x69\157\x6e\40\143\x6c\x65\141\x6e\x75\160", ["\x74\x61\162\x67\145\x74\x5f\165\151\144" => $user->id(), "\x63\165\162\x72\145\x6e\x74\x5f\x75\151\144" => $z2]);
            try {
                $zx = \Drupal::database()->delete("\x73\145\x73\x73\x69\x6f\156\163")->condition("\165\151\x64", $user->id())->execute();
                Utilities::moSamlAddLogs("\x53\x41\x4d\x4c\40\114\x6f\147\x6f\165\x74\x3a\x20\x44\x65\x6c\x65\164\x65\x64\40\x73\x65\163\x73\151\x6f\156\40\162\x65\x63\157\162\x64\x73\x20\x66\x6f\162\40\165\163\145\162", ["\143\x6f\165\x6e\164" => $zx, "\165\x69\144" => $user->id()]);
            } catch (\Exception $PC) {
                Utilities::moSamlAddLogs("\123\x41\x4d\x4c\40\114\157\147\157\x75\164\72\x20\106\141\151\154\145\144\40\164\x6f\40\x64\145\x6c\145\164\145\40\163\x65\x73\163\151\x6f\x6e\x73\x20\x66\x6f\162\40\x75\x73\x65\162", ["\x75\x69\144" => $user->id(), "\x65\162\162\x6f\162" => $PC->getMessage()]);
            }
            goto KG;
            Ne:
            Utilities::moSamlAddLogs("\x53\x41\115\114\x20\114\x6f\x67\157\x75\164\72\40\x55\x73\x65\x72\40\151\x73\x20\143\165\x72\x72\x65\156\x74\154\171\40\154\157\147\x67\145\144\40\x69\x6e\x2c\x20\x70\145\x72\146\x6f\162\x6d\x69\156\147\40\x6c\157\x67\x6f\165\164", ["\x75\x69\x64" => $user->id()]);
            user_logout();
            KG:
            $op = $QU->deleteNameID($pF, $nQ);
            if ($op) {
                goto Tw;
            }
            Utilities::moSamlAddLogs("\x53\101\115\x4c\40\114\157\x67\x6f\x75\164\x3a\40\106\141\x69\154\145\x64\x20\164\157\x20\144\x65\154\145\x74\x65\40\116\x61\155\145\x49\104\40\155\141\160\160\x69\x6e\x67\40\141\146\164\x65\x72\40\154\x6f\147\157\x75\164");
            goto ix;
            Tw:
            Utilities::moSamlAddLogs("\123\101\115\114\40\x4c\157\x67\x6f\x75\x74\72\x20\123\165\143\143\145\x73\x73\146\165\154\154\x79\x20\144\145\x6c\145\x74\145\144\40\116\x61\155\145\111\x44\x20\155\141\160\x70\151\x6e\147\x20\x61\146\x74\145\162\x20\154\x6f\147\x6f\165\x74");
            ix:
            VM:
            $yG = isset($_REQUEST["\122\145\154\141\171\x53\x74\x61\164\x65"]) ? htmlspecialchars($_REQUEST["\122\x65\x6c\141\171\x53\164\141\164\x65"]) : "\x2f";
            Utilities::moSamlAddLogs("\123\101\x4d\x4c\x20\114\157\147\157\x75\x74\72\x20\123\145\156\x64\x69\156\147\40\114\x6f\x67\x6f\x75\x74\x52\145\163\x70\157\156\163\145\x20\x62\x61\x63\x6b\x20\x74\x6f\40\x49\144\120", ["\162\x65\x6c\x61\x79\137\163\x74\x61\x74\x65" => $yG]);
            Utilities::createLogoutResponseAndRedirect($iQ, $lU, $He, $yG);
            Utilities::moSamlAddLogs("\123\x41\115\x4c\40\114\x6f\147\x6f\x75\x74\x3a\x20\x49\144\x50\x2d\x69\x6e\151\x74\151\141\164\x65\144\40\x6c\x6f\147\x6f\165\x74\x20\x63\157\x6d\x70\x6c\145\164\x65\54\x20\x72\145\144\151\x72\x65\143\164\151\156\147\x20\164\x6f\40\142\141\x73\145\40\125\122\114", ["\x75\x72\x6c" => $Ew]);
            $wy = new \Symfony\Component\HttpFoundation\RedirectResponse($Ew);
            $wy->send();
            return new \Symfony\Component\HttpFoundation\Response();
            sG:
            gP:
        } catch (\Exception $uv) {
            Utilities::moSamlAddLogs("\123\x41\115\x4c\x20\114\x6f\x67\x6f\165\x74\72\40\105\x72\x72\157\x72\40\160\x72\x6f\x63\145\x73\x73\151\x6e\x67\x20\x49\144\x50\x2d\x69\156\151\164\x69\141\x74\145\x64\40\x6c\157\x67\x6f\165\164", ["\145\162\x72\157\x72" => $uv->getMessage(), "\146\x69\x6c\x65" => $uv->getFile(), "\154\151\156\x65" => $uv->getLine()]);
        }
        iv:
        Utilities::moSamlAddLogs("\123\x41\115\x4c\x20\x4c\157\x67\x6f\165\164\72\x20\123\x74\x61\162\x74\x69\156\147\x20\162\x65\147\x75\x6c\141\x72\40\x53\120\x2d\151\156\x69\x74\x69\x61\x74\145\144\x20\x6c\157\147\x6f\x75\x74\40\x66\154\x6f\167");
        if (!\Drupal::service("\x73\x65\x73\163\x69\157\156")->getId() || \Drupal::service("\163\x65\163\x73\x69\x6f\156")->getId() == '' || !isset($_SESSION)) {
            goto Wf;
        }
        if (!isset($_SESSION["\155\x6f\137\163\x61\x6d\154"]["\154\157\147\147\145\x64\x5f\x69\156\137\167\151\164\150\x5f\x69\144\160"])) {
            goto kS;
        }
        Utilities::moSamlAddLogs("\123\x41\115\x4c\40\x4c\x6f\x67\157\165\164\x3a\40\x55\x73\145\x72\x20\x6c\157\147\x67\145\144\x20\x69\x6e\40\166\151\141\x20\123\101\x4d\114\x2c\x20\x69\x6e\x69\x74\151\x61\164\151\x6e\x67\40\123\x41\x4d\114\40\154\157\x67\x6f\165\x74\x20\x66\x6c\157\x77");
        \Drupal::moduleHandler()->invokeAll("\x63\x75\163\164\157\155\137\154\157\x67\x6f\165\164", [\Drupal\user\Entity\User::load(\Drupal::currentUser()->id())]);
        Utilities::moSamlAddLogs("\150\x6f\x6f\153\x5f\x63\x75\163\164\157\155\137\154\x6f\x67\157\x75\164\x20\151\156\166\x6f\153\145\144\x20\163\x75\x63\x63\145\163\x73\146\x75\x6c\154\x79");
        $Ty = $_SESSION["\155\157\x5f\163\x61\155\x6c"]["\151\144\160\137\x65\156\164\151\x74\171\x5f\x69\144"];
        Utilities::moSamlAddLogs("\x53\x41\115\x4c\40\x4c\x6f\147\x6f\165\x74\72\40\114\x6f\157\153\151\x6e\147\40\x75\x70\40\x49\144\120\x20\x63\157\156\x66\151\147\x75\x72\x61\x74\x69\x6f\156\40\146\x6f\x72\x20\x69\163\163\165\145\162", ["\151\163\x73\165\x65\162" => $Ty]);
        $ke = new \Drupal\miniorange_saml\MiniorangeSAMLIDP();
        $cS = $ke->sqlQueryWithWhereClause("\151\x64", "\155\157\137\163\x70\x5f\x69\144\160\137\x69\163\x73\x75\x65\162", $Ty)[0]->id;
        $p_ = new \Drupal\miniorange_saml\MiniorangeSAMLIDP($cS);
        $iQ = $p_->getMoSpLogoutUrl();
        if (empty($iQ)) {
            goto ll;
        }
        Utilities::moSamlAddLogs("\x53\x41\x4d\x4c\40\x4c\157\x67\157\165\164\72\x20\x49\x64\x50\x20\x6c\157\x67\157\x75\x74\40\125\x52\x4c\40\x63\x6f\x6e\x66\151\147\165\162\x65\144\54\40\x69\156\x69\x74\x69\141\x74\x69\x6e\147\40\123\101\115\114\x20\x53\114\x4f", ["\165\x72\x6c" => $iQ]);
        $lU = $p_->getMoSpSignAlgorithm();
        $nd = $p_->getMoSpSloBindingType();
        unset($_SESSION["\x6d\x6f\137\163\x61\x6d\x6c"]);
        $A1 = $_SESSION["\163\145\x73\163\x69\157\x6e\x49\x6e\x64\145\170"];
        $pF = $_SESSION["\116\x61\x6d\x65\x49\x44"];
        Utilities::moSamlAddLogs("\x53\101\x4d\114\x20\x4c\x6f\x67\157\x75\x74\72\40\x53\x65\163\163\151\x6f\x6e\x20\x64\x61\x74\x61\40\146\157\162\x20\x53\x4c\x4f", ["\x6e\141\155\145\111\144" => !empty($pF) ? substr($pF, 0, 10) . "\x2e\x2e\56\133\124\x52\x55\116\103\x41\124\x45\104\x5d" : "\x5b\x45\115\x50\124\131\x5d", "\x73\x65\163\x73\x69\x6f\x6e\111\x6e\144\x65\170" => $A1 ?? "\x5b\105\115\x50\x54\x59\x5d"]);
        Utilities::checkIfLogoutRequest($_REQUEST, \Drupal::request()->query->getIterator()->getArrayCopy(), $lU, $iQ);
        $eC = $kZ["\160\157\163\x74\137\x6c\157\x67\x6f\x75\x74\137\162\x65\144\x69\x72\x65\143\164\x5f\165\x72\151"] ?? $Ew;
        $DX = Utilities::createLogoutRequest($pF, Utilities::getIssuer(), $iQ, $nd, $A1);
        $hI = $p_->getMoSpSignSsoAndSloRequest();
        if (empty($nd) || $nd == "\110\x54\x54\120\55\122\145\144\x69\162\145\143\164") {
            goto E8;
        }
        if ($hI) {
            goto xY;
        }
        $T6 = base64_encode($DX);
        Utilities::postSAMLRequest($iQ, $T6, $eC);
        exit;
        xY:
        $T6 = Utilities::signXML($DX, Utilities::getPublicCertificate(), Utilities::getPrivateKey(), $lU, "\x4e\x61\155\x65\x49\104");
        Utilities::postSAMLRequest($iQ, $T6, $eC);
        goto tn;
        E8:
        $DX = "\x53\101\115\x4c\122\x65\x71\165\145\x73\164\x3d" . $DX . "\x26\122\x65\x6c\141\171\x53\164\141\x74\145\x3d" . urlencode($eC);
        $Op = $iQ;
        if (strpos($iQ, "\x3f") !== false) {
            goto hj;
        }
        $Op .= "\77";
        goto fo;
        hj:
        $Op .= "\x26";
        fo:
        if (!$hI) {
            goto EY;
        }
        if ($lU == "\x52\123\101\137\123\110\x41\62\x35\x36") {
            goto wg;
        }
        if ($lU == "\x52\x53\x41\137\x53\110\x41\x33\70\64") {
            goto vq;
        }
        if ($lU == "\122\123\101\x5f\123\x48\x41\65\61\x32") {
            goto Ik;
        }
        if ($lU == "\x52\123\x41\137\x53\110\101\x31") {
            goto c2;
        }
        goto XU;
        wg:
        $DX .= "\x26\x53\151\x67\x41\x6c\147\75" . urlencode(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA256);
        goto XU;
        vq:
        $DX .= "\46\123\x69\147\101\x6c\147\x3d" . urlencode(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA384);
        goto XU;
        Ik:
        $DX .= "\x26\x53\151\147\101\154\x67\x3d" . urlencode(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA512);
        goto XU;
        c2:
        $DX .= "\x26\x53\151\x67\x41\x6c\147\x3d" . urlencode(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA1);
        XU:
        $by = array("\x74\171\160\145" => "\x70\162\151\x76\141\x74\x65");
        $Bl = new \Drupal\miniorange_saml\XMLSecurityKey(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA256, $by);
        if ($lU == "\x52\x53\x41\137\x53\110\x41\x33\x38\x34") {
            goto Uq;
        }
        if ($lU == "\122\x53\x41\137\x53\110\101\x35\x31\x32") {
            goto na;
        }
        if ($lU == "\x52\123\x41\137\x53\110\x41\x31") {
            goto OV;
        }
        goto uT;
        Uq:
        $Bl = new \Drupal\miniorange_saml\XMLSecurityKey(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA384, $by);
        goto uT;
        na:
        $Bl = new \Drupal\miniorange_saml\XMLSecurityKey(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA512, $by);
        goto uT;
        OV:
        $Bl = new \Drupal\miniorange_saml\XMLSecurityKey(\Drupal\miniorange_saml\XMLSecurityKey::RSA_SHA1, $by);
        uT:
        $Bl->loadKey(Utilities::getPrivateKey(), FALSE);
        $sb = new \Drupal\miniorange_saml\XMLSecurityDSig();
        $Lg = $Bl->signData($DX);
        $Lg = base64_encode($Lg);
        $Op .= $DX . "\x26\123\151\147\156\141\x74\165\162\145\x3d" . urlencode($Lg);
        if ($p_->getMoSpSendSloInIframe()) {
            goto oX;
        }
        header("\114\157\143\x61\164\x69\x6f\156\72\x20" . $Op);
        exit;
        goto fE;
        oX:
        echo "\74\x69\146\x72\x61\x6d\x65\x20\151\144\75\47\x6d\157\137\163\x61\x6d\x6c\137\x69\x66\162\141\x6d\x65\137\163\x6c\x6f\x27\40\x73\162\143\x3d\x27" . $Op . "\47\x20\x73\164\x79\x6c\145\x3d\x27\x70\x6f\x73\151\x74\151\x6f\156\x3a\40\141\142\163\157\x6c\x75\164\x65\x3b\x20\150\x65\151\147\150\x74\72\40\x30\x3b\x20\x77\x69\x64\164\x68\x3a\x20\60\x3b\40\x62\x6f\162\x64\145\162\72\x20\60\x3b\47\x20\76\74\x2f\x69\146\x72\141\155\145\76";
        exit;
        fE:
        goto Hh;
        EY:
        $Op .= $DX;
        if ($p_->getMoSpSendSloInIframe()) {
            goto X6;
        }
        $wy = new \Symfony\Component\HttpFoundation\RedirectResponse($Op);
        $wy->send();
        return new \Symfony\Component\HttpFoundation\Response();
        goto i2;
        X6:
        echo "\x3c\151\146\x72\x61\155\145\x20\x69\144\75\47\x6d\157\x5f\163\x61\155\154\137\151\146\x72\x61\155\145\x5f\163\154\x6f\x27\40\163\x72\x63\x3d\47" . $Op . "\47\x20\x73\x74\171\154\x65\x3d\47\160\x6f\x73\151\x74\151\x6f\156\72\40\141\142\163\x6f\154\165\164\x65\x3b\x20\x68\145\x69\147\x68\x74\72\40\x30\73\x20\x77\x69\x64\164\150\x3a\40\60\x3b\40\x62\x6f\162\x64\x65\x72\72\40\60\x3b\47\x20\76\x3c\x2f\x69\146\162\141\155\145\76";
        exit;
        i2:
        Hh:
        tn:
        goto C9;
        ll:
        Utilities::moSamlAddLogs("\123\x41\115\x4c\40\114\157\x67\x6f\x75\x74\72\x20\x4e\157\x20\154\157\x67\157\x75\164\x20\125\122\114\40\x63\x6f\x6e\x66\x69\x67\165\162\x65\144\40\x66\x6f\162\40\x49\x64\x50\x2c\40\160\145\162\x66\x6f\x72\155\151\156\x67\x20\x6c\x6f\143\141\154\x20\x6c\x6f\147\x6f\x75\164\40\x6f\156\154\x79");
        $z2 = \Drupal::currentUser()->id();
        if (!$z2) {
            goto TS;
        }
        $QU = \Drupal::service("\x6d\x69\156\x69\157\x72\x61\x6e\147\x65\x5f\x73\141\x6d\154\x2e\x73\141\155\154\x5f\156\x61\155\x65\x5f\x69\144\137\163\145\162\x76\x69\143\x65");
        $b0 = $QU->deleteNameIDByUser($z2);
        Utilities::moSamlAddLogs("\x53\101\x4d\114\x20\x4c\x6f\x67\157\165\164\72\40\x52\x65\155\x6f\166\x65\x64\x20\116\x61\155\145\111\104\40\155\141\x70\160\151\156\147\163\40\x66\157\162\x20\165\163\145\x72\40\144\165\x72\151\x6e\x67\40\x6c\x6f\x67\157\x75\164", ["\165\151\144" => $z2, "\143\x6f\x75\156\x74" => $b0]);
        TS:
        $vH = \Drupal::request();
        $vH->getSession()->clear();
        $wy = empty($Ir) ? new \Symfony\Component\HttpFoundation\RedirectResponse($Ew) : new \Symfony\Component\HttpFoundation\RedirectResponse($Ir);
        $wy->send();
        return new \Symfony\Component\HttpFoundation\Response();
        C9:
        kS:
        $vH = \Drupal::request();
        $vH->getSession()->clear();
        $wy = new \Symfony\Component\HttpFoundation\RedirectResponse($Ir);
        $wy->send();
        return new \Symfony\Component\HttpFoundation\Response();
        goto Nb;
        Wf:
        Utilities::moSamlAddLogs("\x53\101\x4d\114\40\114\x6f\147\157\165\x74\72\x20\x4e\x6f\40\141\143\x74\151\166\145\x20\163\x65\x73\x73\151\x6f\156\40\x66\157\165\x6e\144\54\x20\162\x65\x64\x69\162\x65\x63\x74\151\x6e\x67\40\164\x6f\40\146\162\157\x6e\164\40\x70\141\147\x65");
        session_start();
        $wy = new \Symfony\Component\HttpFoundation\RedirectResponse(\Drupal\Core\Url::fromRoute("\x3c\146\162\x6f\156\164\76")->toString());
        $wy->send();
        return new \Symfony\Component\HttpFoundation\Response();
        Nb:
        return new \Symfony\Component\HttpFoundation\Response();
    }
    function test_configuration($Vn = null)
    {
        $Vn = \Drupal::request()->query->get("\151\144\x70");
        self::saml_login('', "\x74\145\x73\x74\126\141\154\151\144\x61\x74\x65", $Vn);
        return new Response();
    }
    function saml_request()
    {
        $Vn = \Drupal::request()->query->get("\151\x64\x70");
        $ke = new MiniorangeSAMLIDP();
        $cS = $ke->sqlQueryWithWhereClause("\151\x64", "\x6d\x6f\137\x73\x70\137\151\x64\160\x5f\x6e\x61\x6d\x65", $Vn)[0]->id;
        $p_ = new MiniorangeSAMLIDP($cS);
        $bn = $p_->getMoSpLoginUrl();
        $b8 = $p_->getMoSpNameidFormat();
        $sl = Utilities::createAuthnRequest(Utilities::getAcsUrl(), Utilities::getIssuer(), $b8, $bn, "\110\124\124\120\55\120\x4f\123\x54", "\x66\x61\154\x73\145");
        $eC = "\x64\x69\x73\160\154\141\x79\x53\x41\115\x4c\122\x65\x71\x75\x65\x73\164";
        Utilities::Print_SAML_Request($sl, $eC);
        return new Response();
    }
    function saml_response_generator()
    {
        $Vn = \Drupal::request()->query->get("\x69\x64\x70");
        self::saml_login('', "\144\x69\x73\160\x6c\x61\171\x53\141\155\154\x52\145\163\x70\157\156\x73\x65", $Vn);
        return new Response();
    }
    public function openModalForm()
    {
        $wy = new AjaxResponse();
        $EN = $this->formBuilder->getForm("\134\104\162\165\x70\141\x6c\134\155\151\x6e\x69\157\162\x61\x6e\x67\145\x5f\x73\141\x6d\154\x5c\x46\x6f\x72\x6d\134\x4d\x69\156\x69\x6f\162\141\x6e\147\x65\x53\x41\115\x4c\122\x65\x6d\157\166\x65\114\x69\143\145\x6e\x73\145");
        $wy->addCommand(new OpenModalDialogCommand("\122\145\x6d\x6f\166\145\x20\114\x69\143\x65\x6e\163\x65\40\x4b\145\x79", $EN, ["\x77\151\144\164\x68" => "\x38\x30\60"]));
        return $wy;
    }
    function saml_metadata()
    {
        $bg = \Drupal::config("\x6d\151\x6e\x69\x6f\x72\x61\x6e\147\x65\x5f\x73\x61\x6d\154\56\x73\x65\x74\164\151\156\147\x73");
        $Ew = Utilities::getBaseUrl();
        $JA = Utilities::getIssuer();
        $ZR = Utilities::getAcsUrl();
        $EC = Utilities::getPublicCertificate();
        $Qx = preg_replace("\x2f\x5b\xd\xa\135\53\57", '', $EC);
        $Qx = str_replace("\55\x2d\55\x2d\55\x42\x45\107\111\116\x20\103\x45\x52\124\x49\106\x49\103\101\124\105\x2d\x2d\55\55\x2d", '', $Qx);
        $Qx = str_replace("\x2d\55\55\55\x2d\x45\x4e\x44\x20\x43\105\122\124\x49\106\x49\x43\101\x54\x45\x2d\x2d\x2d\x2d\x2d", '', $Qx);
        $Qx = str_replace("\x2d\x2d\55\55\x2d\102\x45\107\x49\116\x20\120\x55\x42\x4c\x49\103\x20\113\105\131\x2d\55\55\x2d\55", '', $Qx);
        $Qx = str_replace("\55\x2d\x2d\x2d\x2d\x45\x4e\x44\40\120\x55\102\x4c\111\x43\40\x4b\x45\x59\55\55\x2d\x2d\55", '', $Qx);
        $Qx = str_replace("\x20", '', $Qx);
        $jc = Utilities::getMetadataValidationTime();
        if (isset($_REQUEST["\144\157\x77\156\154\157\x61\x64\103\145\162\164\151\146\151\143\x61\x74\145"]) && $_REQUEST["\x64\157\x77\156\154\157\x61\x64\103\145\x72\164\151\146\x69\143\141\164\145"] && boolval($_REQUEST["\144\x6f\167\156\154\x6f\141\x64\103\145\162\164\151\146\x69\x63\x61\164\x65"])) {
            goto oa;
        }
        if (isset($_REQUEST["\x64\x6f\167\x6e\154\x6f\x61\144"]) && $_REQUEST["\x64\x6f\167\156\x6c\157\x61\144"] && boolval($_REQUEST["\144\157\x77\156\x6c\157\141\144"])) {
            goto Wb;
        }
        $Kc = "\103\157\x6e\164\x65\156\164\55\124\171\160\145\72\40\x74\145\x78\164\x2f\170\155\x6c";
        goto EF;
        oa:
        $Kc = "\x43\x6f\x6e\164\x65\x6e\164\x2d\104\x69\x73\x70\157\x73\151\x74\151\157\x6e\72\40\141\164\x74\141\143\150\155\x65\x6e\x74\73\40\146\x69\x6c\145\156\141\x6d\145\x3d\x22\163\160\55\143\145\x72\164\x69\146\151\143\x61\x74\x65\56\x63\x72\x74\42";
        header($Kc);
        echo xss::filter($EC);
        exit;
        goto EF;
        Wb:
        $vU = \Drupal::config("\163\x79\x73\x74\145\155\56\x73\151\x74\x65")->get("\x6e\x61\155\145");
        $vU = str_replace("\x20", "\137", $vU);
        $wi = "\x44\162\165\x70\141\x6c\137\x53\101\x4d\114\x5f\x4d\145\164\x61\x64\141\x74\141\x5f{$vU}\56\170\155\154";
        $Kc = "\x43\157\x6e\164\145\156\164\x2d\x44\x69\x73\x70\x6f\163\151\x74\151\157\156\x3a\40\x61\x74\x74\141\143\x68\x6d\x65\x6e\x74\73\40\146\x69\154\x65\x6e\141\155\145\x3d\x22" . $wi . "\42";
        EF:
        header($Kc);
        $hI = $bg->get("\x6d\157\x5f\x73\x61\x6d\154\137\x6d\x65\x74\141\x64\141\x74\x61\137\x72\x65\161\165\x65\x73\x74\137\x73\151\147\156");
        $Mb = $bg->get("\155\x6f\137\163\x61\155\154\x5f\155\x65\164\141\144\141\164\141\137\x72\145\163\160\x6f\156\x73\145\137\163\151\x67\156");
        echo "\74\x3f\170\x6d\x6c\40\x76\x65\162\163\x69\157\x6e\x3d\x22\61\56\60\42\77\x3e\12\x20\x20\40\40\x20\40\x20\x20\x3c\x6d\144\x3a\105\x6e\x74\151\x74\x79\x44\145\163\x63\x72\151\160\x74\157\x72\40\170\x6d\154\156\163\72\x6d\144\75\x22\165\162\156\72\157\141\163\151\163\72\x6e\x61\x6d\145\163\72\x74\143\72\x53\x41\x4d\x4c\72\x32\x2e\60\72\x6d\145\164\141\144\x61\x74\141\42\x20\x76\x61\154\151\144\125\156\x74\151\154\75\x22" . $jc . "\x22\x20\143\x61\x63\150\x65\x44\165\162\141\x74\x69\x6f\x6e\x3d\42\x50\124" . MiniorangeSAMLConstants::TIME_CACHED . "\123\42\x20\145\x6e\164\x69\x74\171\x49\x44\75\42" . $JA . "\42\x3e\xa\40\40\40\40\x20\40\40\x20\40\x20\74\x6d\x64\x3a\x53\120\x53\x53\117\x44\145\x73\x63\162\x69\160\x74\x6f\162\x20\x41\x75\164\x68\x6e\122\x65\x71\x75\145\x73\164\163\123\x69\147\x6e\145\144\x3d\x22" . $hI . "\42\x20\x57\141\156\x74\x41\x73\163\x65\162\164\x69\157\x6e\x73\123\151\x67\156\x65\x64\75\x22" . $Mb . "\x22\40\160\x72\x6f\x74\157\143\x6f\x6c\123\x75\x70\x70\157\162\x74\x45\x6e\x75\155\x65\x72\x61\x74\151\157\x6e\x3d\42\165\x72\156\x3a\x6f\141\x73\151\x73\x3a\156\141\155\x65\x73\72\x74\x63\72\123\x41\x4d\114\72\62\x2e\x30\72\160\x72\x6f\x74\x6f\143\157\154\x22\x3e\12\x20\40\40\40\40\40\x20\x20\x20\x20\40\40\x3c\x6d\x64\72\x4b\145\x79\x44\x65\x73\x63\162\151\160\164\x6f\162\x20\x75\163\x65\75\x22\x73\x69\x67\156\x69\x6e\147\x22\x3e\xa\x20\x20\40\x20\x20\x20\40\x20\40\40\40\40\40\x20\74\144\x73\x3a\x4b\145\x79\x49\156\x66\157\x20\170\x6d\x6c\156\x73\x3a\144\163\75\x22\150\x74\164\160\72\57\x2f\x77\167\x77\x2e\x77\63\x2e\157\162\147\x2f\62\x30\60\x30\57\x30\x39\x2f\x78\x6d\x6c\x64\163\151\147\x23\x22\x3e\xa\40\x20\40\40\40\40\x20\40\40\x20\40\40\40\40\40\40\x3c\x64\163\x3a\x58\65\x30\x39\x44\141\164\x61\x3e\12\40\40\x20\x20\x20\x20\x20\x20\x20\40\40\x20\40\40\x20\x20\40\x20\74\144\x73\x3a\x58\65\60\x39\103\x65\x72\164\151\146\151\x63\141\164\145\76" . $Qx . "\x3c\57\x64\x73\72\x58\x35\60\x39\103\x65\162\x74\151\x66\x69\x63\141\x74\145\76\xa\x20\40\x20\x20\x20\x20\40\40\40\x20\x20\x20\40\x20\x20\40\x3c\57\144\163\x3a\130\x35\60\71\104\141\164\x61\x3e\xa\40\40\40\40\x20\x20\x20\x20\x20\40\x20\40\x20\x20\74\x2f\x64\x73\x3a\113\145\171\x49\x6e\146\157\76\xa\40\40\x20\40\x20\40\x20\x20\x20\40\x20\40\x3c\x2f\155\144\x3a\x4b\145\x79\x44\145\x73\143\162\151\160\164\157\162\76\12\40\40\x20\x20\x20\40\x20\x20\x20\x20\x20\x20\x3c\x6d\144\x3a\x4b\x65\x79\x44\x65\163\143\x72\151\160\x74\157\162\40\165\163\x65\75\42\145\x6e\x63\162\x79\160\x74\151\157\x6e\x22\76\xa\40\40\x20\40\40\x20\x20\x20\x20\x20\x20\x20\40\x20\x3c\x64\163\x3a\x4b\x65\x79\111\x6e\146\x6f\x20\x78\155\154\156\163\72\x64\x73\75\x22\x68\164\x74\x70\72\57\57\x77\x77\167\56\167\63\56\x6f\x72\x67\x2f\62\x30\x30\x30\57\60\71\57\x78\x6d\154\144\163\x69\x67\43\42\x3e\12\x20\40\x20\x20\40\x20\40\40\40\x20\x20\x20\40\40\40\x20\74\x64\163\72\130\x35\x30\x39\104\x61\x74\141\x3e\xa\x20\x20\x20\x20\40\x20\40\x20\40\x20\40\40\40\40\40\x20\x20\x20\x3c\x64\163\72\x58\65\60\71\103\145\162\x74\x69\x66\151\x63\141\164\x65\x3e" . $Qx . "\74\x2f\144\x73\x3a\130\x35\60\71\103\145\162\x74\151\146\x69\143\x61\x74\145\76\xa\x20\40\40\40\x20\x20\40\x20\x20\x20\x20\40\40\x20\40\40\74\x2f\144\x73\x3a\130\65\x30\71\x44\x61\x74\141\76\xa\40\40\x20\40\40\40\40\x20\40\x20\x20\40\x20\x20\x3c\x2f\144\x73\72\113\x65\171\x49\156\146\157\76\12\x20\x20\x20\40\x20\40\40\x20\40\40\40\40\x3c\x2f\x6d\144\x3a\x4b\145\171\104\145\163\x63\x72\x69\x70\164\x6f\x72\76\12\40\x20\x20\x20\40\40\x20\40\40\40\40\40\74\155\x64\72\x53\x69\156\147\154\x65\x4c\157\x67\x6f\165\164\123\x65\x72\166\151\143\x65\40\102\151\156\144\151\156\147\x3d\x22\165\162\156\x3a\157\141\x73\151\163\72\x6e\x61\x6d\145\x73\x3a\164\143\72\123\x41\115\x4c\72\x32\56\x30\72\x62\x69\x6e\x64\x69\156\x67\163\x3a\110\x54\124\120\55\120\x4f\123\x54\42\x20\114\157\143\141\x74\x69\157\x6e\x3d\x22" . $Ew . "\x2f\x75\x73\x65\162\x2f\x6c\x6f\147\x6f\x75\x74\x22\x2f\76\12\40\40\x20\x20\x20\40\x20\40\x20\x20\40\x20\74\x6d\x64\x3a\x53\151\x6e\147\154\145\114\157\147\157\165\164\x53\x65\x72\166\151\143\x65\x20\x42\x69\156\144\151\x6e\x67\x3d\42\165\x72\x6e\72\x6f\141\x73\x69\x73\x3a\x6e\x61\155\145\x73\72\x74\x63\x3a\123\101\115\114\x3a\x32\x2e\60\x3a\x62\x69\x6e\144\x69\x6e\147\163\x3a\x48\x54\124\120\55\x52\x65\x64\x69\x72\145\143\164\x22\40\x4c\157\x63\x61\164\151\x6f\156\x3d\x22" . $Ew . "\57\165\x73\145\x72\x2f\154\x6f\x67\157\165\164\x22\57\76\xa\x20\x20\40\x20\x20\40\40\x20\40\40\x20\40\74\155\144\x3a\x4e\141\x6d\145\x49\104\106\x6f\x72\155\x61\x74\x3e\x75\x72\156\72\x6f\x61\x73\x69\163\x3a\156\141\155\x65\x73\72\x74\143\x3a\123\101\115\114\x3a\x31\x2e\x31\72\x6e\x61\155\145\x69\144\55\x66\x6f\162\155\141\164\x3a\x65\x6d\141\151\154\101\x64\x64\x72\145\x73\x73\x3c\x2f\155\144\72\x4e\x61\155\x65\111\104\106\x6f\x72\x6d\x61\164\76\12\40\40\x20\40\x20\40\x20\40\x20\x20\x20\x20\74\x6d\x64\72\116\x61\155\145\111\x44\106\x6f\162\155\x61\x74\x3e\165\x72\x6e\x3a\157\141\163\x69\x73\72\x6e\141\x6d\x65\163\x3a\x74\143\72\123\x41\x4d\x4c\x3a\x32\x2e\x30\72\156\141\x6d\x65\151\x64\55\146\x6f\162\155\x61\164\72\x75\156\163\160\145\x63\x69\x66\151\x65\x64\74\57\155\x64\x3a\116\x61\155\145\x49\x44\x46\157\162\155\141\x74\x3e\xa\40\40\40\x20\x20\40\x20\x20\40\40\40\40\x3c\155\144\72\116\x61\155\x65\111\x44\106\x6f\x72\155\x61\x74\76\x75\x72\x6e\72\x6f\x61\163\151\x73\x3a\x6e\141\x6d\x65\163\x3a\x74\143\x3a\x53\x41\x4d\114\x3a\62\x2e\60\72\x6e\141\155\x65\x69\144\55\x66\x6f\162\155\x61\x74\72\164\162\141\x6e\x73\x69\x65\156\164\x3c\x2f\155\144\72\x4e\141\x6d\x65\111\104\x46\157\162\155\141\164\76\xa\x20\x20\40\x20\40\40\x20\40\40\x20\40\40\74\155\x64\x3a\101\163\163\145\x72\164\x69\x6f\x6e\103\x6f\x6e\163\165\x6d\145\x72\123\145\162\166\x69\143\145\x20\x42\x69\156\x64\x69\x6e\147\x3d\x22\x75\x72\156\x3a\x6f\x61\163\x69\x73\72\x6e\141\155\x65\x73\x3a\164\x63\x3a\123\x41\115\114\72\62\56\x30\72\142\x69\x6e\x64\151\x6e\x67\x73\72\110\x54\x54\120\55\120\x4f\123\124\x22\x20\x4c\157\x63\x61\x74\x69\157\156\75\42" . $ZR . "\42\x20\x69\156\144\145\170\x3d\42\x31\x22\57\x3e\xa\x20\40\40\40\40\x20\x20\x20\40\40\x3c\57\155\x64\x3a\x53\x50\x53\x53\x4f\104\145\x73\143\x72\151\160\164\x6f\162\76\12\x20\x20\40\40\40\x20\x20\40\40\x20\74\155\144\x3a\x4f\162\x67\141\156\151\172\x61\x74\151\x6f\x6e\76\xa\x20\40\x20\40\x20\40\40\x20\x20\40\40\40\x3c\155\144\x3a\x4f\162\x67\141\156\x69\172\141\x74\151\x6f\156\116\x61\155\x65\x20\170\x6d\x6c\x3a\x6c\141\156\147\75\42\x65\156\55\x55\123\x22\x3e" . $bg->get("\155\157\137\163\x61\x6d\x6c\x5f\x6d\x65\164\141\144\141\164\x61\137\117\x72\x67\141\156\x69\x7a\141\164\151\157\156\116\x61\x6d\145") . "\x3c\x2f\x6d\x64\72\117\x72\x67\x61\156\151\x7a\x61\164\x69\157\x6e\x4e\x61\x6d\145\76\xa\40\x20\40\40\x20\40\40\40\40\x20\x20\40\x3c\x6d\144\x3a\x4f\x72\x67\141\156\151\x7a\141\x74\x69\x6f\x6e\x44\x69\163\160\x6c\x61\171\116\141\x6d\x65\40\x78\x6d\x6c\x3a\154\141\x6e\x67\x3d\42\145\x6e\55\x55\x53\x22\x3e" . $bg->get("\155\x6f\x5f\x73\141\155\154\137\117\x72\147\141\x6e\x69\172\141\x74\151\x6f\x6e\104\x69\163\x70\154\141\171\x4e\141\155\x65") . "\x3c\x2f\155\x64\x3a\117\162\x67\141\156\x69\x7a\141\x74\151\x6f\x6e\x44\x69\x73\160\x6c\141\171\116\x61\x6d\x65\76\12\40\x20\x20\40\x20\x20\40\40\x20\40\40\x20\x3c\x6d\144\x3a\x4f\162\147\141\x6e\x69\x7a\141\164\151\x6f\156\x55\x52\114\x20\x78\x6d\x6c\72\x6c\141\x6e\147\75\42\145\x6e\55\125\x53\42\76" . $bg->get("\x6d\x6f\x5f\163\141\155\154\x5f\117\x72\x67\141\x6e\151\x7a\141\164\x69\157\156\x55\x52\x4c") . "\x3c\x2f\x6d\144\72\117\x72\147\x61\x6e\x69\x7a\x61\164\151\x6f\156\x55\122\114\x3e\12\x20\40\40\40\x20\40\40\x20\x20\x20\x3c\57\x6d\144\72\x4f\x72\147\x61\x6e\x69\x7a\141\x74\151\x6f\156\76\12\x20\40\x20\40\40\x20\40\x20\x20\40\x3c\x6d\x64\72\x43\157\x6e\164\x61\x63\x74\120\145\162\x73\157\x6e\40\143\x6f\x6e\x74\x61\143\164\124\x79\x70\x65\x3d\x22\164\x65\x63\x68\156\151\143\x61\x6c\x22\76\12\x20\40\x20\x20\x20\x20\x20\x20\x20\40\x20\x20\74\x6d\144\x3a\x47\151\166\x65\156\x4e\x61\x6d\145\x3e" . $bg->get("\x6d\157\x5f\163\x61\155\154\137\x43\157\x6e\x74\141\x63\x74\x50\145\162\163\157\156\124\x65\x63\x68\x6e\x69\143\x61\x6c\116\x61\x6d\145") . "\x3c\57\155\144\72\x47\151\x76\x65\x6e\x4e\141\155\145\76\xa\40\x20\40\x20\x20\x20\x20\40\40\40\40\x20\74\155\144\x3a\105\x6d\x61\x69\154\101\144\x64\x72\145\163\x73\x3e" . $bg->get("\155\157\x5f\163\x61\155\x6c\137\x43\x6f\156\x74\x61\x63\164\x50\x65\x72\x73\157\x6e\124\145\143\x68\x6e\x69\x63\x61\x6c\x45\155\x61\151\x6c") . "\74\57\x6d\x64\x3a\x45\x6d\x61\x69\154\x41\144\x64\x72\x65\163\x73\x3e\12\40\40\40\x20\x20\40\x20\x20\40\40\74\57\x6d\144\72\x43\157\x6e\x74\141\143\164\x50\x65\162\163\157\156\76\12\x20\40\x20\40\x20\x20\40\40\x20\40\74\x6d\144\72\x43\x6f\x6e\x74\141\143\x74\120\x65\162\x73\157\156\x20\x63\157\156\164\x61\143\x74\x54\x79\x70\145\x3d\x22\x73\x75\x70\160\x6f\x72\164\42\76\xa\x20\x20\40\40\x20\x20\40\x20\x20\40\40\x20\74\x6d\x64\x3a\x47\x69\166\145\x6e\116\141\155\145\76" . $bg->get("\x6d\157\x5f\163\141\x6d\154\x5f\x43\x6f\x6e\164\141\143\x74\120\x65\x72\163\157\x6e\123\x75\160\x70\x6f\x72\x74\116\141\x6d\145") . "\x3c\57\155\x64\x3a\x47\151\166\145\x6e\116\141\x6d\145\x3e\xa\40\x20\x20\x20\40\40\40\x20\40\40\40\x20\74\155\144\x3a\105\x6d\141\151\x6c\x41\x64\x64\162\145\x73\163\x3e" . $bg->get("\155\x6f\137\x73\141\155\x6c\137\x43\157\156\164\141\143\164\x50\x65\x72\x73\157\x6e\x53\165\x70\x70\x6f\x72\x74\105\x6d\141\x69\x6c") . "\74\x2f\x6d\x64\72\105\x6d\x61\x69\x6c\101\144\144\162\x65\x73\163\x3e\xa\40\40\40\40\x20\x20\40\x20\x20\40\74\x2f\x6d\144\x3a\103\x6f\x6e\164\141\x63\x74\120\145\x72\163\x6f\x6e\76\xa\40\40\x20\40\x20\x20\x20\40\74\x2f\155\x64\x3a\105\x6e\x74\x69\x74\171\x44\x65\x73\143\x72\x69\x70\x74\157\x72\x3e";
        exit;
    }
    public static function moLicenseFetch($h4 = "\146\x65\164\x63\x68\114\151\143\145\156\x73\145\x4d\x61\x6e\165\141\x6c\x6c\171")
    {
        global $base_url;
        $VB = \Drupal::config("\x6d\x69\x6e\x69\x6f\162\141\156\147\x65\137\163\x61\155\154\x2e\163\145\x74\x74\x69\156\x67\163")->get("\x6d\x69\x6e\x69\x6f\162\x61\x6e\x67\x65\137\x73\141\x6d\154\137\143\x75\163\x74\x6f\x6d\145\x72\137\x61\x64\155\151\x6e\x5f\145\x6d\141\151\x6c");
        $km = new MiniorangeSAMLCustomer($VB, NULL, NULL, NULL);
        $JE = $km->ccl() !== NULL ? json_decode($km->ccl(), true) : '';
        if (!empty($JE)) {
            goto LH;
        }
        if ($h4 == "\x66\x65\164\143\x68\114\x69\x63\145\x6e\x73\x65\x4d\x61\x6e\165\x61\154\x6c\171") {
            goto Qd;
        }
        \Drupal::logger("\155\151\x6e\x69\x6f\162\141\x6e\x67\145\137\163\x61\x6d\x6c")->error("\123\x6f\x6d\145\164\150\x69\x6e\147\40\x77\145\x6e\x74\40\167\x72\x6f\156\147\x20\167\150\x69\154\145\x20\146\x65\164\143\x68\x69\x6e\147\40\x6c\x69\143\x65\156\163\x65\40\165\x70\144\141\164\x65\x20\151\x6e\40" . __FUNCTION__ . "\40\x28\154\x69\x6e\x65\x20" . __LINE__ . "\x20\157\146\x20" . __FILE__ . "\51");
        return;
        goto oP;
        Qd:
        \Drupal::messenger()->addError(t("\x53\157\x6d\x65\x74\x68\x69\156\147\40\167\x65\x6e\x74\40\167\162\x6f\156\x67\x20\x77\x68\x69\154\x65\40\x66\x65\x74\x63\150\151\156\x67\40\154\x69\143\x65\x6e\163\x65\x20\165\160\x64\141\x74\145"));
        $wy = new RedirectResponse($base_url . "\x2f\141\x64\155\x69\156\x2f\x63\x6f\156\146\x69\x67\x2f\x70\145\x6f\160\x6c\145\x2f\x6d\151\156\151\x6f\162\x61\156\147\x65\x5f\163\141\x6d\154\x2f\143\165\x73\164\157\x6d\x65\x72\137\163\145\164\x75\x70");
        return $wy->send();
        oP:
        LH:
        Utilities::mo_save_expiry_details($JE);
        $O8 = \Drupal::config("\x6d\x69\x6e\x69\157\x72\141\156\x67\145\137\163\x61\155\154\56\163\x65\x74\164\151\x6e\x67\163")->get("\x6d\151\156\x69\157\x72\141\x6e\147\145\137\x6d\x61\151\x6e\x74\145\156\x61\156\143\145\137\145\x78\x70\151\x72\171");
        $Ev = Utilities::getIsLicenseExpired($O8);
        if (!$Ev["\x4c\151\x63\x65\x6e\163\x65\101\x6c\162\145\x61\144\x79\x45\x78\160\x69\162\145\144"]) {
            goto b1;
        }
        \Drupal::logger("\x6d\x69\x6e\x69\x6f\x72\x61\156\147\x65\137\163\x61\x6d\154")->error("\x59\157\165\162\x20\155\151\x6e\x69\117\x72\x61\x6e\x67\145\40\x53\x41\x4d\x4c\x20\123\x50\40\155\x6f\x64\165\154\145\x20\x6d\x61\151\x6e\164\x65\x6e\x61\156\143\x65\40\x68\141\x73\40\x65\x78\160\151\x72\x65\x64\56\x20\x54\x68\x69\x73\40\x68\141\x73\40\160\162\x65\166\145\156\x74\x65\144\x20\171\157\x75\x20\x66\162\x6f\155\40\162\x65\x63\x65\x69\166\x69\156\x67\x20\x61\x6e\171\x20\x6d\157\x64\165\x6c\x65\40\165\160\144\x61\164\x65\x73\x20\x63\157\156\x74\x61\151\x6e\x69\156\147\x20\x62\x75\x67\x20\x66\151\x78\145\163\54\x20\x6e\x65\167\x20\x66\x65\141\164\x75\x72\145\163\54\x20\141\156\144\x20\145\x76\x65\156\40\143\x6f\x6d\x70\x61\164\x69\x62\151\154\151\164\171\x20\x63\x68\141\x6e\147\145\163\x2e\x20\120\x6c\145\x61\x73\145\40\143\x6f\156\164\x61\143\x74\40\x75\x73\x20\x6f\x6e\x20\74\141\x20\150\162\145\146\40\75\42\144\162\x75\x70\141\x6c\163\x75\160\160\157\162\164\x40\x78\145\143\x75\162\x69\x66\x79\56\x63\x6f\x6d\x22\x3e\x64\x72\x75\160\x61\154\163\165\160\x70\157\x72\164\100\x78\145\143\x75\x72\x69\146\x79\x2e\143\157\155\x3c\57\x61\76\40\x74\x6f\x20\162\145\156\145\167\x20\x79\157\165\162\x20\x6d\141\x69\x6e\x74\x65\156\141\156\143\145\56");
        b1:
        if (!($h4 == "\146\145\x74\x63\x68\114\x69\143\x65\x6e\x73\x65\115\141\x6e\165\x61\x6c\154\171")) {
            goto rc;
        }
        \Drupal::messenger()->addStatus(t("\123\165\143\143\145\163\x73\x66\x75\154\154\x79\40\x66\145\x74\x63\150\x65\x64\40\164\x68\145\40\154\x69\143\x65\x6e\x73\145\x20\144\x65\x74\141\151\154\x73"));
        $wy = new RedirectResponse($base_url . "\57\x61\144\x6d\x69\156\57\143\157\x6e\x66\x69\x67\57\160\145\x6f\160\154\x65\57\155\x69\156\x69\x6f\162\141\156\x67\x65\x5f\163\x61\x6d\154\x2f\143\165\163\x74\x6f\x6d\x65\162\137\x73\x65\x74\165\160");
        return $wy->send();
        rc:
    }
    public static function mappingDetailsToggle()
    {
        $KL = \Drupal::configFactory()->getEditable("\155\x69\156\x69\157\x72\x61\x6e\147\x65\x5f\163\x61\x6d\154\56\x73\x65\164\x74\151\156\x67\x73");
        $gY = $KL->get("\155\x6f\137\x73\x61\x6d\x6c\x5f\x6d\141\160\160\151\156\147\x5f\144\145\x74\x61\x69\x6c\163\x5f\164\x6f\x67\x67\x6c\x65") ?? 1;
        $gY = !$gY;
        $KL->set("\x6d\157\137\163\141\x6d\154\x5f\155\141\x70\160\151\x6e\147\x5f\144\x65\x74\141\151\154\x73\x5f\164\157\147\x67\x6c\145", $gY)->save();
        $SS = \Drupal::request()->headers->get("\162\145\146\x65\x72\x65\x72");
        return new RedirectResponse($SS);
    }
    public static function getDestinationParameter()
    {
        $Af = \Drupal::request()->server->get("\x48\124\x54\120\137\122\105\106\x45\x52\105\122");
        $kN = '';
        if (empty($Af)) {
            goto J_;
        }
        $AY = parse_url($Af, PHP_URL_QUERY) ?? '';
        parse_str($AY, $Tu);
        if (!isset($Tu["\x64\x65\x73\x74\151\156\x61\x74\x69\x6f\x6e"])) {
            goto P4;
        }
        $kN = $Tu["\x64\x65\163\164\x69\x6e\141\x74\151\157\x6e"];
        P4:
        J_:
        if (!empty($kN)) {
            goto Ze;
        }
        $kN = isset($_REQUEST["\144\145\163\x74\x69\156\x61\164\151\x6f\156"]) ? trim($_REQUEST["\144\145\x73\164\x69\156\x61\164\151\157\x6e"], "\x27") : '';
        Ze:
        return $kN;
    }
    public static function isBooleanField($q7)
    {
        $Eu = FieldStorageConfig::loadByName("\165\x73\x65\162", $q7);
        $c2 = $Eu->getType();
        if (!($c2 == "\142\x6f\157\x6c\145\141\156")) {
            goto ZV;
        }
        return TRUE;
        ZV:
        return FALSE;
    }
    public static function removeBracketsForRoleMapping($EB)
    {
        $EB = str_replace("\42", '', $EB);
        $EB = str_replace("\47", '', $EB);
        $js = function ($EB) {
            $sF = ["\173" => "\x7d", "\50" => "\x29", "\133" => "\x5d"];
            if (in_array($EB[0], array_keys($sF))) {
                goto dZ;
            }
            return FALSE;
            goto Xy;
            dZ:
            return $sF[$EB[0]] == $EB[-1];
            Xy:
        };
        if (!$js($EB)) {
            goto J3;
        }
        $EB = substr($EB, 1);
        $EB = substr($EB, 0, -1);
        J3:
        return $EB;
    }
    public static function toggleSsoStatus()
    {
        $cS = \Drupal::request()->query->get("\151\144");
        $Af = \Drupal::request()->server->get("\110\124\x54\120\137\122\105\x46\105\122\105\x52");
        $p_ = new MiniorangeSAMLIDP($cS);
        $HG = !$p_->getMoSpEnableLoginWithSaml() ? "\x65\156\x61\x62\x6c\145\x64" : "\x64\x69\x73\x61\142\x6c\145\x64";
        $p_->toggleSsoStatus();
        \Drupal::messenger()->addStatus(t("\x53\123\x4f\x20\x69\x73\40\45\x73\x74\x61\x74\x75\163\40\x66\x6f\162\40\x40\x69\x64\160", ["\x25\x73\164\141\164\165\163" => $HG, "\x40\151\144\x70" => $p_->getMoSpIdpName()]));
        $wy = new RedirectResponse($Af);
        return $wy->send();
    }
    public static function nameIdDebug()
    {
        $QU = \Drupal::service("\x6d\x69\156\x69\157\x72\x61\156\147\145\x5f\x73\141\x6d\154\56\163\x61\x6d\x6c\137\x6e\x61\155\145\137\151\144\x5f\x73\x65\162\x76\x69\x63\145");
        $QP = $QU->getStatistics();
        $pZ = "\74\150\62\x3e\123\x41\115\114\40\116\141\155\x65\111\104\x20\x53\145\162\x76\151\143\145\x20\x44\x65\142\x75\147\x20\111\156\x66\x6f\162\155\x61\x74\151\x6f\156\74\57\x68\62\76";
        if (isset($QP["\145\162\162\x6f\x72"])) {
            goto Px;
        }
        $pZ .= "\74\144\151\166\40\x63\154\141\163\x73\75\42\x6d\145\x73\163\141\147\x65\163\40\155\x65\x73\x73\141\147\x65\163\x2d\55\x73\x74\x61\164\165\163\x22\x3e\123\x74\x61\x74\151\163\x74\x69\143\163\40\162\145\x74\x72\x69\145\x76\145\144\40\x73\x75\143\x63\x65\163\163\146\x75\x6c\154\x79\40\141\x74\40" . htmlspecialchars($QP["\143\x68\145\143\x6b\145\144\137\141\164"]) . "\x3c\57\x64\151\x76\76";
        $pZ .= "\x3c\164\x61\x62\x6c\x65\40\143\x6c\x61\163\163\x3d\42\x72\145\163\160\157\x6e\x73\151\x76\145\x2d\145\156\141\142\x6c\145\144\x22\40\x64\x61\164\141\55\x64\162\165\x70\141\154\x2d\x73\145\x6c\145\143\164\157\x72\x3d\42\x74\141\142\154\x65\42\x3e";
        $pZ .= "\x3c\164\x68\x65\141\144\x3e\x3c\164\162\76\x3c\164\x68\x3e\x4d\145\x74\162\151\143\74\x2f\164\x68\x3e\x3c\x74\x68\76\x56\141\154\x75\145\x3c\57\164\x68\x3e\x3c\57\x74\x72\x3e\74\x2f\164\x68\145\141\144\x3e";
        $pZ .= "\74\164\142\x6f\x64\171\76";
        $pZ .= "\74\x74\162\76\74\x74\144\76\124\157\164\x61\154\x20\x4e\141\155\145\x49\104\40\x4d\141\x70\160\151\156\147\x73\74\57\164\144\76\x3c\x74\x64\76" . $QP["\164\x6f\164\x61\154\x5f\155\141\160\x70\151\x6e\x67\163"] . "\x3c\x2f\164\x64\76\x3c\x2f\x74\162\x3e";
        $pZ .= "\x3c\x74\162\x3e\74\164\144\76\126\x61\x6c\x69\x64\x20\x4e\x61\x6d\145\111\x44\40\115\x61\160\160\x69\156\x67\x73\74\57\x74\144\x3e\x3c\x74\x64\76" . $QP["\166\141\154\151\x64\x5f\x6d\x61\160\160\x69\x6e\147\163"] . "\74\57\x74\144\76\74\x2f\x74\162\x3e";
        $pZ .= "\74\164\162\76\74\164\144\76\105\170\160\151\x72\145\x64\40\x4e\141\x6d\x65\111\x44\40\x4d\x61\x70\x70\151\x6e\147\x73\x3c\x2f\x74\x64\76\74\x74\144\x3e" . $QP["\145\170\160\151\162\145\144\137\x6d\141\x70\x70\151\156\147\x73"] . "\74\57\164\x64\76\x3c\57\x74\162\76";
        $pZ .= "\74\57\x74\x62\x6f\144\171\x3e";
        $pZ .= "\x3c\57\164\141\x62\154\145\x3e";
        goto bn;
        Px:
        $pZ .= "\x3c\x64\x69\166\x20\143\x6c\x61\x73\x73\x3d\x22\x6d\x65\163\163\x61\147\x65\x73\x20\155\145\x73\163\x61\147\x65\163\55\x2d\145\x72\x72\x6f\x72\x22\76\x45\x72\x72\157\x72\72\x20" . htmlspecialchars($QP["\x65\x72\x72\x6f\x72"]) . "\74\x2f\x64\151\x76\76";
        bn:
        $pZ .= "\74\x68\x33\76\x54\145\x73\x74\151\x6e\147\x20\103\157\x6d\155\141\156\144\163\74\x2f\150\63\x3e";
        $pZ .= "\x3c\160\76\x59\x6f\165\40\143\x61\x6e\x20\x74\145\163\164\40\x74\x68\145\x20\x4e\141\x6d\x65\x49\x44\x20\x73\x65\162\x76\151\143\145\40\x75\163\151\x6e\147\x20\164\x68\x65\163\145\x20\104\162\165\163\x68\40\x63\x6f\x6d\x6d\x61\156\x64\163\72\74\x2f\x70\x3e";
        $pZ .= "\74\160\x72\145\76";
        $pZ .= "\x23\40\126\151\x65\x77\40\144\x65\164\141\151\154\145\144\x20\163\164\x61\164\x69\163\x74\151\x63\x73\74\142\162\76";
        $pZ .= "\x64\x72\x75\163\150\40\145\166\141\x6c\40\x22\x70\162\151\x6e\x74\137\x72\x28\x5c\104\x72\165\160\x61\154\x3a\72\x73\x65\x72\x76\151\143\145\x28\x27\x6d\x69\x6e\151\x6f\x72\x61\156\x67\x65\x5f\x73\x61\x6d\x6c\x2e\163\141\155\x6c\137\156\x61\155\x65\137\x69\144\137\163\x65\162\x76\x69\143\x65\47\x29\55\76\147\145\x74\123\164\x61\x74\151\163\x74\151\143\x73\x28\x29\x29\73\x22\74\142\x72\76\74\142\162\76";
        $pZ .= "\43\40\x43\154\145\141\156\x20\165\x70\x20\x65\x78\x70\x69\x72\x65\144\x20\x6d\141\160\160\x69\x6e\x67\163\74\x62\162\76";
        $pZ .= "\144\x72\x75\163\x68\x20\145\166\141\154\40\42\145\143\150\157\40\47\x44\x65\x6c\x65\164\145\x64\72\40\47\x20\56\x20\x5c\x44\162\165\160\141\x6c\72\72\163\x65\162\x76\x69\143\x65\x28\47\x6d\151\156\151\x6f\x72\141\156\x67\145\137\x73\141\x6d\154\56\x73\141\155\154\x5f\x6e\141\x6d\x65\137\151\144\x5f\x73\x65\162\166\151\143\145\x27\x29\x2d\x3e\x63\x6c\x65\141\x6e\x75\160\x45\x78\x70\151\x72\145\x64\115\x61\x70\160\151\156\x67\x73\50\x29\40\x2e\40\x27\x20\155\x61\x70\x70\x69\156\147\163\134\156\47\x3b\x22\74\142\x72\x3e\x3c\142\x72\x3e";
        $pZ .= "\x23\x20\103\150\145\x63\153\x20\x69\146\x20\164\x61\142\154\x65\x20\145\170\x69\x73\x74\163\74\x62\x72\x3e";
        $pZ .= "\144\162\x75\163\x68\x20\145\166\x61\x6c\x20\x22\x65\143\x68\x6f\40\47\124\141\x62\x6c\145\40\145\170\x69\x73\164\163\72\x20\47\40\x2e\x20\x28\134\104\162\165\x70\141\154\72\72\x64\x61\x74\141\142\x61\x73\x65\50\51\55\76\163\143\150\x65\x6d\x61\x28\x29\55\x3e\164\141\142\154\145\105\170\151\163\x74\x73\50\47\155\x69\x6e\151\x6f\x72\x61\156\x67\145\x5f\163\x61\x6d\x6c\137\x6e\x61\x6d\x65\x69\x64\137\x6d\141\x70\x27\51\40\x3f\x20\x27\x59\x65\163\x27\40\x3a\x20\x27\116\157\x27\x29\40\56\40\47\134\x6e\x27\73\42\74\x62\x72\76";
        $pZ .= "\x3c\x2f\160\162\x65\x3e";
        $pZ .= "\x3c\150\63\x3e\x4c\157\x67\x67\x69\156\147\40\x49\156\x66\157\162\155\x61\x74\151\x6f\156\x3c\57\x68\x33\76";
        $pZ .= "\x3c\x70\76\123\101\115\x4c\40\116\141\155\x65\111\x44\40\157\x70\x65\x72\x61\164\x69\157\x6e\163\40\x61\162\145\x20\154\157\x67\x67\145\144\x20\x77\151\164\150\x20\160\x72\x65\x66\x69\x78\40\x22\123\x41\115\x4c\x20\x4e\x61\155\145\111\x44\x20\x53\145\x72\x76\151\x63\x65\x3a\x22\x20\x69\156\40\x74\150\145\x20\163\x79\163\164\x65\155\40\154\x6f\x67\x73\x2e\74\57\x70\x3e";
        $pZ .= "\74\x70\x3e\x45\156\141\142\x6c\x65\40\x64\x65\x62\x75\x67\40\x6c\x6f\147\x67\x69\156\x67\x20\x69\156\40\x53\x41\115\114\x20\143\x6f\x6e\x66\151\147\165\x72\141\164\151\157\x6e\40\146\157\x72\40\143\x6f\155\x70\x72\x65\150\x65\156\163\151\x76\145\40\x6c\157\147\147\151\x6e\x67\56\74\57\160\76";
        $pZ .= "\x3c\160\76\x3c\141\40\150\162\x65\x66\x3d\42\x2f\141\x64\155\151\156\57\x72\x65\x70\157\162\x74\x73\57\144\142\x6c\x6f\147\42\76\126\x69\145\167\40\123\x79\163\164\x65\155\40\114\157\147\x73\74\57\141\76\x3c\x2f\160\76";
        $pZ .= "\x3c\150\x33\x3e\x48\x6f\x77\40\x69\164\40\x57\x6f\x72\x6b\x73\x3c\x2f\x68\x33\x3e";
        $pZ .= "\x3c\157\154\76";
        $pZ .= "\x3c\x6c\151\76\x3c\x73\164\162\x6f\x6e\x67\x3e\104\x75\162\x69\156\147\40\114\157\147\151\156\x3a\74\x2f\x73\x74\x72\157\x6e\x67\76\40\116\141\155\145\x49\x44\x20\x76\141\154\165\x65\x73\40\146\162\x6f\x6d\40\x53\x41\x4d\114\40\x72\145\163\160\x6f\x6e\163\x65\163\40\x61\162\145\40\x73\164\157\x72\145\144\40\151\x6e\40\164\x68\145\x20\x64\x61\x74\x61\x62\x61\163\x65\x20\x77\151\164\x68\x20\141\x20\62\64\55\x68\x6f\x75\x72\x20\x65\170\x70\x69\162\x79\56\74\x2f\x6c\x69\x3e";
        $pZ .= "\74\x6c\x69\76\74\x73\164\x72\x6f\x6e\x67\76\104\x75\x72\x69\x6e\147\40\x49\x64\120\x2d\x49\x6e\151\164\x69\x61\164\145\x64\40\114\157\x67\157\165\x74\x3a\74\x2f\163\164\x72\157\156\x67\76\x20\124\150\x65\x20\x73\171\163\x74\145\155\x20\154\x6f\x6f\x6b\x73\x20\x75\160\40\165\x73\145\162\x73\x20\142\171\x20\x4e\x61\x6d\145\111\104\40\164\x6f\40\150\x61\156\x64\x6c\145\40\x6c\157\x67\x6f\165\x74\x20\145\166\145\156\40\167\x68\x65\x6e\40\x73\x65\x73\x73\151\157\x6e\40\x63\157\x6f\x6b\151\145\x73\x20\141\162\x65\x20\142\154\157\x63\153\x65\x64\56\x3c\57\x6c\151\76";
        $pZ .= "\74\x6c\151\76\74\163\164\162\157\156\147\76\x43\x6c\145\141\x6e\165\160\72\74\57\x73\164\162\x6f\156\147\x3e\40\x45\x78\160\x69\162\x65\x64\x20\155\141\160\160\151\156\x67\x73\x20\x61\x72\x65\40\x61\165\x74\157\155\x61\164\151\143\141\154\154\171\x20\143\154\x65\141\x6e\x65\x64\x20\x64\x75\x72\x69\x6e\147\40\x63\x72\x6f\156\40\x72\165\156\x73\56\x3c\x2f\154\x69\76";
        $pZ .= "\74\57\157\x6c\76";
        return ["\x23\155\141\162\153\x75\160" => $pZ];
    }
}
