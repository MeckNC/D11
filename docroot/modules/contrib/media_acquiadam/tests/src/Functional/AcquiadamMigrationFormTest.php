<?php

declare(strict_types=1);

namespace Drupal\Tests\media_acquiadam\Functional;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\media\Entity\Media;
use Drupal\Tests\acquia_dam\FunctionalJavascript\AcquiaDamWebDriverTestBase;

/**
 * Test Migration from Media acquiadam Acquia DAM.
 *
 * @group media_acquiadam
 */
class AcquiadamMigrationFormTest extends AcquiaDamWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'media_acquiadam',
    'media_acquiadam_example',
    'entity_browser',
    'linkit',
    'field_ui',
    'entity_embed',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Create user and login.
    $user = $this->createUser([
      'administer embed buttons',
      'administer entity browsers',
      'administer linkit profiles',
      'administer media',
      'administer media fields',
      'administer media types',
      'administer site configuration',
    ]);
    $this->drupalLogin($user);

    // Acquia DAM authorization.
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    // Create media with asset ID.
    $this->createMedia('acquia_dam_audio', 'fcc13282-d569-44bc-a992-2ff2b405ce59');
    $this->createMedia('acquia_dam_image', 'f2a9c03d-3664-477c-8013-e84504ed5adc');
    $this->createMedia('acquia_dam_video', 'efb03f75-3c42-497b-baa9-5ec79d1f56af');

    // Create Linkit profile for migration testing.
    $this->createLinkitProfile();

    // Create text format with Linkit filter for migration testing.
    $this->createTextFormatWithLinkit();

    // Create text format with Linkit filter for migration testing.
    $this->createEntityBrowser();

    // Create Entity Embed button for migration testing.
    $this->createEntityEmbedButton();

    // Create content types with media fields using different widgets.
    $this->createContentTypeWithMediaField('article_eb', 'Article with Entity Browser', 'entity_browser_entity_reference');
    $this->createContentTypeWithMediaField('article_ac', 'Article with Autocomplete', 'entity_reference_autocomplete');
    $this->createContentTypeWithMediaField('article_os', 'Article with option select', 'options_select');
    $this->createContentTypeWithMediaField('article_ob', 'Article with option buttons', 'options_buttons');
    $this->createContentTypeWithMediaField('article_act', 'Article with Autocomplete Tags', 'entity_reference_autocomplete_tags');
  }

  /**
   * Create media with asset ID.
   *
   * @param string $media_type_id
   *   Media type ID.
   * @param string $asset_id
   *   Asset ID.
   */
  private function createMedia(string $media_type_id, string $asset_id): void {
    Media::create([
      'bundle' => $media_type_id,
      'field_acquiadam_asset_id' => [
        'value' => $asset_id,
      ],
    ])->save();
  }

  /**
   * Tests the build of the migration form in normal conditions.
   */
  public function testMigration(): void {
    // Set image media type to use private file system to test media type
    // file system config migration.
    $this->drupalGet('/admin/structure/media/manage/acquia_dam_image/fields/media.acquia_dam_image.field_acquiadam_asset_image');
    $page = $this->getSession()->getPage();
    $assert_session = $this->assertSession();

    // Select private file system for image media type.
    $assert_session->waitForElementVisible('css', 'input[name="field_storage[subform][settings][uri_scheme]"][value="private"]');
    $page->find('css', 'input[name="field_storage[subform][settings][uri_scheme]"][value="private"]')->click();
    $assert_session->assertWaitOnAjaxRequest();
    $page->pressButton('Save settings');
    $assert_session->waitForText('Saved Image configuration.');

    // Go to migration page.
    $this->drupalGet('/admin/config/acquia-dam/migration');
    $page = $this->getSession()->getPage();

    // Assert that the form exists on first page with the expected text.
    $assert_session->pageTextContains('Migration from legacy to modern Acquia DAM');
    $assert_session->pageTextContains('This dashboard helps migrate legacy media types to Acquia DAM by providing a mapping between Media: Acquia DAM media types and their corresponding media source in Acquia DAM. This dashboard allows you to track the progress of the migration and its completion.');

    // Assert that on migration page, table and its header exist.
    $assert_session->elementExists('css', 'table#media_acquiadam_migration_table');
    $header_text = [
      'Media type label and name', 'Number of media items', '', 'Method to handle media files', 'Target source type',
    ];
    foreach ($header_text as $key => $text) {
      $assert_session->elementTextEquals('xpath', '//table[contains(@id,"media_acquiadam_migration_table")]//thead//tr//th[' . ($key + 1) . ']', $text);
    }
    // Select method as 'embed' to handle media files and press Save & Next.
    $page->selectFieldOption('legacy_dam_media_types[1][sync_method]', 'embed');
    $page->selectFieldOption('legacy_dam_media_types[1][target_source_type]', 'acquia_dam_asset:audio');
    $page->fillField('legacy_dam_media_types[3][media_type_label]', 'Acquia DAM: Image');
    $page->selectFieldOption('legacy_dam_media_types[3][sync_method]', 'sync');
    $page->selectFieldOption('legacy_dam_media_types[3][target_source_type]', 'acquia_dam_asset:image');
    $page->selectFieldOption('legacy_dam_media_types[4][target_source_type]', 'acquia_dam_asset:video');
    $assert_session->buttonNotExists('Previous');
    $page->pressButton('Save & Next');

    // Assert that the form exists second page with the expected text.
    $assert_session->waitForText('Based on the mapping provided on the previous page, we recommend deleting the mapped media from Acquia DAM module. However, this can be adjusted as needed, and there\'s also the option to update the media label from this page.');

    // Assert that on second page table and its header exist.
    $assert_session->elementExists('css', 'table#modern_dam_deletion_table');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"modern_dam_deletion_table")]//thead//tr//th[1]', 'Media type label and name');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"modern_dam_deletion_table")]//thead//tr//th[2]', 'Delete');
    // Assert that media type is checked for deletion,
    // whose mapping is done on the previous page.
    $assert_session->checkboxChecked('modern_dam_media_types[0][delete]');
    $assert_session->checkboxChecked('modern_dam_media_types[1][delete]');
    $assert_session->checkboxChecked('modern_dam_media_types[2][delete]');

    $assert_session->buttonExists('Previous');
    $page->pressButton('Save & Next');

    // Assert that the form exists third page with the expected text.
    $assert_session->waitForText('As part of this migration process, we are updating the existing media type (provided by the legacy module media_acquiadam) by replacing its source with the new one from the acquia_dam module. Also, legacy media types without media items will be automatically deleted after migration. We also recommend deleting the newly created media types from the acquia_dam module that are mapped to replace legacy media, unless they have been explicitly excluded.');

    // Asset that key point section appears.
    $assert_session->pageTextContains('Key points to consider:');
    $assert_session->pageTextContains('Media type label and name: Legacy media types label which are mapped for migration.');
    $assert_session->pageTextContains('Method to handle media files: Mechanism to handle media files while rendering media items (sync or embed).');
    $assert_session->pageTextContains('Target source type: New source type for the media type being migrated.');
    $assert_session->pageTextContains('Number of Media Items: Total number of media items in the media type being migrated.');

    // Assert that expected media deletion section appears with correct value.
    $assert_session->pageTextContains('Media types marked for deletion:');
    $assert_session->elementExists('css', '[data-drupal-selector="edit-media-types"]');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-types"] li:nth-child(1)', 'Acquia DAM: Audio');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-types"] li:nth-child(2)', 'Acquia DAM: Image');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-types"] li:nth-child(3)', 'Acquia DAM: Video');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-types"] li:nth-child(4)', 'Acquia DAM Asset');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-types"] li:nth-child(5)', 'Acquia DAM Document');

    // Assert that expected media label update
    // section appears with correct value.
    $assert_session->pageTextContains('Media types label marked for update:');
    $assert_session->elementTextEquals('css', '[data-drupal-selector="edit-media-label"] li', 'Acquia DAM Image → Acquia DAM: Image');

    // Assert that migration table and its header exists.
    $assert_session->elementExists('css', 'table#edit-media-bundle-update-info');
    $header_text = [
      'Media type label and name', 'Method to handle media files', 'Target source type', 'Number of Media Items',
    ];
    foreach ($header_text as $key => $text) {
      $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//thead//tr//th[' . ($key + 1) . ']', $text);
    }
    // Assert expected values in migration table for audio media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[1]//td[1]', 'Acquia DAM Audio');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[1]//td[2]', 'Embed');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[1]//td[3]', 'Acquia DAM: Audio');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[1]//td[4]', '1');
    // Assert expected values in migration table for image media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[2]//td[1]', 'Acquia DAM: Image');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[2]//td[2]', 'Sync');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[2]//td[3]', 'Acquia DAM: Image');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[2]//td[4]', '1');
    // Assert expected values in migration table for video media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[3]//td[1]', 'Acquia DAM Video');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[3]//td[2]', 'Sync');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[3]//td[3]', 'Acquia DAM: Video');
    $assert_session->elementTextEquals('xpath', '//table[contains(@id,"edit-media-bundle-update-info")]//tbody//tr[3]//td[4]', '1');

    // Assert Previous button exits.
    $assert_session->buttonExists('Previous');

    // Press save button to save the changes.
    $page->pressButton('Save');
    $assert_session->waitForText(' Migration preferences have been saved.');

    // Press migrate button to start migration.
    $page->pressButton('Migrate');

    // Assert that the migration is in progress.
    $assert_session->waitForText('Acquia DAM migration is in progress…');

    // Assert that the migration is completed and get the text.
    $assert_session->statusMessageContains('The migration process was run earlier 0 seconds ago', 'warning');
    // Assert that the warning message is displayed and get its text.
    $assert_session->pageTextContains('Migration from legacy to modern Acquia DAM completed');
    $assert_session->pageTextContains('This table shows the summary of media items migrated for each media type.');

    // Assert that after migration table and its header exists.
    $assert_session->elementExists('css', 'table.responsive-enabled');
    $header_text = [
      'Media type', 'Method for handling media', 'Target source type', 'Number of assets migrated',
    ];
    foreach ($header_text as $key => $text) {
      $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//thead//tr//th[' . ($key + 1) . ']', $text);
    }
    // Assert expected values appears in migration table for audio media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[1]//td[1]', 'Acquia DAM Audio');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[1]//td[2]', 'Embed');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[1]//td[3]', 'Acquia DAM: Audio');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[1]//td[4]', '1');
    // Assert expected values appears in migration table for image media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[2]//td[1]', 'Acquia DAM: Image');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[2]//td[2]', 'Sync');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[2]//td[3]', 'Acquia DAM: Image');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[2]//td[4]', '1');
    // Assert expected values appears in migration table for video media type.
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[3]//td[1]', 'Acquia DAM Video');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[3]//td[2]', 'Sync');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[3]//td[3]', 'Acquia DAM: Video');
    $assert_session->elementTextEquals('xpath', '//table[contains(@class,"responsive-enabled")]//tbody//tr[3]//td[4]', '1');

    // Test Linkit profile migration.
    $this->assertLinkitProfileMigrated();

    // Test CKEditor Linkit filter format migration.
    $this->assertLinkitFilterMigrated();

    // Test media field widget migration to media_library.
    $this->assertMediaFieldWidgetsMigrated();

    // Test Entity Embed button migration.
    $this->assertEntityEmbedButtonMigrated();

    // Test media type file system config migration.
    $this->assertMediaTypeFileSystemMigration('acquia_dam_audio', FALSE);
    $this->assertMediaTypeFileSystemMigration('acquia_dam_image', TRUE, 'private', 'png gif jpg jpeg tiff');
    $this->assertMediaTypeFileSystemMigration('acquia_dam_video', TRUE, 'public', 'mov mp4');
  }

  /**
   * Creates a Linkit profile for testing migration.
   */
  private function createLinkitProfile(): void {
    $assert_session = $this->assertSession();
    // Create a Linkit profile with media matcher.
    $this->drupalGet('/admin/config/content/linkit/add');
    $page = $this->getSession()->getPage();
    $page->fillField('label', 'Test DAM Profile');
    $page->fillField('description', 'Test profile for DAM migration.');
    $page->pressButton('Save and manage matchers');
    $assert_session->statusMessageContains('Created new profile Test DAM Profile.');

    // Configure media matcher with legacy DAM bundles via admin interface.
    $page->clickLink('Add matcher');
    $assert_session->waitForText('Add matcher');
    // Select radio button for Media entity type.
    $page->selectFieldOption('plugin', 'entity:media');
    $page->pressButton('Save and continue');

    // Configure the matcher bundle settings.
    $assert_session->waitForText('Edit Media matcher');
    $page->checkField('bundles[acquia_dam_asset]');
    $page->checkField('bundles[acquia_dam_audio]');
    $page->checkField('bundles[acquia_dam_document]');
    $page->checkField('bundles[acquia_dam_image]');
    $page->checkField('bundles[acquia_dam_video]');
    // Set substitution type to 'dam_asset'.
    $page->selectFieldOption('substitution_type', 'dam_asset');
    // Save the matcher configuration.
    $page->pressButton('Save');
  }

  /**
   * Creates a text format with Linkit filter for testing.
   */
  private function createTextFormatWithLinkit(): void {
    // Create a filter format with Linkit filter enabled.
    $filter_format = \Drupal::entityTypeManager()
      ->getStorage('filter_format')
      ->create([
        'format' => 'test_linkit_format',
        'name' => 'Test Linkit Format',
        'filters' => [
          'linkit' => [
            'status' => 1,
            'weight' => 0,
            'settings' => [
              'title' => 1,
              'media_substitution' => 'dam_asset',
            ],
          ],
        ],
      ]);
    $filter_format->save();
  }

  /**
   * Asserts that Linkit profile was correctly migrated.
   */
  private function assertLinkitProfileMigrated(): void {
    $entity_type_manager = \Drupal::entityTypeManager();
    // Load the Linkit profile.
    $linkit_profile = $entity_type_manager
      ->getStorage('linkit_profile')
      ->load('test_dam_profile');

    $this->assertNotEmpty($linkit_profile, 'Linkit profile should exist after migration');
    // Get the media matcher.
    $matcher = $linkit_profile->getMatcherByEntityType('media');
    $this->assertNotEmpty($matcher, 'Media matcher should exist in Linkit profile');
    $matcher_config = $matcher->getConfiguration();
    // Assert deleted bundles are removed from matcher configuration.
    $this->assertNotContains('acquia_dam_asset', $matcher_config['settings']['bundles'],
      'Legacy acquia_dam_asset bundle should be removed from Linkit profile');
    $this->assertNotContains('acquia_dam_document', $matcher_config['settings']['bundles'],
      'Legacy acquia_dam_document bundle should be removed from Linkit profile');

    // Assert substitution_type updated from 'dam_asset' to 'acquia_dam_asset'.
    $this->assertEquals('acquia_dam_asset', $matcher_config['settings']['substitution_type'],
      'Substitution type should be updated from dam_asset to acquia_dam_asset');

    // Assert migrated bundles are still present.
    $this->assertContains('acquia_dam_image', array_values($matcher_config['settings']['bundles']),
      'Migrated acquia_dam_image bundle should remain in Linkit profile');
    $this->assertContains('acquia_dam_video', array_values($matcher_config['settings']['bundles']),
      'Migrated acquia_dam_video bundle should remain in Linkit profile');
  }

  /**
   * Asserts that Linkit filter format was correctly migrated.
   */
  private function assertLinkitFilterMigrated(): void {
    // Load the filter format configuration.
    $filter_format_config = \Drupal::config('filter.format.test_linkit_format');
    $filters = $filter_format_config->get('filters');
    $this->assertNotEmpty($filters['linkit'], 'Linkit filter should exist in filter format');

    // Assert media substitution updated from 'dam_asset' to 'acquia_dam_asset'.
    $this->assertEquals('acquia_dam_asset', $filters['linkit']['settings']['media_substitution'],
      'Media substitution should be updated from dam_asset to acquia_dam_asset in filter format');
  }

  /**
   * Creates a Entity Embed button for testing migration.
   */
  private function createEntityEmbedButton(): void {
    $assert_session = $this->assertSession();
    // Create a Entity Embed button.
    $this->drupalGet('/admin/config/content/embed/button/add');
    $page = $this->getSession()->getPage();
    $assert_session->waitForText('Embed type');
    $page->fillField('label', 'Media Embed button');
    $page->selectFieldOption('type_id', 'entity');
    $assert_session->waitForText('Entity type');
    $page->selectFieldOption('type_settings[entity_type]', 'media');
    $assert_session->waitForText('Media type');
    $page->checkField('type_settings[bundles][acquia_dam_asset]');
    $page->checkField('type_settings[bundles][acquia_dam_audio]');
    $page->checkField('type_settings[bundles][acquia_dam_document]');
    $page->checkField('type_settings[bundles][acquia_dam_image]');
    $page->checkField('type_settings[bundles][acquia_dam_video]');
    $page->pressButton('Save');
    $assert_session->statusMessageContains('The embed button Media Embed button has been added.');

    // Assert that dependencies include the media types.
    $this->assertEntityEmbedButtonDependencies([
      'media.type.acquia_dam_asset',
      'media.type.acquia_dam_audio',
      'media.type.acquia_dam_document',
      'media.type.acquia_dam_image',
      'media.type.acquia_dam_video',
    ]);
  }

  /**
   * Asserts that Entity Embed button was correctly migrated.
   */
  private function assertEntityEmbedButtonMigrated(): void {
    $this->assertEntityEmbedButtonDependencies([
      'media.type.acquia_dam_audio',
      'media.type.acquia_dam_image',
      'media.type.acquia_dam_video',
    ]);
  }

  /**
   * Asserts Entity Embed button dependencies.
   *
   * @param array $expected_dependencies
   *   Expected media type dependencies.
   */
  private function assertEntityEmbedButtonDependencies(array $expected_dependencies): void {
    $entity_type_manager = \Drupal::entityTypeManager();
    $entity_embed_button = $entity_type_manager
      ->getStorage('embed_button')
      ->load('media_embed_button');
    $this->assertNotEmpty($entity_embed_button, 'Entity Embed button should exist');
    $dependencies = $entity_embed_button->get('dependencies')['config'] ?? [];
    $this->assertNotEmpty($dependencies, 'Entity Embed button should have configuration dependencies');
    $this->assertEquals($expected_dependencies, $dependencies, 'Entity Embed button dependencies should match expected values');
  }

  /**
   * Creates an entity browser for testing.
   */
  private function createEntityBrowser(): void {
    $this->drupalGet('/admin/config/content/entity_browser/add');
    $page = $this->getSession()->getPage();
    $this->assertSession()->waitForText('Entity Browser creation instructions');
    $page->fillField('label', 'Test Entity Browser');
    $page->pressButton('Save');
    $this->assertSession()->statusMessageContains('The entity browser Test Entity Browser has been added.');
  }

  /**
   * Creates a content type with a media field using specified widget.
   *
   * @param string $id
   *   Content type ID.
   * @param string $label
   *   Content type label.
   * @param string $widget_id
   *   Widget ID.
   */
  private function createContentTypeWithMediaField(string $id, string $label, string $widget_id): void {
    $entity_type_manager = \Drupal::entityTypeManager();

    // Create content type.
    $entity_type_manager->getStorage('node_type')->create([
      'type' => $id,
      'name' => $label,
    ])->save();

    // Ensure media field storages exist.
    $field_storage = $entity_type_manager->getStorage('field_storage_config');
    foreach (['field_media', 'field_media_local'] as $field_name) {
      if (!$field_storage->load("node.$field_name")) {
        $field_storage->create([
          'field_name' => $field_name,
          'entity_type' => 'node',
          'type' => 'entity_reference',
          'settings' => [
            'target_type' => 'media',
          ],
        ])->save();
      }
    }

    // Create field instances for this content type.
    $field_config_storage = $entity_type_manager->getStorage('field_config');
    $field_definitions = [
      'field_media' => ['acquia_dam_image', 'acquia_dam_video'],
      'field_media_local' => ['image', 'video'],
    ];
    foreach ($field_definitions as $field_name => $bundles) {
      $field_config_storage->create([
        'field_name' => $field_name,
        'entity_type' => 'node',
        'bundle' => $id,
        'label' => 'Media',
        'settings' => [
          'handler' => 'default:media',
          'handler_settings' => [
            'target_bundles' => array_combine($bundles, $bundles),
          ],
        ],
      ])->save();
    }

    // Configure form display with specified widget.
    $form_display = $entity_type_manager->getStorage('entity_form_display')->load("node.{$id}.default");
    if (!$form_display) {
      $form_display = EntityFormDisplay::create([
        'targetEntityType' => 'node',
        'bundle' => $id,
        'mode' => 'default',
        'status' => TRUE,
      ]);
    }

    foreach (array_keys($field_definitions) as $field_name) {
      $component = $form_display->getComponent($field_name) ?? [];
      $component['type'] = $widget_id;
      $component['region'] = 'content';
      if ($widget_id === 'entity_browser_entity_reference') {
        $component['settings']['entity_browser'] = 'test_entity_browser';
      }
      $form_display->setComponent($field_name, $component);
    }
    $form_display->save();
  }

  /**
   * Asserts that media field widgets were migrated to media_library.
   */
  private function assertMediaFieldWidgetsMigrated(): void {
    $entity_type_manager = \Drupal::entityTypeManager();
    $content_types = [
      'article_eb' => 'entity_browser_entity_reference',
      'article_ac' => 'entity_reference_autocomplete',
      'article_os' => 'options_select',
      'article_ob' => 'options_buttons',
      'article_act' => 'entity_reference_autocomplete_tags',
    ];
    foreach ($content_types as $content_type => $original_widget) {
      // Check article_eb (originally entity_browser).
      $form_display_eb = $entity_type_manager
        ->getStorage('entity_form_display')
        ->load("node.{$content_type}.default");
      $field_config_eb = $form_display_eb->getComponent('field_media');
      $this->assertEquals('media_library_widget', $field_config_eb['type'],
        "Media field widget should be migrated to media_library_widget for article_eb (was {$original_widget})");
      // Check non-dam media field retains original widget.
      $field_config_eb = $form_display_eb->getComponent('field_media_local');
      $this->assertEquals($content_types[$content_type], $field_config_eb['type'],
        "Media field widget should be same for article_eb (was {$original_widget})");
    }
  }

  /**
   * Asserts that media type file system migrated correctly.
   *
   * @param string $media_type_id
   *   Media type ID.
   * @param bool $download_assets
   *   Whether assets should be downloaded (sync) or embedded (embed).
   * @param string $uri_scheme
   *   Expected URI scheme after migration.
   * @param string $file_extensions
   *   Expected file extensions after migration.
   */
  private function assertMediaTypeFileSystemMigration(string $media_type_id, bool $download_assets = FALSE, string $uri_scheme = '', string $file_extensions = ''): void {
    $media_type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media_type_id);
    $source_configuration = $media_type->get('source_configuration');
    $this->assertEquals($download_assets, $source_configuration['download_assets'], "Media type {$media_type_id} should have download_assets {$download_assets} after migration");
    if ($uri_scheme) {
      $this->assertEquals($uri_scheme, $source_configuration['uri_scheme'], "Media type {$media_type_id} should have uri_scheme {$uri_scheme} after migration");
    }
    if ($file_extensions) {
      $this->assertEquals($file_extensions, $source_configuration['file_extensions'], "Media type {$media_type_id} should have file_extensions {$file_extensions} after migration");
    }
  }

}
