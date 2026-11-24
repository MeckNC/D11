<?php

/**
 * @file
 * Checks the hide flag round-trip and the visitor versus editor build.
 *
 * Run from the project root (the module's files sit at the pid_ws root):
 * php docroot/modules/custom/pid_ws/tests/hide-setting.php.
 */

declare(strict_types=1);

use Drupal\layout_builder\SectionComponent;
use Drupal\meck_lb_hide\HideSetting;

// 1.0.1: HideSetting uses core classes, so load the site's autoloader.
$autoload = NULL;
for ($dir = __DIR__; $dir !== dirname($dir); $dir = dirname($dir)) {
  foreach (['/autoload.php', '/docroot/autoload.php', '/vendor/autoload.php'] as $candidate) {
    if (is_file($dir . $candidate)) {
      $autoload = $dir . $candidate;
      break 2;
    }
  }
}
if ($autoload === NULL) {
  $autoload = '/var/www/html/vendor/autoload.php';
}
require $autoload;
if (!class_exists(SectionComponent::class)) {
  $core = dirname($autoload) . '/core/modules/layout_builder/src/SectionComponent.php';
  require is_file($core) ? $core : dirname($autoload, 2) . '/docroot/core/modules/layout_builder/src/SectionComponent.php';
}
if (!class_exists(HideSetting::class)) {
  require __DIR__ . '/../src/HideSetting.php';
}

$failed = 0;
$check = static function (bool $ok, string $message) use (&$failed): void {
  if ($ok) {
    echo "ok $message\n";
    return;
  }
  echo "FAIL $message\n";
  $failed++;
};

$component = new SectionComponent('11111111-1111-4111-8111-111111111111', 'content', ['id' => 'system_powered_by_block']);
$check(HideSetting::isHidden($component) === FALSE, 'missing flag is visible');

HideSetting::setHidden($component, TRUE);
$exported = $component->toArray();
$check(($exported['additional']['third_party_settings']['meck_lb_hide']['hidden'] ?? NULL) === 1, 'stores 1 on the component');
$restored = SectionComponent::fromArray($exported);
$check(HideSetting::isHidden($restored) === TRUE, 'reloads as hidden');

$component->set('third_party_settings', ['other_module' => ['keep' => 1]]);
HideSetting::setHidden($component, TRUE);
$settings = $component->get('third_party_settings');
$check(($settings['other_module']['keep'] ?? NULL) === 1, 'keeps another module setting');
$check(($settings['meck_lb_hide']['hidden'] ?? NULL) === 1, 'sets hidden beside other settings');

HideSetting::setHidden($component, FALSE);
$check(HideSetting::isHidden($component) === FALSE, 'stores 0 as visible');
$check($component->get('third_party_settings')['meck_lb_hide']['hidden'] === 0, 'explicit 0');

$source = ['#markup' => 'Office Hours Card', '#attributes' => ['class' => ['keep-me']]];
$public = HideSetting::alterBuild($source, FALSE);
$check(array_diff_key($public, ['#cache' => TRUE]) === [], 'visitors get an empty build');
$check(in_array('route', $public['#cache']['contexts'] ?? [], TRUE), 'visitor build varies by route');

$preview = HideSetting::alterBuild($source, TRUE, 'Hidden');
$check(($preview['#attributes']['class'][0] ?? '') === 'meck-lb-hide-preview', 'preview wrapper class');
$check(($preview['#attached']['library'][0] ?? '') === 'meck_lb_hide/preview', 'preview library');
$check(isset($preview['badge']), 'preview badge');
$check(($preview['content']['#markup'] ?? '') === 'Office Hours Card', 'preview keeps the block');
$check(in_array('keep-me', $preview['content']['#attributes']['class'] ?? [], TRUE), 'preview keeps block attributes');

if ($failed > 0) {
  fwrite(STDERR, "failures=$failed\n");
  exit(1);
}
echo "passed\n";
