<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Url;

/**
 * Builds the render array for one video (block and field share it).
 */
class VideoRenderer {

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ThumbnailCache $thumbnails,
  ) {}

  /**
   * Builds the youtube-embed component for a video.
   *
   * @param array<string, mixed> $video
   *   Video values (see VideoData::defaults()).
   * @param array<string, mixed> $display
   *   Display options (see VideoData::displayDefaults()).
   * @param string $seed
   *   A string unique to where the video lives; used for the HTML ID.
   *
   * @return array<string, mixed>
   *   A render array; empty (with cache metadata) when the link is invalid.
   */
  public function build(array $video, array $display, string $seed): array {
    $config = $this->configFactory->get('responsive_youtube.settings');
    $cache = CacheableMetadata::createFromObject($config);
    $video = VideoData::normalize($video);
    $display = VideoData::normalizeDisplay($display);
    $parsed = YouTubeUrl::parse($video['url']);
    if (!$parsed || $video['title'] === '') {
      $build = [];
      $cache->applyTo($build);
      return $build;
    }
    // 1.2.2 (#408): a generic stored title ("YouTube video player") becomes
    // the video's real title, for the heading, caption and Play button.
    if ($parsed['id'] !== NULL && ThumbnailCache::isGenericTitle($video['title'])) {
      $real = $this->thumbnails->title($parsed['id']);
      if ($real !== NULL) {
        $video['title'] = $real;
      }
      else {
        $cache->setCacheMaxAge(ThumbnailCache::RETRY_AFTER);
      }
    }
    $start = $video['start'] > 0 ? $video['start'] : $parsed['start'];
    $options = [
      'privacy' => (bool) ($config->get('privacy_enhanced') ?? TRUE),
      'start' => $start,
      'captions' => $display['captions'],
      'lang' => $display['cc_lang'],
      'autoplay' => FALSE,
    ];
    $aspect = $video['aspect'] ?: ($parsed['shorts'] ? '9x16' : '16x9');

    $poster = NULL;
    if ($display['facade'] && $parsed['id'] !== NULL) {
      switch ($config->get('poster') ?? 'local') {
        case 'local':
          $poster = $this->thumbnails->get($parsed['id']);
          if (!$poster) {
            // Try again later rather than caching the placeholder forever.
            $cache->setCacheMaxAge(ThumbnailCache::RETRY_AFTER);
          }
          break;

        case 'remote':
          $poster = [
            'url' => 'https://i.ytimg.com/vi/' . $parsed['id'] . '/hqdefault.jpg',
            'width' => 480,
            'height' => 360,
          ];
          break;
      }
    }

    $id = Html::getUniqueId('ryt-' . substr(hash('sha256', $seed . $video['url'] . $start), 0, 10));
    $build = [
      '#type' => 'component',
      '#component' => 'responsive_youtube:youtube-embed',
      '#props' => [
        'id' => $id,
        'title' => $video['title'],
        'aspect' => $aspect,
        'facade' => $display['facade'],
        'embed_src' => YouTubeUrl::embedUrl($parsed, $options),
        'play_src' => YouTubeUrl::embedUrl($parsed, ['autoplay' => TRUE] + $options),
        'watch_url' => YouTubeUrl::watchUrl($parsed, $start),
        'poster_url' => $poster['url'] ?? '',
        'poster_width' => $poster['width'] ?? 0,
        'poster_height' => $poster['height'] ?? 0,
        'show_title' => $display['show_title'],
        'skip_link' => $display['skip_link'],
        'transcript_url' => $this->href($video['transcript_url']),
        'described_url' => $this->href($video['described_url']),
        'captions_verified' => $video['captions_verified'],
      ],
    ];
    if (trim(strip_tags($video['transcript_value'], '<img><iframe><video><audio>')) !== '') {
      $build['#slots']['transcript'] = FormattedText::build((string) $video['transcript_value'], $video['transcript_format'] ?: NULL, 'a YouTube transcript');
    }
    $cache->applyTo($build);
    return $build;
  }

  /**
   * Turns a stored link (absolute, or a path on this site) into an href.
   */
  protected function href(string $link): string {
    if ($link === '') {
      return '';
    }
    if (str_starts_with($link, '/')) {
      try {
        // Adds the base path on sites installed in a subdirectory.
        return Url::fromUserInput($link)->toString();
      }
      catch (\Throwable) {
        return '';
      }
    }
    return $link;
  }

}
