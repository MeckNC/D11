<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Value helpers for one stream card (shared by the block and the field).
 *
 * Everything is stored as parsed, plain values. Text is stripped of markup
 * and printed escaped by Twig; links must be absolute http(s) links or paths
 * on this site.
 */
final class StreamData {

  public const TITLE_MAX = 255;
  public const TEXT_MAX = 1000;
  public const SHORT_MAX = 128;
  public const BADGE_MAX = 24;

  /**
   * Channel to watch for Live when neither the card nor the site sets one:
   * the Board of County Commissioners channel on MeckTV's Ravnur portal.
   */
  public const DEFAULT_STATUS_CHANNEL = 'WRkqyx';

  /**
   * Default values.
   *
   * @return array<string, mixed>
   *   Defaults.
   */
  public static function defaults(): array {
    return [
      // Parsed embed: host, kind (live, event, media) and id.
      'host' => '',
      'kind' => '',
      'stream_id' => '',
      // Accessible name of the iframe and the Play button.
      'title' => '',
      // Card text.
      'heading' => '',
      'heading_level' => 'h2',
      'description' => '',
      'badge' => 'none',
      'badge_text' => '',
      'schedule' => '',
      'layout' => 'media_right',
      'style' => '',
      // 1.3.12: card text and accent bar colors (palette refs), '' for the
      // card style's own colors. Cards saved before 1.3.12 have neither key
      // and render as before.
      'text_color' => '',
      'accent_color' => '',
      // Player corners: 'rounded' (12px) or 'square'. Blocks and field
      // items saved before 1.2.4 have no value and render rounded.
      'corners' => 'rounded',
      // Poster: a media item, by UUID (empty: styled placeholder).
      'poster_uuid' => '',
      // Buttons.
      // 1.5.0: the main ("Watch past meetings") button can be turned off,
      // for players that are not about Board meetings (Parks' MeckTV).
      'past_show' => TRUE,
      'past_label' => 'Watch Past BOCC Meetings',
      'past_url' => '',
      // Unused since 1.3.1 (the new-window button was removed). Kept so
      // stored cards still match the config schema.
      'new_window' => FALSE,
      'player_page_url' => '',
      // New cards suggest "Meeting agendas"; saved cards keep their text.
      'agenda_label' => 'Meeting agendas',
      'agenda_url' => '',
      // Button style (ButtonStyles::STYLES) and color ('' = theme color).
      'past_style' => 'primary',
      'past_color' => '',
      'window_style' => 'secondary',
      'window_color' => '',
      'agenda_style' => 'secondary',
      'agenda_color' => '',
      // Play button color ('' = theme color); it is always the site's
      // Primary (filled) button because it sits on the video poster.
      'play_color' => '',
      // Accessibility.
      // 1.3.2: ticked for new cards (MeckTV and the Board streams carry
      // live captions). Saved blocks and field items always store this
      // value, so they keep theirs.
      'captions_live' => TRUE,
      'text_alt_label' => '',
      'text_alt_url' => '',
      'skip_link' => TRUE,
      // 1.4.1: "Start playing automatically, muted" (autostart_muted) and
      // "Try to start with sound" (try_sound) were removed: nothing plays
      // before Play, and Play always starts with sound (autostart=1, never
      // mute=1). ravnur_live_stream_post_update_click_play_with_sound()
      // removes the keys from saved cards; any left are ignored.
      // Ravnur player parameters.
      'countdown' => TRUE,
      'allowfullscreen' => TRUE,
      // 1.3.0. Cards saved before 1.3.0 have none of these keys and get
      // these defaults, so they render as in 1.2.4 apart from the CC badge,
      // which only shows when "Live captions are provided" is ticked.
      // "CC Captions available" text badge on the poster.
      'cc_badge' => TRUE,
      // Unused since 1.3.3 (the English | Español switch was removed; the
      // embedded player is always English). Kept so stored cards still
      // match the config schema; normalize() empties them.
      'es_host' => '',
      'es_kind' => '',
      'es_id' => '',
      'es_title' => '',
      // 1.3.3: the Spanish live stream page. A "Ver en español" button
      // (new window) after the agenda button, shown only while Live.
      'es_player_page_url' => '',
      // Unused since 1.3.3 (Pop out player and Theater mode were removed).
      'popout' => FALSE,
      'theater' => FALSE,
      // Automatic "Live / Recorded" status.
      'live_status' => FALSE,
      // 1.3.3: channel whose live event drives the status ('' = the site
      // default, BOCC WRkqyx).
      'status_channel' => '',
      // 1.3.3: where the stream plays: 'inline' (in place, the default) or
      // 'dialog' (a large overlay window, like Responsive YouTube Gallery).
      'player' => 'inline',
      // Overlay Close button style and color.
      'close_style' => 'secondary_dark_bg',
      'close_color' => '',
    ];
  }

  /**
   * Buttons with style and color settings => default style.
   *
   * The defaults match 1.1.x: the main button was filled, the others outlined.
   */
  public const BUTTONS = [
    'past' => 'primary',
    'window' => 'secondary',
    'agenda' => 'secondary',
    'close' => 'secondary_dark_bg',
  ];

  /**
   * Keys stored as their own field columns (the rest go in "options").
   */
  public const COLUMNS = ['host', 'kind', 'stream_id', 'title', 'captions_live'];

  /**
   * Heading levels.
   *
   * @return array<string, string>
   *   Options.
   */
  public static function headingLevels(): array {
    return ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6'];
  }

  /**
   * Badge options.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function badgeOptions(): array {
    return [
      'none' => new TranslatableMarkup('No badge'),
      'live' => new TranslatableMarkup('LIVE'),
      'custom' => new TranslatableMarkup('Custom text'),
    ];
  }

  /**
   * Layout options.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function layoutOptions(): array {
    return [
      'media_right' => new TranslatableMarkup('Video right of text (like the homepage MeckTV section)'),
      'media_left' => new TranslatableMarkup('Video left of text'),
      'media_full' => new TranslatableMarkup('Full-width video, text below'),
      'media_only' => new TranslatableMarkup('Video only'),
    ];
  }

  /**
   * Player corner style options.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function cornerOptions(): array {
    return [
      'rounded' => new TranslatableMarkup('Rounded'),
      'square' => new TranslatableMarkup('Square'),
    ];
  }

  /**
   * Where the stream plays (1.3.3).
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function playerOptions(): array {
    return [
      'inline' => new TranslatableMarkup('Play in place (default)'),
      'dialog' => new TranslatableMarkup('Play in a large overlay window'),
    ];
  }

  /**
   * A Ravnur channel id, or '' (also accepts a /embed/live/{id} link).
   */
  public static function channel(string $value): string {
    $value = trim($value);
    if (preg_match('~/embed/live/(' . RavnurUrl::ID_PATTERN . ')(?:[?#].*)?$~', $value, $m)) {
      $value = $m[1];
    }
    return preg_match('/^' . RavnurUrl::ID_PATTERN . '$/', $value) && !str_contains($value, '/') ? $value : '';
  }

  /**
   * Normalizes stored or submitted values.
   *
   * @param array<string, mixed> $values
   *   Raw values; a field item's "options" map is merged in.
   *
   * @return array<string, mixed>
   *   Clean values with every key from defaults().
   */
  public static function normalize(array $values): array {
    if (isset($values['options']) && is_array($values['options'])) {
      $values += $values['options'];
    }
    $d = self::defaults();
    $v = array_intersect_key($values, $d) + $d;
    $out = [];
    $out['host'] = RavnurUrl::isRavnurHost(strtolower((string) $v['host'])) ? strtolower((string) $v['host']) : '';
    $out['kind'] = isset(RavnurUrl::KINDS[(string) $v['kind']]) ? (string) $v['kind'] : '';
    $out['stream_id'] = preg_match('/^' . RavnurUrl::ID_PATTERN . '$/', (string) $v['stream_id']) ? (string) $v['stream_id'] : '';
    if ($out['host'] === '' || $out['kind'] === '' || $out['stream_id'] === '') {
      $out['host'] = $out['kind'] = $out['stream_id'] = '';
    }
    $out['title'] = self::text($v['title'], self::TITLE_MAX);
    $out['heading'] = self::text($v['heading'], self::TITLE_MAX);
    $out['heading_level'] = isset(self::headingLevels()[(string) $v['heading_level']]) ? (string) $v['heading_level'] : 'h2';
    $out['description'] = self::text($v['description'], self::TEXT_MAX, TRUE);
    // 1.3.1: the static always-on badge ('always') was removed; cards that
    // still store it get no badge (unknown values fall back to 'none').
    $out['badge'] = isset(self::badgeOptions()[(string) $v['badge']]) ? (string) $v['badge'] : 'none';
    $out['badge_text'] = self::text($v['badge_text'], self::BADGE_MAX);
    if ($out['badge'] === 'custom' && $out['badge_text'] === '') {
      $out['badge'] = 'none';
    }
    $out['schedule'] = self::text($v['schedule'], self::TITLE_MAX);
    $out['layout'] = isset(self::layoutOptions()[(string) $v['layout']]) ? (string) $v['layout'] : 'media_right';
    // 1.3.12: the background picker submits a palette ref; it is saved as
    // the card style key (theme class name), as before.
    $out['style'] = preg_match('/^[a-z0-9_\/-]{1,64}$/', (string) $v['style']) ? StreamStyles::key((string) $v['style']) : '';
    $out['text_color'] = StreamStyles::textColor($v['text_color'], $out['style']);
    $out['accent_color'] = StreamStyles::accentColor($v['accent_color'], $out['style']);
    $out['corners'] = isset(self::cornerOptions()[(string) $v['corners']]) ? (string) $v['corners'] : 'rounded';
    $out['poster_uuid'] = preg_match('/^[0-9a-f-]{36}$/', (string) $v['poster_uuid']) ? (string) $v['poster_uuid'] : '';
    $out['past_show'] = (bool) $v['past_show'];
    $out['past_label'] = self::text($v['past_label'], self::SHORT_MAX);
    $out['past_url'] = self::safeLink((string) $v['past_url']);
    $out['new_window'] = FALSE;
    $out['player_page_url'] = self::safeLink((string) $v['player_page_url']);
    $out['agenda_label'] = self::text($v['agenda_label'], self::SHORT_MAX);
    $out['agenda_url'] = self::safeLink((string) $v['agenda_url']);
    foreach (self::BUTTONS as $button => $default_style) {
      $out[$button . '_style'] = ButtonStyles::style($v[$button . '_style'], $default_style);
      $out[$button . '_color'] = ButtonStyles::color($v[$button . '_color']);
    }
    $out['play_color'] = ButtonStyles::color($v['play_color']);
    $out['captions_live'] = (bool) $v['captions_live'];
    $out['text_alt_label'] = self::text($v['text_alt_label'], self::SHORT_MAX);
    $out['text_alt_url'] = self::safeLink((string) $v['text_alt_url']);
    $out['skip_link'] = (bool) $v['skip_link'];
    $out['countdown'] = (bool) $v['countdown'];
    $out['allowfullscreen'] = (bool) $v['allowfullscreen'];
    $out['cc_badge'] = (bool) $v['cc_badge'];
    // 1.3.3: the Spanish embed, Pop out and Theater mode are gone; old
    // values are ignored.
    $out['es_host'] = $out['es_kind'] = $out['es_id'] = $out['es_title'] = '';
    $out['es_player_page_url'] = self::safeLink((string) $v['es_player_page_url']);
    $out['popout'] = FALSE;
    $out['theater'] = FALSE;
    $out['live_status'] = (bool) $v['live_status'];
    $out['status_channel'] = self::channel((string) $v['status_channel']);
    $out['player'] = isset(self::playerOptions()[(string) $v['player']]) ? (string) $v['player'] : 'inline';
    return $out;
  }

  /**
   * Splits normalized values into field columns and the options map.
   *
   * @param array<string, mixed> $values
   *   Normalized values.
   *
   * @return array<string, mixed>
   *   Field item values.
   */
  public static function toFieldItem(array $values): array {
    $values = self::normalize($values);
    $item = array_intersect_key($values, array_flip(self::COLUMNS));
    $item['options'] = array_diff_key($values, $item);
    return $item;
  }

  /**
   * Plain text: tags stripped, whitespace collapsed, length limited.
   */
  public static function text(mixed $value, int $max, bool $multiline = FALSE): string {
    $text = strip_tags(is_scalar($value) ? (string) $value : '');
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = $multiline
      ? trim((string) preg_replace(["/[^\S\n]+/u", "/\n{3,}/"], [' ', "\n\n"], $text))
      : trim((string) preg_replace('/\s+/u', ' ', $text));
    return mb_substr($text, 0, $max);
  }

  /**
   * Returns the link if it is an absolute http(s) URL or a site path.
   *
   * Also accepts a node link, "entity:node/123" (rendered as the node's
   * alias). javascript:, data: and every other scheme are refused.
   *
   * Refuses control characters, spaces, quotes, angle brackets, backslashes,
   * backticks and protocol-relative links ("//host").
   */
  public static function safeLink(string $link): string {
    $link = trim($link);
    if ($link === '' || strlen($link) > 2048) {
      return '';
    }
    if (preg_match('/[\x00-\x20\x7F"\'<>\\\\`]/', $link)) {
      return '';
    }
    if (preg_match('/^entity:node\/[1-9][0-9]{0,9}$/', $link)) {
      return $link;
    }
    if (str_starts_with($link, '/') && !str_starts_with($link, '//')) {
      return UrlHelper::isValid($link) ? $link : '';
    }
    $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], TRUE) && UrlHelper::isValid($link, TRUE) && parse_url($link, PHP_URL_HOST)) {
      return $link;
    }
    return '';
  }

}
