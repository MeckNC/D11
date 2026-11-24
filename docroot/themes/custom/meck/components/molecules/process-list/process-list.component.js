module.exports = {
  datum: {
    id: 'process-list',
    template: '@molecules/process-list/process-list.twig',
  },
  schema: {
    title: 'Process list',
    description: 'A process list displays the steps or stages of important instructions or processes.',
    type: 'object',
    required: ['processListItem'],
    properties: {
      processListItems: {
        title: 'Porcess list item',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: ['text'],
          properties: {
            heading:{
              title: 'Heading',
              type: 'object',
              required: ['headingType', 'headingText'],
              properties: {
                headingType:{
                  title: 'Heading type',
                  type: 'string',
                  default: 'h4',
                  enum: [
                    'h3',
                    'h4',
                    'h5',
                    'h6',
                  ],
                  enumNames: [
                    'H3',
                    'H4',
                    'H5',
                    'H6',
                  ]
                },
                headingText:{
                  title: 'Heading text',
                  type: 'string',
                },
                classNames:{
                  title: 'Classnames',
                  type: 'string',
                },
              },
            },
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
            classNames: {
              title: 'Classnames',
              type: 'string',
            },
          }
        }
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
