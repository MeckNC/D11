<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_buttons\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_buttons\Controller\ButtonStylesPage;
use Drupal\meck_buttons\Controller\StylesFeedController;
use Drupal\meck_buttons\Form\ButtonStylesForm;
use Drupal\user\Entity\Role;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration

/**
 * Meck Buttons with the real Meck Colors palette.
 *
 * @group meck_buttons
 */
#[Group('meck_buttons')]
class MeckButtonsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'file'];

  /**
   * Lock Q9-Q13: tone => [fill, hover fill, White label] palette hex.
   */
  public const LOCKED_HEX = [
    'blue' => ['#2058CA', '#1D4FB6', '#172C58'],
    'green' => ['#5B682B', '#485322', '#485322'],
    'teal' => ['#337687', '#143036', '#143036'],
    'purple' => ['#3B1D6C', '#180C2B', '#29144C'],
    'orange' => ['#B25231', '#592918', '#592918'],
    'gold' => ['#493C1A', '#80682D', '#493C1A'],
    // 1.1.0: County 2020 tones.
    'red' => ['#D93838', '#602138', '#D93838'],
    'navy' => ['#001E62', '#283E79', '#001E62'],
    'grey' => ['#5D594D', '#333333', '#5D594D'],
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system']);
    \Drupal::service('module_installer')->install(['meck_buttons']);
    $this->container = \Drupal::getContainer();
    \Drupal::service('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->role('source');
  }

  /**
   * Sets this site's role (meck_fontawesome's setting) and www address.
   */
  protected function role(string $role, array $more = []): void {
    $settings = Settings::getAll();
    $this->config('meck_regions.settings')->set('site_role', $role === 'source' ? 'county' : 'department')->save();
    $settings['meck_regions_county_base_url'] = 'https://www.example.test';
    // meck_regions 1.0.12 only accepts listed County hosts.
    $settings['meck_regions_county_allowed_hosts'] = ['example.test'];
    new Settings($more + $settings);
  }

  /**
   * The styles service with a mocked HTTP client (other sites read www).
   */
  protected function stylesWith(array $responses): ButtonStyles {
    $mock = new MockHandler($responses);
    // Only the test's County host answers: meck_regions 1.0.12 falls back to
    // the environment's real County site when the chosen one fails, and that
    // second request must not use up the next queued response.
    $handler = static fn($request, $options) => $request->getUri()->getPath() === ButtonStyles::FEED_PATH
      && !str_ends_with($request->getUri()->getHost(), 'mecknc.gov')
      && !str_ends_with($request->getUri()->getHost(), 'acquia-sites.com')
      ? $mock($request, $options)
      : \GuzzleHttp\Promise\Create::promiseFor(new Response(404));
    $this->container->set('http_client', new Client(['handler' => HandlerStack::create($handler)]));
    $this->container->set('meck_regions.county_source', NULL);
    $styles = new ButtonStyles(
      \Drupal::service('meck_fontawesome.allowed'),
      \Drupal::service('meck_colors.palette'),
      \Drupal::service('config.factory'),
      \Drupal::service('state'),
      \Drupal::service('datetime.time'),
      \Drupal::service('cache_tags.invalidator'),
      \Drupal::service('logger.factory'),
      \Drupal::service('file_system'),
    );
    $this->container->set('meck_buttons.styles', $styles);
    return $styles;
  }

  /**
   * Renders a render array to a string.
   */
  protected function html(array &$build): string {
    $renderer = \Drupal::service('renderer');
    return (string) $renderer->renderInIsolation($build);
  }

  /**
   * Renders a render array given by value.
   */
  protected function htmlOf(array $build): string {
    return $this->html($build);
  }

  /**
   * A feed response.
   */
  protected function feedResponse(array $tones, string $type = 'application/json', int $code = 200, string $format = ButtonStyles::FORMAT): Response {
    return new Response($code, ['Content-Type' => $type], json_encode(['format' => $format, 'source' => 'www.example.test', 'updated' => 1700000000, 'tones' => $tones]));
  }

  /**
   * The defaults are the locked palette colors and every pair passes.
   */
  public function testDefaults(): void {
    $styles = \Drupal::service('meck_buttons.styles');
    $this->assertSame('default', $styles->current()['origin']);
    $this->assertSame(ButtonStyles::DEFAULTS, $styles->tones());
    foreach (self::LOCKED_HEX as $tone => $hex) {
      foreach (ButtonStyles::FIELDS as $i => $field) {
        $this->assertSame($hex[$i], $styles->color(ButtonStyles::DEFAULTS[$tone][$field])['hex'], "$tone $field");
      }
    }
    $this->assertSame('#001E62', $styles->color(ButtonStyles::NAVY)['hex']);
    $this->assertSame('#FFFFFF', $styles->color(ButtonStyles::WHITE)['hex']);
    $this->assertSame([], $styles->problems(ButtonStyles::DEFAULTS));
    $css = $styles->css();
    $this->assertStringContainsString('--meck-button-blue-bg: var(--meck-county-2027-bright-blue, #2058CA);', $css);
    $this->assertStringContainsString('--meck-button-green-bg: var(--meck-county-2027-lime-green-dark-5, #5B682B);', $css);
    $this->assertStringContainsString('--meck-button-gold-bg-hover: var(--meck-county-2027-gold-dark-3, #80682D);', $css);
    $this->assertStringContainsString('--meck-button-orange-label: var(--meck-county-2027-light-orange-dark-6, #592918);', $css);
    $this->assertStringContainsString('--meck-button-teal-outline: var(--meck-county-2027-teal, #337687);', $css);
    $this->assertSame(36, substr_count($css, '--meck-button-'));
    // The generated stylesheet and the tokens library.
    $uri = $styles->cssUri();
    $this->assertStringStartsWith('public://meck-buttons/meck-buttons-', $uri);
    $this->assertSame($css, file_get_contents($uri));
    $lib = \Drupal::service('library.discovery')->getLibraryByName('meck_buttons', 'tokens');
    $this->assertSame(['meck_colors/tokens'], $lib['dependencies']);
    $this->assertStringContainsString('meck-buttons/meck-buttons-', $lib['css'][0]['data']);
    $this->assertSame([], \Drupal::configFactory()->listAll('meck_buttons'), 'meck_buttons has no configuration.');
  }

  /**
   * Failing picks are named, pair by pair (lock Q1).
   */
  public function testProblems(): void {
    $styles = \Drupal::service('meck_buttons.styles');
    $tones = ButtonStyles::DEFAULTS;
    $tones['gold']['bg_hover'] = 'county_2027/gold:dark-1';
    $tones['teal']['label'] = 'county_2027/teal:light-3';
    $tones['orange']['bg'] = 'county_2027/light_orange';
    $tones['blue']['bg'] = 'county_2027/nope';
    $p = $styles->problems($tones);
    $this->assertSame(['blue', 'teal', 'orange', 'gold'], array_keys($p));
    $this->assertSame('Gold: white label on the hover fill Gold darker 1 (#A4863B) is 3.47:1; it needs 4.50:1.', (string) $p['gold']['bg_hover']);
    $this->assertSame('Teal: the White button label Teal lighter 3 (#709FAB) on white is 2.90:1; it needs 4.50:1.', (string) $p['teal']['label']);
    $this->assertStringStartsWith('Orange: white label on the fill Light Orange (', (string) $p['orange']['bg']);
    $this->assertSame('Blue: "county_2027/nope" is not a Meck Colors palette color.', (string) $p['blue']['bg']);
    // A fill can pass 3:1 (outline, ring) and still fail the 4.5:1 label.
    $tones = ButtonStyles::DEFAULTS;
    $tones['gold']['bg'] = 'county_2027/gold:dark-2';
    $this->assertStringContainsString('white label on the fill Gold darker 2 (#927735) is 4.27:1', (string) $styles->problems($tones)['gold']['bg']);
  }

  /**
   * The render element: <a> with a url, <button> without (lock Q18).
   */
  public function testRenderElement(): void {
    $build = [
      '#type' => 'meck_button',
      '#label' => 'Apply now',
      '#url' => Url::fromUri('internal:/apply'),
      '#style' => 'white',
      '#tone' => 'teal',
      '#attributes' => ['id' => 'apply'],
    ];
    $html = $this->html($build);
    $this->assertMatchesRegularExpression('#^<a id="apply" class="meck-button meck-button--white meck-button--teal" href="[^"]*/apply">Apply now</a>$#', trim($html));
    $this->assertContains('meck_buttons/buttons', $build['#attached']['library']);
    $this->assertContains(ButtonStyles::CACHE_TAG, $build['#cache']['tags']);
    $html = $this->htmlOf(['#type' => 'meck_button', '#label' => 'Send']);
    $this->assertSame('<button class="meck-button meck-button--solid meck-button--blue" type="button">Send</button>', trim($html));
    $html = $this->htmlOf(['#type' => 'meck_button', '#label' => 'Go', '#button_type' => 'submit', '#tone' => 'pink', '#style' => 'ghost']);
    $this->assertSame('<button class="meck-button meck-button--solid meck-button--blue" type="submit">Go</button>', trim($html));
    $html = $this->htmlOf(['#type' => 'meck_button', '#label' => 'X', '#url' => 'javascript:alert(1)', '#tone' => 'gold']);
    $this->assertStringNotContainsString('javascript', $html);
    $html = $this->htmlOf(['#type' => 'meck_button', '#label' => '<b>Bold</b>']);
    $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt;', $html);
    $html = $this->htmlOf(['#type' => 'meck_button', '#label' => 'Send', '#disabled' => TRUE, '#button_type' => 'submit']);
    $this->assertSame('<button class="meck-button meck-button--solid meck-button--blue" disabled type="submit">Send</button>', trim($html));
    $html = $this->htmlOf([
      '#type' => 'meck_button',
      '#label' => 'Unavailable',
      '#url' => '/apply',
      '#disabled' => TRUE,
      '#attributes' => ['href' => '/other', 'tabindex' => '0'],
    ]);
    $this->assertStringNotContainsString('href', $html);
    $this->assertStringContainsString('role="link"', $html);
    $this->assertStringContainsString('aria-disabled="true"', $html);
    $this->assertStringContainsString('tabindex="-1"', $html);
  }

  /**
   * The Twig include (lock Q18).
   */
  public function testTwigInclude(): void {
    $html = $this->htmlOf([
      '#type' => 'inline_template',
      '#template' => "{% include '@meck_buttons/meck-button.html.twig' with { label: 'Pay', url: '/pay', style: 'white', tone: 'orange' } only %}|{% include '@meck_buttons/meck-button.html.twig' with { label: 'Next', button_type: 'submit', tone: 'purple' } only %}",
    ]);
    $this->assertSame('<a class="meck-button meck-button--white meck-button--orange" href="/pay">Pay</a>|<button class="meck-button meck-button--solid meck-button--purple" type="submit">Next</button>', trim($html));
  }

  /**
   * The SDC (Drupal Canvas) prints the same HTML as the old template.
   */
  public function testSingleDirectoryComponent(): void {
    $sdc = static fn(array $props): array => ['#type' => 'component', '#component' => 'meck_buttons:meck_button', '#props' => $props];
    // A link button.
    $expected = '<a class="meck-button meck-button--white meck-button--teal" href="/apply">Apply now</a>';
    $build = $sdc(['label' => 'Apply now', 'url' => '/apply', 'style' => 'white', 'tone' => 'teal']);
    $this->assertSame($expected, trim($this->html($build)));
    $this->assertContains('meck_buttons/buttons', $build['#attached']['library']);
    $this->assertContains(ButtonStyles::CACHE_TAG, $build['#cache']['tags']);
    $this->assertSame($expected, trim($this->htmlOf(['#type' => 'meck_button', '#label' => 'Apply now', '#url' => '/apply', '#style' => 'white', '#tone' => 'teal'])));
    // A disabled link.
    $expected = '<a class="meck-button meck-button--solid meck-button--blue" role="link" aria-disabled="true" tabindex="-1">Unavailable</a>';
    $this->assertSame($expected, trim($this->htmlOf($sdc(['label' => 'Unavailable', 'url' => '/apply', 'disabled' => TRUE]))));
    $this->assertSame($expected, trim($this->htmlOf(['#type' => 'meck_button', '#label' => 'Unavailable', '#url' => '/apply', '#disabled' => TRUE])));
    // A bare <button>, and the same limits on unknown values.
    $expected = '<button class="meck-button meck-button--solid meck-button--blue" type="button">Send</button>';
    $this->assertSame($expected, trim($this->htmlOf($sdc(['label' => 'Send']))));
    $this->assertSame($expected, trim($this->htmlOf($sdc(['label' => 'Send', 'button_type' => 'nope', 'style' => 'ghost', 'tone' => 'pink']))));
    $this->assertSame($expected, trim($this->htmlOf(['#type' => 'meck_button', '#label' => 'Send'])));
    $this->assertSame('<button class="meck-button meck-button--solid meck-button--blue" disabled type="submit">Send</button>', trim($this->htmlOf($sdc(['label' => 'Send', 'button_type' => 'submit', 'disabled' => TRUE]))));
    $this->assertStringNotContainsString('javascript', $this->htmlOf($sdc(['label' => 'X', 'url' => 'javascript:alert(1)'])));
  }

  /**
   * The page on www: blocked save names the pairs; a good save is kept.
   */
  public function testFormOnWww(): void {
    $form = ButtonStylesPage::create($this->container)->page();
    $this->assertSame('meck_buttons_styles', $form['#form_id']);
    $this->assertSame('meck_buttons_matrix', $form['matrix']['#theme']);
    $this->assertSame('meck_color_picker', $form['tones']['gold']['bg_hover']['#type']);
    $this->assertSame('county_2027/gold:dark-3', $form['tones']['gold']['bg_hover']['#default_value']);
    $this->assertArrayHasKey('submit', $form['actions']);
    $matrix = $this->html($form['matrix']);
    $this->assertSame(54, substr_count($matrix, 'Button Text'));
    $this->assertSame(36, substr_count($matrix, '<button '));
    $this->assertSame(18, substr_count($matrix, ' disabled type="button"'));
    $this->assertSame(18, substr_count($matrix, 'is-hover'));
    $this->assertStringContainsString('Variant matrix', $matrix);

    $values = ButtonStyles::DEFAULTS;
    $values['gold']['bg_hover'] = 'county_2027/gold:dark-1';
    $fs = (new FormState())->setValues(['tones' => $values, 'op' => 'Save']);
    \Drupal::formBuilder()->submitForm(ButtonStylesForm::class, $fs);
    $errors = array_map('strval', $fs->getErrors());
    $this->assertSame(['tones][gold][bg_hover' => 'Gold: white label on the hover fill Gold darker 1 (#A4863B) is 3.47:1; it needs 4.50:1.'], $errors);
    $this->assertNull(\Drupal::state()->get(ButtonStyles::STATE_SOURCE));

    $values = ButtonStyles::DEFAULTS;
    $values['teal']['bg'] = 'county_2027/teal:dark-1';
    $fs = (new FormState())->setValues(['tones' => $values, 'op' => 'Save']);
    \Drupal::formBuilder()->submitForm(ButtonStylesForm::class, $fs);
    $this->assertSame([], $fs->getErrors());
    $saved = \Drupal::state()->get(ButtonStyles::STATE_SOURCE);
    $this->assertSame('county_2027/teal:dark-1', $saved['tones']['teal']['bg']);
    $styles = \Drupal::service('meck_buttons.styles');
    $this->assertSame('www', $styles->current()['origin']);
    $this->assertStringContainsString('--meck-button-teal-bg: var(--meck-county-2027-teal-dark-1, ', $styles->css());

    // The public feed: palette ids only.
    $response = StylesFeedController::create($this->container)->feed();
    $this->assertSame(200, $response->getStatusCode());
    $body = json_decode((string) $response->getContent(), TRUE);
    $this->assertSame(ButtonStyles::FORMAT, $body['format']);
    $this->assertSame('county_2027/teal:dark-1', $body['tones']['teal']['bg']);
    $this->assertStringNotContainsString('#', (string) $response->getContent());
    $this->assertContains(ButtonStyles::CACHE_TAG, $response->getCacheableMetadata()->getCacheTags());
  }

  /**
   * Other sites: read-only page, no feed, never save.
   */
  public function testChildPage(): void {
    $this->role('subscriber');
    $this->stylesWith([new Response(503)]);
    $page = ButtonStylesPage::create($this->container)->page();
    $this->assertSame('Teal buttons', (string) $page['tones']['teal']['#title']);
    $this->assertSame('Fill: Teal (#337687)', (string) $page['tones']['teal']['#items']['bg']);
    $this->assertSame('White button text: Teal darker 6 (#143036)', (string) $page['tones']['teal']['#items']['label']);
    $about = (string) $page['about']['#markup'];
    $html = $this->html($page);
    $this->assertStringNotContainsString('<form', $html, 'Read-only: no form, nothing to submit.');
    $this->assertStringNotContainsString('<label', $html);
    $this->assertStringNotContainsString('meck-color-picker', $html);
    $this->assertSame(36, substr_count($html, '<button '));
    $this->assertSame(18, substr_count($html, ' disabled type="button"'));
    $this->assertStringContainsString('These button styles are managed on www.example.test. Changes made there reach this site within 10 minutes.', $about);
    $this->assertStringContainsString('Not read from www yet. Until it is, this site uses the standard button styles.', $about);
    $this->assertStringContainsString('could not read them: www did not send the styles (no answer, an error, or not JSON). The last good copy is kept.', $about);
    $this->assertFalse(\Drupal::service('meck_buttons.styles')->save(ButtonStyles::DEFAULTS));
    $this->assertSame(404, StylesFeedController::create($this->container)->feed()->getStatusCode());
  }

  /**
   * Reading www: good copies are kept, anything else changes nothing.
   */
  public function testChildRefresh(): void {
    $this->role('subscriber');
    $teal = ButtonStyles::DEFAULTS;
    $teal['teal']['bg'] = 'county_2027/teal:dark-1';
    $failing = ButtonStyles::DEFAULTS;
    $failing['gold']['bg_hover'] = 'county_2027/gold:dark-1';
    $unknown = ButtonStyles::DEFAULTS;
    $unknown['blue']['bg'] = 'county_2027/not_here';
    $styles = $this->stylesWith([
      new Response(500),
      $this->feedResponse($teal),
      $this->feedResponse(ButtonStyles::DEFAULTS, 'text/html'),
      $this->feedResponse(ButtonStyles::DEFAULTS, 'application/json', 200, 'meck_tabs.allowed/1'),
      $this->feedResponse($failing),
      $this->feedResponse($unknown),
      new Response(200, ['Content-Type' => 'application/json'], '{"format":'),
    ]);
    $this->assertFalse($styles->refresh());
    $this->assertSame('default', $styles->current()['origin']);
    $this->assertSame('www did not send the styles (no answer, an error, or not JSON)', $styles->status()['message']);
    $this->assertTrue($styles->refresh());
    $this->assertSame('feed', $styles->current()['origin']);
    $this->assertSame('county_2027/teal:dark-1', $styles->tones()['teal']['bg']);
    $this->assertSame(1700000000, $styles->current()['updated']);
    // An HTML page and a cut-off reply are "did not send"; a JSON reply of
    // the wrong kind is a format problem.
    $none = 'www did not send the styles (no answer, an error, or not JSON)';
    foreach ([$none, 'the styles were not in the expected format', 'a color is not in this site\'s palette or fails contrast here', 'a color is not in this site\'s palette or fails contrast here', $none] as $message) {
      $this->assertFalse($styles->refresh());
      $this->assertSame($message, $styles->status()['message']);
      $this->assertSame('county_2027/teal:dark-1', $styles->tones()['teal']['bg'], 'The last good copy is kept.');
    }
    // Read at most every 10 minutes (meck_fontawesome's cache time).
    $styles = $this->stylesWith([$this->feedResponse(ButtonStyles::DEFAULTS)]);
    $styles->refreshIfStale();
    $this->assertSame('county_2027/teal:dark-1', $styles->tones()['teal']['bg']);
    \Drupal::state()->delete(ButtonStyles::STATE_STATUS);
    $styles->refreshIfStale();
    $this->assertSame(ButtonStyles::DEFAULTS, $styles->tones());
    // A local address can be explicitly selected by environment settings
    // (meck_regions allows plain http only for loopback hosts).
    $this->role('subscriber', ['meck_regions_county_base_url' => 'http://localhost:8080']);
    $styles = $this->stylesWith([$this->feedResponse($teal)]);
    $this->assertTrue($styles->refresh());
    $this->assertSame('http://localhost:8080/meck-buttons/styles.json', $styles->status()['url']);
  }

  /**
   * Route, permission, menu link (lock Q5, Q6).
   */
  public function testRouteAndPermission(): void {
    $provider = \Drupal::service('router.route_provider');
    $route = $provider->getRouteByName('meck_buttons.settings');
    $this->assertSame('/admin/appearance/meck-buttons', $route->getPath());
    $this->assertSame('administer meck buttons', $route->getRequirement('_permission'));
    $this->assertSame('/meck-buttons/styles.json', $provider->getRouteByName('meck_buttons.feed')->getPath());
    $perms = \Drupal::service('user.permissions')->getPermissions();
    $this->assertSame('Administer Meck buttons', (string) $perms['administer meck buttons']['title']);
    $this->assertTrue($perms['administer meck buttons']['restrict access']);
    foreach (Role::loadMultiple() as $role) {
      $this->assertFalse($role->hasPermission('administer meck buttons'), $role->id());
    }
    $link = \Drupal::service('plugin.manager.menu.link')->getDefinition('meck_buttons.settings');
    $this->assertSame('system.themes_page', $link['parent']);
    $this->assertSame('Meck Buttons', (string) $link['title']);
  }

}
