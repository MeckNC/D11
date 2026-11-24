const link = require('../../atoms/link/link.component').requiredTitleAndURL;
const image = require('../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'card-person-content-demo',
    template: '@molecules/card-person-content/card-person-content.twig',
  },
  schema: {
    title: 'Person content',
    type: 'object',
    required: [],
    properties: {
      name: {
        title: 'Label',
        type: 'string',
      },
      image: image.schema.properties.srcref,
      jobTitle: {
        title: 'Job title',
        type: 'string',
      },
      link: link.schema.properties.link,
    },
  },
};
