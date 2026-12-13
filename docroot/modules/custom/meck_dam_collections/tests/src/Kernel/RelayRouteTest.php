<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam_collections\Kernel;

use Drupal\Core\Site\Settings;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_dam_collections\Relay;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * The relay endpoint refuses anything unsigned and accepts signed events.
 *
 * @group meck_dam_collections
 */
#[Group('meck_dam_collections')]
class RelayRouteTest extends KernelTestBase {

  const KEY = '0123456789abcdef0123456789abcdef0123456789abcdef';

  protected static $modules = ['system', 'user'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $settings = Settings::getAll();
    $settings['meck_keys'][Relay::KEY_ID] = self::KEY;
    new Settings($settings);
    \Drupal::service('module_installer')->install(['meck_keys', 'meck_dam_collections']);
  }

  /**
   * POSTs a body with the given time and signature.
   */
  protected function post(string $body, ?string $time = NULL, ?string $signature = NULL): int {
    $request = Request::create('/meck-dam-collections/relay', 'POST', [], [], [], [], $body);
    if ($time !== NULL) {
      $request->headers->set(Relay::TIME_HEADER, $time);
      $request->headers->set(Relay::SIGNATURE_HEADER, (string) $signature);
    }
    $kernel = \Drupal::service('http_kernel');
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return $response->getStatusCode();
  }

  public function testRelayEndpoint(): void {
    $body = json_encode(['event_type' => 'asset_metadata_value_updated', 'asset_id' => 'a1']);
    $now = (string) \Drupal::time()->getCurrentTime();
    $this->assertSame(403, $this->post($body), 'Unsigned.');
    $this->assertSame(403, $this->post($body, $now, 'wrong'), 'Bad signature.');
    $old = (string) ((int) $now - 3600);
    $this->assertSame(403, $this->post($body, $old, Relay::sign(self::KEY, $old, $body)), 'Replayed an hour later.');
    $this->assertSame(202, $this->post($body, $now, Relay::sign(self::KEY, $now, $body)));
    $bad = json_encode(['event_type' => 'asset_deleted']);
    $this->assertSame(400, $this->post($bad, $now, Relay::sign(self::KEY, $now, $bad)), 'No asset.');
  }

}
