<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\Html;

/**
 * The "Watch how to update this component" button and video player.
 *
 * A component's block form calls HowtoVideo::addToForm($form, 'my_module')
 * from blockForm(). The button appears at the top of the form only when
 * my_module/howto/my_module.mp4 exists. Captions (my_module.vtt) and the
 * transcript (my_module.txt) sit next to the video and are optional.
 *
 * The button is a plain <button type="button"> inside a render element with
 * no #input, so it never submits, rebuilds or autosaves the form and adds no
 * form values. The player is a native <dialog>.
 */
final class HowtoVideo {

  /**
   * Folder inside the component module that holds the files.
   */
  public const DIR = 'howto';

  /**
   * Files for a module's how-to video, or NULL when there is no video.
   *
   * @param string $module
   *   Machine name of the component module.
   *
   * @return array{video: string, captions: ?string, transcript: ?string}|null
   *   Root-relative URLs (with a cache-busting query) and the transcript
   *   text, or NULL when the module or its video file is missing.
   */
  public static function files(string $module): ?array {
    try {
      $handler = \Drupal::moduleHandler();
      if (!$handler->moduleExists($module)) {
        return NULL;
      }
      $path = $handler->getModule($module)->getPath() . '/' . self::DIR . '/' . $module;
    }
    catch (\Throwable) {
      return NULL;
    }
    $root = \Drupal::root() . '/';
    if (!is_file($root . $path . '.mp4')) {
      return NULL;
    }
    $url = static function (string $file) use ($root): string {
      $generator = \Drupal::service('file_url_generator');
      return $generator->generateString($file) . '?v=' . filemtime($root . $file);
    };
    $transcript = NULL;
    if (is_file($root . $path . '.txt')) {
      $text = trim((string) file_get_contents($root . $path . '.txt'));
      $transcript = $text === '' ? NULL : $text;
    }
    return [
      'video' => $url($path . '.mp4'),
      'captions' => is_file($root . $path . '.vtt') ? $url($path . '.vtt') : NULL,
      'transcript' => $transcript,
    ];
  }

  /**
   * Render array for the button and player, or [] when there is no video.
   *
   * @param string $module
   *   Machine name of the component module.
   * @param string|\Stringable|null $component
   *   Human-readable component name for the player title, e.g. "FAQ List".
   *
   * @return array
   *   Render array.
   */
  public static function build(string $module, string|\Stringable|null $component = NULL): array {
    $files = self::files($module);
    if ($files === NULL) {
      return [];
    }
    $id = Html::getUniqueId('meck-howto-' . $module);
    $paragraphs = [];
    if ($files['transcript'] !== NULL) {
      $paragraphs = preg_split('/\R\s*\R/', $files['transcript']) ?: [];
      $paragraphs = array_values(array_filter(array_map('trim', $paragraphs), 'strlen'));
    }
    return [
      '#theme' => 'meck_howto_video',
      '#id' => $id,
      '#module' => $module,
      '#component' => $component === NULL ? NULL : (string) $component,
      '#video' => $files['video'],
      '#captions' => $files['captions'],
      '#transcript' => $paragraphs,
      '#attached' => ['library' => ['meck_component_base/howto']],
      '#cache' => ['max-age' => 0],
    ];
  }

  /**
   * Adds the button near the top of a block form (call from blockForm()).
   *
   * @param array $form
   *   The block form.
   * @param string $module
   *   Machine name of the component module.
   * @param string|\Stringable|null $component
   *   Human-readable component name for the player title.
   * @param int $weight
   *   Form weight; the default puts it above the block Title field.
   */
  public static function addToForm(array &$form, string $module, string|\Stringable|null $component = NULL, int $weight = -100): void {
    $build = self::build($module, $component);
    if ($build === []) {
      return;
    }
    $form['meck_howto'] = [
      '#type' => 'container',
      '#weight' => $weight,
      '#attributes' => ['class' => ['meck-howto-wrap']],
      'player' => $build,
    ];
  }

}
