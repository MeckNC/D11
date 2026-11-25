<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\FunctionalJavascript;

use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\Tests\ckeditor5\Traits\CKEditor5TestTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests offline media selection functionality.
 *
 * Tests that users can select from existing imported DAM entities
 * without DAM authentication when offline selection is enabled.
 *
 * @group acquia_dam_functional_javascript_media_library_integration
 */
#[Group('acquia_dam_functional_javascript_media_library_integration')]
#[RunTestsInSeparateProcesses]
class AcquiaDamOfflineMediaSelectionTest extends AcquiaDamWebDriverTestBase {

  use CKEditor5TestTrait;
  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'starterkit_theme';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Enable offline media selection.
    $this->config('acquia_dam.settings')
      ->set('enable_offline_selection', TRUE)
      ->save();
  }

  /**
   * Tests the source options depending on the offline selection setting.
   *
   * @param bool $offline_enabled
   *   Whether offline selection is enabled.
   * @param string[] $expected_options
   *   The option labels expected in the source dropdown.
   */
  #[DataProvider('offlineSelectionProvider')]
  public function testOfflineMediaSelectionSourceOptions(bool $offline_enabled, array $expected_options): void {
    $this->config('acquia_dam.settings')
      ->set('enable_offline_selection', $offline_enabled)
      ->save();

    // Create local media type to trigger multi-source UI.
    $this->createMediaType('image');
    $this->createAndLoginContentCreator();
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    $this->drupalGet('/node/add/page');
    $this->waitForEditor();
    $this->pressEditorButton('Insert Media');
    $this->assertSession()->assertWaitOnAjaxRequest();

    $this->assertSession()->waitForElement('css', '#drupal-modal');
    $this->assertSession()->pageTextContains('Select Media Source');

    $field = $this->getSession()->getPage()->find('css', '.js-acquia-dam-source-field');
    $this->assertNotNull($field, 'Source dropdown should exist');

    $option_texts = array_map(
      fn($opt) => $opt->getText(),
      $field->findAll('css', 'option')
    );

    self::assertEqualsCanonicalizing($expected_options, $option_texts);
  }

  /**
   * Data provider for testOfflineMediaSelectionSourceOptions().
   */
  public static function offlineSelectionProvider(): array {
    return [
      'offline enabled' => [
        TRUE,
        ['Choose value', 'Acquia DAM', 'Media Types', 'Acquia DAM Local Assets'],
      ],
      'offline disabled' => [
        FALSE,
        ['Choose value', 'Acquia DAM', 'Media Types'],
      ],
    ];
  }

  /**
   * Tests selecting media from imported DAM assets source.
   */
  public function testOfflineMediaSelectionEntitySelection(): void {
    // Create local media type to trigger multi-source UI.
    $this->createMediaType('image');

    // Create imported DAM media entities.
    $media1 = $this->createDamMediaEntity('acquia_dam_image_asset', 'f2a9c03d-3664-477c-8013-e84504ed5adc', '77b3dd66-e590-4259-82db-25e7f4e62772');
    $this->createDamMediaEntity('acquia_dam_image_asset', '56ff14de-02cd-41b5-9a73-c917eab19abf','4f656c07-6a08-47b3-9403-16082d2fcda5');
    $this->createDamMediaEntity('acquia_dam_video_asset', 'efb03f75-3c42-497b-baa9-5ec79d1f56af', '4f656c07-6a08-47b3-9403-16082d2fcda3');

    $this->createAndLoginContentCreator();
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    // Verify we have 3 media entities before opening library.
    $this->assertMediaEntityCount(3, 'Should have 3 media entities before opening library');

    $this->drupalGet('/node/add/page');
    $this->waitForEditor();
    $this->pressEditorButton('Insert Media');
    $this->assertSession()->assertWaitOnAjaxRequest();

    $this->assertSession()->waitForElement('css', '#drupal-modal');

    // Select "Imported DAM Assets" source.
    $field = current($this->getSession()->getPage()->findAll('css', '.js-acquia-dam-source-field'));
    $field->selectOption('Acquia DAM Local Assets', FALSE);
    $this->assertSession()->assertWaitOnAjaxRequest();
    $modal = $this->assertSession()->waitForElement('css', '#drupal-modal');

    // Click on the Video tab.
    $modal->clickLink('Video');
    $this->assertSession()->assertWaitOnAjaxRequest();
    // Verify media items are displayed.
    $media_elements = $modal->findAll('css', '.js-media-library-item');
    self::assertGreaterThanOrEqual(1, count($media_elements), 'Should show at least 1 Acquia DAM local video media entity');

    // Click on the Image tab (DAM image type).
    $modal->clickLink('Image');
    $this->assertSession()->assertWaitOnAjaxRequest();
    // Verify media items are displayed.
    $media_elements = $modal->findAll('css', '.js-media-library-item');
    self::assertGreaterThanOrEqual(1, count($media_elements), 'Should show at least 1 Acquia DAM local media entity');

    // Select the first media entity.
    $media_select_checkbox = $this->assertSession()->elementExists('css', "[value='{$media1->id()}']", $modal);
    $media_select_checkbox->check();
    $this->pressDialogButton('Insert selected');

    // Verify no new media entity was created (reused existing).
    $this->assertMediaEntityCount(3, 'Should still have 3 media entities - no new import');
  }

  /**
   * Creates a DAM-backed media entity.
   *
   * @param string $bundle
   *   The media bundle.
   * @param string $asset_id
   *   The DAM asset ID.
   * @param string|null $version_id
   *   The DAM version ID.
   *
   * @return \Drupal\media\MediaInterface
   *   The created media entity.
   */
  private function createDamMediaEntity(string $bundle, string $asset_id, string $version_id): MediaInterface {
    $media = Media::create([
      'bundle' => $bundle,
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Asserts the number of media entities that exist.
   *
   * @param int $expected_count
   *   The expected count.
   * @param string $message
   *   Optional assertion message.
   */
  private function assertMediaEntityCount(int $expected_count, string $message = ''): void {
    $count = $this->container->get('entity_type.manager')
      ->getStorage('media')
      ->getQuery()
      ->accessCheck(FALSE)
      ->count()
      ->execute();
    self::assertEquals($expected_count, $count, $message ?: "Expected {$expected_count} media entities");
  }

  /**
   * Tests that "Acquia DAM Local Assets" option is not available with invalid token.
   */
  public function testOfflineMediaSelectionNotAvailableWithInvalidToken(): void {
    // Enable offline selection.
    $this->config('acquia_dam.settings')
      ->set('enable_offline_selection', TRUE)
      ->save();

    // Create local media type to trigger multi-source UI.
    $this->createMediaType('image');

    // Create some imported DAM media entities.
    $this->createDamMediaEntity('acquia_dam_image_asset', 'f2a9c03d-3664-477c-8013-e84504ed5adc', '77b3dd66-e590-4259-82db-25e7f4e62772');

    $this->createAndLoginContentCreator();
    $this->grantSiteRegistrationToken();
    $this->grantCurrentUserDamToken();

    // Invalidate the token by clearing it from config.
    // This simulates an expired or invalid token scenario.
    $this->container->get('state')->set('acquia_dam_token', 'expired_token');

    $this->drupalGet('/node/add/page');
    $this->waitForEditor();
    $this->pressEditorButton('Insert Media');
    $this->assertSession()->assertWaitOnAjaxRequest();

    $this->assertSession()->waitForElement('css', '#drupal-modal');
    $this->assertSession()->pageTextContains('Select Media Source');

    $field = $this->getSession()->getPage()->find('css', '.js-acquia-dam-source-field');
    $this->assertNotNull($field, 'Source dropdown should exist');

    $option_texts = array_map(
      fn($opt) => $opt->getText(),
      $field->findAll('css', 'option')
    );

    // Should only have 2 options (not 3) because token is invalid.
    // "Acquia DAM Local Assets" should NOT be present.
    self::assertEqualsCanonicalizing(
      ['Choose value', 'Acquia DAM', 'Media Types'],
      $option_texts,
      '"Acquia DAM Local Assets" should not be available when token is invalid'
    );
    self::assertNotContains('Acquia DAM Local Assets', $option_texts);
  }

}
