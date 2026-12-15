<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Accessibility;
use PHPUnit\Framework\Attributes\Group;

/**
 * Meck Typography Round 1 (1.0.11): seeds, palette, contrast, update 10007.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyRound1Test extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * MeckNC Colors base palette refs used by the seeds => hex (IDE palette).
   */
  protected const PALETTE = [
    'county_2020/black' => '#333333',
    'county_2020/dark_grey' => '#5D594D',
    'county_2020/purple' => '#211746',
    'county_2020/teal' => '#00768A',
    'county_2027/black' => '#000000',
    'county_2027/county_dark_blue' => '#213F7D',
    'county_2027/dark_teal' => '#1B3B3B',
    'county_2027/white' => '#FFFFFF',
  ];

  /**
   * Text backgrounds: white and the three groups' surface-alt.
   */
  protected const SURFACES = ['#FFFFFF', '#E6ECF6', '#B8DCE1', '#EFEEED'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
  }

  /**
   * All style configs, id => raw data.
   */
  protected function styles(): array {
    $out = [];
    foreach (\Drupal::configFactory()->listAll('meck_typography.style.') as $name) {
      $out[substr($name, strlen('meck_typography.style.'))] = \Drupal::configFactory()->get($name)->getRawData();
    }
    return $out;
  }

  /**
   * Brief items 1-3, 5, 6, 9 on a fresh install.
   */
  public function testSeeds(): void {
    $s = $this->styles();
    $this->assertCount(34, $s);
    $this->assertSame(['3rem', '1.208'], [$s['h1']['size_desktop'], $s['h1']['line_height_desktop']]);
    // 1.1.5: H6 is 1rem in the one heading scale.
    $this->assertSame(['1rem', '1.167'], [$s['h6']['size_desktop'], $s['h6']['line_height_desktop']]);
    foreach (['size_desktop', 'size_mobile'] as $key) {
      $prev = INF;
      foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as $id) {
        $px = Accessibility::toPx($s[$id][$key]);
        $this->assertLessThan($prev, $px, "$key $id");
        $prev = $px;
        $this->assertSame('roboto', $s[$id]['font']);
        $this->assertSame(700, (int) $s[$id]['font_weight']);
      }
    }
    foreach (['paragraph', 'paragraph_semibold', 'bold', 'italic', 'underline'] as $id) {
      $this->assertSame(['1.125rem', '1.5', '1.125rem', '1.5'], [
        $s[$id]['size_desktop'], $s[$id]['line_height_desktop'], $s[$id]['size_mobile'], $s[$id]['line_height_mobile'],
      ], $id);
    }
    $this->assertSame('1.125rem', $s['lead']['size_desktop']);
    $this->assertSame('1.125rem', $s['lead']['size_mobile']);
    $this->assertSame('0.875rem', $s['small']['size_desktop']);
    $this->assertSame('#54278F', $s['link_visited']['color']);
    $this->assertSame('none', $s['button']['text_transform']);
    $this->assertSame(['1.2', '1.2'], [$s['button']['line_height_desktop'], $s['button']['line_height_mobile']]);
    $this->assertSame('#1B3B3B', $s['link']['color']);
    $this->assertSame('0.25rem solid #2058CA', $s['link_focus']['focus_outline']);
    // Body font Roboto: no style uses Lato; serif only for blockquote,
    // mono only for code and pre.
    foreach ($s as $id => $style) {
      $this->assertNotSame('lato', $style['font'], $id);
      $expected = match ($id) {
        'blockquote' => 'merriweather',
        'code', 'pre' => 'roboto_mono',
        default => 'roboto',
      };
      $this->assertSame($expected, $style['font'], $id);
      $this->assertContains('meck_typography.font.' . $style['font'], $style['dependencies']['config'], $id);
    }
    $this->assertSame('Merriweather', $this->config('meck_typography.font.merriweather')->get('family'));
    $this->assertSame('Roboto Mono', $this->config('meck_typography.font.roboto_mono')->get('family'));
    $this->assertStringNotContainsString(' Web', (string) $this->config('meck_typography.font.merriweather')->get('stack'));
    $this->assertStringNotContainsString(' Web', (string) $this->config('meck_typography.font.roboto_mono')->get('stack'));
  }

  /**
   * Items 4, 7, 8: palette colors, synced tokens and contrast.
   */
  public function testPaletteTokensContrast(): void {
    foreach ($this->styles() as $id => $style) {
      $color = strtoupper((string) $style['color']);
      if ($id === 'link_visited') {
        // Mike's override: #54278F is kept and is not a palette color.
        $this->assertSame('#54278F', $color);
        $this->assertSame('', $style['color_token']);
      }
      else {
        $this->assertArrayHasKey($style['color_token'], self::PALETTE, $id);
        $this->assertSame(self::PALETTE[$style['color_token']], $color, "$id color_token matches the stored color");
      }
      if (in_array($id, ['button'], TRUE)) {
        continue;
      }
      $bg = $style['background'] !== '' ? [strtoupper($style['background'])] : self::SURFACES;
      // 1.0.14: the component heading is large bold text (32px and up), so
      // WCAG 1.4.3 asks 3:1 (County 2020 Teal is 4.47:1 on Parks' surface).
      $min = in_array($id, ['component_heading', 'h2'], TRUE) ? 3.0 : 4.5;
      foreach ($bg as $b) {
        $this->assertGreaterThanOrEqual($min, Accessibility::contrast($color, $b), "$id $color on $b");
      }
    }
    $this->assertGreaterThanOrEqual(4.5, Accessibility::contrast('#FFFFFF', '#337687'));
    foreach (self::SURFACES as $b) {
      $this->assertGreaterThanOrEqual(3.0, Accessibility::contrast('#2058CA', $b), "focus ring on $b");
    }
    // Form help (item 4): the closest passing palette gray is County 2020
    // Dark Grey #5D594D itself (7.00:1), not the failing theme gray #A1A1A4.
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_help')->get('color'));
    $this->assertSame('county_2020/dark_grey', $this->config('meck_typography.style.form_help')->get('color_token'));
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_input')->get('color'));
  }

  /**
   * A 1.0.10 site: update 10007 moves seeds on and keeps an editor change.
   */
  public function testUpdate10007(): void {
    $factory = \Drupal::configFactory();
    // Back to the 1.0.10 values for a few styles and fonts.
    $factory->getEditable('meck_typography.style.h2')
      ->set('font', 'merriweather')->set('size_desktop', '2.2rem')->set('line_height_desktop', '1.364')
      ->set('size_mobile', '1.46rem')->set('line_height_mobile', '1.5')
      ->set('color', '#211746')->set('color_token', 'heading')
      ->set('dependencies', ['config' => ['meck_typography.font.merriweather']])->save();
    $factory->getEditable('meck_typography.style.paragraph')
      ->set('size_desktop', '1.125rem')->set('size_mobile', '1.125rem')
      ->set('line_height_desktop', '1.333')->set('line_height_mobile', '1.333')->set('color_token', 'text')->save();
    $factory->getEditable('meck_typography.style.button')->set('text_transform', 'uppercase')->set('line_height_desktop', '1')->save();
    $factory->getEditable('meck_typography.style.link')->set('color', '#00768A')->set('color_token', 'link')->save();
    // Editor changes that must be kept.
    $factory->getEditable('meck_typography.style.link_visited')->set('color', '#333333')->set('color_token', 'link')->save();
    $factory->getEditable('meck_typography.style.h3')->set('size_desktop', '2rem')->save();
    $factory->getEditable('meck_typography.font.merriweather')->set('family', 'Merriweather Web')->save();

    $message = (string) meck_typography_update_10007();
    $this->assertStringContainsString('h2.size_desktop 2.2rem to 2.49rem', $message);
    $this->assertStringContainsString('paragraph.size_desktop 1.125rem to 1rem', $message);
    $this->assertStringContainsString('button.text_transform uppercase to none', $message);
    $this->assertStringContainsString('link.color #00768A to #1B3B3B', $message);
    $this->assertStringContainsString('Kept site changes', $message);
    $this->assertStringContainsString('link_visited.color (#333333)', $message);
    $this->assertStringContainsString('h3.size_desktop (2rem)', $message);
    $h2 = $this->config('meck_typography.style.h2');
    // 1.1.0: the H2 seed is now the County section heading (update 10009
    // moves it on), so its palette token is no longer taken from the seed
    // here.
    $this->assertSame(['roboto', '2.49rem', '#213F7D'], [
      $h2->get('font'), $h2->get('size_desktop'), $h2->get('color'),
    ]);
    $this->assertSame(['meck_typography.font.roboto'], $h2->get('dependencies')['config']);
    $this->assertSame('county_2020/black', $this->config('meck_typography.style.paragraph')->get('color_token'));
    $this->assertSame('none', $this->config('meck_typography.style.button')->get('text_transform'));
    $this->assertSame('#333333', $this->config('meck_typography.style.link_visited')->get('color'));
    $this->assertSame('2rem', $this->config('meck_typography.style.h3')->get('size_desktop'));
    $this->assertSame('Merriweather', $this->config('meck_typography.font.merriweather')->get('family'));
    $css = $this->container->get('meck_typography.typography')->css()['css'];
    $this->assertStringContainsString('--meck-size-paragraph-size: 1rem;', $css);
    $this->assertStringContainsString('--meck-type-link-color: #1B3B3B;', $css);

    // Running it again changes nothing.
    $before = [];
    foreach ($factory->listAll('meck_typography.') as $name) {
      $before[$name] = $factory->get($name)->getRawData();
    }
    meck_typography_update_10007();
    foreach ($before as $name => $data) {
      $this->assertSame($data, $factory->get($name)->getRawData(), $name);
    }
  }

  /**
   * A fresh 1.0.11 install needs nothing from update 10007.
   */
  public function testFreshInstallNoop(): void {
    $factory = \Drupal::configFactory();
    // 1.1.5: the new H3 phone size (1.375rem) is also a pre-Round-1 value,
    // which update 10007 would raise. Sites ran 10007 long before 10014, so
    // start from the H3 phone size they had then.
    $factory->getEditable('meck_typography.style.h3')->set('size_mobile', '1.99rem')->save();
    // 1.1.6: body text is 1.125rem, also a pre-Round-1 value; sites had 1rem.
    foreach (['paragraph', 'paragraph_semibold', 'bold', 'italic', 'underline'] as $id) {
      $factory->getEditable("meck_typography.style.$id")->set('size_desktop', '1rem')->set('size_mobile', '1rem')->save();
    }
    $before = [];
    foreach ($factory->listAll('meck_typography.') as $name) {
      $before[$name] = $factory->get($name)->getRawData();
    }
    $message = (string) meck_typography_update_10007();
    $this->assertStringContainsString('Nothing to change', $message);
    foreach ($before as $name => $data) {
      $this->assertSame($data, $factory->get($name)->getRawData(), $name);
    }
  }

  /**
   * Update 10015 raises body text to 18px and keeps larger sizes.
   */
  public function testUpdate10015(): void {
    $factory = \Drupal::configFactory();
    $factory->getEditable('meck_typography.style.paragraph')->set('size_desktop', '1rem')->set('size_mobile', '1rem')->save();
    $factory->getEditable('meck_typography.style.bold')->set('size_desktop', '1.25rem')->set('size_mobile', '1rem')->save();
    $small = $factory->get('meck_typography.style.small')->getRawData();
    $this->assertStringContainsString('paragraph, bold', meck_typography_update_10015());
    $p = $this->config('meck_typography.style.paragraph');
    $this->assertSame(['1.125rem', '1.125rem'], [$p->get('size_desktop'), $p->get('size_mobile')]);
    $b = $this->config('meck_typography.style.bold');
    $this->assertSame(['1.25rem', '1.125rem'], [$b->get('size_desktop'), $b->get('size_mobile')]);
    $this->assertSame($small, $factory->get('meck_typography.style.small')->getRawData());
    // Running it again changes nothing.
    $this->assertSame('Body text is already 1.125rem.', meck_typography_update_10015());
  }

}
