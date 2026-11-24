<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_not_found_feedback\Unit;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageDefault;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\UrlGeneratorInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslationManager;
use Drupal\Core\Theme\ActiveTheme;
use Drupal\Core\Theme\ThemeManagerInterface;
use Drupal\meck_not_found_feedback\EventSubscriber\NotFoundFlag;
use Drupal\meck_not_found_feedback\HitRecorder;
use Drupal\meck_not_found_feedback\NotFoundPage;
use Drupal\meck_not_found_feedback\Plugin\Block\NotFoundBlock;
use Drupal\node\NodeInterface;
use Drupal\path_alias\AliasManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Route;

/**
 * Tests the visibility of an only-404 block without booting Drupal.
 */
#[Group('meck_not_found_feedback')]
final class NotFoundBlockPreviewTest extends TestCase {

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    \Drupal::unsetContainer();
    parent::tearDown();
  }

  /**
   * Checks the render array for ordinary, preview and live requests.
   */
  #[DataProvider('visibilityCases')]
  public function testVisibility(string $route_name, ?int $nid, bool $in_preview, bool $flagged_404, ?bool $expected_preview): void {
    $node = NULL;
    if ($nid !== NULL) {
      $node = $this->createMock(NodeInterface::class);
      $node->method('id')->willReturn($nid);
      if (str_starts_with($route_name, 'layout_builder.overrides.node.')) {
        // The theme-region instance does not inspect the saved layout.
        $node->expects($this->never())->method('hasField');
      }
    }
    $route = new Route($nid === NULL ? '/fixture' : '/node/{node}');
    $route_match = new RouteMatch($route_name, $route, ['node' => $node]);

    $request = Request::create('/missing-page');
    if ($flagged_404) {
      $request->attributes->set(NotFoundFlag::ATTRIBUTE, TRUE);
    }
    $requests = new RequestStack();
    $requests->push($request);
    if ($flagged_404) {
      $requests->push(Request::create('/node/126'));
    }
    $aliases = $this->createMock(AliasManagerInterface::class);
    $aliases->method('getPathByAlias')->with('/page-not-found')->willReturn('/node/126');
    $site = $this->createMock(ImmutableConfig::class);
    $site->method('get')->with('page.404')->willReturn('/page-not-found');
    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')->with('system.site')->willReturn($site);
    $page = new NotFoundPage($config_factory, $aliases, $requests, $route_match);

    $settings = $this->createMock(ImmutableConfig::class);
    $settings->method('get')->willReturnMap([
      ['show_path', TRUE],
      ['comments_enabled', TRUE],
      ['contact_url', ''],
    ]);
    $recorder = $this->createMock(HitRecorder::class);
    $recorder->method('settings')->willReturn($settings);
    $recorder->method('normalize')->with('/missing-page', '')->willReturn(['/missing-page', '']);
    $recorder->expects($this->never())->method('recordServerHit');

    $account = $this->createMock(AccountInterface::class);
    $account->method('hasPermission')->with('administer 404 feedback')->willReturn(TRUE);
    $urls = $this->createMock(UrlGeneratorInterface::class);
    $urls->method('generateFromRoute')->willReturn('/fixture');
    $theme = $this->createMock(ThemeManagerInterface::class);
    $theme->method('getActiveTheme')->willReturn(new ActiveTheme(['name' => 'meck']));

    $container = new ContainerBuilder();
    $container->set('request_stack', $requests);
    $container->set('current_route_match', $route_match);
    $container->set('entity_type.manager', $this->createMock(EntityTypeManagerInterface::class));
    $container->set('current_user', $account);
    $container->set('meck_not_found_feedback.recorder', $recorder);
    $container->set('meck_not_found_feedback.page', $page);
    $container->set('string_translation', new TranslationManager(new LanguageDefault(['id' => 'en'])));
    $container->set('url_generator', $urls);
    $container->set('theme.manager', $theme);
    \Drupal::setContainer($container);

    $block = NotFoundBlock::create($container, [
      'data' => ['only_404' => TRUE, 'search_enabled' => FALSE],
    ], 'meck_not_found_feedback', ['provider' => 'meck_not_found_feedback']);
    $block->setInPreview($in_preview);
    $build = $block->build();

    if ($expected_preview === NULL) {
      $this->assertSame(['#cache'], array_keys($build));
      return;
    }
    $this->assertSame('meck_not_found_feedback:not-found', $build['#component']);
    $this->assertSame($expected_preview, $build['#props']['preview']);
    $this->assertSame(!$expected_preview, $build['#props']['live']);
    $this->assertSame($expected_preview ? NotFoundBlock::PREVIEW_PATH : '/missing-page', $build['#props']['tried']);
    $this->assertSame($expected_preview ? 'Preview: visitors see this on broken links.' : '', $build['#props']['preview_note']);
    $this->assertTrue($build['#props']['comments']);
  }

  /**
   * Supplies route and preview combinations. NULL means hidden.
   */
  public static function visibilityCases(): array {
    return [
      'ordinary view' => ['entity.node.canonical', 536, FALSE, FALSE, NULL],
      'ordinary layout tab' => ['layout_builder.overrides.node.view', 536, FALSE, FALSE, NULL],
      'layout defaults' => ['layout_builder.defaults.node.view', NULL, FALSE, FALSE, NULL],
      '404 node view' => ['entity.node.canonical', 126, FALSE, FALSE, TRUE],
      '404 node layout tab' => ['layout_builder.overrides.node.view', 126, FALSE, FALSE, TRUE],
      '404 node layout override revert' => ['layout_builder.overrides.node.revert', 126, FALSE, FALSE, TRUE],
      'component preview' => ['layout_builder.overrides.node.view', 536, TRUE, FALSE, TRUE],
      'block demo' => ['block.admin_demo', NULL, FALSE, FALSE, TRUE],
      'core 404' => ['system.404', NULL, FALSE, FALSE, FALSE],
      'custom 404 subrequest' => ['entity.node.canonical', 126, FALSE, TRUE, FALSE],
    ];
  }

}
