<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery\Plugin\Block;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\AnnounceCommand;
use Drupal\Core\Ajax\FocusFirstCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
use Drupal\responsive_youtube_gallery\YouTubeData;
use Drupal\responsive_youtube_gallery\YouTubeUrl;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\responsive_youtube_gallery\ApDate;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\Element\MediaPicker;

/**
 * A gallery of YouTube videos entered in the block form, or a playlist.
 *
 * For Layout Builder and the block layout; no content field or media type
 * needed. Videos are stored as links with a title, so the configuration can
 * be exported. An optional poster is an existing image media item (by UUID).
 * Since 1.4.0 the source can be a YouTube playlist (read with the site's
 * YouTube Data API key, cached), and length and the CC badge come from
 * YouTube when a key is set.
 *
 * @phpstan-consistent-constructor
 */
#[Block(
  id: 'responsive_youtube_gallery',
  admin_label: new TranslatableMarkup('Responsive YouTube gallery'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
class ResponsiveYouTubeGalleryBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * The id of the wrapper around the video rows (one block form at a time).
   */
  private const WRAPPER = 'ryg-videos-wrapper';

  /**
   * The id of the wrapper around the playlist status and table.
   */
  private const PLAYLIST_WRAPPER = 'ryg-playlist-wrapper';

  /**
   * CC badge modes.
   */
  public const CC_MODES = ['auto', 'show', 'hide'];

  /**
   * Constructs the block.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected EntityRepositoryInterface $entityRepository,
    protected ElementInfoManagerInterface $elementInfo,
    protected VideoGalleryBuilder $galleryBuilder,
    protected YouTubeData $youtubeData,
    protected AccountInterface $currentUser,
    protected DateFormatterInterface $dateFormatter,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity.repository'),
      $container->get('plugin.manager.element_info'),
      $container->get(VideoGalleryBuilder::class),
      $container->get(YouTubeData::class),
      $container->get('current_user'),
      $container->get('date.formatter'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      'source' => 'videos',
      'videos' => [],
      'playlist' => [
        'id' => '',
        'max' => 12,
        'refresh' => 21600,
        'videos' => [],
      ],
      'gallery_key' => '',
      'gallery' => VideoGalleryBuilder::defaultSettings(),
      ...Heading::defaults(),
    ] + parent::defaultConfiguration();
  }

  /**
   * Returns the configured videos.
   *
   * @return array<int, array{url: string, title: string, description: string, captions_verified: bool, transcript_url: string, poster_uuid: string, cc: string}>
   *   Videos in display order.
   */
  protected function videos(): array {
    $videos = [];
    foreach ((array) ($this->configuration['videos'] ?? []) as $video) {
      if (!is_array($video) || trim((string) ($video['url'] ?? '')) === '') {
        continue;
      }
      $videos[] = [
        'url' => (string) $video['url'],
        'title' => (string) ($video['title'] ?? ''),
        'description' => (string) ($video['description'] ?? ''),
        'captions_verified' => (bool) ($video['captions_verified'] ?? FALSE),
        'transcript_url' => (string) ($video['transcript_url'] ?? ''),
        'poster_uuid' => (string) ($video['poster_uuid'] ?? ''),
        'cc' => static::ccMode($video['cc'] ?? 'auto'),
      ];
    }
    return $videos;
  }

  /**
   * A valid CC badge mode.
   */
  protected static function ccMode(mixed $value): string {
    return in_array($value, self::CC_MODES, TRUE) ? $value : 'auto';
  }

  /**
   * The video source: 'videos' (one by one) or 'playlist'.
   */
  protected function source(): string {
    return ($this->configuration['source'] ?? 'videos') === 'playlist' ? 'playlist' : 'videos';
  }

  /**
   * The playlist settings, cleaned.
   *
   * @return array{id: string, max: int, refresh: int, videos: array<string, array{cc: string, transcript_url: string}>}
   *   Playlist ID, most videos, refresh time and per-video overrides keyed by
   *   video ID.
   */
  protected function playlistConfig(): array {
    $config = (array) ($this->configuration['playlist'] ?? []);
    $id = (string) ($config['id'] ?? '');
    $refresh = (int) ($config['refresh'] ?? 21600);
    $overrides = [];
    foreach ((array) ($config['videos'] ?? []) as $row) {
      if (is_array($row) && preg_match(YouTubeUrl::ID_PATTERN, (string) ($row['video_id'] ?? ''))) {
        $overrides[(string) $row['video_id']] = [
          'cc' => static::ccMode($row['cc'] ?? 'auto'),
          'transcript_url' => (string) ($row['transcript_url'] ?? ''),
        ];
      }
    }
    return [
      'id' => preg_match(YouTubeUrl::LIST_PATTERN, $id) ? $id : '',
      'max' => max(1, min(YouTubeData::MAX_PLAYLIST, (int) ($config['max'] ?? 12))),
      'refresh' => array_key_exists($refresh, $this->youtubeData->refreshOptions()) ? $refresh : 21600,
      'videos' => $overrides,
    ];
  }

  /**
   * Formats a time for editors in AP Style: "7:05 a.m. Oct. 27, 2026 EDT".
   */
  protected function when(int $timestamp, bool $short = FALSE): string {
    $same_day = $this->dateFormatter->format($timestamp, 'custom', 'Ymd') === $this->dateFormatter->format(\Drupal::time()->getRequestTime(), 'custom', 'Ymd');
    $tz = date_default_timezone_get();
    $zone = $this->dateFormatter->format($timestamp, 'custom', 'T', $tz);
    return ($short && $same_day ? ApDate::time($timestamp, $tz) : ApDate::dateTime($timestamp, FALSE, $tz)) . ' ' . $zone;
  }

  /**
   * One line about the site's key, with a link to the settings page.
   */
  protected function keyInfo(): array {
    $info = $this->youtubeData->keyInfo();
    $text = match ($info['source']) {
      'site' => $this->t('Uses the site’s YouTube API key (saved).'),
      'settings' => $this->t('Uses the site’s YouTube API key (set in the settings file).'),
      'key' => $this->t('Uses the site’s YouTube API key (from the Key module).'),
      default => $this->t('No YouTube API key yet: videos show without length, the CC badge only shows where you turn it on, and a playlist shows as a link to YouTube.'),
    };
    $failure = $info['source'] === '' ? NULL : $this->youtubeData->lastFailure();
    if ($failure) {
      // 1.5.5: a saved key that YouTube refuses (or can't be reached with)
      // used to show the green "Uses the site's key" note while lengths and
      // CC badges were silently missing.
      $text = $this->t('The site has a YouTube API key, but YouTube did not answer with it at @when: @message Until it does, videos show without length, and the CC badge follows each video’s CC badge setting and its accurate-captions box. YouTube is asked again within 15 minutes.', [
        '@when' => $this->when((int) $failure['time'], TRUE),
        '@message' => $failure['message'],
      ]);
    }
    $type = $info['source'] === '' || $failure ? 'warning' : 'ok';
    $element = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryg-form-info', 'ryg-form-info--' . $type]],
      'text' => ['#markup' => $text . ' '],
    ];
    $url = Url::fromRoute('responsive_youtube_gallery.settings');
    if ($url->access($this->currentUser)) {
      $element['link'] = [
        '#type' => 'link',
        '#title' => $this->t('YouTube gallery settings (opens in a new tab)'),
        '#url' => $url,
        '#attributes' => ['target' => '_blank', 'rel' => 'noopener'],
      ];
    }
    return $element;
  }

  /**
   * The playlist link for visitors.
   */
  protected static function playlistUrl(string $id): string {
    return 'https://www.youtube.com/playlist?list=' . rawurlencode($id);
  }

  /**
   * Loads a poster media item by UUID.
   */
  protected function loadPoster(string $uuid): ?MediaInterface {
    if ($uuid === '' || !$this->galleryBuilder->posterMediaTypes()) {
      return NULL;
    }
    $media = $this->entityRepository->loadEntityByUuid('media', $uuid);
    return $media instanceof MediaInterface ? $media : NULL;
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // responsive_youtube_gallery/howto/responsive_youtube_gallery.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'responsive_youtube_gallery', $this->t('Responsive YouTube gallery'));
    $videos = $this->videos();
    $form_videos = $form_state->get('responsive_youtube_gallery_form_videos');
    if (is_array($form_videos)) {
      $videos = $form_videos;
    }
    $count = $form_state->get('responsive_youtube_gallery_count');
    if (!is_int($count)) {
      $count = max(1, count($videos));
      $form_state->set('responsive_youtube_gallery_count', $count);
    }
    while (count($videos) < $count) {
      $videos[] = [
        'url' => '',
        'title' => '',
        'description' => '',
        'captions_verified' => FALSE,
        'transcript_url' => '',
        'poster_uuid' => '',
        'cc' => 'auto',
      ];
    }
    $bundles = array_values($this->galleryBuilder->posterMediaTypes());
    $use_library = $bundles && $this->elementInfo->hasDefinition('media_library');

    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the gallery, for example “Video highlights”. It also names the gallery for screen readers.'),
      'inner' => TRUE,
    ]);
    $source_name = ':input[name$="[source]"]';
    $one_by_one = ['visible' => [$source_name => ['value' => 'videos']]];
    $form['source'] = [
      '#type' => 'radios',
      '#title' => $this->t('Video source'),
      '#options' => [
        'videos' => $this->t('Pick videos one by one'),
        'playlist' => $this->t('YouTube playlist'),
      ],
      '#description' => $this->t('A playlist keeps the gallery up to date by itself: add or remove videos on YouTube and the page follows.'),
      '#default_value' => $this->source(),
      '#weight' => -15,
      '#attributes' => ['data-ryg-source' => 'true'],
    ];
    // Read the details first, so the key note below knows whether YouTube
    // answered.
    $details = $this->youtubeData->videos(array_values(array_filter(array_map(static fn($v) => YouTubeUrl::parse($v['url'])['id'] ?? NULL, $videos))));
    $form['key_info'] = $this->keyInfo() + ['#weight' => -14];
    // 1.5.5: only videos that have a link, so a new block (one empty row) no
    // longer shows "Not yet marked as having accurate captions: ." with no
    // titles. A video with a link but no title yet is named "Video N".
    $unverified = [];
    foreach (array_values($videos) as $i => $v) {
      if (trim((string) ($v['url'] ?? '')) !== '' && empty($v['captions_verified']) && ($v['cc'] ?? 'auto') !== 'show') {
        $title = trim((string) ($v['title'] ?? ''));
        $unverified[] = $title !== '' ? $title : (string) $this->t('Video @n', ['@n' => $i + 1]);
      }
    }
    if ($unverified && $this->source() === 'videos') {
      // Plain note markup: core's status messages use role="contentinfo",
      // which duplicates the page footer landmark inside the tray.
      $form['captions_warning'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ryg-form-info', 'ryg-form-info--warning']],
        '#weight' => -20,
        'label' => [
          '#type' => 'html_tag',
          '#tag' => 'strong',
          '#value' => $this->t('Captions to check:'),
        ],
        'text' => [
          '#markup' => ' ' . $this->t('Not yet marked as having accurate captions: %titles. Videos with speech need accurate captions (WCAG 1.2.2); check each one on YouTube, fix the captions there, then tick its box.', ['%titles' => implode(', ', $unverified)]),
        ],
      ];
    }
    $form['videos'] = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#prefix' => '<div id="' . self::WRAPPER . '">',
      '#suffix' => '</div>',
      '#attributes' => ['class' => ['ryg-video-rows']],
      '#states' => $one_by_one,
      'help' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Add a YouTube link and a title for each video. Length and the CC badge fill in from YouTube after you save. To remove a video, clear its link. Use Move up and Move down to change the order.'),
      ],
    ];
    $has_key = $this->youtubeData->hasKey();
    $delta = max(10, $count);
    for ($i = 0; $i < $count; $i++) {
      $video = $videos[$i] ?? [];
      $n = $i + 1;
      $row = [
        '#type' => 'details',
        '#title' => !empty($video['title']) ? $this->t('Video @n: @title', ['@n' => $n, '@title' => $video['title']]) : $this->t('Video @n', ['@n' => $n]),
        '#open' => empty($video['url']) || $count <= 3,
        '#attributes' => ['id' => 'ryg-video-' . $i, 'class' => ['ryg-video-row']],
      ];
      $url_name = ':input[data-ryg-url="' . $i . '"]';
      $row['url'] = [
        '#type' => 'textfield',
        '#title' => $this->t('YouTube link'),
        '#description' => $this->t('A video or playlist link, for example https://www.youtube.com/watch?v=… or https://youtu.be/…. Add t=1m30s to the link to start part-way through.'),
        '#default_value' => $video['url'] ?? '',
        '#maxlength' => 2048,
        '#attributes' => ['data-ryg-url' => (string) $i, 'autocomplete' => 'off', 'spellcheck' => 'false'],
        '#wrapper_attributes' => ['data-ryg-url-wrapper' => (string) $i],
      ];
      $row['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title'),
        '#description' => $this->t('Required. Shown with the video and used to name its Play button and player for screen reader users.'),
        '#default_value' => $video['title'] ?? '',
        '#maxlength' => 255,
        '#states' => ['required' => [$url_name => ['filled' => TRUE]]],
      ];
      $video_id = isset($video['url']) ? (YouTubeUrl::parse($video['url'])['id'] ?? NULL) : NULL;
      $info = $video_id ? ($details[$video_id] ?? NULL) : NULL;
      if ($info) {
        $facts = [];
        if ($info['duration'] > 0) {
          $facts[] = $this->t('length @length', ['@length' => YouTubeData::clock($info['duration'])]);
        }
        $facts[] = $info['caption'] ? $this->t('has captions') : $this->t('no captions');
        $row['youtube'] = [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#attributes' => ['class' => ['ryg-form-info', 'ryg-form-info--ok']],
          'label' => ['#type' => 'html_tag', '#tag' => 'strong', '#value' => $this->t('From YouTube:')],
          'text' => ['#markup' => ' ' . $this->t('@facts (checked @when)', ['@facts' => implode(' · ', array_map('strval', $facts)), '@when' => $this->when($info['checked'])])],
        ];
        $auto = $info['caption'] ? $this->t('Automatic (YouTube says it has captions: show)') : $this->t('Automatic (YouTube says no captions: hide)');
      }
      elseif ($has_key && $video_id) {
        $auto = $this->t('Automatic (from YouTube; until it can be checked, from the box below)');
      }
      else {
        $auto = $this->t('Automatic (no YouTube key: show if the box below is ticked)');
      }
      $row['cc'] = [
        '#type' => 'select',
        '#title' => $this->t('CC badge'),
        '#options' => [
          'auto' => $auto,
          'show' => $this->t('Always show'),
          'hide' => $this->t('Never show'),
        ],
        '#default_value' => $video['cc'] ?? 'auto',
        '#description' => $this->t('Use “Always show” if the captions are burned into the video or YouTube can’t be checked; “Never show” if YouTube’s only captions are automatic ones that haven’t been reviewed.'),
      ];
      $row['description'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Caption or description (optional)'),
        '#description' => $this->t('Plain text.'),
        '#default_value' => $video['description'] ?? '',
        '#rows' => 2,
        '#maxlength' => 1000,
      ];
      $row['captions_verified'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('I checked that this video has accurate captions'),
        '#description' => $this->t('YouTube’s automatic captions are usually not accurate enough. The gallery cannot check this for you.'),
        '#default_value' => $video['captions_verified'] ?? FALSE,
      ];
      $row['transcript_url'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Transcript or audio-described version link (optional)'),
        '#description' => $this->t('A page on this site or a full https:// link. Shows as “Transcript” under the title and in the overlay player.'),
        '#default_value' => $video['transcript_url'] ?? '',
        '#maxlength' => 2048,
      ];
      $poster = $this->loadPoster($video['poster_uuid'] ?? '');
      if ($bundles && MediaPicker::available()) {
        // The Meck component image picker, opening on Acquia DAM (CLAUDE.md).
        $row['poster'] = [
          '#type' => 'meck_media_picker',
          '#title' => $this->t('Poster image (optional)'),
          '#description' => $this->t('Replaces the YouTube thumbnail. It is decorative: the Play button is named after the title.') . ' ' . MediaPicker::chooseHelp($bundles, TRUE),
          '#allowed_bundles' => $bundles,
          '#media_kind' => 'image',
          '#dam_default' => TRUE,
          '#meck_media_picker' => TRUE,
          '#default_value' => $poster?->id(),
        ];
      }
      elseif ($use_library) {
        $row['poster'] = [
          '#type' => 'media_library',
          '#title' => $this->t('Poster image (optional)'),
          '#description' => $this->t('Replaces the YouTube thumbnail. It is decorative: the Play button is named after the title.'),
          '#allowed_bundles' => $bundles,
          '#cardinality' => 1,
          '#default_value' => $poster ? (string) $poster->id() : NULL,
          '#attributes' => ['class' => ['ryg-poster']],
        ];
      }
      elseif ($bundles) {
        $row['poster'] = [
          '#type' => 'entity_autocomplete',
          '#title' => $this->t('Poster image (optional)'),
          '#description' => $this->t('Type the name of an image media item. It replaces the YouTube thumbnail.'),
          '#target_type' => 'media',
          '#selection_handler' => 'default:media',
          '#selection_settings' => ['target_bundles' => array_combine($bundles, $bundles)],
          '#default_value' => $poster,
        ];
      }
      $row['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Position'),
        '#delta' => $delta,
        '#default_value' => $i,
        '#wrapper_attributes' => ['class' => ['ryg-video-position', 'js-hide']],
        '#description' => $this->t('Used when JavaScript is off. Lower numbers come first.'),
      ];
      $row['ops'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ryg-video-ops']],
      ];
      $item_name = !empty($video['title']) ? $video['title'] : $this->t('Video @n', ['@n' => $n]);
      if ($i > 0) {
        $row['ops']['up'] = static::moveButton(
          $this->t('Move up'),
          'up',
          $i,
          $this->t('Move up: video @n, @title', ['@n' => $n, '@title' => $item_name]),
        );
      }
      if ($i < $count - 1) {
        $row['ops']['down'] = static::moveButton(
          $this->t('Move down'),
          'down',
          $i,
          $this->t('Move down: video @n, @title', ['@n' => $n, '@title' => $item_name]),
        );
      }
      $form['videos'][$i] = $row;
    }
    $form['add_video'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add another video'),
      '#name' => 'ryg_add_video',
      '#attributes' => ['class' => ['ryg-add-video']],
      '#states' => $one_by_one,
      '#submit' => [[static::class, 'addVideoSubmit']],
      '#limit_validation_errors' => [],
      '#ajax' => [
        'callback' => [static::class, 'addVideoAjax'],
        'wrapper' => self::WRAPPER,
        'progress' => ['type' => 'throbber', 'message' => $this->t('Adding a video row')],
      ],
    ];
    $form['playlist'] = $this->playlistForm($form_state, $source_name);
    $settings = (array) ($this->configuration['gallery'] ?? []) + VideoGalleryBuilder::defaultSettings();
    $form['gallery'] = [
      '#type' => 'details',
      '#title' => $this->t('Gallery settings'),
      '#open' => TRUE,
    ];
    $form['gallery'] += $this->galleryBuilder->settingsForm($settings, '[gallery]');
    $form['#attached']['library'][] = 'responsive_youtube_gallery/block_form';
    return $form;
  }

  /**
   * The playlist part of the block form.
   */
  protected function playlistForm(FormStateInterface $form_state, string $source_name): array {
    $config = $this->playlistConfig();
    $input = (array) ($form_state->get('responsive_youtube_gallery_playlist') ?? []);
    $id = array_key_exists('id', $input) ? (string) $input['id'] : $config['id'];
    $max = (int) ($input['max'] ?? $config['max']);
    $refresh = (int) ($input['refresh'] ?? $config['refresh']);
    $playlist_states = ['visible' => [$source_name => ['value' => 'playlist']]];
    $element = [
      '#type' => 'container',
      '#tree' => TRUE,
      '#attributes' => ['class' => ['ryg-playlist']],
      '#states' => $playlist_states,
    ];
    $element['url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('YouTube playlist link or ID'),
      '#description' => $this->t('Copy the playlist’s link from YouTube (Share › Copy) or paste just the ID that starts with “PL”. The playlist must be Public or Unlisted.'),
      '#default_value' => $config['id'] !== '' ? static::playlistUrl($config['id']) : '',
      '#maxlength' => 2048,
      '#attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
      '#states' => ['required' => [$source_name => ['value' => 'playlist']]],
    ];
    $element['max'] = [
      '#type' => 'number',
      '#title' => $this->t('Most videos to show'),
      '#description' => $this->t('1 to 50. Videos show in the playlist’s order, so put the newest first on YouTube if you want them first here.'),
      '#default_value' => $config['max'],
      '#min' => 1,
      '#max' => YouTubeData::MAX_PLAYLIST,
      '#step' => 1,
      '#size' => 4,
    ];
    $element['refresh'] = [
      '#type' => 'select',
      '#title' => $this->t('Refresh every'),
      '#description' => $this->t('How often Drupal checks YouTube for added or removed videos. Visitors always get a saved copy, so pages stay fast.'),
      '#options' => $this->youtubeData->refreshOptions(),
      '#default_value' => $config['refresh'],
    ];
    $element['result'] = [
      '#type' => 'container',
      '#attributes' => ['id' => self::PLAYLIST_WRAPPER],
    ];
    $result = NULL;
    if (!$this->youtubeData->hasKey()) {
      $message = $this->t('Playlists need the site’s YouTube API key. Until one is added, visitors see a “Watch the playlist on YouTube” link instead of the videos.');
      $type = 'warning';
    }
    elseif ($id === '') {
      $message = $this->t('Paste a playlist link, then choose “Check playlist now” to see its videos.');
      $type = 'info';
    }
    else {
      $result = $this->youtubeData->playlist($id, $max, $refresh);
      [$message, $type] = $this->playlistMessage($result);
    }
    $element['result']['status'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => [
        'class' => ['ryg-form-info', 'ryg-form-info--' . $type],
        'role' => 'status',
        'data-ryg-playlist-status' => 'true',
      ],
      '#value' => $message,
    ];
    $element['result']['check'] = [
      '#type' => 'submit',
      '#value' => $this->t('Check playlist now'),
      '#name' => 'ryg_check_playlist',
      '#attributes' => ['class' => ['ryg-check-playlist']],
      '#submit' => [[static::class, 'checkPlaylistSubmit']],
      '#limit_validation_errors' => [],
      '#access' => $this->youtubeData->hasKey(),
      '#ajax' => [
        'callback' => [static::class, 'checkPlaylistAjax'],
        'wrapper' => self::PLAYLIST_WRAPPER,
        'progress' => ['type' => 'throbber', 'message' => $this->t('Checking the playlist on YouTube')],
      ],
    ];
    if ($result && $result['status'] === 'ok' && $result['items']) {
      $details = $this->youtubeData->videos(array_column($result['items'], 'id'));
      $element['result']['videos'] = [
        '#type' => 'details',
        '#title' => $this->t('Playlist videos: CC badge and transcripts'),
        '#open' => TRUE,
        'help' => [
          '#type' => 'html_tag',
          '#tag' => 'p',
          '#attributes' => ['class' => ['description']],
          '#value' => $this->t('Titles, descriptions, posters, length and the CC badge come from YouTube. Add a transcript link or change the CC badge for any video here. Videos added later on YouTube start as “Automatic” with no transcript.'),
        ],
        'table' => [
          '#type' => 'table',
          '#header' => [
            ['data' => $this->t('#'), 'scope' => 'col'],
            ['data' => $this->t('Video'), 'scope' => 'col'],
            ['data' => $this->t('CC badge'), 'scope' => 'col'],
            ['data' => $this->t('Transcript link (optional)'), 'scope' => 'col'],
          ],
          '#attributes' => ['class' => ['ryg-playlist-table']],
        ],
      ];
      foreach ($result['items'] as $n => $video) {
        $vid = $video['id'];
        $info = $details[$vid] ?? NULL;
        $override = $config['videos'][$vid] ?? ['cc' => 'auto', 'transcript_url' => ''];
        $title = $video['title'] !== '' ? $video['title'] : (string) $this->t('Video @n', ['@n' => $n + 1]);
        $facts = [];
        if ($info && $info['duration'] > 0) {
          $facts[] = YouTubeData::clock($info['duration']);
        }
        if ($info) {
          $facts[] = $info['caption'] ? $this->t('YouTube: has captions') : $this->t('YouTube: no captions');
        }
        $element['result']['videos']['table'][$vid] = [
          'n' => ['#markup' => (string) ($n + 1), '#wrapper_attributes' => ['data-ryg-label' => $this->t('#')]],
          'video' => [
            '#wrapper_attributes' => ['data-ryg-label' => $this->t('Video')],
            'title' => ['#plain_text' => $title],
            'facts' => [
              '#type' => 'html_tag',
              '#tag' => 'div',
              '#attributes' => ['class' => ['ryg-muted']],
              '#value' => implode(' · ', array_map('strval', $facts)),
              '#access' => (bool) $facts,
            ],
          ],
          'cc' => [
            '#type' => 'select',
            '#title' => $this->t('CC badge for @title', ['@title' => $title]),
            '#title_display' => 'invisible',
            '#options' => [
              'auto' => $info ? ($info['caption'] ? $this->t('Auto: show') : $this->t('Auto: hide')) : $this->t('Automatic'),
              'show' => $this->t('Show'),
              'hide' => $this->t('Hide'),
            ],
            '#default_value' => $override['cc'],
            '#wrapper_attributes' => ['data-ryg-label' => $this->t('CC badge')],
          ],
          'transcript_url' => [
            '#type' => 'textfield',
            '#title' => $this->t('Transcript link for @title', ['@title' => $title]),
            '#title_display' => 'invisible',
            '#default_value' => $override['transcript_url'],
            '#maxlength' => 2048,
            '#size' => 30,
            '#wrapper_attributes' => ['data-ryg-label' => $this->t('Transcript link (optional)')],
          ],
        ];
      }
    }
    return $element;
  }

  /**
   * The status line for a playlist result.
   *
   * @return array{0: \Drupal\Core\StringTranslation\TranslatableMarkup, 1: string}
   *   The message and its type (ok, info, warning).
   */
  protected function playlistMessage(array $result): array {
    return match ($result['status']) {
      'ok' => [
        $this->formatPlural(count($result['items']), 'Found 1 video in “@title”. Last checked @checked. Next check about @next.', 'Found @count videos in “@title”. Last checked @checked. Next check about @next.', [
          '@title' => $result['title'],
          '@checked' => $this->when($result['checked']),
          '@next' => $this->when($result['expires'], TRUE),
        ]),
        $result['items'] ? 'ok' : 'warning',
      ],
      'not_found' => [$this->t('YouTube can’t find this playlist. Check that the link is complete and the playlist is Public or Unlisted.'), 'warning'],
      'invalid' => [$this->t('This is not a YouTube playlist link or ID.'), 'warning'],
      'no_key' => [$this->t('Playlists need the site’s YouTube API key.'), 'warning'],
      default => [$this->t('YouTube could not be checked just now (@reason). Visitors see a “Watch the playlist on YouTube” link until it works again; it is checked again in 15 minutes.', ['@reason' => $result['message'] ?: $this->t('no answer')]), 'warning'],
    };
  }

  /**
   * Submit callback for "Check playlist now": asks YouTube again.
   */
  public static function checkPlaylistSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    // [... 'playlist', 'result', 'check'] → [... 'playlist'].
    $parents = array_slice((array) ($trigger['#parents'] ?? []), 0, -2);
    $input = (array) (NestedArray::getValue($form_state->getUserInput(), $parents) ?? []);
    $id = YouTubeData::playlistId((string) ($input['url'] ?? '')) ?? '';
    $max = max(1, min(YouTubeData::MAX_PLAYLIST, (int) ($input['max'] ?? 12)));
    $refresh = (int) ($input['refresh'] ?? 21600);
    if ($id !== '') {
      \Drupal::service(YouTubeData::class)->playlist($id, $max, $refresh, TRUE);
    }
    $form_state->set('responsive_youtube_gallery_playlist', ['id' => $id, 'max' => $max, 'refresh' => $refresh]);
    $form_state->setRebuild();
  }

  /**
   * Ajax callback for "Check playlist now".
   */
  public static function checkPlaylistAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice((array) ($trigger['#array_parents'] ?? []), 0, -1);
    $element = NestedArray::getValue($form, $parents) ?? [];
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#' . self::PLAYLIST_WRAPPER, $element));
    $status = (string) ($element['status']['#value'] ?? '');
    if ($status !== '') {
      $response->addCommand(new AnnounceCommand($status));
    }
    $response->addCommand(new FocusFirstCommand('#' . self::PLAYLIST_WRAPPER . ' .ryg-check-playlist'));
    return $response;
  }

  /**
   * A Move up or Move down button for one video row.
   */
  protected static function moveButton($label, string $direction, int $index, $aria): array {
    return [
      '#type' => 'submit',
      '#name' => 'ryg-move-' . $direction . '-' . $index,
      '#value' => $label,
      '#ryg_move' => $direction,
      '#ryg_index' => $index,
      '#submit' => [[static::class, 'moveVideoSubmit']],
      '#limit_validation_errors' => [],
      '#attributes' => [
        'class' => ['ryg-video-op', 'button--small'],
        'aria-label' => (string) $aria,
      ],
      '#ajax' => [
        'callback' => [static::class, 'moveVideoAjax'],
        'wrapper' => self::WRAPPER,
        'disable-refocus' => TRUE,
        'progress' => ['type' => 'throbber', 'message' => $label],
      ],
    ];
  }

  /**
   * Submit callback for Move up / Move down.
   */
  public static function moveVideoSubmit(array &$form, FormStateInterface $form_state): void {
    $trigger = $form_state->getTriggeringElement();
    $index = (int) ($trigger['#ryg_index'] ?? -1);
    $direction = (string) ($trigger['#ryg_move'] ?? '');
    $to = $direction === 'up' ? $index - 1 : $index + 1;
    $parents = array_slice((array) ($trigger['#parents'] ?? []), 0, -3);
    $input = &$form_state->getUserInput();
    $rows = NestedArray::getValue($input, $parents);
    if (!is_array($rows) || !isset($rows[$index], $rows[$to]) || !is_array($rows[$index]) || !is_array($rows[$to])) {
      $form_state->setRebuild();
      return;
    }
    [$rows[$index], $rows[$to]] = [$rows[$to], $rows[$index]];
    foreach ($rows as $k => $row) {
      if (is_array($row) && (is_int($k) || (is_string($k) && ctype_digit($k)))) {
        $rows[$k]['weight'] = (int) $k;
      }
    }
    NestedArray::setValue($input, $parents, $rows);
    $form_videos = [];
    $max = -1;
    foreach ($rows as $k => $row) {
      if (!is_array($row) || !(is_int($k) || (is_string($k) && ctype_digit($k)))) {
        continue;
      }
      $k = (int) $k;
      $max = max($max, $k);
      $form_videos[$k] = [
        'url' => trim((string) ($row['url'] ?? '')),
        'title' => trim((string) ($row['title'] ?? '')),
        'description' => (string) ($row['description'] ?? ''),
        'captions_verified' => !empty($row['captions_verified']),
        'transcript_url' => trim((string) ($row['transcript_url'] ?? '')),
        'poster_uuid' => '',
        'cc' => static::ccMode($row['cc'] ?? 'auto'),
      ];
      // Keep the chosen poster on rebuild: the widget value is an id.
      $poster = $row['poster'] ?? NULL;
      if (is_scalar($poster) && ctype_digit((string) $poster)) {
        $media = \Drupal::entityTypeManager()->getStorage('media')->load($poster);
        if ($media) {
          $form_videos[$k]['poster_uuid'] = $media->uuid();
        }
      }
      elseif (is_array($poster) && ctype_digit(preg_replace('/^media:/', '', (string) ($poster['target_id'] ?? '')))) {
        $media = \Drupal::entityTypeManager()->getStorage('media')->load(preg_replace('/^media:/', '', (string) $poster['target_id']));
        if ($media) {
          $form_videos[$k]['poster_uuid'] = $media->uuid();
        }
      }
    }
    if ($form_videos) {
      ksort($form_videos);
      $form_state->set('responsive_youtube_gallery_form_videos', array_values($form_videos));
      $form_state->set('responsive_youtube_gallery_count', max(count($form_videos), $max + 1));
    }
    $form_state->set('responsive_youtube_gallery_focus', $to);
    $form_state->set('responsive_youtube_gallery_announce', (string) new TranslatableMarkup('Moved to position @n.', ['@n' => $to + 1]));
    $form_state->setRebuild();
  }

  /**
   * Ajax callback for Move up / Move down: replace the rows and announce.
   */
  public static function moveVideoAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice((array) ($trigger['#array_parents'] ?? []), 0, -3);
    $element = NestedArray::getValue($form, $parents) ?? [];
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#' . self::WRAPPER, $element));
    $focus = $form_state->get('responsive_youtube_gallery_focus');
    if (is_int($focus)) {
      $response->addCommand(new FocusFirstCommand('#ryg-video-' . $focus . ' .ryg-video-ops'));
    }
    $message = (string) ($form_state->get('responsive_youtube_gallery_announce') ?? '');
    if ($message !== '') {
      $response->addCommand(new AnnounceCommand($message));
    }
    return $response;
  }

  /**
   * Submit callback for "Add another video".
   */
  public static function addVideoSubmit(array &$form, FormStateInterface $form_state): void {
    $count = (int) $form_state->get('responsive_youtube_gallery_count');
    $form_state->set('responsive_youtube_gallery_count', max(1, $count) + 1);
    $form_state->setRebuild();
  }

  /**
   * Ajax callback for "Add another video": new rows, focus on the new link.
   */
  public static function addVideoAjax(array &$form, FormStateInterface $form_state): AjaxResponse {
    $trigger = $form_state->getTriggeringElement();
    $parents = array_slice((array) ($trigger['#array_parents'] ?? []), 0, -1);
    $parents[] = 'videos';
    $element = NestedArray::getValue($form, $parents) ?? [];
    $count = (int) $form_state->get('responsive_youtube_gallery_count');
    $response = new AjaxResponse();
    $response->addCommand(new ReplaceCommand('#' . self::WRAPPER, $element));
    $response->addCommand(new FocusFirstCommand('[data-ryg-url-wrapper="' . ($count - 1) . '"]'));
    $response->addCommand(new AnnounceCommand((string) new TranslatableMarkup('Video @n added.', ['@n' => $count])));
    return $response;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    if ($form_state->getValue('source') === 'playlist') {
      $this->validatePlaylist($form, $form_state);
      return;
    }
    $rows = (array) $form_state->getValue('videos');
    $clean = [];
    foreach ($rows as $i => $row) {
      if (!is_int($i) || !is_array($row)) {
        continue;
      }
      $element = $form['videos'][$i] ?? [];
      $n = $i + 1;
      $url = trim((string) ($row['url'] ?? ''));
      $title = trim(strip_tags((string) ($row['title'] ?? '')));
      $transcript = trim((string) ($row['transcript_url'] ?? ''));
      if ($url === '') {
        if ($title !== '') {
          $form_state->setError($element['url'], $this->t('Video @n: enter its YouTube link, or clear the title to remove this video.', ['@n' => $n]));
        }
        continue;
      }
      if (YouTubeUrl::parse($url) === NULL) {
        $form_state->setError($element['url'], $this->t('Video @n: %url is not a YouTube video or playlist link. Copy the link from the Share button on YouTube.', [
          '@n' => $n,
          '%url' => mb_strimwidth($url, 0, 80, '…'),
        ]));
      }
      if ($title === '') {
        $form_state->setError($element['title'], $this->t('Video @n: enter a title. It names the Play button and the player for screen reader users.', ['@n' => $n]));
      }
      if ($transcript !== '' && VideoGalleryBuilder::cleanLink($transcript) === NULL) {
        $form_state->setError($element['transcript_url'], $this->t('Video @n: the transcript link must be a full web address (https://…) or a page on this site starting with /.', ['@n' => $n]));
      }
      $clean[] = [
        'row' => $row,
        'url' => $url,
        'title' => $title,
        'weight' => (float) ($row['weight'] ?? $i),
        'delta' => $i,
      ];
    }
    if (!$clean && isset($form['videos'][0]['url'])) {
      $form_state->setError($form['videos'][0]['url'], $this->t('Add at least one YouTube link.'));
    }
    usort($clean, fn ($a, $b) => [$a['weight'], $a['delta']] <=> [$b['weight'], $b['delta']]);
    $form_state->set('responsive_youtube_gallery_videos', $clean);
  }

  /**
   * Validates the playlist settings.
   */
  protected function validatePlaylist(array $form, FormStateInterface $form_state): void {
    $values = (array) $form_state->getValue('playlist');
    $id = YouTubeData::playlistId((string) ($values['url'] ?? ''));
    if ($id === NULL) {
      $form_state->setError($form['playlist']['url'], $this->t('Enter the playlist’s link from YouTube (Share › Copy) or its ID that starts with “PL”.'));
    }
    $max = (int) ($values['max'] ?? 0);
    if ($max < 1 || $max > YouTubeData::MAX_PLAYLIST) {
      $form_state->setError($form['playlist']['max'], $this->t('Most videos to show must be from 1 to 50.'));
    }
    foreach ((array) ($values['result']['videos']['table'] ?? []) as $vid => $row) {
      $link = trim((string) ($row['transcript_url'] ?? ''));
      if ($link !== '' && VideoGalleryBuilder::cleanLink($link) === NULL) {
        $form_state->setError($form['playlist']['result']['videos']['table'][$vid]['transcript_url'], $this->t('The transcript link must be a full web address (https://…) or a page on this site starting with /.'));
      }
    }
    $form_state->set('responsive_youtube_gallery_playlist_id', (string) $id);
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $source = $form_state->getValue('source') === 'playlist' ? 'playlist' : 'videos';
    $this->configuration['source'] = $source;
    if ($source === 'playlist') {
      $this->submitPlaylist($form_state);
    }
    else {
      $this->submitVideos($form_state);
    }
    if (empty($this->configuration['gallery_key'])) {
      // Keeps element ids unique when two galleries share a page.
      $this->configuration['gallery_key'] = bin2hex(random_bytes(4));
    }
    $this->configuration['gallery'] = VideoGalleryBuilder::cleanSettings((array) $form_state->getValue('gallery'));
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    if ($this->configuration['heading'] !== '') {
      // The heading above is the title; never print the core one too.
      $this->configuration['label_display'] = '0';
    }
  }

  /**
   * Saves the playlist settings (the one-by-one videos are kept).
   */
  protected function submitPlaylist(FormStateInterface $form_state): void {
    $values = (array) $form_state->getValue('playlist');
    $old = $this->playlistConfig();
    $id = (string) $form_state->get('responsive_youtube_gallery_playlist_id');
    $overrides = $old['videos'];
    foreach ((array) ($values['result']['videos']['table'] ?? []) as $vid => $row) {
      $vid = (string) $vid;
      if (!preg_match(YouTubeUrl::ID_PATTERN, $vid)) {
        continue;
      }
      $overrides[$vid] = [
        'cc' => static::ccMode($row['cc'] ?? 'auto'),
        'transcript_url' => trim((string) ($row['transcript_url'] ?? '')),
      ];
    }
    $videos = [];
    foreach ($overrides as $vid => $override) {
      // Only videos with a change from the defaults are stored.
      if ($override['cc'] !== 'auto' || $override['transcript_url'] !== '') {
        $videos[] = ['video_id' => $vid] + $override;
      }
    }
    $this->configuration['playlist'] = [
      'id' => $id,
      'max' => max(1, min(YouTubeData::MAX_PLAYLIST, (int) ($values['max'] ?? 12))),
      'refresh' => array_key_exists((int) ($values['refresh'] ?? 0), $this->youtubeData->refreshOptions()) ? (int) $values['refresh'] : 21600,
      'videos' => $videos,
    ];
    if ($id !== '') {
      // Reads (and caches) the list now, so the first visitor doesn't wait.
      $playlist = $this->youtubeData->playlist($id, $this->configuration['playlist']['max'], $this->configuration['playlist']['refresh']);
      $this->youtubeData->videos(array_column($playlist['items'], 'id'));
    }
  }

  /**
   * Saves the one-by-one videos.
   */
  protected function submitVideos(FormStateInterface $form_state): void {
    $videos = [];
    foreach ((array) $form_state->get('responsive_youtube_gallery_videos') as $video) {
      $row = $video['row'];
      $parsed = YouTubeUrl::parse($video['url']);
      if ($parsed === NULL) {
        continue;
      }
      $poster = $row['poster'] ?? '';
      // Meck picker: ['target_id' => 'media:ID']; autocomplete: [0 => [...]];
      // Media Library: "ID,ID".
      $poster_id = is_array($poster) ? (string) ($poster['target_id'] ?? $poster[0]['target_id'] ?? '') : trim(explode(',', (string) $poster)[0]);
      $poster_id = preg_replace('/^media:/', '', $poster_id);
      $poster_uuid = '';
      if ($poster_id !== '' && ($media = $this->entityRepository->getActive('media', $poster_id)) instanceof MediaInterface) {
        $poster_uuid = (string) $media->uuid();
      }
      if ($parsed['id'] !== NULL && !$this->youtubeData->hasKey()) {
        // Looks up (and caches) whether YouTube has large thumbnails; with
        // a key the video details say so.
        $this->galleryBuilder->hasHdThumbnail($parsed['id']);
      }
      $videos[] = [
        'url' => YouTubeUrl::watchUrl($parsed, $parsed['start']),
        'title' => $video['title'],
        'description' => trim(strip_tags((string) ($row['description'] ?? ''))),
        'captions_verified' => (bool) ($row['captions_verified'] ?? FALSE),
        'transcript_url' => trim((string) ($row['transcript_url'] ?? '')),
        'poster_uuid' => $poster_uuid,
        'cc' => static::ccMode($row['cc'] ?? 'auto'),
      ];
    }
    $this->configuration['videos'] = $videos;
    // Reads (and caches) length and captions now ("fill in after you save").
    $this->youtubeData->videos(array_values(array_filter(array_map(static fn($v) => YouTubeUrl::parse($v['url'])['id'] ?? NULL, $videos))));
  }

  /**
   * {@inheritdoc}
   */
  protected function blockAccess(AccountInterface $account) {
    if ($this->source() === 'playlist') {
      return $this->playlistConfig()['id'] !== '' ? AccessResult::allowed() : AccessResult::forbidden('The gallery has no playlist.');
    }
    return $this->videos() ? AccessResult::allowed() : AccessResult::forbidden('The gallery has no videos.');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    if ($this->source() === 'playlist') {
      return $this->buildPlaylist();
    }
    $cacheability = new CacheableMetadata();
    $settings = (array) $this->configuration['gallery'] + VideoGalleryBuilder::defaultSettings();
    $label = trim((string) ($this->configuration['label'] ?? ''));
    $items = [];
    $cc = [];
    $manual = [];
    $videos = $this->videos();
    $details = $this->youtubeData->videos(array_values(array_filter(array_map(static fn($v) => YouTubeUrl::parse($v['url'])['id'] ?? NULL, $videos))), $cacheability);
    foreach ($videos as $video) {
      $poster = $this->loadPoster($video['poster_uuid']);
      if ($poster) {
        $poster = $this->entityRepository->getTranslationFromContext($poster);
        $access = $poster->access('view', NULL, TRUE);
        $cacheability->addCacheableDependency($access)->addCacheableDependency($poster);
        if (!$access->isAllowed()) {
          $poster = NULL;
        }
      }
      $video_id = YouTubeUrl::parse($video['url'])['id'] ?? NULL;
      $hd = $video_id && isset($details[$video_id]) ? $details[$video_id]['hd'] : NULL;
      $item = $this->galleryBuilder->videoItem($video['url'], $video['title'], $video['description'], $video['transcript_url'], $settings, $cacheability, $poster, $hd);
      if ($item) {
        $items[] = $item;
        $cc[] = $video['cc'];
        $manual[] = $video['captions_verified'];
      }
      else {
        $this->galleryBuilder->logInvalid($label !== '' ? $label : 'a YouTube gallery block', 'not a valid YouTube link or no title');
      }
    }
    $items = $this->galleryBuilder->applyYouTubeDetails($items, $cacheability, $cc, $manual, $details);
    $heading = $this->resolvedHeading();
    $titled = $heading['heading'] !== '';
    $build = $this->galleryBuilder->build($items, $settings, $titled ? $heading['heading'] : $label, 'ryg-block-' . $this->galleryKey($label), $cacheability, $titled ? (int) $heading['heading_level'] : 0);
    return static::wrapWithHeading($build, $heading);
  }

  /**
   * The key that keeps element ids unique on the page.
   */
  protected function galleryKey(string $label): string {
    $key = (string) ($this->configuration['gallery_key'] ?? '');
    if ($key === '') {
      $key = substr(hash('sha256', serialize([$this->configuration['videos'] ?? [], $this->configuration['playlist'] ?? [], $label])), 0, 8);
    }
    return $key;
  }

  /**
   * Builds a playlist gallery, or a link to the playlist when YouTube can't
   * be read (no key, error, private or empty playlist).
   */
  protected function buildPlaylist(): array {
    $cacheability = new CacheableMetadata();
    $settings = (array) $this->configuration['gallery'] + VideoGalleryBuilder::defaultSettings();
    $label = trim((string) ($this->configuration['label'] ?? ''));
    $config = $this->playlistConfig();
    $heading = $this->resolvedHeading();
    $titled = $heading['heading'] !== '';
    $result = $this->youtubeData->playlist($config['id'], $config['max'], $config['refresh'], FALSE, $cacheability);
    $items = [];
    if ($result['status'] === 'ok' && $result['items']) {
      $details = $this->youtubeData->videos(array_column($result['items'], 'id'), $cacheability);
      $cc = [];
      foreach ($result['items'] as $n => $video) {
        $override = $config['videos'][$video['id']] ?? ['cc' => 'auto', 'transcript_url' => ''];
        $title = $video['title'] !== '' ? $video['title'] : (string) $this->t('Video @n', ['@n' => $n + 1]);
        $item = $this->galleryBuilder->videoItem('https://www.youtube.com/watch?v=' . $video['id'], $title, $video['description'], $override['transcript_url'], $settings, $cacheability, NULL, $video['hd']);
        if ($item) {
          $items[] = $item;
          $cc[] = $override['cc'];
        }
      }
      $items = $this->galleryBuilder->applyYouTubeDetails($items, $cacheability, $cc, [], $details);
    }
    if ($items) {
      $name = $titled ? $heading['heading'] : ($label !== '' ? $label : $result['title']);
      $build = $this->galleryBuilder->build($items, $settings, $name, 'ryg-block-' . $this->galleryKey($label), $cacheability, $titled ? (int) $heading['heading_level'] : 0);
      return static::wrapWithHeading($build, $heading);
    }
    // Fallback: a link to the playlist, and a note that only editors see.
    $cacheability->addCacheContexts(['user.permissions']);
    $editor = $this->currentUser->hasPermission('configure any layout')
      || $this->currentUser->hasPermission('administer blocks')
      || $this->currentUser->hasPermission('administer site configuration');
    $notice = match ($result['status']) {
      'no_key' => $this->t('This playlist gallery needs the site’s YouTube API key to show its videos. Until one is added, visitors see the link below.'),
      'not_found' => $this->t('YouTube can’t find this playlist, or it is private. Check the playlist link in the block settings. Visitors see the link below.'),
      'ok' => $this->t('This playlist has no public videos yet. Visitors see the link below.'),
      default => $this->t('YouTube could not be checked just now, so visitors see the link below. It is checked again in 15 minutes.'),
    };
    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ryg-playlist-link']],
      '#attached' => ['library' => ['responsive_youtube_gallery/playlist_fallback']],
    ];
    if ($editor) {
      $build['notice'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['ryg-playlist-link__notice']],
        'label' => ['#type' => 'html_tag', '#tag' => 'strong', '#value' => $this->t('Editors only:')],
        'text' => ['#markup' => ' ' . $notice . ' '],
      ];
      $settings_url = Url::fromRoute('responsive_youtube_gallery.settings');
      if ($result['status'] === 'no_key' && $settings_url->access($this->currentUser)) {
        $build['notice']['link'] = [
          '#type' => 'link',
          '#title' => $this->t('YouTube gallery settings (opens in a new tab)'),
          '#url' => $settings_url,
          '#attributes' => ['target' => '_blank', 'rel' => 'noopener'],
        ];
      }
    }
    $build['link'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#attributes' => ['class' => ['ryg-playlist-link__watch']],
      'link' => [
        '#type' => 'link',
        '#title' => $this->t('Watch the playlist on YouTube'),
        '#url' => Url::fromUri(static::playlistUrl($config['id'])),
        '#attributes' => ['class' => ['ryg-playlist-link__a']],
      ],
    ];
    $cacheability->applyTo($build);
    return static::wrapWithHeading($build, $heading);
  }

  /**
   * {@inheritdoc}
   */
  public function calculateDependencies() {
    $dependencies = parent::calculateDependencies();
    $has_poster = FALSE;
    foreach ($this->videos() as $video) {
      if ($poster = $this->loadPoster($video['poster_uuid'])) {
        $has_poster = TRUE;
        $dependencies[$poster->getConfigDependencyKey()][] = $poster->getConfigDependencyName();
      }
    }
    if ($has_poster) {
      $dependencies['module'][] = 'media';
      $dependencies['config'] = array_merge($dependencies['config'] ?? [], $this->galleryBuilder->styleDependencies());
    }
    foreach ($dependencies as $key => $names) {
      $dependencies[$key] = array_values(array_unique($names));
    }
    return $dependencies;
  }

  /**
   * The heading to print, with the shared empty-title fallback.
   *
   * An empty Title uses the Admin label unless "No heading" is checked.
   * Galleries saved before 1.5.2 with no title get "No heading" from
   * responsive_youtube_gallery_post_update_shared_heading_api(), so they
   * still print no heading.
   *
   * @return array<string, mixed>
   *   Resolved heading settings; 'heading' is the text to print.
   */
  protected function resolvedHeading(): array {
    $heading = Heading::resolve($this->configuration, (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    $heading['heading'] = $heading['text'];
    return $heading;
  }

}
