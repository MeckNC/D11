<?php

namespace Drupal\Tests\acquia_dam\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests DAM authentication service disconnectSiteAndUsers method.
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class DamDomainChangeTest extends AcquiaDamKernelTestBase {

  /**
   * Tests that disconnectSiteAndUsers deletes user and site tokens.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testSiteAndUsersDisconnect(): void {
    $this->drupalSetUpCurrentUser();

    $auth_service = $this->container->get('acquia_dam.authentication_service');

    $user_data = $this->container->get('user.data');
    $this->assertNotEmpty($user_data->get('acquia_dam'));

    $auth_service->disconnectSiteAndUsers();

    $this->assertEmpty($auth_service->getSiteToken());
    $this->assertEmpty($user_data->get('acquia_dam'));
  }

  /**
   * Tests that deleteAllUserData clears user data but preserves site token.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function testDeleteAllUserData(): void {
    // Create two users with DAM user data.
    $this->drupalSetUpCurrentUser();
    $this->drupalSetUpCurrentUser();

    $auth_service = $this->container->get('acquia_dam.authentication_service');
    $user_data = $this->container->get('user.data');

    // Verify user data exists before.
    $this->assertNotEmpty($user_data->get('acquia_dam'));

    // Verify site token exists before.
    $site_token_before = $auth_service->getSiteToken();
    $this->assertNotEmpty($site_token_before);

    $auth_service->deleteAllUserData();

    // User data should be cleared for all users.
    $this->assertEmpty($user_data->get('acquia_dam'));

    // Site token should NOT be cleared (only user data is targeted).
    $this->assertEquals($site_token_before, $auth_service->getSiteToken());
  }

}
