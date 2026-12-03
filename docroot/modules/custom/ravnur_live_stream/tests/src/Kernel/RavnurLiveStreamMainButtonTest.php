<?php

declare(strict_types=1);

namespace Drupal\Tests\ravnur_live_stream\Kernel;

use Drupal\ravnur_live_stream\StreamData;
use Drupal\KernelTests\KernelTestBase;

/**
 * The main ("Watch past meetings") button can be turned off (1.5.0).
 *
 * @group ravnur_live_stream
 */
final class RavnurLiveStreamMainButtonTest extends KernelTestBase {

  public function testShowFlag(): void {
    // Old cards (no flag stored) keep the button.
    $this->assertTrue(StreamData::normalize(['past_label' => 'Watch Past BOCC Meetings'])['past_show']);
    $off = StreamData::normalize(['past_show' => 0, 'past_label' => 'Watch Past BOCC Meetings']);
    $this->assertFalse($off['past_show']);
    // The text is kept, so turning it back on restores it.
    $this->assertSame('Watch Past BOCC Meetings', $off['past_label']);
    $this->assertSame('Park videos', StreamData::normalize(['past_label' => 'Park videos'])['past_label']);
  }

}
