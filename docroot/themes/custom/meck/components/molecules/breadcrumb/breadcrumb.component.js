module.exports = {
  datum: {
    id: 'breadcrumb',
    template: '@molecules/breadcrumb/breadcrumb.twig',
  },
  schema: {
    title: 'Breadcrumb',
    description: 'Breadcrumbs provide secondary navigation to help users understand where they are in a website.',
    type: 'object',
    required: [],
    properties: {
      items: {
        title: 'Menu item',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          required: [],
          properties: {
            text: {
              title: 'Text',
              type: 'string',
            },
            url: {
              title: 'URL',
              type: 'string',
            }
          }
        }
      },
    },
  },
};
