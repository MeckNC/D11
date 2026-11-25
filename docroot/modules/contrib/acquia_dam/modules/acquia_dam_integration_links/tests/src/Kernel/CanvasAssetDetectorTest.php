<?php

namespace Drupal\Tests\acquia_dam_integration_links\Kernel;

use Drupal\acquia_dam\Entity\MediaItemField;
use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\ContentTemplate;
use Drupal\canvas\Entity\Page;
use Drupal\Core\Entity\Entity\EntityViewMode;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Drupal\Tests\canvas\Traits\GenerateComponentConfigTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests DAM asset detection in Drupal Canvas component trees.
 *
 * @requires module canvas
 *
 * @group acquia_dam
 * @group acquia_dam_canvas
 * @group acquia_dam_integration_links
 * @group orca_ignore
 */
#[Group('acquia_dam')]
#[Group('acquia_dam_canvas')]
#[Group('acquia_dam_integration_links')]
#[Group('orca_ignore')]
#[RunTestsInSeparateProcesses]
class CanvasAssetDetectorTest extends AcquiaDamKernelTestBase {

  use GenerateComponentConfigTrait;
  use MediaTypeCreationTrait {
    createMediaType as drupalCreateMediaType;
  }

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'views_remote_data',
    'token',
    'acquia_dam',
    'acquia_dam_test',
    'datetime',
    'acquia_dam_integration_links',
    'filter',
    'text',
    'path',
    'path_alias',
    'options',
    'link',
    'editor',
    'ckeditor5',
    'canvas',
    'canvas_test_sdc',
  ];

  /**
   * The media type ID.
   *
   * @var string
   */
  protected $mediaTypeId;

  /**
   * The Acquia DAM integration link register object.
   *
   * @var \Drupal\acquia_dam\IntegrationLinkRegister
   */
  protected $register;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->container->get('theme_installer')->install(['stark']);
    $this->installEntitySchema('canvas_page');
    $this->installEntitySchema('path_alias');
    $this->installConfig(['canvas', 'canvas_test_sdc']);

    // Canvas only wires the media_library_widget form widget for image-shaped
    // props when a media type using core's Image source exists.
    // @see \Drupal\canvas\Hook\ShapeMatchingHooks::mediaLibraryStorablePropShapeAlter()
    $this->createMediaType('image', ['id' => 'image']);
    // DAM media type; acquia_dam's storage-prop-shape-alter hook adds an
    // extra entity_reference branch (it asserts the Image media type exists).
    // @see \Drupal\acquia_dam\Hook\CanvasHooks::acquiaDamStoragePropShapeAlter()
    $this->mediaTypeId = $this->createImageMediaType()->id();
    $this->generateComponentConfig();

    $this->drupalSetUpCurrentUser([], ['view media']);
    $this->register = \Drupal::service('acquia_dam.integration_link_register');
  }

  /**
   * Creates a DAM image media entity.
   *
   * @param string $asset_id
   *   The DAM asset id to assign.
   *
   * @return \Drupal\media\MediaInterface
   *   Newly created media instance.
   */
  protected function createDamImageMedia(string $asset_id = '0324b0b2-5293-4aa0-b0aa-c85b003395e2'): MediaInterface {
    $media = \Drupal::entityTypeManager()->getStorage('media')->create([
      'bundle' => $this->mediaTypeId,
      'acquia_dam_asset_id' => ['asset_id' => $asset_id],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Builds a single component tree item array.
   *
   * @param string $component_id
   *   Canvas component id.
   * @param array $inputs
   *   Component instance inputs keyed by prop name.
   * @param string $uuid
   *   The component instance uuid.
   *
   * @return array
   *   A component tree item array suitable for a canvas_page's components
   *   field.
   */
  protected function buildComponentItem(string $component_id, array $inputs, string $uuid): array {
    $component = Component::load($component_id);
    self::assertInstanceOf(Component::class, $component);

    return [
      'uuid' => $uuid,
      'component_id' => $component->id(),
      'component_version' => $component->getActiveVersion(),
      'inputs' => $inputs,
      'parent_uuid' => NULL,
      'slot' => NULL,
    ];
  }

  /**
   * Creates an unsaved canvas_page with a single component instance.
   *
   * Unsaved pages skip Canvas input shape-validation, so any stored shape
   * the detector understands can be tested directly.
   *
   * @param string $component_id
   *   Canvas component id.
   * @param array $inputs
   *   Component instance inputs keyed by prop name.
   * @param string $uuid
   *   The component instance uuid.
   *
   * @return \Drupal\canvas\Entity\Page
   *   Newly created (unsaved) canvas page.
   */
  protected function buildPage(string $component_id, array $inputs, string $uuid = '11111111-1111-1111-1111-111111111111'): Page {
    return Page::create([
      'title' => 'Test Canvas Page',
      'components' => [
        $this->buildComponentItem($component_id, $inputs, $uuid),
      ],
    ]);
  }

  /**
   * Runs the Canvas asset detector directly against an unsaved page.
   *
   * @param \Drupal\canvas\Entity\Page $page
   *   Unsaved canvas page.
   *
   * @return array
   *   The detector result, whose keys are 'asset_to_register' and
   *   'assets_to_remove'.
   */
  protected function detect(Page $page): array {
    $detector = $this->container->get('acquia_dam_integration_links.canvas_detector');

    return $detector->discoverAsset($page, $page->getFieldDefinitions(), FALSE);
  }

  /**
   * Builds the expanded entity_reference prop source for the image component.
   *
   * Mirrors the prop source shape Canvas itself stores for the
   * 'image-required-with-example' test SDC.
   *
   * @param mixed $value
   *   The referenced media id or a ['target_id' => N] / ['target_uuid' => ...]
   *   value array.
   *
   * @see \Drupal\Tests\canvas\Kernel\ClientServerConversionTraitTest
   *
   * @return array
   *   The expanded prop source array.
   */
  protected function expandedMediaPropSource($value): array {
    return [
      'value' => $value,
      'sourceType' => 'static:field_item:entity_reference',
      'expression' => 'ℹ︎entity_reference␟entity␜␜entity:media:' . $this->mediaTypeId . '␝' . MediaItemField::getFieldName('image') . '␞␟{src↠src_with_alternate_widths,alt↠alt,width↠width,height↠height}',
      'sourceTypeSettings' => [
        'storage' => ['target_type' => 'media'],
        'instance' => [
          'handler' => 'default:media',
          'handler_settings' => ['target_bundles' => [$this->mediaTypeId => $this->mediaTypeId]],
        ],
      ],
    ];
  }

  /**
   * Tests DAM asset detection through the real save/cron registration path.
   */
  public function testCanvasPageAssetDetection(): void {
    $media = $this->createDamImageMedia();

    // Initial cron run registers the media itself.
    $this->register->destruct();
    $this->container->get('cron')->run();
    $initial_count = $this->getTableRowCount('acquia_dam_integration_link_tracking');

    $page = $this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]);
    $page->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    $after_create_count = $this->getTableRowCount('acquia_dam_integration_link_tracking');

    // Should have one more link (the canvas page references the media).
    $this->assertEquals($initial_count + 1, $after_create_count);

    // Update the page to remove the media reference.
    $page = Page::load($page->id());
    $page->set('components', []);
    $page->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    $after_remove_count = $this->getTableRowCount('acquia_dam_integration_link_tracking');

    // Back to initial count: the media's own link remains.
    $this->assertEquals($initial_count, $after_remove_count);
  }

  /**
   * Tests detection of an expanded entity_reference prop source.
   */
  public function testExpandedEntityReferencePropSource(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => $this->expandedMediaPropSource((int) $media->id()),
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
    $this->assertSame([], $result['assets_to_remove']);
  }

  /**
   * Tests detection of an expanded prop source holding a target_uuid value.
   */
  public function testTargetUuidPropSourceIsDetected(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => $this->expandedMediaPropSource(['target_uuid' => $media->uuid()]),
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests detection of the bare optimized ['target_id' => N] reference.
   */
  public function testBareOptimizedReferencePropSource(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests detection of a collapsed scalar media reference.
   */
  public function testCollapsedScalarReferencePropSource(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => (int) $media->id(),
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests detection of a media embed inside a formatted text prop value.
   */
  public function testEmbeddedMediaInComponentText(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.required-formatted-body', [
      'body' => [
        'value' => '<p>Content with embedded media:</p><drupal-media data-entity-type="media" data-entity-uuid="' . $media->uuid() . '" data-embed-code-id="remotely_referenced_thumbnail_image" data-align="center">&nbsp;</drupal-media>',
        'format' => 'canvas_html_block',
      ],
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests detection of a media embed inside a plain string prop source.
   */
  public function testEmbeddedMediaInStringPropSource(): void {
    $media = $this->createDamImageMedia();

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.required-formatted-body', [
      'body' => '<p>Content with embedded media:</p><drupal-media data-entity-type="media" data-entity-uuid="' . $media->uuid() . '">&nbsp;</drupal-media>',
    ]));

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests that a media entity without a DAM asset id is skipped.
   */
  public function testMediaWithoutDamAssetIdIsSkipped(): void {
    $media = $this->createDamImageMedia('');

    $result = $this->detect($this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]));

    $this->assertSame([], $result['asset_to_register']);
    $this->assertSame([], $result['assets_to_remove']);
  }

  /**
   * Tests that a media referenced by uuid and by id registers the asset once.
   */
  public function testUuidAndNumericIdRegisterOnce(): void {
    $media = $this->createDamImageMedia();

    $page = Page::create([
      'title' => 'Test Dedupe',
      'components' => [
        $this->buildComponentItem('sdc.canvas_test_sdc.image-required-with-example', [
          'image' => ['target_id' => (int) $media->id()],
        ], '22222222-2222-2222-2222-222222222222'),
        $this->buildComponentItem('sdc.canvas_test_sdc.image-required-with-example', [
          'image' => $this->expandedMediaPropSource(['target_uuid' => $media->uuid()]),
        ], '33333333-3333-3333-3333-333333333333'),
      ],
    ]);

    $result = $this->detect($page);

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
  }

  /**
   * Tests that a former reference is reported for removal.
   */
  public function testAssetsToRemoveWhenReferenceDisappears(): void {
    $media = $this->createDamImageMedia();
    $uuid = '44444444-4444-4444-4444-444444444444';

    $original = $this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ], $uuid);
    $page = $this->buildPage('sdc.canvas_test_sdc.image-required-with-example', [], $uuid);
    $page->setOriginal($original);

    $result = $this->detect($page);

    $this->assertSame([], $result['asset_to_register']);
    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['assets_to_remove']);
  }

  /**
   * Returns the number of rows in a table.
   *
   * @param string $table
   *   DB table name.
   *
   * @return int
   *   Amount of rows in the table.
   */
  protected function getTableRowCount(string $table): int {
    return \Drupal::database()
      ->select($table, 'int')
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Ensures node types exist for content template tests.
   */
  protected function ensureNodeTypeForContentTemplate(): void {
    if (!$this->container->get('module_handler')->moduleExists('node')) {
      $this->enableModules(['node', 'field']);
    }
    $this->installEntitySchema('node');
    if (!NodeType::load('article')) {
      NodeType::create([
        'type' => 'article',
        'name' => 'Article',
      ])->save();
    }
    // Saving a content template validates that its view mode exists.
    if (!EntityViewMode::load('node.full')) {
      EntityViewMode::create([
        'id' => 'node.full',
        'label' => 'Full content',
        'targetEntityType' => 'node',
      ])->save();
    }
  }

  /**
   * Builds an unsaved content template with a single component instance.
   */
  protected function buildContentTemplate(string $component_id, array $inputs, string $uuid = '55555555-5555-5555-5555-555555555555'): ContentTemplate {
    $this->ensureNodeTypeForContentTemplate();
    $template = ContentTemplate::create([
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => 'article',
      'content_entity_type_view_mode' => 'full',
      'component_tree' => [
        $this->buildComponentItem($component_id, $inputs, $uuid),
      ],
    ]);
    return $template;
  }

  /**
   * Tests DAM asset detection in Canvas content template config entities.
   */
  public function testContentTemplateAssetDetection(): void {
    $media = $this->createDamImageMedia();
    $template = $this->buildContentTemplate('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]);

    $detector = $this->container->get('acquia_dam_integration_links.canvas_detector');
    $result = $detector->discoverConfigEntityAssets($template);

    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['asset_to_register']);
    $this->assertSame([], $result['assets_to_remove']);
  }

  /**
   * Tests asset removal detection when a content template's tree changes.
   */
  public function testContentTemplateAssetRemovalOnUpdate(): void {
    $media = $this->createDamImageMedia();
    $original = $this->buildContentTemplate('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]);
    $template = $this->buildContentTemplate('sdc.canvas_test_sdc.image-required-with-example', [], '66666666-6666-6666-6666-666666666666');
    // EntityInterface::setOriginal() only exists from Drupal 11.2.
    if (method_exists($template, 'setOriginal')) {
      $template->setOriginal($original);
    }
    else {
      $template->original = $original;
    }

    $detector = $this->container->get('acquia_dam_integration_links.canvas_detector');
    $result = $detector->discoverConfigEntityAssets($template);

    $this->assertSame([], $result['asset_to_register']);
    $this->assertSame(['0324b0b2-5293-4aa0-b0aa-c85b003395e2'], $result['assets_to_remove']);
  }

  /**
   * Tests enhanced register eligibility for Canvas config entities.
   */
  public function testContentTemplateEligibilityForTracking(): void {
    $this->ensureNodeTypeForContentTemplate();
    $template = ContentTemplate::create([
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => 'article',
      'content_entity_type_view_mode' => 'full',
      'component_tree' => [],
    ]);

    $enhanced = $this->container->get('acquia_dam_integration_links.enhanced_register');
    $method = new \ReflectionMethod($enhanced, 'isEntityEligible');
    $method->setAccessible(TRUE);

    $this->assertTrue($method->invoke($enhanced, $template));
  }

  /**
   * Tests DAM asset tracking of a content template through save and cron.
   *
   * Saving a content template runs the module's entity hooks. This covers the
   * whole path: no field definitions are requested for the config entity, the
   * component tree is read from configuration, and the link is registered with
   * a URL for an entity without a canonical page.
   */
  public function testContentTemplateTrackingThroughSaveAndCron(): void {
    // Enabling node rebuilds the container, so fetch the register afterwards.
    $this->ensureNodeTypeForContentTemplate();
    $this->register = $this->container->get('acquia_dam.integration_link_register');
    $media = $this->createDamImageMedia();

    // Initial cron run registers the media itself.
    $this->register->destruct();
    $this->container->get('cron')->run();
    $initial_count = $this->getTableRowCount('acquia_dam_integration_link_tracking');

    $template = $this->buildContentTemplate('sdc.canvas_test_sdc.image-required-with-example', [
      'image' => ['target_id' => (int) $media->id()],
    ]);
    $template->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    $this->assertEquals($initial_count + 1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    $path = $this->container->get('database')
      ->select('acquia_dam_integration_link_tracking', 't')
      ->fields('t', ['path'])
      ->condition('entity_uuid', $template->uuid())
      ->execute()
      ->fetchField();
    $this->assertStringContainsString('/admin/structure/content-template/' . $template->id(), $path);

    // Remove the media reference from the saved template.
    $template = ContentTemplate::load($template->id());
    $template->set('component_tree', []);
    $template->save();

    $this->register->destruct();
    $this->container->get('cron')->run();

    // Back to initial count: the media's own link remains.
    $this->assertEquals($initial_count, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

}
