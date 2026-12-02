<?php

namespace Drupal\Tests\meck_regions\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Department sites read the Department list from the parent (1.0.13).
 *
 * @group meck_regions
 */
final class DepartmentsFromParentKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'text', 'filter', 'link', 'taxonomy', 'block', 'meck_colors', 'meck_regions'];

  private const PARKS = '11111111-2222-4333-8444-555555555555';
  private const ANIMALS = '66666666-7777-4888-8999-000000000000';

  /** The requests the parent "received". */
  private array $requests = [];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['meck_regions']);
    Vocabulary::create(['vid' => 'department', 'name' => 'Department'])->save();
  }

  /**
   * Answers every parent request with the given feed.
   */
  private function parentAnswers(?array $feed): void {
    $responses = [];
    for ($i = 0; $i < 10; $i++) {
      $responses[] = $feed === NULL
        ? new Response(503)
        : new Response(200, ['Content-Type' => 'application/json'], json_encode($feed));
    }
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(function (callable $handler) {
      return function ($request, array $options) use ($handler) {
        $this->requests[] = (string) $request->getUri();
        return $handler($request, $options);
      };
    });
    $this->container->set('http_client', new Client(['handler' => $stack]));
    $this->container->get('cache.default')->deleteAll();
    // Services built before the swap keep the old client.
    $this->container->set('meck_regions.county_source', NULL);
    $this->container->set('meck_regions.site_department', NULL);
  }

  public function testDepartmentSiteUsesParentList(): void {
    $this->parentAnswers(['departments' => [
      self::PARKS => ['name' => 'Park and Recreation', 'url' => 'https://parkandrec.mecknc.gov/'],
      self::ANIMALS => ['name' => 'Animal Care', 'url' => 'javascript:alert(1)'],
      'not-a-uuid' => ['name' => 'Ignored', 'url' => ''],
    ]]);
    // No local Department terms at all, like a new site.
    $departments = $this->container->get('meck_regions.site_department');

    $this->assertSame([self::ANIMALS => 'Animal Care', self::PARKS => 'Park and Recreation'], $departments->options());
    $this->assertStringEndsWith('/meck-regions/settings/departments', $this->requests[0]);

    $this->config('meck_regions.settings')->set('site_department', self::PARKS)->save();
    $this->assertSame(
      ['name' => 'Park and Recreation', 'url' => 'https://parkandrec.mecknc.gov/', 'uuid' => self::PARKS],
      $departments->current()
    );
    // Only http(s) links are kept.
    $this->config('meck_regions.settings')->set('site_department', self::ANIMALS)->save();
    $this->assertSame('', $departments->current()['url']);
  }

  public function testLocalTermsWhenParentIsDown(): void {
    $this->parentAnswers(NULL);
    $term = Term::create(['vid' => 'department', 'name' => 'Park and Recreation']);
    $term->save();
    $departments = $this->container->get('meck_regions.site_department');
    $this->assertSame([$term->uuid() => 'Park and Recreation'], $departments->options());
    $this->config('meck_regions.settings')->set('site_department', $term->uuid())->save();
    $this->assertSame('Park and Recreation', $departments->current()['name']);
  }

  public function testCountyPublishesAndNeverFetches(): void {
    $this->parentAnswers(['departments' => [self::PARKS => ['name' => 'From elsewhere', 'url' => '']]]);
    $this->config('meck_regions.settings')->set('site_department', 'county')->save();
    $term = Term::create(['vid' => 'department', 'name' => 'Park and Recreation']);
    $term->save();
    $departments = $this->container->get('meck_regions.site_department');

    $this->assertSame([$term->uuid() => 'Park and Recreation'], $departments->options());
    $this->assertSame([$term->uuid() => ['name' => 'Park and Recreation', 'url' => '']], $departments->export());
    $this->assertSame([], $this->requests);
  }

}
