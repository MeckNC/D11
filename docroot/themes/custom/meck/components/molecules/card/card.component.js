const image = require('../../atoms/image/image.component').oneRequired;
const link = require('../../atoms/link/link.component');

module.exports = {
  datum: {
    id: 'card',
    template: '@molecules/card/card.twig',
  },
  schema: {
    title: 'Card',
    description: 'Cards contain content and actions about a single subject.',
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
      category: {
        title: 'Category',
        type: 'string',
        enum: ['news', 'event'],
        enumNames: ['News', 'Event'],
      },
      location: {
        title: 'Location',
        type: 'object',
        properties: {
          online: {
            title: 'Online event',
            type: 'boolean',
            format: 'checkbox',
          },
          physicalLocation: {
            title: 'Physical location',
            type: 'string',
          }
        }
      },
      link: link.schema.properties.link,
    },
  },
  uiSchema: {
    link: link.uiSchema.link,
    image: image.uiSchema.srcref,
  },
  renderPreprocess: {
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: '277x177',
        },
      }
    },
    link: link.renderPreprocess.link,
  },
};
