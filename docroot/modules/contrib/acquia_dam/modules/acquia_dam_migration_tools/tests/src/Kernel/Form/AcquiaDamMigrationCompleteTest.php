<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Form;

use Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationComplete;
use Drupal\Core\Form\FormState;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the AcquiaDamMigrationComplete form.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Form\AcquiaDamMigrationComplete
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamMigrationCompleteTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Install date format entities so the date formatter can render timestamps.
    $this->installConfig(['system']);

    $this->container->get('state')->setMultiple([
      'acquia_dam.migration_process_finished' => time(),
      'acquia_dam.migration_queue_state' => ['status' => 'completed'],
      'acquia_dam.migration_progress' => ['image' => ['successful' => 3]],
      'acquia_dam.migrated_data' => [],
    ]);

    $this->container->get('config.factory')
      ->getEditable($this->container->get('acquia_dam_migration_tools.utility')->getModuleSettingsName())
      ->set('stored_values.current_page', 2)
      ->save();
  }

  /**
   * @covers ::buildForm
   */
  public function testBuildFormRendersRestartAction(): void {
    $form = $this->container->get('form_builder')->getForm(AcquiaDamMigrationComplete::class);

    self::assertArrayHasKey('actions', $form);
    self::assertArrayHasKey('confirm_restart', $form['actions']);
    self::assertSame('checkbox', $form['actions']['confirm_restart']['#type']);
    self::assertTrue($form['actions']['confirm_restart']['#required']);

    self::assertArrayHasKey('restart', $form['actions']);
    self::assertSame('Start Migration Again', (string) $form['actions']['restart']['#value']);
    self::assertTrue(in_array('::restartMigration', $form['actions']['restart']['#submit'] ?? [], TRUE));
  }

  /**
   * @covers ::restartMigration
   */
  public function testRestartMigrationClearsStateAndResetsWizard(): void {
    $queue = $this->container->get('acquia_dam_migration_tools.migration_queue')->getQueue();
    $queue->createItem(['media_id' => 999]);

    $form = [];
    $form_state = new FormState();
    $form_object = AcquiaDamMigrationComplete::create($this->container);
    $form_object->restartMigration($form, $form_state);

    $state = $this->container->get('state');
    self::assertNull($state->get('acquia_dam.migration_process_finished'));
    self::assertNull($state->get('acquia_dam.migration_queue_state'));
    self::assertNull($state->get('acquia_dam.migration_progress'));
    self::assertNull($state->get('acquia_dam.migrated_data'));
    self::assertEquals(0, $queue->numberOfItems());

    $config = $this->container->get('config.factory')->get($this->container->get('acquia_dam_migration_tools.utility')->getModuleSettingsName());
    self::assertEmpty($config->get('stored_values.current_page'));

    $redirect = $form_state->getRedirect();
    self::assertNotNull($redirect);
    self::assertSame('acquia_dam_migration_tools.configuration', $redirect->getRouteName());
  }

  /**
   * @covers ::restartMigration
   */
  public function testRestartRequiresConfirmationCheckbox(): void {
    $form_state = new FormState();
    $form_state->setValue('confirm_restart', NULL);
    $form_state->setProgrammed();
    $form_state->setProgrammedBypassAccessCheck();
    $form_state->setProcessInput();

    $this->container->get('form_builder')
      ->submitForm(AcquiaDamMigrationComplete::class, $form_state);

    self::assertNotEmpty($form_state->getErrors());
    self::assertNotNull($this->container->get('state')->get('acquia_dam.migration_process_finished'));
  }

}
