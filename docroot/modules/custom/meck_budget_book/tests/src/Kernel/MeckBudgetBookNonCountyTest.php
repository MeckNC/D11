<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Non-departmental budget cards, groups, pages and the Contents nav
 * (1.14.0, 1.15.0).
 *
 * @group meck_budget_book
 */
#[Group('meck_budget_book')]
class MeckBudgetBookNonCountyTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['filter']);
    \Drupal::service('module_installer')->install(['meck_budget_book']);
    $this->container = \Drupal::getContainer();
    $store = \Drupal::service('meck_budget_book.store');
    $store->saveYear([
      'fy' => 2027,
      'stage' => 'Adopted',
      'status' => 'published',
      'published' => 1,
      'departments' => [
        ['slug' => 'public-library', 'name' => 'Public Library', 'kind' => 'agency'],
        ['slug' => 'non-departmental', 'name' => 'Non-departmental', 'kind' => 'nondept'],
      ],
      'texts' => [],
    ]);
    $b = fn(float $pay, float $rev = 0, int $ft = 0) => [
      'Personnel Services & Employee Benefits' => ['Two years prior' => $pay - 10, 'Prior year' => $pay - 5, 'Budget year' => $pay],
      'Federal' => ['Two years prior' => 0, 'Prior year' => 0, 'Budget year' => $rev],
      'FT positions' => ['Two years prior' => $ft, 'Prior year' => $ft, 'Budget year' => $ft],
    ];
    $store->put(2027, 'agency:public-library', ['tables' => ['blocks' => ['Agency total' => $b(500, 0, 9), 'Branches' => $b(500, 0, 9)]]], 'library.xlsx', 0);
    $store->put(2027, 'agency:non-departmental', ['tables' => ['blocks' => [
      'Agency total' => $b(300),
      'CENTRALINA REGIONAL COUNCIL OF GOVERNMENTS (NDP)' => $b(100),
      'LAKE NORMAN MARINE COMMISSION (NDP)' => $b(50),
      'CONTINGENCY (NDP)' => $b(150),
    ]]], 'nondept.xlsx', 0);
  }

  /**
   * Renders a render array to HTML.
   */
  private function html(array $build): string {
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * The /budget cards and Contents nav.
   */
  public function testCardsAndNav(): void {
    $html = $this->html(\Drupal::service('meck_budget_book.builder')->page('landing', ['mode' => 'page', 'h1' => TRUE]));
    // One card per program, tidied names, linked to its page, under its
    // group (1.15.0): outside agencies first, reserves after.
    $this->assertStringContainsString('id="agencies-nondept"', $html);
    $this->assertStringContainsString('Non-departmental Budgets', $html);
    $this->assertStringContainsString('id="agencies-ndp-outside"', $html);
    $this->assertStringContainsString('Outside agencies and partners', $html);
    $this->assertLessThan(strpos($html, 'id="agencies-ndp-reserves"'), strpos($html, 'Lake Norman Marine Commission'));
    $this->assertGreaterThan(strpos($html, 'id="agencies-ndp-reserves"'), strpos($html, '>Contingency</a>'));
    $this->assertStringContainsString('>Centralina Regional Council of Governments</a>', $html);
    $this->assertStringContainsString('/budget/non-departmental/lake-norman-marine-commission', $html);
    $this->assertStringContainsString('/budget/non-departmental/contingency', $html);
    $this->assertStringNotContainsString('(NDP)', $html);
    // Contents: two plain in-page links, no agency names, no Agencies
    // toggle, no "All agency budgets".
    $nav = substr($html, strpos($html, 'id="mbb-contents"'));
    $nav = substr($nav, 0, strpos($nav, '</nav>'));
    $this->assertStringContainsString('href="#agencies-departments"', $nav);
    $this->assertStringContainsString('Department Budgets', $nav);
    $this->assertStringContainsString('href="#agencies-nondept"', $nav);
    $this->assertStringContainsString('Non-departmental Budgets', $nav);
    $this->assertStringNotContainsString('Non-County', $nav);
    $this->assertStringNotContainsString('All agency budgets', $nav);
    $this->assertStringNotContainsString('Public Library', $nav);
    $this->assertStringNotContainsString('Centralina', $nav);
    $this->assertStringNotContainsString('aria-controls="mbb-nav-agencies"', $nav);
  }

  /**
   * A non-County agency page.
   */
  public function testPage(): void {
    $builder = \Drupal::service('meck_budget_book.builder');
    $page = $this->html($builder->nonCounty('lake-norman-marine-commission', ['mode' => 'page', 'h1' => TRUE]));
    $this->assertStringContainsString('Lake Norman Marine Commission', $page);
    $this->assertStringContainsString('Outside agencies and partners', $page);
    // Its own figures, not the Non-departmental total.
    $this->assertStringContainsString('$50', $page);
    $this->assertStringNotContainsString('$300', $page);
    // No program list; a link back to its line in Non-departmental.
    $this->assertStringNotContainsString('id="mbb-programs"', $page);
    $this->assertStringContainsString('/budget/agency/non-departmental#mbb-program-2', $page);
    // The jump bar over the non-County agencies, previous and next.
    $this->assertStringContainsString('Jump to a Non-departmental budget', $page);
    $this->assertStringContainsString('Centralina Regional Council of Governments', $page);
    $this->assertStringContainsString('rel="next"', $page);
    // Unknown slugs are not pages.
    $this->assertNull($builder->nonCounty('no-such-agency', ['mode' => 'page']));
  }


  /**
   * OMB's group choice wins over the suggested one and carries to the page.
   */
  public function testGroupOverride(): void {
    $store = \Drupal::service('meck_budget_book.store');
    $y = $store->year(2027);
    $y['texts'][\Drupal\meck_budget_book\NdpGroups::TEXT_KEY] = ['contingency' => 'outside', 'lake-norman-marine-commission' => 'nope'];
    $store->saveYear($y);
    $builder = \Drupal::service('meck_budget_book.builder');
    $html = $this->html($builder->page('landing', ['mode' => 'page', 'h1' => TRUE]));
    $this->assertLessThan(strpos($html, 'id="agencies-ndp-reserves"') ?: PHP_INT_MAX, strpos($html, '>Contingency</a>'));
    // An unknown value falls back to the suggestion.
    $this->assertSame('outside', \Drupal\meck_budget_book\NdpGroups::of($store->year(2027), 'lake-norman-marine-commission'));
    $page = $this->html($builder->nonCounty('contingency', ['mode' => 'page', 'h1' => TRUE]));
    $this->assertStringContainsString('Outside agencies and partners', $page);
    // The admin screen lists each program with its group select.
    $form = \Drupal::formBuilder()->getForm(\Drupal\meck_budget_book\Form\NdpGroupsForm::class, 2027);
    $this->assertSame('outside', $form['table']['contingency']['group']['#default_value']);
    $this->assertSame('', $form['table']['lake-norman-marine-commission']['group']['#default_value']);
    $this->assertArrayHasKey('centralina-regional-council-of-governments', $form['table']);
  }

}
