<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\media\MediaInterface;
use Drupal\ravnur_live_stream\ButtonStyles;
use Drupal\ravnur_live_stream\RavnurUrl;
use Drupal\ravnur_live_stream\StreamData;
use Drupal\ravnur_live_stream\StreamStyles;
use Drupal\meck_component_base\Element\MediaPicker;

/**
 * Form element for one Ravnur live stream card.
 *
 * Shared by the Layout Builder block and the field widget. The pasted embed
 * link or iframe code is parsed with RavnurUrl; only the parts are kept.
 *
 * Usage:
 * @code
 * $form['stream'] = [
 *   '#type' => 'ravnur_live_stream',
 *   '#default_value' => $stream,
 *   '#required' => TRUE,
 *   // FALSE hides the heading fields (the block has its own heading form).
 *   '#rls_heading' => TRUE,
 * ];
 * @endcode
 */
#[FormElement('ravnur_live_stream')]
class LiveStream extends FormElementBase {

  /**
   * BOCC meeting agendas (Granicus Legistar), as linked from the Clerk page.
   */
  public const AGENDA_URL = 'https://mecklenburg.legistar.com/Calendar.aspx';

  /**
   * MeckTV's Spanish Board of County Commissioners live stream page.
   */
  public const ES_PAGE_URL = 'https://mecklenburg.ravnur.com/live/bocc-espanol';

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#rls_heading' => TRUE,
      '#default_value' => [],
      '#process' => [
        [static::class, 'processStream'],
      ],
      '#element_validate' => [
        [static::class, 'validateStream'],
      ],
      '#pre_render' => [
        [static::class, 'preRenderStream'],
      ],
      '#theme_wrappers' => ['fieldset'],
      '#attached' => ['library' => ['ravnur_live_stream/admin']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if ($input === FALSE) {
      return StreamData::normalize(is_array($element['#default_value'] ?? NULL) ? $element['#default_value'] : []);
    }
    return is_array($input) ? $input : [];
  }

  /**
   * Keeps "required" on the inputs, not on the wrapping fieldset.
   *
   * @param array<string, mixed> $element
   *   The element.
   *
   * @return array<string, mixed>
   *   The element.
   */
  public static function preRenderStream(array $element): array {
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
  public static function processStream(array &$element, FormStateInterface $form_state, array &$complete_form): array {
    $s = StreamData::normalize(is_array($element['#default_value'] ?? NULL) ? $element['#default_value'] : []);
    $required = !empty($element['#required']);
    $config = \Drupal::config('ravnur_live_stream.settings');
    $hosts = RavnurUrl::cleanHosts($config->get('allowed_hosts'));
    $element['#attributes']['class'][] = 'rls-form';
    if (empty($element['#title'])) {
      $element['#title'] = new TranslatableMarkup('Live stream');
    }
    $parents = $element['#parents'];
    $name = static function (array $keys) use ($parents): string {
      $all = array_merge($parents, $keys);
      $first = array_shift($all);
      return $first . ($all ? '[' . implode('][', $all) . ']' : '');
    };

    $element['url'] = [
      '#type' => 'textarea',
      '#title' => new TranslatableMarkup('Ravnur embed link or embed code'),
      '#default_value' => $s['host'] !== '' ? RavnurUrl::embedUrl($s['host'], $s['kind'], $s['stream_id']) : '',
      '#rows' => 2,
      '#resizable' => 'vertical',
      '#required' => $required,
      '#description' => new TranslatableMarkup('Paste the embed link or the whole iframe code from Ravnur. For example: https://mecklenburg-embed.ravnur.com/embed/live/ny1WRe. Allowed hosts: @hosts.', ['@hosts' => implode(', ', $hosts) ?: '-']),
      '#attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
    ];
    $element['title'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Video title'),
      '#default_value' => $s['title'],
      '#maxlength' => StreamData::TITLE_MAX,
      '#required' => $required,
      '#description' => new TranslatableMarkup('Names the player and the Play button for screen readers. For example: “MeckTV: County programming and live Board of County Commissioners meetings”.'),
    ];

    $element['card'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Card text and layout'),
      '#open' => TRUE,
    ];
    if (!empty($element['#rls_heading'])) {
      $element['card']['heading'] = [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Heading'),
        '#default_value' => $s['heading'],
        '#maxlength' => StreamData::TITLE_MAX,
        '#description' => new TranslatableMarkup('For example: “Watch MeckTV”. Leave empty for no heading.'),
        '#parents' => array_merge($parents, ['heading']),
      ];
      $element['card']['heading_level'] = [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Heading level'),
        '#options' => StreamData::headingLevels(),
        '#default_value' => $s['heading_level'],
        '#description' => new TranslatableMarkup('Pick the level that fits the page outline, not the size you want. For example: H2 under the page title.'),
        '#parents' => array_merge($parents, ['heading_level']),
      ];
    }
    $element['card']['description'] = [
      '#type' => 'textarea',
      '#title' => new TranslatableMarkup('Description'),
      '#default_value' => $s['description'],
      '#rows' => 3,
      '#maxlength' => StreamData::TEXT_MAX,
      '#description' => new TranslatableMarkup('Plain text. A blank line starts a new paragraph.'),
      '#parents' => array_merge($parents, ['description']),
    ];
    $element['card']['badge'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Badge'),
      '#options' => StreamData::badgeOptions(),
      '#default_value' => $s['badge'],
      '#description' => new TranslatableMarkup('A text label above the heading. Use “LIVE” only while a meeting is live; for a status that changes by itself, turn on automatic live status under Advanced.'),
      '#parents' => array_merge($parents, ['badge']),
    ];
    $element['card']['badge_text'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Custom badge text'),
      '#default_value' => $s['badge_text'],
      '#maxlength' => StreamData::BADGE_MAX,
      '#parents' => array_merge($parents, ['badge_text']),
      '#states' => [
        'visible' => [':input[name="' . $name(['badge']) . '"]' => ['value' => 'custom']],
      ],
    ];
    $element['card']['schedule'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Schedule or next meeting (optional)'),
      '#default_value' => $s['schedule'],
      '#maxlength' => StreamData::TITLE_MAX,
      '#description' => new TranslatableMarkup('For example: “Next BOCC meeting: 6 p.m. Tuesday, Nov. 4, 2026”.'),
      '#parents' => array_merge($parents, ['schedule']),
    ];
    $element['card']['layout'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Layout'),
      '#options' => StreamData::layoutOptions(),
      '#default_value' => $s['layout'],
      '#description' => new TranslatableMarkup('Side-by-side layouts stack (text first) when the column is narrower than about 640 pixels.'),
      '#parents' => array_merge($parents, ['layout']),
    ];
    $element['card']['style'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Background'),
      '#options' => StreamStyles::options(),
      '#default_value' => StreamStyles::key($s['style']),
      '#description' => new TranslatableMarkup('Meck palette colors, each with at least 4.5:1 text contrast.'),
      '#parents' => array_merge($parents, ['style']),
    ];
    // 1.3.12: the card colors use the MeckNC Colors picker, one per colored
    // part (background, text, accent bar). Each opens on the color the card
    // shows today, so saving without a change keeps its look.
    if (ComponentColors::available()) {
      $style_key = StreamStyles::key($s['style']);
      $element['card']['style'] = [
        '#type' => 'meck_color_picker',
        '#title' => new TranslatableMarkup('Background'),
        '#refs' => array_keys(StreamStyles::backgroundRefs()),
        '#shades' => FALSE,
        '#empty_option' => new TranslatableMarkup('None (page colors)'),
        '#default_value' => (string) (ComponentColors::COLORS[$style_key]['ref'] ?? (ComponentColors::isRef($style_key) ? $style_key : '')),
        '#description' => new TranslatableMarkup('The card background. Light backgrounds use dark text, dark ones white text.'),
        '#parents' => array_merge($parents, ['style']),
      ];
      $element['card']['text_color'] = [
        '#type' => 'meck_color_picker',
        '#title' => new TranslatableMarkup('Text color'),
        '#refs' => StreamStyles::TEXT_REFS,
        '#shades' => FALSE,
        '#empty_option' => new TranslatableMarkup('Card style colors (dark text, purple heading, blue links on light backgrounds; white on dark ones)'),
        '#default_value' => $s['text_color'] ?: StreamStyles::defaultText($style_key),
        '#description' => new TranslatableMarkup('Used for the text, heading and links. It needs at least 4.5:1 contrast on the background.'),
        '#parents' => array_merge($parents, ['text_color']),
      ];
      $element['card']['accent_color'] = [
        '#type' => 'meck_color_picker',
        '#title' => new TranslatableMarkup('Accent bar color'),
        '#refs' => StreamStyles::accentRefs(),
        '#shades' => FALSE,
        '#empty_option' => FALSE,
        '#default_value' => $s['accent_color'] ?: StreamStyles::defaultAccent($style_key),
        '#description' => new TranslatableMarkup('The bar beside the heading when the heading Highlight is None. It needs at least 3:1 contrast on the background.'),
        '#parents' => array_merge($parents, ['accent_color']),
      ];
    }

    $element['card']['corners'] = [
      '#type' => 'radios',
      '#title' => new TranslatableMarkup('Corner style'),
      '#options' => StreamData::cornerOptions(),
      '#default_value' => $s['corners'],
      '#description' => new TranslatableMarkup('Corners of the video player and poster. Rounded (12 pixels) is the default.'),
      '#parents' => array_merge($parents, ['corners']),
    ];

    // Poster image.
    $element['poster'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Poster image'),
      '#open' => $s['poster_uuid'] !== '',
    ];
    $bundles = static::posterBundles();
    $media = static::loadMedia($s['poster_uuid']);
    $poster_description = new TranslatableMarkup('An image shown behind the Play button. It is decorative: the button names the stream. Leave empty for a styled placeholder with the title.');
    if (!$bundles) {
      $element['poster']['media'] = [
        '#type' => 'item',
        '#markup' => new TranslatableMarkup('No image media types are available, so the styled placeholder is used.'),
      ];
    }
    elseif (MediaPicker::available()) {
      // The Meck component image picker, opening on Acquia DAM (CLAUDE.md).
      $element['poster']['media'] = [
        '#type' => 'meck_media_picker',
        '#title' => new TranslatableMarkup('Poster image'),
        '#description' => $poster_description . ' ' . MediaPicker::chooseHelp($bundles, TRUE),
        '#allowed_bundles' => $bundles,
        '#media_kind' => 'image',
        '#dam_default' => TRUE,
        '#meck_media_picker' => TRUE,
        '#default_value' => $media?->id(),
        '#parents' => array_merge($parents, ['poster']),
      ];
    }
    elseif (\Drupal::service('plugin.manager.element_info')->hasDefinition('media_library')) {
      // Media Library element from the media_library_form_element module.
      $element['poster']['media'] = [
        '#type' => 'media_library',
        '#title' => new TranslatableMarkup('Poster media'),
        '#allowed_bundles' => $bundles,
        '#cardinality' => 1,
        '#default_value' => $media ? (string) $media->id() : NULL,
        '#description' => $poster_description,
        '#parents' => array_merge($parents, ['poster']),
      ];
    }
    else {
      $element['poster']['media'] = [
        '#type' => 'entity_autocomplete',
        '#title' => new TranslatableMarkup('Poster media'),
        '#target_type' => 'media',
        '#selection_handler' => 'default:media',
        '#selection_settings' => ['target_bundles' => array_combine($bundles, $bundles)],
        '#default_value' => $media,
        '#description' => $poster_description . ' ' . new TranslatableMarkup('Start typing the media name.'),
        '#parents' => array_merge($parents, ['poster']),
      ];
    }

    // Buttons.
    $element['buttons'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Buttons'),
      '#open' => FALSE,
    ];
    // 1.5.0: an explicit on/off for the main button.
    $element['buttons']['past_show'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show the main button (for example "Watch Past BOCC Meetings")'),
      '#default_value' => $s['past_show'],
      '#description' => new TranslatableMarkup('Turn off for players that are not about Board meetings, such as a park or MeckTV channel.'),
      '#parents' => array_merge($parents, ['past_show']),
    ];
    $show_parents = array_merge($parents, ['past_show']);
    $show_name = array_shift($show_parents) . ($show_parents ? '[' . implode('][', $show_parents) . ']' : '');
    $visible = ['visible' => [':input[name="' . $show_name . '"]' => ['checked' => TRUE]]];
    $element['buttons']['past_label'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Main button text'),
      '#default_value' => $s['past_label'],
      '#maxlength' => StreamData::SHORT_MAX,
      '#description' => new TranslatableMarkup('For example "Watch Past BOCC Meetings". Leave empty for no main button.'),
      '#parents' => array_merge($parents, ['past_label']),
      '#states' => $visible,
    ];
    $element['buttons']['past_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Main button link'),
      '#default_value' => $s['past_url'],
      '#maxlength' => 2048,
      '#placeholder' => (string) $config->get('past_meetings_url'),
      '#description' => new TranslatableMarkup('Leave empty to use the site default (@url).', ['@url' => (string) $config->get('past_meetings_url')]),
      '#parents' => array_merge($parents, ['past_url']),
      '#states' => $visible,
    ];
    self::buttonStyleElements($element, $s, $parents, 'past', new TranslatableMarkup('Main button'));
    $element['buttons']['player_page_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Watch page link'),
      '#default_value' => $s['player_page_url'],
      '#maxlength' => 2048,
      '#placeholder' => (string) $config->get('player_page_url'),
      '#description' => new TranslatableMarkup('The Ravnur page for this stream, used when JavaScript is off and on the printed page. Leave empty to use the site default (@url).', ['@url' => (string) $config->get('player_page_url')]),
      '#parents' => array_merge($parents, ['player_page_url']),
    ];
    $element['buttons']['agenda_label'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Agenda button text'),
      '#default_value' => $s['agenda_label'],
      '#maxlength' => StreamData::SHORT_MAX,
      '#placeholder' => (string) new TranslatableMarkup('Meeting agendas'),
      '#description' => new TranslatableMarkup('For example: “Meeting agendas” or “Agendas and minutes”.'),
      '#parents' => array_merge($parents, ['agenda_label']),
    ];
    $element['buttons']['agenda_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Agenda link (optional)'),
      '#default_value' => $s['agenda_url'],
      '#maxlength' => 2048,
      '#placeholder' => self::AGENDA_URL,
      '#description' => new TranslatableMarkup('The button appears only when a link is entered, and only while Live if automatic live status is on. For example: @url.', ['@url' => self::AGENDA_URL]),
      '#parents' => array_merge($parents, ['agenda_url']),
    ];
    self::buttonStyleElements($element, $s, $parents, 'agenda', new TranslatableMarkup('Agenda button'));
    // 1.3.3: "Ver en español" (replaces the English | Español switch).
    $element['buttons']['es_player_page_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Spanish live stream page (optional)'),
      '#default_value' => $s['es_player_page_url'],
      '#maxlength' => 2048,
      '#placeholder' => self::ES_PAGE_URL,
      '#description' => new TranslatableMarkup('Adds a “Ver en español” button that opens this page in a new window. With automatic live status on, it shows only while Live. For example: @url.', ['@url' => self::ES_PAGE_URL]),
      '#parents' => array_merge($parents, ['es_player_page_url']),
    ];
    $element['buttons']['play_color'] = self::colorPicker([
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Play button color'),
      '#options' => ButtonStyles::colorOptions(),
      '#default_value' => $s['play_color'],
      '#description' => new TranslatableMarkup('Color of the Play button on the video. Text is white or dark, whichever is easier to read.'),
      '#parents' => array_merge($parents, ['play_color']),
    ]);

    // Accessibility.
    $element['a11y'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Accessibility'),
      '#open' => TRUE,
    ];
    $element['a11y']['captions_live'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Live captions are provided'),
      '#default_value' => $s['captions_live'],
      '#description' => new TranslatableMarkup('Tick only when live meetings have real-time captions in the Ravnur player. Ticked by default because MeckTV and Board meeting streams are captioned.'),
      '#parents' => array_merge($parents, ['captions_live']),
    ];
    $element['a11y']['captions_warning'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['rls-form__warning']],
      '#states' => [
        'visible' => [':input[name="' . $name(['captions_live']) . '"]' => ['checked' => FALSE]],
      ],
      'text' => [
        '#markup' => '<p><strong>' . new TranslatableMarkup('Warning: live captions not confirmed.') . '</strong> ' . new TranslatableMarkup('Live meetings without real-time captions fail WCAG 1.2.4. Editors see this warning on the Layout Builder preview until the box is ticked.') . '</p>',
      ],
    ];
    $element['a11y']['cc_badge'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show a “CC Captions available” badge on the poster'),
      '#default_value' => $s['cc_badge'],
      '#description' => new TranslatableMarkup('A “CC Captions available” text badge on the poster, shown only when “Live captions are provided” is ticked. It goes away while the player is loaded.'),
      '#parents' => array_merge($parents, ['cc_badge']),
    ];
    $element['a11y']['text_alt_label'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Text alternative link text (optional)'),
      '#default_value' => $s['text_alt_label'],
      '#maxlength' => StreamData::SHORT_MAX,
      '#placeholder' => (string) new TranslatableMarkup('Agenda, minutes and transcript'),
      '#parents' => array_merge($parents, ['text_alt_label']),
    ];
    $element['a11y']['text_alt_url'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Text alternative link (optional)'),
      '#default_value' => $s['text_alt_url'],
      '#maxlength' => 2048,
      '#description' => new TranslatableMarkup('A page or document with the agenda, minutes or transcript, shown as a text link below the player. For example: /bocc/minutes.'),
      '#parents' => array_merge($parents, ['text_alt_url']),
    ];
    // Automatic live status (1.3.0, prototype).
    $element['live'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Advanced: automatic live status (test feature)'),
      '#open' => FALSE,
      '#weight' => 90,
    ];
    $element['live']['live_status'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show “Live” or “Recorded” automatically'),
      '#default_value' => $s['live_status'],
      '#description' => new TranslatableMarkup('Off by default. Every 60 seconds the page checks whether the channel below has a live event and shows “Live” or “Recorded”. While this is on, the agenda and Spanish buttons show only during Live, and the manual badge is hidden.'),
      '#parents' => array_merge($parents, ['live_status']),
    ];
    $site_channel = StreamData::channel((string) $config->get('status_channel')) ?: StreamData::DEFAULT_STATUS_CHANNEL;
    $element['live']['status_channel'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Channel to watch for Live (optional)'),
      '#default_value' => $s['status_channel'],
      '#maxlength' => 2048,
      '#size' => 30,
      '#placeholder' => $site_channel,
      '#description' => new TranslatableMarkup('Leave empty to use the site setting (now @id). For example: WRkqyx, or a Ravnur link ending in /embed/live/{id}.', ['@id' => $site_channel]),
      '#attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
      '#states' => [
        'visible' => [':input[name="' . $name(['live_status']) . '"]' => ['checked' => TRUE]],
      ],
      '#parents' => array_merge($parents, ['status_channel']),
    ];

    // Player options (grouped and labeled like Responsive YouTube's
    // "Player options"). 1.3.3: Pop out and Theater mode were replaced by
    // "Where the stream plays".
    $element['player'] = [
      '#type' => 'details',
      '#title' => new TranslatableMarkup('Player options'),
      '#open' => $s['player'] !== 'inline',
    ];
    $element['player']['player'] = [
      '#type' => 'radios',
      '#title' => new TranslatableMarkup('Where the stream plays'),
      '#options' => StreamData::playerOptions(),
      '#default_value' => $s['player'],
      '#description' => new TranslatableMarkup('In place: the player replaces the poster in the card. Overlay window: Play opens a large window over the page; Close or Escape returns to Play.'),
      '#parents' => array_merge($parents, ['player']),
    ];
    self::buttonStyleElements($element, $s, $parents, 'close', new TranslatableMarkup('Overlay Close button'), 'player');
    $element['player']['close_look']['#states'] = [
      'visible' => [':input[name="' . $name(['player']) . '"]' => ['value' => 'dialog']],
    ];
    $element['player']['close_look']['close_color']['#description'] = new TranslatableMarkup('The overlay window is dark, so the default is “Primary on dark background”.');

    $element['player']['allowfullscreen'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show the full-screen button'),
      '#default_value' => $s['allowfullscreen'],
      '#parents' => array_merge($parents, ['allowfullscreen']),
    ];
    $element['player']['countdown'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Show the countdown before a scheduled live event'),
      '#default_value' => $s['countdown'],
      '#description' => new TranslatableMarkup('Live channels and events only.'),
      '#parents' => array_merge($parents, ['countdown']),
    ];
    $element['player']['skip_link'] = [
      '#type' => 'checkbox',
      '#title' => new TranslatableMarkup('Add a “Skip past live stream player” link'),
      '#default_value' => $s['skip_link'],
      '#description' => new TranslatableMarkup('Lets keyboard users jump over the player’s controls.'),
      '#parents' => array_merge($parents, ['skip_link']),
    ];
    // 1.4.1: "Try to start with sound" and "Start playing automatically,
    // muted" were removed. Play always starts the player with sound, and
    // only when the visitor presses it.
    $element['player']['sound_note'] = [
      '#type' => 'item',
      '#markup' => new TranslatableMarkup('Nothing plays until a visitor presses Play; Play starts the player with sound. Side by side, the card keeps the player at least 640px wide, so Ravnur shows its volume button.'),
    ];
    return $element;
  }

  /**
   * Validates the stream and sets the normalized value.
   *
   * @param array<string, mixed> $element
   *   The element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array<string, mixed> $complete_form
   *   The complete form.
   */
  public static function validateStream(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $input = $form_state->getValue($element['#parents']);
    $input = is_array($input) ? $input : [];
    $url = trim((string) ($input['url'] ?? ''));
    $title = trim((string) ($input['title'] ?? ''));
    $hosts = RavnurUrl::cleanHosts(\Drupal::config('ravnur_live_stream.settings')->get('allowed_hosts'));

    $parsed = NULL;
    if ($url !== '') {
      $parsed = RavnurUrl::parse($url, $hosts);
      if (!$parsed) {
        $form_state->setError($element['url'], new TranslatableMarkup('%field must be a Ravnur embed link or iframe code from an allowed host (@hosts), with a path like /embed/live/…, /embed/live/event/… or /embed/media/….', [
          '%field' => $element['url']['#title'],
          '@hosts' => implode(', ', $hosts) ?: '-',
        ]));
      }
      if ($title === '') {
        $form_state->setError($element['title'], new TranslatableMarkup('%field is required so screen reader users know what the player is.', ['%field' => $element['title']['#title']]));
      }
    }
    elseif ($title !== '') {
      $form_state->setError($element['url'], new TranslatableMarkup('%field is required.', ['%field' => $element['url']['#title']]));
    }
    $channel = trim((string) ($input['status_channel'] ?? ''));
    if ($channel !== '' && StreamData::channel($channel) === '') {
      $form_state->setError($element['live']['status_channel'], new TranslatableMarkup('%field must be a Ravnur channel id (letters, numbers, - and _), or a link ending in /embed/live/{id}.', ['%field' => $element['live']['status_channel']['#title']]));
    }
    $links = [
      'es_player_page_url' => ['buttons', 'es_player_page_url'],
      'past_url' => ['buttons', 'past_url'],
      'player_page_url' => ['buttons', 'player_page_url'],
      'agenda_url' => ['buttons', 'agenda_url'],
      'text_alt_url' => ['a11y', 'text_alt_url'],
    ];
    foreach ($links as $key => $path) {
      $link = trim((string) ($input[$key] ?? ''));
      if ($link !== '' && StreamData::safeLink($link) === '') {
        $child = $element[$path[0]][$path[1]];
        $form_state->setError($child, new TranslatableMarkup('%field must start with https://, http:// or / (a page on this site), or be a node link such as entity:node/123. javascript: and data: links are not allowed.', ['%field' => $child['#title']]));
      }
    }
    if (($input['badge'] ?? '') === 'custom' && trim((string) ($input['badge_text'] ?? '')) === '') {
      $form_state->setError($element['card']['badge_text'], new TranslatableMarkup('Enter the custom badge text, or choose another badge.'));
    }

    $poster_uuid = '';
    $poster = $input['poster'] ?? NULL;
    if (is_array($poster)) {
      $poster = $poster['target_id'] ?? reset($poster);
    }
    $poster_id = preg_replace('/^media:/', '', (string) $poster);
    if (str_contains($poster_id, ',')) {
      // The media_library element returns a comma-separated list of ids.
      $poster_id = explode(',', $poster_id)[0];
    }
    if ($poster_id !== '' && ctype_digit($poster_id)) {
      $media = \Drupal::entityTypeManager()->getStorage('media')->load($poster_id);
      if ($media instanceof MediaInterface && in_array($media->bundle(), static::posterBundles(), TRUE)) {
        $poster_uuid = (string) $media->uuid();
      }
      elseif (isset($element['poster']['media'])) {
        $form_state->setError($element['poster']['media'], new TranslatableMarkup('Choose an image media item for the poster.'));
      }
    }

    // 1.3.12: a chosen text or accent color must be readable on the chosen
    // background. The pickers open on the card style's own colors; when the
    // background changes and those were left as they were, they follow the
    // new background's colors instead.
    $style_key = StreamStyles::key((string) ($input['style'] ?? ''));
    $old = StreamData::normalize(is_array($element['#default_value'] ?? NULL) ? $element['#default_value'] : []);
    if ($old['style'] !== $style_key) {
      $shown_colors = [
        'text_color' => StreamStyles::defaultText($old['style']),
        'accent_color' => StreamStyles::defaultAccent($old['style']),
      ];
      foreach ($shown_colors as $field => $shown) {
        if ($old[$field] === '' && (string) ($input[$field] ?? '') === $shown) {
          $input[$field] = '';
        }
      }
    }
    $text = (string) ($input['text_color'] ?? '');
    if (isset($element['card']['text_color']) && $text !== '' && ($ratio = StreamStyles::textFailure($text, $style_key)) !== NULL) {
      $form_state->setError($element['card']['text_color'], new TranslatableMarkup('%field: this text color is only @ratio:1 on the background; pick one with at least 4.5:1.', [
        '%field' => $element['card']['text_color']['#title'],
        '@ratio' => sprintf('%.2f', floor($ratio * 100) / 100),
      ]));
    }
    $accent = (string) ($input['accent_color'] ?? '');
    if (isset($element['card']['accent_color']) && $accent !== '' && ($ratio = StreamStyles::accentFailure($accent, $style_key)) !== NULL) {
      $form_state->setError($element['card']['accent_color'], new TranslatableMarkup('%field: this accent color is only @ratio:1 on the background; pick one with at least 3:1.', [
        '%field' => $element['card']['accent_color']['#title'],
        '@ratio' => sprintf('%.2f', floor($ratio * 100) / 100),
      ]));
    }

    $value = StreamData::normalize([
      'host' => $parsed['host'] ?? '',
      'kind' => $parsed['kind'] ?? '',
      'stream_id' => $parsed['id'] ?? '',
      'title' => $title,
      'poster_uuid' => $poster_uuid,
    ] + $input);
    $form_state->setValueForElement($element, $value);
  }

  /**
   * Image media types that may be used as a poster.
   *
   * @return string[]
   *   Media type ids that exist on this site.
   */
  public static function posterBundles(): array {
    if (!\Drupal::moduleHandler()->moduleExists('media')) {
      return [];
    }
    $wanted = (array) (\Drupal::config('ravnur_live_stream.settings')->get('poster_media_types') ?? []);
    $types = \Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple();
    return array_values(array_filter(array_map('strval', $wanted), static fn (string $id): bool => isset($types[$id])));
  }

  /**
   * Loads a poster media item by UUID.
   */
  public static function loadMedia(string $uuid): ?MediaInterface {
    if ($uuid === '' || !\Drupal::moduleHandler()->moduleExists('media')) {
      return NULL;
    }
    $media = \Drupal::service('entity.repository')->loadEntityByUuid('media', $uuid);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * Adds "Button style" and "Button color" selects for one button.
   *
   * @param array<string, mixed> $element
   *   The element.
   * @param array<string, mixed> $s
   *   Normalized values.
   * @param array<int, string> $parents
   *   Value parents.
   * @param string $button
   *   A StreamData::BUTTONS key.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   The button name.
   * @param string $group
   *   The details element the selects go in.
   */
  protected static function buttonStyleElements(array &$element, array $s, array $parents, string $button, TranslatableMarkup $label, string $group = 'buttons'): void {
    $element[$group][$button . '_look'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['rls-form__button-look', 'container-inline']],
    ];
    $element[$group][$button . '_look'][$button . '_style'] = [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('@button style', ['@button' => $label]),
      '#options' => ButtonStyles::styleOptions(),
      '#default_value' => $s[$button . '_style'],
      '#parents' => array_merge($parents, [$button . '_style']),
    ];
    $element[$group][$button . '_look'][$button . '_color'] = self::colorPicker([
      '#type' => 'select',
      '#title' => new TranslatableMarkup('@button color', ['@button' => $label]),
      '#options' => ButtonStyles::colorOptions(),
      '#default_value' => $s[$button . '_color'],
      '#description' => new TranslatableMarkup('Text is white or dark, whichever is easier to read; colors that cannot reach 4.5:1 are not listed.'),
      '#parents' => array_merge($parents, [$button . '_color']),
    ]);
  }

  /**
   * The MeckNC Colors picker for a button color select (1.3.11).
   *
   * Any palette color with readable button text is offered (saved as the
   * theme name, or as a palette ref for the other palette colors). Without
   * meck_colors the select is returned unchanged.
   */
  protected static function colorPicker(array $select): array {
    $keep = array_flip(['#title', '#description', '#parents']);
    $picker = ComponentColors::element('button', $select['#default_value'] ?? '', array_intersect_key($select, $keep));
    return $picker ?? $select;
  }

}
