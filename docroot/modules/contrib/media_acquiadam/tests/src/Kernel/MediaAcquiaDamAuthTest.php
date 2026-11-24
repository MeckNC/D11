<?php

namespace Drupal\Tests\media_acquiadam\Kernel;

use Drupal\Core\Url;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests access of the form when the media acquia dam installed.
 *
 * @group media_acquiadam_kernel
 * @requires module acquia_dam
 */
class MediaAcquiaDamAuthTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
    'media_acquiadam',
  ];

  /**
   * Test user form access and media_acquiadam user state details.
   */
  public function testUserFormCheck() {
    $user = $this->drupalSetUpCurrentUser([], [], TRUE);

    $request = $this->getMockedRequest($user->toUrl('edit-form')->toString(), 'POST');
    $response = $this->processRequest($request);
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringNotContainsString('Acquia DAM Authorization', $response->getContent());

    $user_data = $this->container->get('user.data');
    $media_acquiadam = $user_data->get('media_acquiadam', $user->id(), 'account');
    $this->assertArrayHasKey('acquiadam_username', $media_acquiadam);
    $this->assertArrayHasKey('acquiadam_token', $media_acquiadam);

    $acquia_dam = $user_data->get('acquia_dam', $user->id(), 'account');
    $this->assertEquals($acquia_dam['acquia_dam_username'], $media_acquiadam['acquiadam_username']);
    $this->assertEquals($acquia_dam['acquia_dam_token'], $media_acquiadam['acquiadam_token']);
  }

  /**
   * Test config changes in acquia_dam is reflected in media_acquiadam.
   */
  public function testConfigFormCheck() {
    $this->assertNotEquals('test2.widencollective.com', $this->config('acquia_dam.settings')->get('domain'));
    $this->assertNotEquals('test2.widencollective.com', $this->config('media_acquiadam.settings')->get('domain'));

    $this->drupalSetUpCurrentUser([], [], TRUE);

    // Disconnect the site first.
    $this->disconnectDamSite();

    // Now connect the site with new domain.
    $url = Url::fromRoute('acquia_dam.config');
    $this->processRequest(Request::create($url->toString()));
    $response = $this->doFormSubmit(
      $url->toString(),
      [
        'domain' => 'test2.widencollective.com',
        'access_token' => $this->randomString(),
      ],
      'Authenticate Site'
    );

    self::assertEquals(303, $response->getStatusCode());
    $this->assertEquals('test2.widencollective.com', $this->config('acquia_dam.settings')->get('domain'));
    $this->assertEquals('test2.widencollective.com', $this->config('media_acquiadam.settings')->get('domain'));
  }

}
