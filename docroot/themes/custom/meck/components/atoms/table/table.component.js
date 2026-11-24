module.exports = {
  datum: {
    id: 'table',
    template: '@atoms/table/table.twig',
  },
  schema: {
    title: 'Table',
    description: 'A table shows information in columns and rows.',
    type: 'object',
    required: [
      'headers',
      'rows',
    ],
    properties: {
      caption: {
        title: 'Caption',
        description: 'Caption',
        type: 'string'
      },
      headers: {
        title: 'Table header rows',
        description: 'Table header rows',
        type: 'array',
        minItems: 1,
        items: {
          title: 'Table header',
          description: 'Table header',
          type: 'array',
          minItems: 1,
          items: {
            type: 'object',
            required: ['text'],
            properties: {
              text: {
                title: 'Text',
                description: 'The header item text.',
                type: 'string',
              },
              colspan: {
                title: 'Colspan',
                type: 'number',
              },
              rowspan: {
                title: 'Rowspan',
                type: 'number',
              },
              sortable: {
                title: 'Sortable',
                type: 'boolean',
                format: 'checkbox',
                description: 'Sortable',
                default: false,
              },
          },
          },
        },
      },
      rows: {
        title: 'Table rows',
        description: 'Table rows',
        type: 'array',
        minItems: 1,
        items: {
          title: 'Table data cell',
          description: 'Table data cell',
          type: 'array',
          minItems: 1,
          items: {
            properties: {
              text: {
                title: 'Text',
                description: 'The data cell text.',
                type: 'string',
              },
              data_label: {
                title: 'Data label',
                description: 'Data Label for data cell on mobile device',
                type: 'string',
              },
              data_sort_value: {
                title: 'Data sort value',
                description: 'The number this data cell will be sorted by',
                type: 'number',
              },
            }
          }
        }
      },
      borderless: {
        title: 'Borderless',
        type: 'boolean',
        format: 'checkbox',
        description: 'Borderless',
        default: false,
      },
      compact: {
        title: 'Compact',
        type: 'boolean',
        format: 'checkbox',
        description: 'Compact',
        default: false,
      },
      scrollable: {
        title: 'Scrollable',
        type: 'boolean',
        format: 'checkbox',
        description: 'Scrollable',
        default: false,
      },
      stacked: {
        title: 'Stacked',
        type: 'boolean',
        format: 'checkbox',
        description: 'Stacked on a mobile device',
        default: false,
      },
      stacked_header: {
        title: 'Stacked header',
        type: 'boolean',
        format: 'checkbox',
        description: 'Stacked with header on a mobile device',
        default: false,
      },
      striped: {
        title: 'Striped',
        type: 'boolean',
        format: 'checkbox',
        description: 'Striped',
        default: false,
      },
    }
  },
  uiSchema: {
    text: {
      "ui:autofocus": true,
    }
  }
};
