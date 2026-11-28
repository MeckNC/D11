<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_listing_filter\Plugin\Block\MeckListingFilterBlock;
use Drupal\meck_listing_filter\Snapshot;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Drupal\meck_listing_filter\Controller\SuggestionsController;

/**
 * The block renders from the saved copy; the index is read only to build it.
 */
#[Group('meck_listing_filter')]
#[RunTestsInSeparateProcesses]
class ListingFilterBlockTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'block',
    'meck_listing_filter',
    'meck_listing_filter_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_listing_filter']);
    $items = [];
    foreach (['Red Barn' => 'red', 'Blue House' => 'blue', 'Red Mill' => 'red', 'Green Park' => 'green'] as $title => $color) {
      $items[] = [
        'id' => strtolower(str_replace(' ', '-', $title)),
        'title' => $title,
        'url' => 'https://example.com/' . strtolower(str_replace(' ', '-', $title)),
        'summary' => 'About ' . $title . '.',
        'image' => NULL,
        'address' => '',
        'tag' => '',
        'icons' => [],
        'facets' => ['color' => [$color => ucfirst($color)]],
        'text' => '',
      ];
    }
    $this->container->get('state')->set('meck_listing_filter_test.items', $items);
  }

  /**
   * Renders the block for an address query.
   */
  protected function renderBlock(array $query = []): string {
    $request = Request::create('/things', 'GET', $query);
    $this->container->get('request_stack')->push($request);
    $settings = [
      'source' => 'test',
      'per_page' => 2,
      'show_more' => 3,
      'tone' => 'green',
    ] + MeckListingFilterBlock::DEFAULTS;
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_listing_filter', $settings);
    $build = $block->build();
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->container->get('request_stack')->pop();
    return $html;
  }

  /**
   * Filters, counts, paging and the saved copy.
   */
  public function testBlock(): void {
    $html = $this->renderBlock();
    $this->assertSame(1, $this->container->get('state')->get('meck_listing_filter_test.reads'));
    $this->assertStringContainsString('Showing 1 – 2 of 4 things', $html);
    $this->assertStringContainsString('mlf--grid', $html);
    $this->assertStringContainsString('meck-button meck-button--solid meck-button--green mlf__submit', $html);
    $this->assertStringContainsString('Red <span class="mlf__option-count">(2)</span>', $html);
    // A to Z, two per page.
    $this->assertStringContainsString('Blue House', $html);
    $this->assertStringContainsString('Green Park', $html);
    $this->assertStringNotContainsString('Red Mill', $html);
    $this->assertStringContainsString('aria-current="page"', $html);
    // Apply, and a disabled Clear All until something is chosen.
    $this->assertStringContainsString('mlf__submit">Apply</button>', $html);
    $this->assertMatchesRegularExpression('#<button type="button" class="[^"]*mlf__clear" disabled data-mlf-clear>Clear All</button>#', $html);

    // Ticking Red: two results; the index is not read again.
    $html = $this->renderBlock(['f' => ['color' => ['red']]]);
    $this->assertStringContainsString('Showing 1 – 2 of 2 things', $html);
    $this->assertStringContainsString('value="red" checked', $html);
    // Filters applied: Clear All links back to the unfiltered list.
    $this->assertMatchesRegularExpression('#<a class="[^"]*mlf__clear" href="/[^"]*" data-mlf-clear>Clear All</a>#', $html);
    $this->assertStringNotContainsString('Blue House', $html);
    $this->assertSame(1, $this->container->get('state')->get('meck_listing_filter_test.reads'));

    // Keywords, and nothing found.
    $html = $this->renderBlock(['keys' => 'mill']);
    $this->assertStringContainsString('Showing 1 – 1 of 1 thing', $html);
    $html = $this->renderBlock(['keys' => 'castle']);
    $this->assertStringContainsString('No things match', $html);
    $this->assertStringContainsString('This only filters the list of things.', $html);
    $this->assertStringContainsString('href="/search?keyword=castle"', $html);
    $this->assertStringContainsString('placeholder="Filter by name or keyword"', $html);

    // A failed refresh keeps the last good copy; so does an empty answer.
    $snapshot = $this->container->get('meck_listing_filter.snapshot');
    $this->container->get('state')->set('meck_listing_filter_test.fail', TRUE);
    $this->assertFalse($snapshot->refresh('test'));
    $this->assertCount(4, $snapshot->get('test')['items']);
    $this->assertFalse($snapshot->status()['test']['ok']);
    $this->container->get('state')->set('meck_listing_filter_test.fail', FALSE);
    $this->container->get('state')->set('meck_listing_filter_test.items', []);
    $this->assertFalse($snapshot->refresh('test'));
    $this->assertCount(4, $snapshot->get('test')['items']);

    // A real change invalidates the listing's cache tag.
    $items = [['id' => 'x', 'title' => 'New', 'url' => 'https://example.com/new', 'facets' => []]];
    $this->container->get('state')->set('meck_listing_filter_test.items', $items);
    $this->assertTrue($snapshot->refresh('test'));
    $this->assertCount(1, $snapshot->get('test')['items']);
    $this->assertSame('meck_listing_filter:test', Snapshot::cacheTag('test'));
  }

  /**
   * The suggestions endpoint reads the saved copy and never builds one.
   */
  public function testSuggestionsEndpoint(): void {
    $controller = SuggestionsController::create($this->container);
    $data = json_decode((string) $controller->suggestions('test')->getContent(), TRUE);
    // Only the default synonyms: no copy yet, and none is built.
    $this->assertSame(['word'], array_values(array_unique(array_column($data['suggestions'], 'type'))));
    $this->assertNull($this->container->get('state')->get('meck_listing_filter_test.reads'));

    $this->container->get('meck_listing_filter.snapshot')->refresh('test');
    $response = $controller->suggestions('test');
    $data = json_decode((string) $response->getContent(), TRUE);
    $this->assertSame('Blue House', $data['suggestions'][0]['label']);
    $this->assertContains('meck_listing_filter:test', $response->getCacheableMetadata()->getCacheTags());
    $this->assertSame(404, $controller->suggestions('nope')->getStatusCode());

    $html = $this->renderBlock();
    $this->assertStringContainsString('role="combobox"', $html);
    $this->assertStringContainsString('data-mlf-suggest="/meck-listing-filter/suggestions/test"', $html);
  }

}
