<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\media\MediaInterface;

/**
 * Builds the live-stream-card component (the block and field share it).
 */
class StreamRenderer {

  use StringTranslationTrait;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected EntityRepositoryInterface $entityRepository,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * Builds the render array for one stream.
   *
   * @param array<string, mixed> $values
   *   Stream values (see StreamData::defaults()).
   * @param string $seed
   *   A string unique to where the stream lives; used for the HTML ID.
   * @param array<string, mixed>|null $heading
   *   Heading settings (HeadingSettingsTrait) from the block or formatter.
   *   A heading saved in the stream values (field items, 1.0.x blocks) wins
   *   for the text and level; the rest of the settings still apply. NULL
   *   for 1.0.x settings: the stream heading keeps its old H4 look.
   *
   * @return array<string, mixed>
   *   A render array; empty (with cache metadata) when the stream is invalid
   *   or its host is no longer allowed.
   */
  public function build(array $values, string $seed, ?array $heading = NULL): array {
    $config = $this->configFactory->get('ravnur_live_stream.settings');
    $cache = CacheableMetadata::createFromObject($config);
    $s = StreamData::normalize($values);
    $hosts = RavnurUrl::cleanHosts($config->get('allowed_hosts'));
    if ($s['host'] === '' || $s['title'] === '' || !in_array($s['host'], $hosts, TRUE)) {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    $common = ['allowfullscreen' => $s['allowfullscreen'], 'countdown' => $s['countdown']];
    // 1.4.1: click to play, with sound. Nothing is loaded before Play (no
    // iframe, no third-party request, no autoplay). Play creates the iframe
    // inside the visitor's click with autostart=1 and no mute parameter, so
    // the player starts with sound. Ravnur's own live page still starts a
    // meeting that is on air muted (its play() forces muted), so live and
    // event cards carry a note about the player's volume button.
    $play_src = RavnurUrl::embedUrl($s['host'], $s['kind'], $s['stream_id'], ['autostart' => TRUE] + $common);

    $player_page = $s['player_page_url'] ?: StreamData::safeLink((string) $config->get('player_page_url'));
    $past_url = $s['past_url'] ?: StreamData::safeLink((string) $config->get('past_meetings_url'));
    $style = StreamStyles::get($s['style']);

    // Automatic live status (1.3.0, off by default). 1.3.3: the status
    // follows the "Channel to watch for Live" (the card's own setting, else
    // the site default, else BOCC WRkqyx), not the embedded channel: the
    // 24/7 MeckTV channel never has a live event of its own while Board
    // meetings go live on the BOCC channel. Videos (/embed/media/…) get no
    // status.
    $status_url = '';
    if ($s['live_status'] && $s['kind'] !== 'media') {
      $channel = $s['status_channel'] ?: StreamData::channel((string) $config->get('status_channel')) ?: StreamData::DEFAULT_STATUS_CHANNEL;
      $status_url = Url::fromRoute('ravnur_live_stream.status', ['channel' => $channel])->toString();
    }

    // 1.3.2: the agenda button comes before "Watch past BOCC meetings".
    // With automatic live status it is marked live-only: the script shows
    // it only while the status says Live (it stays visible without
    // JavaScript; hidden while the status is Recorded or unknown). Without automatic
    // status it shows whenever a link is set, as before.
    $buttons = [];
    // 1.3.1: the "Open player in new window" button was removed for every
    // card, including cards saved with it on (their stored value is
    // ignored). The watch page is still used by the no-JavaScript text link and print.
    if ($s['agenda_url'] !== '') {
      $buttons[] = [
        'label' => $s['agenda_label'] ?: (string) $this->t('Meeting agendas'),
        'url' => $this->href($s['agenda_url']),
        'new_window' => FALSE,
        'live_only' => $status_url !== '',
      ] + $this->buttonStyle($s, 'agenda', $style);
    }
    // 1.3.3: "Ver en español" opens the Spanish live stream page in a new
    // window. Like the agenda, it shows only while Live when automatic
    // status is on (always when it is off). The embedded player stays
    // English.
    if ($s['es_player_page_url'] !== '') {
      $buttons[] = [
        'label' => 'Ver en español',
        'lang' => 'es',
        'url' => $this->href($s['es_player_page_url']),
        'new_window' => TRUE,
        'live_only' => $status_url !== '',
      ] + $this->buttonStyle($s, 'agenda', $style);
    }
    if ($s['past_label'] !== '' && $past_url !== '') {
      $buttons[] = [
        'label' => $s['past_label'],
        'url' => $this->href($past_url),
        'new_window' => FALSE,
        'live_only' => FALSE,
      ] + $this->buttonStyle($s, 'past', $style);
    }

    $poster = $this->poster($s['poster_uuid'], $cache);
    // 1.3.2: the manual badge is hidden while automatic status is on, so
    // a stale "LIVE" can never sit next to an automatic "Recorded".
    $badge_text = $status_url !== '' ? '' : match ($s['badge']) {
      'live' => (string) $this->t('LIVE'),
      'custom' => $s['badge_text'],
      default => '',
    };
    $paragraphs = $s['description'] === '' ? [] : array_values(array_filter(array_map('trim', explode("\n\n", $s['description']))));

    $id = Html::getUniqueId('rls-' . substr(hash('sha256', $seed . $s['host'] . $s['kind'] . $s['stream_id']), 0, 10));
    $build = [
      '#type' => 'component',
      '#component' => 'ravnur_live_stream:live-stream-card',
      '#props' => [
        'id' => $id,
        'title' => $s['title'],
        'kind' => $s['kind'],
        'paragraphs' => $paragraphs,
        'badge' => $badge_text === '' ? 'none' : $s['badge'],
        'badge_text' => $badge_text,
        'schedule' => $s['schedule'],
        'layout' => $s['layout'],
        'corners' => $s['corners'],
        // A palette background (1.4.0) is the "palette" style plus --rls-bg.
        'style' => ComponentColors::isRef(StreamStyles::key($s['style'])) ? 'palette' : (StreamStyles::key($s['style']) ?: 'none'),
        'style_classes' => (string) $style['classes'],
        'dark' => (bool) $style['dark'],
        // 1.3.12: chosen text/accent colors as inline custom properties
        // ('' for the card style's colors, so older cards are unchanged).
        'color_style' => StreamStyles::colorStyle(StreamStyles::key($s['style']), (string) ($s['text_color'] ?? ''), (string) ($s['accent_color'] ?? '')),
        'play_src' => $play_src,
        'player_page_url' => $player_page === '' ? '' : $this->href($player_page),
        'poster_url' => $poster['url'] ?? '',
        'poster_width' => $poster['width'] ?? 0,
        'poster_height' => $poster['height'] ?? 0,
        'buttons' => $buttons,
        'play_button' => $this->playButton($s),
        'text_alt_url' => $s['text_alt_url'] === '' ? '' : $this->href($s['text_alt_url']),
        'text_alt_label' => $s['text_alt_label'],
        'skip_link' => $s['skip_link'],
        'captions_live' => $s['captions_live'],
        // The CC badge states a fact, so it needs the editor's captions
        // confirmation as well as the badge setting.
        'cc_badge' => $s['cc_badge'] && $s['captions_live'],
        // 1.4.1: live channels and events (not videos) say that a live
        // meeting may start muted (Ravnur's player, not the card).
        'live_note' => $s['kind'] !== 'media',
        // 1.4.9: the volume button needs a player about 620px wide; the
        // note says to use full screen on a small screen.
        'live_note_text' => $this->liveNoteText($s, $past_url),
        'player' => $s['player'],
        'close_button' => $this->closeButton($s),
        'status_url' => $status_url,
      ],
    ];
    $title = $this->heading($s, $heading);
    if ($title) {
      $build['#slots']['heading'] = $title;
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'ravnur_live_stream/button_fallback';
    }
    $cache->addCacheContexts(['theme']);
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Theme button classes and colour properties for one button.
   *
   * @param array<string, mixed> $s
   *   Normalized stream values.
   * @param string $button
   *   A StreamData::BUTTONS key.
   * @param array<string, mixed> $palette
   *   The card palette (its background is checked for outline text).
   *
   * @return array{variant: string, classes: list<string>, style: string}
   *   Button props.
   */
  protected function buttonStyle(array $s, string $button, array $palette): array {
    $style = (string) $s[$button . '_style'];
    $built = static::meckButton(ButtonStyles::build($style, (string) $s[$button . '_color'], 'rls', (string) $palette['background']), $style);
    return [
      'variant' => $style,
      'classes' => $built['classes'],
      'style' => $built['style'],
    ];
  }

  /**
   * Meck Buttons classes for a button left on the theme color (1.4.3).
   *
   * Primary is Meck Buttons Solid Orange, the other styles White Orange
   * (white fill, orange label and edge), so the card's buttons match the
   * rest of the page and follow the Meck Buttons styles set on the parent
   * site. A county color picked in the block keeps its custom colors.
   *
   * @param array{classes: list<string>, style: string} $built
   *   ButtonStyles::build() output.
   * @param string $style
   *   The ButtonStyles style key.
   *
   * @return array{classes: list<string>, style: string}
   *   The same, with Meck Buttons classes unless a color was picked.
   */
  public static function meckButton(array $built, string $style): array {
    // meck_component_base 1.6.0: build() already returns Meck Buttons.
    if (in_array('rls__button--custom', $built['classes'], TRUE) || in_array('meck-button', $built['classes'], TRUE)) {
      return $built;
    }
    return [
      'classes' => ['meck-button', $style === 'primary' ? 'meck-button--solid' : 'meck-button--white', 'meck-button--orange'],
      'style' => '',
    ];
  }

  /**
   * Theme button classes and colour properties for the Play button.
   *
   * The Play button (and the no-JavaScript watch link in its place) is the
   * site's Primary button, usa-button usa-button--secondary, like the Hero
   * buttons. It sits on the dark video frame, so only the filled style is
   * used; a county color gets white or dark text, whichever reaches 4.5:1.
   *
   * @param array<string, mixed> $s
   *   Normalized stream values.
   *
   * @return array{classes: list<string>, style: string}
   *   Button props.
   */
  protected function playButton(array $s): array {
    return static::meckButton(ButtonStyles::build('primary', (string) $s['play_color'], 'rls', '#1b1b1b'), 'primary');
  }

  /**
   * Theme button classes and colour properties for the overlay Close button.
   *
   * The overlay window is dark (#1b1b1b), like the gallery's dialog.
   *
   * @param array<string, mixed> $s
   *   Normalized stream values.
   *
   * @return array{variant: string, classes: list<string>, style: string}
   *   Button props.
   */
  protected function closeButton(array $s): array {
    $built = ButtonStyles::build((string) $s['close_style'], (string) $s['close_color'], 'rls', '#1b1b1b');
    return [
      'variant' => (string) $s['close_style'],
      'classes' => $built['classes'],
      'style' => $built['style'],
    ];
  }

  /**
   * Builds the card heading.
   *
   * @param array<string, mixed> $s
   *   Normalized stream values.
   * @param array<string, mixed>|null $heading
   *   Heading settings, or NULL for 1.0.x settings.
   *
   * @return array<string, mixed>
   *   The heading render array, or an empty array.
   */
  protected function heading(array $s, ?array $heading): array {
    if ($heading === NULL) {
      // 1.0.x: the stream heading, styled as H4 like before.
      $heading = ['heading_display' => '4'];
    }
    $heading = HeadingSettings::normalizeHeading($heading);
    if ($s['heading'] !== '') {
      $heading['heading'] = $s['heading'];
      $heading['heading_level'] = HeadingSettings::headingLevelValue($s['heading_level']);
      $heading = HeadingSettings::normalizeHeading($heading);
    }
    $classes = ['rls__heading'];
    if ($heading['heading_highlight'] === '') {
      // Without a meck highlight the card keeps its own accent bar.
      $classes[] = 'rls__heading--bar';
    }
    return HeadingSettings::buildHeading($heading, '', $classes);
  }

  /**
   * Returns the poster image URL and size for a media item.
   *
   * @return array{url: string, width: int, height: int}|null
   *   The poster, or NULL for the placeholder.
   */
  protected function poster(string $uuid, CacheableMetadata $cache): ?array {
    if ($uuid === '' || !$this->moduleHandler->moduleExists('media')) {
      return NULL;
    }
    $media = $this->entityRepository->loadEntityByUuid('media', $uuid);
    if (!$media instanceof MediaInterface) {
      // Show the poster again if a media item with this UUID appears.
      $cache->addCacheTags(['media_list']);
      return NULL;
    }
    $cache->addCacheableDependency($media);
    /** @var \Drupal\media\MediaInterface $media */
    /** @var \Drupal\image\Plugin\Field\FieldType\ImageItem|null $thumb */
    $thumb = $media->get('thumbnail')->first();
    $file = $thumb?->get('entity')->getValue();
    if (!$file instanceof FileInterface) {
      return NULL;
    }
    $cache->addCacheableDependency($file);
    return [
      'url' => $this->fileUrlGenerator->generateString((string) $file->getFileUri()),
      'width' => (int) ($thumb->get('width')->getValue() ?? 0),
      'height' => (int) ($thumb->get('height')->getValue() ?? 0),
    ];
  }

  /**
   * Turns a safe link (absolute or /path) into an href.
   */
  protected function href(string $link): string {
    if (str_starts_with($link, 'entity:node/')) {
      try {
        return Url::fromUri($link)->toString();
      }
      catch (\InvalidArgumentException) {
        return '';
      }
    }
    if (str_starts_with($link, '/')) {
      try {
        return Url::fromUserInput($link)->toString();
      }
      catch (\InvalidArgumentException) {
        return '';
      }
    }
    return $link;
  }

  /**
   * The muted-meeting note (1.4.9).
   *
   * Ravnur starts a live meeting that is on air muted. Its player shows the
   * volume button only from about 620px wide, which the card now gives it
   * on wide screens; on a small screen it appears in full screen. The card's watch button (for example "Watch on MeckTV") is
   * named as the other way to get sound.
   */
  protected function liveNoteText(array $s, string $past_url): string {
    if ($s['past_label'] !== '' && $past_url !== '') {
      return (string) $this->t('Live meetings may start muted. Use the player’s volume button (on a small screen, open the player full screen first), or use “@button.”', ['@button' => $s['past_label']]);
    }
    return (string) $this->t('Live meetings may start muted. Use the player’s volume button (on a small screen, open the player full screen first).');
  }

}
