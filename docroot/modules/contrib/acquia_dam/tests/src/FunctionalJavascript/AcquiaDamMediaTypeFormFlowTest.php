<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\FunctionalJavascript;

use Drupal\Tests\ckeditor5\Traits\CKEditor5TestTrait;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the full media type form flow: AJAX, batch download, and UI state.
 *
 * @group acquia_dam_functional_javascript
 */
#[Group('acquia_dam_functional_javascript')]
#[RunTestsInSeparateProcesses]
class AcquiaDamMediaTypeFormFlowTest extends AcquiaDamWebDriverTestBase {

  use CKEditor5TestTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $useOneTimeLoginLinks = FALSE;

  /**
   * The asset ID used throughout the test.
   */
  private const ASSET_ID = 'f2a9c03d-3664-477c-8013-e84504ed5adc';

  /**
   * An admin user for media type configuration.
   */
  private UserInterface $adminUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->createMediaReferenceField(1);
    $this->adminUser = $this->drupalCreateUser([
      'administer media types',
      'access media overview',
      'administer media',
      'create page content',
      'edit any page content',
      'administer site configuration',
      'access site reports',
    ]);
  }

  /**
   * Tests the AJAX + batch flow in a single scenario.
   *
   * 1. Create media entity.
   * 2. Visit edit form -> button visible.
   * 3. Change uri_scheme via JS (bypass #states) -> AJAX -> button disappears.
   * 4. Save form -> button reappears.
   * 5. Click button -> batch -> verify final state.
   */
  public function testFilesystemSelection(): void {
    $media_type_id = 'acquia_dam_image_asset';
    $asset_id = self::ASSET_ID;

    $this->createAndLoginContentCreator();
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    // Step 1: Create media entity.
    $this->drupalGet('node/add/page');
    $this->getSession()->getPage()->fillField('Title', 'Batch download flow test');
    $this->waitForEditor();
    $this->pressEditorButton('Insert Media');
    $assert_session = $this->assertSession();
    $assert_session->assertWaitOnAjaxRequest();
    $modal = $this->assertSession()->waitForElement('css', '#drupal-modal');
    $modal->clickLink('Image');
    $this->assertSession()->assertWaitOnAjaxRequest();
    $this->selectAndInsertAsset($asset_id, 'Image', 'large');
    $this->getSession()->getPage()->pressButton('Save');
    $this->drupalLogin($this->adminUser);
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    // Step 2: Visit edit form -> button visible.
    $this->drupalGet("admin/structure/media/manage/$media_type_id");
    $this->assertSession()->elementExists(
      'css',
      '#edit-source-configuration-download-assets-button'
    );

    // Step 3: Change uri_scheme and validate download assets button disappears.
    // Use executeScript to bypass the #states hidden radio.
    $this->getSession()->executeScript(
      "jQuery('input[name=\"source_configuration[uri_scheme]\"][value=\"private\"]').prop('checked', true).trigger('change');"
    );
    $this->assertSession()->assertWaitOnAjaxRequest();

    $this->assertSession()->elementNotExists(
      'css',
      '#edit-source-configuration-download-assets-button'
    );

    // Step 4: Save form -> button reappears.
    $this->getSession()->getPage()->pressButton('Save');
    $this->assertSession()->waitForText('The media type Acquia DAM: Image has been updated.');

    // Reload to get a fresh page with updated config.
    $this->drupalGet("admin/structure/media/manage/$media_type_id");
    $this->assertSession()->elementExists(
      'css',
      '#edit-source-configuration-download-assets-button'
    );

    // Step 5: Click button -> batch -> verify.
    $this->getSession()->getPage()->pressButton('edit-source-configuration-download-assets-button');
    $this->assertSession()->waitForText('All assets have been downloaded and synced successfully.');
    $this->assertSession()->elementAttributeNotExists(
      'css',
      'input[data-drupal-selector="edit-source-configuration-download-assets"]',
      'disabled'
    );
    $this->assertSession()->elementAttributeContains(
      'css',
      'input[data-drupal-selector="edit-source-configuration-uri-scheme-private"]',
      'disabled',
      'disabled'
    );
    $this->assertSession()->elementNotExists(
      'css',
      '#edit-source-configuration-download-assets-button'
    );
  }

}
