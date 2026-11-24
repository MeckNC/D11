const image = require('../../atoms/image/image.component').oneRequired;
const link = require('../../atoms/link/link.component').requiredUrl;

module.exports = {
  datum: {
    id: 'news-with-image',
    template: '@molecules/news-with-image/news-with-image.twig',
  },
  schema: {
    title: 'Event card',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      image: image.schema.properties.srcref,
      date: {
        title: 'Date',
        type: 'string',
        format: 'date',
      },
      location: {
        title: 'Location',
        type: 'string',
      },
      itemType: {
        title: 'Item type',
        type: 'string',
        enum: ['event', 'news'],
      },
      link: link.schema.properties.link,
    },
  },
};
