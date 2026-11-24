module.exports = {
  datum: {
    id: 'card-blogs-simple',
    template: '@molecules/card-simple-blogs/card-simple-blogs.twig',
  },
  schema: {
    title: 'Simple blogs',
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
        title: 'Link to blogs',
        type: 'string',
      },
    },
  },
};
