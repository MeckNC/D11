<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Functional;

use Drupal\media\Entity\MediaType;
use Drupal\media\MediaTypeInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the standalone /media/add route for DAM-backed media types.
 *
 * @group acquia_dam_functional
 */
#[Group('acquia_dam_functional')]
#[RunTestsInSeparateProcesses]
class StandaloneMediaAddRouteTest extends BrowserTestBase {

  use MediaTypeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
    'media',
    'media_library',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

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
    $this->container->get('config.factory')
      ->getEditable('acquia_dam.settings')
      ->set('domain', 'test.widencollective.com')
      ->set('auth_type', 'authorization_code')
      ->save();
    $this->container->get('state')->setMultiple([
      'acquia_dam_token' => $this->randomString(),
      'acquia_dam_refresh_token' => $this->randomString(),
    ]);
    $this->damMediaType = $this->createDamMediaType();
  }

  /**
   * Creates a DAM-backed image media type.
   *
   * The MediaTypeCreationTrait cannot be used for DAM sources because their
   * source field is a BundleFieldDefinition without a save() method.
   *
   * @return \Drupal\media\MediaTypeInterface
   *   The media type.
   */
  protected function createDamMediaType(): MediaTypeInterface {
    $media_type = MediaType::create([
      'id' => strtolower($this->randomMachineName()),
      'label' => $this->randomString(),
      'source' => 'acquia_dam_asset:image',
      'queue_thumbnail_downloads' => FALSE,
    ]);
    $source = $media_type->getSource();
    $source_field = $source->createSourceField($media_type);
    $source_configuration = $source->getConfiguration();
    $source_configuration['source_field'] = $source_field->getName();
    $source->setConfiguration($source_configuration);
    self::assertSame(SAVED_NEW, $media_type->save());
    return $media_type;
  }

  /**
   * Tests DAM-backed types render the full media library UI.
   */
  public function testDamMediaAddRouteRendersDamPicker(): void {
    $account = $this->drupalCreateUser([], NULL, TRUE);
    $this->grantCurrentUserDamToken($account);
    $this->drupalLogin($account);

    $this->drupalGet('/media/add/' . $this->damMediaType->id());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Add ' . $this->damMediaType->label());
    $this->assertSession()->elementExists('css', '#media-library-wrapper');
  }

  /**
   * Tests non-DAM types are served the standard entity add form.
   */
  public function testNonDamMediaAddRouteServesStandardForm(): void {
    $account = $this->drupalCreateUser([], NULL, TRUE);
    $this->drupalLogin($account);
    $type = $this->createMediaType('image');

    $this->drupalGet('/media/add/' . $type->id());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementNotExists('css', '.media-library-wrapper');
    // The standard entity form is served, with its submit button enabled.
    $this->assertSession()->buttonExists('Save');
    $submit = $this->assertSession()->elementExists('css', 'input[type="submit"]');
    self::assertNull($submit->getAttribute('disabled'));
  }

  /**
   * Tests anonymous users cannot access the DAM media add route.
   */
  public function testDamMediaAddRouteRequiresLogin(): void {
    $this->drupalGet('/media/add/' . $this->damMediaType->id());
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Tests that the DAM media add route requires the create permission.
   */
  public function testDamMediaAddRouteRequiresCreatePermission(): void {
    $account = $this->drupalCreateUser([]);
    $this->grantCurrentUserDamToken($account);
    $this->drupalLogin($account);

    $this->drupalGet('/media/add/' . $this->damMediaType->id());
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Grants a DAM token to simulate a completed DAM OAuth flow.
   *
   * @param \Drupal\user\UserInterface $account
   *   The account to authenticate with DAM.
   */
  protected function grantCurrentUserDamToken(UserInterface $account): void {
    $this->container->get('acquia_dam.authentication_service')->setUserData(
      (int) $account->id(),
      [
        'acquia_dam_username' => $account->getEmail(),
        'acquia_dam_token' => $this->randomString(),
      ]
    );
  }

}
