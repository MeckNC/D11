<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\filter\Entity\FilterFormat;
use Drupal\meck_budget_book\Intro;
use Symfony\Component\HttpFoundation\Request;

/**
 * Public budget pages redirect to the site the book moved to (1.20.0).
 *
 * @group meck_budget_book
 */
class MeckBudgetBookMovedTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['filter']);
    FilterFormat::create(['format' => Intro::FORMAT, 'name' => 'Filtered HTML', 'filters' => []])->save();
    \Drupal::service('module_installer')->install(['meck_budget_book']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Answers a GET for a path.
   */
  private function get(string $uri) {
    return $this->container->get('http_kernel')->handle(Request::create($uri));
  }

  /**
   * Nothing moves by default; with moved_to set, /budget pages go there.
   */
  public function testMoved(): void {
    $this->assertNotSame(301, $this->get('/budget')->getStatusCode());
    $this->config('meck_budget_book.settings')->set('moved_to', 'https://budget.example.gov/')->save();
    $response = $this->get('/budget/agencies?year=2027');
    $this->assertSame(301, $response->getStatusCode());
    $this->assertSame('https://budget.example.gov/budget/agencies?year=2027', $response->headers->get('Location'));
    $this->assertSame('https://budget.example.gov/budget', $this->get('/budget')->headers->get('Location'));
    // Not an https address: ignored.
    $this->config('meck_budget_book.settings')->set('moved_to', 'javascript:alert(1)')->save();
    $this->assertNotSame(301, $this->get('/budget')->getStatusCode());
  }

}
