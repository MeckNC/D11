module.exports = {
  datum: {
    id: 'list',
    template: '@molecules/list/list.twig',
  },
  schema: {
    title: 'List',
    description: 'A list organizes information into discrete sequential sections.',
    type: 'object',
    required: ['listItems'],
    properties: {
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
            classNames: {
              title: 'Classnames',
              type: 'string',
            },
          }
        }
      },
      style: {
        title: 'Style',
        type: 'string',
        default: 'unordered',
        enum: [
          'unordered',
          'ordered',
          'unstyled',
        ],
        enumNames: [
          'Unordered',
          'Ordered',
          'Unstyled',
        ]
      },
      classNames: {
        title: 'Classnames',
        type: 'string',
      },
    },
  },
};
