<?php

declare(strict_types=1);

namespace Drupal\meck_park;

/**
 * Builds Meck Park pages from the park map list and the county GIS layer.
 *
 * The list (scripts/data/park-regions.csv) is the Park and Rec park map:
 * every park, its region and whether it is "parkland without facilities".
 * The GIS layer (Park Locations, meckgis.mecklenburgcountync.gov) adds each
 * park's address, map location, hours, reservations and amenity flags.
 *
 * Rules (approved Nov. 27, 2026):
 * - Parks are matched by name (case, periods, apostrophes and "&"/"and"
 *   ignored), or through ALIASES when the list and the layer name a park
 *   differently or the layer splits it into several points (a park and its
 *   nature preserve). A name found twice in the layer is picked by region.
 * - Where names differ, the longer name is the page title.
 * - Amenities come from the layer's Yes flags through FLAGS; a nature
 *   preserve or nature center (by type, or "Nature Preserve" in the name)
 *   is the Nature Preserve amenity.
 * - "Make a Reservation" (the layer's booking link) only where the layer
 *   marks reservable facilities.
 * - Photos are not imported (component images come from the DAM).
 */
final class ParkImport {

  /**
   * The county GIS layer (public, no sign-in).
   */
  public const GIS_URL = 'https://meckgis.mecklenburgcountync.gov/server/rest/services/ParkLocations/FeatureServer/0/query';

  /**
   * List name => the layer's names for it.
   */
  public const ALIASES = [
    'Clarks Creek Park and Nature Preserve' => ['Clarks Creek Park', 'Clarks Creek Nature Preserve'],
    'David B. Waymer Park and Aeromodeller Park' => ['David B. Waymer Park', 'David B. Waymer Aeromodeller Park'],
    'Reedy Creek Park and Nature Preserve' => [
      'Reedy Creek Park',
      'Reedy Creek Nature Preserve',
      'Reedy Creek Nature Center',
    ],
    'Thereasea Clark Elder Park' => ['Theresea C. Elder Park'],
    'Southview Park' => ['Southview Recreation Center'],
    'Wilmore Centennial Park' => ['Wilmore Centennial Park at Southend'],
    'Albemarle Road Park' => ['Albemarle Park'],
    'Ezell Farm Park' => ['Ezell Park'],
    'Flat Branch Park and Nature Preserve' => ['Flat Branch Park', 'Flat Branch Nature Preserve'],
    'Mecklenburg County Sportsplex' => ['Mecklenburg County Regional Sportsplex'],
    'Ferrelltown Park and Nature Preserve' => ['Ferrelltown Park & Preserve'],
    'Reddman Park' => ['Reddman Road Park'],
    'T.M. Winget Park and Nature Preserve' => ['T.M. Winget Park', 'T.M. Winget Nature Preserve'],
  ];

  /**
   * The layer's amenity flags => amenity names (ParkTerms::AMENITIES).
   *
   * Flags not listed are left out (camping, recreation center, fitness
   * equipment, gardens, ADA, open green space, shade arbor, concessions,
   * interpretive exhibits, environmental education, fire pit and others).
   */
  public const FLAGS = [
    'playground' => 'Playground',
    'parking' => 'Parking',
    'playswings' => 'Swings',
    'shelter' => 'Outdoor Shelter',
    'walking' => 'Walking and Running Trails',
    'trlrunning' => 'Walking and Running Trails',
    'basketball' => 'Basketball',
    'multipurps' => 'Multipurpose Field',
    'restroom' => 'Restrooms',
    'picnic' => 'Picnic Area',
    'ballfield' => 'Ball Field',
    'tennis' => 'Tennis',
    'volleyball' => 'Volleyball',
    'grnwyacces' => 'Greenway Access',
    'fishing' => 'Fishing',
    'batingcage' => 'Batting Cage',
    'indorpavil' => 'Indoor Pavilion',
    'discgolf' => 'Disc Golf',
    'mtbcycle' => 'Mountain Biking Trails',
    'bicycleltr' => 'Mountain Biking Trails',
    'pickleball' => 'Pickleball',
    'dogpark' => 'Dog Park',
    'dockpier' => 'Dock or Pier',
    'spraygroun' => 'Splash Pad',
    'ampitheate' => 'Amphitheater',
    'boating' => 'Boating and Sailing',
    'horseshoe' => 'Horseshoes',
    'gagaball' => 'Gaga Ball',
    'gazebo' => 'Gazebo',
    'playsixty' => 'NFL Play 60',
    'historical' => 'Historic Site',
    'motorboat' => 'Motor Boating',
    'skatepark' => 'Skate Park',
    'bmxtrack' => 'BMX Biking',
    'bocciball' => 'Bocce',
    'confcenter' => 'Conference Center',
    'swimming' => 'Swimming',
    'tabletenni' => 'Table Tennis',
    'horseback' => 'Horseback Riding',
    'rcflyarea' => 'RC Flying Field',
    'sailing' => 'Boating and Sailing',
    'shuflboard' => 'Shuffleboard',
  ];

  /**
   * Parks left out: built later as their own pages, linked from parks.
   */
  public const EXCLUDE = ['Jeff Adams Tennis Center', 'Southview Park'];

  /**
   * The layer's park types => park types (ParkTerms::TYPES).
   *
   * Nature preserves and centers are the Nature Preserve amenity, and
   * Community parks; any other type is Community too.
   */
  public const TYPES = [
    'Neighborhood' => 'Neighborhood',
    'Community' => 'Community',
    'Regional' => 'Regional',
    'Town Park' => 'Town Park',
  ];

  /**
   * The reservation button label.
   */
  public const RESERVE_LABEL = 'Make a Reservation';

  /**
   * A name for matching: lowercase, no periods or apostrophes, & = and.
   */
  public static function norm(string $name): string {
    $name = mb_strtolower(html_entity_decode($name, ENT_QUOTES));
    $name = str_replace('&', ' and ', $name);
    $name = (string) preg_replace("/[.'\x{2019}]/u", '', $name);
    $name = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name);
    return trim((string) preg_replace('/\s+/', ' ', $name));
  }

  /**
   * Reads the park map list.
   *
   * @return array<int, array{name: string, region: string, parkland: bool}>
   *   The parks, in list order.
   */
  public static function readList(string $file): array {
    $out = [];
    if (!is_readable($file) || !($handle = fopen($file, 'r'))) {
      return $out;
    }
    $header = fgetcsv($handle);
    while (is_array($header) && ($row = fgetcsv($handle)) !== FALSE) {
      $row = array_combine($header, array_pad($row, count($header), ''));
      $name = trim((string) ($row['name'] ?? ''));
      $region = trim((string) ($row['region'] ?? ''));
      if ($name !== '' && $region !== '') {
        $out[] = [
          'name' => $name,
          'region' => $region,
          'parkland' => strtolower(trim((string) ($row['parkland_only'] ?? ''))) === 'yes',
        ];
      }
    }
    fclose($handle);
    return $out;
  }

  /**
   * One planned park page per listed park.
   *
   * @param array $list
   *   From readList().
   * @param array $features
   *   The layer's features (attributes and geometry, WGS 84).
   * @param bool $skip_parkland
   *   Leave out parkland without facilities.
   *
   * @return array{parks: array, unmatched: string[]}
   *   parks: title, list_name, region, type, address, location, hours, reserve,
   *   amenities (names), points (the layer's names used).
   */
  public static function plan(array $list, array $features, bool $skip_parkland = TRUE): array {
    $by_name = [];
    foreach ($features as $feature) {
      $a = (array) ($feature['attributes'] ?? []);
      $by_name[static::norm((string) ($a['prkname'] ?? ''))][] = $feature;
    }
    $parks = [];
    $unmatched = [];
    foreach ($list as $entry) {
      if (($skip_parkland && $entry['parkland']) || in_array($entry['name'], self::EXCLUDE, TRUE)) {
        continue;
      }
      $points = [];
      foreach (self::ALIASES[$entry['name']] ?? [$entry['name']] as $gis_name) {
        $found = $by_name[static::norm($gis_name)] ?? [];
        if (count($found) > 1) {
          $in_region = array_values(array_filter($found, static fn(array $f): bool => ($f['attributes']['prkdist'] ?? '') === $entry['region']));
          $found = $in_region ?: $found;
        }
        if ($found) {
          $points[] = $found[0];
        }
      }
      if (!$points) {
        $unmatched[] = $entry['name'];
        continue;
      }
      $parks[] = static::park($entry, $points);
    }
    return ['parks' => $parks, 'unmatched' => $unmatched];
  }

  /**
   * One park from its list entry and layer points (the first is the main).
   */
  public static function park(array $entry, array $points): array {
    $main = (array) ($points[0]['attributes'] ?? []);
    $names = array_map(static fn(array $p): string => trim((string) ($p['attributes']['prkname'] ?? '')), $points);
    // The longer name wins (a single point's own name, or the list name).
    $title = $entry['name'];
    if (count($points) === 1 && mb_strlen($names[0]) > mb_strlen($title)) {
      $title = $names[0];
    }
    $amenities = [];
    $reservable = FALSE;
    $reserve_url = '';
    foreach ($points as $point) {
      $a = (array) ($point['attributes'] ?? []);
      foreach (self::FLAGS as $flag => $amenity) {
        if (strcasecmp(trim((string) ($a[$flag] ?? '')), 'Yes') === 0) {
          $amenities[$amenity] = TRUE;
        }
      }
      if (in_array($a['prktype'] ?? '', ['Nature Preserve', 'Nature Center'], TRUE)) {
        $amenities['Nature Preserve'] = TRUE;
      }
      if (strcasecmp(trim((string) ($a['reservfac'] ?? '')), 'Yes') === 0) {
        $reservable = TRUE;
      }
      $url = trim((string) ($a['resvation'] ?? ''));
      if ($reserve_url === '' && preg_match('#^https?://#i', $url)) {
        $reserve_url = $url;
      }
    }
    if (preg_match('/nature preserve/i', $entry['name'])) {
      $amenities['Nature Preserve'] = TRUE;
    }
    // In the order of ParkTerms::AMENITIES (most common first).
    $ordered = array_values(array_filter(array_keys(ParkTerms::AMENITIES), static fn(string $n): bool => isset($amenities[$n])));
    return [
      'title' => $title,
      'list_name' => $entry['name'],
      'region' => $entry['region'],
      'type' => self::TYPES[trim((string) ($main['prktype'] ?? ''))] ?? 'Community',
      'address' => static::address($main),
      'location' => static::location((array) ($points[0]['geometry'] ?? [])),
      'hours' => static::hours($main),
      'reserve' => $reservable && $reserve_url !== '' ? ['uri' => $reserve_url, 'title' => self::RESERVE_LABEL] : NULL,
      'amenities' => $ordered,
      'points' => $names,
    ];
  }

  /**
   * The address field value, or NULL without a street.
   */
  public static function address(array $a): ?array {
    $street = trim((string) ($a['prkaddr'] ?? ''));
    if ($street === '') {
      return NULL;
    }
    $city = trim((string) ($a['city'] ?? ''));
    $zip = substr(preg_replace('/\D/', '', (string) ($a['zip'] ?? '')), 0, 5);
    return [
      'country_code' => 'US',
      'address_line1' => static::titleCase($street),
      'locality' => static::titleCase($city),
      'administrative_area' => strtoupper(trim((string) ($a['state'] ?? ''))) ?: 'NC',
      'postal_code' => strlen($zip) === 5 ? $zip : '',
    ];
  }

  /**
   * The map location ("lat, lng") from a WGS 84 point, or ''.
   */
  public static function location(array $geometry): string {
    $x = $geometry['x'] ?? NULL;
    $y = $geometry['y'] ?? NULL;
    if (!is_numeric($x) || !is_numeric($y) || abs((float) $y) > 90 || abs((float) $x) > 180) {
      return '';
    }
    return sprintf('%.6f, %.6f', (float) $y, (float) $x);
  }

  /**
   * The hours line from the layer's days and hours ('' when unknown).
   *
   * "Sun-Sat" + "Daylight" => "Daily, dawn to dusk"; "Varies" => "Hours
   * vary"; "8-5" => "8 a.m. to 5 p.m."; Website, Non-Operational, Other and
   * None are left out.
   */
  public static function hours(array $a): string {
    $hours = trim((string) ($a['operhours'] ?? ''));
    $days = trim((string) ($a['operdays'] ?? ''));
    $none = '/^(website|non-?operational|other|n\/?a|none|closed|tbd)$/i';
    if (preg_match($none, $hours)) {
      $hours = '';
    }
    elseif (preg_match('/^daylight$/i', $hours)) {
      $hours = 'dawn to dusk';
    }
    elseif (preg_match('/^varies$/i', $hours)) {
      return 'Hours vary';
    }
    elseif (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})$/', $hours, $m)) {
      $hours = $m[1] . ' a.m. to ' . $m[2] . ' p.m.';
    }
    if ($hours === '') {
      return '';
    }
    if (preg_match($none, $days)) {
      $days = '';
    }
    elseif (preg_match('/^sun\s*-\s*sat$/i', $days)) {
      $days = 'Daily';
    }
    $line = $days !== '' ? $days . ', ' . $hours : $hours;
    return mb_strtoupper(mb_substr($line, 0, 1)) . mb_substr($line, 1);
  }

  /**
   * Title case for the layer's capitals ("1900 EAST BLVD": "1900 East Blvd").
   *
   * NC, US and compass points stay upper case.
   */
  public static function titleCase(string $text): string {
    $words = preg_split('/(\s+)/', mb_strtolower(trim($text)), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    foreach ($words as &$word) {
      if (preg_match('/^(nc|us|ne|nw|se|sw|n|s|e|w)$/', $word)) {
        $word = mb_strtoupper($word);
      }
      elseif (!preg_match('/^\s+$/', $word)) {
        $word = mb_strtoupper(mb_substr($word, 0, 1)) . mb_substr($word, 1);
      }
    }
    return implode('', $words);
  }

}
