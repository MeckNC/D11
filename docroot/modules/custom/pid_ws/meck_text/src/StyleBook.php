<?php

declare(strict_types=1);

namespace Drupal\meck_text;

use Drupal\editor\Entity\Editor;

/**
 * Optional: the County style checker's "Check style" button.
 *
 * The style book button belongs to meck_style_checker, which is not on every
 * site (it is not enabled on www). Meck Text does not copy it or need it.
 * When meck_style_checker is installed, its own installer adds the button to
 * Filtered HTML, Full HTML and Simple; this adds it to the Safe embed format
 * too, so every format the Meck Text block offers has it. Without the module
 * nothing happens.
 */
final class StyleBook {

  /**
   * The style checker's toolbar item and its helper class.
   */
  public const ITEM = 'checkStyle';
  public const TOOLBAR = '\Drupal\meck_style_checker\Toolbar';

  /**
   * Formats Meck Text adds the button to.
   */
  public const FORMATS = ['meck_safe_embed'];

  /**
   * Adds the button when the checker is installed. Returns changed formats.
   */
  public static function sync(): array {
    if (!\Drupal::moduleHandler()->moduleExists('meck_style_checker') || !class_exists(self::TOOLBAR)) {
      return [];
    }
    $changed = [];
    foreach (self::FORMATS as $id) {
      $editor = Editor::load($id);
      if ($editor && $editor->getEditor() === 'ckeditor5' && call_user_func([self::TOOLBAR, 'set'], $editor, TRUE)) {
        $changed[] = $id;
      }
    }
    return $changed;
  }

}
