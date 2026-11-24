<?php

namespace Drupal\acquia_contenthub;

use Drupal\acquia_contenthub\Libs\ServiceQueue\QueueItemActionCompilerPass;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;

/**
 * Service provider for acquia_contenthub module.
 */
class AcquiaContenthubServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    $container->addCompilerPass(new QueueItemActionCompilerPass());
  }

}
