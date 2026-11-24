const highlight = require('../../atoms/highlight/highlight.component');
const text = require('../../atoms/text/text.component').simpleOnly;
const image = require('../../atoms/image/responsive-image.component').oneRequired;
const link = require('../../atoms/link/link.component');
const details = JSON.parse(JSON.stringify(text)).schema.properties.text;
details.title = 'Summary';

module.exports = {
  datum: {
    id: 'services-listing',
    template: '@organisms/services-listing/services-listing.twig',
  },
  schema: {
    title: 'Services listing',
    type: 'object',
    required: [],
    properties: {
      department_services: {
        title: 'Services listing',
        type: 'array',
        properties: {
          department_name: {
            title: 'Department name',
            type: 'string',
          },
          department_description: {
            title: 'Department description',
            type: 'string',
          },
          department_url: {
            title: 'Department URL',
            type: 'string',
            format: 'uri',
          },
          highlight: {
            title: 'Highlight',
            type: ['string', 'null'],
            enum: highlight.schema.properties.color.enum,
            enumNames: highlight.schema.properties.color.enumNames,
            default: highlight.schema.properties.color.enum[0],
          },
          image: image.schema.properties.image.properties.srcref,
          services: {
            type: 'object',
            properties: {
              title: {
                title: 'Service title',
                type: 'string',
              },
              image: image.schema.properties.image.properties.srcref,
              highlight: {
                title: 'Highlight',
                type: ['string', 'null'],
                enum: highlight.schema.properties.color.enum,
                enumNames: highlight.schema.properties.color.enumNames,
                default: highlight.schema.properties.color.enum[0],
              },
              details: details,
              link: {
                type: 'object',
                properties: {
                  url: {
                    title: 'Service URL',
                    type: 'string',
                    format: 'uri',
                  },
                },
              },
              facilities: {
                type: 'object',
                properties: {
                  link: link.schema.properties.link,
                }
              },
            }
          },
          hideDescription: {
            title: 'No description',
            type: 'boolean',
            format: 'checkbox',
            default: false,
          },
          hideImage: {
            title: 'No description',
            type: 'boolean',
            format: 'checkbox',
            default: false,
          },
        },
      },
    },
  },
  uiSchema: {
    details: text.uiSchema.text,
    image: image.uiSchema.image.srcref,
    link: link.uiSchema.link,
    highlight: highlight.uiSchema.color,
  },
  renderPreprocess: {
    details: text.renderPreprocess.text,
    image: {
      $plugins: {
        $plugin: 'entity_render',
        $vars: {
          view_mode: 'department_listing',
        },
      }
    },
    link: link.renderPreprocess.link,
  },
};
