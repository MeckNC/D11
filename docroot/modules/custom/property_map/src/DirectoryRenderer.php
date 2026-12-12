<?php

namespace Drupal\property_map;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ContactLinks;
use Drupal\meck_component_base\Heading;

/**
 * Normal page rendering is the only authority for both HTML and AJAX data.
 */
final class DirectoryRenderer {

  /**
   * Builds the access-filtered directory through the normal Drupal page route.
   */
  public static function build(array $data, string $identity): array {
    // Prevent page-cache copies of short-lived coordinates or user-
    // specific links.
    \Drupal::service('page_cache_kill_switch')->trigger();
    $cache = (new CacheableMetadata())->setCacheMaxAge(0)->setCacheContexts([
      'url.query_args',
      'user.permissions',
      'user.node_grants:view',
      'languages:language_content',
    ]);
    // 1.4.0: the locations and categories of a CSV file.
    $data = DirectoryCsv::apply($data, $cache);
    $settings = \Drupal::config('property_map.settings');
    $cache->addCacheableDependency($settings);
    $id = 'pm-' . substr(hash('sha256', $identity), 0, 20);
    $prefix = $id . '-';
    $request = \Drupal::request();
    $query = $request->query->all();
    $scalar = static fn(string $key): string => is_scalar($query[$key] ?? '') ? mb_substr((string) ($query[$key] ?? ''), 0, 200) : '';
    $keyword = $scalar($prefix . 'q');
    $hide_category = !empty($data['hide_category_filter']);
    $category = $hide_category ? '' : $scalar($prefix . 'category');
    if ($hide_category) { unset($query[$prefix . 'category']); }
    $page = max(0, (int) $scalar($prefix . 'page'));
    // 1.4.0. Callers that build their own data may not send these.
    $layout = in_array($data['layout'] ?? '', DirectoryData::LAYOUTS, TRUE) ? $data['layout'] : DirectoryData::LAYOUT_COLUMNS;
    $batch_size = $layout === DirectoryData::LAYOUT_SCROLL ? 100 : $data['batch_size'];
    $categories = DirectoryData::categories($data['categories']);
    $styles = [];
    $i = 0;
    // 1.1.4: saved category colors (CategoryColors). 1.1.5: legacy colors
    // and maps saved before 1.1.4 draw their nearest palette colors.
    $colors = CategoryColors::all($data, $categories);
    foreach ($categories as $key => $label) {
      $styles[$key] = [
        'label' => $label,
        'symbol' => (string) ++$i,
        'color' => $colors[$key]['color'],
        'css' => $colors[$key]['css'],
      ];
    }
    $authorized = [];
    foreach ($data['locations'] as $item) {
      $item += [
        'node_uuid' => '',
        'media_uuid' => '',
        'url' => '',
        'alt' => '',
        'latitude' => '',
        'longitude' => '',
        'description' => '',
        'phone' => '',
        'category' => '',
      ];
      if (empty($item['id']) || empty($item['name'])) {
        continue;
      }
      $item['href'] = '';
      if ($item['node_uuid']) {
        $node = \Drupal::service('entity.repository')->loadEntityByUuid('node', $item['node_uuid']);
        if (!$node) {
          continue;
        }
        $node = \Drupal::service('entity.repository')->getTranslationFromContext($node);
        $cache->addCacheableDependency($node);
        $access = $node->access('view', NULL, TRUE);
        $cache->addCacheableDependency($access);
        if (!$access->isAllowed()) {
          continue;
        }
        $field_access = $node->get('title')->access('view', NULL, TRUE);
        $cache->addCacheableDependency($field_access);
        if (!$field_access->isAllowed()) {
          continue;
        }
        $item['href'] = $node->toUrl()->toString();
      }
      elseif (DirectoryData::safeUrl($item['url'])) {
        $url = \Drupal::pathValidator()->getUrlIfValid($item['url']);
        if ($url) {
          $item['href'] = $url->toString();
        }
      }
      // Counts/filtering and marker payload are projected from this same set.
      $authorized[] = $item;
    }
    $result = DirectoryData::page($authorized, $keyword, $category, $page, $batch_size);
    $cards = [];
    $legend = [];
    foreach ($result['items'] as $item) {
      $item['image'] = NULL;
      // 1.1.0: the shared "Alternative text" choice. Before 1.1.0 an image
      // showed only with alt text written for it (DirectoryData::altMode()).
      $alt_mode = DirectoryData::altMode($item);
      if ($item['media_uuid']) {
        $media = \Drupal::service('entity.repository')->loadEntityByUuid('media', $item['media_uuid']);
        if ($media) {
          $media = \Drupal::service('entity.repository')->getTranslationFromContext($media);
          $cache->addCacheableDependency($media);
          $access = $media->access('view', NULL, TRUE);
          $cache->addCacheableDependency($access);
          $allowed = $access->isAllowed();
          // Strict deny policy: no source/alt/asset metadata from
          // denied fields.
          $type = \Drupal::entityTypeManager()->getStorage('media_type')->load($media->bundle());
          $source = $type->getSource()->getSourceFieldDefinition($type)?->getName();
          $names = array_filter([
            'name',
            'thumbnail',
            $source,
            DirectoryMedia::localImageFieldName($type),
            DirectoryMedia::DAM_SOURCE_FIELD,
            DirectoryMedia::DAM_ALT_FIELD,
            // 1.1.10: the alt text now comes from the DAM description.
            AltText::DESCRIPTION_FIELD,
          ]);
          foreach (array_unique($names) as $name) {
            if (!$media->hasField($name)) {
              continue;
            }
            $field = $media->get($name);
            $access = $field->access('view', NULL, TRUE);
            $cache->addCacheableDependency($access);
            $allowed = $allowed && $access->isAllowed();
          }
          if ($allowed) {
            $item['image'] = DirectoryMedia::image($item['media_uuid'], $cache, 'medium', $alt_mode === AltText::CUSTOM ? $item['alt'] : '');
            if ($item['image'] && $alt_mode === AltText::DECORATIVE) {
              $item['image']['alt'] = '';
            }
          }
        }
      }
      $item['point'] = DirectoryData::coordinatesValid($item['latitude'], $item['longitude']) ? [
        'lat' => (float) $item['latitude'],
        'lng' => (float) $item['longitude'],
      ] : (!empty($data['independent_only']) ? NULL : \Drupal::service('property_map.geocoder')->coordinates($item['address']));
      $item['number_only'] = !empty($data['number_only']);
      $digits = $item['phone'] !== '' ? ContactLinks::tel($item['phone']) : NULL;
      $item['tel'] = $digits ? 'tel:' . $digits : '';
      $item['directions'] = !empty($data['show_directions']) ? DirectoryData::directionsUrl((string) $item['address']) : '';
      $item['type'] = $styles[$item['category']] ?? [
        'label' => (string) t('Other'),
        'symbol' => '?',
        'color' => 0,
        'css' => '',
      ];
      if ($item['point']) {
        $legend[$item['category']] = $item['type'];
      }
      $cards[] = [
        '#theme' => 'property_map_card',
        '#item' => $item,
        '#instance' => $id,
        '#level' => 'h' . min(6, (int) $data['heading_level'] + 1),
      ];
    }
    $url = static function (array $changes) use ($query, $request): string {
      $q = $query;
      foreach ($changes as $k => $v) {
        if ($v === NULL || $v === '') {
          unset($q[$k]);
        }
        else {
          $q[$k] = $v;
        }
      }
      return Url::fromUserInput($request->getPathInfo(), ['query' => $q])->toString();
    };
    $clear = $url([
      $prefix . 'q' => NULL,
      $prefix . 'category' => NULL,
      $prefix . 'page' => NULL,
    ]);
    $hidden = [];
    foreach ($query as $key => $value) {
      if (!str_starts_with((string) $key, $prefix)) {
        self::hidden($hidden, (string) $key, $value);
      }
    }
    $summary = $result['total'] ? (string) \Drupal::translation()->formatPlural($result['total'], 'Showing 1 of 1 location', 'Showing @start–@end of @count locations', [
      '@start' => $result['start'],
      '@end' => $result['end'],
    ]) : (string) t('No locations match your filters');
    $heading = trim((string) $data['heading']);
    $map_title = trim((string) ($data['map_title'] ?? ''));
    if ($map_title === '') {
      if (!$data['heading_none'] && $heading !== '') {
        $map_title = (string) t('Map');
      }
      elseif ($heading !== '') {
        $map_title = (string) t('Map') . ': ' . $heading;
      }
      else {
        $map_title = (string) t('Locations map');
      }
    }
    $directory_label = $heading;
    if ($directory_label === '') {
      $directory_label = trim((string) ($data['map_title'] ?? '')) ?: (string) t('Location directory');
    }
    $print = [];
    if (!empty($data['show_print']) && $result['total']) {
      $print = self::printList($result['all'], $styles, trim((string) ($data['print_title'] ?? '')) ?: $directory_label, $keyword, $category ? ($categories[$category] ?? '') : '');
    }
    $map_heading = trim((string) ($data['map_heading'] ?? ''));
    $map_level = in_array((string) ($data['map_heading_level'] ?? ''), ['2', '3', '4', '5', '6'], TRUE) ? (string) $data['map_heading_level'] : '3';
    $directory = [
      'id' => $id,
      'map_heading' => $map_heading,
      'map_heading_tag' => 'h' . $map_level,
      'map_heading_class' => Heading::props(['heading' => $map_heading, 'heading_level' => $map_level])['classes'] ?? '',
      'layout' => $layout,
      'print' => $print,
      'prefix' => $prefix,
      'heading' => $data['heading_none'] ? '' : $heading,
      'map_title' => $map_title,
      'directory_label' => $directory_label,
      'heading_tag' => 'h' . $data['heading_level'],
      // Shared heading style, highlight and alignment classes.
      'heading_class' => Heading::props(['heading_none' => FALSE, 'heading' => 'x'] + $data)['classes'],
      'cards' => $cards,
      'show_category_filter' => !$hide_category,
      'show_legend' => empty($data['hide_legend']),
      'categories' => $categories,
      'keyword' => $keyword,
      'category' => $category,
      'summary' => $summary,
      'result' => $result,
      'legend' => array_values($legend),
      'action' => $request->getBaseUrl() . $request->getPathInfo(),
      'hidden' => $hidden,
      'clear' => $clear,
      'clear_keyword' => $url([
        $prefix . 'q' => NULL,
        $prefix . 'page' => NULL,
      ]),
      'clear_category' => $url([
        $prefix . 'category' => NULL,
        $prefix . 'page' => NULL,
      ]),
      'previous' => $result['page'] > 0 ? $url([$prefix . 'page' => $result['page'] - 1]) : '',
      'next' => $result['page'] + 1 < $result['pages'] ? $url([$prefix . 'page' => $result['page'] + 1]) : '',
    ];
    $libraries = ['property_map/directory'];
    if (\Drupal::moduleHandler()->moduleExists('meck_buttons')) {
      $libraries[] = 'meck_buttons/buttons';
    }
    $build = [
      '#theme' => 'property_map',
      '#directory' => $directory,
      '#attached' => [
        'library' => $libraries,
        'drupalSettings' => ['propertyMap' => [
          'browserKey' => PropertyMapKeys::browser(),
          'mapId' => (string) $settings->get('map_id'),
          'center' => [
            'lat' => (float) $settings->get('latitude'),
            'lng' => (float) $settings->get('longitude'),
          ],
          'zoom' => (int) $settings->get('zoom'),
        ]],
      ],
    ];
    $cache->applyTo($build);
    return $build;
  }

  /**
   * The printable list: every match, whatever the visitor has loaded (1.4.0).
   *
   * Uses the same access-checked records as the cards.
   */
  private static function printList(array $items, array $styles, string $title, string $keyword, string $category): array {
    $rows = [];
    $host = \Drupal::request()->getSchemeAndHttpHost();
    foreach ($items as $item) {
      $href = (string) $item['href'];
      $rows[] = [
        'name' => $item['name'],
        'description' => $item['description'],
        'address' => $item['address'],
        'phone' => $item['phone'],
        'category' => $styles[$item['category']]['label'] ?? (string) t('Other'),
        // Paper needs the whole address.
        'url' => str_starts_with($href, '/') ? $host . $href : $href,
      ];
    }
    $filters = [];
    if ($category !== '') {
      $filters[] = t('Category: @category', ['@category' => $category]);
    }
    if ($keyword !== '') {
      $filters[] = t('Search: @keyword', ['@keyword' => $keyword]);
    }
    return [
      'title' => $title,
      'site' => (string) \Drupal::config('system.site')->get('name'),
      'rows' => $rows,
      'total' => count($rows),
      'filters' => $filters,
      'has_phone' => array_filter(array_column($rows, 'phone')) !== [],
      'date' => \Drupal::service('date.formatter')->format(\Drupal::time()->getRequestTime(), 'custom', 'F j, Y'),
      'page' => $host . \Drupal::request()->getBaseUrl() . \Drupal::request()->getPathInfo(),
    ];
  }

  /**
   * Flattens preserved query arguments into escaped form hidden fields.
   */
  private static function hidden(array &$out, string $name, mixed $value): void {
    if (is_array($value)) {
      foreach ($value as $key => $v) {
        self::hidden($out, $name . '[' . $key . ']', $v);
      }
    }
    elseif (is_scalar($value)) {
      $out[] = [
        'name' => $name,
        'value' => (string) $value,
      ];
    }
  }

}
