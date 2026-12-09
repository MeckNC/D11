<?php

declare(strict_types=1);

namespace Drupal\Tests\league_schedule\Unit;

use Drupal\Component\Utility\Html;
use Drupal\league_schedule\EventSubscriber\InstanceIdSubscriber;
use Drupal\league_schedule\LeagueRenderer;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Two league blocks with the same settings get different ids (1.2.5, 1.2.6).
 *
 * @group league_schedule
 */
#[Group('league_schedule')]
class LeagueScheduleHtmlIdTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    Html::resetSeenIds();
  }

  /**
   * Different placements differ; the same placement is stable.
   */
  public function testIdsPerPlacement(): void {
    $a = LeagueRenderer::htmlId(1, ['instance' => '11111111-aaaa-4aaa-8aaa-000000000001']);
    $b = LeagueRenderer::htmlId(1, ['instance' => '22222222-bbbb-4bbb-8bbb-000000000002']);
    $this->assertMatchesRegularExpression('/^ls-1-[0-9a-f]{6}$/', $a);
    $this->assertNotSame($a, $b);
    $this->assertSame($a, LeagueRenderer::htmlId(1, ['instance' => '11111111-aaaa-4aaa-8aaa-000000000001']));
    // The chosen team (?ls_team) never changes the id.
    $this->assertSame($a, LeagueRenderer::htmlId(1, ['instance' => '11111111-aaaa-4aaa-8aaa-000000000001', 'team' => 7]));
  }

  /**
   * The title style adds its class, none for ''; ids do not change (1.4.0).
   */
  public function testHeadingStyle(): void {
    $this->assertSame('', LeagueRenderer::headingClass(''));
    $this->assertSame('meckco-heading-4', LeagueRenderer::headingClass('4'));
    $this->assertSame('visually-hidden', LeagueRenderer::headingClass('hidden'));
    $this->assertSame('', LeagueRenderer::headingClass('h4'));
    $instance = '11111111-aaaa-4aaa-8aaa-000000000001';
    $styled = LeagueRenderer::htmlId(1, ['instance' => $instance, 'heading_display' => '3']);
    $this->assertSame(LeagueRenderer::htmlId(1, ['instance' => $instance]), $styled);
  }

  /**
   * Without a placement id, ids are made unique on the page.
   */
  public function testFallbackIsUniqueOnThePage(): void {
    $first = LeagueRenderer::htmlId(1, []);
    $second = LeagueRenderer::htmlId(1, []);
    $this->assertNotSame($first, $second);
    $this->assertStringStartsWith($first, $second);
  }

  /**
   * The Layout Builder subscriber runs before core builds the block.
   */
  public function testSubscriberPriority(): void {
    $this->assertSame(['section_component.build.render_array' => ['onBuildRender', 150]], InstanceIdSubscriber::getSubscribedEvents());
  }

  /**
   * Apply() writes configuration and does not fatal without setInstanceId().
   */
  public function testApplyGuardsMissingSetter(): void {
    $plugin = new class() {

      /**
       * Runtime configuration.
       */
      public array $configuration = [];

      /**
       * Sets one configuration value.
       */
      public function setConfigurationValue(string $key, mixed $value): void {
        $this->configuration[$key] = $value;
      }

    };
    InstanceIdSubscriber::apply($plugin, 'abc');
    $this->assertSame('abc', $plugin->configuration['instance_id']);
  }

  /**
   * Apply() also calls setInstanceId() when the method exists.
   */
  public function testApplyCallsSetterWhenPresent(): void {
    $plugin = new class() {

      /**
       * Runtime configuration.
       */
      public array $configuration = [];

      /**
       * Value from setInstanceId().
       */
      public string $instanceId = '';

      /**
       * Sets one configuration value.
       */
      public function setConfigurationValue(string $key, mixed $value): void {
        $this->configuration[$key] = $value;
      }

      /**
       * Sets the placement id.
       */
      public function setInstanceId(string $instance_id): void {
        $this->instanceId = $instance_id;
      }

    };
    InstanceIdSubscriber::apply($plugin, 'uuid-1');
    $this->assertSame('uuid-1', $plugin->configuration['instance_id']);
    $this->assertSame('uuid-1', $plugin->instanceId);
  }

  /**
   * Every id reference in the block template comes from the block id.
   */
  public function testTemplateRefsUseTheBlockId(): void {
    $twig = file_get_contents(dirname(__DIR__, 3) . '/templates/league-schedule.html.twig');
    preg_match_all('/\b(?:id|for|aria-labelledby|aria-controls|aria-describedby|data-ls-controls)="([^"]*)"/', $twig, $m);
    $this->assertCount(9, $m[1]);
    foreach ($m[1] as $value) {
      $this->assertMatchesRegularExpression('/^\{\{ (id \}\}(-[a-z]+)?|filter\.id \}\}|week_id \}\})$/', $value, $value);
    }
    $renderer = file_get_contents(dirname(__DIR__, 3) . '/src/LeagueRenderer.php');
    $this->assertStringContainsString("'id' => \$uid . '-team'", $renderer);
    $this->assertStringContainsString("\$week_id = id ~ '-week-' ~ loop.index", str_replace('{% set week_id', '$week_id', $twig));
  }

}
