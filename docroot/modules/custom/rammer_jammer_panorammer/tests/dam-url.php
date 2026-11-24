<?php

/**
 * URL shaping for embed-mode DAM panoramas. No Drupal bootstrap.
 */

require dirname(__DIR__) . '/src/DamPanoramaSource.php';

use Drupal\rammer_jammer_panorammer\DamPanoramaSource;

$failed = 0;
$check = static function (bool $ok, string $name) use (&$failed): void {
  echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
  if (!$ok) {
    $failed++;
  }
};

$original = 'https://mecknc.widen.net/content/example-id/original/4011.JPG?u=example&download=true';
$scaled = DamPanoramaSource::scaledJpeg($original);
$parts = parse_url($scaled);
parse_str($parts['query'] ?? '', $query);
$check(($parts['host'] ?? '') === 'mecknc.widen.net', 'host is kept');
$check(str_contains($parts['path'] ?? '', '/content/example-id/jpeg/4011.jpeg'), 'jpeg rendition path');
$check(($query['w'] ?? '') === '4096' && ($query['h'] ?? '') === '2048', '4096x2048 size');
$check(($query['u'] ?? '') === 'example', 'existing query parameter kept');
$check(!isset($query['download']), 'download flag removed');
$check(DamPanoramaSource::scaledJpeg('not a url') === 'not a url', 'unrecognized URL unchanged');

echo ($failed === 0 ? 'ok' : 'failed') . " $failed\n";
exit($failed === 0 ? 0 : 1);
