<?php

/**
 * @file
 * A block saved before the card bar picker (MeckNC Colors Addendum 17).
 *
 * Saved in the box sandbox with the previous release (no bar color key).
 */

return [
  'id' => 'document_list',
  'label' => 'document_list',
  'label_display' => '0',
  'provider' => 'document_list',
  'data' => [
    'heading' => 'Documents compact',
    'heading_level' => '2',
    'heading_display' => '',
    'heading_highlight' => 'text-color-black',
    'heading_center' => FALSE,
    'heading_none' => FALSE,
    'intro' => 'Sample intro',
    'show_filter' => TRUE,
    'filter_label' => 'Filter documents',
    'filter_hint' => 'Type part of a title, category or description. Matching titles are suggested.',
    'show_category' => TRUE,
    'show_sort' => TRUE,
    'sort' => 'newest',
    'style' => 'compact',
    'layout' => 'list',
    'show_date' => TRUE,
    'no_match_text' => 'No documents match. Try fewer letters or clear the filter.',
    'background' => 'color-faded-purple',
    'docs' => [
      [
        'kind' => 'page',
        'document' => '',
        'page' => 'https://www.mecknc.gov/sample-1',
        'page_date' => '2026-12-01',
        'title' => 'Sample title 1',
        'category' => 'Sample category 1',
        'description' => 'Sample description 1',
        'html_url' => 'https://www.mecknc.gov/sample',
      ],
      [
        'kind' => 'page',
        'document' => '',
        'page' => 'https://www.mecknc.gov/sample-2',
        'page_date' => '2026-12-01',
        'title' => 'Sample title 2',
        'category' => 'Sample category 2',
        'description' => 'Sample description 2',
        'html_url' => 'https://www.mecknc.gov/sample',
      ],
      [
        'kind' => 'page',
        'document' => '',
        'page' => 'https://www.mecknc.gov/sample-3',
        'page_date' => '2026-12-01',
        'title' => 'Sample title 3',
        'category' => 'Sample category 3',
        'description' => 'Sample description 3',
        'html_url' => 'https://www.mecknc.gov/sample',
      ],
    ],
  ],
];
