<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\LbPlus;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Exposes the Plus editor routes only when Layout Builder Plus is installed.
 */
final class RouteSubscriber extends RouteSubscriberBase {

  public function __construct(private readonly ModuleHandlerInterface $moduleHandler) {}

  protected function alterRoutes(RouteCollection $collection): void {
    if (!$this->moduleHandler->moduleExists('lb_plus')) {
      $collection->remove([
        'meck_layouts.lb_plus.move_section',
        'meck_layouts.lb_plus.move_section_to',
        'meck_layouts.lb_plus.duplicate_section',
        'meck_layouts.section_export_one',
        'meck_layouts.section_export',
        'meck_layouts.section_import',
      ]);
    }
  }

}
