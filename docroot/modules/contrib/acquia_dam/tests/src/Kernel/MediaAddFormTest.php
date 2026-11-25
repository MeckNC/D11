<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the standalone /media/add route behavior.
 *
 * After the entity.media.add_form route override, DAM-backed types serve the
 * media library UI (via MediaAddController). Non-DAM types are served the
 * standard Drupal entity add form, unchanged.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MediaAddFormTest extends AcquiaDamKernelTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  public function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'media_library', 'acquia_dam']);
  }

  /**
   * Tests media add form behavior for different scenarios.
   *
   * @param string $media_source
   *   The media source plugin ID ('acquia_dam_asset:image' or 'image').
   * @param string $user_type
   *   The user type: 'authenticated', 'no_permission', or 'anonymous'.
   * @param int $expected_status
   *   The expected HTTP status code.
   * @param array $expected_content
   *   Array of content assertions: ['contains' => [...], 'not_contains' => [...], 'css_checks' => [...]].
   *
   * @dataProvider mediaAddFormProvider
   */
  #[DataProvider('mediaAddFormProvider')]
  public function testMediaAddForm(
    string $media_source,
    string $user_type,
    int $expected_status,
    array $expected_content
  ): void {
    // Create media type based on source.
    $media_type = $media_source === 'acquia_dam_asset:image'
      ? $this->createImageMediaType()
      : $this->createMediaType('image');

    // Set up user based on type.
    switch ($user_type) {
      case 'authenticated':
        $this->drupalSetUpCurrentUser([], ['create media', 'access media overview']);
        break;

      case 'admin':
        $this->drupalSetUpCurrentUser([], ['create media', 'access media overview'], TRUE);
        break;

      case 'no_permission':
        $this->drupalSetUpCurrentUser();
        break;

      case 'anonymous':
        $this->setCurrentUser(User::getAnonymousUser());
        break;
    }

    // Make request and verify status.
    $request = $this->getMockedRequest("/media/add/{$media_type->id()}", 'GET');
    $response = $this->processRequest($request);
    self::assertEquals($expected_status, $response->getStatusCode());

    // Verify content assertions.
    if (!empty($expected_content['contains'])) {
      foreach ($expected_content['contains'] as $content) {
        $this->assertStringContainsString($content, $this->getRawContent());
      }
    }

    if (!empty($expected_content['not_contains'])) {
      foreach ($expected_content['not_contains'] as $content) {
        $this->assertStringNotContainsString($content, $this->getRawContent());
      }
    }

    if (!empty($expected_content['css_checks'])) {
      foreach ($expected_content['css_checks'] as $check) {
        $elements = $this->cssSelect($check['selector']);
        self::assertNotEmpty($elements);

        if (isset($check['not_has_attribute'])) {
          self::assertFalse(isset($elements[0][$check['not_has_attribute']]));
        }
      }
    }
  }

  /**
   * Data provider for testMediaAddForm.
   *
   * @return array
   *   Test scenarios with parameters.
   */
  public static function mediaAddFormProvider(): array {
    return [
      'DAM media type with permission shows media library' => [
        'media_source' => 'acquia_dam_asset:image',
        'user_type' => 'authenticated',
        'expected_status' => 200,
        'expected_content' => [
          'contains' => ['media-library-wrapper'],
        ],
      ],
      'Non-DAM media type shows standard form' => [
        'media_source' => 'image',
        'user_type' => 'admin',
        'expected_status' => 200,
        'expected_content' => [
          'css_checks' => [
            [
              'selector' => 'input[type="submit"]',
              'not_has_attribute' => 'disabled',
            ],
          ],
        ],
      ],
      'DAM media type without permission is forbidden' => [
        'media_source' => 'acquia_dam_asset:image',
        'user_type' => 'no_permission',
        'expected_status' => 403,
        'expected_content' => [
          'not_contains' => ['media-library-wrapper'],
        ],
      ],
      'DAM media type for anonymous user is forbidden' => [
        'media_source' => 'acquia_dam_asset:image',
        'user_type' => 'anonymous',
        'expected_status' => 403,
        'expected_content' => [],
      ],
    ];
  }

}
