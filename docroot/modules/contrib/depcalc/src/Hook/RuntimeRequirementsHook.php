<?php

declare(strict_types=1);

namespace Drupal\depcalc\Hook;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Site\Settings;
use Drupal\depcalc\DepcalcRequirements;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Implements hook_runtime_requirements().
 *
 * The create() factory lets depcalc_requirements() build this class through
 * the class resolver when the container was compiled before this service
 * existed, for example right after a code update.
 */
#[Hook('runtime_requirements')]
final class RuntimeRequirementsHook implements ContainerInjectionInterface {

  /**
   * Constructs a new RuntimeRequirementsHook object.
   */
  public function __construct(
    private readonly Settings $settings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('settings'));
  }

  /**
   * Calculates runtime requirements.
   */
  public function __invoke(): array {
    return (new DepcalcRequirements($this->settings))->getRequirements();
  }

}
