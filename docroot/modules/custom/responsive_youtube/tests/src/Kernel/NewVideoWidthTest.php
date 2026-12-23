<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_youtube\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The width a video block starts with (1.4.0).
 *
 * @group responsive_youtube
 */
#[Group('responsive_youtube')]
class NewVideoWidthTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * New videos start at 75% on the left; saved videos keep their width.
   */
  public function testStartingWidth(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['responsive_youtube']);
    $form = static function (array $configuration): array {
      $block = \Drupal::service('plugin.manager.block')->createInstance('responsive_youtube', $configuration);
      $elements = $block->blockForm([], new FormState());
      return [$elements['width']['#default_value'], $elements['place']['#default_value']];
    };
    $video = ['url' => 'https://www.youtube.com/watch?v=R4TVmbKGIcs', 'title' => 'Simple Steps'];

    $this->assertSame(['75', 'left'], $form([]));
    $this->assertSame(['full', 'left'], $form(['video' => $video]));
    $this->assertSame(['650', 'right'], $form(['video' => $video, 'width' => '650', 'place' => 'right']));
    // Nothing saved without a width gets narrower on the page.
    $this->assertSame('full', \Drupal::service('plugin.manager.block')->createInstance('responsive_youtube', ['video' => $video])->getConfiguration()['width']);
  }

}
