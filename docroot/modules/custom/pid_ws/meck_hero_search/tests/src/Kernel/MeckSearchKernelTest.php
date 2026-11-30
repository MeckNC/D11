<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_hero_search\Form\MeckSearchForm;
use Drupal\meck_hero_search\Ga4\Ga4Client;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\SitePills;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Appearance > Meck Search (1.5.0).
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
#[RunTestsInSeparateProcesses]
class MeckSearchKernelTest extends KernelTestBase {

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
   * Site-wide settings with capsules.
   */
  protected function setPills(array $pills, string $heading = 'Popular searches'): void {
    \Drupal::configFactory()->getEditable(SitePills::CONFIG)->setData([
      'heading' => $heading,
      'pills' => $pills,
      'header' => TRUE,
    ])->save();
  }

  /**
   * Installed defaults, links, and top-search status (suggest, not replace).
   */
  public function testCapsulesAndStatus(): void {
    $site = \Drupal::service('meck_hero_search.site_pills');
    $this->assertSame(['heading' => 'Popular searches', 'pills' => [], 'header' => TRUE], $site->settings());

    $this->setPills([
      ['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes', 'link' => ''],
      ['label' => 'Old topic', 'type' => 'term', 'term' => 'old topic', 'link' => ''],
      ['label' => 'Jobs', 'type' => 'link', 'term' => '', 'link' => 'https://hr.mecknc.gov'],
    ]);
    $links = $site->links();
    $this->assertSame('/search?keyword=pay%20taxes', $links[0]['href']);
    $this->assertSame('https://hr.mecknc.gov', $links[2]['href']);
    $this->assertSame('_blank', $links[2]['attributes']['target']);

    // No GA4 data yet.
    $this->assertSame('nodata', SitePills::status($site->pills()[0], $site->top())['state']);

    // GA4 suggests terms. Live capsules never change.
    $days = \Drupal::service('meck_hero_search.ga4_settings')->rangeDays();
    \Drupal::service('meck_hero_search.suggestion_store')->rerank([
      ['term' => 'pay taxes', 'count' => 90],
      ['term' => 'parks', 'count' => 50],
    ], 'ga4', $days);
    $top = $site->top();
    $this->assertCount(3, $site->pills(), 'GA4 never replaces capsules.');
    $this->assertSame(['state' => 'top', 'rank' => 1, 'count' => 90], SitePills::status($site->pills()[0], $top));
    $this->assertSame('dropped', SitePills::status($site->pills()[1], $top)['state']);
    $this->assertSame('link', SitePills::status($site->pills()[2], $top)['state']);

    // The page flags the dropped capsule in words and suggests "parks" only.
    $form = \Drupal::formBuilder()->getForm(MeckSearchForm::class);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringContainsString('No longer a top search', $html);
    $this->assertStringContainsString('meck-search-row--dropped', $html);
    $this->assertStringContainsString('Top search #1', $html);
    $this->assertStringContainsString('One live capsule is no longer a top search', $html);
    $this->assertStringContainsString('parks', $html);
  }

  /**
   * Fetch now (1.7.1): shown, but off until Google Analytics is connected.
   */
  public function testFetchNowNeedsConnection(): void {
    $form = \Drupal::formBuilder()->getForm(MeckSearchForm::class);
    $button = $form['suggestions']['fetch']['fetch_now'];
    $this->assertSame('Fetch now', (string) $button['#value']);
    $this->assertTrue($button['#disabled']);
    $this->assertTrue($form['suggestions']['#open'], 'Open when there is nothing to pick yet.');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($form);
    $this->assertStringContainsString('Fetch now works once Google Analytics is connected', $html);
    $this->assertStringContainsString('/admin/config/meck-components/keys', $html);

    // Pressing it anyway saves nothing and says why.
    $this->setPills([['label' => 'Recycling', 'type' => 'link', 'term' => '', 'link' => '/recycling']]);
    $state = (new FormState())->setValues(['heading' => 'Changed', 'op' => 'Fetch now'])
      ->setTriggeringElement($button);
    \Drupal::formBuilder()->submitForm(MeckSearchForm::class, $state);
    $this->assertNotSame('Changed', \Drupal::service('meck_hero_search.site_pills')->settings()['heading']);
  }

  /**
   * This site's public address (1.7.1) wins over the address it is open on.
   */
  public function testPublicHost(): void {
    $settings = \Drupal::service('meck_hero_search.ga4_settings');
    $this->assertSame('', $settings->publicHost());
    $settings->setScope('site', []);
    $settings->setPublicHost('https://WWW.MeckNC.gov/home');
    $this->assertSame('www.mecknc.gov', $settings->publicHost());
    $this->assertSame('www.mecknc.gov', $settings->siteHost());
    $this->assertSame(['www.mecknc.gov'], $settings->resolvedHosts());
    $settings->setPublicHost('');
    $this->assertSame('', $settings->publicHost());

    // The form refuses a value that is not a host name, and saves a good one.
    $state = (new FormState())->setValues([
      'heading' => 'Popular searches',
      'pills' => [],
      'scope' => 'site',
      'public_host' => 'not a host!',
      'hosts' => '',
      'op' => 'Save configuration',
    ]);
    \Drupal::formBuilder()->submitForm(MeckSearchForm::class, $state);
    $this->assertArrayHasKey('public_host', $state->getErrors());
    $state->setValue('public_host', 'parks.mecknc.gov');
    $state->clearErrors();
    \Drupal::formBuilder()->submitForm(MeckSearchForm::class, $state);
    $this->assertSame([], array_map('strval', $state->getErrors()));
    $this->assertSame('parks.mecknc.gov', $settings->publicHost());
    $html = (string) \Drupal::service('renderer')->renderInIsolation(\Drupal::formBuilder()->getForm(MeckSearchForm::class));
    $this->assertStringContainsString("This site's address only (parks.mecknc.gov)", $html);
  }

  /**
   * Saving the form: ticked suggestions are added, removed rows go.
   */
  public function testFormSubmit(): void {
    $this->setPills([
      ['label' => 'Old topic', 'type' => 'term', 'term' => 'old topic', 'link' => ''],
    ]);
    $days = \Drupal::service('meck_hero_search.ga4_settings')->rangeDays();
    \Drupal::service('meck_hero_search.suggestion_store')->rerank([['term' => 'parks', 'count' => 5]], 'ga4', $days);
    $state = (new FormState())->setValues([
      'heading' => 'Top searches',
      'pills' => [
        ['label' => 'Old topic', 'target' => 'old topic', 'remove' => 1],
        ['label' => 'Recycling', 'target' => '/recycling', 'remove' => 0],
      ],
      'add' => ['parks' => 'parks'],
      'header' => 1,
      'scope' => 'list',
      'hosts' => "https://Parks.MeckNC.gov/path\nbad host!",
      'op' => 'Save configuration',
    ]);
    \Drupal::formBuilder()->submitForm(MeckSearchForm::class, $state);
    $this->assertNotEmpty($state->getErrors(), 'A bad host name is refused.');

    $state->setValue('hosts', 'https://Parks.MeckNC.gov/path');
    $state->clearErrors();
    \Drupal::formBuilder()->submitForm(MeckSearchForm::class, $state);
    $this->assertSame([], array_map('strval', $state->getErrors()));
    $saved = \Drupal::service('meck_hero_search.site_pills')->settings();
    $this->assertSame('Top searches', $saved['heading']);
    $this->assertSame(['Recycling', 'Parks'], array_column($saved['pills'], 'label'));
    $this->assertSame('link', $saved['pills'][0]['type']);
    $settings = \Drupal::service('meck_hero_search.ga4_settings');
    $this->assertSame('list', $settings->scope());
    $this->assertSame(['parks.mecknc.gov'], $settings->resolvedHosts());
  }

  /**
   * "Search terms from": scopes, hosts, and the GA4 report filter.
   */
  public function testScopeAndReportFilter(): void {
    $this->assertSame(['parks.mecknc.gov', 'www.mecknc.gov'], Ga4Settings::cleanHosts("HTTPS://parks.mecknc.gov/x, www.mecknc.gov\nwww.mecknc.gov\nnot a host"));
    $settings = \Drupal::service('meck_hero_search.ga4_settings');
    // Without meck_regions there is no site role: county-wide.
    $this->assertSame('all', $settings->scope());
    $this->assertSame([], $settings->resolvedHosts());

    $settings->setScope('site', []);
    $request = Request::create('https://parks.mecknc.gov/');
    \Drupal::requestStack()->push($request);
    $this->assertSame(['parks.mecknc.gov'], $settings->resolvedHosts());
    \Drupal::requestStack()->pop();
    // Cron without a real host remembers the last real one.
    \Drupal::requestStack()->push(Request::create('http://default/'));
    $this->assertSame(['parks.mecknc.gov'], $settings->resolvedHosts());
    \Drupal::requestStack()->pop();

    $plain = Ga4Client::body(30, 100);
    $this->assertSame('eventName', $plain['dimensionFilter']['filter']['fieldName']);
    $scoped = Ga4Client::body(30, 100, ['parks.mecknc.gov']);
    $expressions = $scoped['dimensionFilter']['andGroup']['expressions'];
    $this->assertSame('eventName', $expressions[0]['filter']['fieldName']);
    $this->assertSame('hostName', $expressions[1]['filter']['fieldName']);
    $this->assertSame(['parks.mecknc.gov'], $expressions[1]['filter']['inListFilter']['values']);
  }

  /**
   * Hero search: site-wide capsules for new blocks, own pills for old ones.
   */
  public function testHeroBlockUsesSitePills(): void {
    $this->setPills([['label' => 'Site pill', 'type' => 'term', 'term' => 'site pill', 'link' => '']], 'Try these');
    $manager = \Drupal::service('plugin.manager.block');
    $render = static fn(array $config): string => (string) \Drupal::service('renderer')->renderInIsolation($manager->createInstance('meck_hero_search', $config)->build());

    // New block: defaults, so site-wide.
    $this->assertTrue(HeroSearchData::defaults()['pills_site']);
    $html = $render([]);
    $this->assertStringContainsString('Site pill', $html);
    $this->assertStringContainsString('Try these', $html);

    // Block with its own pills.
    $html = $render(['data' => ['pills_site' => FALSE, 'pills' => [['label' => 'Own pill', 'type' => 'term', 'term' => 'own']]]]);
    $this->assertStringContainsString('Own pill', $html);
    $this->assertStringNotContainsString('Site pill', $html);

    // Saved data without the key (before 1.5.0) keeps its own pills.
    $this->assertFalse(HeroSearchData::normalize(['pills' => []])['pills_site']);
  }

}
