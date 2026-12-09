<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Kernel;

use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_budget_book\Intro;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Introduction chapter and its section pages (1.9.0).
 *
 * @group meck_budget_book
 */
#[Group('meck_budget_book')]
class MeckBudgetBookIntroTest extends KernelTestBase {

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
    FilterFormat::create(['format' => Intro::FORMAT, 'name' => 'Filtered HTML', 'filters' => []])->save();
    \Drupal::service('module_installer')->install(['meck_budget_book']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Saves FY2027, published, with the given texts.
   */
  private function year(array $texts): void {
    \Drupal::service('meck_budget_book.store')->saveYear([
      'fy' => 2027,
      'stage' => 'Adopted',
      'status' => 'published',
      'published' => 1,
      'departments' => [],
      'texts' => $texts,
    ]);
  }

  /**
   * Renders a render array to HTML.
   */
  private function html(array $build): string {
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * A section's stored value.
   */
  private function section(string $summary, string $body = '', array $facts = []): array {
    return ['summary' => $summary, 'facts' => $facts, 'body' => ['value' => $body, 'format' => Intro::FORMAT], 'plain' => '', 'checked' => TRUE];
  }

  /**
   * Two timeline entries for the Roadmap.
   */
  private function roadmap(): array {
    $e = fn(string $d, string $t) => ['date_label' => $d, 'datetime' => '', 'title' => $t, 'summary' => ['value' => '', 'format' => NULL]];
    return ['data' => ['entries' => [$e('May 14', 'Recommended budget'), $e('June 2', 'Budget adopted')]]];
  }

  /**
   * An empty year shows no Introduction at all.
   */
  public function testEmptyYearHasNoIntroduction(): void {
    $this->year([]);
    $html = $this->html(\Drupal::service('meck_budget_book.builder')->page('landing', ['mode' => 'page', 'h1' => TRUE]));
    $this->assertStringNotContainsString('id="introduction"', $html);
    $this->assertStringNotContainsString('data-mbb-intro', $html);
    $this->assertNull(\Drupal::service('meck_budget_book.builder')->intro('executive-summary', ['mode' => 'page']));
  }

  /**
   * Filled sections and the Roadmap: the picker, the nav and the pages.
   */
  public function testIntroductionChapterAndPages(): void {
    $this->year([
      Intro::textKey('transmittal-letter') => $this->section('The manager presented the budget.'),
      Intro::textKey('executive-summary') => $this->section('The budget in two sentences.', '<p>Intro.</p><h3>Where the money goes</h3><p>Text.</p>', ['$2.59B total', 'No tax increase']),
      'chapter_process' => $this->roadmap(),
    ]);
    $builder = \Drupal::service('meck_budget_book.builder');
    $html = $this->html($builder->page('landing', ['mode' => 'page', 'h1' => TRUE]));
    // The chapter, after Budget at a glance, with two sections and the
    // Roadmap inside it (not a chapter of its own).
    $this->assertStringContainsString('id="introduction"', $html);
    $this->assertLessThan(strpos($html, 'id="introduction"'), strpos($html, 'id="glance"'));
    $this->assertSame(2, substr_count($html, 'class="mbb-intro-pick__panel"'));
    $this->assertStringContainsString('id="' . Intro::ROADMAP_ID . '"', $html);
    $this->assertStringContainsString('Budget Roadmap', $html);
    $this->assertStringContainsString('$2.59B total', $html);
    $this->assertStringContainsString('meck-button meck-button--solid meck-button--orange', $html);
    $this->assertStringContainsString('/budget/introduction/executive-summary', $html);
    // Contents (1.13.0): Introduction first, one in-page link, no section
    // sublinks and no links off the page.
    $nav = substr($html, strpos($html, 'id="mbb-contents"'));
    $nav = substr($nav, 0, strpos($nav, '</nav>'));
    $this->assertLessThan(strpos($nav, 'Budget Summaries'), strpos($nav, 'Introduction'));
    $this->assertStringContainsString('href="#introduction"', $nav);
    $this->assertStringNotContainsString('Executive Summary', $nav);
    $this->assertStringNotContainsString('/budget/introduction/', $nav);
    $this->assertStringNotContainsString('Introduction overview', $nav);
    // No empty section anywhere.
    $this->assertStringNotContainsString('Program Review', $html);

    // A section page.
    $page = $this->html($builder->intro('executive-summary', ['mode' => 'page', 'h1' => TRUE, 'picker' => FALSE]));
    $this->assertStringContainsString('Executive Summary', $page);
    $this->assertStringContainsString('2 of 2', $page);
    // 1.13.0: "Jump to a section" bar, like the agency one: the sections,
    // Full approved budget, previous and next.
    $this->assertStringContainsString('Jump to a section', $page);
    $this->assertStringContainsString('name="section"', $page);
    $this->assertStringContainsString('mbb-jump--section', $page);
    $this->assertStringContainsString('Full approved budget', $page);
    $this->assertStringContainsString('Previous section:', $page);
    $this->assertStringNotContainsString('Jump to an agency', $page);
    $this->assertStringContainsString('id="mbb-intro-where-the-money-goes"', $page);
    $this->assertStringContainsString('href="#mbb-intro-where-the-money-goes"', $page);
    // Previous is the letter, next is the Roadmap on /budget.
    $this->assertMatchesRegularExpression('#rel="prev"[^>]*>|href="[^"]*transmittal-letter"[^>]*rel="prev"#', $page);
    $this->assertStringContainsString('#' . Intro::ROADMAP_ID . '" rel="next"', $page);
    // Empty section: no page.
    $this->assertNull($builder->intro('program-review', ['mode' => 'page']));
  }

  /**
   * Titles: saved, else the default (the Scorecard's carries the years).
   */
  public function testTitles(): void {
    $this->assertSame('FY2027–FY2030 Balanced Scorecard Development', Intro::title(['fy' => 2027], 'balanced-scorecard'));
    $this->assertSame('Transmittal Letter', Intro::title(['fy' => 2027], 'transmittal-letter'));
    $this->assertSame('Letter from the Manager', Intro::title(['fy' => 2027, 'texts' => [Intro::textKey('transmittal-letter') => ['title' => 'Letter from the Manager']]], 'transmittal-letter'));
    $this->assertSame(['transmittal-letter', 'executive-summary', 'roadmap', 'budget-process-overview', 'balanced-scorecard', 'program-review'], Intro::ORDER);
  }

  /**
   * The Budget book block's Heading style (1.19.0).
   *
   * The tag follows the level; '' keeps the level's automatic class, '1' to
   * '6' replaces it, 'hidden' is visually-hidden.
   */
  public function testPageBlockHeadingStyle(): void {
    $this->year([]);
    $title = function (array $config): string {
      $block = \Drupal::service('plugin.manager.block')->createInstance('meck_budget_book_page', $config);
      $build = $block->build();
      $this->assertSame(1, preg_match('~<h\d class="mbb-title[^"]*"~', $this->html($build), $m));
      return $m[0];
    };
    $this->assertSame('<h3 class="mbb-title meckco-heading-3"', $title(['heading_level' => '3']));
    $this->assertSame('<h3 class="mbb-title meckco-heading-2"', $title([
      'heading_level' => '3',
      'heading_display' => '2',
    ]));
    $this->assertSame('<h1 class="mbb-title"', $title(['heading_level' => '1', 'heading_display' => '']));
    $this->assertSame('<h1 class="mbb-title meckco-heading-2"', $title([
      'heading_level' => '1',
      'heading_display' => '2',
    ]));
    $this->assertSame('<h2 class="mbb-title visually-hidden"', $title([
      'heading_level' => '2',
      'heading_display' => 'hidden',
    ]));
  }

}
