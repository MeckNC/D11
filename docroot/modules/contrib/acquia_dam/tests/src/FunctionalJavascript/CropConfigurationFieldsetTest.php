<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\FunctionalJavascript;

use Drupal\Core\Url;
use Drupal\media\Entity\MediaType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests visibility of the crop configuration fieldset on the media type form.
 *
 * @requires module focal_point
 * @requires module crop
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
final class CropConfigurationFieldsetTest extends AcquiaDamWebDriverTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'focal_point',
  ];

  /**
   * The CSS selector for the crop configuration fieldset.
   */
  private const CROP_FIELDSET_SELECTOR = '[data-drupal-selector="edit-crop"]';

  /**
   * The CSS selector for the download and sync assets checkbox.
   */
  private const DOWNLOAD_CHECKBOX_SELECTOR = 'input[name="source_configuration[download_assets]"]';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->grantSiteRegistrationToken();
  }

  /**
   * Creates a DAM media type of the given derivative.
   *
   * @param string $derivative
   *   The asset derivative, e.g. "image" or "video".
   *
   * @return \Drupal\media\Entity\MediaType
   *   The media type.
   */
  private function createDamMediaType(string $derivative): MediaType {
    $media_type = MediaType::create([
      'id' => 'acquia_dam_' . $derivative . '_test',
      'label' => 'DAM ' . ucfirst($derivative) . ' test',
      'source' => 'acquia_dam_asset:' . $derivative,
      'queue_thumbnail_downloads' => FALSE,
    ]);
    assert($media_type instanceof MediaType);
    $source = $media_type->getSource();
    $source_field = $source->createSourceField($media_type);
    $source_configuration = $source->getConfiguration();
    $source_configuration['source_field'] = $source_field->getName();
    $source->setConfiguration($source_configuration);
    $media_type->save();

    return $media_type;
  }

  /**
   * Tests the crop fieldset toggles with download_assets on image types.
   */
  public function testCropFieldsetTogglesOnImageType(): void {
    $media_type = $this->createDamMediaType('image');
    $user = $this->createUser(['administer media types']);
    self::assertNotFalse($user);
    $this->drupalLogin($user);

    $this->drupalGet(Url::fromRoute('entity.media_type.edit_form', ['media_type' => $media_type->id()]));

    // The fieldset must be present in the DOM (so client-side states can
    // reveal it) but hidden while "Download and sync assets" is unchecked.
    $fieldset = $this->assertSession()->elementExists('css', self::CROP_FIELDSET_SELECTOR);
    self::assertFalse($fieldset->isVisible(), 'The crop fieldset is visible while download_assets is unchecked.');
    self::assertNotNull($fieldset->getAttribute('data-drupal-states'), 'The crop fieldset is missing its #states definition.');

    // Toggling the checkbox reveals the fieldset without an AJAX rebuild.
    $this->getSession()->getPage()->checkField('Download and sync assets');
    $this->assertSession()->waitForElementVisible('css', self::CROP_FIELDSET_SELECTOR);

    // Unchecking hides it again while keeping it in the DOM.
    $this->getSession()->getPage()->uncheckField('Download and sync assets');
    $this->assertJsCondition('jQuery("[data-drupal-selector=edit-crop]").is(":visible") === false');
    $this->assertSession()->elementExists('css', self::CROP_FIELDSET_SELECTOR);
  }

  /**
   * Tests the crop fieldset is absent for non-image asset types.
   */
  public function testCropFieldsetAbsentForNonImageType(): void {
    $media_type = $this->createDamMediaType('video');
    $user = $this->createUser(['administer media types']);
    self::assertNotFalse($user);
    $this->drupalLogin($user);

    $this->drupalGet(Url::fromRoute('entity.media_type.edit_form', ['media_type' => $media_type->id()]));

    $this->assertSession()->elementNotExists('css', self::CROP_FIELDSET_SELECTOR);
    // Sanity check: the checkbox itself is still rendered.
    $this->assertSession()->elementExists('css', self::DOWNLOAD_CHECKBOX_SELECTOR);
  }

}
