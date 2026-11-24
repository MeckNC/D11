const image = require('../../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'new-header',
    template: '@molecules/content-header/news-header/news-header.twig',
  },
  schema: {
    title: 'News header',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      published_date: {
        title: 'Published date',
        type: 'string',
      },
      facilities: {
        title: 'Facilities',
        type: 'array',
        items: {
          facility: {
            title: 'Facility',
            type: 'string',
          }
        }
      },
      image: image.schema.properties.srcref,
    }
  },
};
