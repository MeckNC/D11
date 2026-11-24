<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_photo_gallery\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormState;
use Drupal\entity_browser\Entity\EntityBrowser;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Element\MediaPicker;
use Drupal\responsive_photo_gallery\DamBrowserPicker;
use Drupal\responsive_photo_gallery\GalleryBuilder;
use Drupal\responsive_photo_gallery\Plugin\Block\ResponsivePhotoGalleryBlock;
use Drupal\responsive_photo_gallery\SharedPickerList;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * Saved galleries load, render and save unchanged with the shared picker.
 *
 * Mike, Nov. 21, 2026: switch the gallery's image selection to the shared
 * Meck DAM image picker (MediaPicker::damImage()); existing galleries and
 * their saved images (media of any type, order, alt, caption and credit
 * overrides) must keep loading, editing and rendering unchanged. No DAM
 * sign-in: the DAM type is a core image stand-in with the DAM description
 * field, which MediaPicker::isDamType() and AltText treat as DAM.
 *
 * @group responsive_photo_gallery
 */
#[Group('responsive_photo_gallery')]
class SharedPickerSavedGalleryTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'file',
    'image',
    'field',
    'filter',
    'views',
    'media',
    'media_library',
    'meck_component_base',
    'meck_colors',
    'responsive_photo_gallery',
  ];

  /**
   * The saved photos: [DAM-like, local image, local image].
   *
   * @var \Drupal\media\MediaInterface[]
   */
  protected array $media = [];

  /**
   * A block configuration as responsive_photo_gallery 1.4.4 saved it.
   *
   * @var array<string, mixed>
   */
  protected array $saved = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['system', 'user', 'image', 'media', 'meck_colors', 'responsive_photo_gallery']);
    // Visitors see published media.
    $this->setUpCurrentUser([], ['view media', 'access content']);
    foreach (['dam_like' => 'DAM-like image', 'image' => 'Image'] as $id => $label) {
      $type = MediaType::create(['id' => $id, 'label' => $label, 'source' => 'image']);
      $type->save();
      $field = $type->getSource()->createSourceField($type);
      $field->getFieldStorageDefinition()->save();
      $field->save();
      $type->set('source_configuration', ['source_field' => $field->getName()])->save();
    }
    FieldStorageConfig::create([
      'field_name' => AltText::DESCRIPTION_FIELD,
      'entity_type' => 'media',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => AltText::DESCRIPTION_FIELD,
      'entity_type' => 'media',
      'bundle' => 'dam_like',
      'label' => 'Description',
    ])->save();
    file_put_contents('public://photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $file = File::create(['uri' => 'public://photo.png', 'status' => 1]);
    $file->save();

    $this->media = [
      $this->media('dam_like', 'dam-seal.png', '', 'Official Mecklenburg County Seal on a blue background', $file),
      $this->media('image', 'Courthouse plaza', 'Courthouse plaza with trees', NULL, $file),
      $this->media('image', 'Freedom Park pond', 'Pond at Freedom Park with a footbridge', NULL, $file),
    ];
    $settings = GalleryBuilder::defaultMediaSettings() + GalleryBuilder::defaultSettings();
    $settings['show_captions'] = TRUE;
    $media_settings = [];
    foreach (GalleryBuilder::defaultMediaSettings() as $key => $default) {
      $media_settings[$key] = (string) ($settings[$key] ?? $default);
    }
    // Exactly the keys and shapes 1.4.4's blockSubmit() saves.
    $this->saved = [
      'id' => 'responsive_photo_gallery',
      'label' => 'Saved gallery',
      'label_display' => '0',
      'provider' => 'responsive_photo_gallery',
      'media_uuids' => array_map(fn (MediaInterface $m) => $m->uuid(), $this->media),
      'captions' => "County seal (caption override)\n\nFreedom Park, spring",
      'alts' => "\nCourthouse plaza seen from Fourth Street (alt override)",
      'credits' => "\nPhoto: County Communications",
      'gallery_key' => 'gp1a2b3c',
      'gallery' => $media_settings + GalleryBuilder::cleanSettings($settings),
      'heading' => 'Saved photo gallery',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
      'heading_none' => FALSE,
    ];
  }

  /**
   * A media item with the test image.
   */
  protected function media(string $bundle, string $name, string $image_alt, ?string $description, File $file): MediaInterface {
    $source = MediaType::load($bundle)->getSource()->getConfiguration()['source_field'];
    $values = [
      'bundle' => $bundle,
      'name' => $name,
      'status' => 1,
      $source => ['target_id' => $file->id(), 'alt' => $image_alt, 'width' => 1, 'height' => 1],
    ];
    if ($description !== NULL) {
      $values[AltText::DESCRIPTION_FIELD] = $description;
    }
    $media = Media::create($values);
    $media->save();
    return $media;
  }

  /**
   * A block plugin with the saved configuration.
   */
  protected function block(): ResponsivePhotoGalleryBlock {
    $block = $this->container->get('plugin.manager.block')->createInstance('responsive_photo_gallery', $this->saved);
    $this->assertInstanceOf(ResponsivePhotoGalleryBlock::class, $block);
    return $block;
  }

  /**
   * Checks picker precedence with a configured, available entity browser.
   */
  public function testSharedPickerWinsWithConfiguredBrowser(): void {
    $this->enableModules(['entity_browser']);
    $browser_id = DamBrowserPicker::BROWSER;
    EntityBrowser::create([
      'name' => $browser_id,
      'label' => 'Gallery browser',
      'display' => 'modal',
      'widget_selector' => 'single',
      'selection_display' => 'no_display',
      'widgets' => [
        '297aa3ce-c708-4d2e-81df-871850d9a9c5' => [
          'id' => 'upload',
          'uuid' => '297aa3ce-c708-4d2e-81df-871850d9a9c5',
          'weight' => 0,
          'label' => 'Upload',
          'settings' => [],
        ],
      ],
    ])->save();
    $this->config('responsive_photo_gallery.settings')->set('picker_browser', $browser_id)->save();
    $this->assertSame($browser_id, DamBrowserPicker::available($browser_id));

    $form = $this->block()->blockForm([], new FormState());
    $this->assertTrue($form['media']['#rpg_mmp']);
    $this->assertSame('meck_media_picker', $form['media']['items'][0]['image']['#type']);
    $this->assertSame($browser_id, $this->config('responsive_photo_gallery.settings')->get('picker_browser'));

    $this->disableModules(['media_library']);
    $this->assertFalse(MediaPicker::available());
    $this->assertSame($browser_id, DamBrowserPicker::available($browser_id));
    $form = $this->block()->blockForm([], new FormState());
    $this->assertSame('entity_autocomplete', $form['media']['#type']);
    $this->assertArrayHasKey('media_overrides', $form);
  }

  /**
   * The saved photos load into one DAM image picker each, in order.
   */
  public function testSavedMediaLoadIntoSharedPicker(): void {
    $this->assertTrue(MediaPicker::available());
    $form = $this->block()->blockForm([], new FormState());
    $this->assertTrue($form['media']['#rpg_mmp'] ?? FALSE, 'The shared picker list is used.');
    $rows = array_values(array_filter($form['media']['items'], fn ($key) => is_int($key), ARRAY_FILTER_USE_KEY));
    $this->assertCount(3, $rows);
    foreach ($this->media as $delta => $media) {
      $picker = $rows[$delta]['image'];
      $this->assertSame('meck_media_picker', $picker['#type']);
      $this->assertTrue($picker['#dam_default'], 'Made with MediaPicker::damImage().');
      $this->assertSame((int) $media->id(), $picker['#default_value'], "Row $delta holds the saved photo, in order.");
      $this->assertSame([[MediaPicker::class, 'processPicker'], [SharedPickerList::class, 'processRow']], $picker['#process']);
      $this->assertSame($delta, $rows[$delta]['weight']['#default_value']);
      $value = MediaPicker::valueCallback($picker, FALSE, new FormState());
      $this->assertSame(['target_id' => 'media:' . $media->id()], $value);
    }
    // Saved overrides reach each row, keyed by media id.
    $overrides = $rows[0]['image']['#rpg_overrides'];
    $this->assertSame([
      'alt' => '',
      'caption' => 'County seal (caption override)',
      'credit' => '',
    ], $overrides[$this->media[0]->id()]);
    $this->assertSame('Courthouse plaza seen from Fourth Street (alt override)', $overrides[$this->media[1]->id()]['alt']);
    $this->assertSame('Photo: County Communications', $overrides[$this->media[1]->id()]['credit']);
    $this->assertSame('Freedom Park, spring', $overrides[$this->media[2]->id()]['caption']);
    // The dialog offers the DAM type only (no upload tab) on a DAM site.
    $this->assertSame(['dam_like'], MediaPicker::dialogBundles($rows[0]['image']['#allowed_bundles'], TRUE));
    // Every other form field is still there.
    $this->assertArrayHasKey('gallery', $form);
    $this->assertArrayHasKey('heading_settings', $form);
    $this->assertArrayNotHasKey('media_overrides', $form, 'Overrides live in the picker rows.');
  }

  /**
   * The Images fieldset keeps its required legend marker.
   */
  public function testImagesFieldsetRequiredMarker(): void {
    $form_state = new FormState();
    $form_state->setUserInput([]);
    $form = ['settings' => $this->block()->blockForm([], $form_state)];
    $form['#tree'] = TRUE;
    $form['#type'] = 'form';
    $form['#action'] = '/';
    $form['#parents'] = [];
    $form['settings']['#tree'] = TRUE;
    $form_builder = $this->container->get('form_builder');
    $form = $form_builder->doBuildForm('gallery_test', $form, $form_state);
    $html = (string) $this->container->get('renderer')->renderInIsolation($form['settings']['media']);
    $xpath = new \DOMXPath(Html::load($html));
    $fieldset = '//fieldset[@id="edit-settings-media"]';
    $this->assertSame(1.0, $xpath->evaluate("count($fieldset)"));
    $this->assertSame(0.0, $xpath->evaluate("count({$fieldset}/@aria-required)"));
    $this->assertSame('Images', $xpath->evaluate("normalize-space({$fieldset}/legend/span[contains(concat(' ', normalize-space(@class), ' '), ' form-required ')])"));
  }

  /**
   * The row's alt field follows the existing alt contract (mediaAltOrNull).
   */
  public function testRowFieldsKeepAltContract(): void {
    $fields = ResponsivePhotoGalleryBlock::overrideFields($this->media[0], [], ['settings', 'media']);
    $this->assertStringContainsString('Official Mecklenburg County Seal on a blue background', (string) $fields['alt']['#description']);
    $this->assertSame('Official Mecklenburg County Seal on a blue background', $this->container->get(GalleryBuilder::class)->mediaAltOrNull($this->media[0]));
  }

  /**
   * A saved gallery renders the same photos, order and alt text.
   */
  public function testSavedGalleryRendersUnchanged(): void {
    $block = $this->block();
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    preg_match_all('/<img [^>]*alt="([^"]*)"/', $html, $m);
    // The overlay's empty, decorative image is left out.
    $alts = array_values(array_unique(array_filter($m[1], 'strlen')));
    $this->assertSame([
      'Official Mecklenburg County Seal on a blue background',
      'Courthouse plaza seen from Fourth Street (alt override)',
      'Pond at Freedom Park with a footbridge',
    ], $alts);
    $this->assertStringContainsString('County seal (caption override)', $html);
    $this->assertStringContainsString('Freedom Park, spring', $html);
    $this->assertStringContainsString('rpg-block-gp1a2b3c', $html);
    $this->assertSame(static::sorted($this->saved), static::sorted($block->getConfiguration()), 'Rendering does not change the stored configuration.');
  }

  /**
   * Pressing Update without changes saves exactly the same configuration.
   */
  public function testNoChangeSubmitKeepsConfiguration(): void {
    $block = $this->block();
    $form = $block->blockForm([], new FormState());
    $alts = ["", "Courthouse plaza seen from Fourth Street (alt override)", ""];
    $captions = ["County seal (caption override)", "", "Freedom Park, spring"];
    $credits = ["", "Photo: County Communications", ""];
    $items = [];
    foreach ($this->media as $delta => $media) {
      $id = (string) $media->id();
      $items[$delta] = [
        'image' => [
          'target_id' => 'media:' . $id,
          'overrides' => [$id => ['alt' => $alts[$delta], 'caption' => $captions[$delta], 'credit' => $credits[$delta]]],
        ],
        'weight' => (string) $delta,
      ];
    }
    $form_state = new FormState();
    $form_state->setValues([
      'media' => ['items' => $items],
      'gallery' => $this->saved['gallery'],
      'heading_settings' => array_intersect_key($this->saved, array_flip([
        'heading',
        'heading_level',
        'heading_display',
        'heading_highlight',
        'heading_center',
        'heading_none',
      ])),
    ]);
    $block->blockValidate($form, $form_state);
    $this->assertSame([], $form_state->getErrors());
    $block->blockSubmit($form, $form_state);
    // Same keys and values (blockSubmit() has always put the heading keys
    // first; key order is not compared).
    $this->assertSame(static::sorted($this->saved), static::sorted($block->getConfiguration()));
  }

  /**
   * Recursively sorts array keys.
   */
  protected static function sorted(mixed $value): mixed {
    if (is_array($value)) {
      ksort($value);
      return array_map([static::class, 'sorted'], $value);
    }
    return $value;
  }

  /**
   * Reordering by weight and a photo with no alt text.
   */
  public function testOrderAndRequiredAlt(): void {
    $block = $this->block();
    $form = $block->blockForm([], new FormState());
    $nodesc = $this->media('dam_like', 'no-description.png', '', '', File::load(1));
    $value = [
      'items' => [
        0 => ['image' => ['target_id' => 'media:' . $this->media[2]->id()], 'weight' => '5'],
        1 => ['image' => ['target_id' => ''], 'weight' => '0'],
        2 => ['image' => ['target_id' => 'media:' . $nodesc->id()], 'weight' => '1'],
        3 => ['image' => ['target_id' => 'media:' . $this->media[2]->id()], 'weight' => '9'],
      ],
    ];
    $this->assertSame([(string) $nodesc->id(), (string) $this->media[2]->id()], array_column(SharedPickerList::values($value), 'id'), 'Weights order the photos; empty rows and repeats are dropped.');
    $form_state = new FormState();
    $form_state->setValues(['media' => $value, 'gallery' => $this->saved['gallery'], 'heading_settings' => []]);
    $block->blockValidate($form, $form_state);
    $errors = array_map('strval', $form_state->getErrors());
    $this->assertArrayHasKey('rpg_alt_summary', $errors);
    $this->assertArrayHasKey('media][items][2][image][overrides][' . $nodesc->id() . '][alt', $errors, 'The error is on that row\'s alt field.');
  }

}
