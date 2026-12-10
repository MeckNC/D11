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
  protected function renderBlock(array $query = [], array $extra = []): string {
    $request = Request::create('/things', 'GET', $query);
    $this->container->get('request_stack')->push($request);
    $settings = $extra + [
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
    // 1.4.0: grid listings show 20 a page, whatever per_page says.
    $this->assertStringContainsString('Showing 1 – 4 of 4 things', $html);
    $this->assertStringContainsString('mlf--grid', $html);
    $this->assertStringContainsString('meck-button meck-button--solid meck-button--green mlf__submit', $html);
    $this->assertStringContainsString('Red <span class="mlf__option-count" data-mlf-count>(2)</span>', $html);
    $this->assertStringContainsString('Blue House', $html);
    $this->assertStringContainsString('Red Mill', $html);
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
   * Heading and result title level and style (1.7.0).
   */
  public function testHeadingLevels(): void {
    $html = $this->renderBlock();
    $this->assertMatchesRegularExpression('#<h2 class="mlf__heading" id="[^"]+">Filters</h2>#', $html);
    $this->assertStringContainsString('<h3 class="mlf-card__title">', $html);
    $this->assertStringNotContainsString('meckco-heading-', $html);

    $html = $this->renderBlock([], [
      'heading_level' => '3',
      'heading_display' => 'hidden',
      'card_level' => '4',
      'card_display' => '5',
    ]);
    $this->assertMatchesRegularExpression('#<h3 class="mlf__heading visually-hidden" id="[^"]+">Filters</h3>#', $html);
    $this->assertStringContainsString('<h4 class="mlf-card__title meckco-heading-5">', $html);
    $this->assertStringNotContainsString('<h2 class="mlf__heading', $html);

    // Unknown values fall back; cards have no hidden style.
    $this->assertSame(['3', ''], MeckListingFilterBlock::headingValues('9', 'hidden', '3', FALSE));
    $this->assertSame(['1', '2'], MeckListingFilterBlock::headingValues('1', '2', '3'));
  }

  /**
   * 1.4.0: Show 20 / 50 / 100, grid and list views, photos and placeholders.
   */
  public function testViewsAndPerPage(): void {
    $items = [];
    for ($i = 1; $i <= 25; $i++) {
      $items[] = [
        'id' => 'p' . $i,
        'title' => sprintf('Place %02d', $i),
        'url' => 'https://example.com/p' . $i,
        'summary' => '',
        'image' => $i === 1 ? ['src' => 'https://mecknc.widen.net/content/abc/web/place.jpg?v=1&w=800', 'alt' => 'A place'] : NULL,
        'address' => '',
        'tag' => '',
        'icons' => [],
        'facets' => [],
        'text' => '',
      ];
    }
    $this->container->get('state')->set('meck_listing_filter_test.items', $items);

    $html = $this->renderBlock();
    $this->assertStringContainsString('Showing 1 – 20 of 25 things', $html);
    $this->assertStringContainsString('mlf--view-grid', $html);
    $this->assertMatchesRegularExpression('#<label class="mlf__sort-label" for="[^"]+-per">Show</label>#', $html);
    $this->assertStringContainsString('<option value="20" selected>20</option>', $html);
    $this->assertStringContainsString('aria-pressed="true" data-mlf-view="grid"', $html);
    $this->assertStringContainsString('aria-pressed="false" data-mlf-view="list"', $html);
    $this->assertStringContainsString('<span class="visually-hidden">Grid view</span>', $html);
    $this->assertStringContainsString('aria-live="polite" data-mlf-live', $html);
    // The photo is decorative (the title names the place), sized for 1-4
    // columns. Cards without a photo use the no-image variant: no empty
    // image box.
    $this->assertStringContainsString('w=400 400w', $html);
    $this->assertStringContainsString('w=1200 1200w', $html);
    $this->assertMatchesRegularExpression('#<img src="https://mecknc\.widen\.net/[^"]+"[^>]* alt="" role="presentation" loading="lazy"#', $html);
    $this->assertStringContainsString('mlf-card mlf-card--no-image', $html);
    $this->assertStringNotContainsString('mlf-card__image--none', $html);
    $this->assertStringNotContainsString('<img src=""', $html);
    // Page 2 keeps the view and page size.
    $this->assertStringContainsString('page=1', $html);

    $html = $this->renderBlock(['view' => 'list', 'per' => '50']);
    $this->assertStringContainsString('Showing 1 – 25 of 25 things', $html);
    $this->assertStringContainsString('mlf--view-list', $html);
    $this->assertStringContainsString('<option value="50" selected>50</option>', $html);
    $this->assertStringContainsString('aria-pressed="true" data-mlf-view="list"', $html);
    $this->assertStringContainsString('name="view" value="list" data-mlf-view-input', $html);

    $html = $this->renderBlock(['view' => 'list', 'page' => '1']);
    $this->assertStringContainsString('Showing 21 – 25 of 25 things', $html);
    $this->assertMatchesRegularExpression('#class="mlf__pager-link" href="[^"]*view=list#', $html);

    // Bad values fall back to the defaults.
    $html = $this->renderBlock(['view' => 'tiles', 'per' => '7']);
    $this->assertStringContainsString('Showing 1 – 20 of 25 things', $html);
    $this->assertStringContainsString('mlf--view-grid', $html);

    // Parks get the park illustration in place of the gray block.
    $this->assertNull(MeckListingFilterBlock::placeholder('test'));
    $park = MeckListingFilterBlock::placeholder('parks');
    $this->assertStringContainsString('images/park-placeholder-800.webp', $park['src']);
    $this->assertStringContainsString('park-placeholder-1200.webp 1200w', $park['srcset']);
    $this->assertSame('', $park['alt']);
    $this->assertFileExists(DRUPAL_ROOT . '/' . $this->container->get('extension.list.module')->getPath('meck_listing_filter') . '/images/park-placeholder-400.webp');

    $this->assertSame('', MeckListingFilterBlock::srcset('https://example.com/a.jpg?w=800'));
    $this->assertSame('', MeckListingFilterBlock::srcset('https://mecknc.widen.net/a.jpg?w=831&h=531'));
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
