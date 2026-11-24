<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Admin page access, add color, contrast message, hide and tokens output.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class MeckColorsAdminTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['meck_component_base', 'meck_colors'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Access, CRUD through the UI, contrast message, hide and the stylesheet.
   */
  public function testAdminWorkflow(): void {
    // Anonymous users and users without the permission get 403.
    $this->drupalGet('admin/config/mecknc/colors');
    $this->assertSession()->statusCodeEquals(403);
    $this->drupalLogin($this->drupalCreateUser(['access administration pages']));
    $this->drupalGet('admin/config/mecknc/colors');
    $this->assertSession()->statusCodeEquals(403);

    $admin = $this->drupalCreateUser(['administer meck colors', 'access administration pages']);
    $this->drupalLogin($admin);
    $this->drupalGet('admin/config/mecknc/colors');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('County 2027');
    $this->assertSession()->pageTextContains('Park and Rec');
    $this->assertSession()->pageTextContains('County 2020');
    $this->assertSession()->pageTextContains('#337687');

    // Add a color: the save message carries the "Aa" contrast check.
    $this->drupalGet('admin/config/mecknc/colors/color/add', ['query' => ['group' => 'county_2027']]);
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'group' => 'county_2027',
      'label' => 'Test Coral',
      'color_key' => 'test_coral',
      'hex' => 'ff7f50',
    ], 'Save');
    $this->assertSession()->pageTextContains('Saved Test Coral #FF7F50');
    $this->assertSession()->pageTextContains('"Aa" check');
    $this->resetAll();
    $color = \Drupal::entityTypeManager()->getStorage('meck_color')->loadUnchanged('county_2027__test_coral');
    $this->assertNotNull($color);
    $this->assertSame('#FF7F50', $color->getHex());
    $this->assertCount(6, $color->getShades()['dark']);

    // The stylesheet on the front end has the new core token.
    $css = \Drupal::service('meck_colors.palette')->css()['css'];
    $this->assertStringContainsString('--meck-county-2027-test-coral: #FF7F50;', $css);
    $this->drupalGet('<front>');
    $this->assertSession()->responseMatches('#meck-colors/meck-colors-[0-9a-f]+\.css|id="meck-colors-tokens"#');

    // Hide (no delete): the entity stays, the token stays.
    $this->drupalGet('admin/config/mecknc/colors/color/county_2027__test_coral');
    $this->submitForm(['hidden' => TRUE], 'Save');
    $this->resetAll();
    $color = \Drupal::entityTypeManager()->getStorage('meck_color')->loadUnchanged('county_2027__test_coral');
    $this->assertTrue($color->isHidden());
    $this->assertStringContainsString('--meck-county-2027-test-coral', \Drupal::service('meck_colors.palette')->css()['css']);

    // The tokens page lists semantic tokens.
    $this->drupalGet('admin/config/mecknc/colors/tokens');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('--meck-color-primary');
  }

}
