<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionListInterface;
use Drupal\meck_colors\Palette;
use Drupal\meck_layouts\SectionSettings;

/**
 * Exports layout sections and prepares imports for an unsaved layout.
 */
final class SectionExchange {

  /**
   * Component additional property shared with the editor and public render.
   */
  public const BLOCK_STYLE = 'meck_layouts';

  public function __construct(
    private readonly SpacingExchange $json,
    private readonly LayoutPluginManagerInterface $layouts,
    private readonly BlockManagerInterface $blocks,
    private readonly UuidInterface $uuid,
    private readonly Palette $palette,
    private readonly InlineBlockExchange $inline,
  ) {}

  /**
   * Exports selected deltas in page order. NULL exports the entire layout.
   */
  public function export(SectionListInterface $layout, ?array $deltas = NULL): string {
    $sections = [];
    $available = $layout->getSections();
    if ($deltas !== NULL && array_diff($deltas, array_keys($available))) {
      throw new \InvalidArgumentException('An export section is no longer in the layout.');
    }
    foreach ($available as $delta => $section) {
      if ($deltas !== NULL && !in_array($delta, $deltas, TRUE)) {
        continue;
      }
      $row = $section->toArray();
      $row['components'] = array_values($row['components']);
      foreach ($row['components'] as &$component) {
        $config = &$component['configuration'];
        if (str_starts_with($config['id'], 'inline_block:')) {
          $component['inline'] = $this->inline->export($config);
        }
        unset($config['block_serialized'], $config['block_revision_id'], $config);
      }
      unset($component);
      $sections[] = $row;
    }
    if (!$sections) {
      throw new \InvalidArgumentException('Select at least one section to export.');
    }
    // File details for the import preview ("Meck Layouts 2.0.0 export from
    // ..., Nov. 22, 2026, 9:58 a.m."): the same meta keys as the spacing
    // file. Preview ignores them; they only describe the file.
    $meta = array_intersect_key($this->json->export(), array_flip(['module', 'module_version', 'exported', 'site_name']));
    $json = $this->json->encode([
      'schema' => $this->json->schemaId(),
      'schema_version' => JsonExchangeBase::SCHEMA_VERSION,
    ] + $meta + [
      'sections' => $sections,
    ]);
    if (strlen($json) > JsonExchangeBase::MAX_BYTES) {
      throw new \InvalidArgumentException('The selected sections exceed the 2 MB file limit.');
    }
    return $json;
  }

  /**
   * Returns proposed sections and findings, without changing the layout.
   *
   * Findings use code, section delta, and where relevant block index and
   * plugin ID. An unavailable component is skipped. An unavailable color
   * is removed, keeping the section or block.
   */
  public function preview(string $raw): array {
    [$data, $errors] = $this->json->parse($raw);
    if ($errors) {
      throw new \InvalidArgumentException(implode(' ', $errors));
    }
    if (($data['schema'] ?? NULL) !== $this->json->schemaId()
      || ($data['schema_version'] ?? NULL) !== JsonExchangeBase::SCHEMA_VERSION
      || !is_array($data['sections'] ?? NULL) || !array_is_list($data['sections']) || !$data['sections']
      || isset($data['settings'])) {
      throw new \InvalidArgumentException('Choose a Meck Layouts section export file.');
    }
    $sections = [];
    $findings = [];
    foreach ($data['sections'] as $delta => $row) {
      $id = $row['layout_id'] ?? NULL;
      if (!is_string($id) || !is_array($row['layout_settings'] ?? NULL)
        || !is_array($row['third_party_settings'] ?? NULL)
        || !is_array($row['components'] ?? NULL) || !array_is_list($row['components'])) {
        throw new \InvalidArgumentException('Invalid section data.');
      }
      $definition = $this->layouts->getDefinition($id, FALSE);
      if ($definition === NULL) {
        $findings[] = ['code' => 'missing_layout', 'section' => $delta, 'id' => $id];
        continue;
      }
      $location = ['section' => $delta];
      if ($definition->getProvider() === 'meck_layouts') {
        $this->checkColor($row['layout_settings'], $findings, $location);
      }
      $components = [];
      foreach ($row['components'] as $index => $component) {
        $plugin = $component['configuration']['id'] ?? NULL;
        $region = $component['region'] ?? NULL;
        if (!is_string($plugin) || !is_string($region) || !is_int($component['weight'] ?? NULL)
          || !is_array($component['additional'] ?? NULL)) {
          throw new \InvalidArgumentException('Invalid block placement data.');
        }
        $location = ['section' => $delta, 'block' => $index, 'plugin' => $plugin];
        if (!$this->blocks->hasDefinition($plugin)) {
          $findings[] = ['code' => 'missing_block', 'id' => $plugin] + $location;
          continue;
        }
        if (!in_array($region, $definition->getRegionNames(), TRUE)) {
          $findings[] = ['code' => 'missing_region', 'id' => $region] + $location;
          continue;
        }
        $config = &$component['configuration'];
        unset($config['block_serialized'], $config['block_revision_id']);
        if (str_starts_with($plugin, 'inline_block:')) {
          $payload = $component['inline'] ?? NULL;
          if (!is_array($payload)) {
            $findings[] = ['code' => 'missing_inline_content'] + $location;
            unset($config);
            continue;
          }
          $details = [];
          $block = $this->inline->preview(substr($plugin, strlen('inline_block:')), $payload, $details);
          foreach ($details as $finding) {
            $findings[] = $finding + $location;
          }
          if ($block === NULL) {
            unset($config);
            continue;
          }
          // Core receives only a newly constructed local entity serialization.
          $config['block_serialized'] = serialize($block);
        }
        unset($config, $component['inline']);
        if (isset($component['additional'][self::BLOCK_STYLE])) {
          if (!is_array($component['additional'][self::BLOCK_STYLE])) {
            throw new \InvalidArgumentException('Invalid block style settings.');
          }
          $this->checkColor($component['additional'][self::BLOCK_STYLE], $findings, $location);
        }
        $component['uuid'] = $this->uuid->generate();
        $components[] = $component;
      }
      $row['components'] = $components;
      $sections[$delta] = Section::fromArray($row);
    }
    return ['sections' => $sections, 'findings' => $findings];
  }

  /**
   * Revalidates the file and appends to the draft supplied by the caller.
   */
  public function apply(string $raw, SectionListInterface $draft): array {
    $preview = $this->preview($raw);
    foreach ($preview['sections'] as $section) {
      $draft->appendSection($section);
    }
    return $preview;
  }

  private function checkColor(array &$settings, array &$findings, array $location): void {
    $color = $settings['bg_color'] ?? '';
    if ($color === '') {
      return;
    }
    if (!is_string($color)) {
      throw new \InvalidArgumentException('Invalid background color.');
    }
    $hex = $this->palette->hex($color);
    if ($hex === NULL || SectionSettings::textOn($hex) === NULL) {
      $findings[] = ['code' => 'unavailable_color', 'id' => $color] + $location;
      $settings['bg_color'] = '';
    }
  }

}
