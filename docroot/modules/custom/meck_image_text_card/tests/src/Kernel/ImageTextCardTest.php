<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_image_text_card\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_image_text_card\ImageTextCardData;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Meck Image Text Card: data rules and the rendered cards.
 *
 * @group meck_image_text_card
 */
#[RunTestsInSeparateProcesses]
final class ImageTextCardTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'block',
    'file',
    'image',
    'field',
    'media',
    'meck_regions',
    'meck_fontawesome',
    'meck_component_base',
    'meck_colors',
    'meck_buttons',
    'staff_directory',
    'meck_image_text_card',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_colors']);
  }

  /**
   * Renders the block with the given data.
   */
  private function renderCards(array $data): string {
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_image_text_card', ['data' => $data]);
    $build = $block->build();
    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

  /**
   * A clickable card, a button card and a plain card.
   */
  public function testRendersCards(): void {
    $html = $this->renderCards([
      'heading' => 'Business help',
      'heading_level' => '2',
      'columns' => '3',
      'cards' => [
        [
          'tag' => 'New Service',
          'title' => 'Business Attraction',
          'text' => 'Grants for new jobs.',
          'link' => '/business',
          'action_style' => 'link',
        ],
        [
          'title' => 'Permits',
          'text' => 'Apply online.',
          'link' => 'https://example.com/permits',
          'action_text' => 'Apply',
          'action_style' => 'solid:teal',
        ],
        ['title' => 'Read only'],
      ],
      'more_link' => '/services',
    ]);
    $this->assertStringContainsString('mitc--cols-3', $html);
    $this->assertMatchesRegularExpression('~<h2 class="mitc__heading" id="[^"]+">Business help</h2>~', $html);
    $this->assertStringContainsString('<h3 class="mitc__title">Business Attraction</h3>', $html);
    $this->assertStringContainsString('<p class="mitc__tag">New Service</p>', $html);
    $this->assertStringContainsString('mitc__card mitc__card--clickable', $html);
    $this->assertMatchesRegularExpression('~<a class="mitc__more" href="/business">Learn More<span class="visually-hidden">: Business Attraction</span>~', $html);
    $this->assertStringContainsString('meck-button--teal', $html);
    $this->assertStringContainsString('aria-label="Apply: Permits (opens in a new tab)"', $html);
    $this->assertStringContainsString('<h3 class="mitc__title">Read only</h3>', $html);
    $this->assertStringContainsString('href="/services"', $html);
    $this->assertStringContainsString('--mitc-color: var(--meck-', $html);
  }

  /**
   * Heading and card title styles add classes; empty adds none (1.6.0).
   */
  public function testHeadingStyles(): void {
    $data = [
      'heading' => 'Business help',
      'heading_level' => '2',
      'cards' => [['title' => 'Permits']],
    ];
    $html = $this->renderCards($data);
    $this->assertMatchesRegularExpression('~<h2 class="mitc__heading" id="[^"]+">Business help</h2>~', $html);
    $this->assertStringContainsString('<h3 class="mitc__title">Permits</h3>', $html);

    $html = $this->renderCards(['heading_display' => '4', 'card_display' => '5'] + $data);
    $this->assertMatchesRegularExpression('~<h2 class="mitc__heading meckco-heading-4" id="[^"]+">Business help</h2>~', $html);
    $this->assertStringContainsString('<h3 class="mitc__title meckco-heading-5">Permits</h3>', $html);

    // Hidden is for the heading only; an unknown style is dropped.
    $html = $this->renderCards(['heading_display' => 'hidden', 'card_display' => 'hidden'] + $data);
    $this->assertMatchesRegularExpression('~<h2 class="mitc__heading visually-hidden" id="[^"]+">Business help</h2>~', $html);
    $this->assertStringContainsString('<h3 class="mitc__title">Permits</h3>', $html);
    $this->assertSame('', ImageTextCardData::normalize(['heading_display' => 'big'])['heading_display']);
  }

  /**
   * Cleaning: empty cards drop out, unknown styles fall back, limits apply.
   */
  public function testNormalize(): void {
    $d = ImageTextCardData::normalize([
      'columns' => '7',
      'color' => 'not a ref',
      'cards' => [
        ['title' => '  Spaced   title  ', 'action_style' => 'neon:pink'],
        [],
        ['tag' => '', 'title' => ''],
      ],
    ]);
    $this->assertSame('3', $d['columns']);
    $this->assertSame(ImageTextCardData::DEFAULT_COLOR, $d['color']);
    $this->assertCount(1, $d['cards']);
    $this->assertSame('Spaced title', $d['cards'][0]['title']);
    $this->assertSame('link', $d['cards'][0]['action_style']);
    $this->assertSame('Learn More', $d['cards'][0]['action_text']);
  }

  /**
   * Errors: a title is required; unsafe links and light colors are refused.
   */
  public function testErrors(): void {
    $errors = ImageTextCardData::errors(ImageTextCardData::normalize([
      'color' => ImageTextCardData::DEFAULT_COLOR,
      'cards' => [['tag' => 'Only a tag', 'link' => 'javascript:alert(1)']],
    ]));
    $this->assertArrayHasKey('cards.0.title', $errors);
    $this->assertArrayHasKey('cards.0.link', $errors);
    $this->assertArrayNotHasKey('color', $errors);

    $this->assertContains(ImageTextCardData::DEFAULT_COLOR, ImageTextCardData::refs());
    $this->assertNotContains('county_2027/white', ImageTextCardData::refs());
  }

  /**
   * Saved cards replace the default list.
   */
  public function testSavedCardsReplaceDefaults(): void {
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_image_text_card', [
      'data' => ['cards' => [['title' => 'One']]],
    ]);
    $this->assertCount(1, $block->getConfiguration()['data']['cards']);
  }

  /**
   * Phone layout and default image: cleaned, and the carousel attached.
   */
  public function testPhoneCarouselAndDefaultImage(): void {
    $d = ImageTextCardData::normalize(['phone' => 'slider', 'default_image' => 'not-a-uuid']);
    $this->assertSame('stack', $d['phone']);
    $this->assertSame('', $d['default_image']);

    $block = $this->container->get('plugin.manager.block')->createInstance('meck_image_text_card', [
      'data' => [
        'phone' => 'carousel',
        'cards' => [['title' => 'One'], ['title' => 'Two']],
      ],
    ]);
    $build = $block->build();
    $this->assertContains('meck_image_text_card/carousel', $build['#attached']['library']);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('mitc--phone-carousel', $html);
    $this->assertMatchesRegularExpression('~<ul class="mitc__grid" role="list" id="mitc-list[^"]*">~', $html);
  }

}
