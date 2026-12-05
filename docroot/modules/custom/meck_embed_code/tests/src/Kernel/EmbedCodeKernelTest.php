<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_embed_code\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_embed_code\ScriptMover;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * Embed code: output kept as saved; who can place it; the Meck Text move.
 */
#[Group('meck_embed_code')]
class EmbedCodeKernelTest extends KernelTestBase {

  use UserCreationTrait;

  protected static $modules = ['system', 'user', 'block', 'layout_discovery', 'layout_builder', 'meck_embed_code'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
  }

  public function testEmbedCode(): void {
    $code = '<div id="w"></div><script>document.getElementById("w").textContent = "ok";</script>';
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_embed_code', ['code' => $code]);
    $html = (string) \Drupal::service('renderer')->renderInIsolation($block->build());
    $this->assertStringContainsString($code, $html);

    // Only users with the permission see it in Layout Builder's list.
    $manager = \Drupal::service('plugin.manager.block');
    $this->setUpCurrentUser([], []);
    $this->assertArrayNotHasKey('meck_embed_code', $manager->getFilteredDefinitions('layout_builder', [], []));
    $this->setUpCurrentUser([], ['administer meck embed code']);
    $this->assertArrayHasKey('meck_embed_code', $manager->getFilteredDefinitions('layout_builder', [], []));

    // A Meck Text block with a script becomes Embed code; one without stays.
    $section = new Section('layout_onecol');
    $section->appendComponent(new SectionComponent('a', 'content', ['id' => 'meck_text', 'label' => 'Live widget', 'provider' => 'meck_text', 'data' => ['text' => ['value' => $code, 'format' => 'full_html']]]));
    $section->appendComponent(new SectionComponent('b', 'content', ['id' => 'meck_text', 'label' => 'Text', 'provider' => 'meck_text', 'data' => ['text' => ['value' => '<p>Hi</p>', 'format' => 'full_html']]]));
    $this->assertSame(1, ScriptMover::sections([$section]));
    $a = $section->getComponent('a')->get('configuration');
    $this->assertSame('meck_embed_code', $a['id']);
    $this->assertSame($code, $a['code']);
    $this->assertSame('Live widget', $a['label']);
    $this->assertSame('meck_text', $section->getComponent('b')->get('configuration')['id']);
    $this->assertSame(0, ScriptMover::sections([$section]));
  }

}
