<?php

namespace Drupal\Tests\acquia_dam_integration_links\Kernel;

use Drupal\cohesion_elements\Entity\CohesionLayout;
use Drupal\cohesion_elements\Entity\ComponentContent;
use Drupal\Component\Serialization\Json;
use Drupal\Core\Database\Database;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests DAM asset detection in Acquia Site Studio layout canvas fields.
 *
 * @group acquia_dam
 * @group acquia_dam_integration_links
 * @group orca_ignore
 * @requires module cohesion
 * @requires module cohesion_elements
 */
#[Group('acquia_dam')]
#[Group('acquia_dam_integration_links')]
#[Group('orca_ignore')]
#[RunTestsInSeparateProcesses]
class SiteStudioAssetDetectorTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'node',
    'filter',
    'editor',
    'ckeditor5',
    'cohesion',
    'cohesion_templates',
    'cohesion_elements',
    'entity_reference_revisions',
    'acquia_dam',
    'acquia_dam_integration_links',
    'acquia_dam_test',
  ];

  /**
   * The 'cohesion_entity_reference_revisions_entity_view' formatter declares
   * no settings in its config schema, so the site_studio display fixture fails
   * schema checking. The fixture is left as-is rather than edited for this
   * test's benefit.
   *
   * @var string[]
   */
  protected static $configSchemaCheckerExclusions = [
    'core.entity_view_display.node.site_studio.default',
  ];

  /**
   * {@inheritdoc}
   */
  protected $mediaTypeId = '';

  /**
   * The Acquia DAM integration link register object.
   *
   * @var \Drupal\acquia_dam\IntegrationLinkRegister
   */
  protected $register;

  /**
   * {@inheritdoc}
   */
  protected function bootEnvironment(): void {
    parent::bootEnvironment();

    // Site Studio declares these via legacy hook_schema(), which Drupal 10
    // no longer invokes, and its install/update hooks do not run in kernel
    // tests. coh_element_schema_info is also read by the router when resolving
    // entity routes; without it every route lookup throws and
    // registerIntegrationLink() silently fails to build the media URL.
    //
    // Specs are copied from cohesion_schema() rather than calling it, because
    // cohesion_schema() also drops coh_usage and deletes in-use config.
    $schema = Database::getConnection()->schema();
    $schema->createTable('coh_usage', [
      'fields' => [
        'id' => ['type' => 'serial', 'not null' => TRUE],
        'source_uuid' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'source_type' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'requires_uuid' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'requires_type' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'id' => ['id'],
        'source_uuid' => ['source_uuid'],
      ],
      'unique_keys' => ['id'],
    ]);
    $schema->createTable('coh_element_usage', [
      'fields' => [
        'id' => ['type' => 'serial', 'not null' => TRUE],
        'element' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'source_uuid' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'source_type' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'id' => ['id'],
        'source_uuid' => ['source_uuid'],
      ],
      'unique_keys' => ['id'],
    ]);
    $schema->createTable('coh_element_schema_info', [
      'fields' => [
        'id' => ['type' => 'serial', 'not null' => TRUE],
        'element_id' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'element_label' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'element_group' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
        'element_weight' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => FALSE, 'default' => 0],
        'element_element' => ['type' => 'varchar', 'length' => 255, 'not null' => FALSE, 'default' => ''],
        'feature_id' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
      ],
      'primary key' => ['id'],
      'indexes' => [
        'element_group' => ['element_group'],
        'element_id' => ['element_id'],
        'feature_id' => ['feature_id'],
      ],
      'unique_keys' => [
        'element_group' => ['element_group', 'element_id'],
      ],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();

    $this->installConfig(['node', 'field', 'acquia_dam_test']);
    $this->installEntitySchema('node');
    $this->installEntitySchema('node_type');
    $this->installEntitySchema('cohesion_layout');
    $this->installEntitySchema('component_content');
    $this->installSchema('node', ['node_access']);

    $media_type = $this->createPdfMediaType();
    $this->mediaTypeId = $media_type->id();

    $this->drupalSetUpCurrentUser();
    $this->setDamSiteToken();
    $this->register = \Drupal::service('acquia_dam.integration_link_register');
  }

  /**
   * Creates media entity of DAM pdf type.
   *
   * @return \Drupal\media\MediaInterface
   *   Newly created media instance.
   */
  protected function createPdfMedia(): MediaInterface {
    $media = \Drupal::entityTypeManager()->getStorage('media')->create([
      'bundle' => $this->mediaTypeId,
      'acquia_dam_asset_id' => [
        'asset_id' => '0324b0b2-5293-4aa0-b0aa-c85b003395e2',
      ],
    ]);
    $media->save();

    return $media;
  }

  /**
   * Creates a 'cohesion_layout' entity without calling out to the Site
   * Studio API.
   *
   * @param string $json_values
   *   Encoded layout canvas JSON.
   *
   * @return \Drupal\cohesion_elements\Entity\CohesionLayout
   *   Newly created layout entity.
   */
  protected function createLayout(string $json_values): CohesionLayout {
    $layout = CohesionLayout::create(['json_values' => $json_values]);
    // Avoid a real Site Studio API call, the detector only cares about the
    // raw json_values content.
    $layout->callApi = FALSE;
    $layout->save();

    return $layout;
  }

  /**
   * Updates a 'cohesion_layout' entity's json_values without calling the API.
   *
   * @param \Drupal\cohesion_elements\Entity\CohesionLayout $layout
   *   Layout entity to update.
   * @param string $json_values
   *   Encoded layout canvas JSON.
   */
  protected function updateLayout(CohesionLayout $layout, string $json_values): void {
    $layout->setJsonValue($json_values);
    $layout->callApi = FALSE;
    $layout->save();
  }

  /**
   * Builds a layout canvas JSON blob embedding a DAM media reference.
   *
   * @param string|null $media_uuid
   *   Media entity uuid to embed, or NULL to embed nothing.
   * @param string|null $component_content_uuid
   *   Uuid of a reusable component to embed on the canvas, or NULL.
   *
   * @return string
   *   Encoded JSON string.
   */
  protected function buildJsonValues(?string $media_uuid = NULL, ?string $component_content_uuid = NULL): string {
    $canvas = [];

    if ($media_uuid) {
      $canvas[] = [
        'model' => [
          'settings' => [
            'value' => "[media-reference:media:{$media_uuid}]",
          ],
        ],
      ];
    }

    if ($component_content_uuid) {
      $canvas[] = [
        'componentContentId' => 'cc_' . $component_content_uuid,
      ];
    }

    return Json::encode(['canvas' => $canvas, 'model' => []]);
  }

  /**
   * Builds a layout canvas JSON blob embedding DAM media the way the CKEditor
   * plugins do, rather than with a media-reference token.
   *
   * @param string $media_uuid
   *   Media entity uuid to embed.
   *
   * @return string
   *   Encoded JSON string.
   */
  protected function buildEmbedJsonValues(string $media_uuid): string {
    $canvas = [];
    $canvas[] = [
      'model' => [
        'settings' => [
          'value' => '<p>Caption</p><drupal-media data-entity-type="media"'
            . ' data-entity-uuid="' . $media_uuid . '"'
            . ' data-embed-code-id="remotely_referenced_thumbnail_image"'
            . ' data-align="center">&nbsp;</drupal-media>',
        ],
      ],
    ];

    return Json::encode(['canvas' => $canvas, 'model' => []]);
  }

  /**
   * Builds a layout canvas JSON blob referencing a reusable Component through
   * a component form field rather than a canvas element.
   *
   * @param string $component_content_uuid
   *   Uuid of the reusable component to reference.
   *
   * @return string
   *   Encoded JSON string.
   */
  protected function buildComponentFormJsonValues(string $component_content_uuid): string {
    // A canvas element is required: the layout entity rebuilds json_values on
    // save and drops a top-level 'model' when 'canvas' is empty.
    return Json::encode([
      'canvas' => [
        [
          'name' => 'c_' . substr($component_content_uuid, 0, 8),
          'model' => [
            'settings' => [
              'entity' => [
                'entityType' => 'component_content',
                'entityUUID' => $component_content_uuid,
              ],
            ],
          ],
        ],
      ],
      'model' => [],
    ]);
  }

  /**
   * Tests integration links for media inserted with the DAM CKEditor plugins.
   */
  public function testCkEditorMediaEmbedReference() {
    $media = $this->createPdfMedia();

    self::assertEquals(0, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    $layout = $this->createLayout($this->buildEmbedJsonValues($media->uuid()));

    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Embed',
    ]);
    $node->field_layout = $layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Re-pointing unlinks, because the previous asset set stays observable.
    $node = Node::load($node->id());
    $node->field_layout = $this->createLayout($this->buildJsonValues());
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests integration link creation for media embedded on the layout canvas.
   */
  public function testDirectMediaReference() {
    $media = $this->createPdfMedia();

    self::assertEquals(0, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    $layout = $this->createLayout($this->buildJsonValues($media->uuid()));

    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Test',
    ]);
    $node->field_layout = $layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Re-pointing unlinks, because the previous asset set stays observable.
    $empty_layout = $this->createLayout($this->buildJsonValues());
    $node = Node::load($node->id());
    $node->field_layout = $empty_layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Re-embed the media on a fresh layout, then remove it by editing that
    // canvas in place.
    $layout2 = $this->createLayout($this->buildJsonValues($media->uuid()));
    $node = Node::load($node->id());
    $node->field_layout = $layout2;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Editing the canvas in place unlinks removed assets: saving the layout
    // triggers host reconciliation in EnhancedIntegrationLinkRegister.
    $this->updateLayout($layout2, $this->buildJsonValues());
    $node = Node::load($node->id());
    $node->field_layout = $layout2;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests DAM asset detection nested inside a reusable Component.
   */
  public function testNestedComponentContentReference() {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    // Reusable Component content, with its own layout canvas referencing the
    // DAM media asset.
    $component_layout = $this->createLayout($this->buildJsonValues($media->uuid()));

    $component_content = ComponentContent::create([
      'title' => 'Test component',
    ]);
    $component_content->layout_canvas = $component_layout;
    $component_content->save();

    // Parent layout canvas embeds the reusable Component, but does not
    // directly reference any DAM asset itself.
    $layout = $this->createLayout($this->buildJsonValues(NULL, $component_content->uuid()));

    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Test',
    ]);
    $node->field_layout = $layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    // Link to media (direct) + link to media through the node's layout
    // canvas -> reusable Component -> Component's own layout canvas.
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Remove the Component from the canvas.
    //
    // Re-pointing the node at a layout without the Component unlinks the media
    // reached through the nested Component canvas, because the referenced
    // layout entity genuinely changes.
    $empty_layout = $this->createLayout($this->buildJsonValues());
    $node = Node::load($node->id());
    $node->field_layout = $empty_layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Re-embed the Component on a fresh layout, then remove it by editing that
    // canvas in place.
    $layout2 = $this->createLayout($this->buildJsonValues(NULL, $component_content->uuid()));
    $node = Node::load($node->id());
    $node->field_layout = $layout2;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Editing the canvas in place unlinks removed nested assets: saving the
    // layout triggers host reconciliation in EnhancedIntegrationLinkRegister.
    $this->updateLayout($layout2, $this->buildJsonValues());
    $node = Node::load($node->id());
    $node->field_layout = $layout2;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests detection when the Component is selected through a component form
   * field instead of being placed on the canvas.
   */
  public function testNestedComponentContentReferenceViaFormField() {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    $component_layout = $this->createLayout($this->buildJsonValues($media->uuid()));
    $component_content = ComponentContent::create(['title' => 'Test component']);
    $component_content->layout_canvas = $component_layout;
    $component_content->save();

    $layout = $this->createLayout(
      $this->buildComponentFormJsonValues($component_content->uuid())
    );

    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Test',
    ]);
    $node->field_layout = $layout;
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();

    // Direct media link + link reached through the form-field Component.
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests that mutually-referencing Components do not cause infinite
   * recursion.
   *
   * Regression test for a cycle-guard bug where the recursion guard was
   * reset on every re-entrant call instead of only at the top-level
   * ::discoverAsset() invocation, allowing two Components that embed each
   * other to recurse forever.
   */
  public function testCircularComponentContentReferenceDoesNotRecurseForever() {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    // Create two Components, each with an empty layout for now.
    $layout_a = $this->createLayout($this->buildJsonValues());
    $component_a = ComponentContent::create(['title' => 'Component A']);
    $component_a->layout_canvas = $layout_a;
    $component_a->save();

    $layout_b = $this->createLayout($this->buildJsonValues($media->uuid()));
    $component_b = ComponentContent::create(['title' => 'Component B']);
    $component_b->layout_canvas = $layout_b;
    $component_b->save();

    // Component A embeds B, B embeds A: a cycle.
    $this->updateLayout($layout_a, $this->buildJsonValues(NULL, $component_b->uuid()));
    $this->updateLayout($layout_b, $this->buildJsonValues($media->uuid(), $component_a->uuid()));

    $layout = $this->createLayout($this->buildJsonValues(NULL, $component_a->uuid()));

    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Test',
    ]);
    $node->field_layout = $layout;

    // This must complete without exhausting the stack/memory.
    $node->save();

    $this->register->destruct();
    $this->container->get('cron')->run();
    // Link to media (direct) + link discovered through the cyclical
    // Component chain.
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests in-place canvas unlink without re-saving the host node.
   */
  public function testInPlaceLayoutEditUnlinksWithoutHostSave(): void {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    $layout = $this->createLayout($this->buildJsonValues($media->uuid()));
    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Layout only',
    ]);
    $node->field_layout = $layout;
    $node->save();
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    // Only the layout is saved; the host is never re-saved.
    $this->updateLayout($layout, $this->buildJsonValues());
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(1, $this->getTableRowCount('acquia_dam_integration_link_tracking'));
  }

  /**
   * Tests layout reconciliation keeps the media entity's own tracking link.
   */
  public function testInPlaceLayoutEditKeepsMediaEntityTracking(): void {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    $layout = $this->createLayout($this->buildJsonValues($media->uuid()));
    $node = Node::create([
      'type' => 'site_studio',
      'title' => 'Survivor check',
    ]);
    $node->field_layout = $layout;
    $node->save();
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertEquals(2, $this->getTableRowCount('acquia_dam_integration_link_tracking'));

    $this->updateLayout($layout, $this->buildJsonValues());
    $this->register->destruct();
    $this->container->get('cron')->run();

    $remaining = \Drupal::database()
      ->select('acquia_dam_integration_link_tracking', 't')
      ->fields('t', ['entity_uuid'])
      ->execute()
      ->fetchCol();
    self::assertCount(1, $remaining);
    self::assertEquals($media->uuid(), reset($remaining));
  }

  /**
   * Tests an in-place layout edit reconciles every referencing host.
   */
  public function testInPlaceLayoutEditReconcilesMultipleHosts(): void {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    $layout = $this->createLayout($this->buildJsonValues($media->uuid()));

    $host_uuids = [];
    foreach (['Host 1', 'Host 2'] as $title) {
      $host = Node::create([
        'type' => 'site_studio',
        'title' => $title,
      ]);
      $host->field_layout = $layout;
      $host->save();
      $host_uuids[] = $host->uuid();
    }

    $this->register->destruct();
    $this->container->get('cron')->run();

    // Both hosts share one layout, so both link the canvas asset.
    foreach ($host_uuids as $host_uuid) {
      self::assertCount(1, $this->getTrackedAssetIds($host_uuid), "Host $host_uuid did not track the canvas asset.");
    }
    self::assertCount(1, $this->getTrackedAssetIds($media->uuid()));

    // Reload the layout so the edit targets the stored revision.
    $layout = \Drupal::entityTypeManager()->getStorage('cohesion_layout')->load($layout->id());
    $this->updateLayout($layout, $this->buildJsonValues());
    $this->register->destruct();
    $this->container->get('cron')->run();

    // Every host unlinked; the media entity's own link survives.
    foreach ($host_uuids as $host_uuid) {
      self::assertCount(0, $this->getTrackedAssetIds($host_uuid), "Host $host_uuid still tracks the removed asset.");
    }
    self::assertCount(1, $this->getTrackedAssetIds($media->uuid()));
  }

  /**
   * Tests unlink when the canvas save stores a new layout revision.
   *
   * Site Studio's canvas save writes a new 'cohesion_layout' revision and the
   * host keeps referencing the previous one, so the reconciliation must read
   * the saved revision. Discovery on the host's stale pointer would report the
   * removed asset as current and nothing would be unlinked.
   */
  public function testInPlaceLayoutEditNewRevisionUnlinksWithoutHostSave(): void {
    $media = $this->createPdfMedia();
    $this->register->destruct();
    $this->container->get('cron')->run();

    $layout = $this->createLayout($this->buildJsonValues($media->uuid()));
    $host = Node::create([
      'type' => 'site_studio',
      'title' => 'Revision bump',
    ]);
    $host->field_layout = $layout;
    $host->save();
    $this->register->destruct();
    $this->container->get('cron')->run();
    self::assertCount(1, $this->getTrackedAssetIds($host->uuid()));

    // Real canvas save: new layout revision, host pointer left untouched.
    $layout = \Drupal::entityTypeManager()->getStorage('cohesion_layout')->load($layout->id());
    $layout->setNewRevision(TRUE);
    $layout->setJsonValue($this->buildJsonValues());
    $layout->callApi = FALSE;
    $layout->save();

    $this->register->destruct();
    $this->container->get('cron')->run();

    self::assertCount(0, $this->getTrackedAssetIds($host->uuid()), 'Host still tracks the asset removed by a new-revision canvas save.');
    self::assertCount(1, $this->getTrackedAssetIds($media->uuid()));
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
   * Returns the DAM asset IDs tracked for an entity UUID.
   *
   * @param string $entity_uuid
   *   Entity UUID.
   *
   * @return string[]
   *   Tracked DAM asset IDs.
   */
  protected function getTrackedAssetIds(string $entity_uuid): array {
    return \Drupal::database()
      ->select('acquia_dam_integration_link_tracking', 't')
      ->fields('t', ['asset_uuid'])
      ->condition('entity_uuid', $entity_uuid)
      ->execute()
      ->fetchCol();
  }

}
