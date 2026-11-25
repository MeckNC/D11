<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Controller;

use Drupal\acquia_dam_migration_tools\Controller\MigrationController;
use Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigration;
use Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationComplete;
use Drupal\Core\Form\FormBuilder;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MigrationController routing decision.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Controller\MigrationController
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MigrationControllerTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * Builds the controller with a mocked form builder.
   *
   * @param \Drupal\Core\Form\FormBuilder $form_builder
   *   The form builder (mock).
   *
   * @return \Drupal\acquia_dam_migration_tools\Controller\MigrationController
   *   The controller under test.
   */
  private function createController(FormBuilder $form_builder): MigrationController {
    return new MigrationController(
      $this->container->get('state'),
      $form_builder,
      $this->container->get('current_route_match'),
      $this->container->get('acquia_dam_migration_tools.utility'),
    );
  }

  /**
   * @covers ::openMigrationForm
   */
  public function testOpenMigrationFormRoutesToWizardWhenNotFinished(): void {
    $this->container->get('state')->set('acquia_dam.migration_process_finished', FALSE);

    $form_builder = $this->createMock(FormBuilder::class);
    $form_builder->expects($this->once())
      ->method('getForm')
      ->with(AcquiaDamMigration::class)
      ->willReturn(['#form_id' => 'acquia_dam_migration']);

    $result = $this->createController($form_builder)->openMigrationForm();
    self::assertSame('acquia_dam_migration', $result['#form_id']);
  }

  /**
   * @covers ::openMigrationForm
   */
  public function testOpenMigrationFormRoutesToCompleteWhenFinished(): void {
    $this->container->get('state')->set('acquia_dam.migration_process_finished', time());

    $form_builder = $this->createMock(FormBuilder::class);
    $form_builder->expects($this->once())
      ->method('getForm')
      ->with(AcquiaDamMigrationComplete::class)
      ->willReturn(['#form_id' => 'acquia_dam_migration_complete']);

    $result = $this->createController($form_builder)->openMigrationForm();
    self::assertSame('acquia_dam_migration_complete', $result['#form_id']);
  }

  /**
   * @covers ::title
   */
  public function testTitleReflectsMigrationState(): void {
    $form_builder = $this->createMock(FormBuilder::class);

    $this->container->get('state')->set('acquia_dam.migration_process_finished', FALSE);
    self::assertSame('Migration from Drupal core to Acquia DAM', (string) $this->createController($form_builder)->title());

    $this->container->get('state')->set('acquia_dam.migration_process_finished', time());
    self::assertSame('Migration from Drupal core to Acquia DAM completed', (string) $this->createController($form_builder)->title());
  }

  /**
   * @covers ::completePage
   */
  public function testCompletePageReturnsCompleteForm(): void {
    $form_builder = $this->createMock(FormBuilder::class);
    $form_builder->expects($this->once())
      ->method('getForm')
      ->with(AcquiaDamMigrationComplete::class)
      ->willReturn(['#form_id' => 'acquia_dam_migration_complete']);

    $result = $this->createController($form_builder)->completePage();
    self::assertSame('acquia_dam_migration_complete', $result['#form_id']);
  }

}
