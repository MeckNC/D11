<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Functional;

use Drupal\meck_colors\Entity\MeckColor;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Export and Import tabs: access, download, preview, confirm, errors.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class MeckColorsExchangeUiTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'meck_component_base', 'meck_colors'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Writes a JSON file for upload and returns its path.
   */
  protected function jsonFile(string $name, array|string $data): string {
    $path = $this->tempFilesDirectory . '/' . $name;
    file_put_contents($path, is_string($data) ? $data : json_encode($data, JSON_PRETTY_PRINT));
    return $path;
  }

  /**
   * The current hex of a color, read fresh from storage.
   */
  protected function hex(string $id): ?string {
    $color = \Drupal::entityTypeManager()->getStorage('meck_color')->loadUnchanged($id);
    return $color ? $color->get('hex') : NULL;
  }

  /**
   * Access, download, preview, confirm, cancel, errors and no deletes.
   */
  public function testExportImport(): void {
    // Access denied without the colors permission.
    foreach (['export', 'import'] as $page) {
      $this->drupalGet("admin/config/mecknc/colors/$page");
      $this->assertSession()->statusCodeEquals(403);
    }
    $this->drupalLogin($this->drupalCreateUser(['access administration pages']));
    foreach (['export', 'import'] as $page) {
      $this->drupalGet("admin/config/mecknc/colors/$page");
      $this->assertSession()->statusCodeEquals(403);
    }

    $this->drupalLogin($this->drupalCreateUser(['administer meck colors', 'access administration pages']));
    $this->drupalPlaceBlock('local_tasks_block');
    // Tabs on the colors admin.
    $this->drupalGet('admin/config/mecknc/colors');
    $this->assertSession()->linkByHrefExists('/admin/config/mecknc/colors/export');
    $this->assertSession()->linkByHrefExists('/admin/config/mecknc/colors/import');

    // Export: the button downloads the JSON file.
    $this->drupalGet('admin/config/mecknc/colors/export');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('What the file holds');
    $this->assertSession()->pageTextContains('drush meck-colors:export');
    $this->submitForm([], 'Download JSON file');
    $this->assertSession()->responseHeaderContains('Content-Type', 'application/json');
    $this->assertSession()->responseHeaderMatches('Content-Disposition', '/attachment; filename="meck-colors-\d{8}-\d{6}\.json"/');
    $export = json_decode($this->getSession()->getPage()->getContent(), TRUE);
    $this->assertSame('meck_colors.export', $export['schema']);
    $this->assertCount(46, $export['colors']);

    // A changed file: teal changes, harbor is new, park_and_rec__white is
    // left out of the file.
    $file = $export;
    foreach ($file['colors'] as $i => $color) {
      if ($color['id'] === 'county_2027__teal') {
        $file['colors'][$i]['hex'] = '#2F6F80';
        $new = [
          'id' => 'county_2027__harbor',
          'label' => 'Harbor',
          'color_key' => 'harbor',
          'hex' => '#245F6E',
          'weight' => 99,
        ] + $color;
      }
    }
    $file['colors'][] = $new;
    $file['colors'] = array_values(array_filter($file['colors'], static fn($c) => $c['id'] !== 'park_and_rec__white'));
    $changed = $this->jsonFile('changed.json', $file);

    // Step 1: the remove box is off by default.
    $this->drupalGet('admin/config/mecknc/colors/import');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->checkboxNotChecked('remove');
    $this->assertSession()->fieldExists('files[json_file]');

    // Invalid JSON: clear error, nothing changed.
    $this->submitForm(['files[json_file]' => $this->jsonFile('broken.json', '{"schema": ')], 'Preview import');
    $this->assertSession()->pageTextContains('The file was not imported. Nothing on this site changed.');
    $this->assertSession()->pageTextContains('not valid JSON');
    $this->assertSession()->elementAttributeContains('css', '#edit-json-file', 'aria-describedby', 'meck-exchange-errors');
    $this->assertSession()->elementAttributeContains('css', '#edit-json-file', 'aria-invalid', 'true');
    $this->assertSame('#337687', $this->hex('county_2027__teal'));

    // Valid JSON with a bad hex: refused.
    $bad = $file;
    $bad['colors'][0]['hex'] = 'not-a-color';
    $this->submitForm(['files[json_file]' => $this->jsonFile('bad.json', $bad)], 'Preview import');
    $this->assertSession()->pageTextContains('must be a 6-digit hex color');
    // 1.0.4: the bad value shows in plain quotes, not &quot;.
    $bad = $file;
    $bad['colors'][0]['hidden'] = 'yes';
    $this->submitForm(['files[json_file]' => $this->jsonFile('bool.json', $bad)], 'Preview import');
    $this->assertSession()->pageTextContains('must be true or false, not "yes".');
    $this->assertSession()->pageTextNotContains('&quot;');
    $this->assertSame('#337687', $this->hex('county_2027__teal'));

    // Preview: shows the changes, writes nothing.
    $this->submitForm(['files[json_file]' => $changed], 'Preview import');
    $this->assertSession()->pageTextContains('Preview: nothing has changed yet');
    $this->assertSession()->pageTextContains('1 to add, 1 to change');
    $this->assertSession()->pageTextContains('Keep (not in the file)');
    $this->assertSession()->pageTextContains('Remove is off');
    $this->assertSame('#337687', $this->hex('county_2027__teal'));
    $this->assertNull($this->hex('county_2027__harbor'));

    // Cancel writes nothing.
    $this->submitForm([], 'Cancel');
    $this->assertSession()->pageTextContains('Import cancelled. Nothing on this site changed.');
    $this->assertSame('#337687', $this->hex('county_2027__teal'));

    // Preview again, then confirm.
    $this->submitForm(['files[json_file]' => $changed], 'Preview import');
    $this->submitForm([], 'Apply import');
    $this->assertSession()->pageTextContains('1 added, 1 changed, 0 removed, 1 kept');
    $this->assertSame('#2F6F80', $this->hex('county_2027__teal'));
    $this->assertSame('#245F6E', $this->hex('county_2027__harbor'));
    // Not in the file, but not deleted.
    $this->assertNotNull($this->hex('park_and_rec__white'));

    // Remove is a separate opt-in: the original export removes harbor.
    $this->drupalGet('admin/config/mecknc/colors/import');
    $this->submitForm(['files[json_file]' => $this->jsonFile('original.json', $export), 'remove' => TRUE], 'Preview import');
    $this->assertSession()->pageTextContains('Remove (not in the file)');
    $this->assertNotNull($this->hex('county_2027__harbor'));
    // 1.0.4: in each table the rows to remove come first.
    $tables = $this->getSession()->getPage()->findAll('xpath', '//table[.//tr[contains(@class, "meck-exchange__row--remove")]]');
    $this->assertNotEmpty($tables);
    foreach ($tables as $table) {
      $first = $table->find('xpath', '//tbody/tr[1]');
      $this->assertStringContainsString('meck-exchange__row--remove', (string) $first->getAttribute('class'));
      $classes = array_map(static fn($tr) => (string) $tr->getAttribute('class'), $table->findAll('xpath', '//tbody/tr'));
      $last_remove = max(array_keys(array_filter($classes, static fn($c) => str_contains($c, 'row--remove'))));
      $first_other = min(array_keys(array_filter($classes, static fn($c) => !str_contains($c, 'row--remove'))) ?: [PHP_INT_MAX]);
      $this->assertLessThan($first_other, $last_remove);
    }
    $this->submitForm([], 'Apply import');
    $this->assertSession()->pageTextContains('1 changed, 1 removed');
    $this->assertNull(MeckColor::load('county_2027__harbor'));
    $this->assertSame('#337687', $this->hex('county_2027__teal'));
  }

}
