<?php

namespace Drupal\Tests\acquia_dam\Kernel\Hook;

use Drupal\acquia_dam\Hook\AcquiaDamFormHooks;
use Drupal\acquia_dam\Hook\AcquiaDamMediaHooks;
use Drupal\Core\Hook\Attribute\LegacyHook;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the dual-path hook registration for pre-11.1 compatibility.
 *
 * Legacy .module delegates carry the work on cores without #[Hook]
 * discovery; #[LegacyHook] prevents double-fire on 11.1+.
 *
 * @group acquia_dam_focal_point
 */
#[Group('acquia_dam_focal_point')]
#[RunTestsInSeparateProcesses]
class DualPathHookTest extends AcquiaDamKernelTestBase {

  /**
   * Data provider for hooks critical to the focal point feature.
   */
  public static function criticalHooksProvider(): \Generator {
    yield 'media_type_presave' => [
      'acquia_dam_media_type_presave',
      AcquiaDamMediaHooks::class,
      'mediaTypePresave',
      'media_type_presave',
    ];
    yield 'media_presave' => [
      'acquia_dam_media_presave',
      AcquiaDamMediaHooks::class,
      'mediaPresave',
      'media_presave',
    ];
    yield 'media_insert' => [
      'acquia_dam_media_insert',
      AcquiaDamMediaHooks::class,
      'mediaInsert',
      'media_insert',
    ];
    yield 'media_delete' => [
      'acquia_dam_media_delete',
      AcquiaDamMediaHooks::class,
      'mediaDelete',
      'media_delete',
    ];
    yield 'form_media_form_alter' => [
      'acquia_dam_form_media_form_alter',
      AcquiaDamFormHooks::class,
      'formMediaFormAlter',
      'form_media_form_alter',
    ];
  }

  /**
   * Tests legacy functions exist, delegate to services, and are excluded.
   *
   * @dataProvider criticalHooksProvider
   */
  public function testLegacyDelegate(string $function, string $service_class, string $method): void {
    // Pre-11.1 discovery path: the function must exist.
    self::assertTrue(function_exists($function), "$function must exist for pre-11.1 cores.");

    // Must delegate to the hook service, not duplicate its logic.
    $body = file_get_contents((new \ReflectionFunction($function))->getFileName());
    $short_class = substr($service_class, (int) strrpos($service_class, '\\') + 1);
    self::assertStringContainsString(
      "\\Drupal::service($short_class::class)->$method(",
      (string) $body,
      "$function must delegate via \\Drupal::service($short_class::class)->$method()."
    );
    self::assertTrue(method_exists($service_class, $method), "$service_class::$method must exist.");
  }

  /**
   * Tests the double-fire guard for 11.1+ cores.
   *
   * @dataProvider criticalHooksProvider
   */
  public function testLegacyHookAttributeExcludesDoubleFire(string $function): void {
    $reflection = new \ReflectionFunction($function);
    $attributes = $reflection->getAttributes(LegacyHook::class);
    self::assertNotEmpty(
      $attributes,
      "$function must carry #[LegacyHook] to prevent double-fire on 11.1+."
    );
  }

  /**
   * Tests ModuleHandler resolves an implementation for each hook.
   *
   * @dataProvider criticalHooksProvider
   */
  public function testImplementationRegistered(string $function, string $service_class, string $method, string $hook): void {
    $module_handler = $this->container->get('module_handler');
    self::assertTrue(
      $module_handler->hasImplementations($hook, 'acquia_dam'),
      "ModuleHandler must resolve acquia_dam_$hook."
    );
  }

}
