<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use PHPUnit\Framework\Attributes\Group;

/**
 * Admin page access, cards, Add font / Add style and front-end safety.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyAdminTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * End-to-end admin flow.
   */
  public function testAdminFlow(): void {
    // Anonymous is denied.
    $this->drupalGet('/admin/config/mecknc/typography');
    $this->assertSession()->statusCodeEquals(403);

    $admin = $this->drupalCreateUser(['administer meck typography', 'access administration pages']);
    $this->drupalLogin($admin);

    $this->drupalGet('/admin/config/mecknc/typography');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('MeckNC Typography');
    $this->assertSession()->pageTextContains('Sample text');
    $this->assertSession()->pageTextContains('Preview size');
    $this->assertSession()->pageTextContains('Desktop');
    $this->assertSession()->pageTextContains('Mobile');
    $this->assertSession()->pageTextContains('The quick brown fox jumps over the lazy dog');
    $this->assertSession()->pageTextContains('Roboto');
    $this->assertSession()->pageTextContains('Merriweather');
    $this->assertSession()->pageTextContains('Full preview');
    $this->assertSession()->elementExists('css', 'iframe.meck-type-full__frame');
    $this->assertSession()->pageTextContains('WCAG 2.2');
    $this->assertSession()->responseContains('--meck-type-h1-size');
    $this->assertSession()->linkExists('Add font');
    $this->assertSession()->linkExists('Add style');
    $this->assertSession()->elementsCount('css', '[data-meck-style]', 33);
    $this->assertSession()->elementsCount('css', '[data-meck-font]', 4);

    // Add a font.
    $this->clickLink('Add font');
    $this->submitForm([
      'label' => 'Test Sans',
      'id' => 'test_sans',
      'family' => 'Test Sans',
      'stack' => '"Test Sans", Arial, sans-serif',
      'font_weights' => '400, 700',
    ], 'Save');
    $this->assertSession()->pageTextContains('Added font Test Sans.');

    // Add a style with a small body size: saved, with a WCAG warning.
    $this->drupalGet('/admin/config/mecknc/typography/style/add');
    $this->submitForm([
      'label' => 'Tiny body',
      'id' => 'tiny_body',
      'element' => 'paragraph',
      'font' => 'test_sans',
      'font_weight' => 400,
      'size_desktop' => '0.75rem',
      'size_mobile' => '0.75rem',
      'line_height_desktop' => '1.2',
      'line_height_mobile' => '1.2',
    ], 'Save');
    $this->assertSession()->pageTextContains('Added style Tiny body.');
    $this->assertSession()->pageTextContains('WCAG 2.2 notes (saved anyway)');
    $this->assertNotNull(MeckTypeStyle::load('tiny_body'));

    // Non-rem size is rejected.
    $this->drupalGet('/admin/config/mecknc/typography/style/add');
    $this->submitForm([
      'label' => 'Pixel style',
      'id' => 'pixel_style',
      'size_desktop' => '18px',
      'size_mobile' => '1rem',
    ], 'Save');
    $this->assertSession()->pageTextContains('Size must be a rem value');

    // Tokens page.
    $this->drupalGet('/admin/config/mecknc/typography/tokens');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('--meck-type-body-size');
    $this->assertSession()->pageTextContains('--meck-font-test-sans');

    // Front end: tokens attached, but no element styling from this module.
    $this->drupalLogout();
    $this->drupalGet('/user/login');
    $html = $this->getSession()->getPage()->getContent();
    $this->assertMatchesRegularExpression('#meck-typography-[0-9a-f]{12}\.css#', $html);
    $this->assertStringNotContainsString('meck-typography-admin.css', $html);
  }

}
