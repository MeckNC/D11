const icon = require('../../atoms/icon/icon-fa/icon-fa.component');

module.exports = {
  datum: {
    id: 'icon-list',
    template: '@molecules/icon-list/icon-list.twig',
  },
  schema: {
    title: 'Icon list',
    description: 'An icon list reinforces the meaning and visibility of individual list items with a leading icon.',
    type: 'object',
    required: ['iconListItem'],
    properties: {
      iconListItems: {
        title: 'Icon list item',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: ['icon', 'text'],
          properties: {
            icon: icon.schema,
            text: {
              title: 'Text',
              format: 'rich_text',
              type: 'object',
              properties: {
                format: {
                  type: 'string'
                },
                value: {
                  type: 'string'
                }
              },
              $filters: {
                $func: 'rich_text',
                $vars: {
                  default_format: 'rich_text',
                  allowed_formats: ['rich_text', 'full', 'simple']
                }
              },
            },
          }
        }
      },
      isPrimary: {
        title: 'Is primary',
        description: 'Use default color for icons',
        type: 'boolean',
        format: 'checkbox',
        default: false,
      },
      size: {
        title: 'Size',
        type: 'string',
        default: 'md',
        enum: [
          '2xs',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
          '2xl',
        ],
        enumNames: [
          '2xs',
          'xs',
          'sm',
          'md',
          'lg',
          'xl',
          '2xl',
        ]
      },
    },
  },
  uiSchema: {
    text: {
      'ui:field': 'rich_text'
    }
  },
  renderPreprocess: {
    text: {
      $plugins: {
        $plugin: 'rich_text'
      }
    }
  }
};
