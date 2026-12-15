<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_tabs\Kernel;

use Drupal\meck_tabs\Controller\AllowedFeedController;
use Drupal\user\Entity\Role;
use Drupal\user\UserInterface;
use Drupal\user\Entity\User;
use Drupal\meck_tabs\Controller\EditItemController;
use Drupal\block\Entity\Block;
use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_tabs\TabsColors;
use Drupal\meck_tabs\AllowedComponents;
use Drupal\meck_tabs\Form\AllowedComponentsForm;
use Drupal\meck_tabs\TabsContent;
use Drupal\Core\Form\FormState;
use Drupal\Core\Site\Settings;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * Install, ARIA markup, default tab, ?tab=, existing components, access.
 *
 * @group meck_tabs
 */
// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
#[Group('meck_tabs')]
class TabsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'block_content', 'field', 'text', 'text_with_summary', 'filter'];
  // 'text_with_summary': Drupal 11.5 moved the basic block body's field type there.

  /**
   * A reusable library block.
   */
  protected BlockContent $libraryBlock;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('block_content');
    $this->installConfig(['filter', 'system']);
    \Drupal::service('module_installer')->install(['meck_tabs']);
    $this->container = \Drupal::getContainer();
    \Drupal::service('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    // Anonymous may view published library blocks.
    user_role_grant_permissions('anonymous', ['access content']);
    BlockContentType::create(['id' => 'basic', 'label' => 'Basic'])->save();
    // A body field (core's helper is deprecated in 11.3).
    if (!FieldStorageConfig::loadByName('block_content', 'body')) {
      FieldStorageConfig::create([
        'field_name' => 'body',
        'entity_type' => 'block_content',
        'type' => 'text_with_summary',
      ])->save();
    }
    FieldConfig::create([
      'field_name' => 'body',
      'entity_type' => 'block_content',
      'bundle' => 'basic',
      'label' => 'Body',
    ])->save();
    \Drupal::service('entity_display.repository')->getViewDisplay('block_content', 'basic')
      ->setComponent('body', ['type' => 'text_default', 'label' => 'hidden'])->save();
    $this->libraryBlock = BlockContent::create([
      'type' => 'basic',
      'info' => 'Services text (test)',
      'reusable' => TRUE,
      'body' => ['value' => 'Library block body (test)', 'format' => 'plain_text'],
    ]);
    $this->libraryBlock->save();
    Block::create([
      'id' => 'tabs_powered',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'system_powered_by_block',
      'settings' => [
        'id' => 'system_powered_by_block',
        'label' => 'Powered (test)',
        'label_display' => '0',
        'provider' => 'system',
      ],
      'status' => FALSE,
    ])->save();
  }

  /**
   * Block data with two tabs: a library block and a Block layout block.
   */
  protected function data(array $extra = []): array {
    return $extra + [
      'heading' => 'Find it (test)',
      'intro' => 'Section intro (test)',
      'tabs' => [
        [
          'label' => 'Services',
          'icon' => 'list',
          'intro' => 'Do it online.',
          'view_all_link' => '/services',
          'items' => ['block_content:' . $this->libraryBlock->uuid()],
        ],
        [
          'label' => 'About',
          'slug' => 'about-us',
          'view_all_text' => 'All about us',
          'view_all_link' => 'https://example.com/about',
          'items' => ['block:tabs_powered'],
        ],
      ],
    ];
  }

  /**
   * Renders the block for a request with the given query.
   */
  protected function renderTabs(array $data, array $query = []): array {
    $stack = \Drupal::requestStack();
    $request = Request::create('/test', 'GET', $query);
    $stack->push($request);
    try {
      $block = \Drupal::service('plugin.manager.block')->createInstance('meck_tabs', ['data' => $data]);
      $build = $block->build();
      $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    }
    finally {
      $stack->pop();
    }
    return [$html, CacheableMetadata::createFromRenderArray($build)];
  }

  /**
   * Install: version, dependencies, palette values.
   */
  public function testInstall(): void {
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_tabs');
    // At least the release this test was written for (not exactly: it would
    // fail on every later release).
    $this->assertTrue(version_compare($info['version'], '1.3.4', '>='), $info['version']);
    $this->assertContains('meck_fontawesome:meck_fontawesome (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_component_base:meck_component_base (>=1.4.2)', $info['dependencies']);
    $palette = \Drupal::service('meck_colors.palette');
    foreach (TabsColors::PALETTE_HEX as $ref => $hex) {
      $live = $palette->hex($ref);
      if ($live !== NULL) {
        $this->assertSame($hex, strtolower($live), $ref);
      }
    }
    foreach ([...array_values(TabsColors::DEFAULTS), TabsColors::TAB_REF, 'county_2020/black', 'county_2020/white'] as $ref) {
      $this->assertNotNull($palette->hex($ref), $ref);
    }
    $this->assertTrue(\Drupal::service('plugin.manager.block')->hasDefinition('meck_tabs'));
  }

  /**
   * ARIA tabs: tablist named by the heading, tabs control panels.
   */
  public function testAria(): void {
    [$html, $cache] = $this->renderTabs($this->data());
    $this->assertStringNotContainsString('data-component-id=', $html);
    $this->assertSame(2, substr_count($html, '<div class="meck-tabs__item">'));
    $this->assertMatchesRegularExpression('#<section[^>]+data-meck-tabs[^>]+aria-labelledby="(meck-tabs-[0-9a-f]{8})-heading"#', $html);
    preg_match('#id="(meck-tabs-[0-9a-f]{8})"#', $html, $m);
    $id = $m[1];
    $this->assertStringContainsString('<h2 class="meck-tabs__heading" id="' . $id . '-heading">Find it (test)</h2>', $html);
    $this->assertStringContainsString('role="tablist" aria-labelledby="' . $id . '-heading"', $html);
    $this->assertSame(2, substr_count($html, 'role="tab"'));
    $this->assertSame(2, substr_count($html, 'role="tabpanel"'));
    $this->assertMatchesRegularExpression('#role="tab" id="' . $id . '-tab-services" href="\?tab=services\#' . $id . '" aria-controls="' . $id . '-panel-services" aria-selected="true" tabindex="0"#', $html);
    $this->assertMatchesRegularExpression('#role="tab" id="' . $id . '-tab-about-us" href="\?tab=about-us\#' . $id . '" aria-controls="' . $id . '-panel-about-us" aria-selected="false" tabindex="-1"#', $html);
    $this->assertMatchesRegularExpression('#role="tabpanel" id="' . $id . '-panel-services" aria-labelledby="' . $id . '-tab-services" tabindex="0">#', $html);
    $this->assertMatchesRegularExpression('#role="tabpanel" id="' . $id . '-panel-about-us" aria-labelledby="' . $id . '-tab-about-us" tabindex="0" hidden>#', $html);
    // Icon is decorative.
    $this->assertStringContainsString('<span class="meck-fa meck-fa--solid meck-tabs__icon" aria-hidden="true" data-icon="list">', $html);
    // View all (1.2.0): on the tab row, one per tab, only the open tab's
    // shown; name "View all Services"; outside link opens a new tab.
    $this->assertMatchesRegularExpression('#<div class="meck-tabs__more-wrap">\s*<a class="meck-tabs__more" href="/services" data-for="services">View all<span class="visually-hidden"> Services</span><span class="meck-tabs__arrow" aria-hidden="true"></span>#', $html);
    $this->assertMatchesRegularExpression('#<a target="_blank" rel="noopener" class="meck-tabs__more" href="https://example.com/about" data-for="about-us" hidden>All about us<span class="visually-hidden"> \(opens in a new tab\)</span>#', $html);
    // "All about us" already names the tab: no extra words.
    $this->assertStringNotContainsString('All about us<span class="visually-hidden"> About', $html);
    // The View all links sit before the panels (tab row), not inside them.
    $this->assertLessThan(strpos($html, 'role="tabpanel"'), strpos($html, 'meck-tabs__more"'));
    $this->assertStringNotContainsString('style="', $html, 'Default colors print no inline style.');
    $this->assertContains('url.query_args:tab', $cache->getCacheContexts());
    $this->assertContains('config:meck_color_list', $cache->getCacheTags());
  }

  /**
   * Existing components render; nesting and unknown refs never do.
   */
  public function testContent(): void {
    [$html] = $this->renderTabs($this->data());
    $this->assertStringContainsString('Library block body (test)', $html);
    $this->assertStringContainsString('Powered by', $html);
    // A Block layout placement of Meck Tabbed is never shown inside tabs.
    Block::create([
      'id' => 'tabs_nested',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_tabs',
      'settings' => [
        'id' => 'meck_tabs',
        'label' => 'Nested',
        'provider' => 'meck_tabs',
        'data' => $this->data(['heading' => 'NESTED HEADING']),
      ],
      'status' => FALSE,
    ])->save();
    $options = \Drupal::service('meck_tabs.content')->refs();
    $this->assertArrayNotHasKey('block:tabs_nested', $options);
    $this->assertArrayHasKey('block:tabs_powered', $options);
    $this->assertArrayHasKey('block_content:' . $this->libraryBlock->uuid(), $options);
    $data = $this->data();
    $data['tabs'][1]['items'] = ['block:tabs_nested', 'block:missing', 'views:none:block_1'];
    [$html] = $this->renderTabs($data, ['tab' => 'about-us']);
    $this->assertStringNotContainsString('NESTED HEADING', $html);
    $this->assertStringContainsString('Nothing to show here right now.', $html);
  }

  /**
   * Access: an unpublished library block is not shown.
   */
  public function testAccess(): void {
    $this->libraryBlock->setUnpublished()->save();
    [$html] = $this->renderTabs($this->data());
    $this->assertStringNotContainsString('Library block body (test)', $html);
    $this->assertStringContainsString('Nothing to show here right now.', $html);
  }

  /**
   * Default tab and ?tab= deep link (server side, works without JS).
   */
  public function testDefaultAndDeepLink(): void {
    [$html] = $this->renderTabs($this->data(['default_tab' => 'about-us']));
    $this->assertMatchesRegularExpression('#-tab-about-us"[^>]+aria-selected="true"#', $html);
    $this->assertMatchesRegularExpression('#-panel-services"[^>]+hidden>#', $html);
    [$html] = $this->renderTabs($this->data(['default_tab' => 'about-us']), ['tab' => 'services']);
    $this->assertMatchesRegularExpression('#-tab-services"[^>]+aria-selected="true"#', $html);
    $this->assertMatchesRegularExpression('#-panel-about-us"[^>]+hidden>#', $html);
    // Unknown or array values fall back to the default.
    [$html] = $this->renderTabs($this->data(), ['tab' => ['x' => 'y']]);
    $this->assertMatchesRegularExpression('#-tab-services"[^>]+aria-selected="true"#', $html);
    [$html] = $this->renderTabs($this->data(), ['tab' => '<script>']);
    $this->assertMatchesRegularExpression('#-tab-services"[^>]+aria-selected="true"#', $html);
  }

  /**
   * Heading level, Stack mode, colors, one tab and no tabs.
   */
  public function testSettings(): void {
    [$html] = $this->renderTabs($this->data([
      'heading_level' => '4',
      'phone_mode' => 'stack',
      'selected_color' => 'county_2027/county_dark_blue',
      'accent_color' => 'county_2027/navy',
    ]));
    $this->assertStringContainsString('<h4 class="meck-tabs__heading"', $html);
    $this->assertStringNotContainsString('meckco-heading-', $html);
    $this->assertStringContainsString('meck-tabs--stack', $html);
    $this->assertStringContainsString('data-phone="stack"', $html);
    $this->assertStringContainsString('--mt-head: var(--meck-county-2027-county-dark-blue, #213f7d)', $html);
    $this->assertStringContainsString('--mt-accent: var(--meck-county-2027-navy, #001e62)', $html);
    // A tab with no View all link shows none.
    $data = $this->data();
    $data['tabs'][0]['view_all_link'] = '';
    $data['tabs'][0]['view_all_text'] = '';
    [$html] = $this->renderTabs($data);
    $this->assertStringNotContainsString('data-for="services"', $html);
    // One tab (1.3.4): a plain section, no tab bar, content shown.
    $data = $this->data();
    unset($data['tabs'][1]);
    [$html, $cache] = $this->renderTabs($data);
    $this->assertStringNotContainsString('role="tablist"', $html);
    $this->assertStringNotContainsString('role="tab"', $html);
    $this->assertStringNotContainsString('data-meck-tabs', $html);
    $this->assertStringContainsString('meck-tabs--single', $html);
    $this->assertStringContainsString('Find it (test)', $html);
    $this->assertSame(1, substr_count($html, '<div class="meck-tabs__item">'));
    $this->assertMatchesRegularExpression('#<a class="meck-tabs__more" href="/services" data-for="services">View all<span class="visually-hidden"> Services</span>#', $html);
    $this->assertDoesNotMatchRegularExpression('#meck-tabs__panel"[^>]*hidden#', $html);
    $this->assertContains('url.query_args:tab', $cache->getCacheContexts());
    // No tabs at all: nothing.
    $data['tabs'] = [];
    [$html] = $this->renderTabs($data);
    $this->assertStringNotContainsString('meck-tabs__heading', $html);
    // 1.4.0: a heading style adds its class; hidden is screen reader only.
    [$html] = $this->renderTabs($this->data(['heading_level' => '4', 'heading_display' => '2']));
    $this->assertStringContainsString('<h4 class="meck-tabs__heading meckco-heading-2" id=', $html);
    [$html] = $this->renderTabs($this->data(['heading_display' => 'hidden']));
    $this->assertStringContainsString('<h2 class="meck-tabs__heading visually-hidden" id=', $html);
  }

  /**
   * Update 10102 moves the old orange default and failing accents to Teal.
   *
   * The old value is kept in accent_color_legacy; a passing custom accent
   * and everything else is unchanged.
   */
  public function testUpdate10102(): void {
    \Drupal::moduleHandler()->loadInclude('meck_tabs', 'install');
    $cases = [
      'old_default' => ['park_and_rec/light_orange_darker', 'county_2020/teal', 'park_and_rec/light_orange_darker'],
      'custom_pass' => ['county_2027/navy', 'county_2027/navy', NULL],
      'only_3_to_1' => ['county_2020/poppy_red', 'county_2020/teal', 'county_2020/poppy_red'],
      'already_teal' => ['county_2020/teal', 'county_2020/teal', NULL],
    ];
    foreach ($cases as $id => [$accent]) {
      $data = $this->data(['accent_color' => $accent]);
      unset($data['accent_color_legacy']);
      Block::create([
        'id' => 'upd_' . $id,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'meck_tabs',
        'settings' => ['id' => 'meck_tabs', 'label' => 'U', 'provider' => 'meck_tabs', 'data' => $data],
      ])->save();
    }
    $before = Block::load('upd_old_default')->get('settings')['data'];
    $sandbox = [];
    do {
      $msg = meck_tabs_update_10102($sandbox);
    } while (($sandbox['#finished'] ?? 1) < 1);
    $this->assertStringContainsString('2 saved with mapped values', (string) $msg);
    foreach ($cases as $id => [, $now, $legacy]) {
      $d = Block::load('upd_' . $id)->get('settings')['data'];
      $this->assertSame($now, $d['accent_color'], $id);
      $this->assertSame($legacy ?? '', $d['accent_color_legacy'] ?? '', $id);
    }
    // Nothing else in the saved data changed (tabs, View all, heading color).
    $after = Block::load('upd_old_default')->get('settings')['data'];
    unset($after['accent_color'], $after['accent_color_legacy'], $before['accent_color'], $before['accent_color_legacy']);
    $this->assertSame($before, $after);
    // Rerun: nothing more to change.
    $sandbox = [];
    $msg = meck_tabs_update_10102($sandbox);
    $this->assertStringContainsString('0 saved with mapped values', (string) $msg);
  }

  /**
   * Per-tab color: overrides the accent for that tab only; icons decorative.
   *
   * Tabs saved before 1.2.0 have no color key: they render with the
   * component accent and no inline style (read-time default, no update
   * writes to stored content).
   */
  public function testTabColorAndIcon(): void {
    // 1.1.0-shaped data: no 'color' anywhere.
    $old = $this->data();
    foreach ($old['tabs'] as $t) {
      $this->assertArrayNotHasKey('color', $t);
    }
    [$html] = $this->renderTabs($old);
    $this->assertStringNotContainsString('--mt-accent', $html);
    $this->assertSame(2, substr_count($html, 'role="tab"'));
    // A passing tab color: on the tab and its View all link only (the
    // panel renders exactly as in 1.1.0).
    $data = $this->data();
    $data['tabs'][0]['color'] = 'county_2027/green';
    [$html] = $this->renderTabs($data);
    $style = 'style="--mt-accent: var(--meck-county-2027-green, #357320)"';
    $this->assertMatchesRegularExpression('#role="tab" id="[^"]+-tab-services"[^>]+' . preg_quote($style, '#') . '#', $html);
    $this->assertMatchesRegularExpression('#class="meck-tabs__more" href="/services" data-for="services" ' . preg_quote($style, '#') . '#', $html);
    $this->assertDoesNotMatchRegularExpression('#role="tabpanel"[^>]+style=#', $html);
    $this->assertSame(2, substr_count($html, $style), 'Only the Services tab and its View all link.');
    // A failing (or unknown) tab color is ignored: the tab uses the accent.
    $data['tabs'][0]['color'] = 'county_2020/poppy_red';
    [$html] = $this->renderTabs($data);
    $this->assertStringNotContainsString('--mt-accent', $html);
    $this->assertNull(TabsColors::tabCss('county_2020/poppy_red'));
    $this->assertNull(TabsColors::tabCss('nope/nope'));
    $this->assertNull(TabsColors::tabCss(''));
    // Icon: decorative, before the label, no title, not focusable.
    $this->assertMatchesRegularExpression('#<span class="meck-fa meck-fa--solid meck-tabs__icon" aria-hidden="true" data-icon="list">.*?</span></span><span class="meck-tabs__label" data-label="Services">Services</span>#s', $html);
    $this->assertDoesNotMatchRegularExpression('#<span class="meck-fa[^>]*(title|tabindex)=#', $html);
  }

  /**
   * The edit-item route: update access on the referenced component only.
   */
  public function testEditItemAccess(): void {
    $content = \Drupal::service('meck_tabs.content');
    $controller = EditItemController::create($this->container);
    $anon = User::getAnonymousUser();
    $this->assertFalse($controller->access('block_content', $this->libraryBlock->uuid(), $anon)->isAllowed());
    $this->assertFalse($controller->access('block_content', '00000000-0000-0000-0000-000000000000', $anon)->isAllowed());
    $this->assertNull($content->editTarget('block_content:' . $this->libraryBlock->uuid()), 'No edit link without update access.');
    // A Meck Tabbed block is never offered for editing from a tab.
    Block::create([
      'id' => 'tabs_self',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_tabs',
      'settings' => ['id' => 'meck_tabs', 'label' => 'Self', 'provider' => 'meck_tabs', 'data' => $this->data()],
    ])->save();
    $this->assertNull($content->editEntity('block', 'tabs_self'));
    // An editor who may edit library blocks gets the dialog link.
    $editor = $this->createUserForTabs(['access block library', 'edit any basic block content', 'administer blocks']);
    $this->assertTrue($controller->access('block_content', $this->libraryBlock->uuid(), $editor)->isAllowed());
    $this->assertTrue($controller->access('block', 'tabs_powered', $editor)->isAllowed());
    \Drupal::currentUser()->setAccount($editor);
    $content = \Drupal::service('meck_tabs.content');
    $target = $content->editTarget('block_content:' . $this->libraryBlock->uuid());
    $this->assertTrue($target['dialog']);
    $this->assertStringContainsString('/admin/meck-tabs/edit-item/block_content/' . $this->libraryBlock->uuid(), $target['url']->toString());
    // Views listings: no dialog edit (Views UI not enabled here).
    $this->assertNull($content->editTarget('views:news:block_1'));
  }

  /**
   * A user with the given permissions.
   */
  protected function createUserForTabs(array $permissions): UserInterface {
    $this->installEntitySchema('user');
    $role = Role::create(['id' => 'tabs_editor', 'label' => 'Tabs editor']);
    foreach ($permissions as $p) {
      $role->grantPermission($p);
    }
    $role->save();
    $user = User::create(['name' => 'tabs_editor', 'status' => 1, 'roles' => ['tabs_editor']]);
    $user->save();
    return $user;
  }

  /**
   * Sets this site's role (meck_fontawesome's setting) and www address.
   */
  protected function role(string $role, array $more = []): void {
    $settings = Settings::getAll();
    $settings['meck_fontawesome_role'] = $role;
    $settings['meck_fontawesome_source_url'] = 'https://www.example.test';
    new Settings($more + $settings);
  }

  /**
   * The allowed list with a mocked HTTP client (other sites read www).
   */
  protected function allowedWith(array $responses): AllowedComponents {
    $client = new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
    $allowed = new AllowedComponents(
      \Drupal::service('meck_fontawesome.allowed'),
      \Drupal::service('config.factory'),
      \Drupal::service('state'),
      $client,
      \Drupal::service('datetime.time'),
      \Drupal::service('cache_tags.invalidator'),
      \Drupal::service('logger.factory'),
    );
    $this->container->set('meck_tabs.allowed', $allowed);
    $this->container->set('meck_tabs.content', new TabsContent(
      \Drupal::service('entity_type.manager'),
      \Drupal::service('entity_field.manager'),
      \Drupal::service('plugin.manager.block'),
      \Drupal::service('current_user'),
      \Drupal::service('context.repository'),
      \Drupal::service('context.handler'),
      \Drupal::service('logger.channel.default'),
      \Drupal::service('module_handler'),
      $allowed,
    ));
    return $allowed;
  }

  /**
   * On www (1.3.0): types, nothing saved = all allowed, save, feed, render.
   */
  public function testAllowedListOnWww(): void {
    $this->role('source');
    $allowed = \Drupal::service('meck_tabs.allowed');
    $content = \Drupal::service('meck_tabs.content');
    $lib = 'block_content:' . $this->libraryBlock->uuid();
    $this->assertSame([
      'block_content' => ['block_content:basic' => 'Basic'],
      'block' => ['block:system_powered_by_block' => 'Powered by Drupal'],
    ], $content->types());
    $this->assertSame('block_content:basic', $content->typeOf($lib));
    $this->assertSame('block:system_powered_by_block', $content->typeOf('block:tabs_powered'));
    $this->assertSame('www', $allowed->current()['origin']);
    $this->assertSame($content->refs(TRUE), $content->refs());
    $this->assertTrue($allowed->save(['block_content:basic', 'bad key']));
    $this->assertSame(['block_content:basic'], $allowed->disallowed());
    $this->assertArrayNotHasKey($lib, $content->refs());
    $this->assertArrayHasKey($lib, $content->refs(TRUE));
    $this->assertArrayHasKey('block:tabs_powered', $content->refs());
    $feed = $allowed->feed();
    $this->assertSame('meck_tabs.allowed/1', $feed['format']);
    $this->assertSame(['block_content:basic'], $feed['disallowed']);
    $this->assertGreaterThan(0, $feed['updated']);
    $response = \Drupal::classResolver(AllowedFeedController::class)->feed();
    $this->assertSame(200, $response->getStatusCode());
    $this->assertContains(AllowedComponents::CACHE_TAG, $response->getCacheableMetadata()->getCacheTags());
    // A saved tab that uses the unchecked type still shows it to visitors.
    [$html] = $this->renderTabs($this->data());
    $this->assertStringContainsString('Library block body (test)', $html);
    // Feed, route and permission.
    $route = \Drupal::service('router.route_provider')->getRouteByName('meck_tabs.settings');
    $this->assertSame('/admin/appearance/meck-tabs', $route->getPath());
    $this->assertSame('administer meck tabs components', $route->getRequirement('_permission'));
    $perms = \Drupal::service('user.permissions')->getPermissions();
    $this->assertTrue($perms['administer meck tabs components']['restrict access']);
    $this->assertSame('/meck-tabs/allowed.json', \Drupal::service('router.route_provider')->getRouteByName('meck_tabs.feed')->getPath());
  }

  /**
   * Settings form on www (1.3.0): groups, empty save blocked, message.
   */
  public function testSettingsFormOnWww(): void {
    $this->role('source');
    $form = \Drupal::formBuilder()->getForm(AllowedComponentsForm::class);
    $list = $form['wrap']['list'];
    $this->assertSame('fieldset', $list['#type']);
    $this->assertSame('Components editors can put in a tab', (string) $list['#title']);
    $this->assertSame('Custom block library', (string) $list['block_content']['#title']);
    $this->assertSame('Blocks from Block layout', (string) $list['block']['#title']);
    $this->assertSame(['block_content:basic'], $list['block_content']['#default_value']);
    $this->assertFalse($list['block']['#disabled']);
    $this->assertSame('hidden', $list['tools']['#attributes']['hidden']);
    $this->assertArrayHasKey('submit', $form['actions']);
    // Nothing checked: blocked.
    $state = (new FormState())->setValues(['list' => ['block_content' => [], 'block' => []]]);
    \Drupal::formBuilder()->submitForm(AllowedComponentsForm::class, $state);
    $this->assertSame("Check at least one component, or editors can't fill any tab.", (string) current($state->getErrors()));
    $this->assertSame([], \Drupal::service('meck_tabs.allowed')->disallowed());
    // Saving keeps types this site does not have (another site may).
    \Drupal::service('state')->set(AllowedComponents::STATE_SOURCE, ['disallowed' => ['views:elsewhere'], 'updated' => 1]);
    \Drupal::messenger()->deleteAll();
    $state = (new FormState())->setValues(['list' => ['block_content' => [], 'block' => ['block:system_powered_by_block' => 'block:system_powered_by_block']]]);
    \Drupal::formBuilder()->submitForm(AllowedComponentsForm::class, $state);
    $this->assertSame([], $state->getErrors());
    $this->assertSame(['block_content:basic', 'views:elsewhere'], \Drupal::service('meck_tabs.allowed')->disallowed());
    $this->assertSame('Saved. Editors can put 1 of 2 components in a tab. Other county sites get this list within 10 minutes.', (string) \Drupal::messenger()->messagesByType('status')[0]);
  }

  /**
   * On another site (1.3.0): not read = all allowed; reads; bad reads kept.
   */
  public function testAllowedListOnChildSite(): void {
    $this->role('subscriber');
    $json = fn(array $d) => new Response(200, ['Content-Type' => 'application/json'], json_encode($d));
    $allowed = $this->allowedWith([
      $json(['format' => 'meck_tabs.allowed/1', 'updated' => 9, 'disallowed' => ['block:system_powered_by_block']]),
      $json(['format' => 'other', 'disallowed' => []]),
      new Response(500),
      new Response(200, ['Content-Type' => 'text/html'], '<p>'),
    ]);
    $content = \Drupal::service('meck_tabs.content');
    $this->assertFalse($allowed->isSource());
    $this->assertSame('www.example.test', $allowed->sourceHost());
    $this->assertSame('https://www.example.test/meck-tabs/allowed.json', $allowed->feedUrl());
    $this->assertSame('none', $allowed->current()['origin']);
    $this->assertSame($content->refs(TRUE), $content->refs());
    $this->assertFalse($allowed->save(['block:x']));
    $this->assertNull($allowed->feed());
    $this->assertSame(404, \Drupal::classResolver(AllowedFeedController::class)->feed()->getStatusCode());
    // Settings page: read-only, note, "Not read from www yet", Load list.
    $form = \Drupal::formBuilder()->getForm(AllowedComponentsForm::class);
    $this->assertTrue($form['wrap']['list']['block']['#disabled']);
    $this->assertArrayNotHasKey('tools', $form['wrap']['list']);
    $this->assertSame('Load list', (string) $form['actions']['load']['#value']);
    $this->assertArrayNotHasKey('submit', $form['actions']);
    $this->assertStringContainsString('This list is managed on www.example.test. Changes made there reach this site within 10 minutes.', (string) $form['wrap']['about']['#markup']);
    // Building the page read www (stale copy): 1st response.
    $this->assertSame('feed', $allowed->current()['origin']);
    $this->assertSame(['block:system_powered_by_block'], $allowed->disallowed());
    $this->assertArrayNotHasKey('block:tabs_powered', $content->refs());
    $this->assertArrayHasKey('block_content:' . $this->libraryBlock->uuid(), $content->refs());
    // Within 10 minutes nothing is read again.
    $allowed->refreshIfStale();
    $this->assertTrue($allowed->status()['ok']);
    // Wrong format, HTTP 500, not JSON: each fails, the last good list stays.
    foreach (['the list was not in the expected format', 'www answered HTTP 500', 'www did not answer with JSON'] as $m) {
      $this->assertFalse($allowed->refresh());
      $this->assertSame($m, $allowed->status()['message']);
      $this->assertSame(['block:system_powered_by_block'], $allowed->disallowed());
    }
    // http:// is refused unless the box-only switch is on.
    $this->role('subscriber', ['meck_fontawesome_source_url' => 'http://www.example.test']);
    $this->assertFalse($allowed->refresh());
    $this->assertSame('the www address must start with https://', $allowed->status()['message']);
    // Status report.
    \Drupal::moduleHandler()->loadInclude('meck_tabs', 'install');
    $req = meck_tabs_requirements('runtime')['meck_tabs_allowed'];
    $this->assertSame('Reads www: 1 not allowed', (string) $req['value']);
    $this->assertSame(REQUIREMENT_WARNING, $req['severity']);
  }

  /**
   * A saved item whose type is unchecked stays, with the note (1.3.0).
   *
   * It keeps its picker, gets the note and can be saved; a not-allowed item
   * can't be newly added (Mike's lock Q17/Q18).
   */
  public function testSavedItemNotAllowed(): void {
    $this->role('source');
    \Drupal::service('meck_tabs.allowed')->save(['block_content:basic']);
    $lib = 'block_content:' . $this->libraryBlock->uuid();
    $item = 'Services text (test) (basic)';
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_tabs', ['data' => $this->data()]);
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $select = $form['tabs'][0]['items'][0]['ref'];
    $this->assertSame($lib, $select['#default_value']);
    $this->assertSame($item . ' (saved, not on the allowed list)', (string) $select['#options'][$lib]);
    $this->assertSame($lib, array_key_first($select['#options']));
    $this->assertSame($item . ' is no longer on the allowed list. It still shows on the page. Use Remove to take it out.', (string) $select['#description']);
    $this->assertArrayHasKey('remove', $form['tabs'][0]['items'][0]['ops']);
    // Not offered in an empty row.
    $flat = [];
    foreach ($form['tabs'][0]['items'][1]['ref']['#options'] as $group) {
      $flat += (array) $group;
    }
    $this->assertArrayNotHasKey($lib, $flat);
    $this->assertArrayHasKey('block:tabs_powered', $flat);
    // Save as is: no error.
    $this->assertSame([], $this->validateTabs($block, $form, [[$lib], ['block:tabs_powered']]));
    // Newly add it to a block that does not have it saved: refused.
    $other = $this->data();
    $other['tabs'][0]['items'] = ['block:tabs_powered'];
    $block2 = \Drupal::service('plugin.manager.block')->createInstance('meck_tabs', ['data' => $other]);
    $form2 = $block2->blockForm([], new FormState());
    $errors = $this->validateTabs($block2, $form2, [['block:tabs_powered', $lib], ['block:tabs_powered']]);
    $this->assertSame(['Tab 1: that content is not available. Pick a listing or a reusable block.'], array_map('strval', array_values($errors)));
    // A saved item that no longer exists still blocks saving, as in 1.2.0.
    $gone = $this->data();
    $gone['tabs'][0]['items'] = ['block:tabs_missing'];
    $block3 = \Drupal::service('plugin.manager.block')->createInstance('meck_tabs', ['data' => $gone]);
    $form3 = $block3->blockForm([], new FormState());
    $this->assertCount(1, $this->validateTabs($block3, $form3, [['block:tabs_missing'], ['block:tabs_powered']]));
  }

  /**
   * Link name, icon, color and intro save from the "more" section (1.7.0).
   */
  public function testMoreSection(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_tabs', ['data' => $this->data()]);
    $form = $block->blockForm([], new FormState());
    $this->assertSame(['slug', 'icon', 'icon_legacy', 'color', 'intro'], array_values(array_filter(array_keys($form['tabs'][0]['more']), static fn($k) => !str_starts_with((string) $k, '#'))));
    $tabs = [];
    foreach ($this->data()['tabs'] as $i => $t) {
      $tabs[$i] = [
        'label' => $t['label'],
        'items' => [['ref' => 'block:tabs_powered']],
        'view_all_text' => '',
        'view_all_link' => '',
        'more' => ['slug' => 'link-' . $i, 'icon' => '', 'color' => '', 'intro' => 'Intro ' . $i],
      ];
    }
    $state = (new FormState())->setValues([
      'text' => ['heading' => 'H', 'heading_level' => '2', 'intro' => ''],
      'tabs' => $tabs,
      'display' => ['default_tab' => 0, 'phone_mode' => 'swipe'],
      'colors' => ['accent_color' => 'county_2020/teal', 'selected_color' => 'county_2020/black', 'underline_color' => ''],
    ]);
    $block->blockSubmit($form, $state);
    $saved = $block->getConfiguration()['data']['tabs'];
    $this->assertSame(['link-0', 'Intro 0'], [$saved[0]['slug'], $saved[0]['intro']]);
    // A bad link name is flagged on its field, not lost.
    $tabs[0]['more']['slug'] = 'Not OK';
    $state = (new FormState())->setValues(['tabs' => $tabs] + $state->getValues());
    $form['tabs'][0]['more']['slug']['#parents'] = ['tabs', 0, 'more', 'slug'];
    $block->blockValidate($form, $state);
    $this->assertArrayHasKey('tabs][0][more][slug', $state->getErrors());
  }

  /**
   * Runs blockValidate with the given items per tab; returns the errors.
   */
  protected function validateTabs($block, array $form, array $items): array {
    $parents = static function (array &$el, array $p) use (&$parents): void {
      $el['#parents'] = $p;
      foreach ($el as $k => &$child) {
        if (is_array($child) && !str_starts_with((string) $k, '#')) {
          $parents($child, array_merge($p, [$k]));
        }
      }
    };
    $parents($form, []);
    $tabs = [];
    foreach ($this->data()['tabs'] as $i => $t) {
      $rows = [];
      foreach ($items[$i] as $k => $ref) {
        $rows[$k] = ['ref' => $ref];
      }
      $tabs[$i] = ['label' => $t['label'], 'slug' => $t['slug'] ?? '', 'icon' => '', 'intro' => '', 'view_all_text' => '', 'view_all_link' => '', 'color' => '', 'items' => $rows];
    }
    $state = (new FormState())->setValues([
      'text' => ['heading' => 'H', 'heading_level' => '2', 'intro' => ''],
      'tabs' => $tabs,
      'display' => ['default_tab' => 0, 'phone_mode' => 'swipe'],
      'colors' => ['accent_color' => 'county_2020/teal', 'selected_color' => 'county_2020/black', 'underline_color' => ''],
    ]);
    $block->blockValidate($form, $state);
    return $state->getErrors();
  }

  /**
   * No update hook in 1.3.0: saved tab values are never rewritten.
   */
  public function testNoNewUpdateHook(): void {
    \Drupal::moduleHandler()->loadInclude('meck_tabs', 'install');
    $updates = \Drupal::service('update.update_hook_registry')->getAvailableUpdates('meck_tabs');
    $this->assertSame(10102, max($updates));
    $this->assertFalse(function_exists('meck_tabs_update_10103'));
  }

}
