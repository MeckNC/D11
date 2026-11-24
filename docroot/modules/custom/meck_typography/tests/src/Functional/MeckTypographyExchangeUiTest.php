<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Functional;

use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Export and Import tabs: access, download, preview, confirm, errors.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyExchangeUiTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'meck_component_base', 'meck_typography'];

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
   * A style's desktop size, read fresh from storage.
   */
  protected function desktopSize(string $id): ?string {
    $style = \Drupal::entityTypeManager()->getStorage('meck_type_style')->loadUnchanged($id);
    return $style ? $style->get('size_desktop') : NULL;
  }

  /**
   * Access, download, preview, confirm, cancel, errors and no deletes.
   */
  public function testExportImport(): void {
    // Access denied without the typography permission.
    foreach (['export', 'import'] as $page) {
      $this->drupalGet("admin/config/mecknc/typography/$page");
      $this->assertSession()->statusCodeEquals(403);
    }
    $this->drupalLogin($this->drupalCreateUser(['access administration pages']));
    foreach (['export', 'import'] as $page) {
      $this->drupalGet("admin/config/mecknc/typography/$page");
      $this->assertSession()->statusCodeEquals(403);
    }

    $this->drupalLogin($this->drupalCreateUser(['administer meck typography', 'access administration pages']));
    $this->drupalPlaceBlock('local_tasks_block');
    $this->drupalGet('admin/config/mecknc/typography');
    $this->assertSession()->linkByHrefExists('/admin/config/mecknc/typography/export');
    $this->assertSession()->linkByHrefExists('/admin/config/mecknc/typography/import');

    $this->drupalGet('admin/config/mecknc/typography/export');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('drush meck-typography:export');
    $this->submitForm([], 'Download JSON file');
    $this->assertSession()->responseHeaderContains('Content-Type', 'application/json');
    $this->assertSession()->responseHeaderMatches('Content-Disposition', '/attachment; filename="meck-typography-\d{8}-\d{6}\.json"/');
    $export = json_decode($this->getSession()->getPage()->getContent(), TRUE);
    $this->assertSame('meck_typography.export', $export['schema']);
    $this->assertCount(33, $export['styles']);

    // A changed file: h2 changes, kicker is new, mark is left out.
    $file = $export;
    foreach ($file['styles'] as $i => $style) {
      if ($style['id'] === 'h2') {
        $file['styles'][$i]['size_desktop'] = '2.25rem';
        $new = [
          'id' => 'kicker',
          'label' => 'Kicker',
          'element' => 'custom',
          'size_desktop' => '0.875rem',
          'weight' => 99,
        ] + $style;
      }
    }
    $file['styles'][] = $new;
    $file['styles'] = array_values(array_filter($file['styles'], static fn($s) => $s['id'] !== 'mark'));
    $changed = $this->jsonFile('changed.json', $file);
    $before = $this->desktopSize('h2');

    $this->drupalGet('admin/config/mecknc/typography/import');
    $this->assertSession()->checkboxNotChecked('remove');

    $this->submitForm(['files[json_file]' => $this->jsonFile('broken.json', 'nope')], 'Preview import');
    $this->assertSession()->pageTextContains('The file was not imported. Nothing on this site changed.');
    $this->assertSession()->pageTextContains('not valid JSON');
    $this->assertSession()->elementAttributeContains('css', '#edit-json-file', 'aria-invalid', 'true');

    $bad = $file;
    $bad['styles'][0]['font'] = 'comic_sans';
    $this->submitForm(['files[json_file]' => $this->jsonFile('bad.json', $bad)], 'Preview import');
    $this->assertSession()->pageTextContains('font "comic_sans" is not in the file or on this site');
    // 1.0.4: the bad value shows in plain quotes, not &quot;.
    $bool = $bad;
    $bool['settings']['load_fonts'] = 'yes';
    $this->submitForm(['files[json_file]' => $this->jsonFile('bool.json', $bool)], 'Preview import');
    $this->assertSession()->pageTextContains('must be true or false, not "yes".');
    $this->assertSession()->pageTextNotContains('&quot;');
    $this->assertSame($before, $this->desktopSize('h2'));

    $this->submitForm(['files[json_file]' => $changed], 'Preview import');
    $this->assertSession()->pageTextContains('Preview: nothing has changed yet');
    $this->assertSession()->pageTextContains('1 to add, 1 to change');
    $this->assertSession()->pageTextContains('Keep (not in the file)');
    $this->assertSame($before, $this->desktopSize('h2'));
    $this->assertNull($this->desktopSize('kicker'));

    $this->submitForm([], 'Apply import');
    $this->assertSession()->pageTextContains('1 added, 1 changed, 0 removed, 1 kept');
    $this->assertSame('2.25rem', $this->desktopSize('h2'));
    $this->assertSame('0.875rem', $this->desktopSize('kicker'));
    $this->assertNotNull($this->desktopSize('mark'));

    $this->drupalGet('admin/config/mecknc/typography/import');
    $this->submitForm(['files[json_file]' => $this->jsonFile('original.json', $export), 'remove' => TRUE], 'Preview import');
    $this->assertSession()->pageTextContains('Remove (not in the file)');
    $this->assertNotNull($this->desktopSize('kicker'));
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
    $this->assertNull($this->desktopSize('kicker'));
    $this->assertSame($before, $this->desktopSize('h2'));
  }

}
