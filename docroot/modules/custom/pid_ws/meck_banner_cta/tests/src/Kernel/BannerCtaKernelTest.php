<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_banner_cta\Kernel;

use Drupal\block\Entity\Block;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_banner_cta\BannerCtaData;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Banner CTA: the Figma versions, contrast, the form and the schema.
 *
 * @group meck_banner_cta
 */
#[Group('meck_banner_cta')]
#[RunTestsInSeparateProcesses]
class BannerCtaKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_banner_cta']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The banner in the design.
   */
  protected function data(array $overrides = []): array {
    return $overrides + [
      'heading' => 'Look Up',
      'subheading' => 'Your NC Voter Registration Information',
      'button_text' => 'Call to Action',
      'link' => '/vote',
    ];
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderBanner(array $data): string {
    $build = \Drupal::service('plugin.manager.block')->createInstance('meck_banner_cta', ['data' => $data])->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Heading, subheading and button, with palette variables only.
   */
  public function testRender(): void {
    $html = $this->renderBanner($this->data());
    $this->assertMatchesRegularExpression('~<h2 class="mbcta__heading meckco-heading-1"[^>]*>Look Up</h2>~', $html);
    $this->assertMatchesRegularExpression('~<p class="mbcta__subheading meckco-heading-2"[^>]*>Your NC Voter~', $html);
    $this->assertSame(1, substr_count($html, '<a '));
    $this->assertMatchesRegularExpression('~<a [^>]*href="[^"]*/vote"[^>]*>Call to Action</a>~', $html);
    $this->assertStringContainsString('meck-button--solid meck-button--navy', $html);
    $this->assertStringContainsString('--mbcta-bg: var(--meck-county-2027-periwinkle-light-6', $html);
    $this->assertStringNotContainsString('aria-label', $html);

    $html = $this->renderBanner($this->data([
      'subheading' => '',
      'heading' => '<b>Vote</b>',
      'heading_level' => '3',
      'heading_display' => '',
      'link' => 'https://example.com/vote',
    ]));
    $this->assertStringNotContainsString('mbcta__subheading', $html);
    $this->assertStringContainsString('<h3 class="mbcta__heading meckco-heading-3"', $html);
    $this->assertStringContainsString('&lt;b&gt;Vote&lt;/b&gt;', $html);
    $this->assertStringContainsString('aria-label="Call to Action (opens in a new tab)"', $html);
  }

  /**
   * Automatic text gives the colors of all three Figma versions.
   */
  public function testAutomaticColors(): void {
    $expected = [
      BannerCtaData::DEFAULT_BG => ['county_2027/bright_blue', 'county_2027/county_dark_blue:dark-3'],
      'county_2027/teal' => ['county_2027/white', 'county_2027/white'],
      'county_2027/lime_green' => ['county_2027/black', 'county_2027/black'],
    ];
    foreach ($expected as $bg => [$heading, $subheading]) {
      $d = BannerCtaData::normalize($this->data(['bg_color' => $bg]));
      $this->assertSame($bg, $d['bg_color']);
      $this->assertSame($heading, BannerCtaData::textColor($d, 'heading_color'), $bg);
      $this->assertSame($subheading, BannerCtaData::textColor($d, 'subheading_color'), $bg);
    }
  }

  /**
   * Automatic text is readable on every background the picker offers.
   */
  public function testEveryBackgroundIsReadable(): void {
    $palette = \Drupal::service('meck_colors.palette');
    $variants = [''];
    foreach (['dark', 'light'] as $direction) {
      for ($i = 1; $i <= 6; $i++) {
        $variants[] = ":$direction-$i";
      }
    }
    $checked = 0;
    foreach ($palette->groups() as $group => $info) {
      foreach (array_keys($palette->colors($group)) as $key) {
        foreach ($info->hasShades() ? $variants : [''] as $variant) {
          $bg = "$group/$key$variant";
          $d = BannerCtaData::normalize($this->data(['bg_color' => $bg]));
          $this->assertSame($bg, $d['bg_color']);
          foreach (BannerCtaData::TEXT_COLORS as $field) {
            $this->assertTrue(BannerCtaData::readable(BannerCtaData::textColor($d, $field), $bg), "$field on $bg");
          }
          $checked++;
        }
      }
    }
    $this->assertGreaterThan(50, $checked);
  }

  /**
   * Bad values fall back, and an incomplete or unsafe banner never prints.
   */
  public function testCleaning(): void {
    $d = BannerCtaData::normalize([
      'heading' => ['x'],
      'heading_level' => '9',
      'heading_display' => 'hidden',
      'button_style' => 'round',
      'button_tone' => 'pink',
      'bg_color' => '#ff0000" onclick="x',
      'heading_color' => 'nope/nope',
    ]);
    $this->assertSame(BannerCtaData::defaults(), $d);
    $this->assertSame(['heading', 'button_text', 'link'], array_keys(BannerCtaData::errors($d)));
    $this->assertSame('', $this->renderBanner([]));
    $this->assertSame('', $this->renderBanner($this->data(['link' => 'javascript:alert(1)'])));
    // A saved color that is no longer readable prints as automatic.
    $html = $this->renderBanner($this->data(['bg_color' => 'county_2027/teal', 'heading_color' => 'county_2027/teal']));
    $this->assertStringContainsString('--meck-heading-color: var(--meck-county-2027-white', $html);
  }

  /**
   * The form refuses unreadable text, then saves what the schema allows.
   */
  public function testFormAndSchema(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_banner_cta', []);
    $values = [
      'text' => [
        'heading' => 'Look Up',
        'heading_level' => '2',
        'heading_display' => '1',
        'subheading' => 'Your registration',
      ],
      'button' => ['button_text' => 'Look up', 'link' => '/vote', 'choice' => 'solid:orange'],
      'colors' => [
        'bg_color' => 'county_2027/teal',
        'heading_color' => 'county_2027/county_dark_blue',
        'subheading_color' => '',
      ],
    ];
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $this->assertSame('meck_color_picker', $form['colors']['bg_color']['#type']);
    $state->setValues($values);
    $block->blockValidate($form, $state);
    $this->assertSame(['colors][heading_color'], array_keys($state->getErrors()));

    $values['colors']['heading_color'] = 'county_2027/white';
    $state = new FormState();
    $state->setValues($values);
    $block->blockValidate($form, $state);
    $this->assertSame([], $state->getErrors());
    $block->blockSubmit($form, $state);
    $data = $block->getConfiguration()['data'];
    $this->assertSame('orange', $data['button_tone']);

    \Drupal::service('theme_installer')->install(['stark']);
    Block::create([
      'id' => 'mbcta',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_banner_cta',
      'settings' => ['label' => 'Banner CTA', 'label_display' => '0', 'data' => $data],
    ])->save();
    $this->assertSame($data, Block::load('mbcta')->get('settings')['data']);
  }

}
