<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\meck_layouts\LbPlus\SectionToolbar;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Registers the toolbar subscriber when Layout Builder Plus is installed.
 */
final class MeckLayoutsServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    if (isset($container->getParameter('container.modules')['lb_plus'])) {
      $container->register('meck_layouts.lb_plus.section_toolbar', SectionToolbar::class)
        ->addArgument(new Reference('meck_layouts.section_storage_loader'))
        ->addArgument(new Reference('meck_layouts.layout_operations'))
        ->addArgument(new Reference('current_user'))
        ->addTag('event_subscriber');
    }
  }

}
