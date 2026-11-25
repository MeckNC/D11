<?php

namespace Drupal\Tests\acquia_dam\Kernel\Element;

use Drupal\acquia_dam\Element\FocalPoint;
use Drupal\Core\Form\FormState;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the acquia_dam_focal_point element.
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
class FocalPointElementTest extends AcquiaDamKernelTestBase {

  /**
   * Runs the element's position validator and returns the raised errors.
   *
   * @param string $value
   *   Raw textfield value.
   *
   * @return array
   *   Validation errors keyed by element name.
   */
  protected function validate(string $value): array {
    $form_state = new FormState();
    $element = [
      '#name' => 'focal_point',
      '#parents' => ['focal_points', 'test', 'focal_point'],
      '#value' => $value,
    ];
    FocalPoint::validatePosition($element, $form_state);
    return $form_state->getErrors();
  }

  /**
   * Tests valid focal point values pass validation.
   */
  public function testValidPositions(): void {
    self::assertSame([], $this->validate('25,75'));
    self::assertSame([], $this->validate('0,0'));
    self::assertSame([], $this->validate('100,100'));
    // Empty is legitimate: the submit handler applies the default position.
    self::assertSame([], $this->validate(''));
  }

  /**
   * Tests malformed input raises a validation error instead of a silent crop.
   */
  public function testMalformedPositions(): void {
    // Would silently become (0,0) via intval().
    self::assertNotSame([], $this->validate('abc,def'));
    // Would be truncated to (50,91) by the explode limit in updateCrop().
    self::assertNotSame([], $this->validate('50,91,99'));
    self::assertNotSame([], $this->validate('50'));
    self::assertNotSame([], $this->validate('50;75'));
  }

  /**
   * Tests out-of-range offsets raise a validation error.
   */
  public function testOutOfRangePositions(): void {
    self::assertNotSame([], $this->validate('150,50'));
    self::assertNotSame([], $this->validate('50,101'));
    self::assertNotSame([], $this->validate('-5,50'));
  }

}
