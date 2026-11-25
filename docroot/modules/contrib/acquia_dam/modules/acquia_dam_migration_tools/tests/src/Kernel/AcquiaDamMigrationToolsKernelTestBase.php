<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel;

use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\file\FileInterface;
use Drupal\media\Entity\MediaType;
use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Base class for acquia_dam_migration_tools kernel tests.
 *
 * @group acquia_dam_migration_tools
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
abstract class AcquiaDamMigrationToolsKernelTestBase extends EntityKernelTestBase {

  /**
   * {@inheritdoc}
   */
  //phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'file',
    'image',
    'media',
    'media_library',
    'system',
    'user',
    'views',
    'acquia_dam',
    'acquia_dam_migration_tools',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('file');
    $this->installEntitySchema('media');

    $this->installSchema('file', 'file_usage');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('acquia_dam', [
      'acquia_dam_integration_link_tracking',
      'acquia_dam_integration_link_aggregate',
    ]);

    $this->container->get('state')->setMultiple([
      'acquia_dam_token' => $this->randomString(),
      'acquia_dam_refresh_token' => $this->randomString(),
    ]);

    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('domain', 'test.widencollective.com')
      ->set('auth_type', 'authorization_code')
      ->save();

    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('asset_file_directory_path', 'dam/asset_external_id')
      ->save();
  }

  /**
   * Creates a core media type of the given source plugin.
   *
   * @param string $source_plugin_id
   *   The source plugin ID (e.g. 'image', 'file', 'video_file', 'audio_file').
   * @param array $source_config
   *   Optional source configuration overrides.
   *
   * @return \Drupal\media\Entity\MediaType
   *   The created media type.
   */
  protected function createCoreMediaType(string $source_plugin_id, array $source_config = []): MediaType {
    $media_type = MediaType::create([
      'id' => strtolower($this->randomMachineName()),
      'label' => $this->randomString(),
      'source' => $source_plugin_id,
    ]);
    $media_type->save();

    $source = $media_type->getSource();
    $source_field = $source->createSourceField($media_type);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();

    $source_configuration = $source->getConfiguration();
    $source_configuration['source_field'] = $source_field->getName();
    $media_type
      ->set('source_configuration', array_merge($source_configuration, $source_config))
      ->save();

    return $media_type;
  }

  /**
   * Creates a media entity referencing the given file for the given media type.
   *
   * @param string $media_type_id
   *   The media type ID.
   * @param string $source_field_name
   *   The source field name.
   * @param \Drupal\file\FileInterface|null $file
   *   The file entity, or NULL to create one.
   *
   * @return \Drupal\media\Entity\Media
   *   The unsaved media entity.
   */
  protected function createMediaEntity(string $media_type_id, string $source_field_name, ?FileInterface $file = NULL): Media {
    if (!$file) {
      $file = File::create([
        'filename' => 'test.txt',
        'uri' => 'public://test.txt',
        'filemime' => 'text/plain',
        'status' => 1,
      ]);
      $file->save();
    }

    $media = Media::create([
      'bundle' => $media_type_id,
      'name' => $this->randomString(),
      $source_field_name => [
        'target_id' => (int) $file->id(),
      ],
    ]);
    return $media;
  }

  /**
   * Sets the migration preferences config for testing.
   *
   * @param array $stored_values
   *   The stored_values array.
   */
  protected function setMigrationConfig(array $stored_values): void {
    $this->container->get('config.factory')
      ->getEditable('acquia_dam_migration_tools.migration_preferences')
      ->set('stored_values', $stored_values)
      ->save();
  }

}
