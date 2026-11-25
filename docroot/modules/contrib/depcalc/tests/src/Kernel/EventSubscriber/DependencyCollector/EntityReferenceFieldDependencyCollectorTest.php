<?php

namespace Drupal\Tests\depcalc\Kernel\EventSubscriber\DependencyCollector;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\depcalc\DependencyStack;
use Drupal\depcalc\DependentEntityWrapper;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\NodeInterface;
use Drupal\Tests\depcalc\Kernel\Traits\FieldTrait;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;
use Drupal\Tests\taxonomy\Traits\TaxonomyTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Tests for entity reference field DependencyCollector.
 *
 * @group depcalc
 *
 * @package src\Kernel\EventSubscriber\DependencyCollector
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
class EntityReferenceFieldDependencyCollectorTest extends KernelTestBase {

  use FieldTrait;
  use NodeCreationTrait;
  use ContentTypeCreationTrait;
  use UserCreationTrait;
  use TaxonomyTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'depcalc',
    'field',
    'filter',
    'node',
    'system',
    'taxonomy',
    'text',
    'user',
    'path_alias',
  ];

  /**
   * DependencyCalculator.
   *
   * @var \Drupal\depcalc\DependencyCalculator
   */
  private $calculator;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig('node');
    $this->installConfig('field');
    $this->installConfig('filter');

    $this->installSchema('node', 'node_access');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');

    $this->calculator = $this->container->get('entity.dependency.calculator');
  }

  /**
   * Tests dependencies calculation for an entity reference field.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Exception
   */
  public function testDependenciesCollection() {
    $bundle = 'depcalc_dummy_content_type';
    $tagsFieldName = 'field_dummy_tags';
    $contentType = $this->createContentType(
          [
            'type' => $bundle,
            'name' => 'Depcalc. Dummy content type',
          ]
      );
    $contentType->save();
    $this->createEntityReferenceField('node', $bundle, $tagsFieldName, 'Tags', 'taxonomy_term');

    $user1 = $this->createUser();
    $user2 = $this->createUser();
    $node = $this->createNode(['type' => $bundle]);
    $node->setOwner($user1);
    $node->save();

    $dependencies = $this->calculateDependencies($node);
    $this->assertArrayHasKey($user1->uuid(), $dependencies);
    $this->assertArrayNotHasKey($user2->uuid(), $dependencies);

    $node->setOwner($user2);
    $node->save();

    $dependencies = $this->calculateDependencies($node);
    $this->assertArrayNotHasKey($user1->uuid(), $dependencies);
    $this->assertArrayHasKey($user2->uuid(), $dependencies);

    $vocab = $this->createVocabulary();
    $term1 = $this->createTerm($vocab);
    $term2 = $this->createTerm($vocab, ['parent' => ['target_id' => $term1->id()]]);
    $node->set($tagsFieldName, ['target_id' => $term1->id()]);
    $node->save();
    $dependencies = $this->calculateDependencies($node);
    $this->assertArrayHasKey($vocab->uuid(), $dependencies);
    $this->assertArrayHasKey($term1->uuid(), $dependencies);

    $node->set($tagsFieldName, ['target_id' => $term2->id()]);
    $node->save();

    $dependencies = $this->calculateDependencies($node);
    $this->assertArrayHasKey($vocab->uuid(), $dependencies);
    $this->assertArrayHasKey($term1->uuid(), $dependencies);
    $this->assertArrayHasKey($term2->uuid(), $dependencies);
  }

  /**
   * Tests that references to entity types without a UUID key are skipped.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Exception
   */
  public function testReferenceToEntityTypeWithoutUuid(): void {
    $this->enableModules(['entity_test']);
    $this->installEntitySchema('entity_test_no_uuid');

    $bundle = 'depcalc_dummy_content_type';
    $fieldName = 'field_no_uuid';
    $this->createContentType(['type' => $bundle])->save();
    $this->createEntityReferenceField('node', $bundle, $fieldName, 'No UUID', 'entity_test_no_uuid');

    $target = $this->container->get('entity_type.manager')
      ->getStorage('entity_test_no_uuid')
      ->create(['name' => 'No UUID']);
    $target->save();
    $this->assertNull($target->uuid());

    $user = $this->createUser();
    $node = $this->createNode([
      'type' => $bundle,
      'uid' => $user->id(),
      $fieldName => ['target_id' => $target->id()],
    ]);

    $dependencies = $this->calculateDependencies($node);
    $this->assertArrayHasKey($user->uuid(), $dependencies);
    unset($dependencies['module']);
    foreach ($dependencies as $dependency) {
      $this->assertNotSame('entity_test_no_uuid', $dependency->getEntityTypeId());
    }
  }

  /**
   * Calculates dependencies for the given node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   Node.
   *
   * @return array
   *   Dependencies array.
   *
   * @throws \Exception
   */
  private function calculateDependencies(NodeInterface $node): array {
    $wrapper = new DependentEntityWrapper($node);
    return $this->calculator->calculateDependencies($wrapper, new DependencyStack());
  }

}
