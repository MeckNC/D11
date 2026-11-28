<?php

declare(strict_types=1);

namespace Drupal\meck_park;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * The starting amenities and regions, and reading a park's terms.
 */
final class ParkTerms {

  /**
   * Amenities given a county icon (1.0.1): name => [old icon, county icon].
   *
   * The 10002 update moves a term still on the old icon over.
   */
  public const COUNTY_ICONS = [
    'Playground' => ['child-reaching', 'playground'],
    'Swings' => ['child', 'swings'],
    'Indoor Pavilion' => ['house-chimney-user', 'indoor-pavilion'],
    'Gazebo' => ['people-roof', 'gazebo'],
    'Skate Park' => ['person-skating', 'skatepark'],
  ];

  /**
   * The park amenities: name => Font Awesome icon (Solid).
   *
   * Racquet, pickleball, table-picnic, court-sport, flying-disc, fishing-rod
   * and cabin are Font Awesome Pro icons (Meck Font Awesome ships Pro).
   * Playground, Swings, Indoor Pavilion, Gazebo and Skate Park use the
   * county's own icons from its Font Awesome Kit (Meck Font Awesome 1.1.0),
   * which every site may use.
   *
   * From the county GIS Park Locations layer's amenity flags, as approved
   * (Nov. 27, 2026), most common first: see ParkImport::FLAGS. Nature
   * centers count as Nature Preserve; mountain bike and bike trails are one;
   * walking and running trails are one; boating and sailing are one.
   */
  public const AMENITIES = [
    'Playground' => 'playground',
    'Parking' => 'square-parking',
    'Swings' => 'swings',
    'Outdoor Shelter' => 'person-shelter',
    'Walking and Running Trails' => 'person-running',
    'Basketball' => 'basketball',
    'Multipurpose Field' => 'flag',
    'Restrooms' => 'restroom',
    'Picnic Area' => 'table-picnic',
    'Ball Field' => 'court-sport',
    'Tennis' => 'racquet',
    'Volleyball' => 'volleyball',
    'Greenway Access' => 'person-walking',
    'Nature Preserve' => 'tree',
    'Fishing' => 'fishing-rod',
    'Batting Cage' => 'baseball',
    'Indoor Pavilion' => 'indoor-pavilion',
    'Disc Golf' => 'flying-disc',
    'Mountain Biking Trails' => 'person-biking',
    'Pickleball' => 'pickleball',
    'Dog Park' => 'dog',
    'Dock or Pier' => 'anchor',
    'Splash Pad' => 'water',
    'Amphitheater' => 'masks-theater',
    'Boating and Sailing' => 'sailboat',
    'Horseshoes' => 'magnet',
    'Gaga Ball' => 'circle-dot',
    'Gazebo' => 'gazebo',
    'NFL Play 60' => 'football',
    'Historic Site' => 'cabin',
    'Motor Boating' => 'ship',
    'Skate Park' => 'skatepark',
    'BMX Biking' => 'bicycle',
    'Bocce' => 'bowling-ball',
    'Conference Center' => 'people-group',
    'Swimming' => 'person-swimming',
    'Table Tennis' => 'table-tennis-paddle-ball',
    'Horseback Riding' => 'horse',
    'RC Flying Field' => 'plane',
    'Shuffleboard' => 'hockey-puck',
  ];

  /**
   * Regions from the Figma Park Search design.
   */
  public const REGIONS = ['North', 'Central', 'South'];

  /**
   * Park types, from the county GIS layer's types.
   *
   * Nature preserves are an amenity, so they are Community parks here.
   */
  public const TYPES = ['Neighborhood', 'Community', 'Regional', 'Town Park'];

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
    foreach (['meck_park_region' => self::REGIONS, 'meck_park_type' => self::TYPES] as $vid => $names) {
      if (!$etm->getStorage('taxonomy_vocabulary')->load($vid)) {
        continue;
      }
      foreach ($names as $weight => $name) {
        if (!$storage->loadByProperties(['vid' => $vid, 'name' => $name])) {
          $storage->create(['vid' => $vid, 'name' => $name, 'weight' => $weight])->save();
          $created++;
        }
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
