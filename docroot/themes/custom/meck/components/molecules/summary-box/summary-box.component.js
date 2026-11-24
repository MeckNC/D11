module.exports = {
  datum: {
    id: 'summary-box',
    template: '@molecules/summary-box/summary-box.twig',
  },
  schema: {
    title: 'Summary box',
    description: 'A summary box highlights key information from a longer page or displays next steps.',
    type: 'object',
    required: ['listItems'],
    properties: {
      summaryHeading: {
        title: 'Summary heading',
        tye: 'object',
        required: ['heading', 'text', 'id'],
        properties: {
          heading: {
            title: 'heading',
            type: 'string',
            default: 'h3',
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
          text: {
            title: 'Text',
            type: 'string',
          },
          id: {
            title: 'ID',
            type: 'string',
          },
        },
      },
      listItems: {
        title: 'List item',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          properties: {
            text: {
              title: 'text',
              type: 'string',
            },
          }
        }
      },
    },
  },
};
