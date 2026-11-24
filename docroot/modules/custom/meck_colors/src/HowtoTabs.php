<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The folded "Watch how-to video" panel on each MeckNC Colors tab.
 *
 * Added in meck_colors 1.1.1.
 *
 * Each tab has its own video in howto/: meck_colors_<tab>.mp4, with
 * captions in meck_colors_<tab>.vtt and the transcript in
 * meck_colors_<tab>.txt. The panel
 * is a core details element (folded shut by default): directions, then the
 * shared meck_component_base player (theme hook meck_howto_video, library
 * meck_component_base/howto, the same button and dialog as the component
 * forms), then an "Open video in a new window" link. No new player code;
 * js/howto-tab.js only keeps the summary's aria-expanded in step.
 * The panel is left out when the tab's .mp4 is missing.
 */
final class HowtoTabs {

  /**
   * Folder inside this module that holds the files.
   */
  public const DIR = 'howto';

  /**
   * Form ID => tab key.
   */
  public const FORMS = [
    'meck_colors_overview' => 'colors',
    'meck_colors_picker_preview' => 'picker',
    'meck_colors_settings' => 'overrides',
    'meck_colors_export' => 'export',
    'meck_colors_import' => 'import',
  ];

  /**
   * Tab key => [tab label, video length in minutes (rounded), directions].
   */
  public const TABS = [
    'colors' => [
      'Colors',
      1,
      'See every color group and its colors, add a group or a color, change the order, hide a color, and choose the site default group.',
    ],
    'picker' => [
      'Picker preview',
      1,
      'Try the color picker that component forms use: open it, choose a color or one of its shades, and save the pick. Nothing on this tab is saved to the site.',
    ],
    'tokens' => [
      'Tokens',
      1,
      'Find the CSS token for any color: the site layer, each group’s semantic map, and the core palette with every shade.',
    ],
    'overrides' => [
      'Site token overrides',
      1,
      'Change one role, such as Primary or Link, for this site only, without changing the color group.',
    ],
    'export' => [
      'Export',
      1,
      'Download every color group, color and setting as one JSON file, as a backup or to copy them to another site.',
    ],
    'import' => [
      'Import',
      1,
      'Bring in a JSON file from the Export tab, check the preview, and apply it only when it looks right.',
    ],
  ];

  /**
   * Files for one tab's video, or NULL when the .mp4 is missing.
   *
   * @return array{video: string, captions: ?string, transcript: string[]}|null
   *   Root-relative URLs with a cache-busting query, and the transcript
   *   paragraphs.
   */
  public static function files(string $tab): ?array {
    if (!isset(self::TABS[$tab])) {
      return NULL;
    }
    try {
      $path = \Drupal::moduleHandler()->getModule('meck_colors')->getPath() . '/' . self::DIR . '/meck_colors_' . $tab;
    }
    catch (\Throwable) {
      return NULL;
    }
    $root = \Drupal::root() . '/';
    if (!is_file($root . $path . '.mp4')) {
      return NULL;
    }
    $url = static function (string $file) use ($root): string {
      return \Drupal::service('file_url_generator')->generateString($file) . '?v=' . filemtime($root . $file);
    };
    $paragraphs = [];
    if (is_file($root . $path . '.txt')) {
      $text = trim((string) file_get_contents($root . $path . '.txt'));
      $parts = preg_split('/\R\s*\R/', $text) ?: [];
      $paragraphs = array_values(array_filter(array_map('trim', $parts), 'strlen'));
    }
    return [
      'video' => $url($path . '.mp4'),
      'captions' => is_file($root . $path . '.vtt') ? $url($path . '.vtt') : NULL,
      'transcript' => $paragraphs,
    ];
  }

  /**
   * The folded panel for one tab, or [] when there is no video.
   */
  public static function build(string $tab): array {
    $files = self::files($tab);
    if ($files === NULL) {
      return [];
    }
    [$label, $minutes, $directions] = self::TABS[$tab];
    // phpcs:disable Drupal.Semantics.FunctionT.NotLiteralString
    $label = new TranslatableMarkup($label);
    $directions = new TranslatableMarkup($directions);
    // phpcs:enable
    $id = Html::getUniqueId('meck-howto-meck_colors-' . $tab);
    return [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Watch how-to video: @tab tab (@min min)', [
        '@tab' => $label,
        '@min' => $minutes,
      ]),
      '#open' => FALSE,
      '#weight' => -1000,
      '#attributes' => ['class' => ['meck-howto-tab']],
      '#attached' => ['library' => ['meck_colors/howto_tab']],
      'directions' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $directions,
      ],
      'player' => [
        '#theme' => 'meck_howto_video',
        '#id' => $id,
        '#module' => 'meck_colors',
        '#component' => (string) new TranslatableMarkup('@module, @tab tab', [
          '@module' => 'MeckNC Colors',
          '@tab' => $label,
        ]),
        '#video' => $files['video'],
        '#captions' => $files['captions'],
        '#transcript' => $files['transcript'],
        '#attached' => ['library' => ['meck_component_base/howto']],
      ],
      'window' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        'link' => [
          '#type' => 'html_tag',
          '#tag' => 'a',
          '#value' => new TranslatableMarkup('Open video in a new window'),
          '#attributes' => [
            'href' => $files['video'],
            'target' => '_blank',
            'rel' => 'noopener',
          ],
        ],
      ],
      '#cache' => ['max-age' => 0],
    ];
  }

}
