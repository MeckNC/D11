<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Accessibility;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use PHPUnit\Framework\Attributes\Group;

/**
 * Heading and body sizes of 1.0.8 (addendum 6 items 1-3) and update 10005.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyHeadingBodyTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * The 1.0.11 (Round 1) seeds, with the 1.0.13 mobile line heights (H1, H5 1.2): id => [desktop size, desktop lh, mobile
   * size, mobile lh]. Was the 1.0.8 seeds.
   */
  protected const SEEDS = [
    'h1' => ['3rem', '1.208', '2.49rem', '1.2'],
    // 1.1.5: the one heading scale (update 10014).
    'h2' => ['2rem', '1.25', '1.75rem', '1.25'],
    'h3' => ['1.5rem', '1.228', '1.375rem', '1.256'],
    'h4' => ['1.25rem', '1.256', '1.125rem', '1.224'],
    'h5' => ['1.125rem', '1.224', '1.0625rem', '1.2'],
    'h6' => ['1rem', '1.167', '1rem', '1.315'],
    // 1.1.6: body text is 18px (update 10015).
    'paragraph' => ['1.125rem', '1.5', '1.125rem', '1.5'],
    'lead' => ['1.125rem', '1.556', '1.125rem', '1.5'],
    'small' => ['0.875rem', '1.5', '0.875rem', '1.5'],
  ];

  /**
   * The 1.0.6 values that update 10005 changes.
   */
  protected const OLD = [
    'h3' => ['size_mobile' => '1.24rem', 'line_height_mobile' => '1.915'],
    'h4' => ['size_mobile' => '0.98rem', 'line_height_mobile' => '1.5'],
    'h5' => [
      'size_desktop' => '1.46rem',
      'line_height_desktop' => '1.458',
      'size_mobile' => '0.85rem',
      'line_height_mobile' => '1.5',
    ],
    'lead' => ['size_desktop' => '0.98rem', 'size_mobile' => '0.98rem'],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
  }

  /**
   * Asserts every style has its 1.0.8 seed size and line height.
   */
  protected function assertSeeds(): void {
    foreach (self::SEEDS as $id => [$ds, $dl, $ms, $ml]) {
      $c = $this->config('meck_typography.style.' . $id);
      $this->assertSame([$ds, $dl, $ms, $ml], [
        (string) $c->get('size_desktop'),
        (string) $c->get('line_height_desktop'),
        (string) $c->get('size_mobile'),
        (string) $c->get('line_height_mobile'),
      ], $id);
    }
  }

  /**
   * Fresh install: Figma values, strict heading order, notes kept.
   */
  public function testSeeds(): void {
    $this->assertSeeds();
    // Figma weights: H1 and H6 Bold, paragraph Regular.
    $this->assertSame(700, MeckTypeStyle::load('h1')->getFontWeight());
    $this->assertSame(700, MeckTypeStyle::load('h6')->getFontWeight());
    $this->assertSame(400, MeckTypeStyle::load('paragraph')->getFontWeight());

    foreach (['desktop' => 0, 'mobile' => 2] as $vp => $i) {
      $prev = INF;
      foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as $id) {
        $px = Accessibility::toPx(self::SEEDS[$id][$i]);
        $this->assertLessThan($prev, $px, "$vp $id is smaller than the heading above it");
        $prev = $px;
      }
    }

    $typography = $this->container->get('meck_typography.typography');
    $w = implode("\n", $typography->seedWarnings());
    $this->assertStringNotContainsString('do not step down', $w);
    // Round 1: paragraph 16/24 meets the 1.5 body line height minimum; the
    // WCAG note for small (14px) stays.
    $this->assertStringNotContainsString('body line height is 1.33', $w);
    $this->assertStringContainsString('body text is 14px', $w);
    // Lead is 18px now: no size note for it.
    $lead = Accessibility::warnings(MeckTypeStyle::load('lead')->toBuilderArray());
    $this->assertSame([], preg_grep('/body text is/', $lead));

    // The tokens the theme reads.
    $css = $typography->css()['css'];
    foreach ([
      '--meck-size-h1-size: 3rem;',
      '--meck-size-h5-size: 1.125rem;',
      '--meck-size-h5-size-mobile: 1.0625rem;',
      '--meck-size-paragraph-size: 1.125rem;',
      '--meck-size-paragraph-line-height: 1.5;',
      '--meck-size-lead-size: 1.125rem;',
      '--meck-size-small-size: 0.875rem;',
      '--meck-type-h1-size: var(--meck-size-h1-size);',
      '--meck-type-lead-line-height: var(--meck-size-lead-line-height);',
      '--meck-type-small-size: var(--meck-size-small-size-mobile);',
      '--meck-type-paragraph-size: var(--meck-size-paragraph-size);',
    ] as $needle) {
      $this->assertStringContainsString($needle, $css);
    }
  }

  /**
   * A 1.0.6 site: update 10005 sets the new values, keeps an edited one.
   */
  public function testUpdate10005(): void {
    // Put the site back to its 1.0.6 values, with one editor change.
    foreach (self::OLD as $id => $values) {
      $c = $this->config('meck_typography.style.' . $id);
      foreach ($values as $k => $v) {
        $c->set($k, $v);
      }
      $c->save();
    }
    $this->config('meck_typography.style.h4')->set('size_mobile', '1.05rem')->save();
    $this->config('meck_typography.style.h1')->set('note', 'Edited by an editor.')->save();
    $factory = \Drupal::configFactory();
    $other = [];
    foreach ($factory->listAll('meck_typography.') as $name) {
      if (!preg_match('/\.style\.(h[1-6]|paragraph|lead|small)$/', $name)) {
        $other[$name] = $factory->get($name)->getRawData();
      }
    }

    $message = (string) meck_typography_update_10005();
    $this->assertStringContainsString('h5.size_desktop 1.46rem to 1.625rem', $message);
    $this->assertStringContainsString('lead.size_mobile 0.98rem to 1.125rem', $message);
    $this->assertStringContainsString('Kept site changes: h4.size_mobile (1.05rem)', $message);

    $this->assertSame('1.05rem', $this->config('meck_typography.style.h4')->get('size_mobile'));
    $this->assertSame('1.3', $this->config('meck_typography.style.h4')->get('line_height_mobile'));
    $this->assertSame('1.625rem', $this->config('meck_typography.style.h5')->get('size_desktop'));
    $this->assertSame('1.375rem', $this->config('meck_typography.style.h3')->get('size_mobile'));
    $this->assertSame('1.125rem', $this->config('meck_typography.style.lead')->get('size_desktop'));
    // Edited note kept; seed note refreshed.
    $this->assertSame('Edited by an editor.', $this->config('meck_typography.style.h1')->get('note'));
    $this->assertStringContainsString('current meck theme build', (string) $this->config('meck_typography.style.h5')->get('note'));
    // Nothing else changed.
    foreach ($other as $name => $data) {
      $this->assertSame($data, $factory->get($name)->getRawData(), $name);
    }
    // Tokens follow.
    $css = $this->container->get('meck_typography.typography')->css()['css'];
    $this->assertStringContainsString('--meck-size-h5-size: 1.625rem;', $css);

    // Running it again changes nothing.
    $this->config('meck_typography.style.h4')->set('size_mobile', '1.3rem')->save();
    $before = [];
    foreach ($factory->listAll('meck_typography.') as $name) {
      $before[$name] = $factory->get($name)->getRawData();
    }
    $again = (string) meck_typography_update_10005();
    $this->assertStringContainsString('No size changed', $again);
    foreach ($before as $name => $data) {
      $this->assertSame($data, $factory->get($name)->getRawData(), $name);
    }
  }

  /**
   * A 1.0.6 site upgraded to 1.0.8: 10004 then 10005; Form help is kept.
   */
  public function testUpdatesInOrderKeepFormHelp(): void {
    foreach (self::OLD as $id => $values) {
      $c = $this->config('meck_typography.style.' . $id);
      foreach ($values as $k => $v) {
        $c->set($k, $v);
      }
      $c->save();
    }
    $this->config('meck_typography.style.form_help')->set('color', '#A1A1A4')->save();
    $form_help_before = $this->config('meck_typography.style.form_help')->getRawData();

    meck_typography_update_10004();
    $this->assertSame('#565C65', $this->config('meck_typography.style.form_help')->get('color'));
    $after_10004 = \Drupal::configFactory()->get('meck_typography.style.form_help')->getRawData();
    $this->assertSame(array_merge($form_help_before, ['color' => '#565C65']), $after_10004);

    $message = (string) meck_typography_update_10005();
    $this->assertStringContainsString('h5.size_desktop 1.46rem to 1.625rem', $message);
    $this->assertStringNotContainsString('form_help', $message);
    // 10005 leaves the 1.0.7 Form help style exactly as 10004 left it.
    $this->assertSame($after_10004, \Drupal::configFactory()->get('meck_typography.style.form_help')->getRawData());

    // A site's own Form help color survives 10005 too.
    $this->config('meck_typography.style.form_help')->set('color', '#333333')->save();
    meck_typography_update_10005();
    $this->assertSame('#333333', $this->config('meck_typography.style.form_help')->get('color'));
  }

}
