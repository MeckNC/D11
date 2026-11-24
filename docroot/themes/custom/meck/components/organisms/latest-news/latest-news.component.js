module.exports = {
  datum: {
    id: 'latest-news',
    template: '@organisms/latest-news/latest-news.twig',
  },
  schema: {
    title: 'Latest news (old)',
    description: '',
    type: 'object',
    required: ['layout'],
    properties: {
      layout: {
        title: 'Layout',
        type: 'string',
        default: '2x2',
        enum: ['2x2', '3x2']
      },
      news_categories: {
        title: 'News Category',
        description: 'Select the news categories to show news for',
        type: 'array',
        maxItems: 100,
        items: {
          type: 'object',
        },
        'default': [],
        format: 'entity_reference',
        $filters: {
          $func: 'entity_autocomplete',
          $vars: {
            target_type: 'taxonomy_term',
            handler: 'default',
            handler_settings: {
              target_bundles: ['news_category'],
              sort: {
                field: '_none',
                direction: 'ASC',
              },
            }
          }
        },
      },
      facilities: {
        title: 'Facility',
        description: 'Select the facilities to show news for',
        type: 'array',
        maxItems: 100,
        items: {
          type: 'object',
        },
        'default': [],
        format: 'entity_reference',
        $filters: {
          $func: 'entity_autocomplete',
          $vars: {
            target_type: 'node',
            handler: 'default',
            handler_settings: {
              target_bundles: ['facility'],
              sort: {
                field: '_none',
                direction: 'ASC',
              },
            }
          }
        },
      },
    },
  },
  uiSchema: {
    news_categories: {
      'ui:field': 'entity_autocomplete'
    },
    facilities: {
      'ui:field': 'entity_autocomplete'
    },
  },
  renderPreprocess: {
    'news_categories': {
      $plugins: {
        $plugin: 'meck_listintgs_view_arguments'
      }
    },
    'facilities': {
      $plugins: {
        $plugin: 'meck_listintgs_view_arguments'
      }
    }
  }
};
