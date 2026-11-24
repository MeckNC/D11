const header = require('../../atoms/subheading/subheading.component');
const image = require('../../atoms/image/image.component');

module.exports = {
  datum: {
    id: 'collection',
    template: '@organisms/collection/collection.twig',
  },
  schema: {
    title: 'Collection',
    type: 'object',
    required: ['collectionItems'],
    properties: {
      collectionItems: {
        title: 'Collection items',
        type: 'array',
        minItems: 1,
        items: {
          type: 'object',
          properties: {
            header: {
              type: 'object',
              properties: header.schema.properties,
            },
            image: {
              type: 'object',
              properties: image.schema.properties,
            },
            datetime: {type:'string', format: "date-time"},
            description: {
              title: 'Description',
              type: 'string',
            },
            metaMoreInfo: {
              type: 'array',
              items: {
                type: 'object',
                properties: {
                  text: {type:'string'},
                },
              }
            },
            metaTag: {
              type: 'array',
              items: {
                type: 'object',
                properties: {
                  text: {type:'string'},
                  new: {type:'boolean', format:'checkbox', default:false},
                }
              }
            },
          }
        }
      },
      style: {
        type: 'string',
        default: '',
        enum: [
          '',
          'media-thumbnail',
          'calendar-display',
          'headings-only',
        ],
        enumNames: [
          'Default',
          'Media thumbnail',
          'Calendar display',
          'Headings only',
        ]
      }
    },
  },
};
