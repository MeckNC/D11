<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_ordinance_listing\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_ordinance_listing\EventSubscriber\InstanceIdSubscriber;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Two listings with the same settings get different HTML ids (1.0.13, 1.0.14).
 *
 * ADA report for node 533: two identical listings shared
 * id="meck-ol-76aad3a1" and every derived id (WCAG 1.3.1, 3.3.2, 4.1.2).
 *
 * @group meck_ordinance_listing
 */
#[Group('meck_ordinance_listing')]
class MeckOrdinanceListingUniqueIdTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'taxonomy', 'text', 'field', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter']);
    \Drupal::service('module_installer')->install(['meck_ordinance_listing']);
    $this->container = \Drupal::getContainer();
    $request = Request::create('/ordinances');
    $request->setSession(new Session(new MockArraySessionStorage()));
    \Drupal::requestStack()->push($request);
    Html::resetSeenIds();
  }

  /**
   * The listing id for a block with an optional instance id.
   */
  private function listingId(?string $instance): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_ordinance_listing', ['heading' => 'Find an ordinance']);
    if ($instance !== NULL) {
      $block->setInstanceId($instance);
    }
    $build = $block->build();
    return (string) $build['#props']['id'];
  }

  /**
   * Different placements differ; the same placement is stable.
   */
  public function testIdsPerPlacement(): void {
    $a = $this->listingId('11111111-aaaa-4aaa-8aaa-000000000001');
    $b = $this->listingId('22222222-bbbb-4bbb-8bbb-000000000002');
    $this->assertMatchesRegularExpression('/^meck-ol-[0-9a-f]{8}$/', $a);
    $this->assertNotSame($a, $b);
    $this->assertSame($a, $this->listingId('11111111-aaaa-4aaa-8aaa-000000000001'));
    $this->assertNotSame($a, $this->listingId('block:listing_one'));
  }

  /**
   * Without a placement id, ids are made unique on the page.
   */
  public function testFallbackIsUniqueOnThePage(): void {
    $first = $this->listingId(NULL);
    $second = $this->listingId(NULL);
    $this->assertNotSame($first, $second);
    $this->assertStringStartsWith($first, $second);
  }

  /**
   * The Layout Builder subscriber passes the component UUID.
   */
  public function testSubscriberUsesComponentUuid(): void {
    $this->assertSame(['section_component.build.render_array' => ['onBuildRender', 150]], InstanceIdSubscriber::getSubscribedEvents());
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_ordinance_listing', ['heading' => 'Find an ordinance']);
    $event = new class($block) {

      public function __construct(private readonly object $plugin) {}

      /**
       * The block plugin.
       */
      public function getPlugin(): object {
        return $this->plugin;
      }

      /**
       * A component with a fixed UUID.
       */
      public function getComponent(): object {
        return new class() {

          /**
           * The component UUID.
           */
          public function getUuid(): string {
            return '11111111-aaaa-4aaa-8aaa-000000000001';
          }

        };
      }

    };
    (new InstanceIdSubscriber())->onBuildRender($event);
    $this->assertSame('11111111-aaaa-4aaa-8aaa-000000000001', $block->getConfiguration()['instance_id']);
    $this->assertSame($this->listingId('11111111-aaaa-4aaa-8aaa-000000000001'), (string) $block->build()['#props']['id']);
  }

  /**
   * Build() reads a runtime instance_id from configuration (1.0.14).
   *
   * Covers a stale class with no setInstanceId(): the subscriber still
   * writes the configuration key, and the page keeps unique, stable ids.
   */
  public function testBuildReadsInstanceIdFromConfiguration(): void {
    $uuid = '11111111-aaaa-4aaa-8aaa-000000000001';
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_ordinance_listing', [
      'heading' => 'Find an ordinance',
      'instance_id' => $uuid,
    ]);
    $this->assertSame($this->listingId($uuid), (string) $block->build()['#props']['id']);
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
   * Every id reference in the template is derived from the listing id.
   */
  public function testTemplateRefsUseTheListingId(): void {
    $path = \Drupal::service('extension.list.module')->getPath('meck_ordinance_listing');
    $twig = file_get_contents($path . '/components/ordinance-listing/ordinance-listing.twig');
    preg_match_all('/\b(?:id|for|aria-labelledby|aria-controls|aria-describedby)="([^"]*)"/', $twig, $m);
    $this->assertNotEmpty($m[1]);
    foreach ($m[1] as $value) {
      $this->assertMatchesRegularExpression('/^\{\{ id \}\}(-[a-z]+)?$/', $value, $value);
    }
  }

}
