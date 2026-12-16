<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_icon_cta\Kernel;

use Drupal\block\Entity\Block;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_icon_cta\IconCtaData;
use Drupal\meck_icon_cta\Plugin\Block\IconCtaBlock;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Icon CTA: both card styles, the form, cleaning and the schema.
 *
 * @group meck_icon_cta
 */
#[Group('meck_icon_cta')]
#[RunTestsInSeparateProcesses]
class IconCtaKernelTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_icon_cta']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Two cards: a site page with additional text, and an outside link.
   */
  protected function data(array $overrides = []): array {
    return $overrides + [
      'cards' => [
        [
          'icon' => 'phone',
          'text' => 'Call us',
          'body' => "Open <b>weekdays</b>.\n\nClosed on holidays.",
          'link' => '/contact',
          'button' => 'Contact',
        ],
        [
          'icon' => 'credit-card',
          'text' => 'Pay Taxes',
          'link' => 'https://tax.example.com/pay',
          'button' => 'Pay',
        ],
      ],
    ];
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderCards(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_cta_card', ['data' => $data]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Square: one link per card, named by its text; no button or extra text.
   */
  public function testSquare(): void {
    $html = $this->renderCards($this->data(['columns' => '3', 'phone_columns' => '1']));
    $this->assertStringContainsString('mict--square', $html);
    $this->assertStringContainsString('mict--cols-3 mict--phone-1', $html);
    $this->assertStringContainsString('--mict-color: var(--meck-county-2027-bright-blue', $html);
    $this->assertStringContainsString('data-icon="phone"', $html);
    $this->assertSame(2, substr_count($html, '<a '));
    $this->assertMatchesRegularExpression('~<a class="mict__text mict__link" href="[^"]*/contact">Call us</a>~', $html);
    $this->assertMatchesRegularExpression('~target="_blank"[^>]*>Pay Taxes<span class="visually-hidden"> \(opens in a new tab\)</span>~', $html);
    $this->assertStringNotContainsString('meck-button', $html);
    $this->assertStringNotContainsString('mict__body', $html);
    $this->assertDoesNotMatchRegularExpression('~<h[1-6]~', $html);
  }

  /**
   * Large: additional text, and a Meck Button that names its card.
   */
  public function testLarge(): void {
    $html = $this->renderCards($this->data(['style' => 'large', 'icon_size' => 'xxl', 'tone' => 'teal']));
    $this->assertStringContainsString('mict--large mict--icon-xxl', $html);
    $this->assertSame(2, substr_count($html, '<a '));
    $this->assertStringContainsString('meck-button--teal', $html);
    $this->assertStringContainsString('aria-label="Contact: Call us"', $html);
    $this->assertStringContainsString('<p class="mict__text">Call us</p>', $html);
    $this->assertStringContainsString('aria-label="Pay: Pay Taxes (opens in a new tab)"', $html);
    // Only the card with additional text prints it: plain text, 2 paragraphs.
    $this->assertSame(1, substr_count($html, 'class="mict__body"'));
    $this->assertStringContainsString('<p>Open &lt;b&gt;weekdays&lt;/b&gt;.</p>', $html);
    $this->assertStringContainsString('<p>Closed on holidays.</p>', $html);
  }

  /**
   * Without a button the text is the link; the icon can sit beside it.
   */
  public function testLargeWithoutButton(): void {
    $data = $this->data(['style' => 'wide', 'icon_background' => 'solid']);
    $data['cards'][0]['button'] = $data['cards'][1]['button'] = '';
    $html = $this->renderCards($data);
    $this->assertStringContainsString('mict--wide mict--icon-l mict--bg-solid', $html);
    $this->assertSame(2, substr_count($html, '<a '));
    $this->assertStringNotContainsString('meck-button', $html);
    $this->assertStringContainsString('<p>Closed on holidays.</p>', $html);
    $this->assertMatchesRegularExpression('~<a class="mict__text mict__link" href="[^"]*/contact">Call us</a>~', $html);
  }

  /**
   * No link: plain items with no link or button, even with saved links.
   */
  public function testNoLink(): void {
    $data = $this->data(['style' => 'wide', 'no_link' => TRUE, 'icon_background' => 'white']);
    $data['cards'][1]['link'] = '';
    $html = $this->renderCards($data);
    $this->assertStringContainsString('mict--bg-white', $html);
    $this->assertStringContainsString('mict--no-link', $html);
    $this->assertStringNotContainsString('<a ', $html);
    $this->assertStringNotContainsString('meck-button', $html);
    $this->assertStringContainsString('<p class="mict__text">Call us</p>', $html);
    $this->assertStringContainsString('<p class="mict__text">Pay Taxes</p>', $html);
    $this->assertStringContainsString('<p>Closed on holidays.</p>', $html);
    $this->assertSame(['icon', 'text'], array_keys(IconCtaData::cardErrors(IconCtaData::emptyCard(), 1, TRUE)));
    // Blocks saved before the option keep their links.
    $this->assertFalse(IconCtaData::normalize($this->data())['no_link']);
    $this->assertStringNotContainsString('mict--no-link', $this->renderCards($this->data()));
  }

  /**
   * The form saves a card without a link only when "No link" is on.
   */
  public function testNoLinkForm(): void {
    foreach ([1 => 0, 0 => 1] as $no_link => $errors) {
      $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_cta_card', []);
      $state = new FormState();
      $form = $block->blockForm([], $state);
      $this->assertSame(':input[name="settings[section][no_link]"]', key($form['cards'][0]['link']['#states']['invisible']));
      $state->setValues([
        'section' => ['style' => 'square', 'no_link' => $no_link],
        'cards' => [['icon' => ['icon' => 'phone', 'style' => 'solid'], 'text' => 'Call us', 'link' => '']],
      ]);
      $block->blockValidate($form, $state);
      $this->assertCount($errors, $state->getErrors());
      $block->blockSubmit($form, $state);
      $this->assertSame((bool) $no_link, $block->getConfiguration()['data']['no_link']);
    }
  }

  /**
   * The heading's level and its style are separate choices.
   */
  public function testHeading(): void {
    $html = $this->renderCards($this->data([
      'heading' => 'Get started',
      'heading_level' => '3',
      'heading_display' => '2',
    ]));
    $this->assertStringContainsString('<h3 class="mict__heading meckco-heading-2">Get started</h3>', $html);
    $html = $this->renderCards($this->data(['heading' => 'Get started', 'heading_display' => 'hidden']));
    $this->assertStringContainsString('<h2 class="mict__heading visually-hidden">', $html);
  }

  /**
   * Bad values fall back; unsafe links never print; no cards, no markup.
   */
  public function testCleaning(): void {
    $d = IconCtaData::normalize([
      'style' => 'round',
      'columns' => '9',
      'color' => 'county_2020/white',
      'tone' => 'pink',
    ]);
    $this->assertSame('square', $d['style']);
    $this->assertSame('4', $d['columns']);
    $this->assertSame(IconCtaData::DEFAULT_COLOR, $d['color']);
    $this->assertSame('blue', $d['tone']);
    $unsafe = ['icon' => 'phone', 'text' => 'X', 'link' => 'javascript:alert(1)'];
    $this->assertSame('', $this->renderCards(['cards' => [$unsafe]]));
    $this->assertSame(['icon', 'text', 'link'], array_keys(IconCtaData::cardErrors(IconCtaData::emptyCard(), 1)));
  }

  /**
   * The form adds cards up to the limit and removes the right one.
   */
  public function testForm(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_cta_card', ['data' => $this->data()]);
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $rows = static fn(array $form): array => array_values(array_filter(array_keys($form['cards']), 'is_int'));
    $this->assertSame([0, 1], $rows($form));
    $this->assertSame('meck_color_picker', $form['section']['color']['#type']);
    $this->assertSame(':input[name="settings[section][style]"]', key($form['section']['icon_size']['#states']['invisible']));
    $this->assertArrayHasKey('invisible', $form['cards'][0]['body']['#states']);
    $this->assertContains('county_2027/light_orange', $form['section']['color']['#refs']);
    $this->assertNotContains('county_2027/lime_green', $form['section']['color']['#refs']);
    $state->setTriggeringElement(['#mict_row' => 0]);
    IconCtaBlock::removeCardSubmit($form, $state);
    $form = $block->blockForm([], $state);
    $this->assertSame([1], $rows($form));
    $this->assertSame('Pay Taxes', $form['cards'][1]['text']['#default_value']);
    for ($i = 0; $i < 20; $i++) {
      IconCtaBlock::addCardSubmit($form, $state);
    }
    $form = $block->blockForm([], $state);
    $this->assertCount(IconCtaData::MAX_CARDS, $rows($form));
    $this->assertFalse($form['cards']['add']['#access']);
  }

  /**
   * Submitted values are saved and match the schema.
   */
  public function testSubmitAndSchema(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_cta_card', []);
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $state->setValues([
      'section' => [
        'heading' => 'Start',
        'heading_level' => '2',
        'style' => 'large',
        'columns' => '2',
        'color' => 'county_2020/teal',
        'tone' => 'teal',
      ],
      'cards' => [
        0 => [
          'icon' => ['icon' => 'phone', 'style' => 'solid'],
          'text' => 'Call us',
          'body' => 'Open weekdays.',
          'link' => '/contact',
          'button' => 'Call',
        ],
        1 => [
          'icon' => ['icon' => '', 'style' => 'solid'],
          'text' => '',
          'body' => '',
          'link' => '',
          'button' => 'Learn More',
        ],
        'add' => 'Add card',
      ],
    ]);
    $block->blockValidate($form, $state);
    $this->assertSame([], $state->getErrors());
    $block->blockSubmit($form, $state);
    $data = $block->getConfiguration()['data'];
    $this->assertCount(1, $data['cards']);
    $this->assertSame('large', $data['style']);
    $this->assertSame('county_2020/teal', $data['color']);

    \Drupal::service('theme_installer')->install(['stark']);
    Block::create([
      'id' => 'mict',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_icon_cta_card',
      'settings' => ['label' => 'Icon CTA', 'label_display' => '0', 'data' => $data],
    ])->save();
    $card = Block::load('mict')->get('settings')['data']['cards'][0];
    $this->assertSame('Call us', $card['text']);
    $this->assertSame('Open weekdays.', $card['body']);
  }

}
