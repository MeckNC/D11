<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_datalayer\Kernel;

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_datalayer\DataLayerBuilder;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;

/**
 * Install, values per bundle, routes without output, PII, cacheability.
 *
 * @group meck_datalayer
 */
#[Group('meck_datalayer')]
class DataLayerKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'taxonomy'];

  /**
   * The editor who owns the nodes (name/email must never be pushed).
   */
  protected User $editor;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter', 'node']);
    \Drupal::service('module_installer')->install(['meck_datalayer']);
    $this->container = \Drupal::getContainer();
    foreach (['service' => 'Service', 'article' => 'Article'] as $type => $name) {
      NodeType::create(['type' => $type, 'name' => $name])->save();
    }
    foreach (['department', 'service_tag', 'tags'] as $vid) {
      Vocabulary::create(['vid' => $vid, 'name' => $vid])->save();
    }
    $fields = [
      ['field_department', 'service', 'department'],
      ['field_service_tag', 'service', 'service_tag'],
      ['field_tags', 'article', 'tags'],
    ];
    foreach ($fields as [$f, $b, $v]) {
      FieldStorageConfig::create([
        'field_name' => $f,
        'entity_type' => 'node',
        'type' => 'entity_reference',
        'cardinality' => -1,
        'settings' => ['target_type' => 'taxonomy_term'],
      ])->save();
      FieldConfig::create([
        'field_name' => $f,
        'entity_type' => 'node',
        'bundle' => $b,
        'settings' => [
          'handler' => 'default:taxonomy_term',
          'handler_settings' => ['target_bundles' => [$v => $v]],
        ],
      ])->save();
    }
    User::create(['name' => 'anon-placeholder', 'uid' => 0])->save();
    $this->editor = User::create([
      'name' => 'pii.editor.kernel',
      'mail' => 'pii.editor.kernel@example.invalid',
      'status' => 1,
    ]);
    $this->editor->save();
  }

  /**
   * A term id.
   */
  protected function term(string $vid, string $name, int $status = 1): int {
    $t = Term::create(['vid' => $vid, 'name' => $name, 'status' => $status]);
    $t->save();
    return (int) $t->id();
  }

  /**
   * Runs hook_page_attachments for a route and returns the attachments.
   */
  protected function attachmentsFor(string $routeName, string $path, array $params = [], array $options = [], string $host = 'health.mecknc.gov'): array {
    $request = Request::create("https://$host$path");
    $request->attributes->set(RouteObjectInterface::ROUTE_NAME, $routeName);
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, new Route($path, [], [], $options));
    foreach ($params as $k => $v) {
      $request->attributes->set($k, $v);
    }
    $request->attributes->set('_raw_variables', new InputBag(array_map(fn($v) => is_object($v) && method_exists($v, 'id') ? $v->id() : $v, $params)));
    $stack = $this->container->get('request_stack');
    $base = $stack->getMainRequest();
    if ($base && $base->hasSession()) {
      $request->setSession($base->getSession());
    }
    if ($stack->getCurrentRequest() !== $base) {
      $stack->pop();
    }
    $stack->push($request);
    $this->container->get('current_route_match')->resetRouteMatch();
    $attachments = [];
    \Drupal::moduleHandler()->invoke('meck_datalayer', 'page_attachments', [&$attachments]);
    return $attachments;
  }

  /**
   * The pushed data, or NULL when there is no script.
   */
  protected function pushed(array $attachments): ?array {
    foreach ($attachments['#attached']['html_head'] ?? [] as [$el, $key]) {
      if ($key === 'meck_datalayer') {
        $js = (string) $el['#value'];
        $json = substr($js, strlen('window.dataLayer=window.dataLayer||[];window.dataLayer.push('), -2);
        return json_decode($json, TRUE);
      }
    }
    return NULL;
  }

  /**
   * Install: service present, no config written, no settings route.
   */
  public function testInstall(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_datalayer'));
    $this->assertInstanceOf(DataLayerBuilder::class, \Drupal::service('meck_datalayer.builder'));
    $this->assertSame([], \Drupal::configFactory()->listAll('meck_datalayer'));
  }

  /**
   * Values per bundle: content type, node ID, host, terms per vocabulary.
   */
  public function testValuesPerBundle(): void {
    $ph = $this->term('department', 'Public Health');
    $vr = $this->term('service_tag', 'Vital Records');
    $bc = $this->term('service_tag', 'Birth Certificates');
    $hidden = $this->term('service_tag', 'Unpublished tag', 0);
    $service = Node::create([
      'type' => 'service',
      'title' => 'Office of Vital Records',
      'uid' => $this->editor->id(),
      'field_department' => [$ph],
      'field_service_tag' => [$vr, $hidden, $bc, $vr],
    ]);
    $service->save();
    $a = $this->attachmentsFor('entity.node.canonical', '/node/{node}', ['node' => $service]);
    $this->assertSame([
      'contentType' => 'service',
      'nodeId' => (string) $service->id(),
      'siteHost' => 'health.mecknc.gov',
      'tags_department' => ['Public Health'],
      'tags_service_tag' => ['Vital Records', 'Birth Certificates'],
    ], $this->pushed($a));
    $el = $a['#attached']['html_head'][0][0];
    $this->assertSame(-999, $el['#weight']);

    // Cacheability: per route and host; node + pushed terms as tags.
    $meta = BubbleableMetadata::createFromRenderArray($a);
    $this->assertContains('route', $meta->getCacheContexts());
    $this->assertContains('url.site', $meta->getCacheContexts());
    $this->assertNotContains('user', $meta->getCacheContexts());
    foreach (["node:{$service->id()}", "taxonomy_term:$ph", "taxonomy_term:$vr", "taxonomy_term:$bc"] as $tag) {
      $this->assertContains($tag, $meta->getCacheTags());
    }

    // Another host, another bundle, many terms (capped), hostile term names.
    $tags = [$this->term('tags', '</script><script>alert(1)</script> & "q"')];
    for ($i = 1; $i <= 14; $i++) {
      $tags[] = $this->term('tags', "Tag $i");
    }
    $article = Node::create([
      'type' => 'article',
      'title' => 'News',
      'uid' => $this->editor->id(),
      'field_tags' => $tags,
    ]);
    $article->save();
    $a = $this->attachmentsFor('entity.node.canonical', '/node/{node}', ['node' => $article], [], 'hhs.mecknc.gov');
    $d = $this->pushed($a);
    $this->assertSame('article', $d['contentType']);
    $this->assertSame('hhs.mecknc.gov', $d['siteHost']);
    $this->assertCount(DataLayerBuilder::MAX_TERMS, $d['tags_tags']);
    $this->assertSame('</script><script>alert(1)</script> & "q"', $d['tags_tags'][0]);
    $raw = (string) $a['#attached']['html_head'][0][0]['#value'];
    $this->assertStringNotContainsString('</script', $raw);
    $this->assertStringNotContainsString('<', $raw);

    // A node without terms: only the three page keys.
    $plain = Node::create(['type' => 'service', 'title' => 'Plain', 'uid' => $this->editor->id()]);
    $plain->save();
    $d = $this->pushed($this->attachmentsFor('entity.node.canonical', '/node/{node}', ['node' => $plain]));
    $this->assertSame(['contentType', 'nodeId', 'siteHost'], array_keys($d));
  }

  /**
   * No output on admin, edit, layout, revisions, user and other pages.
   */
  public function testNoOutputElsewhere(): void {
    $node = Node::create(['type' => 'service', 'title' => 'Svc', 'uid' => $this->editor->id()]);
    $node->save();
    $cases = [
      ['entity.node.edit_form', '/node/{node}/edit', ['node' => $node], ['_admin_route' => TRUE]],
      ['entity.node.edit_form', '/node/{node}/edit', ['node' => $node], []],
      ['layout_builder.overrides.node.view', '/node/{node}/layout', ['node' => $node], []],
      ['entity.node.version_history', '/node/{node}/revisions', ['node' => $node], []],
      ['entity.node.revision', '/node/{node}/revisions/{node_revision}/view', ['node' => $node], []],
      ['entity.node.delete_form', '/node/{node}/delete', ['node' => $node], []],
      ['entity.node.preview', '/node/preview/{node_preview}/{view_mode_id}', ['node_preview' => $node], []],
      ['node.add', '/node/add/{node_type}', [], []],
      ['system.admin_content', '/admin/content', [], ['_admin_route' => TRUE]],
      ['entity.node.canonical', '/node/{node}', ['node' => $node], ['_admin_route' => TRUE]],
      ['entity.user.canonical', '/user/{user}', ['user' => $this->editor], []],
      ['entity.user.edit_form', '/user/{user}/edit', ['user' => $this->editor], []],
      ['user.login', '/user/login', [], []],
      ['user.register', '/user/register', [], []],
      ['user.page', '/user', [], []],
      ['system.404', '/system/404', [], []],
      ['view.frontpage.page_1', '/node', [], []],
    ];
    foreach ($cases as [$route, $path, $params, $options]) {
      $a = $this->attachmentsFor($route, $path, $params, $options);
      $this->assertNull($this->pushed($a), "No dataLayer on $route");
      $this->assertContains('route', BubbleableMetadata::createFromRenderArray($a)->getCacheContexts());
    }
  }

  /**
   * Nothing personal: only the allowed keys; no name, email, uid or role.
   */
  public function testNoPersonalData(): void {
    $this->container->get('current_user')->setAccount($this->editor);
    $node = Node::create([
      'type' => 'service',
      'title' => 'Owner test',
      'uid' => $this->editor->id(),
      'field_department' => [$this->term('department', 'Finance')],
    ]);
    $node->save();
    $a = $this->attachmentsFor('entity.node.canonical', '/node/{node}', ['node' => $node]);
    $d = $this->pushed($a);
    foreach (array_keys($d) as $key) {
      $this->assertMatchesRegularExpression('/^(contentType|nodeId|siteHost|tags_[a-z0-9_]+)$/', $key);
    }
    $raw = strtolower((string) $a['#attached']['html_head'][0][0]['#value']);
    foreach (['pii.editor.kernel', 'example.invalid', '"uid"', 'role', 'mail', 'user', 'name'] as $bad) {
      $this->assertStringNotContainsString($bad, $raw);
    }
    $this->assertNotContains('user', BubbleableMetadata::createFromRenderArray($a)->getCacheContexts());
  }

}
