<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Unit\Event;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\lb_plus\Event\SectionToolIndicatorEvent;

/**
 * Unit tests for SectionToolIndicatorEvent.
 */
#[CoversClass(SectionToolIndicatorEvent::class)]
#[Group('lb_plus')]
class SectionToolIndicatorEventTest extends UnitTestCase {

  /**
   * Tests that constructor sets all properties correctly.
   */
  public function testConstructorSetsAllProperties(): void {
    $build = ['#markup' => 'test'];
    $storageType = 'overrides';
    $storageId = 'node.1.default';
    $sectionDelta = 2;
    $sectionUuid = 'section-uuid-123';
    $layoutBlockUuid = 'layout-block-uuid';

    $event = new SectionToolIndicatorEvent(
      $build,
      $storageType,
      $storageId,
      $sectionDelta,
      $sectionUuid,
      $layoutBlockUuid
    );

    $this->assertSame($build, $event->getBuild());
    $this->assertSame($storageType, $event->getStorageType());
    $this->assertSame($storageId, $event->getStorageId());
    $this->assertSame($sectionDelta, $event->getSectionDelta());
    $this->assertSame($sectionUuid, $event->getSectionUuid());
    $this->assertSame($layoutBlockUuid, $event->getLayoutBlockUuid());
  }

  /**
   * Tests that constructor handles null optional parameters.
   */
  public function testConstructorWithNullOptionalParameters(): void {
    $event = new SectionToolIndicatorEvent(
      [],
      'overrides',
      'node.1.default',
      0,
      'section-uuid'
    );

    $this->assertNull($event->getLayoutBlockUuid());
  }

  /**
   * Tests that setBuild updates the build array.
   */
  public function testSetBuild(): void {
    $event = new SectionToolIndicatorEvent([], 'overrides', 'test', 0, 'uuid');

    $newBuild = ['#markup' => 'updated'];
    $event->setBuild($newBuild);

    $this->assertSame($newBuild, $event->getBuild());
  }

  /**
   * Tests that setButtons and getButtons work correctly.
   */
  public function testSetAndGetButtons(): void {
    $event = new SectionToolIndicatorEvent([], 'overrides', 'test', 0, 'uuid');

    $buttons = [
      'edit' => ['#markup' => 'Edit'],
      'delete' => ['#markup' => 'Delete'],
    ];
    $event->setButtons($buttons);

    $this->assertSame($buttons, $event->getButtons());
  }

  /**
   * Tests isNested based on layoutBlockUuid presence.
   */
  public function testIsNested(): void {
    $nested = new SectionToolIndicatorEvent(
      [],
      'overrides',
      'test',
      0,
      'section-uuid',
      'layout-block-uuid'
    );
    $this->assertTrue($nested->isNested());

    $root = new SectionToolIndicatorEvent([], 'overrides', 'test', 0, 'section-uuid');
    $this->assertFalse($root->isNested());
  }

}
