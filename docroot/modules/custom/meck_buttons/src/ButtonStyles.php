<?php

declare(strict_types=1);

namespace Drupal\meck_buttons;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Palette;
use Drupal\meck_fontawesome\AllowedList;

/**
 * The Meck button styles: which palette color each tone uses (1.0.0).
 *
 * Mike's feature lock (meck-buttons-LOCK.md, Nov 19 2026):
 * - Q1: admins pick palette colors per tone and state only (fill, hover
 *   fill, White-style label). Sizes are fixed. A pick that fails 4.5:1 for
 *   a label, 3:1 for the outline or 3:1 for the focus ring is not saved.
 * - Q9-Q13: the defaults below (Figma node 1518:36 matched to the palette).
 * - Q14/Q15: the meck_fontawesome method. www keeps the styles in State
 *   (meck_buttons.styles) and publishes them at the public, read-only feed
 *   /meck-buttons/styles.json (palette color ids only). Every other site
 *   reads it on cron and when the page opens, keeps the last good copy
 *   (meck_buttons.remote) for 10 minutes and keeps it when www can't be
 *   reached. Which site is www, its address, the cache time and the
 *   box-only http switch all come from meck_fontawesome.
 * - Q16: the same colors on every site (refs, not per-site groups).
 * - Q17: the tokens are --meck-button-{tone}-bg, -bg-hover, -label and
 *   -outline (the outline is the fill), generated here as references to the
 *   Meck Colors core tokens.
 */
class ButtonStyles {

  public const STATE_SOURCE = 'meck_buttons.styles';
  public const STATE_REMOTE = 'meck_buttons.remote';
  public const STATE_STATUS = 'meck_buttons.remote_status';
  public const FORMAT = 'meck_buttons.styles/1';
  public const FEED_PATH = '/meck-buttons/styles.json';
  public const CACHE_TAG = 'meck_buttons:styles';
  public const DIRECTORY = 'public://meck-buttons';
  public const MAX_BYTES = 16384;

  /**
   * A palette ref: group/key or group/key:dark-1..6 / light-1..6.
   */
  public const REF_PATTERN = '/^[a-z0-9_]{1,64}\/[a-z0-9_]{1,64}(:(dark|light)-[1-6])?$/';

  /**
   * Tones in Figma's order, with their names (Q13: Lime Green is "Green").
   */
  public const TONES = [
    'blue' => 'Blue',
    'green' => 'Green',
    'teal' => 'Teal',
    'purple' => 'Purple',
    'orange' => 'Orange',
    'gold' => 'Gold',
    // 1.1.0: County 2020 palette tones.
    'red' => 'Red',
    'navy' => 'Navy',
    'grey' => 'Grey',
  ];

  /**
   * Tones a feed or saved copy may lack (added in 1.1.0).
   */
  public const OPTIONAL_TONES = ['red', 'navy', 'grey'];

  /**
   * The picks per tone (Q1).
   *
   * - bg: the fill. Solid default, White hover and the White outline.
   * - bg_hover: the Solid hover fill.
   * - label: the White-style label (White default).
   */
  public const FIELDS = ['bg', 'bg_hover', 'label'];

  /**
   * The locked defaults (Figma colors matched to the palette, Q9-Q13).
   */
  public const DEFAULTS = [
    'blue' => [
      'bg' => 'county_2027/bright_blue',
      'bg_hover' => 'county_2027/bright_blue:dark-1',
      'label' => 'county_2027/county_dark_blue:dark-3',
    ],
    'green' => [
      'bg' => 'county_2027/lime_green:dark-5',
      'bg_hover' => 'county_2027/lime_green:dark-6',
      'label' => 'county_2027/lime_green:dark-6',
    ],
    'teal' => [
      'bg' => 'county_2027/teal',
      'bg_hover' => 'county_2027/teal:dark-6',
      'label' => 'county_2027/teal:dark-6',
    ],
    'purple' => [
      'bg' => 'county_2027/purple',
      'bg_hover' => 'county_2027/purple:dark-6',
      'label' => 'county_2027/purple:dark-3',
    ],
    'orange' => [
      'bg' => 'county_2027/light_orange:dark-2',
      'bg_hover' => 'county_2027/light_orange:dark-6',
      'label' => 'county_2027/light_orange:dark-6',
    ],
    'gold' => [
      'bg' => 'county_2027/gold:dark-6',
      'bg_hover' => 'county_2027/gold:dark-3',
      'label' => 'county_2027/gold:dark-6',
    ],
    // 1.1.0: fills from the County 2020 palette. County 2020 colors have no
    // shades, so each hover is the nearest darker County 2020 or 2027 color.
    'red' => [
      'bg' => 'county_2020/poppy_red_adjusted',
      'bg_hover' => 'county_2027/burgundy',
      'label' => 'county_2020/poppy_red_adjusted',
    ],
    'navy' => [
      'bg' => 'county_2020/logo_blue',
      'bg_hover' => 'county_2027/county_blue',
      'label' => 'county_2020/logo_blue',
    ],
    'grey' => [
      'bg' => 'county_2020/dark_grey',
      'bg_hover' => 'county_2020/black',
      'label' => 'county_2020/dark_grey',
    ],
  ];

  /**
   * Solid labels, White-style fill and the inner focus ring (palette White).
   */
  public const WHITE = 'county_2027/white';

  /**
   * The outer focus ring (Q7: Navy #001E62).
   */
  public const NAVY = 'county_2027/navy';

  /**
   * WCAG minimums (Q1): label text, outline, focus ring.
   */
  public const MIN_LABEL = 4.5;
  public const MIN_OUTLINE = 3.0;
  public const MIN_FOCUS = 3.0;

  public function __construct(
    protected AllowedList $fontawesome,
    protected Palette $palette,
    protected ConfigFactoryInterface $configFactory,
    protected StateInterface $state,
    protected TimeInterface $time,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected LoggerChannelFactoryInterface $loggerFactory,
    protected FileSystemInterface $fileSystem,
  ) {}

  /**
   * TRUE on www (meck_fontawesome's setting).
   */
  public function isSource(): bool {
    return $this->fontawesome->isSource();
  }

  /**
   * The resolved county host shown on department sites.
   */
  public function sourceHost(): string {
    $host = AllowedList::hostOf($this->fontawesome->sourceUrl());
    return $host;
  }

  /**
   * The feed address on www.
   */
  public function feedUrl(): string {
    return $this->fontawesome->sourceUrl() . self::FEED_PATH;
  }

  /**
   * The styles in force on this site.
   *
   * @return array{tones: array, origin: string, updated: int}
   *   origin: 'www' (www's own saved styles), 'feed' (last good copy from
   *   www), or 'default' (nothing saved on www, or not read from www yet:
   *   the locked defaults).
   */
  public function current(bool $refresh = FALSE): array {
    if ($this->isSource()) {
      $saved = $this->state->get(self::STATE_SOURCE);
      return is_array($saved) && is_array($saved['tones'] ?? NULL)
        ? ['tones' => self::withDefaults($saved['tones'])] + $saved + ['origin' => 'www']
        : ['tones' => self::DEFAULTS, 'updated' => 0, 'origin' => 'default'];
    }
    if ($refresh) {
      $this->refreshIfStale();
    }
    $copy = $this->state->get(self::STATE_REMOTE);
    if (is_array($copy) && is_array($copy['tones'] ?? NULL)) {
      return ['tones' => self::withDefaults($copy['tones'])] + $copy + ['origin' => 'feed'];
    }
    // www's own saved styles, when the role can't be told (drush without
    // --uri on www, for example while the token library is rebuilt). Only
    // www ever saves them, so other sites never have any.
    $saved = $this->state->get(self::STATE_SOURCE);
    return is_array($saved) && is_array($saved['tones'] ?? NULL)
      ? ['tones' => self::withDefaults($saved['tones'])] + $saved + ['origin' => 'www']
      : ['tones' => self::DEFAULTS, 'updated' => 0, 'origin' => 'default'];
  }

  /**
   * Picks saved or read before a tone existed get that tone's defaults.
   *
   * 1.1.0 added Red, Navy and Grey: www's saved picks and the copies other
   * sites keep from www's feed have only the first 6 tones until www saves
   * again, so the missing tones use their locked defaults.
   */
  public static function withDefaults(array $tones): array {
    $out = [];
    foreach (array_keys(self::TONES) as $tone) {
      $out[$tone] = is_array($tones[$tone] ?? NULL) ? $tones[$tone] : self::DEFAULTS[$tone];
    }
    return $out;
  }

  /**
   * The tones in force: tone => [bg, bg_hover, label] refs.
   */
  public function tones(): array {
    return $this->current()['tones'];
  }

  /**
   * Checks the shape: every tone, the 3 picks each, valid ref syntax.
   *
   * 1.1.0: the 6 original tones are required; the County 2020 tones (Red,
   * Navy, Grey) may be missing, as in a feed from a www that has not been
   * updated yet, and then use their defaults. Unknown tones are refused.
   *
   * @return array|null
   *   The tones in Figma order, or NULL when anything is missing or wrong.
   */
  public static function cleanTones(mixed $tones): ?array {
    if (!is_array($tones) || array_diff(array_keys($tones), array_keys(self::TONES)) !== []) {
      return NULL;
    }
    $out = [];
    foreach (array_keys(self::TONES) as $tone) {
      if (!isset($tones[$tone]) && in_array($tone, self::OPTIONAL_TONES, TRUE)) {
        $out[$tone] = self::DEFAULTS[$tone];
        continue;
      }
      if (!is_array($tones[$tone] ?? NULL) || count($tones[$tone]) !== count(self::FIELDS)) {
        return NULL;
      }
      foreach (self::FIELDS as $field) {
        $ref = $tones[$tone][$field] ?? NULL;
        if (!is_string($ref) || !preg_match(self::REF_PATTERN, $ref)) {
          return NULL;
        }
        $out[$tone][$field] = $ref;
      }
    }
    return $out;
  }

  /**
   * Resolves a ref on this site: [label, hex, token] or NULL.
   */
  public function color(string $ref): ?array {
    $r = $this->palette->resolve($ref);
    if (!$r || empty($r['hex']) || empty($r['token'])) {
      return NULL;
    }
    return ['label' => (string) $r['label'], 'hex' => strtoupper((string) $r['hex']), 'token' => (string) $r['token']];
  }

  /**
   * The contrast problems of a set of picks (Q1). Empty = every pair passes.
   *
   * Pairs checked per tone (White = palette White, the Solid label and the
   * White-style fill; the focus ring is 2px White next to the button, then
   * 2px Navy outside it, Q7):
   * - White label on the fill (Solid default, White hover): 4.5:1.
   * - White label on the hover fill (Solid hover): 4.5:1.
   * - The White-style label on white (White default): 4.5:1.
   * - The White-style outline (the fill) on white: 3:1.
   * - The focus ring's White band next to the fill and the hover fill: 3:1.
   *
   * @return array
   *   [tone => [field => message]], one message per failing pick (the first
   *   failing pair for that pick).
   */
  public function problems(array $tones): array {
    $white = $this->color(self::WHITE)['hex'] ?? '#FFFFFF';
    $out = [];
    foreach (self::TONES as $tone => $tone_label) {
      $pick = [];
      foreach (self::FIELDS as $field) {
        $ref = (string) ($tones[$tone][$field] ?? '');
        $c = $ref !== '' ? $this->color($ref) : NULL;
        if (!$c) {
          $out[$tone][$field] = new TranslatableMarkup('@tone: "@ref" is not a Meck Colors palette color.', [
            '@tone' => $tone_label,
            '@ref' => $ref,
          ]);
          continue;
        }
        $pick[$field] = $c;
      }
      // Each check: [the picked color, the color it sits on or next to,
      // minimum, message]. Every check here is against palette White.
      $pairs = [];
      if (isset($pick['bg'])) {
        $pairs['bg'] = [
          [$pick['bg'], self::MIN_LABEL, 'fill_label'],
          [$pick['bg'], self::MIN_OUTLINE, 'outline'],
          [$pick['bg'], self::MIN_FOCUS, 'fill_focus'],
        ];
      }
      if (isset($pick['bg_hover'])) {
        $pairs['bg_hover'] = [
          [$pick['bg_hover'], self::MIN_LABEL, 'hover_label'],
          [$pick['bg_hover'], self::MIN_FOCUS, 'hover_focus'],
        ];
      }
      if (isset($pick['label'])) {
        $pairs['label'] = [
          [$pick['label'], self::MIN_LABEL, 'white_label'],
        ];
      }
      foreach ($pairs as $field => $checks) {
        foreach ($checks as [$named, $min, $kind]) {
          $ratio = ColorMath::contrast($named['hex'], $white);
          if ($ratio < $min) {
            $out[$tone][$field] = self::message($kind, [
              '@tone' => $tone_label,
              '@name' => $named['label'],
              '@hex' => $named['hex'],
              '@ratio' => self::ratio($ratio),
              '@min' => self::ratio($min),
            ]);
            break;
          }
        }
      }
    }
    return $out;
  }

  /**
   * The message for a failing pair (names the tone, color and ratio).
   */
  protected static function message(string $kind, array $args): TranslatableMarkup {
    return match ($kind) {
      'fill_label' => new TranslatableMarkup('@tone: white label on the fill @name (@hex) is @ratio; it needs @min.', $args),
      'outline' => new TranslatableMarkup('@tone: the White button outline @name (@hex) on white is @ratio; it needs @min.', $args),
      'fill_focus' => new TranslatableMarkup('@tone: the focus ring (white next to the button) on the fill @name (@hex) is @ratio; it needs @min.', $args),
      'hover_label' => new TranslatableMarkup('@tone: white label on the hover fill @name (@hex) is @ratio; it needs @min.', $args),
      'hover_focus' => new TranslatableMarkup('@tone: the focus ring (white next to the button) on the hover fill @name (@hex) is @ratio; it needs @min.', $args),
      default => new TranslatableMarkup('@tone: the White button label @name (@hex) on white is @ratio; it needs @min.', $args),
    };
  }

  /**
   * Formats a ratio as "4.47:1" (two decimals, never rounded up to a pass).
   */
  public static function ratio(float $ratio): string {
    return number_format(floor($ratio * 100) / 100, 2) . ':1';
  }

  /**
   * Saves www's picks (www only, after the form's checks).
   */
  public function save(array $tones): bool {
    $clean = self::cleanTones($tones);
    if (!$this->isSource() || $clean === NULL || $this->problems($clean) !== []) {
      return FALSE;
    }
    $this->state->set(self::STATE_SOURCE, ['tones' => $clean, 'updated' => $this->time->getCurrentTime()]);
    $this->invalidate();
    return TRUE;
  }

  /**
   * Clears what shows the styles: pages, the feed and the token library.
   */
  public function invalidate(): void {
    $this->invalidator->invalidateTags([self::CACHE_TAG, 'library_info']);
  }

  /**
   * Checks a decoded feed (shape only). Returns [tones, updated] or NULL.
   */
  public static function validateFeed(mixed $data): ?array {
    if (!is_array($data) || ($data['format'] ?? NULL) !== self::FORMAT) {
      return NULL;
    }
    $tones = self::cleanTones($data['tones'] ?? NULL);
    if ($tones === NULL) {
      return NULL;
    }
    return [
      'tones' => $tones,
      'updated' => is_int($data['updated'] ?? NULL) && $data['updated'] >= 0 ? $data['updated'] : 0,
    ];
  }

  /**
   * The public feed body (www only; NULL elsewhere).
   */
  public function feed(): ?array {
    if (!$this->isSource()) {
      return NULL;
    }
    $current = $this->current();
    return [
      'format' => self::FORMAT,
      'source' => $this->fontawesome->ownHost(),
      'updated' => (int) ($current['updated'] ?? 0),
      'tones' => $current['tones'],
    ];
  }

  /**
   * Last read of www's feed: [checked, ok, message, url].
   */
  public function status(): array {
    $defaults = ['checked' => 0, 'ok' => NULL, 'message' => '', 'url' => ''];
    return (array) $this->state->get(self::STATE_STATUS, []) + $defaults;
  }

  /**
   * Reads www's feed when the last read is older than the cache time.
   *
   * The cache time is meck_fontawesome's cache_ttl (10 minutes).
   */
  public function refreshIfStale(): void {
    if ($this->isSource()) {
      return;
    }
    $ttl = max(60, (int) ($this->configFactory->get('meck_fontawesome.settings')->get('cache_ttl') ?? 600));
    if ($this->status()['url'] !== $this->feedUrl() || $this->time->getCurrentTime() - (int) $this->status()['checked'] >= $ttl) {
      $this->refresh();
    }
  }

  /**
   * Reads www's feed now. Any failure keeps the last good copy.
   *
   * A copy is only kept when every color is in this site's palette and
   * every pair passes here too (Q16: the same colors on every site).
   *
   * @return bool
   *   TRUE when good styles were read (changed or not).
   */
  public function refresh(): bool {
    if ($this->isSource()) {
      return FALSE;
    }
    $url = $this->feedUrl();
    $ok = FALSE;
    $message = '';
    try {
      $raw = \Drupal::service('meck_regions.county_source')
        ->fetch(self::FEED_PATH, 600, TRUE, self::MAX_BYTES);
      // 1.5.1: say when www sent nothing usable (down, an error, or not
      // JSON), rather than calling an outage a format problem.
      if ($raw === NULL) {
        throw new \RuntimeException('www did not send the styles (no answer, an error, or not JSON)');
      }
      $styles = static::validateFeed($raw);
      if ($styles === NULL) {
        throw new \RuntimeException('the styles were not in the expected format');
      }
      if ($this->problems($styles['tones']) !== []) {
        throw new \RuntimeException('a color is not in this site\'s palette or fails contrast here');
      }
      $old = $this->state->get(self::STATE_REMOTE);
      $this->state->set(self::STATE_REMOTE, $styles + ['fetched' => $this->time->getCurrentTime()]);
      if (!is_array($old) || ($old['tones'] ?? NULL) !== $styles['tones']) {
        $this->invalidate();
      }
      $ok = TRUE;
      $message = 'read';
    }
    catch (\Throwable $e) {
      $message = $e->getMessage();
      $this->loggerFactory->get('meck_buttons')->warning('Could not read the Meck button styles from www (@url): @m. The last good copy is kept.', [
        '@url' => $url,
        '@m' => $message,
      ]);
    }
    $this->state->set(self::STATE_STATUS, [
      'checked' => $this->time->getCurrentTime(),
      'ok' => $ok,
      'message' => $message,
      'url' => $url,
    ]);
    return $ok;
  }

  /**
   * The generated token CSS for the styles in force.
   *
   * Each token points at the Meck Colors core token of the picked color,
   * with that color's hex as the fallback, so the palette stays the one
   * source of every color.
   */
  public function css(?array $tones = NULL): string {
    $tones ??= $this->tones();
    $lines = [];
    foreach (array_keys(self::TONES) as $tone) {
      $c = [];
      foreach (self::FIELDS as $field) {
        $c[$field] = $this->color((string) ($tones[$tone][$field] ?? '')) ?? $this->color(self::DEFAULTS[$tone][$field]);
      }
      if (in_array(NULL, $c, TRUE)) {
        continue;
      }
      $value = static fn(array $x): string => 'var(' . $x['token'] . ', ' . $x['hex'] . ')';
      $lines[] = '  --meck-button-' . $tone . '-bg: ' . $value($c['bg']) . ';';
      $lines[] = '  --meck-button-' . $tone . '-bg-hover: ' . $value($c['bg_hover']) . ';';
      $lines[] = '  --meck-button-' . $tone . '-label: ' . $value($c['label']) . ';';
      $lines[] = '  --meck-button-' . $tone . '-outline: ' . $value($c['bg']) . ';';
    }
    return "/* Meck Buttons: generated from the button styles in force. Do not edit. */\n:root {\n" . implode("\n", $lines) . "\n}\n";
  }

  /**
   * The generated token stylesheet URI, written if missing; NULL if not.
   */
  public function cssUri(): ?string {
    $css = $this->css();
    $uri = self::DIRECTORY . '/meck-buttons-' . substr(hash('sha256', $css), 0, 12) . '.css';
    if (file_exists($uri)) {
      return $uri;
    }
    try {
      $dir = self::DIRECTORY;
      if (!$this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
        return NULL;
      }
      $replace = FileExists::Replace;
      $this->fileSystem->saveData($css, $uri, $replace);
      $this->pruneOldFiles($uri);
      return $uri;
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * Keeps the 3 newest generated files in our own folder.
   */
  protected function pruneOldFiles(string $current): void {
    $files = glob($this->fileSystem->realpath(self::DIRECTORY) . '/meck-buttons-*.css') ?: [];
    usort($files, static fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($files, 3) as $file) {
      if (basename($file) !== basename($current)) {
        @unlink($file);
      }
    }
  }

}
