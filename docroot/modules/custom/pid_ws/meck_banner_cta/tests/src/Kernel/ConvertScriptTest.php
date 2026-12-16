<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_banner_cta\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * The script that replaces the live sites' CTA banners.
 *
 * @group meck_banner_cta
 */
#[Group('meck_banner_cta')]
#[RunTestsInSeparateProcesses]
class ConvertScriptTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'block',
    'layout_discovery', 'layout_builder', 'path_alias',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'node', 'path_alias'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'filter', 'node', 'user']);
    \Drupal::service('theme_installer')->install(['stark']);
    \Drupal::service('module_installer')->install(['meck_text', 'meck_banner_cta']);
    $this->container = \Drupal::getContainer();
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    EntityViewDisplay::create(['targetEntityType' => 'node', 'bundle' => 'page', 'mode' => 'default', 'status' => TRUE])
      ->enableLayoutBuilder()->setOverridable()->save();
    $request = Request::create('https://health-mecklenburgmeostage.prod.acquia-sites.com/');
    $request->setSession(\Drupal::request()->getSession());
    \Drupal::requestStack()->push($request);
  }

  /**
   * A page with a text block before, the given text, and one after.
   */
  private function page(string $html): Node {
    $section = new Section('layout_onecol');
    foreach (['before' => '<p>Before</p>', 'target' => $html, 'after' => '<p>After</p>'] as $uuid => $value) {
      $section->appendComponent(new SectionComponent($uuid, 'content', [
        'id' => 'meck_text',
        'provider' => 'meck_text',
        'data' => ['text' => ['value' => $value, 'format' => 'plain_text']],
      ]));
    }
    $node = Node::create(['type' => 'page', 'title' => 'Page', 'layout_builder__layout' => [$section]]);
    $node->save();
    return $node;
  }

  /**
   * A copied banner's HTML, as on Stage.
   */
  private function banner(string $heading, string $button, string $level = 'h3', string $more = ''): string {
    return "$more<div><div><$level class=\"meckco-heading-4\">$heading</$level></div><div><a class=\"meck-button meck-button--solid meck-button--orange\" href=\"/go\" target=\"_self\"> $button </a></div></div>";
  }

  /**
   * Runs the script and returns what it printed.
   */
  private function convert(string ...$extra): string {
    ob_start();
    (static function () use ($extra): void {
      include DRUPAL_ROOT . '/../scripts/meck-banner-cta-convert.php';
    })();
    return (string) ob_get_clean();
  }

  /**
   * The block in the middle, from the saved page.
   */
  private function target(Node $node): SectionComponent {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $storage->resetCache();
    return $storage->load($node->id())->get('layout_builder__layout')->getSections()[0]->getComponent('target');
  }

  /**
   * Only clean matches change, and only with --apply.
   */
  public function testConvert(): void {
    $good = $this->page($this->banner('Closed Point of Dispensing (POD) Toolkit', 'POD Toolkit', 'h4'));
    $split = $this->page($this->banner('Want to request an appointment online? Fill out the online appointment request form.', 'Submit Form'));
    $long = $this->page($this->banner("To request any of the MHiA units, please fill out our Community Engagement team's online request form.", 'Request a Mobile Unit'));
    $mixed = $this->page($this->banner('Complete the Referral Form', 'Referral form', 'h3', '<p>Other text</p>'));
    $other = $this->page($this->banner('Not a live banner', 'Go'));
    $draft = $this->page($this->banner('Make an online payment to your dental account.', 'Pay Online'));
    \Drupal::entityTypeManager()->getStorage('node')->createRevision($draft, FALSE)->save();
    $unsaved = $this->page($this->banner('Request a birth or death certificate online.', 'Request Online'));
    \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides')->set('node.' . $unsaved->id() . '.default.en', ['x']);
    $revision = $good->getRevisionId();

    $dry = $this->convert();
    $this->assertStringContainsString('would replace 2, left alone 4', $dry);
    $this->assertStringContainsString('unsaved Layout Builder changes', $dry);
    $this->assertStringContainsString('a newer draft', $dry);
    $this->assertStringContainsString('the heading is 102 characters', $dry);
    $this->assertStringContainsString('MISSING   health ', $dry);
    $this->assertSame('meck_text', $this->target($good)->getPluginId());

    $this->assertStringContainsString('replaced 1, left alone 0', $this->convert('--apply', '--node=' . $good->id()));
    $this->assertSame('meck_text', $this->target($split)->getPluginId());
    $this->assertStringContainsString('replaced 1, left alone 4', $this->convert('--apply'));

    $block = $this->target($good);
    $this->assertSame('meck_banner_cta', $block->getPluginId());
    $this->assertSame(1, $block->getWeight());
    $data = $block->get('configuration')['data'];
    $this->assertSame(['Closed Point of Dispensing (POD) Toolkit', '4', 'POD Toolkit', '/go'], [$data['heading'], $data['heading_level'], $data['button_text'], $data['link']]);
    $data = $this->target($split)->get('configuration')['data'];
    $this->assertSame(['Want to request an appointment online?', 'Fill out the online appointment request form.'], [$data['heading'], $data['subheading']]);
    foreach ([$long, $mixed, $other, $draft, $unsaved] as $node) {
      $this->assertSame('meck_text', $this->target($node)->getPluginId());
    }
    // The earlier revision keeps the old block; running again changes nothing.
    $before = \Drupal::entityTypeManager()->getStorage('node')->loadRevision($revision);
    $this->assertSame('meck_text', $before->get('layout_builder__layout')->getSections()[0]->getComponent('target')->getPluginId());
    $this->assertStringContainsString('replaced 0, left alone 4, Banner CTA blocks already here 2', $this->convert('--apply'));
  }

}
