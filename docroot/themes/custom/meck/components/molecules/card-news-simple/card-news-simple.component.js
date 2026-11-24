module.exports = {
  datum: {
    id: 'card-news-simple',
    template: '@molecules/card-simple-news/card-simple-news.twig',
  },
  schema: {
    title: 'Simple news',
    description: '',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string'
      },
      date: {
        title: 'Date',
        type: 'string',
      },
      url: {
        title: 'Link to news',
        type: 'string',
      },
    },
  },
};
