<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that category search queries with special characters work correctly.
 *
 * Verifies that the DAM client search() method can handle category names
 * containing spaces and forward slashes (e.g. "Category with /slash") without
 * throwing API errors, and returns the correct asset data.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class CategorySearchTest extends AcquiaDamKernelTestBase {

  /**
   * Provides data for category search tests.
   *
   * @return array<string, array{string, int}>
   *   The category with special characters list.
   */
  public static function categorySearchDataProvider(): array {
    return [
      'plain category' => ['cat:(Testing)', 7],
      'category with slash' => ['cat:(Category with /slash)', 4],
      'category with ampersand' => ['cat:(Rock & Roll)', 2],
    ];
  }

  /**
   * Test that category search returns expected asset count and required fields.
   *
   * @dataProvider categorySearchDataProvider
   */
  public function testSearchByCategory(string $query, int $expectedCount): void {
    $client = $this->container->get('acquia_dam.client.factory')->getSiteClient();
    $result = $client->search($query);

    self::assertIsArray($result);
    self::assertArrayHasKey('items', $result);
    self::assertArrayHasKey('total_count', $result);
    self::assertNotEmpty($result['items'], sprintf('Query "%s" must return at least one asset.', $query));
    self::assertCount($expectedCount, $result['items'], sprintf('Query "%s" must return exactly %d assets.', $query, $expectedCount));
    self::assertSame($expectedCount, $result['total_count']);

    $item = reset($result['items']);
    self::assertIsArray($item);
    self::assertArrayHasKey('id', $item);
    self::assertArrayHasKey('filename', $item);
    self::assertArrayHasKey('file_properties', $item);
    self::assertArrayHasKey('format_type', $item['file_properties']);
  }

}
