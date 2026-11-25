<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that documentation links are present on configuration forms.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamDocsLinkTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalSetUpCurrentUser([], ['administer acquia_dam']);
  }

  /**
   * Data provider of form paths and expected doc link URLs.
   *
   * @return array
   *   The config form options list.
   */
  public static function docsLinkDataProvider(): array {
    return [
      'config form' => [
        '/admin/config/acquia-dam',
        'https://docs.acquia.com/acquia-dam/generate-api-access-token',
      ],
      'metadata form' => [
        '/admin/config/acquia-dam/metadata',
        'https://docs.acquia.com/acquia-dam/metadata-configuration',
      ],
      'image styles form' => [
        '/admin/config/acquia-dam/image-styles',
        'https://docs.acquia.com/acquia-dam/configure-image-styles',
      ],
      'integration links form' => [
        '/admin/config/acquia-dam/integration-links',
        'https://docs.acquia.com/acquia-dam/how-do-i-use-register-integration-links-feature-acquia-dam-module',
      ],
    ];
  }

  /**
   * Tests each form returns 200 and contains expected doc link.
   *
   * @dataProvider docsLinkDataProvider
   */
  public function testDocsLink(string $path, string $expectedUrl): void {
    $request = $this->getMockedRequest($path, 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringContainsString($expectedUrl, (string) $response->getContent());
  }

}
