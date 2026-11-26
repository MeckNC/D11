<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_buttons\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_buttons\Plugin\Block\MeckButtonBlock;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Meck Button block renders approved Meck Buttons only.
 *
 * @group meck_buttons
 */
#[RunTestsInSeparateProcesses]
final class MeckButtonBlockTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'block',
    'user',
    'node',
    'meck_regions',
    'meck_colors',
    'meck_fontawesome',
    'meck_component_base',
    'meck_buttons',
  ];

  /**
   * Renders a block with the given settings.
   */
  private function renderBlock(array $config): string {
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_button_block', $config);
    $build = $block->build();
    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

  /**
   * Two buttons, their styles, links and the outside-link label.
   */
  public function testRendersButtons(): void {
    $html = $this->renderBlock([
      'buttons' => [
        ['text' => 'Apply for a permit', 'link' => '/permits', 'style' => 'solid', 'tone' => 'teal'],
        ['text' => 'Read the guide', 'link' => 'https://example.com/guide', 'style' => 'white', 'tone' => 'navy'],
      ],
      'align' => 'center',
    ]);
    $this->assertStringContainsString('meck-button-block--center', $html);
    $this->assertMatchesRegularExpression('~<a[^>]+href="/permits"[^>]*>~', $html);
    $this->assertStringContainsString('meck-button--solid', $html);
    $this->assertStringContainsString('meck-button--teal', $html);
    $this->assertStringContainsString('meck-button--white', $html);
    $this->assertStringContainsString('meck-button--navy', $html);
    $this->assertStringContainsString('target="_blank"', $html);
    $this->assertStringContainsString('aria-label="Read the guide (opens in a new tab)"', $html);
    $this->assertStringContainsString('Apply for a permit', $html);
  }

  /**
   * Unknown styles fall back; unsafe or empty buttons are not shown.
   */
  public function testLimits(): void {
    $c = MeckButtonBlock::normalize([
      'buttons' => [['text' => 'Go', 'link' => '/x', 'style' => 'neon', 'tone' => 'hotpink']],
      'align' => 'justify',
    ]);
    $this->assertSame('solid', $c['buttons'][0]['style']);
    $this->assertSame('orange', $c['buttons'][0]['tone']);
    $this->assertSame('left', $c['align']);
    $this->assertCount(MeckButtonBlock::BUTTONS, $c['buttons']);

    $html = $this->renderBlock(['buttons' => [['text' => 'Bad', 'link' => 'javascript:alert(1)']]]);
    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertStringNotContainsString('Bad', $html);
  }

  /**
   * One saved button replaces the default list instead of being appended.
   */
  public function testSavedButtonsReplaceDefaults(): void {
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_button_block', [
      'buttons' => [['text' => 'Only', 'link' => '/only', 'style' => 'solid', 'tone' => 'blue']],
    ]);
    $buttons = $block->getConfiguration()['buttons'];
    $this->assertCount(1, $buttons);
    $this->assertSame('Only', $buttons[0]['text']);
  }

}
