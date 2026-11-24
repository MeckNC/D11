module.exports = {
  datum: {
    id: 'site-search',
    template: '@molecules/forms/site-search/site-search.twig',
  },
  schema: {
    title: 'Site search',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
    },
  },
};
