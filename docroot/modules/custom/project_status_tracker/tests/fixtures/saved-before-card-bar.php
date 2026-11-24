<?php

/**
 * @file
 * A block saved before the card bar picker (MeckNC Colors Addendum 17).
 *
 * Saved in the box sandbox with the previous release (no bar color key).
 */

return [
  'id' => 'project_status_tracker',
  'label' => 'pst-none',
  'label_display' => '0',
  'provider' => 'x',
  'data' => [
    'heading' => 'Tracker bg none',
    'heading_highlight' => '',
    'heading_level' => '2',
    'heading_display' => '',
    'heading_center' => FALSE,
    'heading_none' => FALSE,
    'status' => 'open',
    'background' => 'color-white',
    'phases' => [
      [
        'id' => 'design',
        'status' => 'done',
        'date_text' => '2024',
      ],
      [
        'id' => 'build',
        'status' => 'current',
        'date_text' => '2025',
      ],
    ],
    'updates' => [
      [
        'date' => '2025-02-01',
        'title' => 'Work started',
        'text' => 'Crews are on site.',
        'link_text' => '',
        'link_url' => '',
      ],
    ],
    'facts' => [
      [
        'label' => 'Budget',
        'value' => '$2 million',
        'link_text' => '',
        'link_url' => '',
        'link2_text' => '',
        'link2_url' => '',
      ],
    ],
  ],
];
