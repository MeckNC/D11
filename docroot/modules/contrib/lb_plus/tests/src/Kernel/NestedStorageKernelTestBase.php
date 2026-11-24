<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel;

use Drupal\layout_builder\Section;
use Drupal\field\Entity\FieldConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\layout_builder\SectionComponent;
use Drupal\block_content\Entity\BlockContent;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\lb_plus\NestedSectionStorageInterface;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;

/**
 * Base class for kernel tests involving nested section storage.
 *
 * Provides common setup for testing Layout Builder operations with
 * nested layouts (layout blocks).
 *
 * @group lb_plus
 */
abstract class NestedStorageKernelTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'block',
    'block_content',
    'layout_discovery',
    'layout_builder',
    'field',
    'text',
    'filter',
    'entity_test',
    'tempstore_plus',
    'navigation_plus',
    'lb_plus',
  ];

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The section storage manager.
   *
   * @var \Drupal\layout_builder\SectionStorage\SectionStorageManagerInterface
   */
  protected $sectionStorageManager;

  /**
   * The dropzones service.
   *
   * @var \Drupal\lb_plus\Dropzones
   */
  protected $dropzones;

  /**
   * UUID generator.
   *
   * @var \Drupal\Component\Uuid\UuidInterface
   */
  protected $uuid;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('entity_test');
    $this->installEntitySchema('block_content');
    $this->installSchema('layout_builder', ['inline_block_usage']);
    $this->installConfig(['filter', 'block_content']);

    $this->setUpCurrentUser([], ['configure any layout']);

    // Create block content types.
    $this->createBlockContentType('basic', 'Basic Block');
    $this->createLayoutBlockType();

    // Enable Layout Builder for entity_test.
    $this->enableLayoutBuilder();

    // Get services.
    $this->entityTypeManager = $this->container->get('entity_type.manager');
    $this->sectionStorageManager = $this->container->get('plugin.manager.layout_builder.section_storage');
    $this->dropzones = $this->container->get('lb_plus.dropzones');
    $this->uuid = $this->container->get('uuid');
  }

  /**
   * Creates a block content type.
   *
   * @param string $id
   *   The block type ID.
   * @param string $label
   *   The block type label.
   */
  protected function createBlockContentType(string $id, string $label): void {
    $type = BlockContentType::create([
      'id' => $id,
      'label' => $label,
      'revision' => FALSE,
    ]);
    $type->save();

    // Create entity_view_display for this block type.
    EntityViewDisplay::create([
      'targetEntityType' => 'block_content',
      'bundle' => $id,
      'mode' => 'default',
      'status' => TRUE,
    ])->save();
  }

  /**
   * Creates the layout_block block content type with layout_builder__layout field.
   */
  protected function createLayoutBlockType(): void {
    // Create the block type.
    $type = BlockContentType::create([
      'id' => 'layout_block',
      'label' => 'Block Layout',
      'revision' => FALSE,
    ]);
    $type->save();

    // Create the field storage for layout_builder__layout.
    FieldStorageConfig::create([
      'field_name' => 'layout_builder__layout',
      'entity_type' => 'block_content',
      'type' => 'layout_section',
    ])->save();

    // Create the field instance.
    FieldConfig::create([
      'field_name' => 'layout_builder__layout',
      'entity_type' => 'block_content',
      'bundle' => 'layout_block',
      'label' => 'Layout',
    ])->save();

    // Create entity_view_display with layout_builder enabled.
    LayoutBuilderEntityViewDisplay::create([
      'targetEntityType' => 'block_content',
      'bundle' => 'layout_block',
      'mode' => 'default',
      'status' => TRUE,
    ])
      ->enableLayoutBuilder()
      ->setThirdPartySetting('lb_plus', 'default_section', [
        'layout_plugin' => 'layout_onecol',
        'label' => '',
      ])
      ->save();
  }

  /**
   * Enables Layout Builder for entity_test with overrides.
   */
  protected function enableLayoutBuilder(): void {
    // Create a display with Layout Builder enabled.
    LayoutBuilderEntityViewDisplay::create([
      'targetEntityType' => 'entity_test',
      'bundle' => 'entity_test',
      'mode' => 'default',
      'status' => TRUE,
    ])
      ->enableLayoutBuilder()
      ->setOverridable()
      ->setThirdPartySetting('lb_plus', 'default_section', [
        'layout_plugin' => 'layout_onecol',
        'label' => '',
      ])
      ->save();
  }

  /**
   * Creates an entity_test entity with an initial layout.
   *
   * @param array $sections
   *   Optional array of Section objects.
   *
   * @return \Drupal\entity_test\Entity\EntityTest
   *   The created entity.
   */
  protected function createTestEntity(array $sections = []): EntityTest {
    // If no sections provided, create a default one.
    if (empty($sections)) {
      $sections = [$this->createSection()];
    }

    $entity = EntityTest::create([
      OverridesSectionStorage::FIELD_NAME => $sections,
    ]);
    $entity->save();

    return EntityTest::load($entity->id());
  }

  /**
   * Creates a Section with a UUID.
   *
   * @param string $layout_id
   *   The layout plugin ID.
   * @param array $components
   *   Optional array of SectionComponent objects.
   * @param string|null $uuid
   *   Optional UUID, auto-generated if not provided.
   *
   * @return \Drupal\layout_builder\Section
   *   The created section.
   */
  protected function createSection(string $layout_id = 'layout_onecol', array $components = [], ?string $uuid = NULL): Section {
    $section = new Section($layout_id);
    $section->setThirdPartySetting('lb_plus', 'uuid', $uuid ?? $this->uuid->generate());

    foreach ($components as $component) {
      $section->appendComponent($component);
    }

    return $section;
  }

  /**
   * Creates a basic inline block component.
   *
   * @param string|null $uuid
   *   Optional component UUID.
   * @param string $region
   *   The region name.
   *
   * @return \Drupal\layout_builder\SectionComponent
   *   The created component.
   */
  protected function createBasicBlockComponent(?string $uuid = NULL, string $region = 'content'): SectionComponent {
    $block_content = BlockContent::create([
      'type' => 'basic',
      'info' => 'Test basic block',
      'reusable' => FALSE,
    ]);

    $component_uuid = $uuid ?? $this->uuid->generate();
    return new SectionComponent($component_uuid, $region, [
      'id' => 'inline_block:basic',
      'label' => 'Basic block',
      'label_display' => FALSE,
      'block_serialized' => serialize($block_content),
    ]);
  }

  /**
   * Creates a layout block component (nested layout).
   *
   * @param array $nested_sections
   *   The sections to include in the nested layout.
   * @param string|null $uuid
   *   Optional component UUID.
   * @param string $region
   *   The region name.
   *
   * @return \Drupal\layout_builder\SectionComponent
   *   The created layout block component.
   */
  protected function createLayoutBlockComponent(array $nested_sections = [], ?string $uuid = NULL, string $region = 'content'): SectionComponent {
    // Create a block_content entity with nested sections.
    $block_content = BlockContent::create([
      'type' => 'layout_block',
      'info' => 'Test layout block',
      'reusable' => FALSE,
      'layout_builder__layout' => $nested_sections,
    ]);

    $component_uuid = $uuid ?? $this->uuid->generate();
    return new SectionComponent($component_uuid, $region, [
      'id' => 'inline_block:layout_block',
      'label' => 'Layout block',
      'label_display' => FALSE,
      'block_serialized' => serialize($block_content),
    ]);
  }

  /**
   * Gets a NestedSectionStorageInterface for an entity.
   *
   * @param \Drupal\entity_test\Entity\EntityTest $entity
   *   The entity.
   *
   * @return \Drupal\lb_plus\NestedSectionStorageInterface
   *   The nested-aware section storage.
   */
  protected function getNestedStorage(EntityTest $entity): NestedSectionStorageInterface {
    $contexts = [
      'entity' => \Drupal\Core\Plugin\Context\EntityContext::fromEntity($entity),
      'view_mode' => new \Drupal\Core\Plugin\Context\Context(
        new \Drupal\Core\Plugin\Context\ContextDefinition('string'),
        'default'
      ),
    ];

    $storage = $this->sectionStorageManager->load('overrides', $contexts);

    // The storage should be auto-wrapped, but ensure it is.
    if (!$storage instanceof NestedSectionStorageInterface) {
      $storage = NestedAwareSectionStorage::wrap($storage);
    }

    return $storage;
  }

  /**
   * Reloads an entity and gets fresh storage.
   *
   * This simulates what happens when storage is retrieved from tempstore.
   *
   * @param \Drupal\entity_test\Entity\EntityTest $entity
   *   The entity.
   *
   * @return \Drupal\lb_plus\NestedSectionStorageInterface
   *   Fresh nested-aware section storage.
   */
  protected function reloadStorage(EntityTest $entity): NestedSectionStorageInterface {
    // Clear entity cache.
    $this->entityTypeManager->getStorage('entity_test')->resetCache([$entity->id()]);

    // Reload the entity.
    $entity = EntityTest::load($entity->id());

    return $this->getNestedStorage($entity);
  }

}
