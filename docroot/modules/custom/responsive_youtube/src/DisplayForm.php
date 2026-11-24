<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Display option form elements (block form and formatter settings).
 */
final class DisplayForm {

  /**
   * Builds the display option elements.
   *
   * @param array<string, mixed> $display
   *   Current options.
   *
   * @return array<string, mixed>
   *   Form elements keyed like VideoData::displayDefaults().
   */
  public static function elements(array $display): array {
    $display = VideoData::normalizeDisplay($display);
    return [
      'facade' => [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Click-to-load (recommended)'),
        '#default_value' => $display['facade'],
        '#description' => new TranslatableMarkup('Shows a still image and a Play button. Nothing loads from YouTube until someone presses Play, which protects visitors’ privacy and keeps the page fast.'),
      ],
      'captions' => [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Turn captions on by default'),
        '#default_value' => $display['captions'],
        '#description' => new TranslatableMarkup('Asks YouTube to show captions when the video starts (viewers can still turn them off).'),
      ],
      'cc_lang' => [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Caption and player language (optional)'),
        '#default_value' => $display['cc_lang'],
        '#size' => 10,
        '#maxlength' => 12,
        '#description' => new TranslatableMarkup('A language code such as en or es. Leave empty to let YouTube choose.'),
        '#element_validate' => [[self::class, 'validateLanguage']],
      ],
      'show_title' => [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Show the video title below the player'),
        '#default_value' => $display['show_title'],
      ],
      'skip_link' => [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Add a “Skip past video” link'),
        '#default_value' => $display['skip_link'],
        '#description' => new TranslatableMarkup('Keyboard users can jump over the player’s many controls. Shown only when it receives focus.'),
      ],
    ];
  }

  /**
   * Validates the language code element.
   *
   * @param array $element
   *   The cc_lang element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   */
  public static function validateLanguage(array &$element, FormStateInterface $form_state): void {
    $value = trim((string) $element['#value']);
    if ($value !== '' && !YouTubeUrl::isLanguageCode($value)) {
      $form_state->setError($element, new TranslatableMarkup('%field must be a language code such as en, es or pt-BR.', ['%field' => $element['#title']]));
    }
  }

}
