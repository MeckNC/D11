<?php


namespace Drupal\miniorange_oauth_client\Service;

use Drupal\Core\Entity\EntityInterface;
use Drupal\miniorange_oauth_client\Utilities;
trait MOTrait
{
    protected static final function initializeSession()
    {
        if (!(session_status() === PHP_SESSION_NONE)) {
            goto wS;
        }
        session_start();
        wS:
        return self::getService("\163\145\163\x73\x69\157\156");
    }
    protected static final function getService(string $wC) : mixed
    {
        return \Drupal::service($wC);
    }
    protected static final function cacheKill() : void
    {
        self::getService("\x70\141\x67\x65\x5f\x63\x61\x63\x68\145\137\x6b\151\154\154\137\x73\167\x69\x74\143\150")->trigger();
    }
    protected static function flattenArray($P0, $B9 = '') : array
    {
        $K8 = [];
        foreach ($P0 as $T1 => $xj) {
            $E8 = $B9 !== '' ? $B9 . "\x3e" . $T1 : $T1;
            $K8 += is_array($xj) ? self::flattenArray($xj, $E8) : [$E8 => $xj];
            i1:
        }
        kw:
        return $K8;
    }
    public final function updateSessionData(string $zg, string $hV) : void
    {
        $this->session->set("\x6f\141\x75\x74\x68\62\163\x74\x61\x74\145", $hV);
        $this->session->set("\x61\160\160\x6e\x61\155\145", $zg);
    }
    public final function validateOAuthConfiguration() : void
    {
        $Z7 = $this->oauth_config->get("\x6d\x69\156\x69\x6f\x72\141\x6e\147\145\x5f\x6f\x61\165\x74\x68\x5f\143\154\x69\x65\156\x74\x5f\x63\165\163\x74\x6f\x6d\145\162\x5f\141\x64\x6d\151\156\137\x66\x72\141\x75\x64\137\x63\x68\145\x63\x6b");
        $kj = $this->oauth_config->get("\155\x69\x6e\151\157\162\141\156\147\145\137\157\141\x75\x74\150\137\x63\154\151\x65\x6e\164\x5f\x63\165\163\164\157\x6d\x65\162\137\x61\x64\x6d\x69\x6e\137\164\157\x6b\x65\156");
        $Pp = $this->oauth_config->get("\155\151\x6e\x69\157\x72\x61\156\147\x65\x5f\157\141\165\x74\x68\137\151\163\x4d\165\154\x74\x69\123\x69\x74\145\x50\x6c\x75\x67\151\x6e\x52\145\x71\165\145\163\164\145\144");
        $QS = $this->oauth_config->get("\x6d\151\x6e\151\x6f\162\x61\x6e\147\145\137\x6f\x61\165\164\x68\x5f\x63\x6c\151\145\x6e\164\137\x63\165\163\164\x6f\155\x65\x72\x5f\x61\144\x6d\151\156\137\145\x6d\141\x69\154");
        $N3 = $this->oauth_config->get("\x6d\x69\156\x69\x6f\x72\141\156\147\145\137\157\x61\x75\x74\150\137\x63\x6c\x69\x65\156\164\137\154\151\x63\145\x6e\x73\145\x5f\x6b\145\171");
        $Ri = \Drupal::state()->get("\155\x69\x6e\151\x6f\x72\x61\156\x67\145\137\157\141\x75\164\x68\x5f\151\x73\137\164\x72\x69\141\x6c");
        $IE = $this->oauth_config->get("\155\x69\x6e\x69\x6f\162\141\156\147\145\137\x6f\141\x75\164\x68\137\154\x69\143\x65\156\163\x65\105\170\160\151\162\171") ?? '';
        $S4 = Utilities::check_fraud();
        $wy = time();
        $ta = Utilities::decrypt_data($Z7, $kj);
        $V1 = Utilities::decrypt_data($Z7, $kj, "\101\105\123\x2d\61\62\70\55\105\x43\x42");
        if (empty($QS)) {
            goto Dk;
        }
        if (empty($N3)) {
            goto et;
        }
        if (!$Pp && ($S4 !== $ta && $S4 !== $V1)) {
            goto sr;
        }
        if ($Ri && (!$IE || strtotime($IE) < $wy)) {
            goto kX;
        }
        goto iB;
        Dk:
        Utilities::show_sso_error_message("\x49\164\x20\x61\x70\x70\145\x61\x72\163\40\164\x68\x61\164\40\171\x6f\x75\40\x61\162\x65\40\x6e\x6f\x74\x20\x6c\x6f\x67\147\x65\x64\x20\151\x6e\x74\x6f\x20\164\150\x65\40\155\157\144\x75\154\x65\x2e", "\x50\154\145\x61\x73\145\40\x6c\x6f\x67\40\x69\x6e\40\x74\x6f\x20\x74\x68\145\x20\x6d\x6f\x64\165\x6c\145\x2e");
        goto iB;
        et:
        Utilities::show_sso_error_message("\111\164\40\141\160\160\x65\141\162\x73\40\x74\x68\141\164\40\x79\x6f\165\x20\x68\x61\x76\145\x20\156\157\x74\x20\166\145\x72\151\x66\151\145\144\x20\x79\x6f\x75\x72\x20\x6c\x69\x63\x65\156\163\x65\40\x6b\145\x79", "\120\x6c\x65\x61\x73\x65\40\166\145\162\x69\x66\x79\40\x79\157\x75\162\40\154\x69\x63\145\x6e\163\x65\40\x6b\145\x79\56");
        goto iB;
        sr:
        Utilities::show_sso_error_message("\x54\x68\x65\x20\154\x69\143\145\x6e\163\x65\x20\x6b\x65\x79\40\x79\157\x75\40\x68\141\x76\145\40\x65\x6e\x74\x65\162\x65\144\x20\x68\141\163\x20\141\154\162\145\141\x64\171\40\142\145\145\156\x20\165\163\145\144\56", "\120\154\145\141\163\145\x20\x65\156\x74\x65\x72\x20\x61\x20\153\145\x79\40\x77\x68\151\143\x68\40\150\141\163\x20\156\x6f\x74\40\142\145\145\156\x20\x75\x73\145\x64\x20\142\x65\x66\x6f\162\145\x20\157\156\40\141\x6e\x79\40\x6f\164\x68\145\x72\40\x69\x6e\x73\x74\141\x6e\143\x65\x20\157\x72\x20\151\x66\x20\171\157\x75\40\x68\141\166\x65\40\x65\170\x68\x61\x75\163\x74\145\144\x20\x61\154\154\40\x79\157\x75\x72\x20\153\x65\171\x73\x2c\x20\x79\157\x75\40\143\x61\156\40\x70\165\162\143\x68\x61\x73\x65\40\x6d\157\x72\145\40\154\151\x63\145\156\x73\145\163\56");
        goto iB;
        kX:
        Utilities::show_sso_error_message("\131\x6f\x75\x72\40\x74\x72\x69\x61\x6c\x20\154\x69\143\x65\x6e\x73\x65\x20\150\x61\x73\40\145\x78\x70\151\162\145\144\x20\157\156\40" . date("\154\40\115\40\152\54\40\x59", strtotime($IE)), "\56\40\x52\x65\x61\143\150\x20\x6f\165\164\40\164\x6f\40\x75\x73\40\x61\x74\40\74\141\40\x68\x72\145\x66\x3d\x22\x6d\141\151\x6c\164\157\72\72\144\162\x75\160\141\x6c\163\x75\x70\x70\157\162\164\x40\170\145\x63\x75\162\151\x66\171\x2e\x63\x6f\155\42\76\x64\x72\x75\160\x61\x6c\x73\165\160\160\x6f\x72\164\100\x78\x65\x63\165\162\x69\x66\x79\x2e\143\x6f\155\74\57\x61\76\40\164\157\40\x75\x70\147\x72\x61\144\x65\x20\x79\157\165\162\x20\x6c\x69\143\145\156\x73\145\x2e");
        iB:
    }
    public function getCurrentProviderConfig($lB) : EntityInterface
    {
        return $this->entity_type_manager->getStorage("\143\154\151\145\156\164\x5f\x63\157\156\146\x69\147")->load($lB);
    }
}
