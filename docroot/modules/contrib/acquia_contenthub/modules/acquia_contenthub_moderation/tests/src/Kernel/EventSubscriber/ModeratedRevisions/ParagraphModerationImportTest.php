<?php

namespace Drupal\Tests\acquia_contenthub_moderation\Kernel\EventSubscriber\ModeratedRevisions;

use Acquia\ContentHubClient\CDF\CDFObject;
use Drupal\acquia_contenthub\AcquiaContentHubEvents;
use Drupal\acquia_contenthub\Event\PreEntitySaveEvent;
use Drupal\Core\Entity\EntityInterface;
use Drupal\depcalc\DependencyStack;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\workflows\Entity\Workflow;

/**
 * Integration tests for paragraph revision protection during moderated import.
 *
 * Covers the complete import → approval → re-import lifecycle.
 *
 * @group acquia_contenthub_moderation
 *
 * @coversDefaultClass \Drupal\acquia_contenthub_moderation\EventSubscriber\PreEntitySave\SetParagraphForwardRevision
 *
 * @requires module paragraphs
 * @requires module entity_reference_revisions
 */
class ParagraphModerationImportTest extends KernelTestBase {

  use ContentModerationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_contenthub',
    'acquia_contenthub_moderation',
    'content_moderation',
    'workflows',
    'paragraphs',
    'entity_reference_revisions',
    'node',
    'user',
    'field',
    'system',
    'depcalc',
    'file',
    'text',
  ];

  /**
   * Node entity storage.
   *
   * @var \Drupal\node\NodeStorageInterface
   */
  protected $nodeStorage;

  /**
   * Paragraph entity storage.
   *
   * @var \Drupal\Core\Entity\RevisionableStorageInterface
   */
  protected $paragraphStorage;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('paragraph');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installEntitySchema('user');
    $this->installEntitySchema('content_moderation_state');
    $this->installConfig(['system', 'content_moderation', 'acquia_contenthub_moderation']);

    // Paragraph type with a plain string field to carry test content.
    ParagraphsType::create(['id' => 'text', 'label' => 'Text'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_text',
      'entity_type' => 'paragraph',
      'type' => 'string',
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_text',
      'entity_type' => 'paragraph',
      'bundle' => 'text',
      'label' => 'Text',
    ])->save();

    ParagraphsType::create(['id' => 'container', 'label' => 'Container'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_components',
      'entity_type' => 'paragraph',
      'type' => 'entity_reference_revisions',
      'settings' => ['target_type' => 'paragraph'],
      'cardinality' => -1,
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_components',
      'entity_type' => 'paragraph',
      'bundle' => 'container',
      'label' => 'Components',
    ])->save();

    // Node type with revisions enabled.
    NodeType::create(['type' => 'article', 'new_revision' => TRUE])->save();

    // entity_reference_revisions paragraph field on the node.
    FieldStorageConfig::create([
      'field_name' => 'field_paragraphs',
      'entity_type' => 'node',
      'type' => 'entity_reference_revisions',
      'settings' => ['target_type' => 'paragraph'],
      'cardinality' => -1,
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_paragraphs',
      'entity_type' => 'node',
      'bundle' => 'article',
      'label' => 'Paragraphs',
    ])->save();

    // Editorial workflow applied to article nodes.
    $workflow = $this->createEditorialWorkflow();
    $workflow->getTypePlugin()->addEntityTypeAndBundle('node', 'article');
    $workflow->save();

    $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings')
      ->set("workflows.{$workflow->id()}.moderation_state", 'draft')
      ->save();

    $em = $this->container->get('entity_type.manager');
    $this->nodeStorage = $em->getStorage('node');
    $this->paragraphStorage = $em->getStorage('paragraph');
  }

  /**
   * Paragraph change is NOT visible to anonymous before node approval.
   *
   * When the publisher updates a paragraph and the subscriber imports it,
   * anonymous users must continue to see the old content via the
   * still-published node revision until the node is explicitly approved.
   */
  public function testParagraphNotVisibleBeforeApproval(): void {
    $para = Paragraph::create(['type' => 'text', 'field_text' => 'Text A']);
    $para->save();

    $node = $this->createArticleNode('Article', $para->id(), $para->getRevisionId());
    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text A', 0, 'Initial: anonymous sees Text A.');

    [$new_rev_id] = $this->importParagraphUpdate($para->id(), 'Text B');
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para->id(), 'target_revision_id' => $new_rev_id],
    ]);

    $this->assertAnonymousSees($node->id(), 'Text A', 0,
      'Before approval: anonymous must not see Text B.');

    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text B', 0,
      'After approval: anonymous sees Text B.');
  }

  /**
   * Paragraph changes propagate across repeated publish-approve cycles.
   */
  public function testParagraphChangesPropagateAcrossRepeatedCycles(): void {
    $para = Paragraph::create(['type' => 'text', 'field_text' => 'Text A']);
    $para->save();

    $node = $this->createArticleNode('Article', $para->id(), $para->getRevisionId());
    $this->approveNode($node->id());

    [$rev_b] = $this->importParagraphUpdate($para->id(), 'Text B');
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para->id(), 'target_revision_id' => $rev_b],
    ]);
    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text B', 0,
      'After cycle 1 approval: anonymous sees Text B.');

    [$rev_c] = $this->importParagraphUpdate($para->id(), 'Text C');
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para->id(), 'target_revision_id' => $rev_c],
    ]);

    $this->assertAnonymousSees($node->id(), 'Text B', 0,
      'Before cycle 2 approval: still Text B.');

    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text C', 0,
      'After cycle 2 approval: Text C (regression: was stuck at Text A).');

    [$rev_d] = $this->importParagraphUpdate($para->id(), 'Text D');
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para->id(), 'target_revision_id' => $rev_d],
    ]);
    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text D', 0,
      'After cycle 3 approval: Text D.');
  }

  /**
   * Multiple paragraphs on a node are each protected independently.
   */
  public function testMultipleParagraphsProtectedIndependently(): void {
    $para1 = Paragraph::create(['type' => 'text', 'field_text' => 'A1']);
    $para1->save();
    $para2 = Paragraph::create(['type' => 'text', 'field_text' => 'A2']);
    $para2->save();

    $node = Node::create([
      'type' => 'article',
      'title' => 'Multi-para node',
      'field_paragraphs' => [
        ['target_id' => $para1->id(), 'target_revision_id' => $para1->getRevisionId()],
        ['target_id' => $para2->id(), 'target_revision_id' => $para2->getRevisionId()],
      ],
    ]);
    $node->save();
    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'A1', 0, 'Initial: para1 = A1.');
    $this->assertAnonymousSees($node->id(), 'A2', 1, 'Initial: para2 = A2.');

    [$rev_b1] = $this->importParagraphUpdate($para1->id(), 'B1');

    $current_para2_rev = (int) $this->paragraphStorage->load($para2->id())->getRevisionId();
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para1->id(), 'target_revision_id' => $rev_b1],
      ['target_id' => $para2->id(), 'target_revision_id' => $current_para2_rev],
    ]);

    $this->assertAnonymousSees($node->id(), 'A1', 0, 'Before approval: para1 still A1.');
    $this->assertAnonymousSees($node->id(), 'A2', 1, 'Before approval: para2 still A2.');

    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'B1', 0, 'After approval: para1 = B1.');
    $this->assertAnonymousSees($node->id(), 'A2', 1, 'After approval: para2 still A2.');
  }

  /**
   * Local edits on the pending revision are preserved on approval.
   *
   * When the subscriber editor changes the node title on the pending forward
   * revision before approving, both the publisher's paragraph update ("Text B")
   * and the local title change must be present after approval.
   */
  public function testLocalSubscriberEditsPreservedOnApproval(): void {
    $para = Paragraph::create(['type' => 'text', 'field_text' => 'Text A']);
    $para->save();

    $node = $this->createArticleNode('Original Title', $para->id(), $para->getRevisionId());
    $this->approveNode($node->id());

    [$rev_b] = $this->importParagraphUpdate($para->id(), 'Text B');
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $para->id(), 'target_revision_id' => $rev_b],
    ]);

    $forward_rev_id = $this->nodeStorage->getLatestRevisionId($node->id());
    $forward_node = $this->nodeStorage->loadRevision($forward_rev_id);
    $forward_node->setTitle('Locally Edited Title');
    $forward_node->set('moderation_state', 'draft');
    $forward_node->setNewRevision(FALSE);
    $forward_node->save();

    $this->approveNode($node->id());

    $this->assertAnonymousSees($node->id(), 'Text B', 0,
      'After approval: paragraph shows Text B from publisher.');

    $published = $this->nodeStorage->load($node->id());
    $this->assertEquals('Locally Edited Title', $published->getTitle(),
      'After approval: local title edit is preserved.');
  }

  /**
   * Creates an article node with a single paragraph field value.
   *
   * The node is saved in the initial state (no forward revision machinery).
   * Call approveNode() immediately after to set it as the published default.
   *
   * @param string $title
   *   Node title.
   * @param int $para_id
   *   Paragraph entity ID.
   * @param int $para_rev_id
   *   Paragraph revision ID to reference.
   *
   * @return \Drupal\node\Entity\Node
   *   The saved node.
   */
  protected function createArticleNode(string $title, int $para_id, int $para_rev_id): Node {
    $node = Node::create([
      'type' => 'article',
      'title' => $title,
      'field_paragraphs' => [
        ['target_id' => $para_id, 'target_revision_id' => $para_rev_id],
      ],
    ]);
    $node->save();
    return $node;
  }

  /**
   * Simulates a Content Hub paragraph update import.
   *
   * Fires PRE_ENTITY_SAVE to replicate the real import pipeline. The returned
   * revision ID matches what DependentEntityWrapper::getEntity() resolves via
   * storage::load() when the parent node's paragraph reference is later
   * processed.
   *
   * @param int $para_id
   *   Paragraph entity ID to update.
   * @param string $new_text
   *   New value for field_text.
   *
   * @return int[]
   *   Single-element array: [new_default_revision_id].
   */
  protected function importParagraphUpdate(int $para_id, string $new_text): array {
    $para = $this->paragraphStorage->load($para_id);
    $para->set('field_text', $new_text);

    $this->firePreEntitySave($para);

    $para->save();

    $default = $this->paragraphStorage->load($para_id);
    return [(int) $default->getRevisionId()];
  }

  /**
   * Simulates a Content Hub node update import.
   *
   * Fires PRE_ENTITY_SAVE to replicate the real import pipeline. After this
   * call the published (default) node revision is unchanged and still
   * references the old paragraph revision IDs; the new non-default forward
   * revision references the updated ones.
   *
   * @param int $node_id
   *   Node entity ID.
   * @param array $para_refs
   *   Array of ['target_id' => int, 'target_revision_id' => int].
   */
  protected function importNodeUpdate(int $node_id, array $para_refs): void {
    $node = $this->nodeStorage->load($node_id);
    $node->set('field_paragraphs', $para_refs);

    $this->firePreEntitySave($node);
    $node->save();
  }

  /**
   * Approves the latest forward revision of a node (simulates editor approval).
   *
   * @param int $node_id
   *   Node entity ID.
   */
  protected function approveNode(int $node_id): void {
    $rev_id = $this->nodeStorage->getLatestRevisionId($node_id);
    $node = $this->nodeStorage->loadRevision($rev_id);
    $node->set('moderation_state', 'published');
    $node->setNewRevision();
    $node->save();
  }

  /**
   * Asserts what an anonymous user sees via the published (default) node.
   *
   * @param int $node_id
   *   Node entity ID.
   * @param string $expected_text
   *   Expected field_text value on the paragraph.
   * @param int $delta
   *   Field delta (0-based) for nodes with multiple paragraphs.
   * @param string $message
   *   PHPUnit assertion failure message.
   */
  protected function assertAnonymousSees(int $node_id, string $expected_text, int $delta, string $message): void {
    $node = $this->nodeStorage->load($node_id);
    $rev_id = (int) $node->get('field_paragraphs')->get($delta)->target_revision_id;
    $para = $this->paragraphStorage->loadRevision($rev_id);
    $this->assertEquals($expected_text, $para->get('field_text')->value, $message);
  }

  /**
   * Fires the PRE_ENTITY_SAVE event via the real container event dispatcher.
   *
   * All registered subscribers run (SetParagraphForwardRevision,
   * CreateModeratedForwardRevision, CreateNewRevision, etc.), modifying the
   * entity object in-place exactly as the real import pipeline does.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity to process.
   */
  protected function firePreEntitySave(EntityInterface $entity): void {
    $cdf = $this->prophesize(CDFObject::class);
    $cdf->getMetadata()->willReturn(['languages' => ['en']]);
    $stack = $this->prophesize(DependencyStack::class)->reveal();

    $event = new PreEntitySaveEvent($entity, $stack, $cdf->reveal());
    $this->container->get('event_dispatcher')
      ->dispatch($event, AcquiaContentHubEvents::PRE_ENTITY_SAVE);
  }

  /**
   * Nested paragraph under a non-published workflow is revision-protected.
   *
   * Verifies the full import → approval lifecycle for a two-level-deep
   * paragraph hierarchy: inner (text) → container → article node.
   * resolveWorkflowParent() must walk up to the article node so the editorial
   * (draft) import state is correctly detected for the inner paragraph.
   */
  public function testNestedParagraphRevisionProtectedBeforeApproval(): void {
    $inner = Paragraph::create(['type' => 'text', 'field_text' => 'Inner A']);
    $inner->save();

    $container = Paragraph::create([
      'type' => 'container',
      'field_components' => [
        ['target_id' => $inner->id(), 'target_revision_id' => $inner->getRevisionId()],
      ],
    ]);
    $container->save();

    $node = Node::create([
      'type' => 'article',
      'title' => 'Nested test',
      'field_paragraphs' => [
        ['target_id' => $container->id(), 'target_revision_id' => $container->getRevisionId()],
      ],
    ]);
    $node->save();
    $this->approveNode($node->id());

    $this->assertAnonymousSeesNested($node->id(), 'Inner A',
      'Initial: anonymous sees Inner A.');

    [$new_inner_rev] = $this->importParagraphUpdate($inner->id(), 'Inner B');
    [$new_container_rev] = $this->importContainerUpdate($container->id(), [
      ['target_id' => $inner->id(), 'target_revision_id' => $new_inner_rev],
    ]);
    $this->importNodeUpdate($node->id(), [
      ['target_id' => $container->id(), 'target_revision_id' => $new_container_rev],
    ]);

    $this->assertAnonymousSeesNested($node->id(), 'Inner A',
      'Before approval: anonymous must not see Inner B.');

    $this->approveNode($node->id());

    $this->assertAnonymousSeesNested($node->id(), 'Inner B',
      'After approval: anonymous sees Inner B.');
  }

  /**
   * Nested paragraph under a published-workflow node is NOT forced to new rev.
   *
   * Regression test for the multi-workflow false-positive:
   *
   * Without the resolveWorkflowParent() fix, onPreEntitySave() called
   * getParentEntity() once on the inner paragraph, which returned the
   * intermediate container paragraph. Since paragraphs have no workflow,
   * isParentWorkflowNonPublished() returned FALSE and the code fell through to
   * anyConfiguredWorkflowIsNonPublished(). On sites with two workflows — one
   * non-published (editorial / article) and one published (simple / page) —
   * that fallback returned TRUE simply because the editorial workflow existed,
   * wrongly calling setNewRevision(TRUE) on every nested paragraph regardless
   * of which workflow governed its actual root host node.
   *
   * With the fix, resolveWorkflowParent() walks inner → container → page node,
   * finds the simple workflow (published import state), and returns FALSE,
   * leaving the paragraph revision unchanged.
   */
  public function testNestedParagraphNotForcedUnderPublishedWorkflowNode(): void {
    NodeType::create(['type' => 'page', 'new_revision' => TRUE])->save();

    $simple_workflow = Workflow::create([
      'type' => 'content_moderation',
      'id' => 'simple',
      'label' => 'Simple',
      'type_settings' => [
        'states' => [
          'draft' => [
            'label' => 'Draft',
            'published' => FALSE,
            'default_revision' => FALSE,
            'weight' => -5,
          ],
          'published' => [
            'label' => 'Published',
            'published' => TRUE,
            'default_revision' => TRUE,
            'weight' => 0,
          ],
        ],
        'transitions' => [
          'publish' => [
            'label' => 'Publish',
            'to' => 'published',
            'weight' => 0,
            'from' => ['draft', 'published'],
          ],
          'create_new_draft' => [
            'label' => 'Create New Draft',
            'to' => 'draft',
            'weight' => 0,
            'from' => ['draft', 'published'],
          ],
        ],
      ],
    ]);
    $simple_workflow->getTypePlugin()->addEntityTypeAndBundle('node', 'page');
    $simple_workflow->save();

    $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings')
      ->set("workflows.{$simple_workflow->id()}.moderation_state", 'published')
      ->save();

    FieldConfig::create([
      'field_name' => 'field_paragraphs',
      'entity_type' => 'node',
      'bundle' => 'page',
      'label' => 'Paragraphs',
    ])->save();

    $inner = Paragraph::create(['type' => 'text', 'field_text' => 'Inner A']);
    $inner->save();

    $container = Paragraph::create([
      'type' => 'container',
      'field_components' => [
        ['target_id' => $inner->id(), 'target_revision_id' => $inner->getRevisionId()],
      ],
    ]);
    $container->save();

    Node::create([
      'type' => 'page',
      'title' => 'Page host',
      'field_paragraphs' => [
        ['target_id' => $container->id(), 'target_revision_id' => $container->getRevisionId()],
      ],
    ])->save();

    $inner_loaded = $this->paragraphStorage->load($inner->id());

    $this->firePreEntitySave($inner_loaded);

    $this->assertFalse(
      $inner_loaded->isNewRevision(),
      'A nested paragraph under a published-workflow node must not be forced to a new revision (multi-workflow false-positive regression).'
    );
  }

  /**
   * Simulates a Content Hub container paragraph update import.
   *
   * Fires PRE_ENTITY_SAVE to replicate the real import pipeline and returns
   * the new default revision ID.
   *
   * @param int $container_id
   *   Container paragraph entity ID.
   * @param array $inner_refs
   *   Array of ['target_id' => int, 'target_revision_id' => int].
   *
   * @return int[]
   *   Single-element array: [new_default_revision_id].
   */
  protected function importContainerUpdate(int $container_id, array $inner_refs): array {
    $container = $this->paragraphStorage->load($container_id);
    $container->set('field_components', $inner_refs);

    $this->firePreEntitySave($container);

    $container->save();

    $default = $this->paragraphStorage->load($container_id);
    return [(int) $default->getRevisionId()];
  }

  /**
   * Asserts what an anonymous user sees for a two-level-deep nested paragraph.
   *
   * Navigates: published node → field_paragraphs[0] (container paragraph) →
   * field_components[0] (inner text paragraph) → field_text.
   *
   * @param int $node_id
   *   Node entity ID.
   * @param string $expected_text
   *   Expected field_text value on the inner paragraph.
   * @param string $message
   *   PHPUnit assertion failure message.
   */
  protected function assertAnonymousSeesNested(int $node_id, string $expected_text, string $message): void {
    $node = $this->nodeStorage->load($node_id);
    $container_rev_id = (int) $node->get('field_paragraphs')->get(0)->target_revision_id;
    $container = $this->paragraphStorage->loadRevision($container_rev_id);
    $inner_rev_id = (int) $container->get('field_components')->get(0)->target_revision_id;
    $inner = $this->paragraphStorage->loadRevision($inner_rev_id);
    $this->assertEquals($expected_text, $inner->get('field_text')->value, $message);
  }

}
