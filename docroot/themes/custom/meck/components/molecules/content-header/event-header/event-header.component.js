const image = require('../../../atoms/image/image.component').oneRequired;

module.exports = {
  datum: {
    id: 'event-header',
    template: '@molecules/content-header/event-header/event-header.twig',
  },
  schema: {
    title: 'Event header',
    type: 'object',
    required: [],
    properties: {
      title: {
        title: 'Title',
        type: 'string',
      },
      datetime: {
        title: 'Date time',
        type: 'string',
      },
      dateTimeDescription: {
        title: 'Date time description',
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
      category: {
        title: 'Category',
        type: 'string',
      },
      location: {
        title: 'Location',
        type: 'string',
      },
      image: image.schema.properties.srcref,
    }
  },
};
