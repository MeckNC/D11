<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Unit\Event;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\lb_plus\Event\BlockToolIndicatorEvent;

/**
 * Unit tests for BlockToolIndicatorEvent.
 */
#[CoversClass(BlockToolIndicatorEvent::class)]
#[Group('lb_plus')]
class BlockToolIndicatorEventTest extends UnitTestCase {

  /**
   * Tests that constructor sets all properties correctly.
   */
  public function testConstructorSetsAllProperties(): void {
    $build = ['#markup' => 'test'];
    $storageType = 'overrides';
    $storageId = 'node.1.default';
    $sectionDelta = 2;
    $region = 'content';
    $uuid = 'block-uuid-123';
    $isLayoutBlock = TRUE;
    $layoutBlockUuid = 'layout-block-uuid';

    $event = new BlockToolIndicatorEvent(
      $build,
      $storageType,
      $storageId,
      $sectionDelta,
      $region,
      $uuid,
      $isLayoutBlock,
      $layoutBlockUuid
    );

    $this->assertSame($build, $event->getBuild());
    $this->assertSame($storageType, $event->getStorageType());
    $this->assertSame($storageId, $event->getStorageId());
    $this->assertSame($sectionDelta, $event->getSectionDelta());
    $this->assertSame($region, $event->getRegion());
    $this->assertSame($uuid, $event->getUuid());
    $this->assertTrue($event->isIsLayoutBlock());
    $this->assertSame($layoutBlockUuid, $event->getLayoutBlockUuid());
  }

  /**
   * Tests that constructor handles null optional parameters.
   */
  public function testConstructorWithNullOptionalParameters(): void {
    $event = new BlockToolIndicatorEvent(
      [],
      'overrides',
      'node.1.default',
      0,
      'content',
      'block-uuid',
      FALSE
    );

    $this->assertNull($event->getLayoutBlockUuid());
    $this->assertFalse($event->isIsLayoutBlock());
  }

  /**
   * Tests that setBuild updates the build array.
   */
  public function testSetBuild(): void {
    $event = new BlockToolIndicatorEvent([], 'overrides', 'test', 0, 'content', 'uuid', FALSE);

    $newBuild = ['#markup' => 'updated'];
    $event->setBuild($newBuild);

    $this->assertSame($newBuild, $event->getBuild());
  }

  /**
   * Tests isNested based on layoutBlockUuid presence.
   */
  public function testIsNested(): void {
    $nested = new BlockToolIndicatorEvent(
      [],
      'overrides',
      'test',
      0,
      'content',
      'block-uuid',
      FALSE,
      'layout-block-uuid'
    );
    $this->assertTrue($nested->isNested());

    $root = new BlockToolIndicatorEvent([], 'overrides', 'test', 0, 'content', 'uuid', FALSE);
    $this->assertFalse($root->isNested());
  }

  /**
   * Tests a nested layout block scenario.
   *
   * When a block IS a layout block (isLayoutBlock=true), the layoutBlockUuid
   * typically refers to an outer parent. If this IS the root layout block,
   * layoutBlockUuid would be null.
   */
  public function testLayoutBlockInNestedContext(): void {
    // A layout block that is itself nested inside another layout block.
    $event = new BlockToolIndicatorEvent(
      [],
      'overrides',
      'test',
      0,
      'content',
      'inner-layout-block-uuid',
      TRUE,
      'outer-layout-block-uuid'
    );

    $this->assertTrue($event->isIsLayoutBlock());
    $this->assertTrue($event->isNested());
    $this->assertSame('outer-layout-block-uuid', $event->getLayoutBlockUuid());
    $this->assertSame('inner-layout-block-uuid', $event->getUuid());
  }

  /**
   * Tests a root-level layout block scenario.
   */
  public function testLayoutBlockAtRootLevel(): void {
    // A layout block at the root level (not nested).
    $event = new BlockToolIndicatorEvent(
      [],
      'overrides',
      'test',
      0,
      'content',
      'layout-block-uuid',
      TRUE
    );

    $this->assertTrue($event->isIsLayoutBlock());
    $this->assertFalse($event->isNested());
    $this->assertNull($event->getLayoutBlockUuid());
  }

}
