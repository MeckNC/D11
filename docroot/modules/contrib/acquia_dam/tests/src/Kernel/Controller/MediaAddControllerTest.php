<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel\Controller;

use Drupal\acquia_dam\Controller\MediaAddController;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Tests the standalone /media/add controller.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class MediaAddControllerTest extends AcquiaDamKernelTestBase {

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
    $this->installConfig(['system', 'media_library', 'acquia_dam']);
    $this->damMediaType = $this->createImageMediaType();
  }

  /**
   * Returns a controller instance from the current container.
   *
   * @return \Drupal\acquia_dam\Controller\MediaAddController
   *   The controller.
   */
  protected function buildController(): MediaAddController {
    return MediaAddController::create($this->container);
  }

  /**
   * Tests addPage behavior for DAM media types with different permissions.
   *
   * @param array $permissions
   *   The permissions to grant the user.
   * @param bool $expect_exception
   *   Whether to expect an AccessDeniedHttpException.
   *
   * @dataProvider damMediaTypeAccessProvider
   */
  #[DataProvider('damMediaTypeAccessProvider')]
  public function testAddPageForDamType(array $permissions, bool $expect_exception): void {
    $this->drupalSetUpCurrentUser([], $permissions);

    if ($expect_exception) {
      $this->expectException(AccessDeniedHttpException::class);
    }

    $render = $this->buildController()->addPage($this->damMediaType, Request::create('/'));

    if (!$expect_exception) {
      self::assertSame('container', $render['#type']);
      self::assertContains('acquia-dam-standalone-add-form', $render['#attributes']['class']);
      // The media library UI is the top-level theme of buildUi().
      self::assertSame('media_library_wrapper', $render['library']['#theme']);
      self::assertSame('media-library-wrapper', $render['library']['#attributes']['id']);
      self::assertContains('media_library/ui', $render['library']['#attached']['library']);
      // The grid is rendered, not the DAM authorization prompt.
      self::assertNotContains('acquia_dam/acquia_dam.authorization', $render['library']['#attached']['library']);
      self::assertContains('media_library/ui', $render['#attached']['library']);
      self::assertContains('acquia_dam/media_library.style', $render['#attached']['library']);
    }
  }

  /**
   * Data provider for testAddPageForDamType.
   *
   * @return array
   *   Test scenarios with parameters.
   */
  public static function damMediaTypeAccessProvider(): array {
    return [
      'with both required permissions renders library UI' => [
        'permissions' => ['create media', 'access media overview'],
        'expect_exception' => FALSE,
      ],
      'without create permission throws exception' => [
        'permissions' => [],
        'expect_exception' => TRUE,
      ],
      'with only create permission throws exception' => [
        'permissions' => ['create media'],
        'expect_exception' => TRUE,
      ],
      'with only overview permission throws exception' => [
        'permissions' => ['access media overview'],
        'expect_exception' => TRUE,
      ],
    ];
  }

  /**
   * Tests the page title callback.
   */
  public function testTitleReturnsAddLabel(): void {
    $this->drupalSetUpCurrentUser([], ['create media', 'access media overview']);
    $result = $this->buildController()->title($this->damMediaType);
    self::assertStringStartsWith('Add ', (string) $result);
    $arguments = $result->getArguments();
    self::assertSame($this->damMediaType->label(), $arguments['@type']);
  }

  /**
   * Tests non-DAM types are served the standard entity add form.
   */
  public function testAddPageDelegatesToEntityFormForNonDamType(): void {
    $type = $this->createMediaType('image');
    $this->drupalSetUpCurrentUser([], ['create media'], TRUE);

    $request = $this->getMockedRequest("/media/add/{$type->id()}", 'GET');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    $this->assertStringNotContainsString('media-library-wrapper', $this->getRawContent());
    // The standard entity form is served, with its submit button enabled.
    $button = $this->cssSelect('input[type="submit"]');
    self::assertNotEmpty($button);
    self::assertFalse(isset($button[0]['disabled']));
  }

}
