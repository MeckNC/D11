<?php


declare (strict_types=1);
namespace Drupal\miniorange_oauth_client;

use Drupal\Core\Config\Entity\ConfigEntityInterface;
interface ClientConfigInterface extends ConfigEntityInterface
{
    public function getList();
}
