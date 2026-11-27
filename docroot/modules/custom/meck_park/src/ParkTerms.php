<?php

declare(strict_types=1);

namespace Drupal\meck_park;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * The starting amenities and regions, and reading a park's terms.
 */
final class ParkTerms {

  /**
   * Amenities from the Figma Park Search design: name => Font Awesome icon.
   *
   * Recreation centers, pools, nature centers and pavilions are amenities,
   * not pages of their own.
   */
  public const AMENITIES = [
    'Amphitheater' => 'masks-theater',
    'BMX Biking' => 'bicycle',
    'Baseball' => 'baseball',
    'Basketball' => 'basketball',
    'Boat Ramp' => 'sailboat',
    'Disc Golf' => 'compact-disc',
    'Dog Park' => 'dog',
    'Fishing' => 'fish',
    'Golf' => 'golf-ball-tee',
    'Greenway' => 'person-walking',
    'Leisure Trail' => 'person-hiking',
    'Mountain Biking Trails' => 'person-biking',
    'Nature Center' => 'leaf',
    'Nature Preserve' => 'tree',
    'Outdoor Shelter' => 'campground',
    'Pavilion' => 'people-roof',
    'Pickleball' => 'table-tennis-paddle-ball',
    'Playground' => 'child-reaching',
    'Recreation Center' => 'building',
    'Restrooms' => 'restroom',
    'Skate Park' => 'person-skating',
    'Soccer' => 'futbol',
    'Splash Pad' => 'water',
    'Swimming' => 'person-swimming',
    'Tennis' => 'baseball-bat-ball',
    'Volleyball' => 'volleyball',
  ];

  /**
   * Regions from the Figma Park Search design.
   */
  public const REGIONS = ['North', 'Central', 'South'];

  /**
   * Adds the starting terms that are missing (by name).
   *
   * @return int
   *   Terms created.
   */
  public static function seed(EntityTypeManagerInterface $etm): int {
    $storage = $etm->getStorage('taxonomy_term');
    $created = 0;
    $weight = 0;
    foreach (self::AMENITIES as $name => $icon) {
      if (!$storage->loadByProperties(['vid' => 'meck_park_amenity', 'name' => $name])) {
        $storage->create([
          'vid' => 'meck_park_amenity',
          'name' => $name,
          'field_meck_icon' => static::joinIcon($icon, 'solid'),
          'weight' => $weight,
        ])->save();
        $created++;
      }
      $weight++;
    }
    foreach (self::REGIONS as $weight => $name) {
      if (!$storage->loadByProperties(['vid' => 'meck_park_region', 'name' => $name])) {
        $storage->create(['vid' => 'meck_park_region', 'name' => $name, 'weight' => $weight])->save();
        $created++;
      }
    }
    return $created;
  }

  /**
   * A saved icon as [style, name]: "style:name", or a bare name (Solid).
   */
  public static function splitIcon(string $value): array {
    $value = strtolower(trim($value));
    [$style, $name] = str_contains($value, ':') ? explode(':', $value, 2) : ['solid', $value];
    $style = preg_match('/^[a-z]+(-[a-z]+)*$/', $style) ? $style : 'solid';
    $name = preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name) ? $name : '';
    return [$style, $name];
  }

  /**
   * The value to save for a picked icon: "style:name", or '' for none.
   */
  public static function joinIcon(string $name, string $style): string {
    [$style, $name] = static::splitIcon(($style !== '' ? $style : 'solid') . ':' . $name);
    return $name === '' ? '' : $style . ':' . $name;
  }

}
