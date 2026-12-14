<?php

declare(strict_types=1);

namespace Drupal\Tests\better_exposed_filters\FunctionalJavascript;

use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the date select widget for BEF.
 */
#[Group('better_exposed_filters')]
#[RunTestsInSeparateProcesses]
class BetterExposedFiltersDateSelectTest extends BetterExposedFiltersTestBase {

  /**
   * Fixed reference date for all test scenarios.
   *
   * Using a fixed date instead of new \DateTime('now') removes month/year
   * boundary races and makes the filter windows we choose below trivially
   * verifiable.
   */
  private const string REFERENCE_DATE = '2024-06-15 12:00:00';

  /**
   * {@inheritdoc}
   *
   * @throws \DateMalformedStringException
   */
  protected function setUp(): void {
    parent::setUp();

    $reference = new \DateTimeImmutable(self::REFERENCE_DATE);

    // Node 1: on the reference day (mid-month).
    $this->createNode([
      'title' => 'Node 1',
      'created' => $reference->getTimestamp(),
      'type' => 'bef_test',
    ]);
    // Node 2: 1 week earlier (still in June 2024).
    $this->createNode([
      'title' => 'Node 2',
      'created' => $reference->modify('-1 week')->getTimestamp(),
      'type' => 'bef_test',
    ]);
    // Node 3: 1 month earlier (May 2024).
    $this->createNode([
      'title' => 'Node 3',
      'created' => $reference->modify('-1 month')->getTimestamp(),
      'type' => 'bef_test',
    ]);
  }

  /**
   * Switches page_3 to use bef_date_select with the between operator.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  private function switchToDateSelect(bool $hide_day = FALSE): void {
    $view = Views::getView('bef_test');
    $view->storage->getDisplay('page_3')['display_options']['filters']['created']['operator'] = 'between';
    $view->storage->getDisplay('page_3')['display_options']['filters']['created']['value'] = [
      'min' => '',
      'max' => '',
      'value' => '',
      'type' => 'date',
    ];
    $view->storage->save();

    $view = Views::getView('bef_test');
    $this->setBetterExposedOptions($view, [
      'filter' => [
        'created' => [
          'plugin_id' => 'bef_date_select',
          'year_start' => '2020',
          'year_end' => '2030',
          'hide_day' => $hide_day,
        ],
      ],
    ], 'page_3');
  }

  /**
   * A day-precise range (June 10 – June 20, 2024) narrows to Node 1 + Node 2.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testBetweenDateSelect(): void {
    $this->switchToDateSelect();

    $this->drupalGet('/bef-test-date-picker');
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $session->pageTextContains('Node 1');
    $session->pageTextContains('Node 2');
    $session->pageTextContains('Node 3');

    $page->selectFieldOption('created_bef_min[year]', '2024');
    $page->selectFieldOption('created_bef_min[month]', '6');
    $page->selectFieldOption('created_bef_min[day]', '10');
    $page->selectFieldOption('created_bef_max[year]', '2024');
    $page->selectFieldOption('created_bef_max[month]', '6');
    $page->selectFieldOption('created_bef_max[day]', '20');

    $page->pressButton('Apply');
    $this->assertSession()->waitForText('Node 1');

    $this->assertSession()->pageTextContains('Node 1');
    $this->assertSession()->pageTextNotContains('Node 2');
    $this->assertSession()->pageTextNotContains('Node 3');
  }

  /**
   * Same-day min == max window returns rows created that day.
   *
   * Guards the same-day BETWEEN regression: when both bounds resolve to the
   * same Y-m-d, the widget must expand to a full-day range instead of the
   * 1-second window Views core would otherwise compile.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testBetweenDateSelectSameDay(): void {
    $this->switchToDateSelect();

    $this->drupalGet('/bef-test-date-picker');
    $page = $this->getSession()->getPage();

    $page->selectFieldOption('created_bef_min[year]', '2024');
    $page->selectFieldOption('created_bef_min[month]', '6');
    $page->selectFieldOption('created_bef_min[day]', '15');
    $page->selectFieldOption('created_bef_max[year]', '2024');
    $page->selectFieldOption('created_bef_max[month]', '6');
    $page->selectFieldOption('created_bef_max[day]', '15');

    $page->pressButton('Apply');
    $this->assertSession()->waitForText('Node 1');

    $this->assertSession()->pageTextContains('Node 1');
    $this->assertSession()->pageTextNotContains('Node 2');
    $this->assertSession()->pageTextNotContains('Node 3');
  }

  /**
   * Test when day is hidden and min/max are the same day.
   *
   * @throws \Behat\Mink\Exception\ExpectationException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testBetweenDateSelectHideDay(): void {
    $this->switchToDateSelect(hide_day: TRUE);

    $this->drupalGet('/bef-test-date-picker');
    $session = $this->assertSession();
    $page = $this->getSession()->getPage();

    $session->elementNotExists('css', 'select[name="created_bef_min[day]"]');
    $session->elementNotExists('css', 'select[name="created_bef_max[day]"]');

    $page->selectFieldOption('created_bef_min[year]', '2024');
    $page->selectFieldOption('created_bef_min[month]', '6');
    $page->selectFieldOption('created_bef_max[year]', '2024');
    $page->selectFieldOption('created_bef_max[month]', '6');

    $page->pressButton('Apply');
    $this->assertSession()->waitForText('Node 1');

    $this->assertSession()->pageTextContains('Node 1');
    $this->assertSession()->pageTextContains('Node 2');
    $this->assertSession()->pageTextNotContains('Node 3');
  }

}
