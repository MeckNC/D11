<?php

declare(strict_types=1);

namespace Drupal\meck_hero;

use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\media\MediaInterface;
use Drupal\meck_fontawesome\Icon;

/**
 * "Photo focus" in the hero block form.
 *
 * Under the photo picker: the photo with a draggable focus dot, a status
 * line, "Reset to automatic", and live previews of the desktop (wide) and
 * phone (375 wide) crops with the text box area shaded. Face detection
 * (MediaPipe Tasks Vision, BlazeFace short range and full range, bundled in
 * js/vendor/mediapipe) runs in the editor's browser when a photo is picked
 * or changed; with several faces the focus is the middle of all of them.
 * See js/face-focus.js.
 *
 * Adapted from staff_directory 1.2.0 (StaffDirectoryFocus).
 *
 * Stored in the block configuration: focus_x, focus_y (0 to 100) and
 * focus_mode (auto, manual, none; '' when never set).
 */
final class MeckHeroFocus {

  /**
   * Font Awesome Free 6 solid icons (CC BY 4.0, Fonticons, Inc.), used inline
   * when the theme's Font Awesome library is missing: [width, height, path].
   */
  const ICONS = [
    'circle-check' => [512, 512, 'M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM369 209L241 337c-9.4 9.4-24.6 9.4-33.9 0l-64-64c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l47 47L335 175c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9z'],
    'circle-info' => [512, 512, 'M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zM216 336h24V272H216c-13.3 0-24-10.7-24-24s10.7-24 24-24h48c13.3 0 24 10.7 24 24v88h8c13.3 0 24 10.7 24 24s-10.7 24-24 24H216c-13.3 0-24-10.7-24-24s10.7-24 24-24zm40-208a32 32 0 1 1 0 64 32 32 0 1 1 0-64z'],
    'hand-pointer' => [448, 512, 'M128 40c0-22.1 17.9-40 40-40s40 17.9 40 40V188.2c8.5-7.6 19.7-12.2 32-12.2c20.6 0 38.2 13 45 31.2c8.8-9.3 21.2-15.2 35-15.2c25.3 0 46 19.5 47.9 44.3c8.5-7.7 19.8-12.3 32.1-12.3c26.5 0 48 21.5 48 48v48 16 48c0 70.7-57.3 128-128 128l-16 0H240l-.1 0h-5.2c-5 0-9.9-.3-14.7-1c-55.3-5.6-106.2-34-140-79L8 336c-13.3-17.7-9.7-42.7 8-56s42.7-9.7 56 8l56 74.7V40zM240 304c0-8.8-7.2-16-16-16s-16 7.2-16 16v96c0 8.8 7.2 16 16 16s16-7.2 16-16V304zm48-16c-8.8 0-16 7.2-16 16v96c0 8.8 7.2 16 16 16s16-7.2 16-16V304c0-8.8-7.2-16-16-16zm80 16c0-8.8-7.2-16-16-16s-16 7.2-16 16v96c0 8.8 7.2 16 16 16s16-7.2 16-16V304z'],
    'rotate-left' => [512, 512, 'M48.5 224H40c-13.3 0-24-10.7-24-24V72c0-9.7 5.8-18.5 14.8-22.2s19.3-1.7 26.2 5.2L98.6 96.6c87.6-86.5 228.7-86.2 315.8 1c87.5 87.5 87.5 229.3 0 316.8s-229.3 87.5-316.8 0c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0c62.5 62.5 163.8 62.5 226.3 0s62.5-163.8 0-226.3c-62.2-62.2-162.7-62.5-225.3-1L185 183c6.9 6.9 8.9 17.2 5.2 26.2s-12.5 14.8-22.2 14.8H48.5z'],
    'lock' => [448, 512, 'M144 144v48H304V144c0-44.2-35.8-80-80-80s-80 35.8-80 80zM80 192V144C80 64.5 144.5 0 224 0s144 64.5 144 144v48h16c35.3 0 64 28.7 64 64V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V256c0-35.3 28.7-64 64-64H80z'],
    'magnifying-glass' => [512, 512, 'M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z'],
    'circle-exclamation' => [512, 512, 'M256 512A256 256 0 1 0 256 0a256 256 0 1 0 0 512zm0-384c13.3 0 24 10.7 24 24V264c0 13.3-10.7 24-24 24s-24-10.7-24-24V152c0-13.3 10.7-24 24-24zM224 352a32 32 0 1 1 64 0 32 32 0 1 1 -64 0z'],
  ];


  /**
   * The focus used when there is none: the middle of the photo.
   */
  const DEFAULT_X = 50.0;
  const DEFAULT_Y = 50.0;

  /**
   * The status messages: state => [style, icon, text].
   *
   * "face" and "group" are the "auto" mode right after detection ("group"
   * text has @count); "auto" is shown when a saved block is reopened.
   */
  public static function messages(): array {
    return [
      'face' => ['ok', 'circle-check', (string) new TranslatableMarkup('Face found, focus set automatically.')],
      'group' => ['ok', 'circle-check', (string) new TranslatableMarkup('@count faces found, focus set on the middle of the group.')],
      'auto' => ['ok', 'circle-check', (string) new TranslatableMarkup('Focus was set automatically on the faces in this photo.')],
      'manual' => ['manual', 'hand-pointer', (string) new TranslatableMarkup('Focus set by hand.')],
      'none' => ['info', 'circle-info', (string) new TranslatableMarkup('No face found, focus is centered. Drag the dot to set focus.')],
      'legacy' => ['info', 'circle-info', (string) new TranslatableMarkup('Focus is centered. Drag the dot to set focus, or find faces automatically.')],
      'detect' => ['info', 'magnifying-glass', (string) new TranslatableMarkup('Looking for faces in this photo…')],
      'error' => ['info', 'circle-exclamation', (string) new TranslatableMarkup('Could not read this photo, focus is centered. Drag the dot to set focus.')],
    ];
  }

  /**
   * An icon: Meck Font Awesome (1.0.3), else the same icon as inline SVG.
   */
  public static function icon(string $name, bool $fa): string {
    if ($fa) {
      $markup = Icon::markup($name, 'solid', ['mh-ff__fa']);
      if ($markup !== '') {
        return $markup;
      }
    }
    [$w, $h, $d] = self::ICONS[$name] ?? self::ICONS['circle-info'];
    return '<svg class="mh-ff__svg" aria-hidden="true" focusable="false" viewBox="0 0 ' . $w . ' ' . $h . '" width="1em" height="1em"><path fill="currentColor" d="' . $d . '"/></svg>';
  }

  /**
   * Formats a percentage the way the JavaScript does (no trailing ".0").
   */
  public static function pct(float $n): string {
    return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
  }

  /**
   * A focus value (0 to 100, one decimal) or NULL.
   */
  public static function value(mixed $value): ?float {
    if (!is_numeric($value)) {
      return NULL;
    }
    $n = (float) $value;
    if (!is_finite($n)) {
      return NULL;
    }
    return round(max(0.0, min(100.0, $n)), 1);
  }

  /**
   * A focus mode: auto, manual, none or ''.
   */
  public static function mode(mixed $value): string {
    return is_string($value) && in_array($value, ['auto', 'manual', 'none'], TRUE) ? $value : '';
  }

  /**
   * The CSS object-position for stored focus values.
   */
  public static function objectPosition(mixed $x, mixed $y): string {
    $x = static::value($x);
    $y = static::value($y);
    if ($x === NULL || $y === NULL) {
      [$x, $y] = [self::DEFAULT_X, self::DEFAULT_Y];
    }
    return static::pct($x) . '% ' . static::pct($y) . '%';
  }

  /**
   * Builds the "Photo focus" fieldset.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The picked photo.
   * @param array $focus
   *   x, y and mode from the saved block.
   * @param array $parents
   *   The #parents where focus_x, focus_y and focus_mode are submitted.
   * @param string $key
   *   The picker's id (unique in the form).
   * @param array $input
   *   The submitted focus values (x, y, mode) when there are any.
   */
  public static function element(MediaInterface $media, array $focus, array $parents, string $key, array $input = []): array {
    $fa = MeckHeroTheme::fontAwesomeExists();
    $value = static function (string $part) use ($focus, $input): string {
      if (array_key_exists($part, $input) && is_scalar($input[$part])) {
        return (string) $input[$part];
      }
      $v = $focus[$part] ?? NULL;
      return $v === NULL ? '' : (string) $v;
    };
    $mode = $value('mode');
    $x = static::value($value('x'));
    $y = static::value($value('y'));
    if (!in_array($mode, ['auto', 'manual', 'none', 'detect'], TRUE)) {
      $mode = '';
    }
    if ($x === NULL || $y === NULL) {
      $x = self::DEFAULT_X;
      $y = self::DEFAULT_Y;
      if (in_array($mode, ['auto', 'manual'], TRUE)) {
        $mode = '';
      }
    }
    $state = $mode === '' ? 'legacy' : $mode;
    $messages = self::messages();
    [$style, $icon, $text] = $messages[$state];
    // The CSRF token is made here, not by the route processor: inside a form
    // (and its AJAX rebuilds) the processor's placeholder would stay in the
    // data attribute unreplaced.
    $url = strtok(Url::fromRoute('meck_hero.focus_image', ['media' => $media->id()])->toString(), '?')
      . '?token=' . \Drupal::csrfToken()->get('meck-hero/focus-image/' . $media->id());
    $module = \Drupal::service('extension.list.module')->getPath('meck_hero');
    $vendor = base_path() . $module . '/js/vendor/mediapipe';
    $id = $key . '-ff';
    $where = (string) new TranslatableMarkup('@x% from left, @y% from top', ['@x' => round($x), '@y' => round($y)]);
    $icons = [];
    foreach ($messages as [, $i]) {
      $icons[$i] = self::icon($i, $fa);
    }
    $icons['rotate-left'] = self::icon('rotate-left', $fa);
    $icons['lock'] = self::icon('lock', $fa);
    $position = self::pct($x) . '% ' . self::pct($y) . '%';

    $element = [
      '#type' => 'fieldset',
      '#title' => new TranslatableMarkup('Photo focus'),
      '#attributes' => [
        'class' => ['mh-ff'],
        'data-mh-ff' => $id,
        'data-src' => $url,
        'data-vendor' => $vendor,
        'data-x' => self::pct($x),
        'data-y' => self::pct($y),
        'data-mode' => $mode,
        'data-messages' => json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        'data-icons' => json_encode($icons, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        'data-where' => (string) new TranslatableMarkup('@x% from left, @y% from top'),
        'data-reset' => (string) new TranslatableMarkup('Reset to automatic'),
        'data-find' => (string) new TranslatableMarkup('Find faces automatically'),
      ],
      '#attached' => ['library' => ['meck_hero/face_focus']],
    ];
    if ($fa) {
      $element['#attached']['library'][] = Icon::LIBRARY;
    }
    $element['ui'] = [
      '#type' => 'inline_template',
      '#template' => '<div class="mh-ff__grid">
  <div class="mh-ff__stage-wrap"><div class="mh-ff__stage" data-mh-ff-stage><img class="mh-ff__img" src="{{ src }}" alt="{{ img_alt }}" data-mh-ff-img><div class="mh-ff__dot" data-mh-ff-dot tabindex="0" role="slider" aria-roledescription="{{ "focus point"|t }}" aria-label="{{ "Photo focus point"|t }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ xr }}" aria-valuetext="{{ where }}" aria-describedby="{{ id }}-help" style="left: {{ x }}%; top: {{ y }}%;"></div></div></div>
  <div class="mh-ff__side">
    <p class="mh-ff__status mh-ff__status--{{ style }}" role="status" aria-live="polite" data-mh-ff-status>{{ icon }}<span>{{ text }}</span></p>
    <p class="mh-ff__coords" data-mh-ff-coords>{{ "Focus:"|t }} {{ where }}</p>
    <button type="button" class="mh-ff__reset" data-mh-ff-reset{{ reset_hidden ? " hidden" }}>{{ reset_icon }}<span>{{ reset_text }}</span></button>
    <p class="mh-ff__help" id="{{ id }}-help">{{ "The dot marks what must stay in view when the photo is cropped. Drag it, or select it and use the arrow keys (Shift + arrow moves 10%)."|t }}</p>
    <p class="mh-ff__privacy">{{ lock }}<span>{{ "Face detection runs in your browser. The photo is not sent anywhere."|t }}</span></p>
  </div>
</div>
<div class="mh-ff__previews" aria-hidden="true">
  <figure class="mh-ff__pv mh-ff__pv--wide"><figcaption>{{ "Wide screen preview"|t }} <span>{{ "(desktop)"|t }}</span></figcaption><div class="mh-ff__frame" data-mh-ff-frame="wide"><img src="{{ src }}" alt="" data-mh-ff-pv style="object-position: {{ position }};"><div class="mh-ff__box" data-mh-ff-box="wide">{{ "Text box"|t }}</div></div></figure>
  <figure class="mh-ff__pv mh-ff__pv--phone"><figcaption>{{ "Phone preview"|t }}</figcaption><div class="mh-ff__frame mh-ff__frame--band" data-mh-ff-frame="phone"><img class="mh-ff__band-photo" src="{{ src }}" alt="" data-mh-ff-pv style="object-position: {{ position }};"><div class="mh-ff__band"><span class="mh-ff__band-title" data-mh-ff-band-title></span><span class="mh-ff__band-line"></span><span class="mh-ff__band-line"></span><span class="mh-ff__band-line mh-ff__band-line--short"></span><span class="mh-ff__band-btn" data-mh-ff-band-btn></span></div></div></figure>
</div>
<p class="mh-ff__note">{{ "Previews update as you move the dot. The shaded box shows about where the text box covers the photo on wide screens."|t }} {{ "Phones show the photo above the text."|t }}</p>',
      '#context' => [
        'src' => $url,
        'img_alt' => new TranslatableMarkup('Selected photo with focus point'),
        'id' => $id,
        'x' => self::pct($x),
        'y' => self::pct($y),
        'xr' => (string) round($x),
        'where' => $where,
        'position' => $position,
        'style' => $style,
        'icon' => Markup::create($icons[$icon]),
        'text' => $text,
        'reset_hidden' => !in_array($mode, ['manual', 'none', ''], TRUE),
        'reset_icon' => Markup::create($icons['rotate-left']),
        'reset_text' => $mode === '' ? new TranslatableMarkup('Find faces automatically') : new TranslatableMarkup('Reset to automatic'),
        'lock' => Markup::create($icons['lock']),
      ],
    ];
    foreach (['x', 'y', 'mode'] as $part) {
      $element[$part] = [
        '#type' => 'hidden',
        '#parents' => array_merge($parents, ['focus_' . $part]),
        '#default_value' => $part === 'mode' ? $mode : ($value($part) === '' ? '' : self::pct((float) $value($part))),
        '#attributes' => ['data-mh-ff-' . $part => $id],
      ];
    }
    return $element;
  }


  /**
   * The photo focus controls under a photo picked in the Meck media picker
   * ('#mmp_extra'). The block passes the saved focus as '#mh_focus'.
   */
  public static function pickerExtra(\Drupal\media\MediaInterface $media, array $element, \Drupal\Core\Form\FormStateInterface $form_state, string $key): array {
    $focus = is_array($element['#mh_focus'] ?? NULL) ? $element['#mh_focus'] : ['x' => NULL, 'y' => NULL, 'mode' => ''];
    $item_parents = array_slice($element['#parents'], 0, -1);
    $submitted = \Drupal\Component\Utility\NestedArray::getValue($form_state->getUserInput(), $item_parents);
    $input = [];
    foreach (['x', 'y', 'mode'] as $part) {
      if (is_array($submitted) && array_key_exists('focus_' . $part, $submitted)) {
        $input[$part] = $submitted['focus_' . $part];
      }
    }
    return static::element($media, $focus, $item_parents, $key, $input);
  }

  /**
   * Resets the photo focus after a pick or Remove in the Meck media picker
   * ('#mmp_changed'): a new photo runs face detection; no photo, no focus.
   */
  public static function pickerChanged(\Drupal\Core\Form\FormStateInterface $form_state, array $parents, string $event): void {
    $item_parents = array_slice($parents, 0, -1);
    $input = &$form_state->getUserInput();
    foreach (['x' => '', 'y' => '', 'mode' => $event === 'pick' ? 'detect' : ''] as $part => $value) {
      \Drupal\Component\Utility\NestedArray::setValue($input, array_merge($item_parents, ['focus_' . $part]), $value);
    }
  }

}
