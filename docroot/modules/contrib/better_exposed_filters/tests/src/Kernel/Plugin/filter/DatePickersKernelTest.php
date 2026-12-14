<?php

declare(strict_types=1);

namespace Drupal\Tests\better_exposed_filters\Kernel\Plugin\filter;

use Drupal\Core\Form\FormState;
use Drupal\better_exposed_filters\Plugin\better_exposed_filters\filter\DateFilterWidgetBase;
use Drupal\better_exposed_filters\Plugin\better_exposed_filters\filter\DatePickers;
use Drupal\Tests\better_exposed_filters\Kernel\BetterExposedFiltersKernelTestBase;
use Drupal\views\Plugin\views\filter\FilterPluginBase;
use Drupal\views\ViewExecutable;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the DatePickers filter widget.
 *
 * @see \Drupal\better_exposed_filters\Plugin\better_exposed_filters\filter\DatePickers
 */
#[Group('better_exposed_filters')]
#[RunTestsInSeparateProcesses]
class DatePickersKernelTest extends BetterExposedFiltersKernelTestBase {

  /**
   * {@inheritdoc}
   */
  public static $testViews = ['bef_test'];

  /**
   * Returns a base filter config for the node created date.
   *
   * @param array $overrides
   *   Values to merge into the base config.
   *
   * @return array
   *   Filter config array.
   */
  private function baseFilterConfig(array $overrides = []): array {
    return array_merge([
      'id' => 'created',
      'table' => 'node_field_data',
      'field' => 'created',
      'plugin_id' => 'date',
      'exposed' => TRUE,
      'expose' => ['identifier' => 'created'],
    ], $overrides);
  }

  /**
   * Saves a filter and BEF plugin to the view and returns it uninitialized.
   *
   * @param array $filter_config
   *   Filter config to inject into the view display.
   *
   * @return \Drupal\views\ViewExecutable
   *   Uninitialized view ready for getExposedFormRenderArray().
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  private function viewWithBef(array $filter_config): ViewExecutable {
    $view = Views::getView('bef_test');
    $display = &$view->storage->getDisplay('default');
    $display['display_options']['filters']['created'] = $filter_config;
    $view->storage->save();

    $this->setBetterExposedOptions($view, [
      'filter' => [
        'created' => ['plugin_id' => 'bef_datepicker'],
      ],
    ]);

    return Views::getView('bef_test');
  }

  /**
   * Saves a filter to the view and returns a fully initialized view.
   *
   * @param array $filter_config
   *   Filter config to inject into the view display.
   *
   * @return \Drupal\views\ViewExecutable
   *   Initialized view with handlers loaded.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  private function initializedViewWithFilter(array $filter_config): ViewExecutable {
    $view = Views::getView('bef_test');
    $display = &$view->storage->getDisplay('default');
    $display['display_options']['filters']['created'] = $filter_config;
    $view->storage->save();

    $view = Views::getView('bef_test');
    $view->initDisplay();
    $view->initHandlers();
    return $view;
  }

  /**
   * Locates the date element, handling Views wrapper nesting.
   *
   * @param array $output
   *   Exposed form render array.
   *
   * @return array
   *   The date filter element.
   */
  private function findElement(array $output): array {
    $id = 'created';
    $wrapper = $id . '_wrapper';
    if (isset($output[$wrapper][$wrapper][$id])) {
      return $output[$wrapper][$wrapper][$id];
    }
    if (isset($output[$wrapper][$id])) {
      return $output[$wrapper][$id];
    }
    if (isset($output[$id])) {
      return $output[$id];
    }
    $this->fail("Could not find element for '$id' in the exposed form output.");
  }

  /**
   * Tests isApplicable() returns TRUE for a Date filter.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testIsApplicable(): void {
    $view = $this->initializedViewWithFilter($this->baseFilterConfig());

    $this->assertTrue(
      DatePickers::isApplicable($view->filter['created'])
    );
  }

  /**
   * Tests that grouped filters are not applicable.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testIsNotApplicableToGroupedFilters(): void {
    $view = $this->initializedViewWithFilter($this->baseFilterConfig());
    $filter = $view->filter['created'];
    $filter->options['is_grouped'] = TRUE;

    $this->assertFalse(DatePickers::isApplicable($filter));
  }

  /**
   * Tests that non-date filters are not applicable.
   */
  public function testIsNotApplicableToNonDateFilters(): void {
    $mock = $this->createMock(FilterPluginBase::class);
    $mock->expects($this->any())->method('isAGroup')->willReturn(FALSE);

    $this->assertFalse(DatePickers::isApplicable($mock));
  }

  /**
   * Tests single date element has bef-datepicker class.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testSingleDateHasDatepickerClass(): void {
    $view = $this->viewWithBef($this->baseFilterConfig(['operator' => '>']));

    $output = $this->getExposedFormRenderArray($view);
    $element = $output['created'];

    $this->assertEquals('date', $element['#type']);
    $this->assertContains('bef-datepicker', $element['#attributes']['class']);
    $this->assertEquals('off', $element['#attributes']['autocomplete']);
  }

  /**
   * Tests between date elements have bef-datepicker class.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testBetweenDatesHaveDatepickerClass(): void {
    $view = $this->viewWithBef($this->baseFilterConfig([
      'operator' => 'between',
    ]));

    $output = $this->getExposedFormRenderArray($view);
    $element = $this->findElement($output);

    $this->assertEquals('date', $element['min']['#type']);
    $this->assertEquals('date', $element['max']['#type']);
    $this->assertContains('bef-datepicker', $element['min']['#attributes']['class']);
    $this->assertContains('bef-datepicker', $element['max']['#attributes']['class']);
  }

  /**
   * Tests exposed operator with a single-value operator has bef-datepicker.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testExposedOperatorSingleValueHasDatepickerClass(): void {
    $view = $this->viewWithBef($this->baseFilterConfig([
      'operator' => '>',
      'expose' => [
        'identifier' => 'created',
        'use_operator' => TRUE,
        'operator_id' => 'created_op',
      ],
    ]));

    $output = $this->getExposedFormRenderArray($view);
    $element = $this->findElement($output);

    // The value sub-element should have bef-datepicker.
    $this->assertEquals('date', $element['value']['#type']);
    $this->assertContains('bef-datepicker', $element['value']['#attributes']['class']);
    $this->assertEquals('off', $element['value']['#attributes']['autocomplete']);
  }

  /**
   * Tests exposed operator also applies bef-datepicker to min/max.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testExposedOperatorMinMaxHaveDatepickerClass(): void {
    $view = $this->viewWithBef($this->baseFilterConfig([
      'operator' => 'between',
      'expose' => [
        'identifier' => 'created',
        'use_operator' => TRUE,
        'operator_id' => 'created_op',
      ],
    ]));

    $output = $this->getExposedFormRenderArray($view);
    $element = $this->findElement($output);

    // Both min/max and value should have bef-datepicker.
    $this->assertEquals('date', $element['min']['#type']);
    $this->assertEquals('date', $element['max']['#type']);
    $this->assertContains('bef-datepicker', $element['min']['#attributes']['class']);
    $this->assertContains('bef-datepicker', $element['max']['#attributes']['class']);

    // The value sub-element should also be converted.
    $this->assertEquals('date', $element['value']['#type']);
    $this->assertContains('bef-datepicker', $element['value']['#attributes']['class']);
  }

  /**
   * Same-day min/max expands to the full-day range.
   */
  public function testSameDayExpands(): void {
    $form_state = new FormState();
    $form_state->setValue(['created', 'min'], '2026-08-06');
    $form_state->setValue(['created', 'max'], '2026-08-06');

    $element = ['#parents' => ['created', 'max']];
    DateFilterWidgetBase::expandSameDay($element, $form_state);

    $this->assertSame('2026-08-06T00:00:00', $form_state->getValue(['created', 'min']));
    $this->assertSame('2026-08-06T23:59:59', $form_state->getValue(['created', 'max']));
  }

  /**
   * Non-same-day and non-Y-m-d shapes are left untouched.
   */
  #[DataProvider('nonExpandingValueProvider')]
  public function testValueShapesLeftUntouched(mixed $min, mixed $max): void {
    $form_state = new FormState();
    $form_state->setValue(['created', 'min'], $min);
    $form_state->setValue(['created', 'max'], $max);

    $element = ['#parents' => ['created', 'max']];
    DateFilterWidgetBase::expandSameDay($element, $form_state);

    $this->assertSame($min, $form_state->getValue(['created', 'min']));
    $this->assertSame($max, $form_state->getValue(['created', 'max']));
  }

  /**
   * Cases the helper must NOT expand.
   */
  public static function nonExpandingValueProvider(): array {
    return [
      'different Y-m-d days' => ['2026-08-01', '2026-08-06'],
      'empty strings' => ['', ''],
      'null values' => [NULL, NULL],
      'datetime string' => ['2026-08-06 14:00:00', '2026-08-06 14:00:00'],
      'iso-t string' => ['2026-08-06T14:00:00', '2026-08-06T14:00:00'],
      'offset string' => ['-1 day', '-1 day'],
      'garbage' => ['not-a-date', 'not-a-date'],
      'array value (grouped filter shape)' => [['inner' => '2026-08-06'], ['inner' => '2026-08-06']],
    ];
  }

  /**
   * DataProvider for testOffsetDefaultExpanded().
   */
  #[DataProvider('offsetExpandProvider')]
  public function testOffsetDefaultExpanded(string $offset): void {
    $value = [
      'min' => $offset,
      'max' => $offset,
      'value' => '',
      'type' => 'offset',
    ];
    $rewritten = DateFilterWidgetBase::expandSameDayOffsetDefault($value);
    $day = date('Y-m-d', strtotime($offset));
    $this->assertSame($day . 'T00:00:00', $rewritten['min']);
    $this->assertSame($day . 'T23:59:59', $rewritten['max']);
    $this->assertSame('date', $rewritten['type']);
  }

  /**
   * Offset shapes the helper must expand.
   */
  public static function offsetExpandProvider(): array {
    return [
      'singular day' => ['-1 day'],
      'plural days' => ['-1 days'],
      'positive sign' => ['+1 day'],
      'unsigned' => ['1 day'],
      'multi-day' => ['+3 days'],
      'week' => ['-1 week'],
      'plural weeks' => ['-2 weeks'],
      'month' => ['-1 month'],
      'plural months' => ['+2 months'],
      'year' => ['-1 year'],
      'plural years' => ['+2 years'],
      'leading whitespace' => ['  -1 day'],
      'trailing whitespace' => ['-1 day  '],
      'sign-digit whitespace' => ['-  1 day'],
    ];
  }

  /**
   * DataProvider for testOffsetDefaultPassthrough().
   */
  #[DataProvider('offsetPassthroughProvider')]
  public function testOffsetDefaultPassthrough(array $value): void {
    $rewritten = DateFilterWidgetBase::expandSameDayOffsetDefault($value);
    $this->assertSame($value, $rewritten);
  }

  /**
   * Cases the offset helper must leave untouched.
   */
  public static function offsetPassthroughProvider(): array {
    return [
      'type=date' => [
        ['min' => '2026-08-06', 'max' => '2026-08-06', 'type' => 'date'],
      ],
      'different offsets' => [
        ['min' => '-2 days', 'max' => '-1 day', 'type' => 'offset'],
      ],
      'time-granularity offset' => [
        ['min' => '-1 day 10:00', 'max' => '-1 day 10:00', 'type' => 'offset'],
      ],
      'named-day offset' => [
        ['min' => 'yesterday', 'max' => 'yesterday', 'type' => 'offset'],
      ],
      'empty min' => [
        ['min' => '', 'max' => '', 'type' => 'offset'],
      ],
    ];
  }

}
