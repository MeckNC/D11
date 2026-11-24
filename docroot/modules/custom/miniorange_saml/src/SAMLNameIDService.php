<?php


declare (strict_types=1);
namespace Drupal\miniorange_saml;

use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\user\Entity\User;
class SAMLNameIDService
{
    protected $database;
    protected $logger;
    public function __construct(Connection $W2, LoggerChannelFactoryInterface $aA)
    {
        $this->database = $W2;
        $this->logger = $aA->get("\155\151\x6e\151\x6f\x72\141\x6e\147\x65\x5f\x73\141\x6d\x6c");
    }
    public function storeNameID(int $ve, string $pF, string $cV, ?string $A1 = null) : bool
    {
        try {
            if ($this->database->schema()->tableExists("\x6d\x69\156\151\x6f\162\x61\x6e\147\x65\137\x73\x61\x6d\154\137\156\x61\x6d\x65\x69\144\x5f\x6d\x61\160")) {
                goto gi;
            }
            return FALSE;
            gi:
            if (!(empty($pF) || empty($cV) || $ve <= 0)) {
                goto oi;
            }
            return FALSE;
            oi:
            $i2 = $this->deleteNameIDByUser($ve, $cV);
            if (!($i2 > 0)) {
                goto Zd;
            }
            Zd:
            $aW = time() + 86400;
            $M0 = time();
            $GI = $this->database->insert("\155\151\x6e\x69\157\x72\141\156\147\x65\137\163\141\155\x6c\137\156\141\x6d\145\x69\144\137\x6d\141\160")->fields(["\x75\151\144" => $ve, "\x6e\141\x6d\x65\137\x69\144" => $pF, "\x69\144\x70\x5f\145\156\164\x69\164\171\x5f\x69\x64" => $cV, "\163\x65\163\x73\x69\157\156\x5f\x69\156\144\145\170" => $A1, "\x63\162\145\x61\x74\145\x64" => $M0, "\145\x78\160\151\x72\x65\x73" => $aW])->execute();
            return TRUE;
        } catch (\Exception $uv) {
            return FALSE;
        }
    }
    public function findUserByNameID(string $pF, ?string $cV = null) : ?User
    {
        try {
            if ($this->database->schema()->tableExists("\x6d\151\x6e\151\157\162\141\156\x67\x65\x5f\163\141\x6d\154\137\x6e\141\155\145\151\x64\137\155\x61\x70")) {
                goto dn;
            }
            return NULL;
            dn:
            if (!empty($pF)) {
                goto Ob;
            }
            return NULL;
            Ob:
            $AY = $this->database->select("\x6d\151\156\151\157\162\x61\156\x67\x65\x5f\163\x61\x6d\x6c\x5f\156\x61\155\145\151\144\x5f\155\141\x70", "\155")->fields("\155", ["\x75\151\x64", "\x73\x65\x73\163\x69\x6f\156\137\151\156\x64\x65\170", "\x63\x72\x65\141\164\145\x64", "\x65\x78\160\151\x72\x65\x73"])->condition("\155\56\156\x61\155\x65\137\x69\x64", $pF)->condition("\155\x2e\145\170\160\151\x72\x65\x73", time(), "\x3e");
            if (!$cV) {
                goto H9;
            }
            $AY->condition("\155\x2e\151\144\x70\137\145\x6e\x74\151\164\x79\137\151\144", $cV);
            H9:
            $Nm = $AY->execute()->fetchAssoc();
            if ($Nm) {
                goto EE;
            }
            $dL = $this->database->select("\x6d\x69\156\x69\157\162\x61\156\x67\145\137\x73\141\155\154\x5f\x6e\x61\x6d\145\x69\144\137\155\x61\x70", "\x6d")->fields("\x6d", ["\165\x69\x64", "\x65\x78\160\x69\x72\x65\x73"])->condition("\x6d\56\x6e\141\x6d\145\137\x69\144", $pF);
            if (!$cV) {
                goto k1;
            }
            $dL->condition("\x6d\x2e\151\x64\160\137\145\x6e\x74\151\x74\x79\x5f\151\144", $cV);
            k1:
            $tr = $dL->execute()->fetchAssoc();
            if (!$tr) {
                goto vA;
            }
            vA:
            goto Pz;
            EE:
            $user = User::load($Nm["\165\x69\x64"]);
            if ($user) {
                goto f3;
            }
            goto Ls;
            f3:
            return $user;
            Ls:
            Pz:
        } catch (\Exception $uv) {
        }
        return NULL;
    }
    public function deleteNameIDByUser(int $ve, ?string $cV = null) : int
    {
        try {
            if ($this->database->schema()->tableExists("\155\x69\156\151\157\x72\x61\x6e\x67\145\137\163\141\x6d\x6c\137\156\x61\155\x65\x69\x64\137\x6d\x61\x70")) {
                goto AB;
            }
            return 0;
            AB:
            $AY = $this->database->delete("\155\151\x6e\151\157\162\x61\156\147\145\x5f\x73\141\155\154\x5f\x6e\x61\155\x65\x69\x64\137\x6d\141\x70")->condition("\x75\151\x64", $ve);
            if (!$cV) {
                goto u4;
            }
            $AY->condition("\151\x64\160\x5f\145\156\x74\151\164\x79\x5f\x69\144", $cV);
            u4:
            $b0 = $AY->execute();
            if ($b0 > 0) {
                goto Fc;
            }
            goto Fh;
            Fc:
            Fh:
            return (int) $b0;
        } catch (\Exception $uv) {
            return 0;
        }
    }
    public function deleteNameID(string $pF, ?string $cV = null) : bool
    {
        try {
            if ($this->database->schema()->tableExists("\155\x69\156\x69\x6f\x72\141\156\147\x65\x5f\x73\x61\x6d\154\137\156\141\x6d\145\151\144\x5f\155\x61\x70")) {
                goto YE;
            }
            return FALSE;
            YE:
            if (!empty($pF)) {
                goto ag;
            }
            return FALSE;
            ag:
            $AY = $this->database->delete("\155\151\156\x69\157\162\x61\x6e\147\x65\x5f\x73\x61\155\x6c\137\x6e\x61\155\145\x69\x64\137\155\141\160")->condition("\x6e\141\x6d\145\x5f\x69\144", $pF);
            if (!$cV) {
                goto LR;
            }
            $AY->condition("\151\144\x70\137\145\x6e\164\151\x74\171\137\151\144", $cV);
            LR:
            $b0 = $AY->execute();
            if ($b0 > 0) {
                goto ay;
            }
            goto Hy;
            ay:
            Hy:
            return TRUE;
        } catch (\Exception $uv) {
            return FALSE;
        }
    }
    public function cleanupExpiredMappings() : int
    {
        try {
            if ($this->database->schema()->tableExists("\x6d\151\156\151\157\x72\x61\156\x67\145\x5f\x73\141\155\154\137\156\141\155\x65\151\144\137\x6d\x61\160")) {
                goto B3;
            }
            return 0;
            B3:
            $Xw = time();
            $Nm = $this->database->delete("\155\151\156\151\157\162\141\156\147\x65\x5f\x73\x61\155\154\x5f\156\x61\x6d\145\x69\x64\137\x6d\x61\160")->condition("\145\170\160\x69\x72\145\163", $Xw, "\x3c")->execute();
            if ($Nm) {
                goto Nj;
            }
            goto oz;
            Nj:
            oz:
            return (int) $Nm;
        } catch (\Exception $uv) {
            return 0;
        }
    }
    public function getStatistics() : array
    {
        try {
            if ($this->database->schema()->tableExists("\x6d\151\156\151\x6f\x72\x61\156\147\145\137\x73\x61\155\154\x5f\156\x61\155\x65\151\x64\x5f\x6d\x61\x70")) {
                goto oT;
            }
            return ["\x65\162\x72\x6f\162" => "\x54\141\142\x6c\x65\x20\x64\x6f\x65\163\x20\x6e\x6f\x74\40\145\170\x69\163\164"];
            oT:
            $Xw = time();
            $UJ = $this->database->select("\155\x69\156\151\157\x72\x61\156\147\145\137\x73\141\x6d\154\137\156\141\155\x65\x69\x64\x5f\155\141\160")->countQuery()->execute()->fetchField();
            $h5 = $this->database->select("\x6d\x69\x6e\x69\157\162\141\x6e\147\145\137\x73\x61\155\x6c\x5f\x6e\x61\155\x65\x69\x64\x5f\155\141\160")->condition("\145\x78\x70\x69\162\145\163", $Xw, "\x3e")->countQuery()->execute()->fetchField();
            $G3 = $this->database->select("\155\x69\156\151\157\162\141\x6e\x67\145\137\x73\141\x6d\154\x5f\x6e\141\155\x65\x69\x64\137\x6d\141\x70")->condition("\x65\170\160\151\x72\145\x73", $Xw, "\74\x3d")->countQuery()->execute()->fetchField();
            $QP = ["\164\x6f\164\141\154\x5f\x6d\141\160\x70\x69\x6e\x67\163" => (int) $UJ, "\x76\x61\x6c\x69\x64\137\x6d\141\160\x70\151\x6e\147\x73" => (int) $h5, "\x65\170\x70\151\162\x65\144\x5f\x6d\141\x70\x70\151\156\x67\x73" => (int) $G3, "\x63\150\x65\143\x6b\x65\144\137\x61\164" => date("\131\x2d\x6d\55\x64\x20\110\x3a\x69\72\163", $Xw)];
            return $QP;
        } catch (\Exception $uv) {
            return ["\x65\x72\162\x6f\162" => $uv->getMessage()];
        }
    }
}
