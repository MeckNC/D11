<?php

namespace Drupal\Tests\media_acquiadam\Kernel;

use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;

/**
 * Tests Media Acquia Dam form alter.
 *
 * @group media_acquiadam_kernel
 * @requires module acquia_dam
 */
class MediaAcquiaDamFormAlterTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
    'media_acquiadam',
  ];

  /**
   * Test media Acquia DAM form alter.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testFormAlter(): void {
    $this->drupalSetUpCurrentUser([], [], TRUE);

    $request = $this->getMockedRequest('/admin/config/media/acquiadam', 'GET');
    $response = $this->processRequest($request);
    $content = $response->getContent();
    self::assertEquals(200, $response->getStatusCode());
    self::assertStringContainsString('The site credentials to your Acquia DAM account are now under', $content);
    self::assertStringContainsString('<a href="/admin/config/acquia-dam">Acquia DAM</a>', $content);
  }

}
