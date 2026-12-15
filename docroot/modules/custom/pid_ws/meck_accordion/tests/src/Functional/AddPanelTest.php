<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_accordion\Functional;

use Drupal\block\Entity\Block;
use Drupal\filter\Entity\FilterFormat;
use Drupal\meck_accordion\AccordionData;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The "Add panel" button in the real block form: fill, add, save, reopen.
 *
 * @group meck_accordion
 */
#[Group('meck_accordion')]
#[RunTestsInSeparateProcesses]
class AddPanelTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['block', 'filter', 'meck_accordion'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Adds panels to a new accordion, then takes a long one up to 25.
   */
  public function testAddPanels(): void {
    $format = FilterFormat::create(['format' => 'full_html', 'name' => 'Full HTML', 'filters' => []]);
    $format->save();
    $this->drupalLogin($this->drupalCreateUser(['administer blocks', $format->getPermissionName()]));
    $assert = $this->assertSession();

    // A new accordion: text typed before "Add panel" is kept and saved.
    $this->drupalGet('admin/structure/block/add/meck_accordion/stark');
    $assert->fieldNotExists('settings[panels][3][title]');
    $this->submitForm($this->values(0, 2), 'Add panel');
    $assert->fieldValueEquals('settings[panels][0][title]', 'Question 1');
    $this->submitForm($this->values(3, 3) + ['id' => 'macc', 'region' => 'content'], 'Save block');
    $this->assertSame(['Question 1', 'Question 2', 'Question 3', 'Question 4'], array_column($this->savedPanels(), 'title'));

    // 22 saved panels: the form shows 24, and one more reaches the limit.
    $panels = [];
    for ($n = 1; $n <= 22; $n++) {
      $panels[] = ['title' => "Question $n", 'body' => ['value' => "<p>Answer $n</p>", 'format' => 'full_html']];
    }
    $block = Block::load('macc');
    $settings = $block->get('settings');
    $settings['data'] = AccordionData::normalize(['panels' => $panels] + $settings['data']);
    $block->set('settings', $settings)->save();
    $this->drupalGet('admin/structure/block/manage/macc');
    $this->submitForm([], 'Add panel');
    $assert->buttonNotExists('Add panel');
    $this->submitForm($this->values(22, 24), 'Save block');
    $saved = $this->savedPanels();
    $this->assertCount(25, $saved);
    $this->assertSame('Question 25', $saved[24]['title']);
    $this->assertSame('<p>Answer 25</p>', $saved[24]['body']['value']);
  }

  /**
   * Form values for the panels from one form index to another.
   */
  protected function values(int $from, int $to): array {
    $values = [];
    for ($i = $from; $i <= $to; $i++) {
      $values["settings[panels][$i][title]"] = 'Question ' . ($i + 1);
      $values["settings[panels][$i][body][value]"] = '<p>Answer ' . ($i + 1) . '</p>';
    }
    return $values;
  }

  /**
   * The saved panels of the test block.
   */
  protected function savedPanels(): array {
    \Drupal::entityTypeManager()->getStorage('block')->resetCache();
    \Drupal::configFactory()->reset();
    return Block::load('macc')->get('settings')['data']['panels'];
  }

}
