<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_optimize\Kernel;

use Drupal\Core\Site\Settings;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_optimize\LiveSite;
use Drupal\meck_optimize\Monsido;
use PHPUnit\Framework\Attributes\Group;

/**
 * Acquia Optimize reads the shared service account from Meck keys.
 */
#[Group('meck_optimize')]
class OptimizeSettingsKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'acquia_optimize', 'meck_keys', 'meck_optimize'];

  public function testSharedSettings(): void {
    $config = fn() => \Drupal::configFactory()->get('acquia_optimize.settings');
    // Nothing set: the module's own settings stay as they are.
    \Drupal::configFactory()->getEditable('acquia_optimize.settings')->set('api_key', 'site-own')->set('api_url', 'https://site.example/api')->save();
    $this->assertSame('site-own', $config()->get('api_key'));

    // An environment value (secrets.settings.php) wins on every site.
    $settings = Settings::getAll();
    $settings['meck_keys']['meck_optimize.api_key'] = 'shared-key';
    $settings['meck_keys']['meck_optimize.api_url'] = 'https://app1.monsido.com/api/';
    new Settings($settings);
    \Drupal::configFactory()->reset();
    $this->container->get('meck_keys.store')->resetDefinitions();
    $this->assertSame('shared-key', $config()->get('api_key'));
    $this->assertSame('https://app1.monsido.com/api', $config()->get('api_url'));
    $this->assertSame('WCAG21-AA', $config()->get('accessibility'));
    // The saved value underneath is not changed.
    $this->assertSame('site-own', \Drupal::configFactory()->getEditable('acquia_optimize.settings')->get('api_key'));

    // A value on this site's Keys and settings page works too.
    $settings['meck_keys'] = [];
    new Settings($settings);
    $this->container->get('meck_keys.store')->set('meck_optimize.api_key', 'page-key');
    $this->container->get('meck_keys.store')->set('meck_optimize.accessibility', 'WCAG22-AA');
    \Drupal::configFactory()->reset();
    $this->assertSame('page-key', $config()->get('api_key'));
    $this->assertSame('WCAG22-AA', $config()->get('accessibility'));

    // The page checks the URL and the WCAG level.
    $this->assertNotNull(meck_optimize_validate_url('http://insecure.example'));
    $this->assertNull(meck_optimize_validate_url('https://app1.monsido.com/api'));
    $this->assertNotNull(meck_optimize_validate_accessibility('WCAG9'));
  }

  public function testLiveSitesAndHealthPanel(): void {
    // On Prod the request host is the live address.
    $this->assertSame('health.mecknc.gov', LiveSite::host('health.mecknc.gov'));
    $this->assertSame('vote.mecknc.gov', LiveSite::host('vote.mecknc.gov'));
    $this->assertSame('mecknc.gov', Monsido::hostOf('https://www.mecknc.gov/'));
    $this->assertSame('HEALTH - MeckNC', Monsido::titleFor('health.mecknc.gov'));

    // The panel shows the numbers and links the pages to fix.
    $summary = [
      'domain' => ['title' => 'HLT - MeckNC', 'url' => 'https://health.mecknc.gov', 'last_scan' => '2026-12-01T15:39:04', 'pages' => 205, 'standard' => 'WCAG22-AA'],
      'accessibility' => ['errors' => 95.03, 'errors_warnings' => 84.5, 'checks_failing' => 11, 'pdfs' => 3],
      'seo' => ['compliance' => 84.54, 'errors' => 412],
      'broken_links' => 45,
      'spelling' => ['confirmed' => 1, 'potential' => 58],
      'top_pages' => [['title' => 'Live Well Grants', 'url' => 'https://health.mecknc.gov/live-well', 'local' => 'https://stage.example/live-well', 'broken_links' => 2]],
    ];
    $build = ['#theme' => 'meck_optimize_health', '#summary' => $summary, '#live_host' => 'health.mecknc.gov'];
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    foreach (['Site health', '95%', '85%', '45', 'Broken links', 'Live Well Grants', 'https://stage.example/live-well', '2026-12-01', 'WCAG22-AA'] as $text) {
      $this->assertStringContainsString($text, $html);
    }
    $note = ['#theme' => 'meck_optimize_health', '#note' => 'Not connected'];
    $this->assertStringContainsString('Not connected', (string) \Drupal::service('renderer')->renderInIsolation($note));
  }

}
