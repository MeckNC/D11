<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_ordinance_listing\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The whole card opens the ordinance (1.0.10); a tap highlights the card.
 *
 * 1.0.11: a tap highlights that card, not the results box.
 *
 * Mike, Nov. 14, 2026: "On the ordinance page, in mobile, I click an
 * ordinance but nothing opens." Only the title text was a link (about 4% of
 * a phone card). The title link now stretches over the card (CSS ::after),
 * still one link per card with the title as its name.
 *
 * @group meck_ordinance_listing
 */
#[Group('meck_ordinance_listing')]
class MeckOrdinanceListingCardLinkTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_ordinance_listing']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Version 1.0.15.
   */
  public function testVersion(): void {
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_ordinance_listing');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.1.6', '>='), 'Version ' . $info['version'] . ' is at least 1.1.6.');
  }

  /**
   * One link per card: the title, to the ordinance (markup unchanged).
   */
  public function testOneLinkPerCard(): void {
    $card = [
      'url' => '/node/7',
      'title' => 'Noise ordinance',
      'summary' => 'Summary of the noise ordinance.',
      'topics' => ['Environment'],
      'date' => ['iso' => '2026-11-14T00:00:00-05:00', 'text' => 'Nov. 14, 2026'],
      'count' => ['n' => '12', 'label' => 'sections'],
    ];
    $build = [
      '#type' => 'component',
      '#component' => 'meck_ordinance_listing:ordinance-listing',
      '#props' => [
        'id' => 'meck-ol-test',
        'action' => '/ordinances#meck-ol-test-results',
        'card_level' => 'h3',
        'cards' => [$card, ['url' => '/node/8', 'title' => 'Zoning ordinance'] + $card],
      ],
    ];
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $doc = new \DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $xpath = new \DOMXPath($doc);
    $cards = $xpath->query('//li[contains(concat(" ", @class, " "), " meck-ol__card ")]');
    $this->assertSame(2, $cards->length);
    $urls = [];
    foreach ($cards as $li) {
      $links = $xpath->query('.//a[@href]', $li);
      $this->assertSame(1, $links->length);
      $a = $links->item(0);
      $this->assertStringContainsString('meck-ol__title', $a->parentNode->getAttribute('class'));
      $urls[] = $a->getAttribute('href');
    }
    $this->assertSame(['/node/7', '/node/8'], $urls);
  }

  /**
   * The title link's ::after box covers the card, above its text.
   */
  public function testCardIsTheTapTarget(): void {
    $path = \Drupal::service('extension.list.module')->getPath('meck_ordinance_listing');
    $css = file_get_contents($path . '/components/ordinance-listing/ordinance-listing.css');
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol__card\s*\{\s*position:\s*relative;\s*\}/', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__title a::after\s*\{[^}]*content:\s*"";[^}]*position:\s*absolute;[^}]*inset:\s*0;[^}]*z-index:\s*1;/', $css);
    // Nothing between the card and the link is positioned (that would make
    // it the ::after box's containing block and shrink the target).
    foreach (['meck-ol__main', 'meck-ol__title'] as $class) {
      $this->assertDoesNotMatchRegularExpression('/\.' . $class . '\s*\{[^}]*position:/', $css, $class);
    }
    // The stretched title link must still receive pointer events (do not
    // set pointer-events: none on the card, the title link or its ::after).
    $this->assertDoesNotMatchRegularExpression('/\.meck-ol__card[^{]*\{[^}]*pointer-events/', $css);
    $this->assertDoesNotMatchRegularExpression('/\.meck-ol__title a(?:::after)?[^{]*\{[^}]*pointer-events/', $css);
    // 1.0.15: clicks on the Search/Apply icon or label count as clicks on
    // the button. The card rules above stay unchanged.
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__submit > \*,\s*\.meck-ol \.meck-ol__apply > \*\s*\{\s*pointer-events:\s*none;/', $css);
    // Focus is still visible: on the card when :has() is supported.
    $this->assertMatchesRegularExpression('/@supports selector\(:has\(a\)\)\s*\{[^@]*\.meck-ol__card:has\(\.meck-ol__title a:focus-visible\)\s*\{\s*outline: 0\.25rem solid/', $css);
  }

  /**
   * A tap highlights the card only (1.0.11).
   *
   * Mike, Nov. 14, 2026: "When I click an ordinance to open, it highlights
   * the container div, not the specific ordinance card."
   */
  public function testTapHighlightsTheCardOnly(): void {
    $path = \Drupal::service('extension.list.module')->getPath('meck_ordinance_listing');
    $css = file_get_contents($path . '/components/ordinance-listing/ordinance-listing.css');
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    // No native tap highlight on the listing, region, card or link.
    $this->assertMatchesRegularExpression('/\.meck-ol,\s*\.meck-ol__region,\s*\.meck-ol__card,\s*\.meck-ol \.meck-ol__title a\s*\{\s*-webkit-tap-highlight-color:\s*transparent;\s*\}/', $css);
    // The ::after box covers the card's 4px top and 2px side/bottom border,
    // so it is the card's border box.
    $this->assertMatchesRegularExpression('/\.meck-ol__card\s*\{[^}]*border:\s*2px solid[^}]*border-top:\s*4px solid/', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__title a::after\s*\{\s*inset:\s*-4px -2px -2px;\s*\}/', $css);
    // A tap or click focus rings nothing; the theme's [tabindex]:focus rule
    // (0,2,0) is outweighed.
    $this->assertMatchesRegularExpression('/\.meck-ol\[tabindex="-1"\]:focus:not\(:focus-visible\),\s*\.meck-ol__region\[tabindex="-1"\]:focus:not\(:focus-visible\),\s*\.meck-ol \.meck-ol__title a:focus:not\(:focus-visible\)\s*\{\s*outline:\s*none;\s*\}/', $css);
    // Keyboard focus still shows: the generic link ring is not inside the
    // supports block, so browsers without :has() ring the link.
    $outside = preg_replace('/@supports[^{]*\{(?:[^{}]*\{[^}]*\})*\s*\}/', '', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol a:focus-visible,[^{]*\{\s*outline: 0\.25rem solid/', $outside);
    $this->assertDoesNotMatchRegularExpression('/a:focus-visible\s*\{\s*outline:\s*none/', $outside);
    // The press shows on the card.
    $this->assertMatchesRegularExpression('/\.meck-ol__card:active\s*\{[^}]*background-color:[^}]*border-color:\s*var\(--meck-ol-focus\);/', $css);
    // iOS needs a touch listener for :active.
    $js = file_get_contents($path . '/js/ordinance-listing.js');
    $this->assertStringContainsString("section.addEventListener('touchstart', () => {}, { passive: true });", $js);
  }

  /**
   * The summary text can be selected; the card still opens (1.0.12).
   */
  public function testSummaryIsSelectable(): void {
    $path = \Drupal::service('extension.list.module')->getPath('meck_ordinance_listing');
    $css = file_get_contents($path . '/components/ordinance-listing/ordinance-listing.css');
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    // Lifted above the link only when JS has marked the listing.
    $this->assertMatchesRegularExpression('/\.meck-ol--js \.meck-ol__summary\s*\{\s*position:\s*relative;\s*z-index:\s*2;\s*\}/', $css);
    $this->assertDoesNotMatchRegularExpression('/(^|\})\s*\.meck-ol__summary\s*\{[^}]*(position|z-index):/', $css);
    // The stretched link (z-index 1) and the 1.0.11 rules are still there.
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__title a::after\s*\{[^}]*z-index:\s*1;/', $css);
    $this->assertStringContainsString('-webkit-tap-highlight-color: transparent;', $css);
    $js = file_get_contents($path . '/js/ordinance-listing.js');
    $this->assertStringContainsString("section.classList.add('meck-ol--js');", $js);
    $this->assertStringContainsString("once('meck-ol-card', '.meck-ol__card', context)", $js);
    // Not when text is selected, after a drag, or on a control.
    $this->assertStringContainsString('selection.isCollapsed', $js);
    $this->assertStringContainsString('Math.hypot(event.clientX - down[0], event.clientY - down[1]) > 8', $js);
    $this->assertStringContainsString("event.target.closest('a[href], button, input, select, textarea, label, summary, [contenteditable], [tabindex]:not([tabindex=\"-1\"])')", $js);
    $this->assertStringContainsString('link.click();', $js);
    $this->assertStringContainsString("section.addEventListener('touchstart', () => {}, { passive: true });", $js);
  }

  /**
   * Search and Apply stay clickable (1.0.15).
   *
   * The theme's USWDS CSS floats every [type=search] input. The module
   * overrides that, keeps the buttons above a neighbouring stretched
   * link, and ignores pointer events on the icon and label.
   */
  public function testSearchButtonIsClickable(): void {
    $path = \Drupal::service('extension.list.module')->getPath('meck_ordinance_listing');
    $css = file_get_contents($path . '/components/ordinance-listing/ordinance-listing.css');
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__input\s*\{[^}]*float:\s*none;/', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__input\s*\{[^}]*width:\s*auto;/', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol__form\s*\{[^}]*position:\s*relative;[^}]*z-index:\s*2;/', $css);
    $this->assertMatchesRegularExpression('/\.meck-ol \.meck-ol__submit,[^{]*\.meck-ol \.meck-ol__apply\s*\{[^}]*z-index:\s*2;/', $css);
    $js = file_get_contents($path . '/js/ordinance-listing.js');
    $this->assertStringContainsString('form.querySelectorAll(\'button[type="submit"]\')', $js);
    $this->assertStringContainsString('form.requestSubmit(btn)', $js);
    $this->assertStringContainsString("if (event.target.closest('button, input, select, textarea'))", $js);
  }

}
