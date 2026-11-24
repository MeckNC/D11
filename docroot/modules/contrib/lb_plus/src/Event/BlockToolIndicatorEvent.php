<?php

namespace Drupal\lb_plus\Event;

use Drupal\Component\EventDispatcher\Event;

/**
 * An event for preparing block tool indicators.
 */
class BlockToolIndicatorEvent extends Event {

  private array $build;
  private string $uuid;
  private string $region;
  private string $storageId;
  private int $sectionDelta;
  private string $storageType;
  private bool $is_layout_block;
  private ?string $layoutBlockUuid;

  /**
   * Constructs a BlockToolIndicatorEvent.
   *
   * @param array $build
   *   The current section build.
   * @param string $storage_type
   *   The storage type.
   * @param string $storage_id
   *   The storage ID.
   * @param int $section_delta
   *   The section delta.
   * @param string $region
   *   The region name.
   * @param string $uuid
   *   The block component UUID.
   * @param bool $is_layout_block
   *   Whether this is a layout block.
   * @param string|null $layout_block_uuid
   *   The UUID of the parent layout block, if in a nested context.
   */
  public function __construct(array $build, string $storage_type, string $storage_id, int $section_delta, string $region, string $uuid, bool $is_layout_block, ?string $layout_block_uuid = NULL) {
    $this->layoutBlockUuid = $layout_block_uuid;
    $this->is_layout_block = $is_layout_block;
    $this->sectionDelta = $section_delta;
    $this->storageType = $storage_type;
    $this->storageId = $storage_id;
    $this->region = $region;
    $this->build = $build;
    $this->uuid = $uuid;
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
   * Checks if this block is within a nested layout.
   *
   * @return bool
   *   TRUE if the block is inside a layout block.
   */
  public function isNested(): bool {
    return $this->layoutBlockUuid !== NULL;
  }

  public function getSectionDelta(): int {
    return $this->sectionDelta;
  }

  public function getUuid(): string {
    return $this->uuid;
  }

  public function isIsLayoutBlock(): bool {
    return $this->is_layout_block;
  }

  public function getRegion(): string {
    return $this->region;
  }

}
