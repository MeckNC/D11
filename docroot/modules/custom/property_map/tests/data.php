<?php

// phpcs:ignoreFile
// Pure data assertions. Stubs let this file run without a Drupal bootstrap.
namespace Drupal\meck_component_base {
  if (!class_exists(Heading::class, FALSE)) {
    class Heading {
      public const HIDDEN = 'hidden';
      public static function highlightOptions(): array {
        return ['' => 'None'];
      }
    }
  }
  if (!class_exists(AltText::class, FALSE)) {
    class AltText {
      public const MEDIA = 'media';
      public const DECORATIVE = 'decorative';
      public const CUSTOM = 'custom';
      public const MODES = [self::MEDIA, self::DECORATIVE, self::CUSTOM];
    }
  }
}
namespace {
require __DIR__ . '/../src/DirectoryData.php';
use Drupal\property_map\DirectoryData as D;
use Drupal\meck_component_base\AltText;
function check($ok, $message) { if (!$ok) { throw new RuntimeException($message); } echo "PASS $message\n"; }
$items = [];
for ($i = 0; $i < 23; $i++) { $items[] = ['id' => sprintf('%03d', $i), 'name' => 'Test ' . sprintf('%02d', $i), 'address' => 'Synthetic address', 'description' => $i === 22 ? 'needle' : '', 'category' => $i % 2 ? 'odd' : 'even']; }
$r = D::page($items, '', '', 0, 10);
check($r['total'] === 23 && count($r['items']) === 10 && $r['end'] === 10, 'initial batch and whole-set total');
$r = D::page($items, 'needle', '', 0, 10);
check($r['total'] === 1 && $r['items'][0]['id'] === '022', 'keyword searches unloaded description');
check(D::page($items, 'SYNTHETIC', 'odd', 0, 10)['total'] === 11, 'category and case-insensitive address intersection');
$r = D::page($items, '', '', 2, 10);
check(count($r['items']) === 3 && $r['start'] === 21 && $r['end'] === 23, 'partial final no-JS page range');
check(D::page($items, 'absent', '', 9, 10)['start'] === 0, 'empty results');
check(D::page($items, '', '', 9999, 10)['page'] === 2, 'out of range page clamps');
check(D::page([['id'=>'b','name'=>'same'],['id'=>'a','name'=>'same']], '', '', 0, 10)['items'][0]['id'] === 'a', 'stable unique tie-break');
check(D::coordinatesValid('0', '0') && !D::coordinatesValid('91', '0') && !D::coordinatesValid('', '') && !D::coordinatesValid('NAN', '0'), 'coordinate validation including zero');
check(D::safeUrl('https://example.org/x') && D::safeUrl('/path') && !D::safeUrl('//evil.test') && !D::safeUrl('javascript:alert(1)') && !D::safeUrl('/\\evil.test'), 'safe URL policy');
check(D::normalize([])['locations'] === [], 'no shipped location records');

check(D::normalize(['heading_center'=>1,'heading_none'=>0])['heading_center'] === TRUE, 'normalize schema booleans');
check(D::altMode(['alt' => 'A photo']) === AltText::CUSTOM, 'legacy alt text becomes custom mode');
check(D::altMode(['alt' => '']) === AltText::MEDIA, 'legacy empty alt uses the image alt');
check(D::altMode(['alt_mode' => 'decorative', 'alt' => 'x']) === AltText::DECORATIVE, 'saved decorative mode is kept');
check(D::normalize(['heading_display' => 'hidden'])['heading_display'] === 'hidden', 'hidden display heading is kept');
}
