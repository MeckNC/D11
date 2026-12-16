<?php

declare(strict_types=1);

namespace Drupal\meck_canvas;

use Drupal\canvas\Entity\ContentTemplate;
use Drupal\canvas\ShapeMatcher\PropSourceSuggester;
use Drupal\canvas\TypedData\BetterEntityDataDefinition;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Theme\ComponentPluginManager;

/**
 * Creates the page templates Drupal Canvas shows content with.
 *
 * Templates are saved turned off. Turning one off again brings Layout
 * Builder straight back: its saved layouts are never changed.
 */
final class TemplateBuilder {

  /**
   * The field that holds a page's own sections.
   */
  public const FIELD = 'canvas_slot_content';

  /**
   * Content types whose pages are built from sections.
   */
  public const PAGES = ['meck_page', 'meck_global', 'meck_service'];

  /**
   * Content types shown from their fields.
   */
  public const FIELDS = ['meck_news'];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly PropSourceSuggester $suggester,
    private readonly ComponentPluginManager $components,
  ) {}

  /**
   * The template of a content type, or NULL.
   */
  public function load(string $bundle): ?ContentTemplate {
    $template = $this->entityTypeManager->getStorage('content_template')->load("node.$bundle.full");
    return $template instanceof ContentTemplate ? $template : NULL;
  }

  /**
   * Creates or replaces a content type's template, turned off.
   */
  public function build(string $bundle): ContentTemplate {
    $page = in_array($bundle, self::PAGES, TRUE);
    if (!$page && !in_array($bundle, self::FIELDS, TRUE)) {
      throw new \InvalidArgumentException("There is no template for $bundle yet.");
    }
    $this->viewMode();
    if ($page) {
      $this->field($bundle);
    }
    $template = $this->load($bundle) ?? $this->entityTypeManager->getStorage('content_template')->create([
      'content_entity_type_id' => 'node',
      'content_entity_type_bundle' => $bundle,
      'content_entity_type_view_mode' => 'full',
      'component_tree' => [],
    ]);
    [$tree, $slots] = $page ? $this->pageTree() : [$this->newsTree($bundle), []];
    // Slots first: a saved slot must point at a component in the new tree.
    $template->set('exposed_slots', []);
    $template->set('component_tree', $tree);
    $template->set('exposed_slots', $slots);
    $template->setStatus(FALSE)->save();
    return $template;
  }

  /**
   * The "Full content" view mode, which templates need.
   */
  private function viewMode(): void {
    $storage = $this->entityTypeManager->getStorage('entity_view_mode');
    $storage->load('node.full') ?? $storage->create([
      'id' => 'node.full',
      'label' => 'Full content',
      'targetEntityType' => 'node',
    ])->save();
  }

  /**
   * The field for a page's own sections.
   */
  private function field(string $bundle): void {
    $storages = $this->entityTypeManager->getStorage('field_storage_config');
    $fields = $this->entityTypeManager->getStorage('field_config');
    $storage = $storages->load('node.' . self::FIELD);
    if (!$storage) {
      $storage = $storages->create([
        'field_name' => self::FIELD,
        'entity_type' => 'node',
        'type' => 'component_tree',
      ]);
      $storage->save();
    }
    if (!$fields->load("node.$bundle." . self::FIELD)) {
      $fields->create([
        'field_storage' => $storage,
        'bundle' => $bundle,
        'label' => 'Page content',
      ])->save();
    }
  }

  /**
   * One component for a template.
   */
  private function item(string $component_id, array $inputs, string $uuid, ?string $parent = NULL, ?string $slot = NULL): array {
    $component = $this->entityTypeManager->getStorage('component')->load($component_id)
      ?? throw new \RuntimeException("Canvas does not offer $component_id on this site.");
    return array_filter([
      'uuid' => $uuid,
      'component_id' => $component_id,
      'component_version' => $component->getActiveVersion(),
      'parent_uuid' => $parent,
      'slot' => $slot,
    ]) + ['inputs' => $inputs];
  }

  /**
   * Section pages: the title section until a page has its own sections.
   *
   * @return array{0: array, 1: array}
   *   The components and the exposed area.
   */
  private function pageTree(): array {
    $area = 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d001';
    $section = 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d002';
    return [
      [
        $this->item('sdc.meck_canvas.page_content', [], $area),
        $this->item('sdc.meck_layouts.meck_full_width', [
          'bg_color' => 'county_2020/purple',
          'spacing_outer' => 'remove',
          'spacing_inner' => 'md',
        ], $section, $area, 'content'),
        $this->item('sdc.meck_canvas.page_title', [], 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d003', $section, 'column_one'),
      ],
      [
        self::FIELD => ['component_uuid' => $area, 'slot_name' => 'content', 'label' => 'Page content'],
      ],
    ];
  }

  /**
   * News: the title band and the story, filled from the story's fields.
   */
  private function newsTree(string $bundle): array {
    $fields = array_keys($this->entityTypeManager->getStorage('field_config')->loadByProperties([
      'entity_type' => 'node',
      'bundle' => $bundle,
    ]));
    $has = static fn(string $field): bool => in_array("node.$bundle.$field", $fields, TRUE);
    $link = static fn(string $path): array => [
      'sourceType' => 'entity-field',
      'expression' => "ℹ︎␜entity:node:{$bundle}␝{$path}",
    ];
    $title = ['title' => $link('title␞␟value')];
    $header = $title + ['show_share' => TRUE];
    if ($has('field_published_date')) {
      $header['date'] = $link('field_published_date␞␟value');
    }
    $story = $title;
    if ($has('field_details')) {
      $story['body'] = $link('field_details␞␟processed');
    }
    foreach (['image_title', 'image_caption'] as $prop) {
      if ($has("field_$prop")) {
        $story[$prop] = $link("field_{$prop}␞␟value");
      }
    }
    if ($has('field_image') && ($image = $this->photoSource($bundle))) {
      $story['image'] = $image;
    }
    $band = 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d011';
    $body = 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d013';
    $flat = ['spacing_outer' => 'remove', 'spacing_inner' => 'remove'];
    return [
      $this->item('sdc.meck_layouts.meck_full_width', $flat, $band),
      $this->item('sdc.meck_canvas.news_header', $header, 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d012', $band, 'column_one'),
      $this->item('sdc.meck_layouts.meck_full_width', $flat, $body),
      $this->item('sdc.meck_canvas.news_story', $story, 'b0a3a8ce-7f3c-4a53-9d0b-6f6a52c0d014', $body, 'column_one'),
    ];
  }

  /**
   * How Canvas reads the story photo, for every media type the field allows.
   */
  private function photoSource(string $bundle): ?array {
    $id = 'meck_canvas:news_story';
    $suggestions = $this->suggester->suggest($id, $this->components->find($id)->metadata, BetterEntityDataDefinition::create('node', $bundle));
    foreach ($suggestions as $prop => $suggestion) {
      if (!str_ends_with((string) $prop, '␟image')) {
        continue;
      }
      foreach ($suggestion['entity-field'] as $source) {
        $value = $source->toArray();
        if (str_contains($value['expression'], '␝field_image␞') && !str_contains($value['expression'], 'thumbnail')) {
          return $value;
        }
      }
    }
    return NULL;
  }

}
