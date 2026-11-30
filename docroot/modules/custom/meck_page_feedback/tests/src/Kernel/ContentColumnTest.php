<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_page_feedback\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_page_feedback\ContentViewColumn;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\views\Entity\View;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * The "Page feedback" column on the Content page (1.3.0).
 *
 * Uses core's own Content view (node's optional config), the way each site
 * has it, then runs the update, renders the column and uninstalls.
 *
 * @group meck_page_feedback
 */
#[Group('meck_page_feedback')]
#[RunTestsInSeparateProcesses]
class ContentColumnTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'node', 'field', 'text', 'filter', 'views',
    'path_alias', 'meck_colors', 'meck_component_base', 'meck_page_feedback',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('node', ['node_access']);
    $this->installSchema('user', ['users_data']);
    $this->installSchema('meck_page_feedback', ['meck_page_feedback']);
    $this->installConfig(['system', 'node', 'filter', 'meck_colors', 'meck_page_feedback']);
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    // The site's Content view, as core ships it (no column yet).
    if (!View::load('content')) {
      $path = \Drupal::service('extension.list.module')->getPath('node') . '/config/optional/views.view.content.yml';
      View::create(Yaml::decode(file_get_contents($path)))->save();
    }
    $this->assertArrayNotHasKey('meck_page_feedback', View::load('content')->getDisplay('default')['display_options']['fields']);
  }

  /**
   * Adds a response row.
   */
  protected function answer(int $nid, bool $yes): void {
    \Drupal::database()->insert(FeedbackStorage::TABLE)->fields([
      'entity_type' => 'node',
      'entity_id' => $nid,
      'path' => '/node/' . $nid,
      'langcode' => 'en',
      'helpful' => $yes ? 1 : 0,
      'created' => \Drupal::time()->getRequestTime(),
    ])->execute();
  }

  /**
   * The update adds the column once, after Updated, sortable.
   */
  public function testUpdateAddsColumnOnce(): void {
    $this->assertStringContainsString('Added', ContentViewColumn::add());
    $view = View::load('content');
    $display = $view->getDisplay('default')['display_options'];
    $fields = array_keys($display['fields']);
    $this->assertSame(array_search('changed', $fields, TRUE) + 1, array_search('meck_page_feedback', $fields, TRUE));
    $this->assertSame('meck_page_feedback', $display['style']['options']['columns']['meck_page_feedback']);
    $this->assertTrue($display['style']['options']['info']['meck_page_feedback']['sortable']);
    $this->assertContains('meck_page_feedback', $view->getDependencies()['module']);
    $this->assertTrue($view->status());
    $this->assertStringContainsString('already', ContentViewColumn::add());
    $this->assertSame($fields, array_keys(View::load('content')->getDisplay('default')['display_options']['fields']));
  }

  /**
   * Green, red and "No feedback", and the counts in one query.
   */
  public function testRendersBars(): void {
    ContentViewColumn::add();
    $good = Node::create(['type' => 'page', 'title' => 'Good page']);
    $good->save();
    $bad = Node::create(['type' => 'page', 'title' => 'Bad page']);
    $bad->save();
    $none = Node::create(['type' => 'page', 'title' => 'Quiet page']);
    $none->save();
    // Good: 4 of 5 helpful (80%). Bad: 3 of 10 helpful (70% not helpful).
    foreach ([1, 1, 1, 1, 0] as $a) {
      $this->answer((int) $good->id(), (bool) $a);
    }
    foreach ([1, 1, 1, 0, 0, 0, 0, 0, 0, 0] as $a) {
      $this->answer((int) $bad->id(), (bool) $a);
    }
    $nids = [(int) $good->id(), (int) $bad->id(), (int) $none->id()];
    $stats = \Drupal::service('meck_page_feedback.storage')->nodeStats($nids);
    $this->assertSame(['responses' => 5, 'yes' => 4], $stats[(int) $good->id()]);
    $this->assertSame(['responses' => 10, 'yes' => 3], $stats[(int) $bad->id()]);
    $this->assertArrayNotHasKey((int) $none->id(), $stats);

    $this->setUpCurrentUser([], ['access content', 'access content overview', 'view page feedback']);
    $html = $this->renderColumn();
    $this->assertStringContainsString('80% helpful', $html);
    $this->assertStringContainsString('5 responses', $html);
    $this->assertStringContainsString('width: 80%', $html);
    $this->assertStringContainsString('var(--meck-county-2027-green)', $html);
    $this->assertStringContainsString('70% not helpful', $html);
    $this->assertStringContainsString('width: 70%', $html);
    $this->assertStringContainsString('var(--meck-county-2020-poppy-red-adjusted)', $html);
    $this->assertStringContainsString('No feedback', $html);
    $this->assertStringContainsString('/node/' . $good->id() . '/feedback', $html);
  }

  /**
   * Without "View page feedback" the column is not there.
   */
  public function testHiddenWithoutPermission(): void {
    ContentViewColumn::add();
    $node = Node::create(['type' => 'page', 'title' => 'A page']);
    $node->save();
    $this->answer((int) $node->id(), TRUE);
    $this->setUpCurrentUser([], ['access content', 'access content overview']);
    $view = Views::getView('content');
    $view->setDisplay('page_1');
    $view->execute();
    $this->assertArrayNotHasKey('meck_page_feedback', $view->field);
  }

  /**
   * Sorting by the column: least helpful first, pages without answers last.
   */
  public function testClickSort(): void {
    ContentViewColumn::add();
    $ids = [];
    foreach (['Half' => [1, 0], 'All' => [1, 1], 'None' => [], 'Low' => [0, 0, 1]] as $title => $answers) {
      $n = Node::create(['type' => 'page', 'title' => $title]);
      $n->save();
      $ids[$title] = (int) $n->id();
      foreach ($answers as $a) {
        $this->answer((int) $n->id(), (bool) $a);
      }
    }
    $this->setUpCurrentUser([], ['access content', 'access content overview', 'view page feedback']);
    foreach (['asc' => ['Low', 'Half', 'All', 'None'], 'desc' => ['All', 'Half', 'Low', 'None']] as $order => $expected) {
      $view = Views::getView('content');
      $view->setDisplay('page_1');
      // The table style reads its click sort from the request.
      $view->setRequest(Request::create('/admin/content', 'GET', ['order' => 'meck_page_feedback', 'sort' => $order]));
      $view->execute();
      $titles = array_map(fn($row) => $row->_entity->label(), $view->result);
      $this->assertSame($expected, $titles, $order);
    }
  }

  /**
   * Uninstalling takes the column off and keeps the Content view enabled.
   */
  public function testUninstallKeepsView(): void {
    ContentViewColumn::add();
    \Drupal::service('module_installer')->uninstall(['meck_page_feedback']);
    $view = View::load('content');
    $this->assertNotNull($view);
    $this->assertTrue($view->status());
    $display = $view->getDisplay('default')['display_options'];
    $this->assertArrayNotHasKey('meck_page_feedback', $display['fields']);
    $this->assertArrayNotHasKey('meck_page_feedback', $display['style']['options']['columns']);
  }

  /**
   * Renders the column for every row of the Content page.
   */
  protected function renderColumn(): string {
    $view = Views::getView('content');
    $view->setDisplay('page_1');
    $view->execute();
    $this->assertArrayHasKey('meck_page_feedback', $view->field);
    $field = $view->field['meck_page_feedback'];
    $field->preRender($view->result);
    $html = '';
    foreach ($view->result as $row) {
      $build = $field->render($row);
      $html .= (string) \Drupal::service('renderer')->renderInIsolation($build);
    }
    return $html;
  }

}
