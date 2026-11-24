const highlight = require('../../atoms/highlight/highlight.component');
const text = require('../../atoms/text/text.component').simpleOnly;
const image = require('../../atoms/image/responsive-image.component').oneRequired;
const link = require('../../atoms/link/link.component');
const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Summary';

module.exports = {
  datum: {
    id: 'facilities-listing',
    template: '@organisms/facilities-listing/facilities-listing.twig',
  },
  schema: {
    title: 'Facility listing',
    type: 'object',
    required: [],
    properties: {
      category_facilities: {
        title: 'Facility listing',
        type: 'array',
        properties: {
          category_name: {
            title: 'Category name',
            type: 'string',
          },
          highlight: {
            title: 'Highlight',
            type: ['string', 'null'],
            enum: highlight.schema.properties.color.enum,
            enumNames: highlight.schema.properties.color.enumNames,
            default: highlight.schema.properties.color.enum[0],
          },
          facilities: {
            type: 'object',
            properties: {
              image: image.schema.properties.image.properties.srcref,
              title: {
                title: 'Facility title',
                type: 'string',
              },
              description: {
                title: 'Category description',
                type: 'string',
              },
              highlight: {
                title: 'Highlight',
                type: ['string', 'null'],
                enum: highlight.schema.properties.color.enum,
                enumNames: highlight.schema.properties.color.enumNames,
                default: highlight.schema.properties.color.enum[0],
              },
              link: {
                type: 'object',
                properties: {
                  url: {
                    title: 'Facility URL',
                    type: 'string',
                    format: 'uri',
                  },
                },
              },
            }
          },
        },
      },
    },
  },
  uiSchema: {
    link: link.uiSchema.link,
    image: image.uiSchema.image.srcref,
  },
  renderPreprocess: {
    link: link.renderPreprocess.link,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'department_listing',
        },
      }
    }
  },
};
