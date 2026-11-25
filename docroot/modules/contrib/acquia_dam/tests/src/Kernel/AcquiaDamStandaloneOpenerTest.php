<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\AcquiaDamStandaloneOpener;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\media_library\MediaLibraryState;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the standalone DAM media library opener.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AcquiaDamStandaloneOpenerTest extends AcquiaDamKernelTestBase {

  use MediaTypeCreationTrait;

  /**
   * The DAM-backed media type used in the tests.
   *
   * @var \Drupal\media\MediaTypeInterface
   */
  protected $damMediaType;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->damMediaType = $this->createImageMediaType();
  }

  /**
   * Returns the standalone opener service.
   *
   * @return \Drupal\acquia_dam\AcquiaDamStandaloneOpener
   *   The opener.
   */
  protected function buildOpener() {
    $opener = $this->container->get('acquia_dam.standalone_opener');
    self::assertInstanceOf(AcquiaDamStandaloneOpener::class, $opener);
    return $opener;
  }

  /**
   * Builds a media library state for the standalone opener.
   *
   * @param string|null $media_type_id
   *   The media type id, or a random one when not provided.
   *
   * @return \Drupal\media_library\MediaLibraryState
   *   The state.
   */
  protected function buildState(?string $media_type_id = NULL): MediaLibraryState {
    $media_type_id = $media_type_id ?? $this->damMediaType->id();
    return MediaLibraryState::create(
      AcquiaDamStandaloneOpener::OPENER_ID,
      [$media_type_id],
      $media_type_id,
      -1
    );
  }

  /**
   * Tests checkAccess returns expected results based on permissions.
   *
   * @param array $permissions
   *   The permissions to grant the user.
   * @param string $expected_result
   *   The expected access result: 'allowed', 'neutral', or 'forbidden'.
   * @param bool|null $media_type_exists
   *   TRUE for existing media type, FALSE for non-existent, NULL to use default.
   *
   * @dataProvider checkAccessProvider
   */
  #[DataProvider('checkAccessProvider')]
  public function testCheckAccess(
    array $permissions,
    string $expected_result,
    ?bool $media_type_exists = TRUE
  ): void {
    // Replace {media_type} placeholder with actual media type ID.
    $permissions = array_map(
      fn($perm) => str_replace('{media_type}', $this->damMediaType->id(), $perm),
      $permissions
    );

    $user = $this->drupalSetUpCurrentUser([], $permissions);
    $media_type_id = $media_type_exists ? $this->damMediaType->id() : $this->randomMachineName();
    $result = $this->buildOpener()->checkAccess($this->buildState($media_type_id), $user);

    switch ($expected_result) {
      case 'allowed':
        self::assertTrue($result->isAllowed());
        break;

      case 'neutral':
        self::assertTrue($result->isNeutral());
        self::assertFalse($result->isAllowed());
        self::assertFalse($result->isForbidden());
        break;

      case 'forbidden':
        self::assertTrue($result->isForbidden());
        self::assertContains('media_type_list', $result->getCacheTags());
        break;
    }
  }

  /**
   * Data provider for testCheckAccess.
   *
   * @return array
   *   Test scenarios with parameters.
   */
  public static function checkAccessProvider(): array {
    return [
      'generic create media permission allows access' => [
        'permissions' => ['create media', 'access media overview'],
        'expected_result' => 'allowed',
        'media_type_exists' => TRUE,
      ],
      'type-specific create permission allows access' => [
        'permissions' => ['create {media_type} media', 'access media overview'],
        'expected_result' => 'allowed',
        'media_type_exists' => TRUE,
      ],
      'no create permission returns neutral' => [
        'permissions' => [],
        'expected_result' => 'neutral',
        'media_type_exists' => TRUE,
      ],
      'non-existent media type is forbidden' => [
        'permissions' => ['create media', 'access media overview'],
        'expected_result' => 'forbidden',
        'media_type_exists' => FALSE,
      ],
    ];
  }

  /**
   * Tests access is cached per media type.
   */
  public function testCheckAccessAddsMediaTypeCacheDependency(): void {
    $user = $this->drupalSetUpCurrentUser([], ['create media', 'access media overview']);
    $result = $this->buildOpener()->checkAccess($this->buildState(), $user);
    self::assertNotEmpty(array_intersect($result->getCacheTags(), $this->damMediaType->getCacheTags()));
  }

  /**
   * Tests the selection response redirects to the media admin overview.
   */
  public function testGetSelectionResponseRedirectsToMediaCollection(): void {
    $response = $this->buildOpener()->getSelectionResponse($this->buildState(), ['1']);
    self::assertInstanceOf(AjaxResponse::class, $response);
    $commands = $response->getCommands();
    self::assertCount(1, $commands);
    self::assertSame('redirect', $commands[0]['command']);
    self::assertSame('/admin/content/media', $commands[0]['url']);
  }

}
