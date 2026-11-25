<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\FunctionalJavascript;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\acquia_dam\FunctionalJavascript\AcquiaDamWebDriverTestBase;
use Drupal\Tests\TestFileCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * End-to-end test for file upload to Acquia DAM via migration form.
 *
 * @group acquia_dam_migration_tools
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
class AcquiaDamUploadEndToEndTest extends AcquiaDamWebDriverTestBase {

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
   * The core image media type machine name.
   *
   * @var string
   *   The image media type id.
   */
  private string $imageMediaType = 'image';

  /**
   * The image media entity id.
   *
   * @var string
   *   The media entity id.
   */
  private string $imageMediaId;

  /**
   * The node entity id.
   *
   * @var int
   *   The node id.
   */
  private int $nodeId;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->createCoreMediaTypes();
    $this->createMediaEntities();

    $this->createMediaReferenceField();
    $this->createContentTypeAndFields();
    $this->createNodeWithMediaReference();

    $user = $this->createUser([
      'administer acquia_dam',
      'administer media',
      'administer media types',
      'create page content',
      'edit any page content',
    ]);
    $this->drupalLogin($user);

    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();
  }

  /**
   * Helper method to create core media types.
   */
  private function createCoreMediaTypes(): void {
    $media_type_storage = $this->container->get('entity_type.manager')
      ->getStorage('media_type');

    if (!$media_type_storage->load('image')) {
      $image_type = MediaType::create([
        'id' => 'image',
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
        ->getFormDisplay('media', 'image', 'default');
      $source->prepareFormDisplay($image_type, $form_display);
      $form_display->save();
    }
  }

  /**
   * Helper method to create media entities.
   */
  private function createMediaEntities(): void {
    File::create([
      'uri' => $this->getTestFiles('image')[0]->uri,
    ])->save();
    $mediaImage = Media::create([
      'bundle' => 'image',
      'name' => 'Screaming hairy armadillo',
      'field_media_image' => [
        [
          'target_id' => 1,
          'alt' => 'default alt',
          'title' => 'default title',
        ],
      ],
    ]);
    $mediaImage->save();

    $this->imageMediaId = $mediaImage->id();
  }

  /**
   * Helper method to create content type with fields.
   */
  private function createContentTypeAndFields(): void {
    // 1. Create the 'page' content type bundle
    if (!NodeType::load('page')) {
      NodeType::create([
        'type' => 'page',
        'name' => 'Basic Page',
      ])->save();
    }

    // 2. Create the field storage definition for the media reference
    if (!FieldStorageConfig::load('node.media_field')) {
      FieldStorageConfig::create([
        'field_name' => 'media_field',
        'entity_type' => 'node',
        'type' => 'entity_reference',
        'settings' => [
          'target_type' => 'media',
        ],
      ])->save();
    }

    // 3. Attach the field bundle instance to the 'page' content type
    if (!FieldConfig::load('node.page.media_field')) {
      FieldConfig::create([
        'field_name' => 'media_field',
        'entity_type' => 'node',
        'bundle' => 'page',
        'label' => 'Media Reference',
        'settings' => [
          'handler' => 'default:media',
          'handler_settings' => [
            'target_bundles' => [
              'image' => 'image',
            ],
          ],
        ],
      ])->save();
    }

  }

  /**
   * Helper method to create node with media reference.
   */
  private function createNodeWithMediaReference(): void {
    $node = Node::create([
      'type' => 'page',
      'title' => 'Test page with image',
      'media_field' => [
        'target_id' => $this->imageMediaId,
      ],
    ]);
    $node->save();
    $this->nodeId = (int) $node->id();
  }

  /**
   * Validate migration with public profile and embed mode.
   */
  public function testMigrationWithEmbedAndPublicProfile(): void {
    // Verify pre-migration state.
    $pre_media = Media::load($this->imageMediaId);
    $this->assertNotNull($pre_media);

    $pre_media_type = MediaType::load($this->imageMediaType);
    $this->assertEquals('image', $pre_media_type->getSource()->getPluginId(), 'Media type source should be image before migration');

    $pre_node = Node::load($this->nodeId);
    $this->assertNotNull($pre_node);
    $this->assertEquals($this->imageMediaId, (int) $pre_node->get('media_field')->target_id, 'Node should reference the image media before migration');

    // Execute the migration via the form UI.
    $assert_session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $this->drupalGet('/admin/config/acquia-dam/drupal-to-dam-migration');
    // 1. Calculate the actual width and height of the page context
    $width = $this->getSession()->evaluateScript('return document.documentElement.scrollWidth;');
    $height = $this->getSession()->evaluateScript('return document.documentElement.scrollHeight;');

    // 2. Resize the browser window to match the document height
    $this->getSession()->resizeWindow((int) $width, (int) $height);
    $assert_session->pageTextContains('Include in Migration');
    $assert_session->pageTextContains('Media type label and name');
    $assert_session->pageTextContains('Number of media items');
    $assert_session->pageTextContains('Profile');
    $assert_session->pageTextContains('Target media type');

    $assert_session->fieldExists("core_media_types[image][include]");
    $page->checkField("core_media_types[image][include]");
    $page->selectFieldOption("core_media_types[image][profile]", 'Public Assets');
    $page->selectFieldOption("core_media_types[image][target_media_type]", 'acquia_dam_image_asset');
    $page->pressButton('Save & Next');

    // The metadata mapping step: no mapping is required for the migration, so
    // proceed straight through to the summary step.
    $assert_session->waitForText('Acquia DAM metadata field');
    $page->pressButton('Save & Next');

    $assert_session->waitForText('As part of this migration process');
    $assert_session->pageTextContains('Include in Migration');
    $assert_session->pageTextContains('Media type label and name');
    $assert_session->pageTextContains('Number of Media Items');
    $assert_session->pageTextContains('Profile');
    $assert_session->pageTextContains('Target media type');
    $page->pressButton('Migrate');

    $assert_session->waitForText('Migration from Drupal core to Acquia DAM completed');
    $assert_session->pageTextContains('Media type');
    $assert_session->pageTextContains('Profile');
    $assert_session->pageTextContains('Target media type');
    $assert_session->pageTextContains('Successful uploads');
    $assert_session->pageTextContains('Failed uploads');

    // Post-migration validation.
    $post_media_type = MediaType::load($this->imageMediaType);
    $this->assertNotNull($post_media_type, 'Core media type should still exist');
    $this->assertEquals('image', $post_media_type->getSource()->getPluginId(), 'Core media type source should remain unchanged');

    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();

    $post_media = Media::load($this->imageMediaId);
    $this->assertNotNull($post_media, 'Media entity should still exist after migration');
    $this->assertEquals('acquia_dam_image_asset', $post_media->bundle(), 'Media entity bundle should be updated to Acquia DAM image bundle');
    $this->assertTrue($post_media->hasField('acquia_dam_asset_id'), 'Media should have acquia_dam_asset_id after migration');
    $asset_value = $post_media->get('acquia_dam_asset_id')->getValue();
    $this->assertNotEmpty($asset_value, 'acquia_dam_asset_id should be populated');
    $this->assertEquals('f2a9c03d-3664-477c-8013-e84504ed5adc', $asset_value[0]['asset_id'], 'Asset ID should match the uploaded fixture');

    $post_node = Node::load($this->nodeId);
    $this->assertNotNull($post_node, 'Node should still exist after migration');
    $this->assertEquals($this->imageMediaId, (int) $post_node->get('media_field')->target_id, 'Node should still reference the same media entity after migration');
  }

}
