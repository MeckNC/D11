<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Controller;

use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilder;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\State\StateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A controller for migration forms.
 */
class MigrationController extends ControllerBase {

  /**
   * The form builder.
   *
   * @var \Drupal\Core\Form\FormBuilder
   */
  protected $formBuilder;

  /**
   * The state interface.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  private $routeMatch;

  /**
   * The migration utility service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   */
  protected $migrationUtilityService;

  /**
   * The MigrationController constructor.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Form\FormBuilder $formBuilder
   *   The form builder.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   * @param \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService $migration_utility_service
   *   The migration utility service.
   */
  public function __construct(StateInterface $state, FormBuilder $formBuilder, RouteMatchInterface $route_match, AcquiaDamMigrationUtilityService $migration_utility_service) {
    $this->state = $state;
    $this->formBuilder = $formBuilder;
    $this->routeMatch = $route_match;
    $this->migrationUtilityService = $migration_utility_service;
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The Drupal service container.
   *
   * @return static
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('state'),
      $container->get('form_builder'),
      $container->get('current_route_match'),
      $container->get('acquia_dam_migration_tools.utility')
    );
  }

  /**
   * Callback for opening the migration form.
   */
  public function openMigrationForm() {
    // If migration has completed show the migration details.
    if ($this->state->get($this->migrationUtilityService->getStateProcessFinishedKey(), FALSE)) {
      // Get the migration complete form using the form builder.
      $migration_complete_form = $this->formBuilder->getForm('Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationComplete');
      return $migration_complete_form;
    }

    // Get the migration config form using the form builder.
    $migration_config_form = $this->formBuilder->getForm('Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigration');
    return $migration_config_form;
  }

  /**
   * Callback for migration form title.
   *
   * @return string
   *   The title of the migration form.
   */
  public function title() {
    // If migration has completed show the migration details.
    if ($this->state->get($this->migrationUtilityService->getStateProcessFinishedKey(), FALSE)) {
      // Get the migration complete form using the form builder.
      return $this->t('Migration from Drupal core to Acquia DAM completed');
    }

    // Get the migration config form using the form builder.
    return $this->t('Migration from Drupal core to Acquia DAM');
  }

  /**
   * Callback for the migration complete page.
   */
  public function completePage() {
    $migration_complete_form = $this->formBuilder->getForm('Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationComplete');
    return $migration_complete_form;
  }

}
