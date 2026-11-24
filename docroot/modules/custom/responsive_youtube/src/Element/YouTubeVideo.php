<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_youtube\FormattedText;
use Drupal\responsive_youtube\VideoData;
use Drupal\responsive_youtube\YouTubeUrl;

/**
 * Form element for one YouTube video (link, title, accessibility details).
 *
 * Shared by the Layout Builder block and the field widget. The submitted
 * value is a normalized video array (see VideoData::defaults()); the link is
 * validated with YouTubeUrl and stored in canonical form.
 *
 * Usage:
 * @code
 * $form['video'] = [
 *   '#type' => 'responsive_youtube_video',
 *   '#default_value' => $video,
 *   '#required' => TRUE,
 * ];
 * @endcode
 */
#[FormElement('responsive_youtube_video')]
class YouTubeVideo extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#default_value' => [],
      '#process' => [
        [static::class, 'processVideo'],
      ],
      '#element_validate' => [
        [static::class, 'validateVideo'],
      ],
      '#pre_render' => [
        [static::class, 'preRenderVideo'],
      ],
      '#theme_wrappers' => ['fieldset'],
      '#attached' => ['library' => ['responsive_youtube/admin']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return VideoData::normalize(is_array($element['#default_value'] ?? NULL) ? $element['#default_value'] : []);
    }
    return is_array($input) ? $input : [];
  }

  /**
   * Keeps "required" on the inputs, not on the wrapping fieldset.
   *
   * The URL and title inputs carry their own required state. A required
   * attribute on a fieldset is invalid HTML, and Drupal 10 also adds
   * aria-required there, which fails axe (aria-allowed-attr).
   *
   * @param array<string, mixed> $element
   *   The element.
   *
   * @return array<string, mixed>
   *   The element.
   */
  public static function preRenderVideo(array $element): array {
    $element['#required'] = FALSE;
    unset($element['#attributes']['required'], $element['#attributes']['aria-required']);
    return $element;
  }

  /**
   * Builds the child elements.
   *
   * @param array<string, mixed> $element
   *   The element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array<string, mixed> $complete_form
   *   The complete form.
   *
   * @return array<string, mixed>
   *   The processed element.
   */
  public static function processVideo(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $video = VideoData::normalize(is_array($element['#default_value'] ?? NULL) ? $element['#default_value'] : []);
    $required = !empty($element['#required']);
    $element['#attributes']['class'][] = 'ryt-form';
    if (empty($element['#title'])) {
      $element['#title'] = new TranslatableMarkup('YouTube video');
    }
    $name = static function (array $parents): string {
      $first = array_shift($parents);
      return $first . ($parents ? '[' . implode('][', $parents) . ']' : '');
    };

    $element['url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('YouTube link'),
      '#default_value' => $video['url'],
      '#maxlength' => 2048,
      '#required' => $required,
      '#description' => new TranslatableMarkup('Paste the link from the address bar or from YouTube’s Share button, for example https://www.youtube.com/watch?v=… or https://youtu.be/…. Shorts, live, embed and playlist links work too. Do not paste embed code.'),
      '#attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false', 'inputmode' => 'url'],
    ];
    $element['title'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Video title'),
      '#default_value' => $video['title'],
      '#maxlength' => VideoData::TITLE_MAX,
      '#required' => $required,
      '#description' => new TranslatableMarkup('Describes the video for everyone. Screen readers announce it as the player name and the Play button reads “Play video: [title]”. Example: “Board of County Commissioners meeting, Oct. 7, 2026”.'),
    ];
    $element['start'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Start at (optional)'),
      '#default_value' => YouTubeUrl::formatTime((int) $video['start']),
      '#size' => 10,
      '#maxlength' => 12,
      '#description' => new TranslatableMarkup('Seconds or a time such as 90, 1m30s or 1:30. Leave empty to use the time in the link (t=…), if any.'),
    ];
    $element['aspect'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Shape'),
      '#options' => VideoData::aspectOptions(),
      '#default_value' => $video['aspect'],
    ];

    $element['a11y'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Accessibility'),
      '#open' => TRUE,
    ];
    $captions_name = $name(array_merge($element['#parents'], ['a11y', 'captions_verified']));
    $element['a11y']['captions_verified'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('This video has accurate captions'),
      '#default_value' => $video['captions_verified'],
      '#description' => new TranslatableMarkup('Required for videos with speech (WCAG 1.2.2). YouTube’s automatic captions are usually not accurate enough. Open the video on YouTube, turn on captions and check them, or upload a corrected caption file in YouTube Studio.'),
      '#parents' => array_merge($element['#parents'], ['a11y', 'captions_verified']),
    ];
    $element['a11y']['captions_warning'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryt-form__warning']],
      '#states' => [
        'visible' => [':input[name="' . $captions_name . '"]' => ['checked' => FALSE]],
      ],
      'text' => [
        '#markup' => '<p><strong>' . new TranslatableMarkup('Warning: captions not confirmed.') . '</strong> ' . new TranslatableMarkup('Check the captions before publishing. Editors see this warning on the Layout Builder preview until the box is ticked.') . '</p>',
      ],
    ];
    $element['a11y']['transcript'] = [
      '#type' => 'text_format',
      '#title' => new TranslatableMarkup('Transcript (optional)'),
      '#default_value' => $video['transcript_value'],
      // NULL (no format, or the saved one is gone) selects the default.
      '#format' => FormattedText::formFormat($video['transcript_format'] ?: NULL),
      '#rows' => 5,
      '#description' => new TranslatableMarkup('Shown below the video in a collapsible “Transcript” section. Include speakers and important sounds. A transcript also helps people who are deafblind or cannot play video.'),
    ];
    $element['a11y']['transcript_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Transcript link (optional)'),
      '#default_value' => $video['transcript_url'],
      '#maxlength' => 2048,
      '#description' => new TranslatableMarkup('A page or document with the transcript, such as /meetings/transcripts/2026-10-07 or https://…. Use this instead of, or as well as, the transcript text.'),
    ];
    $element['a11y']['described_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Audio-described version link (optional)'),
      '#default_value' => $video['described_url'],
      '#maxlength' => 2048,
      '#description' => new TranslatableMarkup('If important visual information is not spoken (WCAG 1.2.5), link to a version with audio description.'),
    ];
    return $element;
  }

  /**
   * Validates the video and sets the normalized value.
   *
   * @param array<string, mixed> $element
   *   The element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array<string, mixed> $complete_form
   *   The complete form.
   */
  public static function validateVideo(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $input = $form_state->getValue($element['#parents']);
    $input = is_array($input) ? $input : [];
    $a11y = is_array($input['a11y'] ?? NULL) ? $input['a11y'] : [];
    $url = trim((string) ($input['url'] ?? ''));
    $title = trim((string) ($input['title'] ?? ''));
    $start_text = trim((string) ($input['start'] ?? ''));
    $transcript = is_array($a11y['transcript'] ?? NULL) ? $a11y['transcript'] : [];

    $parsed = NULL;
    if ($url !== '') {
      $parsed = YouTubeUrl::parse($url);
      if (!$parsed) {
        $form_state->setError($element['url'], new TranslatableMarkup('%field must be a YouTube video link, like https://www.youtube.com/watch?v=… or https://youtu.be/…. Links to other sites and embed code cannot be used.', ['%field' => $element['url']['#title']]));
      }
      if ($title === '') {
        $form_state->setError($element['title'], new TranslatableMarkup('%field is required so screen reader users know what the video is.', ['%field' => $element['title']['#title']]));
      }
    }
    elseif ($title !== '' || trim((string) ($transcript['value'] ?? '')) !== '') {
      $form_state->setError($element['url'], new TranslatableMarkup('%field is required.', ['%field' => $element['url']['#title']]));
    }
    $start = 0;
    if ($start_text !== '') {
      $parsed_start = YouTubeUrl::parseTime($start_text);
      if ($parsed_start === NULL) {
        $form_state->setError($element['start'], new TranslatableMarkup('%field must be seconds or a time like 1m30s or 1:30 (up to 24 hours).', ['%field' => $element['start']['#title']]));
      }
      else {
        $start = $parsed_start;
      }
    }
    elseif ($parsed) {
      $start = $parsed['start'];
    }
    foreach (['transcript_url', 'described_url'] as $key) {
      $link = trim((string) ($a11y[$key] ?? ''));
      if ($link !== '' && VideoData::safeLink($link) === '') {
        $form_state->setError($element['a11y'][$key], new TranslatableMarkup('%field must start with https://, http:// or / (a page on this site).', ['%field' => $element['a11y'][$key]['#title']]));
      }
    }

    $value = VideoData::normalize([
      'url' => $url,
      'title' => $title,
      'aspect' => $input['aspect'] ?? '',
      'start' => $start,
      'captions_verified' => !empty($a11y['captions_verified']),
      'transcript_value' => (string) ($transcript['value'] ?? ''),
      'transcript_format' => (string) ($transcript['format'] ?? ''),
      'transcript_url' => (string) ($a11y['transcript_url'] ?? ''),
      'described_url' => (string) ($a11y['described_url'] ?? ''),
    ]);
    $form_state->setValueForElement($element, $value);
  }

}
