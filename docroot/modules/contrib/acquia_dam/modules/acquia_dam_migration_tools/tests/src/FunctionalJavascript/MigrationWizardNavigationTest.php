<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\FunctionalJavascript;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\Tests\acquia_dam\FunctionalJavascript\AcquiaDamWebDriverTestBase;
use Drupal\Tests\TestFileCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Validate metadata mapping during migration.
 *
 * Verifies the migration wizard preserves metadata mappings when navigating
 * back from the summary step to the metadata mapping step.
 *
 * @group acquia_dam_migration_tools
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
class MigrationWizardNavigationTest extends AcquiaDamWebDriverTestBase {

  use TestFileCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'node',
    'file',
    'image',
    'media',
    'field_ui',
    'acquia_dam',
    'acquia_dam_test',
    'acquia_dam_migration_tools',
  ];

  /**
   * The core media type ID under test.
   *
   * @var string
   */
  protected string $mediaTypeId = 'image';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->createCoreMediaType();
    $this->createMediaEntity();

    $user = $this->createUser([
      'administer acquia_dam',
      'administer media',
      'administer media types',
    ]);
    $this->drupalLogin($user);

    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('allowed_metadata', [
        'keywords' => 'Keywords',
        'description' => 'Description',
      ])
      ->save();
  }

  /**
   * Creates the core image media type with a keywords field.
   */
  private function createCoreMediaType(): void {
    $image_type = MediaType::create([
      'id' => $this->mediaTypeId,
      'label' => 'Image',
      'source' => 'image',
    ]);
    $source = $image_type->getSource();
    $source_field = $source->createSourceField($image_type);
    $source_configuration = $source->getConfiguration();
    $source_configuration['source_field'] = $source_field->getName();
    $source->setConfiguration($source_configuration);
    $image_type->save();

    $storage = $source_field->getFieldStorageDefinition();
    $storage->save();
    $source_field->save();

    $form_display = $this->container->get('entity_display.repository')
      ->getFormDisplay('media', $this->mediaTypeId, 'default');
    $source->prepareFormDisplay($image_type, $form_display);
    $form_display->save();

    $field_storage = FieldStorageConfig::create([
      'entity_type' => 'media',
      'field_name' => 'field_keywords',
      'type' => 'string',
    ]);
    $field_storage->save();
    FieldConfig::create([
      'entity_type' => 'media',
      'bundle' => $this->mediaTypeId,
      'field_name' => 'field_keywords',
      'label' => 'Keywords',
    ])->save();
  }

  /**
   * Creates a media entity so the media type has a non-zero item count.
   */
  private function createMediaEntity(): void {
    File::create([
      'uri' => $this->getTestFiles('image')[0]->uri,
    ])->save();
    Media::create([
      'bundle' => $this->mediaTypeId,
      'name' => 'Sample image',
      'field_media_image' => [
        ['target_id' => 1, 'alt' => 'default alt'],
      ],
    ])->save();
  }

  /**
   * Walks the wizard to the metadata step.
   */
  private function goToMetadataStep(): void {
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->drupalGet('/admin/config/acquia-dam/drupal-to-dam-migration');
    $assert_session->pageTextContains('Include in Migration');
    $page->checkField("core_media_types[{$this->mediaTypeId}][include]");
    $page->selectFieldOption("core_media_types[{$this->mediaTypeId}][profile]", 'Public Assets');
    $page->selectFieldOption("core_media_types[{$this->mediaTypeId}][target_media_type]", 'acquia_dam_image_asset');
    $page->pressButton('Save & Next');

    $assert_session->waitForText('Acquia DAM metadata field');
  }

  /**
   * Validate metadata mapping post migration.
   *
   * Tests that mapping defaults repopulate when navigating back to the
   * metadata mapping step from the summary step.
   */
  public function testMetadataMappingRepopulatesWhenNavigatingBack(): void {
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->goToMetadataStep();

    // Map both a content field and the synthetic alt text entry.
    $page->selectFieldOption("metadata_mapping[{$this->mediaTypeId}][field_keywords][dam_field]", 'keywords');
    $page->selectFieldOption("metadata_mapping[{$this->mediaTypeId}][alt_text][dam_field]", 'description');
    $page->pressButton('Save & Next');

    $assert_session->waitForText('As part of this migration process');

    // The mapping must be stored under the media type entry only, with no
    // unrelated submitted keys leaking to the top level.
    $stored_values = $this->container->get('config.factory')
      ->get('acquia_dam_migration_tools.migration_preferences')
      ->get('stored_values');
    $expected_mapping = [
      'field_keywords' => 'keywords',
      'alt_text' => 'description',
    ];
    $actual_mapping = $stored_values['core_media_types'][$this->mediaTypeId]['metadata_mapping'];
    ksort($expected_mapping);
    ksort($actual_mapping);
    self::assertSame($expected_mapping, $actual_mapping);
    self::assertArrayNotHasKey('metadata_mapping', $stored_values);
    self::assertArrayNotHasKey($this->mediaTypeId, $stored_values);
    self::assertArrayNotHasKey('document', $stored_values);
    self::assertArrayNotHasKey('media_bundle_update_info', $stored_values);

    // Go back to the metadata mapping step.
    $page->pressButton('Previous');
    $assert_session->waitForText('Acquia DAM metadata field');

    // The stored mappings must be re-selected in the grid.
    $this->assertTrue($page->hasSelect("metadata_mapping[{$this->mediaTypeId}][field_keywords][dam_field]"));
    $assert_session->fieldValueEquals("metadata_mapping[{$this->mediaTypeId}][field_keywords][dam_field]", 'keywords');
    $assert_session->fieldValueEquals("metadata_mapping[{$this->mediaTypeId}][alt_text][dam_field]", 'description');
  }

}
