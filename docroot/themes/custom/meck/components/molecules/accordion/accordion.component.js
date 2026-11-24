module.exports = {
  datum: {
    id: 'accordion',
    template: '@molecules/accordion/accordion.twig',
  },
  schema: {
    title: 'Accordion',
    description: 'An accordion is a list of headers that hide or reveal additional content when selected.',
    type: 'object',
    required: [],
    properties: {
      items: {
        title: 'Accordion Items',
        description: 'Items to show in the accordion.',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: [
            'id',
          ],
          properties: {
            title: {
              title: 'Title',
              type: 'string',
              description: 'The item title.'
            },
            text: {
              title: 'Text',
              format: 'rich_text',
              description: 'The item content.',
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
                  allowed_formats: ['simple']
                }
              },
            },
            id: {
              title: 'ID',
              type: 'string',
              description: 'The item id.'
            },
            default_open: {
              title: 'Default Open',
              description: 'Have the section open by default at page load',
              type: 'boolean',
              format: 'checkbox',
              default: false,
            }
          }
        }
      },
      bordered: {
        title: 'Bordered',
        description: 'Display a border around accordion content.',
        type: 'boolean',
        //format: 'checkbox',
        default: false,
      },
      multiselectable: {
        title: 'Multiselectable',
        description: 'Multiselectable accordion group',
        type: 'boolean',
        //format: 'checkbox',
        default: false,
      },
    },
  },
  uiSchema: {
    items: {
      items: {
        text: {
          'ui:field': 'rich_text'
        }
      }
    }
  },
  renderPreprocess: {
    items: {
      text: {
        $plugins: {
          $plugin: 'rich_text'
        }
      }
    }
  },
};
