module.exports = {
  datum: {
    id: 'node-date',
    template: '@atoms/content-field/date/date.twig',
  },
  schema: {
    title: 'Date',
    type: 'object',
    required: [],
    properties: {
      date: {
        title: 'Date',
        type: 'string',
      },
    }
  },
};
