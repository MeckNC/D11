<?php

namespace Drupal\Tests\meck_cache\Kernel;

use Drupal\Core\Site\Settings;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_cache\Controller\NotifyController;
use Drupal\meck_cache\Notifier;
use Drupal\meck_cache\Sites;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the cross-site refresh notice, listing pages and site hosts.
 *
 * @group meck_cache
 */
class CrossSiteRefreshTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'node', 'meck_cache'];

  /**
   * Signed notices are accepted only when genuine and recent.
   */
  public function testSignature(): void {
    $now = 1765000000;
    $sig = Notifier::sign('news', $now);
    $this->assertTrue(Notifier::verify('news', $now, $sig, $now + 10));
    $this->assertFalse(Notifier::verify('events', $now, $sig, $now), 'Other type.');
    $this->assertFalse(Notifier::verify('news', $now, $sig, $now + 301), 'Too old.');
    $this->assertFalse(Notifier::verify('news', $now, 'x', $now), 'Bad signature.');
    $this->assertFalse(Notifier::verify('pages', $now, Notifier::sign('pages', $now), $now), 'Unknown type.');
    $this->assertSame('news', Notifier::typeForBundle('meck_news'));
    $this->assertSame('events', Notifier::typeForBundle('meck_event'));
    $this->assertNull(Notifier::typeForBundle('page'));
  }

  /**
   * The endpoint refreshes the listing tag only for a signed notice.
   */
  public function testEndpoint(): void {
    $checksum = $this->container->get('cache_tags.invalidator.checksum');
    $before = $checksum->getCurrentChecksum(['meck_remote_news']);
    $controller = NotifyController::create($this->container);

    $bad = $controller->receive(Request::create('/meck-cache/notify', 'POST', [], [], [], [], json_encode(['type' => 'news', 'ts' => time(), 'sig' => 'nope'])));
    $this->assertSame(403, $bad->getStatusCode());
    $this->assertSame($before, $checksum->getCurrentChecksum(['meck_remote_news']));

    $ts = $this->container->get('datetime.time')->getCurrentTime();
    $good = $controller->receive(Request::create('/meck-cache/notify', 'POST', [], [], [], [], json_encode(['type' => 'news', 'ts' => $ts, 'sig' => Notifier::sign('news', $ts)])));
    $this->assertSame(202, $good->getStatusCode());
    $this->assertNotSame($before, $checksum->getCurrentChecksum(['meck_remote_news']));
  }

  /**
   * Listing pages are remembered per type.
   */
  public function testListingPages(): void {
    $pages = $this->container->get('meck_cache.listing_pages');
    $pages->record('news', '/');
    $pages->record('news', '/news');
    $pages->record('events', '/calendar');
    $this->assertEqualsCanonicalizing(['/', '/news'], $pages->paths('news'));
    $this->assertSame(['/calendar'], $pages->paths('events'));
  }

  /**
   * Other sites come from the trusted host patterns; public hosts map.
   */
  public function testSites(): void {
    $settings = Settings::getAll();
    $settings['trusted_host_patterns'] = [
      '^county-mecklenburgmeostage\.prod\.acquia-sites\.com$',
      '^parks-mecklenburgmeostage\.prod\.acquia-sites\.com$',
      '^www\.mecknc\.gov$',
    ];
    new Settings($settings);
    $this->assertSame(['parks-mecklenburgmeostage.prod.acquia-sites.com'], Sites::otherHosts('county-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('www.mecknc.gov', Sites::publicHost('www.mecknc.gov'));
    // Cloudflare is off outside Prod by default.
    $this->assertFalse(Sites::cloudflareAllowed());
    $this->assertNull($this->container->get('meck_cache.cloudflare')->purge(['https://www.mecknc.gov/']));
  }

}
