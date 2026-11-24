module.exports = {
  datum: {
    id: 'node-document',
    template: '@atoms/content-field/document/document.twig',
  },
  schema: {
    title: 'Document',
    type: 'object',
    required: [],
    properties: {
      documents: {
        title: 'Document items',
        type: 'array',
        items: {
          title: {
            title: 'Title',
            type: 'string',
          },
          url: {
            title: 'URL',
            type: 'string',
          },
        }
      },
      label_hidden: {
        title: 'Label hidden',
        type: 'boolean',
        default: true,
      },
      label: {
        title: 'Label',
        type: 'string',
      },
    }
  },
};
