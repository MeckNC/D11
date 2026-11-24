<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_hero_search\Suggestion\Source\SearchStaxPopularSource;
use Drupal\meck_hero_search\Suggestion\SuggestionSources;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use PHPUnit\Framework\Attributes\Group;

/**
 * 1.4.0: the combobox hook-up and the two Suggested pills lists.
 *
 * Runs without Search suggest (meck_search_suggest): the hero is then the
 * same as 1.3.2 apart from data-meck-suggest. The SearchStax list is tested
 * with a stand-in for Search suggest's popular-terms service (no network).
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class SearchStaxListKernelTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_hero_search']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * A stand-in for meck_search_suggest.popular.
   */
  protected function fakePopular(array $terms, bool $available = TRUE): object {
    return new class($terms, $available) {

      public int $refreshed = 0;

      public function __construct(public array $list, public bool $ok) {}

      public function configured(): bool {
        return TRUE;
      }

      public function available(): bool {
        return $this->ok;
      }

      public function terms(): array {
        return $this->ok ? $this->list : [];
      }

      public function refresh(): bool {
        $this->refreshed++;
        return $this->ok;
      }

      public function cron(): bool {
        return $this->refresh();
      }

    };
  }

  /**
   * A block plugin with the given data.
   */
  protected function block(array $data = []): object {
    return \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => $data]);
  }

  /**
   * Without Search suggest: 1.3.2 output plus data-meck-suggest; Not connected.
   */
  public function testWithoutSearchSuggest(): void {
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('meck_search_suggest'));
    $build = $this->block()->build();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertMatchesRegularExpression('#<input[^>]+name="keyword"[^>]+data-meck-suggest>#', $html);
    $this->assertStringNotContainsString('role="combobox"', $html);
    $this->assertNotContains('meck_search_suggest/combobox', $build['#attached']['library'] ?? []);
    $source = \Drupal::service('meck_hero_search.source.searchstax');
    $this->assertFalse($source->isAvailable());
    $this->assertStringStartsWith('Not connected', $source->status());
    $this->assertSame([], $source->fetch());

    $form = $this->block()->blockForm([], (new FormState())->setUserInput([]));
    $suggested = $form['popular']['suggested'];
    $this->assertSame(['ga4', 'searchstax'], array_values(array_intersect(array_keys($suggested), ['ga4', 'searchstax'])));
    $this->assertSame('fieldset', $suggested['ga4']['#type']);
    $this->assertSame('Google Analytics (GA4) top searches', (string) $suggested['ga4']['#title']);
    $this->assertSame('fieldset', $suggested['searchstax']['#type']);
    $this->assertSame('SearchStax popular searches', (string) $suggested['searchstax']['#title']);
    $this->assertSame('SearchStax popular searches are unavailable right now.', (string) $suggested['searchstax']['unavailable']['#value']);
    $this->assertArrayNotHasKey('approve', $suggested['searchstax']);
  }

  /**
   * Two lists with own counts; one pill per term; GA4 rows never changed.
   */
  public function testTwoLists(): void {
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $store->rerank([['term' => 'permits', 'count' => 1234], ['term' => 'trash', 'count' => 7]], 'ga4', 30);
    $fake = $this->fakePopular([['term' => 'Permits', 'count' => 50], ['term' => 'jobs', 'count' => 2000]]);
    $this->container->set('meck_hero_search.source.searchstax', new SearchStaxPopularSource($fake));

    $form = $this->block()->blockForm([], (new FormState())->setUserInput([]));
    $suggested = $form['popular']['suggested'];
    $ga4 = array_map('strval', $suggested['ga4']['approve']['#options']);
    $sx = array_map('strval', $suggested['searchstax']['approve']['#options']);
    $this->assertSame('permits (1,234<span class="visually-hidden"> views</span>)', $ga4['permits']);
    $this->assertSame('Permits (50<span class="visually-hidden"> views</span>)', $sx['permits']);
    $this->assertSame('jobs (2,000<span class="visually-hidden"> views</span>)', $sx['jobs']);
    $this->assertSame(['jobs', 'permits'], array_keys($sx));
    $this->assertStringContainsString('(3 waiting', (string) $suggested['#title']);

    // Ticked in both lists = one pill; GA4 spelling kept.
    $s = new FormState();
    $s->setValues([
      'text' => ['heading' => 'How can we help you today?', 'heading_level' => '1'],
      'popular' => [
        'pills' => [],
        'suggested' => [
          'ga4' => ['approve' => ['permits' => 'permits'], 'dismiss' => []],
          'searchstax' => ['approve' => ['permits' => 'permits', 'jobs' => 'jobs'], 'dismiss' => []],
        ],
      ],
    ]);
    $block = $this->block();
    $block->blockSubmit([], $s);
    $pills = $block->getConfiguration()['data']['pills'];
    $this->assertSame(['permits', 'jobs'], array_column($pills, 'term'));

    // Dismissing a SearchStax-only term: a dismissed row with no count.
    $s = new FormState();
    $s->setValues([
      'text' => ['heading' => 'How can we help you today?', 'heading_level' => '1'],
      'popular' => [
        'pills' => [],
        'suggested' => ['searchstax' => ['approve' => [], 'dismiss' => ['jobs' => 'jobs']]],
      ],
    ]);
    $this->block()->blockSubmit([], $s);
    $all = $store->all();
    $this->assertSame('dismissed', $all['jobs']['status']);
    $this->assertSame(0, $all['jobs']['count']);
    $this->assertSame('searchstax', $all['jobs']['source']);
    // GA4 rows and counts unchanged by the SearchStax list.
    $this->assertSame(1234, SuggestionStore::countFor($all['permits'], 30));
    $this->assertSame('ga4', $all['permits']['source']);
    // Top N automatic stays GA4 only.
    $this->assertSame(['permits', 'trash'], array_column($store->top(30, 8), 'term'));
    // The GA4 re-rank never touches the SearchStax-sourced row.
    $store->rerank([['term' => 'permits', 'count' => 10]], 'ga4', 30);
    $this->assertSame('searchstax', $store->all()['jobs']['source']);
    // jobs is dismissed: gone from the SearchStax list.
    $form = $this->block()->blockForm([], (new FormState())->setUserInput([]));
    $this->assertArrayNotHasKey('jobs', $form['popular']['suggested']['searchstax']['approve']['#options']);
  }

  /**
   * A failed fetch: unavailable note only; GA4 list unchanged.
   */
  public function testUnavailable(): void {
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $store->rerank([['term' => 'permits', 'count' => 1234]], 'ga4', 30);
    $this->container->set('meck_hero_search.source.searchstax', new SearchStaxPopularSource($this->fakePopular([['term' => 'x', 'count' => 1]], FALSE)));
    $form = $this->block()->blockForm([], (new FormState())->setUserInput([]));
    $this->assertArrayHasKey('permits', $form['popular']['suggested']['ga4']['approve']['#options']);
    $this->assertArrayHasKey('unavailable', $form['popular']['suggested']['searchstax']);
    // SuggestionSources::refresh() never adds SearchStax terms to the store.
    $this->container->set('meck_hero_search.source.searchstax', new SearchStaxPopularSource($this->fakePopular([['term' => 'never stored', 'count' => 9]])));
    $sources = new SuggestionSources($store, \Drupal::service('logger.factory'));
    $sources->addSource(\Drupal::service('meck_hero_search.source.searchstax'));
    $sources->refresh();
    $this->assertArrayNotHasKey('never stored', $store->all());
  }

}
