<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_youtube_gallery\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\responsive_youtube_gallery\YouTubeData;
use PHPUnit\Framework\Attributes\Group;

/**
 * The API key lives on Keys and settings (1.7.0).
 *
 * @group responsive_youtube_gallery
 */
#[Group('responsive_youtube_gallery')]
class YouTubeKeyOnMeckKeysTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['responsive_youtube_gallery']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The entry is listed, read, validated and the old key is moved.
   */
  public function testKeyOnMeckKeys(): void {
    $store = $this->container->get('meck_keys.store');
    $data = $this->container->get('responsive_youtube_gallery.youtube_data');
    $state = $this->container->get('state');

    $this->assertArrayHasKey(YouTubeData::STORE_ID, $store->definitions());
    $this->assertSame('', $data->apiKey());

    // A key saved on the gallery page before 1.7.0 is still read.
    $old = 'AIza' . str_repeat('a', 35);
    $state->set(YouTubeData::STATE_KEY, $old);
    $this->assertSame(['source' => 'site', 'key' => $old, 'label' => ''], $data->keyInfo());

    // Update 10106 moves it to Keys and settings and removes the old copy.
    $this->container->get('module_handler')->loadInclude('responsive_youtube_gallery', 'install');
    responsive_youtube_gallery_update_10106();
    $this->assertNull($state->get(YouTubeData::STATE_KEY));
    $this->assertSame($old, $store->get(YouTubeData::STORE_ID));
    $this->assertSame($old, $data->apiKey());

    // A second run finds nothing to move and keeps the key.
    $this->assertStringContainsString('no saved API key', responsive_youtube_gallery_update_10106());
    $this->assertSame($old, $data->apiKey());

    // Keys and settings wins over a leftover State copy.
    $state->set(YouTubeData::STATE_KEY, 'AIza' . str_repeat('b', 35));
    $this->assertSame($old, $data->apiKey());
    $this->assertSame('kept', $data->moveLegacyKey());
    $this->assertSame($old, $data->apiKey());

    // Validation never quotes the value.
    $this->assertNull(YouTubeData::validateKey($old));
    $message = (string) YouTubeData::validateKey('not a key!');
    $this->assertStringNotContainsString('not a key', $message);
  }

}
