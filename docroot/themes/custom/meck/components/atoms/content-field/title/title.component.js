module.exports = {
  datum: {
    id: 'node-title',
    template: '@atoms/content-field/title/title.twig',
  },
  schema: {
    title: 'Title',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
    }
  },
};
