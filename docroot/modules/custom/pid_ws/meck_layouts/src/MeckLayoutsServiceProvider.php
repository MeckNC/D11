<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\meck_layouts\LbPlus\SectionToolbar;
use Drupal\meck_layouts\TempstorePlus\GuardedEntityConverter;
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

  /**
   * {@inheritdoc}
   *
   * 2.0.33: Tempstore Plus's entity converter with a re-entrancy guard
   * (GuardedEntityConverter): Layout Builder actions on pages with a draft
   * no longer loop until they time out.
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('tempstore_plus.param_converter.entity')) {
      $definition = $container->getDefinition('tempstore_plus.param_converter.entity');
      if (ltrim((string) $definition->getClass(), '\\') === 'Drupal\tempstore_plus\ParamConverter\EntityConverter') {
        $definition->setClass(GuardedEntityConverter::class);
      }
    }
  }

}
