<?php

namespace Drupal\Tests\acquia_contenthub_moderation\Kernel\EventSubscriber\ModeratedRevisions;

use Acquia\ContentHubClient\CDF\CDFObject;
use Drupal\acquia_contenthub\Event\PreEntitySaveEvent;
use Drupal\acquia_contenthub_moderation\EventSubscriber\PreEntitySave\SetParagraphForwardRevision;
use Drupal\depcalc\DependencyStack;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\workflows\Entity\Workflow;

/**
 * Tests paragraph revisions are set as forward revisions on moderated import.
 *
 * @group acquia_contenthub_moderation
 * @coversDefaultClass \Drupal\acquia_contenthub_moderation\EventSubscriber\PreEntitySave\SetParagraphForwardRevision
 *
 * @requires module paragraphs
 * @requires module entity_reference_revisions
 */
class SetParagraphForwardRevisionTest extends KernelTestBase {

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
   * A reusable paragraph entity (already saved — simulates an existing entity).
   *
   * @var \Drupal\paragraphs\ParagraphInterface
   */
  protected $paragraph;

  /**
   * The editorial workflow entity.
   *
   * @var \Drupal\workflows\Entity\Workflow
   */
  protected $workflow;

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

    ParagraphsType::create(['id' => 'text', 'label' => 'Text'])->save();

    // Save the paragraph so isNew() returns FALSE on re-import.
    $this->paragraph = Paragraph::create(['type' => 'text']);
    $this->paragraph->save();

    $this->workflow = $this->createEditorialWorkflow();
  }

  /**
   * Non-published import state forces a new revision on existing paragraph.
   *
   * A new revision preserves the published parent's existing revision
   * reference; remaining the default revision ensures correct paragraph
   * resolution during import.
   *
   * @covers ::onPreEntitySave
   */
  public function testParagraphNewRevisionOnUpdate(): void {
    $config = $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings');
    $config->set("workflows.{$this->workflow->id()}.moderation_state", 'archived');
    $config->save();

    $this->assertFalse($this->paragraph->isNewRevision(),
      'Paragraph should start without a new revision scheduled.');
    $this->assertTrue($this->paragraph->isDefaultRevision(),
      'Paragraph should start as the default revision.');

    $this->triggerEvent($this->paragraph);

    $this->assertTrue($this->paragraph->isNewRevision(),
      'Subscriber should force a new revision to preserve the existing revision ID.');
    $this->assertTrue(
      $this->paragraph->isDefaultRevision(),
      'New revision must remain the default so the dependency stack returns it for the node field.'
    );
  }

  /**
   * A brand-new paragraph (first import) is left untouched.
   *
   * @covers ::onPreEntitySave
   */
  public function testParagraphNotAffectedOnFirstImport(): void {
    $config = $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings');
    $config->set("workflows.{$this->workflow->id()}.moderation_state", 'archived');
    $config->save();

    $newParagraph = Paragraph::create(['type' => 'text']);
    $this->assertTrue($newParagraph->isNew());

    $this->triggerEvent($newParagraph);

    $this->assertTrue(
      $newParagraph->isDefaultRevision(),
      'New paragraph on first import should remain the default revision.'
    );
  }

  /**
   * A paragraph is left untouched when the import state is published.
   *
   * @covers ::onPreEntitySave
   */
  public function testParagraphNotAffectedWhenPublishedImportState(): void {
    $config = $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings');
    $config->set("workflows.{$this->workflow->id()}.moderation_state", 'published');
    $config->save();

    $this->triggerEvent($this->paragraph);

    $this->assertFalse($this->paragraph->isNewRevision(),
      'No new revision should be forced when import state is published.');
    $this->assertTrue(
      $this->paragraph->isDefaultRevision(),
      'Paragraph should remain default revision when import state is published.'
    );
  }

  /**
   * A paragraph is left untouched when no moderation config exists.
   *
   * @covers ::onPreEntitySave
   */
  public function testParagraphNotAffectedWhenNoConfig(): void {
    // Leave acquia_contenthub_moderation.settings with no workflow keys.
    $this->triggerEvent($this->paragraph);

    $this->assertFalse($this->paragraph->isNewRevision(),
      'No new revision should be forced when no moderation config exists.');
    $this->assertTrue(
      $this->paragraph->isDefaultRevision(),
      'Paragraph should remain default revision when no moderation config exists.'
    );
  }

  /**
   * Published-workflow parent paragraph must not have setNewRevision forced.
   *
   * On a multi-workflow site, a paragraph whose parent uses a published
   * import-state workflow must NOT have setNewRevision forced, even when
   * another workflow on the same site is configured with a non-published
   * import state.
   *
   * @covers ::onPreEntitySave
   * @covers ::hasNonPublishedImportState
   */
  public function testParagraphNotAffectedWhenParentUsesPublishedWorkflow(): void {
    NodeType::create(['type' => 'article', 'label' => 'Article', 'new_revision' => TRUE])->save();
    $this->workflow->getTypePlugin()->addEntityTypeAndBundle('node', 'article');
    $this->workflow->save();

    $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings')
      ->set("workflows.{$this->workflow->id()}.moderation_state", 'published')
      ->save();

    NodeType::create(['type' => 'page', 'label' => 'Page', 'new_revision' => TRUE])->save();
    $workflow2 = Workflow::create([
      'type' => 'content_moderation',
      'id' => 'editorial_page',
      'label' => 'Editorial Page',
      'type_settings' => [
        'states' => [
          'archived' => ['label' => 'Archived', 'published' => FALSE, 'default_revision' => TRUE, 'weight' => 5],
          'draft' => ['label' => 'Draft', 'published' => FALSE, 'default_revision' => FALSE, 'weight' => -5],
          'published' => ['label' => 'Published', 'published' => TRUE, 'default_revision' => TRUE, 'weight' => 0],
        ],
        'transitions' => [
          'archive' => ['label' => 'Archive', 'from' => ['published'], 'to' => 'archived', 'weight' => 2],
          'archived_draft' => ['label' => 'Restore to Draft', 'from' => ['archived'], 'to' => 'draft', 'weight' => 3],
          'archived_published' => ['label' => 'Restore', 'from' => ['archived'], 'to' => 'published', 'weight' => 4],
          'create_new_draft' => ['label' => 'Create New Draft', 'from' => ['draft', 'published'], 'to' => 'draft', 'weight' => 0],
          'publish' => ['label' => 'Publish', 'from' => ['draft', 'published', 'archived'], 'to' => 'published', 'weight' => 1],
        ],
      ],
    ]);
    $workflow2->getTypePlugin()->addEntityTypeAndBundle('node', 'page');
    $workflow2->save();

    $this->container->get('config.factory')
      ->getEditable('acquia_contenthub_moderation.settings')
      ->set("workflows.{$workflow2->id()}.moderation_state", 'archived')
      ->save();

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

    $para = Paragraph::create(['type' => 'text']);
    $para->save();

    $node = Node::create([
      'type' => 'article',
      'title' => 'Test article',
      'field_paragraphs' => [
        ['target_id' => $para->id(), 'target_revision_id' => $para->getRevisionId()],
      ],
    ]);
    $node->save();

    $para = $this->container->get('entity_type.manager')
      ->getStorage('paragraph')
      ->load($para->id());

    $this->assertNotNull($para->getParentEntity(),
      'Paragraph should have a resolvable parent entity after the node is saved.');

    $this->triggerEvent($para);

    $this->assertFalse($para->isNewRevision(),
      'No new revision should be forced: paragraph parent uses published-state workflow.');
    $this->assertTrue($para->isDefaultRevision(),
      'Paragraph should remain the default revision.');
  }

  /**
   * Fires the PRE_ENTITY_SAVE event directly against the subscriber under test.
   *
   * @param \Drupal\paragraphs\ParagraphInterface $paragraph
   *   The paragraph entity to pass into the event.
   *
   * @return void
   *   No return value.
   */
  protected function triggerEvent(ParagraphInterface $paragraph): void {
    $stack = $this->prophesize(DependencyStack::class);
    $cdf = $this->prophesize(CDFObject::class);
    $cdf->getMetadata()->willReturn(['languages' => ['en']]);

    $event = new PreEntitySaveEvent($paragraph, $stack->reveal(), $cdf->reveal());

    $subscriber = new SetParagraphForwardRevision(
      $this->container->get('entity_type.manager'),
      $this->container->get('config.factory'),
      $this->container->get('content_moderation.moderation_information')
    );
    $subscriber->onPreEntitySave($event);
  }

}
