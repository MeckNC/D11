<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The settings page confirms a save in the form, not as a landmark (1.5.4).
 *
 * Claro prints core status messages in a role="contentinfo" container,
 * which sits inside main (axe: landmark-contentinfo-is-top-level). The
 * settings form shows its own role="status" message instead.
 *
 * @group responsive_table_builder
 */
#[Group('responsive_table_builder')]
class SettingsSavedStatusTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['responsive_table_builder'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'claro';

  /**
   * Save shows one inline status message, once, and no contentinfo.
   */
  public function testSavedStatus(): void {
    $this->drupalLogin($this->drupalCreateUser(['administer site configuration', 'access administration pages']));
    $this->drupalGet('admin/config/content/responsive-table-builder');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementNotExists('css', '.rtb-settings-saved');
    // The ink styles are offered as Black (#333333); "ink" is gone.
    // Picker everywhere: the text color is a meck_color_picker (radios).
    $this->assertSession()->elementNotExists('css', 'select[name="pairs[color-overlay-gray][text_ref]"]');
    $this->assertSession()->elementNotExists('css', 'input[name="pairs[color-overlay-gray][text_ref]"][value="ink"]');
    $this->assertSession()->elementExists('css', '[data-meck-color-picker] input[name="pairs[color-overlay-gray][text_ref]"][value="county_2020/black"][checked]');
    $this->submitForm([], 'Save configuration');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementTextEquals('css', 'div.rtb-settings-saved[role="status"]', 'The configuration options have been saved.');
    $this->assertSession()->elementNotExists('css', '[role="contentinfo"]');
    $this->assertSession()->elementNotExists('css', '[data-drupal-messages] .messages');
    $styles = $this->config('responsive_table_builder.settings')->get('header_styles');
    $this->assertSame('county_2020/black', $styles['secondary-color-gold']['text_ref']);
    // Shown once.
    $this->drupalGet('admin/config/content/responsive-table-builder');
    $this->assertSession()->elementNotExists('css', '.rtb-settings-saved');
  }

}
