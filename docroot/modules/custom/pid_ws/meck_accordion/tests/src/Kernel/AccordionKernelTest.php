<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_accordion\Kernel;

use Drupal\block\Entity\Block;
use Drupal\Core\Form\FormState;
use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_accordion\AccordionData;
use Drupal\meck_accordion\AccordionRenderer;
use Drupal\meck_accordion\PageAnchors;
use Drupal\meck_accordion\Plugin\Block\AccordionBlock;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, render (ARIA, no-JS open, start open, styles), schema, anchors.
 *
 * @group meck_accordion
 */
#[Group('meck_accordion')]
class AccordionKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'filter', 'layout_discovery', 'layout_builder'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['filter']);
    FilterFormat::create(['format' => 'full_html', 'name' => 'Full HTML', 'filters' => []])->save();
    \Drupal::service('module_installer')->install(['meck_accordion']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Three panels; the second starts open and holds rich HTML.
   */
  protected function data(array $overrides = []): array {
    $rich = '<h3>What you need</h3><ul><li>Parcel ID</li></ul><p><a href="/fees">Fees</a></p><img src="/map.png" alt="Map"><table><caption>Fees</caption><tr><th scope="col">Type</th></tr><tr><td>$5</td></tr></table><p><a class="usa-button" href="/apply">Apply</a></p><iframe title="Video" src="https://www.youtube.com/embed/x"></iframe>';
    return $overrides + [
      'style' => 'divider',
      'heading_level' => '3',
      'expand_all' => FALSE,
      'panels' => [
        [
          'title' => 'Who needs a permit?',
          'body' => ['value' => '<p>Most work.</p>', 'format' => 'full_html'],
          'open' => FALSE,
          'anchor' => '',
        ],
        [
          'title' => 'How to apply',
          'body' => ['value' => $rich, 'format' => 'full_html'],
          'open' => TRUE,
          'anchor' => 'apply',
        ],
        [
          'title' => 'Inspections',
          'body' => ['value' => '<p>Book online.</p>', 'format' => 'full_html'],
          'open' => FALSE,
          'anchor' => '',
        ],
      ],
    ];
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderAccordion(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_accordion', ['data' => AccordionData::normalize($data)]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Empty picker settings render the same bytes as version 1.0.1.
   */
  public function testEmptyPickerSettingsMatchVersion101(): void {
    $dir = dirname(__DIR__, 2) . '/fixtures';
    foreach (AccordionData::STYLES as $style) {
      $data = $this->data(['style' => $style, 'expand_all' => TRUE]);
      $expected = file_get_contents("$dir/version-101-$style.html");
      $this->assertSame($expected, $this->renderAccordion($data));
      $data['header_color'] = '';
      $data['panel_color'] = '';
      foreach ($data['panels'] as &$panel) {
        $panel['icon'] = '';
        $panel['icon_style'] = 'solid';
      }
      unset($panel);
      $this->assertSame($expected, $this->renderAccordion($data));
    }
    $build = AccordionRenderer::build($data);
    $this->assertSame(['meck_accordion/accordion'], $build['#attached']['library']);
    $path = $this->container->get('extension.list.module')->getPath('meck_accordion');
    $this->assertSame('42c69a912b480b2c8c7d2311ab4cdcfd79cbee42904d41ccfaea87965d579561', hash_file('sha256', "$path/css/meck-accordion.css"));
  }

  /**
   * Palette picks and decorative icons are added only when usable.
   */
  public function testPickerRendering(): void {
    $data = $this->data([
      'header_color' => 'county_2020/purple',
      'panel_color' => 'color-faded-purple',
    ]);
    $data['panels'][0]['icon'] = 'phone';
    $html = $this->renderAccordion($data);
    $this->assertStringContainsString('meck-accordion--header-color meck-accordion--panel-color', $html);
    $this->assertStringContainsString('--meck-block-header-fg: #ffffff', $html);
    $this->assertStringContainsString('--meck-block-panel-fg: #1b1b1b', $html);
    $this->assertStringContainsString('aria-hidden="true" data-icon="phone"', $html);
    $this->assertStringContainsString('aria-expanded="true" aria-controls="who-needs-a-permit-panel"', $html);
    $this->assertContains('meck_accordion/colors', AccordionRenderer::build($data)['#attached']['library']);
    $invalid = $this->data(['header_color' => 'color-white', 'panel_color' => '#123456']);
    $invalid['panels'][0]['icon'] = 'missing-from-the-catalog';
    $this->assertSame($this->renderAccordion($this->data()), $this->renderAccordion($invalid));
  }

  /**
   * Install: version, dependencies, block plugin, libraries.
   */
  public function testInstall(): void {
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_accordion');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.0.3', '>='), 'Version ' . $info['version'] . ' is at least 1.0.3.');
    $this->assertContains('meck_component_base:meck_component_base (>=1.5.10)', $info['dependencies']);
    $this->assertTrue(\Drupal::service('plugin.manager.block')->hasDefinition('meck_accordion'));
    $libs = \Drupal::service('library.discovery')->getLibrariesByExtension('meck_accordion');
    $this->assertArrayHasKey('accordion', $libs);
    $this->assertArrayHasKey('builder', $libs);
    $this->assertSame('1.0.3', $libs['accordion']['version']);
  }

  /**
   * The script has unique behavior and once names since 1.0.1.
   *
   * The meck theme's Datum (USWDS) accordion registers
   * Drupal.behaviors.meckAccordion; a module behavior with the same name
   * replaced it (or was replaced), depending on load order.
   */
  public function testScriptNamesDoNotClashWithTheTheme(): void {
    $js = file_get_contents(\Drupal::service('extension.list.module')->getPath('meck_accordion') . '/js/meck-accordion.js');
    // The code only (the file comment names the theme's behavior).
    $js = preg_replace('#/\*.*?\*/|^[ \t]*//[^\r\n]*$#ms', '', $js);
    $this->assertStringContainsString('Drupal.behaviors.meckAccordionPanels = {', $js);
    $this->assertDoesNotMatchRegularExpression('/behaviors\.meckAccordion\b(?!Panels)/', $js);
    $this->assertDoesNotMatchRegularExpression('/\bmeckAccordion\b/', $js, 'No global, property or key named meckAccordion.');
    preg_match_all("/once\('([^']+)'/", $js, $m);
    $this->assertSame(['meck-accordion-panels', 'meck-accordion-panels-hash'], $m[1]);
    $this->assertStringNotContainsString('usa-accordion', $js, 'Never acts on USWDS (Datum) markup.');
  }

  /**
   * Buttons in headings with ARIA; every panel open in the HTML (no JS).
   */
  public function testMarkupWithoutJavascript(): void {
    $html = $this->renderAccordion($this->data());
    $this->assertStringContainsString('class="meck-accordion meck-accordion--divider"', $html);
    $this->assertSame(3, substr_count($html, '<h3 class="meck-accordion__heading">'));
    foreach (['who-needs-a-permit', 'apply', 'inspections'] as $a) {
      $this->assertMatchesRegularExpression('#<div class="meck-accordion__item[^"]*" id="' . $a . '"#', $html);
      $this->assertMatchesRegularExpression('#<button type="button" class="meck-accordion__button" id="' . $a . '-button" aria-expanded="true" aria-controls="' . $a . '-panel"#', $html);
      $this->assertMatchesRegularExpression('#<div class="meck-accordion__panel" id="' . $a . '-panel" role="region" aria-labelledby="' . $a . '-button">#', $html);
    }
    $this->assertStringNotContainsString(' hidden', $html, 'No panel is hidden in the HTML: all content is reachable without JavaScript.');
    $this->assertSame(1, substr_count($html, 'data-start-open'), 'Only the start-open panel is marked.');
    $this->assertMatchesRegularExpression('#id="apply-button" aria-expanded="true" aria-controls="apply-panel" data-start-open#', $html);
    $this->assertStringNotContainsString('meck-accordion__toggle-all', $html, 'Expand all is off by default.');
  }

  /**
   * Full HTML in a panel: headings, lists, links, images, tables, embeds.
   */
  public function testRichHtml(): void {
    $html = $this->renderAccordion($this->data());
    $needles = [
      '<h3>What you need</h3>',
      '<ul><li>Parcel ID</li></ul>',
      '<a href="/fees">',
      '<img src="/map.png" alt="Map">',
      '<caption>Fees</caption>',
      'class="usa-button"',
      '<iframe title="Video" src="https://www.youtube.com/embed/x">',
    ];
    foreach ($needles as $needle) {
      $this->assertStringContainsString($needle, $html);
    }
    $this->assertStringContainsString('class="meck-accordion__body"', $html);
  }

  /**
   * Styles, heading level, Expand all and numbered steps.
   */
  public function testStylesAndOptions(): void {
    $html = $this->renderAccordion($this->data(['style' => 'cards', 'heading_level' => '4', 'expand_all' => TRUE]));
    $this->assertStringContainsString('meck-accordion--cards', $html);
    $this->assertSame(3, substr_count($html, '<h4 class="meck-accordion__heading">'));
    $this->assertMatchesRegularExpression('#<div class="meck-accordion__toolbar" hidden><button type="button" class="meck-accordion__toggle-all" aria-controls="who-needs-a-permit-panel apply-panel inspections-panel">Expand all</button></div>#', $html);
    $steps = $this->renderAccordion($this->data(['style' => 'steps']));
    $this->assertStringContainsString('meck-accordion--steps', $steps);
    $this->assertSame(3, substr_count($steps, 'class="meck-accordion__number" aria-hidden="true"'));
    $this->assertStringContainsString('<span class="visually-hidden">Step 2: </span>How to apply', $steps);
    $this->assertStringNotContainsString('meck-accordion__number', $this->renderAccordion($this->data()));
  }

  /**
   * Panel title style: meckco-heading-N on the heading, none when empty.
   */
  public function testPanelTitleStyle(): void {
    $html = $this->renderAccordion($this->data(['heading_level' => '4', 'heading_display' => '2']));
    $this->assertSame(3, substr_count($html, '<h4 class="meck-accordion__heading meckco-heading-2">'));
    $build = AccordionRenderer::build($this->data(['heading_display' => '2']));
    $this->assertContains('meck_component_base/heading', $build['#attached']['library']);
    $plain = $this->renderAccordion($this->data(['heading_display' => '']));
    $this->assertStringNotContainsString('meckco-heading-', $plain);
    $this->assertSame(3, substr_count($plain, '<h3 class="meck-accordion__heading">'));
  }

  /**
   * Assets: the front-end library; no panels renders nothing.
   */
  public function testLibraryAttached(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_accordion', ['data' => AccordionData::normalize($this->data())]);
    $build = $block->build();
    $this->assertContains('meck_accordion/accordion', $build['#attached']['library']);
    $empty = \Drupal::service('plugin.manager.block')->createInstance('meck_accordion', ['data' => AccordionData::defaults()]);
    $this->assertSame([], $empty->build(), 'No panels: nothing is shown.');
  }

  /**
   * The "Add panel" button goes from 3 panels to 25, then is not offered.
   */
  public function testAddPanel(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_accordion', []);
    $rows = static fn(array $form): int => count(array_filter(array_keys($form['panels']), 'is_int'));
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $this->assertSame(3, $rows($form));
    $this->assertTrue($form['panels']['add']['#access']);
    $state->setUserInput(['settings' => ['panels' => [1 => ['title' => 'Typed']]]]);
    for ($n = 4; $n <= 25; $n++) {
      AccordionBlock::addPanelSubmit($form, $state);
      $form = $block->blockForm([], $state);
      $this->assertSame($n, $rows($form));
      $this->assertTrue($form['panels'][$n - 1]['#open'], 'The new panel is open.');
      $this->assertTrue($form['panels'][1]['#open'], 'A panel with unsaved text stays open.');
      $this->assertCount($n, $form['panels'][0]['weight']['#options']);
    }
    $this->assertFalse($form['panels']['add']['#access']);
    AccordionBlock::addPanelSubmit($form, $state);
    $this->assertSame(25, $rows($block->blockForm([], $state)));
  }

  /**
   * The saved block config matches the schema (strict schema check on save).
   */
  public function testSchema(): void {
    \Drupal::service('theme_installer')->install(['stark']);
    $data = $this->data(['expand_all' => TRUE, 'header_color' => 'primary-color-purple', 'heading_display' => '5']);
    $data['panels'][1]['icon'] = 'phone';
    $block = Block::create([
      'id' => 'macc',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_accordion',
      'settings' => [
        'label' => 'Permits',
        'label_display' => '0',
        'data' => AccordionData::normalize($data),
      ],
    ]);
    $block->save();
    $saved = Block::load('macc')->get('settings')['data'];
    $this->assertSame('apply', $saved['panels'][1]['anchor']);
    $this->assertTrue($saved['panels'][1]['open']);
    $this->assertTrue($saved['expand_all']);
    $this->assertSame('phone', $saved['panels'][1]['icon']);
    $this->assertSame('primary-color-purple', $saved['header_color']);
    $this->assertSame('5', $saved['heading_display']);
  }

  /**
   * Anchors used by other accordions in the same layout are found.
   */
  public function testPageAnchors(): void {
    $a = new SectionComponent('aaaaaaaa-0000-4000-8000-000000000001', 'content', [
      'id' => 'meck_accordion',
      'data' => AccordionData::normalize($this->data()),
    ]);
    $b = new SectionComponent('aaaaaaaa-0000-4000-8000-000000000002', 'content', [
      'id' => 'meck_accordion',
      'data' => AccordionData::normalize([
        'panels' => [['title' => 'Fees', 'body' => ['value' => '<p>x</p>']]],
      ]),
    ]);
    $other = new SectionComponent('aaaaaaaa-0000-4000-8000-000000000003', 'content', ['id' => 'system_powered_by_block']);
    $sections = [new Section('layout_onecol', [], [$a, $other]), new Section('layout_onecol', [], [$b])];
    $this->assertSame(['who-needs-a-permit', 'apply', 'inspections', 'fees'], PageAnchors::fromSections($sections));
    $this->assertSame(['fees'], PageAnchors::fromSections($sections, 'aaaaaaaa-0000-4000-8000-000000000001'));
  }

  /**
   * Default, saved and older settings pass strict validation; bad ones do not.
   */
  public function testStrictValidation(): void {
    $manager = \Drupal::service('config.typed');
    $this->assertArrayHasKey('FullyValidatable', $manager->getDefinition('block.settings.meck_accordion')['constraints']);
    $blocks = \Drupal::service('plugin.manager.block');
    $messages = static function (array $configuration) use ($manager): array {
      $out = [];
      foreach ($manager->createFromNameAndData('block.settings.meck_accordion', $configuration)->validate() as $violation) {
        $out[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
      }
      return $out;
    };
    $configuration = $blocks->createInstance('meck_accordion')->getConfiguration();
    $this->assertSame([], $messages($configuration), 'A new block is valid.');

    $saved = $configuration;
    $saved['data'] = AccordionData::normalize($this->data());
    $this->assertSame([], $messages($saved), 'A saved block is valid.');

    $old = $saved;
    unset($old['data']['heading_display'], $old['data']['header_color'], $old['data']['panel_color']);
    foreach ($old['data']['panels'] as &$panel) {
      unset($panel['icon'], $panel['icon_style']);
    }
    unset($panel);
    $this->assertSame([], $messages($old), 'A block saved before 1.1.0 is valid.');

    $bad = $saved;
    $bad['data']['style'] = 'made-up';
    $bad['data']['panels'][0]['anchor'] = 'Not an ID';
    $bad['data']['extra'] = 'x';
    $this->assertCount(3, $messages($bad), implode("\n", $messages($bad)));
  }

}
