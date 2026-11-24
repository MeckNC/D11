module.exports = {
  datum: {
    id: 'card-news-simple',
    template: '@molecules/card-event-simple/card-event-simple.twig',
  },
  schema: {
    title: 'Simple Event',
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
        title: 'Link to event',
        type: 'string',
      },
    },
  },
};
