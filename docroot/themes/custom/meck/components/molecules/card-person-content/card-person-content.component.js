module.exports = {
  datum: {
    id: 'card-person-content',
    template: '@molecules/card-person-content/person-content.twig',
  },
  schema: {
    title: 'Person content',
    type: 'object',
    required: [],
    properties: {
      person: {
        title: 'Person',
        type: 'array',
        items: {
          type: 'object',
        },
        format: 'entity_reference',
        $filters: {
          $func: "entity_autocomplete",
          $vars: {
            "target_type": 'node',
            "handler": 'default',
            "handler_settings": {
              'target_bundles': ['person'],
              'sort': {
                'field': '_none',
                'direction': 'ASC'
              },
            }
          }
        }
      },
    },
  },
  uiSchema: {
    person: {
      'ui:field': 'entity_autocomplete'
    },
  },
  renderPreprocess: {
    person: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'teaser',
        },
      }
    }
  }
};
