module.exports = {
  datum: {
    id: 'search-results',
    template: '@organisms/search-results/search-results.twig',
  },
  schema: {
    title: 'Search results',
    type: 'object',
    required: [],
    properties: {
      searchResultItems: {
        title: 'Search result items',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          properties: {
            title: {
              title: 'Page title',
              type: 'string',
            },
            url: {
              title: 'URL',
              type: 'string',
              format: 'uri',
            },
            summary: {
              title: 'Summary',
              type: 'string',
            },
          }
        }
      },
    },
  },
};
