<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_lb_hide\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_lb_hide\HideSetting;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;

/**
 * A hidden component keeps its Layout Builder pencil in the editor (1.0.1).
 *
 * @group meck_lb_hide
 */
#[Group('meck_lb_hide')]
class HiddenComponentPreviewTest extends KernelTestBase {

  use UserCreationTrait;

  const UUID = '11111111-1111-4111-8111-111111111111';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'block',
    'layout_discovery',
    'layout_builder',
    'contextual',
    'meck_lb_hide',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system']);
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    // User 1 first, so the editor below is an ordinary account.
    $this->createUser();
    $this->setCurrentUser($this->createUser(['access contextual links', 'configure any layout']));
  }

  /**
   * A block component, hidden or not.
   */
  protected function component(bool $hidden): SectionComponent {
    $component = new SectionComponent(self::UUID, 'content', [
      'id' => 'system_powered_by_block',
      'label' => 'Powered by',
      'provider' => 'system',
      'label_display' => '0',
    ]);
    HideSetting::setHidden($component, $hidden);
    return $component;
  }

  /**
   * Renders a component as Layout Builder does (preview adds the pencil).
   *
   * @return array
   *   [markup, the component build].
   */
  protected function renderComponent(SectionComponent $component, bool $preview): array {
    $build = $component->toRenderArray([], $preview);
    if ($preview) {
      // As \Drupal\layout_builder\Element\LayoutBuilder::buildAdministrativeSection().
      $build['#attributes']['class'][] = 'js-layout-builder-block';
      $build['#attributes']['data-layout-block-uuid'] = self::UUID;
      $build['#contextual_links'] = [
        'layout_builder_block' => [
          'route_parameters' => [
            'section_storage_type' => 'defaults',
            'section_storage' => 'node.page.default',
            'delta' => 0,
            'region' => 'content',
            'uuid' => self::UUID,
          ],
          'metadata' => ['operations' => 'move:update:remove'],
        ],
      ];
    }
    $copy = $build;
    $html = (string) $this->container->get('renderer')->renderRoot($copy);
    return [$html, $build];
  }

  /**
   * In the Layout Builder editor the hidden block keeps its pencil.
   */
  public function testHiddenBlockKeepsContextualLinksInPreview(): void {
    [$html, $build] = $this->renderComponent($this->component(TRUE), TRUE);
    $this->assertStringContainsString('data-contextual-id="layout_builder_block:', $html, 'The hidden block keeps its Configure / Move / Remove pencil.');
    $this->assertStringContainsString('Powered by', $html, 'The block content stays in the editor.');
    $this->assertMatchesRegularExpression('/class="[^"]*meck-lb-hide-preview__badge[^"]*"[^>]*>Hidden</', $html, 'A visible "Hidden" label.');
    $this->assertStringContainsString('data-layout-block-uuid="' . self::UUID . '"', $html, 'Layout Builder can still find the block (move, highlight).');
    $this->assertMatchesRegularExpression('/<div[^>]+class="[^"]*meck-lb-hide-preview[^_"]*"[^>]*data-layout-block-uuid|data-layout-block-uuid[^>]+class="[^"]*meck-lb-hide-preview/', $html, 'The hidden treatment is on the block itself.');
    $this->assertContains('route', $build['#cache']['contexts'] ?? []);
  }

  /**
   * Visitors get nothing for a hidden block; the build varies by route.
   */
  public function testHiddenBlockRendersNothingForVisitors(): void {
    [$html, $build] = $this->renderComponent($this->component(TRUE), FALSE);
    $this->assertSame('', trim(strip_tags($html)));
    $this->assertStringNotContainsString('Hidden', $html);
    $this->assertContains('route', $build['#cache']['contexts'] ?? [], 'The editor preview is never served from the visitor cache, or the reverse.');
  }

  /**
   * A visible block is not changed.
   */
  public function testVisibleBlockUnchanged(): void {
    [$html] = $this->renderComponent($this->component(FALSE), TRUE);
    $this->assertStringContainsString('data-contextual-id="layout_builder_block:', $html);
    $this->assertStringNotContainsString('meck-lb-hide-preview', $html);
    [$public] = $this->renderComponent($this->component(FALSE), FALSE);
    $this->assertStringContainsString('Powered by', $public);
  }

  /**
   * Rendering does not change the saved flag.
   */
  public function testSavedValueUnchanged(): void {
    $component = $this->component(TRUE);
    $before = $component->toArray();
    $this->renderComponent($component, TRUE);
    $this->renderComponent($component, FALSE);
    $this->assertSame($before, $component->toArray());
    $this->assertSame(1, $component->toArray()['additional']['third_party_settings']['meck_lb_hide']['hidden']);
  }

  /**
   * The preview marks hidden blocks without dimming them (1.0.2).
   *
   * Opacity under 1 blends the component's own colors with whatever is
   * behind it, so text drops below 4.5:1 (WCAG 1.4.3). The cue is a dashed
   * outline plus the "Hidden" label, in MeckNC Colors only.
   */
  public function testPreviewStylesDoNotDimContent(): void {
    $dir = dirname(__DIR__, 3);
    $css = (string) file_get_contents($dir . '/css/preview.css');
    $rules = (string) preg_replace('@/\*.*?\*/@s', '', $css);
    $this->assertDoesNotMatchRegularExpression('/\bopacity\s*:/i', $rules, 'No opacity on the hidden preview.');
    $this->assertDoesNotMatchRegularExpression('/\bfilter\s*:/i', $rules, 'No filter on the hidden preview.');
    $this->assertMatchesRegularExpression('/\.meck-lb-hide-preview\s*\{[^}]*border:\s*2px dashed/', $rules, 'Dashed outline (a cue that is not color alone).');
    $palette = ['#000000', '#ffffff', '#5d594d', '#333333'];
    foreach ([$rules, (string) preg_replace('@/\*.*?\*/@s', '', (string) file_get_contents($dir . '/css/form.css'))] as $sheet) {
      preg_match_all('/#[0-9a-f]{3,6}\b/i', $sheet, $m);
      foreach ($m[0] as $hex) {
        $hex = strtolower($hex);
        $hex = strlen($hex) === 4 ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
        $this->assertContains($hex, array_merge($palette, ['#213f7d', '#d93838']), "$hex is a MeckNC color.");
      }
    }
    $info = (string) file_get_contents($dir . '/meck_lb_hide.info.yml');
    $this->assertStringContainsString("version: '1.0.3'", $info);
  }

  /**
   * Red diagonal stripes cover the whole hidden block, on top (1.0.3).
   *
   * Mike's call: the 1.0.0 stripes (-45deg, 10px) in MeckNC Poppy Red
   * (adjusted) as a layer over the content. It never takes clicks or focus,
   * the label sits above it, the padding is the 1.0.2 value, and it is off
   * in Windows high contrast. Editor only: visitors get no markup.
   */
  public function testStripesOverlayTheWholeBlock(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/preview.css');
    $rules = (string) preg_replace('@/\*.*?\*/@s', '', $css);
    $this->assertSame(1, preg_match('/\.meck-lb-hide-preview\s*\{([^}]*)\}/', $rules, $main));
    $this->assertDoesNotMatchRegularExpression('/background/i', $main[1], 'The block itself has no background.');
    $this->assertMatchesRegularExpression('/padding:\s*0\.75rem;/', $main[1], 'Padding is the 1.0.2 value.');
    $this->assertMatchesRegularExpression('/position:\s*relative;/', $main[1]);
    $this->assertDoesNotMatchRegularExpression('/::before/', $rules, 'The round 1 striped ring is gone.');
    $this->assertDoesNotMatchRegularExpression('/border-image/', $rules, 'The round 1 striped ring is gone.');
    $this->assertSame(1, preg_match('/\.meck-lb-hide-preview::after\s*\{([^}]*)\}/', $rules, $layer), 'Stripes layer rule.');
    $this->assertMatchesRegularExpression('/content:\s*"";/', $layer[1]);
    $this->assertMatchesRegularExpression('/position:\s*absolute;/', $layer[1]);
    $this->assertMatchesRegularExpression('/inset:\s*2px;/', $layer[1], 'Covers the whole block inside the white inner ring.');
    $this->assertMatchesRegularExpression('/z-index:\s*1;/', $layer[1], 'On top of the content.');
    $this->assertMatchesRegularExpression('/background:\s*repeating-linear-gradient\(\s*-45deg\s*,\s*#d93838 0,\s*#d93838 10px,\s*transparent 10px,\s*transparent 20px\s*\);/', $layer[1], 'Red diagonal stripes, 10px, -45deg, MeckNC Poppy Red (adjusted).');
    $this->assertMatchesRegularExpression('/pointer-events:\s*none;/', $layer[1], 'Clicks go through to the content.');
    $this->assertSame(1, preg_match('/\.meck-lb-hide-preview__badge\s*\{([^}]*)\}/', $rules, $badge));
    $this->assertMatchesRegularExpression('/position:\s*relative;\s*z-index:\s*2;/', $badge[1], 'The label is above the stripes.');
    $this->assertDoesNotMatchRegularExpression('/\.contextual/', $rules, 'The pencil keeps core z-index 500 (above the stripes).');
    $this->assertMatchesRegularExpression('/@media \(forced-colors: active\)\s*\{.*\.meck-lb-hide-preview::after\s*\{\s*display:\s*none;/s', $rules, 'Stripes off in Windows high contrast.');
    $this->assertDoesNotMatchRegularExpression('/@keyframes|animation:(?!\s*none)/i', $rules, 'Nothing moves.');
  }

}
