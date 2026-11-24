<?php

/**
 * @file
 * Button color mapping and block form notice checks (drush php:script).
 */

use Drupal\Core\Form\FormState;
use Drupal\responsive_youtube_gallery\ButtonStyles;
use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
use Drupal\responsive_youtube_gallery\YouTubeData;

$fail = 0;
$check = function (string $name, $got, $want) use (&$fail): void {
  if ($got === $want) {
    echo "PASS $name\n";
    return;
  }
  $fail++;
  echo "FAIL $name: got " . var_export($got, TRUE) . " want " . var_export($want, TRUE) . "\n";
};

$check('plain poppy red maps to adjusted', ButtonStyles::color('primary-color-poppy-red'), 'primary-color-poppy-red-adjusted');
$check('adjusted stays', ButtonStyles::color('primary-color-poppy-red-adjusted'), 'primary-color-poppy-red-adjusted');
$check('teal stays', ButtonStyles::color('primary-color-teal'), 'primary-color-teal');
$check('empty is theme', ButtonStyles::color(''), '');
$check('unknown is theme', ButtonStyles::color('not-a-color'), '');
$check('plain poppy not offered', array_key_exists('primary-color-poppy-red', ButtonStyles::colorOptions()), FALSE);
$check('adjusted is offered', array_key_exists('primary-color-poppy-red-adjusted', ButtonStyles::colorOptions()), TRUE);


$m = VideoGalleryBuilder::migrateButtons([
  'button_color_carousel' => 'primary-color-teal',
  'button_color_stop' => 'primary-color-teal',
  'button_color_player' => '',
  'button_color_play' => 'primary-color-teal',
  'button_style_carousel' => 'secondary',
  'button_style_stop' => 'primary',
]);
$check('majority color is teal', $m['button_color'], 'primary-color-teal');
$check('color copied to play', $m['button_color_play'], 'primary-color-teal');
$check('style tie keeps first (carousel secondary)', $m['button_style'], 'secondary');
$check('stop style follows the pair', $m['button_style_stop'], 'secondary');
$check('player style stays dark-bg', $m['button_style_player'], 'secondary_dark_bg');

$kept = VideoGalleryBuilder::migrateButtons(['button_color' => 'primary-color-purple', 'button_style' => 'primary']);
$check('existing pair is kept', $kept['button_color'], 'primary-color-purple');
$check('existing style is kept', $kept['button_style'], 'primary');

$poppy = VideoGalleryBuilder::migrateButtons(['button_color_play' => 'primary-color-poppy-red']);
$check('plain poppy becomes adjusted', $poppy['button_color'], 'primary-color-poppy-red-adjusted');

// 1.5.5: tray notices. Build the block form the way Layout Builder does.
$form_text = function (array $config): array {
  $block = \Drupal::service('plugin.manager.block')->createInstance('responsive_youtube_gallery', $config);
  $form_state = new FormState();
  $form = $block->blockForm([], $form_state);
  $info = $form['key_info'] ?? [];
  $note = isset($form['captions_warning']) ? (string) \Drupal::service('renderer')->renderInIsolation($form['captions_warning']) : '';
  return [
    'key_class' => implode(' ', $info['#attributes']['class'] ?? []),
    'key_text' => (string) ($info['text']['#markup'] ?? ''),
    'captions' => strip_tags($note),
    'library' => in_array('responsive_youtube_gallery/block_form', $form['#attached']['library'] ?? [], TRUE),
  ];
};
$state = \Drupal::state();
$cache = \Drupal::cache();
$saved_key = $state->get(YouTubeData::STATE_KEY);
$saved_failure = $cache->get(YouTubeData::CID_FAILURE);
try {
  $state->delete(YouTubeData::STATE_KEY);
  $cache->delete(YouTubeData::CID_FAILURE);
  $new = $form_text([]);
  $check('new block: no empty captions note', $new['captions'], '');
  $check('new block: block_form CSS attached', $new['library'], TRUE);
  $check('no key: warning note', str_contains($new['key_class'], 'ryg-form-info--warning'), TRUE);
  $check('no key: no failure', \Drupal::service('responsive_youtube_gallery.youtube_data')->lastFailure(), NULL);

  $untitled = $form_text(['videos' => [
    [
      'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
      'title' => '',
      'captions_verified' => FALSE,
      'cc' => 'auto',
    ],
  ]]);
  $check('link without title is named Video 1', str_contains($untitled['captions'], 'captions: Video 1.'), TRUE);
  $titled = $form_text(['videos' => [
    [
      'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
      'title' => 'Example program overview',
      'captions_verified' => FALSE,
      'cc' => 'auto',
    ],
  ]]);
  $check('titled video listed', str_contains($titled['captions'], 'captions: Example program overview.'), TRUE);
  $ok = $form_text(['videos' => [
    [
      'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
      'title' => 'A',
      'captions_verified' => TRUE,
      'cc' => 'auto',
    ],
  ]]);
  $check('verified video: no captions note', $ok['captions'], '');

  // A saved key that YouTube refuses: the note says so (simulated failure).
  $state->set(YouTubeData::STATE_KEY, 'test-not-a-real-key');
  $now = \Drupal::time()->getRequestTime();
  $cache->set(YouTubeData::CID_FAILURE, [
    'message' => 'YouTube says the key is not valid. Check that it was copied in full.',
    'time' => $now,
  ], $now + 60, [YouTubeData::CACHE_TAG]);
  $bad = $form_text([]);
  $check('failing key: warning note', str_contains($bad['key_class'], 'ryg-form-info--warning'), TRUE);
  $check('failing key: says YouTube did not answer', str_contains($bad['key_text'], 'did not answer with it'), TRUE);
  $check('failing key: reason shown', str_contains($bad['key_text'], 'not valid'), TRUE);
  $check('failing key: key never shown', str_contains($bad['key_text'], 'test-not-a-real-key'), FALSE);
  $cache->delete(YouTubeData::CID_FAILURE);
  $good = $form_text([]);
  $check('working key: ok note', str_contains($good['key_class'], 'ryg-form-info--ok'), TRUE);
  $check('working key: plain text', str_contains($good['key_text'], 'Uses the site’s YouTube API key (saved).'), TRUE);
}
finally {
  $saved_key === NULL ? $state->delete(YouTubeData::STATE_KEY) : $state->set(YouTubeData::STATE_KEY, $saved_key);
  $saved_failure ? $cache->set(YouTubeData::CID_FAILURE, $saved_failure->data, $saved_failure->expire, $saved_failure->tags) : $cache->delete(YouTubeData::CID_FAILURE);
}

// 1.5.5: tray CSS keeps the notices readable whatever the tray does.
$css = file_get_contents(__DIR__ . '/../css/block-form.css');
$check('tray notice text color forced', (bool) preg_match('/#drupal-off-canvas-wrapper \.ryg-form-info,[^{]*\{[^}]*color: #1b1b1b !important/s', $css), TRUE);
$check('tray notice light background', (bool) preg_match('/ryg-form-info--warning \{[^}]*background: #fff8e5 !important/s', $css), TRUE);
$check('tray link focus ring', (bool) preg_match('/ryg-form-info a:focus-visible \{[^}]*outline: 3px solid #00437a !important/s', $css), TRUE);
$check('no dark tray notice left', str_contains($css, 'background: #2b2b2b'), FALSE);

echo $fail ? "FAILED $fail\n" : "ALL checks PASS\n";
if ($fail) {
  throw new \RuntimeException('checks failed');
}
