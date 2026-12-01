<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionListInterface;
use Drupal\meck_layouts\Controller\SpacingFeedController;
use Drupal\meck_layouts\Spacing;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Group('meck_layouts')]
#[RunTestsInSeparateProcesses]
final class ExchangeKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'filter', 'text', 'block', 'block_content',
    'contextual', 'layout_discovery', 'layout_builder', 'meck_component_base',
    'meck_colors', 'taxonomy', 'meck_regions', 'meck_layouts',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_colors', 'meck_layouts']);
    // Inline blocks are block_content entities: their table must exist.
    $this->installEntitySchema('block_content');
    // The pull form stores its preview in the session.
    \Drupal::request()->setSession(new \Symfony\Component\HttpFoundation\Session\Session(new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage()));
  }

  public function testSettingsPreviewApplyAndUpgrade(): void {
    $spacing = $this->container->get('meck_layouts.spacing');
    $exchange = $this->container->get('meck_layouts.spacing_exchange');
    $expected = $spacing->values();
    [$file, $errors] = $exchange->parse($exchange->encode($exchange->export()));
    self::assertSame([], $errors);
    self::assertSame([], $exchange->validate($file));
    self::assertSame('meck_layouts.export', $file['schema']);
    self::assertSame(1, $file['schema_version']);
    self::assertArrayNotHasKey('www_url', $file['settings']);
    $file['settings']['spacing']['section_outer']['xs']['desktop'] = 25;
    self::assertSame([
      ['scale' => 'section_outer', 'size' => 'xs', 'device' => 'desktop', 'previous' => 24, 'new' => 25],
    ], $exchange->diff($file)['spacing_changes']);
    self::assertSame($expected, $spacing->values());
    $exchange->apply($file);
    self::assertSame('25px', $spacing->cssProperties()['--meck-section-outer-xs-desktop']);
    $file['settings']['spacing']['section_outer']['xs']['desktop'] = 1.5;
    self::assertNotEmpty($exchange->validate($file));

    $this->config(Spacing::CONFIG)->clear('spacing')->clear('www_url')->clear('pull_enabled')
      ->set('editorial_workflow', FALSE)->save();
    $this->container->get('module_handler')->loadInclude('meck_layouts', 'install');
    meck_layouts_update_10200();
    self::assertSame($expected, $spacing->values());
    self::assertFalse($this->config(Spacing::CONFIG)->get('editorial_workflow'));
    self::assertTrue($this->config(Spacing::CONFIG)->get('pull_enabled'));
    $spacing->save(array_replace_recursive($expected, ['section_outer' => ['xs' => ['desktop' => 11]]]));
    meck_layouts_update_10200();
    self::assertSame(11, $spacing->values()['section_outer']['xs']['desktop']);
  }

  public function testSourceAndPull(): void {
    $spacing = $this->container->get('meck_layouts.spacing');
    $remote = $spacing->values();
    $remote['block_outer']['xs']['desktop'] = 9;
    $queue = new MockHandler([
      new Response(200, ['Content-Type' => 'application/json'], json_encode($remote, JSON_THROW_ON_ERROR)),
      new Response(200, [], '{"spacing":"invalid"}'),
      new Response(503),
    ]);
    $now = 1700000000;
    $time = $this->createMock(TimeInterface::class);
    $time->method('getCurrentTime')->willReturnCallback(static function () use (&$now): int {
      return $now;
    });
    $this->container->set('datetime.time', $time);
    $this->container->set('http_client', new Client(['handler' => HandlerStack::create($queue)]));
    $settings = \Drupal\Core\Site\Settings::getAll();
    $settings['meck_regions_county_base_url'] = 'https://www.example.test';
    new \Drupal\Core\Site\Settings($settings);
    $this->config('meck_regions.settings')->set('site_role', 'county')->save();
    $requests = $this->container->get('request_stack');
    while ($requests->pop()) {
    }
    $request = Request::create('https://www.example.test/meck-layouts/spacing.json');
    $request->setSession(new \Symfony\Component\HttpFoundation\Session\Session(new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage()));
    $requests->push($request);
    $feed = $this->container->get('meck_layouts.spacing_feed');
    $controller = SpacingFeedController::create($this->container);
    self::assertTrue($feed->isSource());
    self::assertSame($spacing->values(), json_decode($controller()->getContent(), TRUE));
    self::assertFalse($feed->refreshIfStale());

    $requests->pop();
    $other = Request::create('https://other.example.test/');
    $other->setSession($request->getSession());
    $requests->push($other);
    $this->config('meck_regions.settings')->set('site_role', 'department')->save();
    self::assertFalse($feed->isSource());
    try {
      $controller();
      self::fail('Only www should publish the feed.');
    }
    catch (NotFoundHttpException) {
      self::assertTrue($feed->refreshIfStale());
    }
    self::assertSame($now, $feed->lastRead());
    self::assertSame($remote, $spacing->values());
    self::assertFalse($feed->refreshIfStale());
    self::assertCount(2, $queue);
    $now += 600;
    self::assertFalse($feed->refreshIfStale());
    self::assertSame($remote, $spacing->values());
    $now += 600;
    self::assertFalse($feed->refreshIfStale());
    self::assertSame($remote, $spacing->values());
    self::assertSame($now - 1200, $feed->lastRead());
    // 2.0.28: the per-site switch no longer stops department sites.
    $this->config(Spacing::CONFIG)->set('pull_enabled', FALSE)->save();
    self::assertTrue($feed->isEnabled());
  }

  public function testSectionSelectionPreviewAndDraftApply(): void {
    $exchange = $this->container->get('meck_layouts.section_exchange');
    $section = new Section('meck_one_column', ['bg_color' => 'missing/color']);
    $section->appendComponent(new SectionComponent('source-component', 'column_one', [
      'id' => 'meck_layouts_page_title',
    ], ['meck_layouts' => ['spacing_outer' => 'xs', 'bg_color' => 'missing/color']]));
    $section->appendComponent(new SectionComponent('missing-component', 'column_one', ['id' => 'missing_plugin']));
    $layout = $this->createMock(SectionListInterface::class);
    $layout->method('getSections')->willReturn([new Section('meck_full_width'), $section]);
    $layout->expects(self::never())->method('appendSection');

    $file = $exchange->export($layout, [1]);
    $preview = $exchange->preview($file);
    self::assertCount(1, $preview['sections']);
    self::assertSame(['unavailable_color', 'unavailable_color', 'missing_block'], array_column($preview['findings'], 'code'));
    $draft = $this->createMock(SectionListInterface::class);
    $draft->expects(self::once())->method('appendSection')->with(self::callback(static function (Section $imported): bool {
      $components = array_values($imported->getComponents());
      return $imported->getLayoutId() === 'meck_one_column'
        && $imported->toArray()['layout_settings']['bg_color'] === ''
        && count($components) === 1
        && $components[0]->getUuid() !== 'source-component'
        && $components[0]->get('meck_layouts')['spacing_outer'] === 'xs';
    }));
    $exchange->apply($file, $draft);
  }

  public function testInlineBlockRoundTrip(): void {
    BlockContentType::create(['id' => 'sample', 'label' => 'Sample'])->save();
    $block = BlockContent::create(['type' => 'sample', 'info' => 'Inline sample', 'reusable' => FALSE]);
    $section = new Section('meck_one_column');
    $section->appendComponent(new SectionComponent('source', 'column_one', [
      'id' => 'inline_block:sample',
      'block_serialized' => serialize($block),
    ]));
    $list = $this->createMock(SectionListInterface::class);
    $list->method('getSections')->willReturn([$section]);
    $exchange = $this->container->get('meck_layouts.section_exchange');

    $file = $exchange->export($list);
    self::assertStringNotContainsString('block_serialized', $file);
    self::assertStringContainsString('Inline sample', $file);
    $preview = $exchange->preview($file);
    self::assertSame([], $preview['findings']);
    $component = array_values($preview['sections'][0]->getComponents())[0];
    $imported = unserialize($component->toArray()['configuration']['block_serialized']);
    self::assertTrue($imported->isNew());
    self::assertNotSame($block->uuid(), $imported->uuid());
    self::assertSame($block->label(), $imported->label());
  }

}
