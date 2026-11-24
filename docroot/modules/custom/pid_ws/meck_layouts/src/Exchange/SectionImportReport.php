<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\Exchange;

use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\layout_builder\Section;
use Drupal\meck_colors\Palette;
use Drupal\meck_layouts\ApText;
use Drupal\meck_layouts\SectionSettings;
use Drupal\meck_layouts\Spacing;
use Drupal\meck_layouts\SpacingOptions;

/**
 * Turns SectionExchange::preview() into the rows of the import preview.
 *
 * Status, item, details, as on the approved editor mockup: "Add" for each
 * section and the blocks, "Matched" for images, terms, pages and colors
 * found on this site, "Missing" for what was not found (listed, never
 * dropped silently) and "Skipped" for blocks or sections this site cannot
 * take. Nothing here changes the site.
 */
final class SectionImportReport {

  use StringTranslationTrait;

  public const ADD = 'add';
  public const MATCHED = 'matched';
  public const MISSING = 'missing';
  public const SKIPPED = 'skipped';

  public function __construct(
    private readonly Spacing $spacing,
    private readonly LayoutPluginManagerInterface $layouts,
    private readonly BlockManagerInterface $blocks,
    private readonly Palette $palette,
    private readonly ?EntityTypeManagerInterface $entityTypeManager = NULL,
  ) {}

  /**
   * The status label shown in the pill.
   */
  public function statusLabel(string $status, int $blocks = 0): string {
    return match ($status) {
      self::ADD => $blocks > 0
        ? (string) $this->t('Add, @blocks', ['@blocks' => ApText::count($blocks, $this->t('block'), $this->t('blocks'))])
        : (string) $this->t('Add'),
      self::MATCHED => (string) $this->t('Matched'),
      self::MISSING => (string) $this->t('Missing'),
      default => (string) $this->t('Skipped'),
    };
  }

  /**
   * "Meck Layouts 2.0.0 export from www, Nov. 22, 2026, 9:58 a.m. Two
   * sections, seven blocks."
   */
  public function fileSummary(array $data, string $timezone): string {
    $sections = is_array($data['sections'] ?? NULL) ? $data['sections'] : [];
    $blocks = 0;
    foreach ($sections as $row) {
      $blocks += is_array($row['components'] ?? NULL) ? count($row['components']) : 0;
    }
    $parts = [];
    $version = is_string($data['module_version'] ?? NULL) && $data['module_version'] !== '' ? ' ' . $data['module_version'] : '';
    $from = is_string($data['site_name'] ?? NULL) && $data['site_name'] !== '' ? $data['site_name'] : NULL;
    $when = NULL;
    if (is_string($data['exported'] ?? NULL) && ($time = strtotime($data['exported'])) !== FALSE) {
      $when = ApText::date($time, $timezone);
    }
    $head = 'Meck Layouts' . $version . ' ' . (string) $this->t('export');
    if ($from !== NULL) {
      $head .= ' ' . (string) $this->t('from @site', ['@site' => $from]);
    }
    if ($when !== NULL) {
      $head .= ', ' . $when;
    }
    $parts[] = rtrim($head, '.') . '.';
    $parts[] = ApText::ucfirst(ApText::count(count($sections), $this->t('section'), $this->t('sections')))
      . ', ' . ApText::count($blocks, $this->t('block'), $this->t('blocks')) . '.';
    return implode(' ', $parts);
  }

  /**
   * The preview rows: [status, item, details, blocks], in the mockup order.
   *
   * @param array $preview
   *   SectionExchange::preview(): sections keyed by file delta, findings.
   * @param array $data
   *   The decoded file (for names of things that are not on this site).
   */
  public function rows(array $preview, array $data): array {
    $rows = [];
    $file_sections = is_array($data['sections'] ?? NULL) ? $data['sections'] : [];
    $findings = $preview['findings'] ?? [];
    $added_blocks = [];
    /** @var \Drupal\layout_builder\Section $section */
    foreach ($preview['sections'] ?? [] as $section) {
      $rows[] = $this->row(self::ADD, (string) $this->t('Section: @name', ['@name' => $this->layoutName($section)]), $this->sectionDetails($section));
      foreach ($section->getComponents() as $component) {
        $added_blocks[] = $this->blockName((string) ($component->get('configuration')['id'] ?? ''), $component->get('configuration'));
      }
    }
    if ($added_blocks) {
      $counts = array_count_values($added_blocks);
      $names = [];
      foreach ($counts as $name => $n) {
        $names[] = ApText::number($n) . ' ' . $name;
      }
      $row = $this->row(self::ADD, ApText::ucfirst(implode(', ', $names)), (string) $this->t('New copies with new IDs; one-off blocks copied, not shared'));
      $row['blocks'] = count($added_blocks);
      $rows[] = $row;
    }

    // Matched references, grouped like the mockup ("Two images", "Term: ...").
    $matched = array_values(array_filter($findings, static fn(array $f): bool => $f['code'] === 'matched_reference'));
    $media = array_values(array_filter($matched, static fn(array $f): bool => $f['type'] === 'media'));
    if ($media) {
      $via = array_values(array_unique(array_column($media, 'via')));
      $rows[] = $this->row(self::MATCHED,
        ApText::ucfirst(ApText::count(count(array_unique(array_column($media, 'id'))), $this->t('image'), $this->t('images'))),
        $via === ['dam'] ? (string) $this->t('Found by Acquia DAM asset ID') : ($via === ['id'] ? (string) $this->t('Found by ID') : (string) $this->t('Found by Acquia DAM asset ID or ID')));
    }
    $seen = [];
    foreach ($matched as $f) {
      if ($f['type'] === 'media' || isset($seen[$f['type'] . ':' . $f['id']])) {
        continue;
      }
      $seen[$f['type'] . ':' . $f['id']] = TRUE;
      $rows[] = $this->row(self::MATCHED, $this->typeName($f['type']) . ': ' . $this->entityLabel($f['type'], $f['id']), (string) $this->t('Found by ID'));
    }

    // Colors: every color in the file, checked against this site's palette.
    $colors = $this->fileColors($file_sections);
    if ($colors) {
      $unavailable = array_unique(array_column(array_filter($findings, static fn(array $f): bool => $f['code'] === 'unavailable_color'), 'id'));
      $n = count($colors);
      $ok = $n - count(array_intersect($colors, $unavailable));
      // Colors that are not here are listed one by one as Missing below.
      if ($ok > 0) {
        $rows[] = $this->row(self::MATCHED, (string) $this->t('Colors'), match (TRUE) {
          $n === 1 => (string) $this->t('The color exists on this site'),
          $ok === $n => (string) $this->t('All @n colors and tints exist on this site', ['@n' => ApText::number($n)]),
          default => (string) $this->t('@ok of @n colors and tints exist on this site', ['@ok' => ApText::ucfirst(ApText::number($ok)), '@n' => ApText::number($n)]),
        });
      }
    }

    foreach ($findings as $f) {
      $block = $this->fileBlockName($file_sections, $f);
      switch ($f['code']) {
        case 'missing_reference':
          $rows[] = $this->row(self::MISSING, $this->missingName($f), $f['type'] === 'media' && !empty($f['asset'])
            ? (string) $this->t('DAM asset not found on this site. The block is added without the image.')
            : (string) $this->t('Not found on this site. The block is added without it.'));
          break;

        case 'unavailable_color':
          $rows[] = $this->row(self::MISSING, (string) $this->t('Color: @ref', ['@ref' => $f['id']]), isset($f['block'])
            ? (string) $this->t('Not in this site’s Meck colors, or text can’t reach 4.5:1 on it. The block is added with no background.')
            : (string) $this->t('Not in this site’s Meck colors, or text can’t reach 4.5:1 on it. The section is added with no background.'));
          break;

        case 'missing_block':
          $provider = $this->fileBlockProvider($file_sections, $f);
          $rows[] = $this->row(self::SKIPPED, $block, $provider !== ''
            ? (string) $this->t('The @module module isn’t installed on this site.', ['@module' => $provider])
            : (string) $this->t('This kind of block isn’t on this site.'));
          break;

        case 'missing_layout':
          $rows[] = $this->row(self::SKIPPED, (string) $this->t('Section: @id', ['@id' => $f['id']]), (string) $this->t('This section layout isn’t on this site. Its blocks are skipped too.'));
          break;

        case 'missing_region':
          $rows[] = $this->row(self::SKIPPED, $block, (string) $this->t('The section has no @region region on this site.', ['@region' => $f['id']]));
          break;

        case 'missing_inline_content':
          $rows[] = $this->row(self::SKIPPED, $block, (string) $this->t('The file has no content for this one-off block.'));
          break;

        case 'missing_field':
          $rows[] = $this->row(self::SKIPPED, $block, (string) $this->t('The @field field isn’t on this block type on this site.', ['@field' => $f['field']]));
          break;

        case 'unavailable_text_format':
          $rows[] = $this->row(self::SKIPPED, $block, (string) $this->t('Its text format isn’t available to you on this site.'));
          break;

        case 'invalid_block_field':
          $rows[] = $this->row(self::SKIPPED, $block, (string) $this->t('Its content doesn’t pass this site’s checks: @message', ['@message' => $f['message'] ?? '']));
          break;
      }
    }
    return $rows;
  }

  /**
   * One row.
   */
  private function row(string $status, string $item, string $details): array {
    return ['status' => $status, 'item' => $item, 'details' => $details, 'blocks' => 0];
  }

  /**
   * "Full width", "Two columns 67/33" (the same names as the section bar).
   */
  public function layoutName(Section $section): string {
    $definition = $this->layouts->getDefinition($section->getLayoutId(), FALSE);
    if ($definition === NULL) {
      return $section->getLayoutId();
    }
    $label = preg_replace('/^Meck: /', '', (string) $definition->getLabel());
    $kind = (string) ($definition->get('meck_kind') ?? '');
    $columns = $section->getLayoutSettings()['columns'] ?? NULL;
    if (isset(SectionSettings::COLUMNS[$kind]) && is_string($columns) && $columns !== SectionSettings::COLUMNS[$kind][0]) {
      $label .= ' ' . $columns;
    }
    return $label;
  }

  /**
   * "County Blue #283E79 · Outer None · Inner Extra large (120px/72px)".
   */
  public function sectionDetails(Section $section): string {
    $definition = $this->layouts->getDefinition($section->getLayoutId(), FALSE);
    if ($definition === NULL || $definition->getProvider() !== 'meck_layouts') {
      return '';
    }
    $s = SectionSettings::normalize((string) ($definition->get('meck_kind') ?? 'one_column'), $section->getLayoutSettings());
    $values = $this->spacing->values();
    $parts = [];
    $parts[] = $s['bg_color'] !== '' ? $this->colorName($s['bg_color']) : (string) $this->t('No background');
    $parts[] = (string) $this->t('Outer @size', ['@size' => $this->sizeText($values, 'section_outer', $s['spacing_outer'])]);
    $parts[] = (string) $this->t('Inner @size', ['@size' => $this->sizeText($values, 'section_inner', $s['spacing_inner'])]);
    return implode(' · ', $parts);
  }

  /**
   * "None" or "Extra large (120px/72px)".
   */
  private function sizeText(array $values, string $scale, string $size): string {
    $name = (string) SpacingOptions::sizeLabel($size);
    $pair = SpacingOptions::pair($values, $scale, $size);
    return $size === 'remove' || $pair === '' ? $name : $name . ' (' . $pair . ')';
  }

  /**
   * "Amber light 5 #F5D59D".
   */
  private function colorName(string $ref): string {
    $resolved = $this->palette->resolve($ref);
    return $resolved ? $resolved['label'] . ' ' . strtoupper((string) $resolved['hex']) : $ref;
  }

  /**
   * The block's name on this site (its admin label), else the file's label.
   */
  private function blockName(string $plugin, array $configuration): string {
    $definition = $this->blocks->getDefinition($plugin, FALSE);
    $label = is_array($definition) ? (string) ($definition['admin_label'] ?? '') : '';
    if ($label === '' && is_string($configuration['label'] ?? NULL)) {
      $label = $configuration['label'];
    }
    return $label !== '' ? $label : $plugin;
  }

  /**
   * "Road closures block": the name in the file for a block that is skipped.
   */
  private function fileBlockName(array $file_sections, array $f): string {
    if (!isset($f['block'])) {
      return '';
    }
    $config = $file_sections[$f['section']]['components'][$f['block']]['configuration'] ?? [];
    $label = is_string($config['label'] ?? NULL) && $config['label'] !== '' ? $config['label'] : (string) ($f['plugin'] ?? '');
    return (string) $this->t('@label block', ['@label' => $label]);
  }

  private function fileBlockProvider(array $file_sections, array $f): string {
    $config = $file_sections[$f['section']]['components'][$f['block']]['configuration'] ?? [];
    return is_string($config['provider'] ?? NULL) ? $config['provider'] : '';
  }

  /**
   * Every distinct background in the file (sections and blocks).
   *
   * @return string[]
   */
  private function fileColors(array $file_sections): array {
    $colors = [];
    foreach ($file_sections as $row) {
      $bg = $row['layout_settings']['bg_color'] ?? '';
      if (is_string($bg) && $bg !== '') {
        $colors[] = $bg;
      }
      foreach ((array) ($row['components'] ?? []) as $component) {
        $bg = $component['additional'][SectionExchange::BLOCK_STYLE]['bg_color'] ?? '';
        if (is_string($bg) && $bg !== '') {
          $colors[] = $bg;
        }
      }
    }
    return array_values(array_unique($colors));
  }

  private function typeName(string $type): string {
    return match ($type) {
      'media' => (string) $this->t('Image'),
      'taxonomy_term' => (string) $this->t('Term'),
      'node' => (string) $this->t('Page'),
      default => $type,
    };
  }

  private function entityLabel(string $type, mixed $id): string {
    try {
      $entity = $this->entityTypeManager?->getStorage($type)->load($id);
    }
    catch (\Throwable) {
      $entity = NULL;
    }
    return $entity ? (string) $entity->label() : (string) $id;
  }

  /**
   * "Image: DAM asset 4f2c..." or "Term ID 12".
   */
  private function missingName(array $f): string {
    if ($f['type'] === 'media' && !empty($f['asset'])) {
      return (string) $this->t('Image: DAM asset @asset', ['@asset' => $f['asset']]);
    }
    return (string) $this->t('@type ID @id', ['@type' => $this->typeName((string) $f['type']), '@id' => (string) $f['id']]);
  }

}
