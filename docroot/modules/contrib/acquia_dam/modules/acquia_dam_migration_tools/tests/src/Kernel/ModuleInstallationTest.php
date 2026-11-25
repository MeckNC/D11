<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel;

use Drupal\acquia_dam_migration_tools\Services\MigrationQueueService;
use Drupal\acquia_dam_migration_tools\Services\MigrationMetadataMapper;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the module installs correctly and registration is valid.
 *
 * @group acquia_dam_migration_tools
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class ModuleInstallationTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['acquia_dam_migration_tools']);
  }

  /**
   * Tests that the module can be installed without errors.
   */
  public function testModuleInstallation(): void {
    $module_handler = $this->container->get('module_handler');
    self::assertTrue($module_handler->moduleExists('acquia_dam_migration_tools'));
  }

  /**
   * Tests that the config schema is valid.
   */
  public function testConfigSchemaValid(): void {
    $config_name = 'acquia_dam_migration_tools.migration_preferences';
    $this->container->get('config.factory')
      ->getEditable($config_name)
      ->set('stored_values', [
        'core_media_types' => [
          'image' => [
            'media_type_label' => 'Image',
            'media_source_field' => 'field_media_image',
            'media_source_type' => 'image',
            'target_source_type' => 'acquia_dam_asset:image',
            'sync_method' => 'sync',
            'profile' => 'public',
            'include' => TRUE,
            'metadata_mapping' => [
              'field_keywords' => 'keywords',
            ],
          ],
        ],
        'migrated_media_types' => [
          'image' => [
            'media_type_label' => 'Image',
            'media_source_field' => 'field_media_image',
            'target_source_type' => 'acquia_dam_asset:image',
            'sync_method' => 'sync',
            'profile' => 'public',
          ],
        ],
      ])
      ->save();

    $config = $this->config($config_name);
    self::assertNotEmpty($config->get('stored_values'));
    self::assertArrayHasKey('core_media_types', $config->get('stored_values'));
    self::assertArrayHasKey('metadata_mapping', $config->get('stored_values.core_media_types.image'));
    self::assertEquals(
      ['field_keywords' => 'keywords'],
      $config->get('stored_values.core_media_types.image.metadata_mapping')
    );
  }

  /**
   * Tests that the config schema is defined and typed config resolves.
   */
  public function testConfigSchemaTypedConfig(): void {
    $config_name = 'acquia_dam_migration_tools.migration_preferences';

    $this->container->get('config.factory')
      ->getEditable($config_name)
      ->set('stored_values', [
        'core_media_types' => [
          'image' => [
            'media_type_label' => 'Image',
            'media_source_field' => 'field_media_image',
            'media_source_type' => 'image',
            'target_source_type' => 'acquia_dam_asset:image',
            'sync_method' => 'sync',
            'profile' => 'public',
            'include' => TRUE,
            'metadata_mapping' => [
              'field_keywords' => 'keywords',
            ],
          ],
        ],
      ])
      ->save();

    $config_schema = $this->container->get('config.typed');
    $typed_config = $config_schema->get($config_name);

    self::assertNotNull($typed_config);
    self::assertEquals($config_name, $typed_config->getName());
  }

  /**
   * Tests that services are correctly registered in the container.
   */
  public function testServicesRegistered(): void {
    self::assertTrue($this->container->has('acquia_dam_migration_tools.utility'));
    self::assertTrue($this->container->has('acquia_dam_migration_tools.migration_queue'));
    self::assertTrue($this->container->has('acquia_dam_migration_tools.metadata_mapper'));
    self::assertTrue($this->container->has('logger.channel.acquia_dam_migration_tools'));
  }

  /**
   * Tests that the metadata mapper service can be loaded.
   */
  public function testMetadataMapperService(): void {
    $service = $this->container->get('acquia_dam_migration_tools.metadata_mapper');
    self::assertInstanceOf(
      MigrationMetadataMapper::class,
      $service
    );
  }

  /**
   * Tests that the migration queue service can be loaded.
   */
  public function testMigrationQueueService(): void {
    $service = $this->container->get('acquia_dam_migration_tools.migration_queue');
    self::assertInstanceOf(
      MigrationQueueService::class,
      $service
    );
  }

  /**
   * Tests that the queue worker plugin is registered.
   */
  public function testQueueWorkerPluginExists(): void {
    $manager = $this->container->get('plugin.manager.queue_worker');
    $definition = $manager->getDefinition('acquia_dam_media_migration');
    self::assertNotNull($definition);
    self::assertEquals('acquia_dam_media_migration', $definition['id']);
  }

  /**
   * Tests that the .install file uninstall hook works.
   */
  public function testUninstallCleanup(): void {
    $state = $this->container->get('state');
    $state->setMultiple([
      'acquia_dam.migration_queue_state' => ['status' => 'queued'],
      'acquia_dam.migration_progress' => ['image' => ['processed' => 5]],
      'acquia_dam.migration_process_finished' => time(),
      'acquia_dam.migrated_data' => ['image' => ['count' => 5]],
    ]);

    $this->container->get('config.factory')
      ->getEditable('acquia_dam_migration_tools.migration_preferences')
      ->set('stored_values', ['core_media_types' => []])
      ->save();

    $module_installer = $this->container->get('module_installer');
    $module_installer->uninstall(['acquia_dam_migration_tools']);

    self::assertNull($state->get('acquia_dam.migration_queue_state'));
    self::assertNull($state->get('acquia_dam.migration_progress'));
    self::assertNull($state->get('acquia_dam.migration_process_finished'));
    self::assertNull($state->get('acquia_dam.migrated_data'));

    self::assertNull(
      $this->container->get('config.factory')
        ->get('acquia_dam_migration_tools.migration_preferences')
        ->get('stored_values')
    );
  }

}
