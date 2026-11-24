<?php

namespace Drupal\lb_plus\Event;

use Drupal\Component\EventDispatcher\Event;

/**
 * An event for preparing section tool indicators.
 */
class SectionToolIndicatorEvent extends Event {

  private array $build;
  private array $buttons;
  private int $sectionDelta;
  private string $storageId;
  private string $storageType;
  private string $section_uuid;
  private ?string $layoutBlockUuid;

  /**
   * Constructs a SectionToolIndicatorEvent.
   *
   * @param array $build
   *   The current section build.
   * @param string $storage_type
   *   The storage type.
   * @param string $storage_id
   *   The storage ID.
   * @param int $section_delta
   *   The section delta.
   * @param string $section_uuid
   *   The section UUID.
   * @param string|null $layout_block_uuid
   *   The UUID of the parent layout block, if in a nested context.
   */
  public function __construct(array $build, string $storage_type, string $storage_id, int $section_delta, string $section_uuid, ?string $layout_block_uuid = NULL) {
    $this->layoutBlockUuid = $layout_block_uuid;
    $this->sectionDelta = $section_delta;
    $this->section_uuid = $section_uuid;
    $this->storageType = $storage_type;
    $this->storageId = $storage_id;
    $this->build = $build;
  }

  /**
   * Get build.
   *
   * @return array
   *   Get the current section build.
   */
  public function getBuild(): array {
    return $this->build;
  }

  public function setBuild(array $build): void {
    $this->build = $build;
  }

  /**
   * Get buttons.
   *
   * @return array
   *   A render array of buttons.
   */
  public function getButtons(): array {
    return $this->buttons;
  }

  /**
   * Set buttons.
   *
   * @param array $buttons
   *   A render array of buttons.
   */
  public function setButtons(array $buttons): void {
    $this->buttons = $buttons;
  }

  /**
   * Get storage type.
   *
   * @return string
   *   The storage type.
   */
  public function getStorageType(): string {
    return $this->storageType;
  }

  /**
   * Get storage ID.
   *
   * @return string
   *   The storage ID.
   */
  public function getStorageId(): string {
    return $this->storageId;
  }

  /**
   * Gets the parent layout block UUID.
   *
   * @return string|null
   *   The UUID of the parent layout block if in a nested context, or NULL.
   */
  public function getLayoutBlockUuid(): ?string {
    return $this->layoutBlockUuid;
  }

  /**
   * Checks if this section is within a nested layout.
   *
   * @return bool
   *   TRUE if the section is inside a layout block.
   */
  public function isNested(): bool {
    return $this->layoutBlockUuid !== NULL;
  }

  public function getSectionDelta(): int {
    return $this->sectionDelta;
  }

  public function getSectionUuid(): string {
    return $this->section_uuid;
  }

}
