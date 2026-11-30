<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam\Kernel;

use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Acquia DAM section on Edit account.
 */
#[Group('meck_dam')]
#[RunTestsInSeparateProcesses]
final class UserFormDamTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'views',
    'file',
    'image',
    'media',
    'media_library',
    'views_remote_data',
    'token',
    'acquia_dam',
    'acquia_dam_test',
    'datetime',
    'meck_dam',
  ];

  /**
   * Not connected: Authorize. Connected: Log out. Own account only.
   */
  public function testSection(): void {
    $hooks = $this->container->get('meck_dam.user_form_hooks');
    $renderer = $this->container->get('renderer');

    $other = $this->createUser(['authorize with acquia dam']);
    $html = (string) $renderer->renderInIsolation($hooks->build((int) $other->id(), FALSE));
    $this->assertStringContainsString('Not connected.', $html);
    $this->assertStringContainsString('Authorize with Acquia DAM', $html);
    $this->assertStringContainsString('allowaccess', $html);
    $this->assertStringNotContainsString('Acquia DAM configuration', $html);

    $me = $this->drupalSetUpCurrentUser([], ['authorize with acquia dam']);
    $html = (string) $renderer->renderInIsolation($hooks->build((int) $me->id(), FALSE));
    $this->assertStringContainsString('Connected.', $html);
    $this->assertStringContainsString('Log out of Acquia DAM', $html);
    $this->assertStringContainsString('/user/acquia-dam/logout', $html);

    // On the form: shown for my own account, not for someone else's.
    $form = $this->container->get('entity.form_builder')->getForm($me, 'default');
    $this->assertArrayHasKey('meck_dam', $form);
    $form = $this->container->get('entity.form_builder')->getForm($other, 'default');
    $this->assertArrayNotHasKey('meck_dam', $form);
  }

  /**
   * No permission: nothing shown.
   */
  public function testNoPermission(): void {
    $me = $this->drupalSetUpCurrentUser([], ['access content']);
    $form = $this->container->get('entity.form_builder')->getForm($me, 'default');
    $this->assertArrayNotHasKey('meck_dam', $form);
  }

}
