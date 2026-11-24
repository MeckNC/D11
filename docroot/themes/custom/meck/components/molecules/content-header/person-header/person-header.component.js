const image = require('../../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'person-header',
    template: '@molecules/content-header/person-header/person-header.twig',
  },
  schema: {
    title: 'Person header',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      jobTitle: {
        title: 'Job title',
        type: 'string',
      },
    }
  },
};
