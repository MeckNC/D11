module.exports = {
  datum: {
    id: 'search-results',
    template: '@organisms/news-listing/news-listing.twig',
  },
  schema: {
    title: 'News listing',
    type: 'object',
    required: [],
    properties: {
      items: {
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
