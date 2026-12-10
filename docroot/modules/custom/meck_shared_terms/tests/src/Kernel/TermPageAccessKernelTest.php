<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_shared_terms\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\Entity\Role;
use Symfony\Component\HttpFoundation\Request;

/**
 * Raw term pages are "Page not found" for anonymous visitors (1.3.0).
 *
 * @group meck_shared_terms
 */
class TermPageAccessKernelTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'taxonomy',
    'meck_fontawesome',
    'meck_keys',
    'meck_shared_terms',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['filter', 'system']);
    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
    Term::create(['vid' => 'tags', 'name' => 'Parks'])->save();
    // Visitors can view content on the sites.
    Role::create(['id' => 'anonymous', 'label' => 'Anonymous user'])->grantPermission('access content')->save();
  }

  /**
   * Status code for a GET of a path as the current user.
   */
  private function code(string $path): int {
    return $this->container->get('http_kernel')->handle(Request::create($path))->getStatusCode();
  }

  /**
   * Anonymous: 404; a signed-in user with access: not 404.
   */
  public function testTermPage(): void {
    $this->assertSame(404, $this->code('/taxonomy/term/1'));
    $this->setUpCurrentUser([], ['access content'], TRUE);
    $this->assertNotSame(404, $this->code('/taxonomy/term/1'));
  }

}
