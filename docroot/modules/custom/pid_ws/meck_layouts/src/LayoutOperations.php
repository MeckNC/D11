<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionListInterface;

/**
 * Section actions on plain Layout Builder data (duplicate, move, insert).
 *
 * Nothing here knows Layout Builder Plus: the adapter (LbPlus\*) calls these
 * and saves the tempstore. A later core-screen adapter for Drupal 12 can
 * reuse them unchanged. Layout Builder Plus keeps a section UUID in the
 * section's third-party settings (lb_plus/uuid); a copy gets a new one so
 * no two sections share it.
 */
final class LayoutOperations {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly UuidInterface $uuid,
    private readonly LayoutPluginManagerInterface $layouts,
  ) {}

  /**
   * Puts a copy of a section right below it. Returns the copy's delta.
   */
  public function duplicateSection(SectionListInterface $list, int $delta): int {
    $this->assertDelta($list, $delta);
    $list->insertSection($delta + 1, $this->copySection($list->getSection($delta)));
    return $delta + 1;
  }

  /**
   * Moves a section one place up (-1) or down (+1). Returns its new delta.
   *
   * @throws \InvalidArgumentException
   *   When the section is already first (up) or last (down).
   */
  public function moveSection(SectionListInterface $list, int $delta, int $offset): int {
    $this->assertDelta($list, $delta);
    $target = $delta + ($offset < 0 ? -1 : 1);
    if ($target < 0 || $target >= $list->count()) {
      throw new \InvalidArgumentException($offset < 0 ? 'The section is already first.' : 'The section is already last.');
    }
    return $this->moveSectionTo($list, $delta, $target);
  }

  /**
   * Moves a section to its final zero-based position.
   */
  public function moveSectionTo(SectionListInterface $list, int $delta, int $target): int {
    $this->assertDelta($list, $delta);
    $this->assertDelta($list, $target);
    if ($delta !== $target) {
      $section = $list->getSection($delta);
      $list->removeSection($delta);
      $list->insertSection($target, $section);
    }
    return $target;
  }

  /**
   * A deep copy: same layout and settings, every block with a new UUID.
   *
   * Block padding and background (the "meck_layouts" additional property)
   * come along. Inline (one-off) blocks become their own new, unsaved
   * content block, so the copy never shares content with the original.
   */
  public function copySection(Section $section): Section {
    $copy = clone $section;
    if ($copy->getThirdPartySetting('lb_plus', 'uuid') !== NULL) {
      $copy->setThirdPartySetting('lb_plus', 'uuid', $this->uuid->generate());
    }
    foreach ($section->getComponents() as $uuid => $component) {
      $copy->insertAfterComponent($uuid, $this->copyComponent($component));
      $copy->removeComponent($uuid);
    }
    return $copy;
  }

  /**
   * A copy of one block placement with a new UUID.
   */
  public function copyComponent(SectionComponent $component): SectionComponent {
    $array = $component->toArray();
    $configuration = $array['configuration'];
    if (str_starts_with((string) ($configuration['id'] ?? ''), 'inline_block:')) {
      $block = NULL;
      if (!empty($configuration['block_serialized'])) {
        // The same unserialize core's InlineBlock::getEntity() does on its
        // own tempstore data.
        $block = unserialize($configuration['block_serialized']);
      }
      elseif (!empty($configuration['block_revision_id'])) {
        $block = $this->entityTypeManager->getStorage('block_content')->loadRevision($configuration['block_revision_id']);
      }
      if (is_object($block) && method_exists($block, 'createDuplicate')) {
        $configuration['block_serialized'] = serialize($block->createDuplicate());
        unset($configuration['block_revision_id'], $configuration['block_id']);
      }
    }
    $copy = new SectionComponent($this->uuid->generate(), $array['region'], $configuration, $array['additional'] ?? []);
    $copy->setWeight((int) $array['weight']);
    return $copy;
  }

  /**
   * Inserts sections at a delta (NULL appends), each with a new lb_plus UUID.
   *
   * @param \Drupal\layout_builder\Section[] $sections
   *   The sections, in order.
   */
  public function insertSections(SectionListInterface $list, array $sections, ?int $delta = NULL): void {
    $delta = $delta === NULL ? $list->count() : max(0, min($delta, $list->count()));
    foreach (array_values($sections) as $i => $section) {
      $section->setThirdPartySetting('lb_plus', 'uuid', $this->uuid->generate());
      $list->insertSection($delta + $i, $section);
    }
  }

  /**
   * "Section 2: Two columns 67/33" (the split only when it is not the first).
   */
  public function sectionLabel(Section $section, int $delta): TranslatableMarkup {
    return new TranslatableMarkup('Section @n: @layout', [
      '@n' => $delta + 1,
      '@layout' => $this->layoutLabel($section->getLayoutId(), $section->getLayoutSettings()),
    ]);
  }

  /**
   * "Two columns 67/33", "Full width", or the layout's own label.
   */
  public function layoutLabel(string $layout_id, array $settings): string {
    $definition = $this->layouts->getDefinition($layout_id, FALSE);
    if ($definition === NULL) {
      return $layout_id;
    }
    $label = (string) $definition->getLabel();
    $kind = (string) ($definition->get('meck_kind') ?? '');
    if ($definition->getProvider() !== 'meck_layouts' || !isset(SectionSettings::KINDS[$kind])) {
      return $label;
    }
    $label = preg_replace('/^Meck: /', '', $label);
    $columns = $settings['columns'] ?? NULL;
    if (isset(SectionSettings::COLUMNS[$kind]) && is_string($columns) && $columns !== SectionSettings::COLUMNS[$kind][0]
      && in_array($columns, SectionSettings::COLUMNS[$kind], TRUE)) {
      $label .= ' ' . $columns;
    }
    return $label;
  }

  private function assertDelta(SectionListInterface $list, int $delta): void {
    if ($delta < 0 || $delta >= $list->count()) {
      throw new \InvalidArgumentException('The section is no longer in the layout.');
    }
  }

}
