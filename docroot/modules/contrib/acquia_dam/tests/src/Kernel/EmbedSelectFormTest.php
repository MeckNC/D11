<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Form\EmbedSelectForm;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Form\FormState;
use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the EmbedSelectForm default embed code selection.
 *
 * @group acquia_dam_kernel
 *
 * @coversDefaultClass \Drupal\acquia_dam\Form\EmbedSelectForm
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class EmbedSelectFormTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests embed_code #default_value under various view display configurations.
   *
   * @param string $display_setup
   *   Key identifying the view display setup strategy.
   * @param string|null $expected_default
   *   Expected #default_value, or NULL to assert no default is set.
   *
   * @dataProvider embedCodeDefaultDataProvider
   *
   * @covers ::buildForm
   */
  #[DataProvider('embedCodeDefaultDataProvider')]
  public function testEmbedCodeDefault(string $display_setup, ?string $expected_default): void {
    $media_type = $this->createImageMediaType();
    $this->setUpViewDisplay($display_setup, $media_type->id());

    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => 'Test Image',
      'acquia_dam_asset_id' => [
        'asset_id' => '56ff14de-02cd-41b5-9a73-c917eab19abf',
      ],
    ]);
    $media->save();

    $form = $this->buildEmbedSelectForm('image', (string) $media->id());

    if ($expected_default === NULL) {
      $this->assertArrayNotHasKey('#default_value', $form['embed_code']);
    }
    else {
      $this->assertSame($expected_default, $form['embed_code']['#default_value']);
    }
  }

  /**
   * Data provider for testEmbedCodeDefault.
   *
   * @return array<string, array{0: string, 1: string|null}>
   *   The image style options.
   */
  public static function embedCodeDefaultDataProvider(): array {
    return [
      'admin configured embed style' => [
        'custom_override',
        'original',
      ],
      'explicit remote thumbnail' => [
        'explicit_remote',
        'remotely_referenced_thumbnail_image',
      ],
      'source defaults via presave hook' => [
        'source_default',
        'remotely_referenced_thumbnail_image',
      ],
      'no view display exists' => [
        'no_display',
        NULL,
      ],
    ];
  }

  /**
   * Configures the media_library view display for a given setup.
   *
   * @param string $setup
   *   One of 'custom_override', 'explicit_remote', 'source_default',
   *   'no_display'.
   * @param string $bundle
   *   The media type ID.
   */
  private function setUpViewDisplay(string $setup, string $bundle): void {
    switch ($setup) {
      case 'custom_override':
        // Save first to trigger presave hook (which sets source defaults),
        // then override with the custom value.
        $display = $this->createDisplay($bundle);
        $display->save();
        $display->setComponent('acquia_dam_asset_id', [
          'type' => 'acquia_dam_embed_code',
          'label' => 'hidden',
          'settings' => [
            'embed_style' => 'original',
            'thumbnail_width' => 300,
          ],
        ]);
        $display->save();
        break;

      case 'explicit_remote':
        $display = $this->createDisplay($bundle);
        $display->setComponent('acquia_dam_asset_id', [
          'type' => 'acquia_dam_embed_code',
          'label' => 'hidden',
          'settings' => [
            'embed_style' => 'remotely_referenced_thumbnail_image',
            'thumbnail_width' => 300,
          ],
        ]);
        $display->save();
        break;

      case 'source_default':
        $display = $this->createDisplay($bundle);
        $display->save();
        break;

      case 'no_display':
        break;
    }
  }

  /**
   * Creates a media_library view display entity for the given bundle.
   *
   * @param string $bundle
   *   The media type ID.
   *
   * @return \Drupal\Core\Entity\Entity\EntityViewDisplay
   *   The unsaved view display.
   */
  private function createDisplay(string $bundle): EntityViewDisplay {
    return EntityViewDisplay::create([
      'targetEntityType' => 'media',
      'bundle' => $bundle,
      'mode' => 'media_library',
      'status' => TRUE,
    ]);
  }

  /**
   * Builds the EmbedSelectForm for the given asset type and media IDs.
   *
   * @param string $asset_type
   *   The DAM asset type (e.g. 'image', 'pdf').
   * @param string $selected_ids
   *   Comma-separated media entity IDs.
   *
   * @return array
   *   The form array.
   */
  private function buildEmbedSelectForm(string $asset_type, string $selected_ids): array {
    $form_object = EmbedSelectForm::create($this->container);
    $form = [];
    $form_state = new FormState();
    $form_state->setBuildInfo(['form_id' => $form_object->getFormId()]);
    return $form_object->buildForm($form, $form_state, $asset_type, $selected_ids);
  }

}
