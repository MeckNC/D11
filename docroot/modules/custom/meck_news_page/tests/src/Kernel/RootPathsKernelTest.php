<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_news_page\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_news_page\RootPaths;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\path_alias\Entity\PathAlias;
use PHPUnit\Framework\Attributes\Group;

/**
 * County News stories and Calendar events move to the site root (1.6.0).
 *
 * @group meck_news_page
 */
#[Group('meck_news_page')]
final class RootPathsKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'path', 'path_alias',
    'token', 'pathauto', 'link', 'views', 'redirect',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('redirect');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter', 'pathauto', 'redirect']);
    NodeType::create(['type' => 'meck_news', 'name' => 'Meck News'])->save();
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
  }

  /**
   * A node with an alias.
   */
  protected function node(string $type, string $title, string $alias): Node {
    $node = Node::create(['type' => $type, 'title' => $title]);
    $node->save();
    PathAlias::create(['path' => '/node/' . $node->id(), 'alias' => $alias, 'langcode' => 'en'])->save();
    return $node;
  }

  /**
   * The alias of a node.
   */
  protected function aliasOf(Node $node): string {
    \Drupal::service('path_alias.manager')->cacheClear();
    return \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id(), 'en');
  }

  /**
   * Stories under /news/ move, keep their slug and leave a 301.
   */
  public function testMove(): void {
    $story = $this->node('meck_news', 'Energy help', '/news/energy-help');
    $clash = $this->node('meck_news', 'Holiday closings', '/news/county-announces-holiday-closings');
    $root = $this->node('meck_news', 'Holiday closings', '/county-announces-holiday-closings');
    $done = $this->node('meck_news', 'Already root', '/already-root');
    $page = $this->node('page', 'A page', '/news/a-page');
    $deep = $this->node('meck_news', 'Deep', '/news/archive/deep');

    $rule = RootPaths::rule('countynews');
    $ids = RootPaths::aliasIds($rule);
    // Meck News one level under /news/ only: not the page, the root story
    // or the deeper path.
    $this->assertCount(2, $ids);
    $result = RootPaths::move($rule, $ids);

    $this->assertSame('/energy-help', $this->aliasOf($story));
    $this->assertSame('/county-announces-holiday-closings-0', $this->aliasOf($clash));
    $this->assertSame('/county-announces-holiday-closings', $this->aliasOf($root));
    $this->assertSame('/already-root', $this->aliasOf($done));
    $this->assertSame('/news/a-page', $this->aliasOf($page));
    $this->assertSame('/news/archive/deep', $this->aliasOf($deep));
    $this->assertSame(2, $result['moved']);
    $this->assertSame(['/county-announces-holiday-closings => /county-announces-holiday-closings-0'], $result['renamed']);
    // Redirect's auto_redirect made both; none needed adding.
    $this->assertSame(0, $result['redirects']);

    // A 301 from each old address to the node.
    foreach (['news/energy-help' => $story, 'news/county-announces-holiday-closings' => $clash] as $source => $node) {
      $found = \Drupal::entityTypeManager()->getStorage('redirect')->loadByProperties(['redirect_source__path' => $source]);
      $this->assertCount(1, $found, $source);
      $redirect = reset($found);
      $this->assertSame(301, (int) $redirect->getStatusCode());
      $this->assertSame('internal:/node/' . $node->id(), $redirect->get('redirect_redirect')->uri);
    }

    // Running again changes nothing.
    $this->assertSame([], RootPaths::aliasIds($rule));
  }

  /**
   * Calendar events under /event/ move; news under /news/ does not.
   */
  public function testCalendar(): void {
    NodeType::create(['type' => 'meck_event', 'name' => 'Meck Event'])->save();
    $event = $this->node('meck_event', 'CJAG', '/event/criminal-justice-advisory-group-cjag-13');
    $story = $this->node('meck_news', 'Story', '/news/story');
    $rule = RootPaths::rule('calendar');
    $result = RootPaths::move($rule, RootPaths::aliasIds($rule));
    $this->assertSame(1, $result['moved']);
    $this->assertSame('/criminal-justice-advisory-group-cjag-13', $this->aliasOf($event));
    $this->assertSame('/news/story', $this->aliasOf($story));
    $this->assertCount(1, \Drupal::entityTypeManager()->getStorage('redirect')->loadByProperties(['redirect_source__path' => 'event/criminal-justice-advisory-group-cjag-13']));
    RootPaths::pattern($rule);
    $pattern = \Drupal::entityTypeManager()->getStorage('pathauto_pattern')->load('meck_event_path');
    $this->assertSame('/[node:title]', $pattern->getPattern());
    $this->assertSame(['meck_event' => 'meck_event'], $pattern->getSelectionConditions()->getIterator()->current()->getConfiguration()['bundles']);
  }

  /**
   * The pattern is /[node:title] for Meck News.
   */
  public function testPattern(): void {
    $rule = RootPaths::rule('countynews');
    RootPaths::pattern($rule);
    $pattern = \Drupal::entityTypeManager()->getStorage('pathauto_pattern')->load('news_path');
    $this->assertSame('/[node:title]', $pattern->getPattern());
    $conditions = $pattern->getSelectionConditions();
    $this->assertCount(1, $conditions);
    $config = $conditions->getIterator()->current()->getConfiguration();
    $this->assertSame(['meck_news' => 'meck_news'], $config['bundles']);
    // A second run does not add a second condition.
    RootPaths::pattern($rule);
    $pattern = \Drupal::entityTypeManager()->getStorage('pathauto_pattern')->loadUnchanged('news_path');
    $this->assertCount(1, $pattern->getSelectionConditions());
  }

  /**
   * Only one level under /news/ moves.
   */
  public function testRootAlias(): void {
    $this->assertSame('/story', RootPaths::rootAlias('/news/story', '/news/'));
    $this->assertNull(RootPaths::rootAlias('/news', '/news/'));
    $this->assertNull(RootPaths::rootAlias('/news/', '/news/'));
    $this->assertNull(RootPaths::rootAlias('/news/a/b', '/news/'));
    $this->assertNull(RootPaths::rootAlias('/newsroom/story', '/news/'));
    $this->assertSame('/cjag-13', RootPaths::rootAlias('/event/cjag-13', '/event/'));
    $this->assertNull(RootPaths::rootAlias('/events', '/event/'));
    // Only the two sites have a rule.
    $this->assertNull(RootPaths::rule('county'));
    $this->assertSame('/event/', RootPaths::rule('calendar')['prefix']);
  }

}
