<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Functional;

use Drupal\meck_typography\HowtoTabs;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The folded "Watch how-to video" panel on every MeckNC Typography tab (1.0.6).
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class HowtoTabsTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tab key => path.
   */
  private const PATHS = [
    'typography' => 'admin/config/mecknc/typography',
    'tokens' => 'admin/config/mecknc/typography/tokens',
    'overrides' => 'admin/config/mecknc/typography/settings',
    'export' => 'admin/config/mecknc/typography/export',
    'import' => 'admin/config/mecknc/typography/import',
  ];

  /**
   * Every tab ships its video, captions and transcript.
   */
  public function testFilesShipped(): void {
    $dir = \Drupal::moduleHandler()->getModule('meck_typography')->getPath() . '/howto/';
    $this->assertSame(array_keys(self::PATHS), array_keys(HowtoTabs::TABS));
    foreach (array_keys(HowtoTabs::TABS) as $tab) {
      foreach (['mp4', 'vtt', 'txt'] as $ext) {
        $file = $dir . 'meck_typography_' . $tab . '.' . $ext;
        $this->assertFileExists($file);
        $this->assertGreaterThan(100, filesize($file), $file);
      }
      $this->assertStringStartsWith('WEBVTT', file_get_contents($dir . 'meck_typography_' . $tab . '.vtt'));
    }
  }

  /**
   * Each tab shows the panel: folded, directions, shared player, new window.
   */
  public function testPanelOnEveryTab(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer meck typography', 'access administration pages']));
    $session = $this->assertSession();
    foreach (self::PATHS as $tab => $path) {
      [$label, , $directions] = HowtoTabs::TABS[$tab];
      $this->drupalGet($path);
      $session->statusCodeEquals(200);
      $panel = $session->elementExists('css', 'details.meck-howto-tab');
      $this->assertFalse($panel->hasAttribute('open'), "$tab panel is folded shut");
      $session->elementTextContains('css', 'details.meck-howto-tab > summary', "Watch how-to video: $label tab");
      $session->elementTextContains('css', 'details.meck-howto-tab p', $directions);
      // The shared player from meck_component_base (button + dialog).
      $session->elementExists('css', 'details.meck-howto-tab [data-meck-howto] button[data-meck-howto-open][type="button"]');
      $session->elementAttributeContains('css', 'details.meck-howto-tab video source', 'src', '/howto/meck_typography_' . $tab . '.mp4');
      $session->elementAttributeContains('css', 'details.meck-howto-tab video track', 'src', '/howto/meck_typography_' . $tab . '.vtt');
      $session->elementExists('css', 'details.meck-howto-tab .meck-howto__transcript');
      // Directions come before the player, the new-window link after it.
      $html = $panel->getHtml();
      $p = strpos($html, $directions);
      $player = strpos($html, 'data-meck-howto');
      $window = strpos($html, 'Open video in a new window');
      $this->assertTrue($p !== FALSE && $player !== FALSE && $window !== FALSE && $p < $player && $player < $window, "$tab order: directions, video, link");
      $link = $session->elementExists('xpath', '//details[contains(@class,"meck-howto-tab")]//a[normalize-space()="Open video in a new window"]');
      $this->assertStringContainsString('/howto/meck_typography_' . $tab . '.mp4', $link->getAttribute('href'));
      $this->assertSame('_blank', $link->getAttribute('target'));
      $this->assertSame('noopener', $link->getAttribute('rel'));
      // One panel per tab.
      $this->assertCount(1, $this->getSession()->getPage()->findAll('css', 'details.meck-howto-tab'));
    }
  }

  /**
   * No video file, no panel; the tab still works.
   */
  public function testNoVideoNoPanel(): void {
    $this->assertNull(HowtoTabs::files('no_such_tab'));
    $this->assertSame([], HowtoTabs::build('no_such_tab'));
  }

}
