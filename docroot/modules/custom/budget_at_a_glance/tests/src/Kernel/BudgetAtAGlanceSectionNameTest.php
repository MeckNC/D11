<?php

declare(strict_types=1);

namespace Drupal\Tests\budget_at_a_glance\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The section's accessible name starts with the component name (1.1.8).
 *
 * "Budget at a Glance: <heading>" (a hidden span plus the heading, by
 * aria-labelledby), so a reused heading still gives each section landmark a
 * unique name (axe landmark-unique). Nothing visible changes.
 *
 * @group budget_at_a_glance
 */
#[Group('budget_at_a_glance')]
class BudgetAtAGlanceSectionNameTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['budget_at_a_glance']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * With a title: component name, then the title.
   */
  public function testNameWithTitle(): void {
    $config = $this->saved();
    [$labelledby, $html] = $this->section($config);
    $this->assertMatchesRegularExpression('/^(bag-[a-z0-9-]+)-cn \1-t$/', $labelledby);
    $this->assertSame('Budget at a Glance: Budget bg none', $this->accessibleName($html, $labelledby));
    $this->assertStringNotContainsString(' aria-label=', $this->sectionTag($html));
  }

  /**
   * No heading: component name, then the chart heading.
   */
  public function testNameWithoutTitle(): void {
    $config = $this->saved();
    $config['data']['heading_none'] = TRUE;
    [$labelledby, $html] = $this->section($config);
    $this->assertMatchesRegularExpression('/^(bag-[a-z0-9-]+)-cn \1-ch$/', $labelledby);
    $this->assertSame('Budget at a Glance: Spending by service area', $this->accessibleName($html, $labelledby));
  }

  /**
   * The component-name span is hidden (not shown, still read by name).
   */
  public function testNameSpanIsHidden(): void {
    [$labelledby, $html] = $this->section($this->saved());
    $id = explode(' ', $labelledby)[0];
    $this->assertMatchesRegularExpression('/<span id="' . preg_quote($id, '/') . '" hidden>Budget at a Glance:<\/span>/', $html);
  }

  /**
   * Renders the block; returns the section's aria-labelledby and the HTML.
   */
  private function section(array $config): array {
    Html::resetSeenIds();
    $build = \Drupal::service('plugin.manager.block')->createInstance('budget_at_a_glance', $config)->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertMatchesRegularExpression('/aria-labelledby="([^"]+)"/', $this->sectionTag($html));
    preg_match('/aria-labelledby="([^"]+)"/', $this->sectionTag($html), $m);
    return [$m[1], $html];
  }

  /**
   * The opening section tag.
   */
  private function sectionTag(string $html): string {
    preg_match('/<section[^>]*class="[^"]*\bbag\b[^>]*>/', $html, $m);
    return $m[0] ?? '';
  }

  /**
   * The accessible name from aria-labelledby (text of each id, spaced).
   */
  private function accessibleName(string $html, string $labelledby): string {
    $doc = Html::load($html);
    $parts = [];
    foreach (explode(' ', $labelledby) as $id) {
      $node = $doc->getElementById($id);
      $this->assertNotNull($node, $id);
      $parts[] = trim(preg_replace('/\s+/', ' ', $node->textContent));
    }
    return implode(' ', $parts);
  }

  /**
   * A block saved before 1.1.7 (tests/fixtures/saved-before-card-bar.php).
   */
  private function saved(): array {
    return require \Drupal::service('extension.list.module')->getPath('budget_at_a_glance') . '/tests/fixtures/saved-before-card-bar.php';
  }

}
