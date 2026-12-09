<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_shared_roles\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\user\Entity\Role;
use Drupal\workflows\Entity\Workflow;

/**
 * Copying County's roles and Editorial workflow (1.0.0).
 *
 * @group meck_shared_roles
 */
final class SharedRolesKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'taxonomy', 'workflows', 'content_moderation', 'meck_fontawesome', 'meck_keys', 'meck_shared_terms', 'meck_shared_roles'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('content_moderation_state');
    $this->installConfig(['content_moderation']);
    $this->container->get('entity_type.manager')->getStorage('node_type')->create(['type' => 'page', 'name' => 'Page'])->save();
    Workflow::create([
      'id' => 'editorial',
      'label' => 'Editorial',
      'type' => 'content_moderation',
      'type_settings' => [
        'states' => [
          'draft' => ['label' => 'Draft', 'weight' => 0, 'published' => FALSE, 'default_revision' => FALSE],
          'published' => ['label' => 'Published', 'weight' => 1, 'published' => TRUE, 'default_revision' => TRUE],
          'review' => ['label' => 'Review', 'weight' => 2, 'published' => FALSE, 'default_revision' => FALSE],
        ],
        'transitions' => [
          'publish' => ['label' => 'Publish', 'from' => ['draft', 'review'], 'to' => 'published', 'weight' => 0],
          'to_review' => ['label' => 'Send to Review', 'from' => ['draft'], 'to' => 'review', 'weight' => 1],
        ],
        'entity_types' => ['node' => ['page']],
        'default_moderation_state' => 'draft',
      ],
    ])->save();
    Role::create(['id' => 'webmaster', 'label' => 'Webmaster'])
      ->grantPermission('access content')
      ->grantPermission('administer site configuration')
      ->grantPermission('use editorial transition to_review')
      ->save();
  }

  /**
   * Roles follow County for County's permissions; the workflow follows too.
   */
  public function testApply(): void {
    $feed = [
      'roles' => [
        'webmaster' => ['label' => 'Department Webmaster', 'weight' => 3, 'is_admin' => FALSE, 'permissions' => ['access content', 'use editorial transition submit', 'not a permission here']],
        'content_contributor' => ['label' => 'Content Contributor', 'weight' => 4, 'is_admin' => FALSE, 'permissions' => ['access content']],
      ],
      // County does not define "administer site configuration" here, so the
      // site's own grant of it stays.
      'defined' => ['access content', 'use editorial transition publish', 'use editorial transition submit', 'use editorial transition to_review'],
      'workflow' => [
        'label' => 'Editorial',
        'states' => [
          'draft' => ['label' => 'Draft', 'weight' => 0, 'published' => FALSE, 'default_revision' => FALSE],
          'published' => ['label' => 'Published', 'weight' => 1, 'published' => TRUE, 'default_revision' => TRUE],
          'ready_to_publish' => ['label' => 'Ready to publish', 'weight' => 2, 'published' => FALSE, 'default_revision' => FALSE],
        ],
        'transitions' => [
          'publish' => ['label' => 'Publish', 'from' => ['draft', 'ready_to_publish'], 'to' => 'published', 'weight' => 0],
          'submit' => ['label' => 'Submit for publishing', 'from' => ['draft'], 'to' => 'ready_to_publish', 'weight' => 1],
        ],
        'entity_types' => ['node' => ['page', 'not_here']],
        'default_moderation_state' => 'draft',
      ],
      'templates' => [],
    ];
    $sync = $this->container->get('meck_shared_roles.sync');
    $dry = $sync->apply($feed, TRUE);
    $this->assertNotEmpty($dry['changes']);
    $this->assertSame('Webmaster', Role::load('webmaster')->label(), 'A dry run changes nothing.');

    $result = $sync->apply($feed, FALSE);
    $this->assertNotEmpty($result['changes']);
    $workflow = Workflow::load('editorial');
    $config = $workflow->getTypePlugin()->getConfiguration();
    $this->assertSame(['draft', 'published', 'ready_to_publish'], array_keys($config['states']), 'Review is unused, so it goes.');
    $this->assertSame(['publish', 'submit'], array_keys($config['transitions']));
    $this->assertSame(['page'], $config['entity_types']['node'], 'Only bundles that exist here are added.');

    $webmaster = Role::load('webmaster');
    $this->assertSame('Department Webmaster', $webmaster->label());
    $this->assertTrue($webmaster->hasPermission('use editorial transition submit'));
    $this->assertTrue($webmaster->hasPermission('administer site configuration'), 'A permission County does not manage stays.');
    $this->assertFalse($webmaster->hasPermission('use editorial transition to_review'), 'County\'s permissions follow County.');
    $this->assertNotNull(Role::load('content_contributor'));
    $this->assertStringContainsString('not a permission here', implode(' ', $result['notes']));

    $again = $sync->apply($feed, FALSE);
    $this->assertSame([], $again['changes'], 'A second copy changes nothing.');
  }

}
